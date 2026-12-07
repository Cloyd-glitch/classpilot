<?php

namespace App\Services\Students;

use App\Enums\GuardianRelationship;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class StudentImportCsvValidator
{
    /**
     * @var list<string>
     */
    public const REQUIRED_HEADERS = [
        'student_number',
        'first_name',
        'last_name',
    ];

    /**
     * @var list<string>
     */
    public const TEMPLATE_HEADERS = [
        'student_number',
        'first_name',
        'last_name',
        'email',
        'school_year',
        'grade_level_code',
        'section_name',
        'guardian_first_name',
        'guardian_last_name',
        'guardian_email',
        'guardian_phone',
        'guardian_relationship',
    ];

    /** @var array<string, int> */
    private array $existingNumbers = [];

    /** @var array<string, int> */
    private array $existingEmails = [];

    /** @var array<string, int> */
    private array $seenNumbers = [];

    /** @var array<string, int> */
    private array $seenEmails = [];

    /** @var Collection<int, Section> */
    private Collection $sections;

    public function loadSchoolContext(): void
    {
        $this->existingNumbers = Student::query()
            ->pluck('student_number')
            ->mapWithKeys(static fn (string $num): array => [Str::upper(trim($num)) => 1])
            ->all();

        $this->existingEmails = Student::query()
            ->whereNotNull('email')
            ->pluck('email')
            ->mapWithKeys(static fn (string $email): array => [Str::lower(trim($email)) => 1])
            ->all();

        $this->sections = Section::query()
            ->with(['schoolYear', 'gradeLevel'])
            ->get();

        $this->seenNumbers = [];
        $this->seenEmails = [];
    }

    /**
     * Normalize raw CSV header strings (stripping UTF-8 BOM, whitespace, and punctuation).
     *
     * @param  list<string|null>  $headers
     * @return list<string>
     */
    public function normalizeHeaders(array $headers): array
    {
        return array_values(array_map(static function (?string $header, int $index): string {
            $value = (string) $header;

            if ($index === 0) {
                $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            }

            return Str::of($value)
                ->trim()
                ->lower()
                ->replace([' ', '-'], '_')
                ->toString();
        }, $headers, array_keys($headers)));
    }

    /**
     * Return any required headers absent from the normalized CSV header row.
     *
     * @param  list<string>  $normalizedHeaders
     * @return list<string>
     */
    public function missingRequiredHeaders(array $normalizedHeaders): array
    {
        return array_values(array_diff(self::REQUIRED_HEADERS, $normalizedHeaders));
    }

    /**
     * Validate and normalize one mapped CSV row inside the currently active school context.
     *
     * @param  array<string, string>  $rawData
     * @return array{is_valid: bool, normalized: array<string, mixed>, errors: list<string>}
     */
    public function validateRow(array $rawData): array
    {
        $errors = [];

        $studentNumber = Str::upper(trim($rawData['student_number'] ?? ''));
        $firstName = trim($rawData['first_name'] ?? '');
        $lastName = trim($rawData['last_name'] ?? '');
        $email = Str::lower(trim($rawData['email'] ?? ''));

        if ($studentNumber === '') {
            $errors[] = 'student_number is required.';
        } elseif (strlen($studentNumber) > 48) {
            $errors[] = 'student_number exceeds 48 characters.';
        } elseif (isset($this->existingNumbers[$studentNumber])) {
            $errors[] = "student_number '{$studentNumber}' already exists.";
        } elseif (isset($this->seenNumbers[$studentNumber])) {
            $errors[] = "student_number '{$studentNumber}' is duplicated in this CSV.";
        } else {
            $this->seenNumbers[$studentNumber] = 1;
        }

        if ($firstName === '') {
            $errors[] = 'first_name is required.';
        } elseif (mb_strlen($firstName) > 80) {
            $errors[] = 'first_name exceeds 80 characters.';
        }

        if ($lastName === '') {
            $errors[] = 'last_name is required.';
        } elseif (mb_strlen($lastName) > 80) {
            $errors[] = 'last_name exceeds 80 characters.';
        }

        if ($email !== '') {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = "email '{$email}' is invalid.";
            } elseif (isset($this->existingEmails[$email])) {
                $errors[] = "email '{$email}' already belongs to an existing student.";
            } elseif (isset($this->seenEmails[$email])) {
                $errors[] = "email '{$email}' is duplicated in this CSV.";
            } else {
                $this->seenEmails[$email] = 1;
            }
        }

        $sectionId = $this->resolveSectionId(
            sectionName: trim($rawData['section_name'] ?? ''),
            gradeCode: trim($rawData['grade_level_code'] ?? ''),
            schoolYearName: trim($rawData['school_year'] ?? ''),
            errors: $errors,
        );

        $guardianData = $this->validateGuardian($rawData, $errors);

        return [
            'is_valid' => $errors === [],
            'normalized' => [
                'student_number' => $studentNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email !== '' ? $email : null,
                'section_id' => $sectionId,
                ...$guardianData,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * Neutralize spreadsheet formula prefixes when exporting untrusted cell values to CSV.
     */
    public static function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  list<string>  $errors
     */
    private function resolveSectionId(string $sectionName, string $gradeCode, string $schoolYearName, array &$errors): ?int
    {
        if ($sectionName === '') {
            return null;
        }

        $matches = $this->sections->filter(
            static fn (Section $section): bool => Str::lower($section->name) === Str::lower($sectionName),
        );

        if ($gradeCode !== '') {
            $matches = $matches->filter(
                static fn (Section $section): bool => Str::lower($section->gradeLevel->code) === Str::lower($gradeCode),
            );
        }

        if ($schoolYearName !== '') {
            $matches = $matches->filter(
                static fn (Section $section): bool => Str::lower($section->schoolYear->name) === Str::lower($schoolYearName),
            );
        } elseif ($matches->count() > 1) {
            $currentMatches = $matches->filter(static fn (Section $section): bool => $section->schoolYear->is_current);
            if ($currentMatches->isNotEmpty()) {
                $matches = $currentMatches;
            }
        }

        if ($matches->isEmpty()) {
            $errors[] = "Section '{$sectionName}' could not be matched in this school.";

            return null;
        }

        if ($matches->count() > 1) {
            $errors[] = "Section '{$sectionName}' is ambiguous; include grade_level_code and school_year.";

            return null;
        }

        return $matches->first()->id;
    }

    /**
     * @param  array<string, string>  $rawData
     * @param  list<string>  $errors
     * @return array{
     *   guardian_first_name: string|null,
     *   guardian_last_name: string|null,
     *   guardian_email: string|null,
     *   guardian_phone: string|null,
     *   guardian_relationship: string|null
     * }
     */
    private function validateGuardian(array $rawData, array &$errors): array
    {
        $gFirst = trim($rawData['guardian_first_name'] ?? '');
        $gLast = trim($rawData['guardian_last_name'] ?? '');
        $gEmail = Str::lower(trim($rawData['guardian_email'] ?? ''));
        $gPhone = trim($rawData['guardian_phone'] ?? '');
        $gRel = Str::lower(trim($rawData['guardian_relationship'] ?? ''));

        $hasAnyGuardianData = $gFirst !== '' || $gLast !== '' || $gEmail !== '' || $gPhone !== '';

        if ($hasAnyGuardianData) {
            if ($gFirst === '') {
                $errors[] = 'guardian_first_name is required when guardian fields are supplied.';
            }

            if ($gLast === '') {
                $errors[] = 'guardian_last_name is required when guardian fields are supplied.';
            }

            if ($gEmail !== '' && filter_var($gEmail, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = "guardian_email '{$gEmail}' is invalid.";
            }

            if ($gRel !== '' && ! in_array($gRel, GuardianRelationship::values(), true)) {
                $errors[] = "guardian_relationship '{$gRel}' must be one of: ".implode(', ', GuardianRelationship::values()).'.';
            }
        }

        return [
            'guardian_first_name' => $gFirst !== '' ? $gFirst : null,
            'guardian_last_name' => $gLast !== '' ? $gLast : null,
            'guardian_email' => $gEmail !== '' ? $gEmail : null,
            'guardian_phone' => $gPhone !== '' ? $gPhone : null,
            'guardian_relationship' => $gRel !== '' ? $gRel : GuardianRelationship::Guardian->value,
        ];
    }
}
