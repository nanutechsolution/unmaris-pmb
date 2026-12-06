<?php

namespace App\Livewire\Admin\Committees;

use App\Enums\CommitteeDecreeType;
use App\Enums\CommitteeMemberStatus;
use App\Enums\CommitteePosition;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\User;
use App\Services\CommitteeService;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Kepanitiaan', 'section' => 'Master PMB'])]
class Index extends Component
{
    #[Url(history: true)]
    public string $academic_year = '';

    public ?int $selectedId = null;

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, mixed> */
    public array $memberForm = [];

    public bool $showDuplicate = false;

    /** @var array<string, mixed> */
    public array $duplicateForm = [];

    public bool $showHistory = false;

    public string $historyUserId = '';

    public bool $showDecree = false;

    /** @var array<string, mixed> */
    public array $decreeForm = [];

    public string $confirmKind = '';

    public ?int $confirmingId = null;

    public string $confirmName = '';

    public bool $confirmCurrentState = false;

    public function mount(): void
    {
        Gate::authorize('committees.manage');

        $activeYearId = AdmissionPeriod::current()?->academic_year_id
            ?? AcademicYear::active()?->id
            ?? AcademicYear::query()->orderByDesc('starts_on')->value('id');

        if ($this->academic_year === '' || ! AcademicYear::query()->whereKey($this->academic_year)->exists()) {
            $this->academic_year = (string) ($activeYearId ?? '');
        }

        $this->selectedId = $this->firstCommitteeId();

        $this->resetCommitteeForm();
        $this->resetMemberForm();
        $this->resetDuplicateForm();
        $this->resetDecreeForm();
    }

    public function updatedAcademicYear(): void
    {
        Gate::authorize('committees.manage');

        if (! AcademicYear::query()->whereKey($this->academic_year)->exists()) {
            $this->academic_year = '';
        }

        $this->selectedId = $this->firstCommitteeId();
        $this->resetMemberForm();
        $this->resetErrorBag();
    }

    public function selectCommittee(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = Committee::query()->find($id);
        abort_unless($committee && (int) $this->academic_year === $committee->academic_year_id, 404);

        $this->selectedId = $committee->id;
        $this->resetMemberForm();
        $this->resetErrorBag();
    }

    public function create(): void
    {
        Gate::authorize('committees.manage');
        $this->resetCommitteeForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->committeeInCurrentYear($id);

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan yang diarsipkan bersifat read-only. Batalkan arsip sebelum mengubahnya.');

            return;
        }

        $this->editingId = $committee->id;
        $this->form = [
            'name' => $committee->name,
            'description' => $committee->description,
            'decree_number' => $committee->decree_number,
            'decree_date' => $committee->decree_date?->format('Y-m-d'),
            'is_active' => (bool) $committee->is_active,
        ];
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('committees.manage');

        // Resolve the edited row through the selected academic year so a
        // manipulated editingId can never rewrite a committee of another
        // period.
        $editing = $this->editingId ? $this->committeeInCurrentYear($this->editingId) : null;

        if ($editing?->isArchived()) {
            $this->addError('action', 'Kepanitiaan yang diarsipkan bersifat read-only. Batalkan arsip sebelum mengubahnya.');

            return;
        }

        // A committee never moves between academic years. When editing, keep
        // the original year so the previous structure cannot be rewritten.
        $academicYearId = $editing?->academic_year_id ?? (int) $this->academic_year;

        if (! $academicYearId || ! AcademicYear::query()->whereKey($academicYearId)->exists()) {
            $this->addError('form.name', 'Pilih tahun akademik terlebih dahulu.');

            return;
        }

        $validated = $this->validate([
            'form.name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('committees', 'name')
                    ->where('academic_year_id', $academicYearId)
                    ->ignore($this->editingId),
            ],
            'form.description' => ['nullable', 'string', 'max:2000'],
            'form.decree_number' => ['nullable', 'string', 'max:100'],
            'form.decree_date' => ['nullable', 'date'],
            'form.is_active' => ['boolean'],
        ], [
            'form.name.unique' => 'Nama kepanitiaan sudah ada pada tahun akademik ini.',
        ]);

        $committee = Committee::updateOrCreate(
            ['id' => $this->editingId],
            [
                'academic_year_id' => $academicYearId,
                'name' => $validated['form']['name'],
                'description' => $validated['form']['description'] ?: null,
                'decree_number' => $validated['form']['decree_number'] ?: null,
                'decree_date' => $validated['form']['decree_date'] ?: null,
                'is_active' => (bool) $validated['form']['is_active'],
            ],
        );

        $this->academic_year = (string) $committee->academic_year_id;
        $this->selectedId = $committee->id;
        session()->flash('status', $this->editingId ? 'Kepanitiaan berhasil diperbarui.' : 'Kepanitiaan berhasil dibuat.');

        $this->closeCommitteeForm();
    }

    public function openConfirmToggle(int $id): void
    {
        $committee = $this->committeeInCurrentYear($id);

        $this->confirmKind = 'committee';
        $this->confirmingId = $committee->id;
        $this->confirmName = $committee->name;
        $this->confirmCurrentState = (bool) $committee->is_active;
        $this->resetErrorBag('action');
    }

    public function openConfirmPublicContact(int $memberId): void
    {
        $member = $this->selectedCommittee()->members()->with('user')->find($memberId);

        if (! $member) {
            $this->addError('action', 'Anggota kepanitiaan tidak ditemukan.');

            return;
        }

        $this->confirmKind = 'public';
        $this->confirmingId = $member->id;
        $this->confirmName = $member->user?->name ?? 'Anggota';
        $this->confirmCurrentState = (bool) $member->is_public_contact;
        $this->resetErrorBag('action');
    }

    public function closeConfirm(): void
    {
        $this->confirmKind = '';
        $this->confirmingId = null;
        $this->resetErrorBag('action');
    }

    public function confirmAction(): void
    {
        if (! $this->confirmingId) {
            return;
        }

        try {
            if ($this->confirmKind === 'public') {
                $this->togglePublicContact($this->confirmingId);
            } else {
                $this->toggleActive($this->confirmingId);
            }
        } catch (AuthorizationException) {
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk melakukan tindakan ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->committeeInCurrentYear($id);

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan yang diarsipkan tidak dapat diaktifkan. Batalkan arsip terlebih dahulu.');

            return;
        }

        $committee->forceFill(['is_active' => ! $committee->is_active])->save();

        session()->flash('status', 'Status kepanitiaan '.$committee->name.' diperbarui.');
    }

    public function archive(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->committeeInCurrentYear($id);

        if ($committee->isArchived()) {
            return;
        }

        $committee->forceFill([
            'archived_at' => now(),
            'is_active' => false,
        ])->save();

        session()->flash('status', 'Kepanitiaan '.$committee->name.' diarsipkan. Riwayat anggota tetap tersimpan.');
    }

    public function unarchive(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->committeeInCurrentYear($id);

        if (! $committee->isArchived()) {
            return;
        }

        $committee->forceFill([
            'archived_at' => null,
            'is_active' => false,
        ])->save();

        session()->flash('status', 'Arsip kepanitiaan '.$committee->name.' dibatalkan. Statusnya kembali menjadi draft.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->committeeInCurrentYear($id);

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan yang sudah diarsipkan tidak dapat dihapus. Riwayatnya harus tetap tersimpan.');

            return;
        }

        if ($committee->members()->exists()) {
            $this->addError('action', 'Kepanitiaan yang sudah memiliki anggota tidak dapat dihapus. Gunakan Arsipkan agar riwayatnya tetap tersimpan.');

            return;
        }

        if ($committee->decrees()->exists()) {
            $this->addError('action', 'Kepanitiaan yang sudah memiliki SK tidak dapat dihapus. Gunakan Arsipkan agar dokumennya tetap tersimpan.');

            return;
        }

        if ($committee->is_active) {
            $this->addError('action', 'Kepanitiaan aktif tidak dapat dihapus. Gunakan Arsipkan agar riwayatnya tetap tersimpan.');

            return;
        }

        $committee->delete();

        if ($this->selectedId === $id) {
            $this->selectedId = $this->firstCommitteeId();
        }

        session()->flash('status', 'Draft kepanitiaan berhasil dihapus.');
    }

    public function addMember(): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan diarsipkan. Batalkan arsip sebelum menambah anggota.');

            return;
        }

        $validated = $this->validate([
            'memberForm.user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
                // Only block a second *active* assignment. An ended assignment
                // may be followed by a new term for the same user.
                Rule::unique('committee_members', 'user_id')
                    ->where('committee_id', $committee->id)
                    ->where('status', CommitteeMemberStatus::Active->value),
            ],
            'memberForm.position' => ['required', Rule::in(array_keys(CommitteePosition::options()))],
            'memberForm.joined_at' => ['nullable', 'date'],
            'memberForm.notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'memberForm.user_id.unique' => 'Pengguna ini masih memiliki penugasan aktif pada kepanitiaan tersebut.',
        ]);

        CommitteeMember::create([
            'committee_id' => $committee->id,
            'user_id' => (int) $validated['memberForm']['user_id'],
            'position' => $validated['memberForm']['position'],
            'status' => 'active',
            'joined_at' => $validated['memberForm']['joined_at'] ?: now()->toDateString(),
            'notes' => $validated['memberForm']['notes'] ?: null,
        ]);

        session()->flash('status', 'Anggota kepanitiaan berhasil ditambahkan.');
        $this->resetMemberForm();
    }

    public function updateMemberPosition(int $memberId, string $position): void
    {
        Gate::authorize('committees.manage');

        $validated = validator(
            ['position' => $position],
            ['position' => ['required', Rule::in(array_keys(CommitteePosition::options()))]],
        )->validate();

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan diarsipkan. Jabatan tidak dapat diubah.');

            return;
        }

        $member = $committee->members()->find($memberId);
        abort_unless($member, 404);

        if (! $member->isActive()) {
            $this->addError('action', 'Penugasan yang sudah berakhir tidak dapat diubah. Riwayat jabatannya tetap tersimpan.');

            return;
        }

        $member->position = $validated['position'];
        $member->save();

        session()->flash('status', 'Jabatan '.$member->user->name.' berhasil diperbarui.');
    }

    public function togglePublicContact(int $memberId): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan diarsipkan. Kontak publik tidak dapat diubah.');

            return;
        }

        $member = $committee->members()->find($memberId);
        abort_unless($member, 404);

        if (! $member->isActive()) {
            $this->addError('action', 'Hanya anggota aktif yang dapat ditampilkan sebagai kontak publik.');

            return;
        }

        $member->forceFill(['is_public_contact' => ! $member->is_public_contact])->save();

        $name = $member->user?->name ?? 'Anggota';

        Audit::log(
            'committees.public_contact_toggled',
            ($member->is_public_contact ? 'Menampilkan ' : 'Menyembunyikan ').$name.' pada kontak publik.',
            [
                'committee_id' => $committee->id,
                'member_id' => $member->id,
                'is_public_contact' => $member->is_public_contact,
            ],
            subjectType: Committee::class,
            subjectId: $committee->id,
        );

        session()->flash('status', $member->is_public_contact
            ? $name.' ditampilkan di halaman kontak publik.'
            : $name.' disembunyikan dari halaman kontak publik.');
    }

    public function endMember(int $memberId): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan diarsipkan. Penugasan tidak dapat diakhiri lagi.');

            return;
        }

        $member = $committee->members()->find($memberId);
        abort_unless($member, 404);

        if (! $member->isActive()) {
            $this->addError('action', 'Penugasan ini sudah berakhir.');

            return;
        }

        $member->end();

        session()->flash('status', 'Penugasan '.$member->user->name.' diakhiri. Riwayatnya tetap tersimpan.');
    }

    public function openDuplicate(): void
    {
        Gate::authorize('committees.manage');

        $source = $this->selectedCommittee();

        $target = AcademicYear::query()
            ->where('starts_on', '>', $source->academicYear->starts_on)
            ->orderBy('starts_on')
            ->first()
            ?? AcademicYear::active()
            ?? AcademicYear::query()->orderByDesc('starts_on')->first();

        $this->duplicateForm = [
            'academic_year_id' => (string) ($target?->id ?? ''),
            'name' => $source->name,
        ];
        $this->showDuplicate = true;
        $this->resetErrorBag();
    }

    public function duplicate(CommitteeService $service): void
    {
        Gate::authorize('committees.manage');

        $source = $this->selectedCommittee();

        $validated = $this->validate([
            'duplicateForm.academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'duplicateForm.name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('committees', 'name')->where('academic_year_id', $this->duplicateForm['academic_year_id']),
            ],
        ], [
            'duplicateForm.name.unique' => 'Nama kepanitiaan sudah ada pada tahun akademik tujuan.',
        ]);

        $target = AcademicYear::query()->findOrFail($validated['duplicateForm']['academic_year_id']);
        $copy = $service->duplicateForYear($source, $target, $validated['duplicateForm']['name']);

        $this->academic_year = (string) $copy->academic_year_id;
        $this->selectedId = $copy->id;
        $this->showDuplicate = false;
        $this->resetDuplicateForm();

        session()->flash('status', 'Susunan kepanitiaan diduplikasi sebagai draft pada tahun akademik tujuan.');
    }

    public function closeCommitteeForm(): void
    {
        Gate::authorize('committees.manage');

        $this->showForm = false;
        $this->resetCommitteeForm();
    }

    public function closeDuplicate(): void
    {
        Gate::authorize('committees.manage');

        $this->showDuplicate = false;
        $this->resetDuplicateForm();
    }

    public function openHistory(): void
    {
        Gate::authorize('committees.manage');

        $this->showHistory = true;
        $this->historyUserId = '';
    }

    public function closeHistory(): void
    {
        Gate::authorize('committees.manage');

        $this->showHistory = false;
        $this->historyUserId = '';
    }

    public function openDecree(): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('action', 'Kepanitiaan diarsipkan. Batalkan arsip sebelum menerbitkan SK baru.');

            return;
        }

        if ($committee->activeMembers()->doesntExist()) {
            $this->addError('action', 'Tambahkan minimal satu anggota aktif sebelum menerbitkan SK.');

            return;
        }

        $latest = $committee->decrees()->latest('id')->first();

        $this->decreeForm = [
            'type' => $latest ? CommitteeDecreeType::Change->value : CommitteeDecreeType::Initial->value,
            'number' => $committee->decree_number ?? '',
            'decree_date' => $committee->decree_date?->format('Y-m-d') ?? now()->toDateString(),
            'notes' => '',
        ];
        $this->showDecree = true;
        $this->resetErrorBag();
    }

    public function issueDecree(CommitteeService $service): void
    {
        Gate::authorize('committees.manage');

        $committee = $this->selectedCommittee();

        if ($committee->isArchived()) {
            $this->addError('decreeForm.number', 'Kepanitiaan diarsipkan. Batalkan arsip sebelum menerbitkan SK baru.');

            return;
        }

        if ($committee->activeMembers()->doesntExist()) {
            $this->addError('decreeForm.number', 'Tambahkan minimal satu anggota aktif sebelum menerbitkan SK.');

            return;
        }

        $validated = $this->validate([
            'decreeForm.type' => ['required', Rule::in(array_keys(CommitteeDecreeType::options()))],
            'decreeForm.number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('committee_decrees', 'number')->where('committee_id', $committee->id),
            ],
            'decreeForm.decree_date' => ['required', 'date'],
            'decreeForm.notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'decreeForm.number.unique' => 'Nomor SK sudah pernah diterbitkan untuk kepanitiaan ini.',
        ]);

        $decree = $service->issueDecree(
            $committee,
            CommitteeDecreeType::from($validated['decreeForm']['type']),
            $validated['decreeForm']['number'],
            $validated['decreeForm']['decree_date'],
            $validated['decreeForm']['notes'] ?: null,
            auth()->user(),
        );

        $this->decreeForm = [
            'type' => CommitteeDecreeType::Change->value,
            'number' => '',
            'decree_date' => now()->toDateString(),
            'notes' => '',
        ];
        $this->showDecree = false;
        $this->resetErrorBag();

        session()->flash('status', 'SK '.$decree->number.' diterbitkan. Snapshot anggota aktif tersimpan permanen.');
    }

    public function closeDecree(): void
    {
        Gate::authorize('committees.manage');

        $this->showDecree = false;
        $this->resetDecreeForm();
    }

    private function selectedCommittee(): Committee
    {
        abort_unless($this->selectedId, 404);

        return $this->committeeInCurrentYear($this->selectedId)->load('academicYear');
    }

    private function committeeInCurrentYear(int $id): Committee
    {
        $committee = Committee::query()
            ->where('academic_year_id', $this->academic_year)
            ->find($id);

        abort_unless($committee, 404);

        return $committee;
    }

    private function firstCommitteeId(): ?int
    {
        if ($this->academic_year === '') {
            return null;
        }

        return Committee::query()
            ->where('academic_year_id', $this->academic_year)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->value('id');
    }

    private function resetCommitteeForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'name' => '',
            'description' => '',
            'decree_number' => '',
            'decree_date' => '',
            'is_active' => false,
        ];
        $this->resetErrorBag();
    }

    private function resetMemberForm(): void
    {
        $this->memberForm = [
            'user_id' => '',
            'position' => CommitteePosition::Anggota->value,
            'joined_at' => now()->toDateString(),
            'notes' => '',
        ];
        $this->resetErrorBag();
    }

    private function resetDuplicateForm(): void
    {
        $this->duplicateForm = [
            'academic_year_id' => '',
            'name' => '',
        ];
        $this->resetErrorBag();
    }

    private function resetDecreeForm(): void
    {
        $this->decreeForm = [
            'type' => CommitteeDecreeType::Initial->value,
            'number' => '',
            'decree_date' => now()->toDateString(),
            'notes' => '',
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        $academicYearId = $this->academic_year !== '' ? (int) $this->academic_year : null;

        $committees = Committee::query()
            ->with('academicYear')
            ->withCount([
                'members',
                'members as active_members_count' => fn ($query) => $query->where('status', 'active'),
                'decrees',
            ])
            ->forYear($academicYearId)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $selectedCommittee = $this->selectedId
            ? Committee::query()
                ->with(['academicYear', 'members.user', 'activeMembers', 'decrees'])
                ->forYear($academicYearId)
                ->find($this->selectedId)
            : null;

        $historyMemberships = $this->historyUserId !== ''
            ? CommitteeMember::query()
                ->with(['committee.academicYear', 'user'])
                ->where('user_id', (int) $this->historyUserId)
                ->get()
                ->sortByDesc(fn (CommitteeMember $member) => $member->committee?->academicYear?->starts_on?->timestamp ?? 0)
                ->values()
            : collect();

        return view('livewire.admin.committees.index', [
            'committees' => $committees,
            'selectedCommittee' => $selectedCommittee,
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'availableUsers' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'positions' => CommitteePosition::options(),
            'historyMemberships' => $historyMemberships,
            'decreeTypes' => CommitteeDecreeType::options(),
        ]);
    }
}
