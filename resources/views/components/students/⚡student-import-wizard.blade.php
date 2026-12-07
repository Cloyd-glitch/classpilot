<?php

use App\Enums\StudentImportStatus;
use App\Jobs\CommitStudentImportJob;
use App\Jobs\ParseStudentImportPreviewJob;
use App\Models\School;
use App\Models\StudentImport;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $csvFile = null;

    public ?int $activeImportId = null;

    public string $rowFilter = 'all';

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

    public function mount(): void
    {
        Gate::authorize('viewAny', StudentImport::class);

        $latest = StudentImport::query()->latest()->first();
        $this->activeImportId = $latest?->id;
    }

    public function updatedRowFilter(): void
    {
        $this->resetPage();
    }

    public function selectImport(int $importId): void
    {
        $import = StudentImport::query()->findOrFail($importId);
        Gate::authorize('view', $import);

        $this->activeImportId = $import->id;
        $this->rowFilter = 'all';
        $this->resetPage();
    }

    public function uploadCsv(): void
    {
        Gate::authorize('create', StudentImport::class);

        $this->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $school = app(TenantContext::class)->school();
        $disk = config('filesystems.default');
        $path = $this->csvFile->store("imports/{$school->id}", $disk);

        $import = StudentImport::query()->create([
            'school_id' => $school->id,
            'uploaded_by_user_id' => auth()->id(),
            'original_filename' => $this->csvFile->getClientOriginalName(),
            'storage_path' => $path,
            'status' => StudentImportStatus::PendingPreview,
        ]);

        ParseStudentImportPreviewJob::dispatch($import->id, $school->id);

        $this->activeImportId = $import->id;
        $this->rowFilter = 'all';
        $this->reset('csvFile');
        $this->resetPage();
    }

    public function confirmImport(): void
    {
        if ($this->activeImportId === null) {
            return;
        }

        $import = StudentImport::query()->findOrFail($this->activeImportId);
        Gate::authorize('update', $import);

        if ($import->status !== StudentImportStatus::PreviewReady || $import->valid_rows === 0) {
            return;
        }

        $import->update(['status' => StudentImportStatus::Processing]);

        CommitStudentImportJob::dispatch($import->id, $import->school_id);
    }

    #[Computed]
    public function activeImport(): ?StudentImport
    {
        if ($this->activeImportId === null) {
            return null;
        }

        return StudentImport::query()->find($this->activeImportId);
    }

    #[Computed]
    public function recentImports()
    {
        return StudentImport::query()
            ->with('uploadedBy')
            ->latest()
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function previewRows()
    {
        $import = $this->activeImport;

        if ($import === null) {
            return collect();
        }

        $query = $import->rows()->orderBy('row_number');

        if ($this->rowFilter === 'errors') {
            $query->where('is_valid', false);
        } elseif ($this->rowFilter === 'valid') {
            $query->where('is_valid', true);
        }

        return $query->paginate(20);
    }
};
?>

<div class="space-y-6" @if ($this->activeImport?->status?->isInProgress()) wire:poll.1500ms @endif>
    <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-[var(--cp-text)]">Upload Student &amp; Guardian CSV</h2>
                <p class="mt-1 text-xs text-[var(--cp-text-muted)]">
                    Required columns: <code>student_number</code>, <code>first_name</code>, <code>last_name</code>. Optional: <code>email</code>, <code>school_year</code>, <code>grade_level_code</code>, <code>section_name</code>, and guardian fields.
                </p>
            </div>
            <a href="{{ route('students.imports.template') }}" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)]">
                Download CSV Template
            </a>
        </div>

        <form wire:submit="uploadCsv" class="mt-4 flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-60">
                <label for="csv_upload" class="block text-xs font-medium text-[var(--cp-text)]">CSV file (max 5 MB)</label>
                <input id="csv_upload" type="file" wire:model="csvFile" accept=".csv,text/csv" class="mt-1 block w-full text-sm text-[var(--cp-text-muted)]">
                @error('csvFile')
                    <p class="mt-1 text-xs text-[var(--cp-danger)]">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-50">
                <span wire:loading.remove wire:target="uploadCsv,csvFile">Parse &amp; Preview</span>
                <span wire:loading wire:target="uploadCsv,csvFile">Uploading...</span>
            </button>
        </form>
    </section>

    @if ($this->activeImport)
        @php($import = $this->activeImport)
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-4 border-b border-[var(--cp-border)] flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-[var(--cp-text)]">
                        Import #{{ $import->id }} — {{ $import->original_filename }}
                    </h2>
                    <p class="mt-0.5 text-xs text-[var(--cp-text-muted)]">
                        Status: <strong class="text-[var(--cp-text)]">{{ $import->status->label() }}</strong>
                        @if ($import->completed_at)
                            &middot; Finished {{ $import->completed_at->diffForHumans() }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($import->error_rows > 0)
                        <a href="{{ route('students.imports.errors', $import) }}" class="px-3 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger)] hover:bg-[var(--cp-danger-soft)]">
                            Download Error Report ({{ $import->error_rows }})
                        </a>
                    @endif

                    @if ($import->status === \App\Enums\StudentImportStatus::PreviewReady && $import->valid_rows > 0)
                        <button type="button" wire:click="confirmImport" class="px-4 py-1.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer">
                            Import {{ $import->valid_rows }} Valid Student(s)
                        </button>
                    @endif
                </div>
            </div>

            @if ($import->error_summary)
                <div class="m-5 rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger)]">
                    {{ $import->error_summary }}
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-5 border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)]">
                <div>
                    <div class="text-xs text-[var(--cp-text-muted)]">Total Rows</div>
                    <div class="text-lg font-semibold text-[var(--cp-text)]">{{ $import->total_rows }}</div>
                </div>
                <div>
                    <div class="text-xs text-[var(--cp-text-muted)]">Valid Rows</div>
                    <div class="text-lg font-semibold text-[var(--cp-success)]">{{ $import->valid_rows }}</div>
                </div>
                <div>
                    <div class="text-xs text-[var(--cp-text-muted)]">Errors</div>
                    <div class="text-lg font-semibold text-[var(--cp-danger)]">{{ $import->error_rows }}</div>
                </div>
                <div>
                    <div class="text-xs text-[var(--cp-text-muted)]">Imported</div>
                    <div class="text-lg font-semibold text-[var(--cp-primary)]">{{ $import->imported_rows }}</div>
                </div>
            </div>

            @if ($import->total_rows > 0)
                <div class="px-5 py-3 border-b border-[var(--cp-border)] flex items-center gap-2 text-xs">
                    <span class="text-[var(--cp-text-muted)]">Show:</span>
                    @foreach (['all' => 'All', 'errors' => 'Errors only', 'valid' => 'Valid only'] as $key => $label)
                        <button type="button" wire:click="$set('rowFilter', '{{ $key }}')" class="px-2.5 py-1 rounded-[var(--cp-radius-sm)] cursor-pointer {{ $rowFilter === $key ? 'bg-[var(--cp-primary-soft)] text-[var(--cp-primary)] font-medium' : 'text-[var(--cp-text-muted)] hover:bg-[var(--cp-surface-muted)]' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[var(--cp-surface-muted)] text-xs uppercase tracking-wide text-[var(--cp-text-muted)] border-b border-[var(--cp-border)]">
                            <tr>
                                <th class="px-4 py-2 font-medium">Row</th>
                                <th class="px-4 py-2 font-medium">Student ID</th>
                                <th class="px-4 py-2 font-medium">Name</th>
                                <th class="px-4 py-2 font-medium">Section</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                                <th class="px-4 py-2 font-medium">Validation / Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cp-border)]">
                            @foreach ($this->previewRows as $row)
                                <tr>
                                    <td class="px-4 py-2 font-mono text-xs text-[var(--cp-text-muted)]">{{ $row->row_number }}</td>
                                    <td class="px-4 py-2 font-mono text-xs">{{ $row->raw_data['student_number'] ?? '—' }}</td>
                                    <td class="px-4 py-2">{{ trim(($row->raw_data['first_name'] ?? '').' '.($row->raw_data['last_name'] ?? '')) ?: '—' }}</td>
                                    <td class="px-4 py-2 text-[var(--cp-text-muted)]">{{ $row->raw_data['section_name'] ?? '—' }}</td>
                                    <td class="px-4 py-2">
                                        @if ($row->is_valid)
                                            <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]">
                                                {{ $row->status->label() }}
                                            </span>
                                        @else
                                            <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger)]">
                                                Invalid
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-xs {{ $row->is_valid ? 'text-[var(--cp-text-muted)]' : 'text-[var(--cp-danger)]' }}">
                                        {{ $row->errors ? implode(' ', $row->errors) : 'Ready' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($this->previewRows->hasPages())
                    <div class="px-4 py-3 border-t border-[var(--cp-border)]">
                        {{ $this->previewRows->links() }}
                    </div>
                @endif
            @endif
        </section>
    @endif

    @if ($this->recentImports->isNotEmpty())
        <section class="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] overflow-hidden">
            <div class="px-5 py-3 border-b border-[var(--cp-border)]">
                <h2 class="text-sm font-semibold text-[var(--cp-text)]">Recent Imports</h2>
            </div>
            <div class="divide-y divide-[var(--cp-border)] text-sm">
                @foreach ($this->recentImports as $past)
                    <div class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <button type="button" wire:click="selectImport({{ $past->id }})" class="font-medium text-[var(--cp-primary)] hover:underline cursor-pointer">
                                #{{ $past->id }} · {{ $past->original_filename }}
                            </button>
                            <span class="ml-2 text-xs text-[var(--cp-text-muted)]">
                                {{ $past->status->label() }} · {{ $past->imported_rows }}/{{ $past->total_rows }} imported
                            </span>
                        </div>
                        @if ($past->error_rows > 0)
                            <a href="{{ route('students.imports.errors', $past) }}" class="text-xs text-[var(--cp-danger)] hover:underline">
                                Errors CSV ({{ $past->error_rows }})
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
