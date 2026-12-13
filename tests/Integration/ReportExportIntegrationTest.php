<?php

use App\Enums\AttendanceStatus;
use App\Enums\ReportExportStatus;
use App\Enums\ReportType;
use App\Models\Enrollment;
use App\Models\ReportExport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

it('generates attendance summary and report card pdfs through the real redis queue worker', function (): void {
    Storage::fake('local');

    $school = School::factory()->create(['name' => 'Redis Reports School']);
    $teacher = User::factory()->forSchool($school)->teacher()->create();
    $schoolClass = SchoolClass::factory()->forSchool($school)->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->forSchool($school)->create(['section_id' => $schoolClass->section_id]);
    Enrollment::factory()->forClass($schoolClass)->create(['student_id' => $student->id]);

    app(TenantContext::class)->runForSchool(
        $school,
        fn () => Section::query()->whereKey($schoolClass->section_id)->update(['adviser_user_id' => $teacher->id]),
    );

    $this->actingAs($teacher)
        ->post("/classes/{$schoolClass->id}/attendance", [
            'recorded_date' => '2026-10-18',
            'entries' => [
                $student->id => ['status' => AttendanceStatus::Late->value, 'remarks' => ''],
            ],
        ])
        ->assertRedirect();

    $previousQueue = config('queue.default');
    config(['queue.default' => 'redis']);
    Redis::connection()->del('queues:default');

    try {
        $this->actingAs($teacher)
            ->post('/reports', ['type' => ReportType::AttendanceSummary->value, 'school_class_id' => $schoolClass->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($teacher)
            ->post('/reports', [
                'type' => ReportType::ReportCard->value,
                'term_id' => $schoolClass->term_id,
                'section_id' => $schoolClass->section_id,
            ])
            ->assertSessionHasNoErrors();

        expect(Queue::connection('redis')->size('default'))->toBe(2);

        $this->actingAs($teacher)->get('/reports')->assertOk()->assertSee('Queued')->assertDontSee('Download PDF');

        Artisan::call('queue:work', [
            'connection' => 'redis',
            '--stop-when-empty' => true,
            '--tries' => 1,
        ]);

        $reportExports = app(TenantContext::class)->runForSchool($school, fn () => ReportExport::query()->orderBy('id')->get());

        expect($reportExports)->toHaveCount(2);

        foreach ($reportExports as $reportExport) {
            expect($reportExport->status)->toBe(ReportExportStatus::Completed)
                ->and($reportExport->file_size)->toBeGreaterThan(0);

            Storage::disk('local')->assertExists($reportExport->storage_path);

            $this->actingAs($teacher)
                ->get(route('reports.download', $reportExport))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->actingAs($teacher)
            ->get('/reports')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('reports/Index')
                ->where('reportExports.data.0.isDownloadable', true));
    } finally {
        Redis::connection()->del('queues:default');
        config(['queue.default' => $previousQueue]);
    }
});
