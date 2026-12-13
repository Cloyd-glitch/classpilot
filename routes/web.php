<?php

use App\Http\Controllers\Academics\AcademicOverviewController;
use App\Http\Controllers\Academics\GradeLevelController;
use App\Http\Controllers\Academics\SchoolClassController;
use App\Http\Controllers\Academics\SchoolYearController;
use App\Http\Controllers\Academics\SectionController;
use App\Http\Controllers\Academics\SubjectController;
use App\Http\Controllers\Academics\TermController;
use App\Http\Controllers\Admin\SchoolOverviewController;
use App\Http\Controllers\Announcements\AnnouncementController;
use App\Http\Controllers\Attendance\ClassAttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\InvitationAcceptanceController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\SchoolRegistrationController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Essays\EssayReviewController;
use App\Http\Controllers\Grades\ClassGradebookController;
use App\Http\Controllers\Grades\SchoolFormulaController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PortalReportCardController;
use App\Http\Controllers\Quizzes\QuizController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Students\EnrollmentController;
use App\Http\Controllers\Students\GuardianLinkController;
use App\Http\Controllers\Students\StudentController;
use App\Http\Controllers\Students\StudentImportController;
use App\Http\Controllers\Tenancy\InvitationController;
use App\Http\Controllers\Tenancy\SchoolSettingsController;
use App\Http\Controllers\Tenancy\TeamController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('welcome/Index'))->name('home');

Route::get('/pricing', fn () => Inertia::render('site/Pricing'))->name('site.pricing');
Route::get('/features', fn () => Inertia::render('site/Features'))->name('site.features');
Route::get('/faq', fn () => Inertia::render('site/Faq'))->name('site.faq');
Route::get('/contact', fn () => Inertia::render('site/Contact'))->name('site.contact');
Route::get('/terms', fn () => Inertia::render('site/Terms'))->name('site.terms');
Route::get('/privacy', fn () => Inertia::render('site/Privacy'))->name('site.privacy');

Route::get('/health', function (): JsonResponse {
    try {
        DB::connection()->select('SELECT 1');

        return response()->json([
            'status' => 'ok',
            'database' => DB::getDefaultConnection(),
        ]);
    } catch (Throwable) {
        return response()->json([
            'status' => 'error',
            'database' => 'unreachable',
        ], 503);
    }
})->name('health');

Route::middleware('guest')->group(function (): void {
    Route::get('/register-school', [SchoolRegistrationController::class, 'create'])->name('register-school.create');
    Route::post('/register-school', [SchoolRegistrationController::class, 'store'])
        ->middleware('throttle:register-school')
        ->name('register-school.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}', [InvitationAcceptanceController::class, 'store'])
    ->middleware('throttle:invitations-accept')
    ->name('invitations.accept');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:verification-resend')
        ->name('verification.send');
});

Route::middleware(['auth', 'tenant', 'verified'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/inertia-check', fn () => Inertia::render('InertiaCheck'))->name('inertia-check');
    Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
    Route::post('/portal/report-cards', [PortalReportCardController::class, 'store'])
        ->middleware('throttle:report-exports')
        ->name('portal.report-cards.store');

    Route::get('/reports', [ReportExportController::class, 'index'])->name('reports.index');
    Route::post('/reports', [ReportExportController::class, 'store'])
        ->middleware('throttle:report-exports')
        ->name('reports.store');
    Route::get('/reports/{reportExport}/download', [ReportExportController::class, 'download'])->name('reports.download');
    Route::delete('/reports/{reportExport}', [ReportExportController::class, 'destroy'])->name('reports.destroy');

    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::patch('/team/members/{member}', [TeamController::class, 'update'])->name('team.members.update');

    Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
    Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('invitations.resend');
    Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

    Route::get('/settings/school', [SchoolSettingsController::class, 'edit'])->name('settings.school.edit');
    Route::patch('/settings/school', [SchoolSettingsController::class, 'update'])->name('settings.school.update');
    Route::patch('/settings/school/formula', [SchoolFormulaController::class, 'update'])->name('settings.school.formula.update');

    Route::get('/settings/billing', [BillingController::class, 'edit'])->name('billing.edit');
    Route::post('/settings/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::post('/settings/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');

    Route::get('/academics', AcademicOverviewController::class)->name('academics.index');
    Route::post('/academics/school-years', [SchoolYearController::class, 'store'])->name('academics.school-years.store');
    Route::patch('/academics/school-years/{schoolYear}/current', [SchoolYearController::class, 'setCurrent'])->name('academics.school-years.current');
    Route::delete('/academics/school-years/{schoolYear}', [SchoolYearController::class, 'destroy'])->name('academics.school-years.destroy');

    Route::post('/academics/terms', [TermController::class, 'store'])->name('academics.terms.store');
    Route::patch('/academics/terms/{term}/current', [TermController::class, 'setCurrent'])->name('academics.terms.current');
    Route::delete('/academics/terms/{term}', [TermController::class, 'destroy'])->name('academics.terms.destroy');

    Route::post('/academics/grade-levels', [GradeLevelController::class, 'store'])->name('academics.grade-levels.store');
    Route::delete('/academics/grade-levels/{gradeLevel}', [GradeLevelController::class, 'destroy'])->name('academics.grade-levels.destroy');

    Route::post('/academics/sections', [SectionController::class, 'store'])->name('academics.sections.store');
    Route::delete('/academics/sections/{section}', [SectionController::class, 'destroy'])->name('academics.sections.destroy');

    Route::post('/academics/subjects', [SubjectController::class, 'store'])->name('academics.subjects.store');
    Route::delete('/academics/subjects/{subject}', [SubjectController::class, 'destroy'])->name('academics.subjects.destroy');

    Route::get('/classes', [SchoolClassController::class, 'index'])->name('classes.index');
    Route::post('/classes', [SchoolClassController::class, 'store'])->name('classes.store');
    Route::get('/classes/{schoolClass}', [SchoolClassController::class, 'show'])->name('classes.show');
    Route::get('/classes/{schoolClass}/quizzes', [QuizController::class, 'index'])->name('classes.quizzes.index');
    Route::post('/classes/{schoolClass}/quizzes', [QuizController::class, 'store'])
        ->middleware('throttle:quiz-generation')
        ->name('classes.quizzes.store');
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::get('/quizzes/{quiz}/print', [QuizController::class, 'print'])->name('quizzes.print');
    Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::get('/classes/{schoolClass}/essay-review', [EssayReviewController::class, 'create'])->name('classes.essay-review.create');
    Route::post('/classes/{schoolClass}/essay-review', [EssayReviewController::class, 'store'])
        ->middleware('throttle:essay-reviews')
        ->name('classes.essay-review.store');
    Route::get('/classes/{schoolClass}/essay-review/result', [EssayReviewController::class, 'result'])->name('classes.essay-review.result');
    Route::get('/classes/{schoolClass}/attendance', [ClassAttendanceController::class, 'index'])->name('classes.attendance.index');
    Route::post('/classes/{schoolClass}/attendance', [ClassAttendanceController::class, 'store'])->name('classes.attendance.store');
    Route::get('/classes/{schoolClass}/gradebook', [ClassGradebookController::class, 'index'])->name('classes.gradebook.index');
    Route::post('/classes/{schoolClass}/gradebook/categories', [ClassGradebookController::class, 'storeCategory'])->name('classes.gradebook.categories.store');
    Route::delete('/classes/{schoolClass}/gradebook/categories/{category}', [ClassGradebookController::class, 'destroyCategory'])->name('classes.gradebook.categories.destroy');
    Route::post('/classes/{schoolClass}/gradebook/assessments', [ClassGradebookController::class, 'storeAssessment'])->name('classes.gradebook.assessments.store');
    Route::delete('/classes/{schoolClass}/gradebook/assessments/{assessment}', [ClassGradebookController::class, 'destroyAssessment'])->name('classes.gradebook.assessments.destroy');
    Route::post('/classes/{schoolClass}/gradebook/formula', [ClassGradebookController::class, 'saveFormula'])->name('classes.gradebook.formula.save');
    Route::delete('/classes/{schoolClass}/gradebook/formula', [ClassGradebookController::class, 'resetFormula'])->name('classes.gradebook.formula.reset');
    Route::post('/classes/{schoolClass}/gradebook/scores', [ClassGradebookController::class, 'saveScores'])->name('classes.gradebook.scores.save');
    Route::delete('/classes/{schoolClass}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

    Route::get('/audit-logs', AuditLogController::class)->name('audit-logs.index');

    Route::post('/classes/{schoolClass}/enrollments', [EnrollmentController::class, 'store'])->name('classes.enrollments.store');
    Route::post('/classes/{schoolClass}/enrollments/sync-section', [EnrollmentController::class, 'syncSection'])->name('classes.enrollments.sync-section');
    Route::patch('/classes/{schoolClass}/enrollments/{enrollment}/drop', [EnrollmentController::class, 'drop'])->name('classes.enrollments.drop');

    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/imports', [StudentImportController::class, 'index'])->name('students.imports.index');
    Route::post('/students/imports', [StudentImportController::class, 'store'])->name('students.imports.store');
    Route::post('/students/imports/{studentImport}/confirm', [StudentImportController::class, 'confirm'])->name('students.imports.confirm');
    Route::get('/students/imports/template.csv', [StudentImportController::class, 'template'])->name('students.imports.template');
    Route::get('/students/imports/{studentImport}/errors.csv', [StudentImportController::class, 'errors'])->name('students.imports.errors');
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::patch('/students/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

    Route::post('/students/{student}/guardians', [GuardianLinkController::class, 'store'])->name('students.guardians.store');
    Route::delete('/students/{student}/guardians/{guardian}', [GuardianLinkController::class, 'destroy'])->name('students.guardians.destroy');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::patch('/calendar/events/{schoolEvent}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{schoolEvent}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::patch('/announcements/{announcement}/pin', [AnnouncementController::class, 'togglePin'])->name('announcements.pin');
    Route::post('/announcements/{announcement}/send-email', [AnnouncementController::class, 'sendEmail'])->name('announcements.send-email');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

Route::middleware(['auth', 'super_admin', 'verified'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/schools', [SchoolOverviewController::class, 'index'])->name('schools.index');
    Route::patch('/schools/{school}/toggle', [SchoolOverviewController::class, 'toggleActive'])->name('schools.toggle');
});
