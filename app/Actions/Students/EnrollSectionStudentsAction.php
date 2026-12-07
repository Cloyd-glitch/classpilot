<?php

namespace App\Actions\Students;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class EnrollSectionStudentsAction
{
    /**
     * Enroll a single active student into the given class, reactivating a dropped enrollment if present.
     */
    public function enrollStudent(SchoolClass $schoolClass, Student $student): Enrollment
    {
        return Enrollment::query()->updateOrCreate(
            [
                'school_id' => $schoolClass->school_id,
                'school_class_id' => $schoolClass->id,
                'student_id' => $student->id,
            ],
            [
                'status' => EnrollmentStatus::Enrolled,
                'enrolled_at' => now(),
                'dropped_at' => null,
            ],
        );
    }

    /**
     * Enroll all active students assigned to the class's section. Returns count of newly added or reactivated students.
     */
    public function syncFromSection(SchoolClass $schoolClass): int
    {
        return DB::transaction(function () use ($schoolClass): int {
            $activeStudents = Student::query()
                ->where('section_id', $schoolClass->section_id)
                ->where('status', StudentStatus::Active)
                ->get();

            $existingStudentIds = Enrollment::query()
                ->where('school_class_id', $schoolClass->id)
                ->where('status', EnrollmentStatus::Enrolled)
                ->pluck('student_id')
                ->all();

            $count = 0;

            foreach ($activeStudents as $student) {
                if (in_array($student->id, $existingStudentIds, true)) {
                    continue;
                }

                $this->enrollStudent($schoolClass, $student);
                $count++;
            }

            return $count;
        });
    }
}
