<?php

use App\Models\ReportExport;
use App\Models\School;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $studentId = null;

    public function boot(): void
    {
        $context = app(TenantContext::class);

        if ($context->hasSchool()) {
            return;
        }

        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null || ! $user->is_active || $user->isSuperAdmin() || $user->school_id === null) {
            return;
        }

        $school = School::query()->find($user->school_id);

        if ($school !== null && $school->is_active) {
            $context->set($school);
        }
    }

    public function deleteExport(int $reportExportId): void
    {
        $reportExport = ReportExport::query()->findOrFail($reportExportId);

        Gate::authorize('delete', $reportExport);

        $reportExport->delete();
        unset($this->reportExports);
    }

    /**
     * School admins see every export in the school; everyone else sees only their own requests.
     */
    #[Computed]
    public function reportExports(): LengthAwarePaginator
    {
        /** @var User $user */
        $user = auth()->user();

        $query = ReportExport::query()->with('requestedBy')->latest('id');

        if ($this->studentId !== null) {
            $query->where('student_id', $this->studentId)->where('requested_by_user_id', $user->id);
        } elseif (! $user->isSchoolAdmin()) {
            $query->where('requested_by_user_id', $user->id);
        }

        $paginator = $query->paginate(10);

        $paginator->setCollection(
            $paginator->getCollection()->filter(fn (ReportExport $reportExport): bool => $user->can('view', $reportExport))->values(),
        );

        return $paginator;
    }

    #[Computed]
    public function hasExportsInProgress(): bool
    {
        return $this->reportExports->getCollection()
            ->contains(fn (ReportExport $reportExport): bool => $reportExport->status->isInProgress());
    }
};
?>

<div @if ($this->hasExportsInProgress) wire:poll.2s @endif>
    <div class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <caption class="sr-only">Generated reports</caption>
                <thead class="bg-[var(--cp-surface-muted)] text-left text-xs font-medium text-[var(--cp-text-muted)]">
                    <tr>
                        <th scope="col" class="px-4 py-2.5">Report</th>
                        <th scope="col" class="px-4 py-2.5">Requested</th>
                        <th scope="col" class="px-4 py-2.5">Status</th>
                        <th scope="col" class="px-4 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--cp-border)]">
                    @forelse ($this->reportExports as $reportExport)
                        <tr wire:key="report-export-{{ $reportExport->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-[var(--cp-text)]">{{ $reportExport->title }}</div>
                                <div class="text-xs text-[var(--cp-text-muted)]">
                                    {{ $reportExport->type->label() }}
                                    @if ($reportExport->date_from || $reportExport->date_to)
                                        &middot; {{ $reportExport->date_from?->toFormattedDateString() ?? 'Start' }} – {{ $reportExport->date_to?->toFormattedDateString() ?? 'Today' }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-[var(--cp-text-muted)]">
                                {{ $reportExport->created_at->diffForHumans() }}
                                @if ($studentId === null)
                                    <div>by {{ $reportExport->requestedBy?->name ?? 'Unknown' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusClass = match ($reportExport->status) {
                                        \App\Enums\ReportExportStatus::Completed => 'bg-[var(--cp-success-soft)] text-[var(--cp-text)] border-[var(--cp-success)]',
                                        \App\Enums\ReportExportStatus::Failed => 'bg-[var(--cp-danger-soft)] text-[var(--cp-danger)] border-[var(--cp-danger)]',
                                        default => 'bg-[var(--cp-surface-muted)] text-[var(--cp-text-muted)] border-[var(--cp-border)]',
                                    };
                                @endphp
                                <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border {{ $statusClass }}">
                                    {{ $reportExport->status->label() }}
                                </span>
                                @if ($reportExport->error_message)
                                    <div class="mt-1 text-xs text-[var(--cp-danger)]">{{ $reportExport->error_message }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($reportExport->isDownloadable())
                                        <a href="{{ route('reports.download', $reportExport) }}" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)]">
                                            Download PDF<span class="sr-only">: {{ $reportExport->title }}</span>
                                        </a>
                                    @endif
                                    @if (! $reportExport->status->isInProgress())
                                        <button type="button" wire:click="deleteExport({{ $reportExport->id }})" wire:confirm="Delete this report?" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer">
                                            Delete<span class="sr-only">: {{ $reportExport->title }}</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-sm text-[var(--cp-text-muted)]">No reports generated yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($this->reportExports->hasPages())
        <div class="mt-3">{{ $this->reportExports->links() }}</div>
    @endif
</div>
