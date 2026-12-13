<?php

namespace App\Http\Controllers\Announcements;

use App\Enums\AnnouncementAudience;
use App\Http\Controllers\Controller;
use App\Http\Requests\Announcements\SaveAnnouncementRequest;
use App\Jobs\SendAnnouncementEmailJob;
use App\Models\Announcement;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\Communication\TenantScopeVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request, TenantScopeVisibility $visibility): Response
    {
        Gate::authorize('viewAny', Announcement::class);

        /** @var User $user */
        $user = $request->user();
        $audienceFilter = $request->query('audience');
        $selectedAudience = is_string($audienceFilter) && AnnouncementAudience::tryFrom($audienceFilter) !== null
            ? $audienceFilter
            : '';
        $search = trim((string) $request->query('search', ''));

        $announcements = Announcement::query()
            ->with(['author', 'section', 'schoolClass.subject'])
            ->when($selectedAudience !== '', fn ($query) => $query->where('audience', $selectedAudience))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('title', 'ilike', $like)
                        ->orWhere('body', 'ilike', $like);
                });
            })
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->latest('id')
            ->get()
            ->filter(static fn (Announcement $announcement): bool => $visibility->canViewAnnouncement($user, $announcement))
            ->values();

        $manageableClassIds = $visibility->manageableClassIdsFor($user);
        $manageableSectionIds = $visibility->manageableSectionIdsFor($user);

        $manageableAudiences = $user->isSchoolAdmin()
            ? AnnouncementAudience::cases()
            : array_values(array_filter([
                $manageableClassIds !== [] ? AnnouncementAudience::SchoolClass : null,
                $manageableSectionIds !== [] ? AnnouncementAudience::Section : null,
            ]));

        return Inertia::render('announcements/Index', [
            'announcements' => $announcements->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'isPinned' => (bool) $announcement->is_pinned,
                'audienceSummary' => $announcement->audienceSummary(),
                'authorName' => $announcement->author->name,
                'publishedAtLabel' => $announcement->published_at?->toFormattedDateString(),
                'emailDispatched' => $announcement->email_dispatched_at !== null,
                'emailRecipientsCount' => $announcement->email_recipients_count,
                'canUpdate' => $user->can('update', $announcement),
                'canDelete' => $user->can('delete', $announcement),
            ])->values()->all(),
            'selectedAudience' => $selectedAudience,
            'search' => $search,
            'audiences' => array_map(static fn (AnnouncementAudience $audience): array => [
                'value' => $audience->value,
                'label' => $audience->label(),
            ], AnnouncementAudience::cases()),
            'canCreate' => $user->can('create', Announcement::class) && $manageableAudiences !== [],
            'isSchoolAdmin' => $user->isSchoolAdmin(),
            'manageableAudiences' => array_map(static fn (AnnouncementAudience $audience): array => [
                'value' => $audience->value,
                'label' => $audience->label(),
            ], $manageableAudiences),
            'manageableClasses' => $manageableClassIds !== []
                ? SchoolClass::query()->with(['subject', 'section'])->whereIn('id', $manageableClassIds)->get()
                    ->map(fn (SchoolClass $classItem): array => [
                        'id' => $classItem->id,
                        'label' => "{$classItem->subject->code} · {$classItem->subject->name} ({$classItem->section->name})",
                    ])->values()->all()
                : [],
            'manageableSections' => $manageableSectionIds !== []
                ? Section::query()->with('gradeLevel')->whereIn('id', $manageableSectionIds)->get()
                    ->map(fn (Section $section): array => [
                        'id' => $section->id,
                        'label' => "{$section->gradeLevel->name} — {$section->name}",
                    ])->values()->all()
                : [],
        ]);
    }

    public function store(SaveAnnouncementRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $audience = AnnouncementAudience::from((string) $request->input('audience'));

        $classId = $audience === AnnouncementAudience::SchoolClass && $request->filled('school_class_id')
            ? $request->integer('school_class_id')
            : null;
        $sectionId = $audience === AnnouncementAudience::Section && $request->filled('section_id')
            ? $request->integer('section_id')
            : null;

        if ($classId !== null && $sectionId === null) {
            $sectionId = SchoolClass::query()->whereKey($classId)->value('section_id');
        }

        $announcement = Announcement::query()->create([
            'author_user_id' => $user->id,
            'section_id' => $sectionId,
            'school_class_id' => $classId,
            'title' => (string) $request->input('title'),
            'body' => (string) $request->input('body'),
            'audience' => $audience->value,
            'is_pinned' => $user->isSchoolAdmin() && $request->boolean('is_pinned'),
            'published_at' => now(),
        ]);

        if ($request->boolean('send_email')) {
            SendAnnouncementEmailJob::dispatch($announcement->id, (int) $user->school_id);
        }

        $message = $request->boolean('send_email')
            ? "Announcement '{$announcement->title}' published and email queued."
            : "Announcement '{$announcement->title}' published.";

        return redirect()
            ->route('announcements.index')
            ->with('status', $message);
    }

    public function togglePin(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);

        $announcement->update([
            'is_pinned' => ! $announcement->is_pinned,
        ]);

        return back()->with(
            'status',
            $announcement->is_pinned ? 'Announcement pinned.' : 'Announcement unpinned.',
        );
    }

    public function sendEmail(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);

        if ($announcement->email_dispatched_at !== null) {
            return back()->with('status', 'Email notification was already dispatched for this announcement.');
        }

        SendAnnouncementEmailJob::dispatch($announcement->id, (int) $announcement->school_id);

        return back()->with('status', "Email delivery queued for '{$announcement->title}'.");
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);

        $title = $announcement->title;
        $announcement->delete();

        return back()->with('status', "Announcement '{$title}' deleted.");
    }
}
