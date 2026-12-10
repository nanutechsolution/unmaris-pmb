<?php

namespace App\Livewire\Admin\Referrals;

use App\Models\Application;
use App\Models\ReferralCategory;
use App\Models\Referrer;
use App\Models\ReferrerLinkReview;
use App\Services\ReferrerLinkService;
use App\Support\ReferrerIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * Manual mapping queue for legacy applications whose referrer snapshot
 * could not be resolved to a referrer master automatically.
 *
 * Safeguards: linking never rewrites the snapshot; name/phone/email
 * similarities are shown only as hints; the actual write always goes
 * through ReferrerLinkService (locked, audited, approval-invalidating).
 */
#[Layout('layouts.admin', ['title' => 'Pemetaan Referer Lama', 'section' => 'Referensi & Komisi'])]
class LegacyMapping extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $queue = 'unmapped';

    #[Url(history: true)]
    public string $search = '';

    public ?int $selectedApplicationId = null;

    public ?int $linkReferrerId = null;

    public string $masterSearch = '';

    public string $linkNote = '';

    public string $skipNote = '';

    // New master form (prefilled from the selected snapshot)
    public ?int $newCategoryId = null;

    public string $newName = '';

    public string $newInternalId = '';

    public string $newPhone = '';

    public string $newEmail = '';

    public string $newNotes = '';

    public function mount(): void
    {
        Gate::authorize('referrals.manage');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['queue', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function setQueue(string $queue): void
    {
        $this->queue = $queue;
        $this->resetPage();
    }

    public function selectApplication(int $applicationId): void
    {
        $application = Application::query()->findOrFail($applicationId);

        $this->selectedApplicationId = $application->id;
        $this->linkReferrerId = $application->referrer_id;
        $this->linkNote = '';
        $this->skipNote = '';
        $this->masterSearch = '';

        $this->newCategoryId = $application->referral_category_id;
        $this->newName = (string) ($application->referrer_name ?? '');
        $this->newInternalId = (string) ($application->referrer_internal_id ?? '');
        $this->newPhone = (string) ($application->referrer_identity ?? '');
        $this->newEmail = '';
        $this->newNotes = '';
    }

    public function closeSelection(): void
    {
        $this->reset([
            'selectedApplicationId', 'linkReferrerId', 'masterSearch',
            'linkNote', 'skipNote', 'newCategoryId', 'newName',
            'newInternalId', 'newPhone', 'newEmail', 'newNotes',
        ]);
    }

    public function linkSelected(ReferrerLinkService $service): void
    {
        Gate::authorize('referrals.manage');
        $application = $this->selectedApplication();

        $validated = $this->validate([
            'linkReferrerId' => ['required', 'exists:referrers,id'],
            'linkNote' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $service->link(
                $application,
                Referrer::query()->findOrFail($validated['linkReferrerId']),
                auth()->user(),
                ReferrerLinkService::MODE_MAPPING,
                null,
                $validated['linkNote'] ?: null,
            );
        } catch (RuntimeException $e) {
            $this->addError('linkReferrerId', $e->getMessage());

            return;
        }

        $this->finishWithMessage($result['approval_invalidated']
            ? 'Referer tertaut. Persetujuan komisi terkait dikembalikan ke Menunggu Persetujuan.'
            : 'Referer berhasil ditautkan ke master terpilih.');
    }

    public function createAndLinkSelected(ReferrerLinkService $service): void
    {
        Gate::authorize('referrals.manage');
        $application = $this->selectedApplication();

        $validated = $this->validate([
            'newCategoryId' => ['required', 'exists:referral_categories,id'],
            'newName' => ['required', 'string', 'max:255'],
            'newInternalId' => ['nullable', 'string', 'max:100'],
            'newPhone' => ['nullable', 'string', 'max:30'],
            'newEmail' => ['nullable', 'email', 'max:255'],
            'newNotes' => ['nullable', 'string', 'max:1000'],
            'linkNote' => ['nullable', 'string', 'max:500'],
        ]);

        $categoryName = ReferralCategory::query()->find($validated['newCategoryId'])?->name;

        try {
            $result = $service->createAndLink($application, [
                'referral_category_id' => $validated['newCategoryId'],
                'name' => $validated['newName'],
                'internal_id' => $validated['newInternalId'] ?: null,
                'phone' => $validated['newPhone'] ?: null,
                'email' => $validated['newEmail'] ?: null,
                'notes' => $validated['newNotes'] ?: null,
                'is_internal' => ReferrerLinkService::inferIsInternal($categoryName),
            ], auth()->user(), $validated['linkNote'] ?: null);
        } catch (RuntimeException $e) {
            $this->addError('newName', $e->getMessage());

            return;
        }

        $this->finishWithMessage($result['approval_invalidated']
            ? 'Master referer baru dibuat dan ditautkan. Persetujuan komisi terkait dikembalikan ke Menunggu Persetujuan.'
            : 'Master referer baru dibuat dan ditautkan.');
    }

    public function skipSelected(ReferrerLinkService $service): void
    {
        Gate::authorize('referrals.manage');
        $application = $this->selectedApplication();

        $validated = $this->validate([
            'skipNote' => ['required', 'string', 'max:500'],
        ], [
            'skipNote.required' => 'Catatan peninjauan wajib diisi.',
        ]);

        try {
            $service->markSkipped($application, auth()->user(), $validated['skipNote']);
        } catch (RuntimeException $e) {
            $this->addError('skipNote', $e->getMessage());

            return;
        }

        $this->finishWithMessage('Pendaftaran ditandai sudah ditinjau dan tetap tanpa master referer.');
    }

    public function render(): \Illuminate\View\View
    {
        $applications = $this->queueQuery()
            ->with(['referralCategory', 'referrer', 'referralCommission', 'user'])
            ->orderByDesc('applications.id')
            ->paginate($this->perPage);

        $selected = $this->selectedApplication(respectQueue: false);
        [$strongCandidates, $hintCandidates] = $selected
            ? $this->candidatesFor($selected)
            : [collect(), collect()];

        $masterOptions = Referrer::query()
            ->active()
            ->with('referralCategory')
            ->when($this->masterSearch !== '', function (Builder $query) {
                $term = '%'.strtolower($this->masterSearch).'%';
                $query->where(function (Builder $q) use ($term) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(internal_id) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                });
            })
            ->orderBy('name')
            ->limit(250)
            ->get();

        return view('livewire.admin.referrals.legacy-mapping', [
            'applications' => $applications,
            'counts' => [
                'unmapped' => $this->queueQuery('unmapped')->count(),
                'mapped' => $this->queueQuery('mapped')->count(),
                'skipped' => $this->queueQuery('skipped')->count(),
                'all' => $this->queueQuery('all')->count(),
            ],
            'selected' => $selected,
            'strongCandidates' => $strongCandidates,
            'hintCandidates' => $hintCandidates,
            'masterOptions' => $masterOptions,
            'categories' => ReferralCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'recentReviews' => ReferrerLinkReview::query()
                ->with(['application.user', 'referrer'])
                ->latest('id')
                ->limit(15)
                ->get(),
        ]);
    }

    private function queueQuery(?string $queue = null): Builder
    {
        $queue ??= $this->queue;

        $latestReviewIds = ReferrerLinkReview::query()
            ->selectRaw('application_id, MAX(id) as id')
            ->groupBy('application_id');

        $query = Application::query()
            ->whereNotNull('referrer_name')
            ->where('referrer_name', '<>', '')
            ->leftJoinSub($latestReviewIds, 'latest_review', 'latest_review.application_id', '=', 'applications.id')
            ->leftJoin('referrer_link_reviews as latest_action', 'latest_action.id', '=', 'latest_review.id')
            ->select('applications.*', 'latest_action.action as latest_review_action');

        if ($this->search !== '') {
            $term = '%'.strtolower($this->search).'%';
            $query->where(function (Builder $q) use ($term) {
                $q->whereRaw('LOWER(applications.referrer_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(applications.registration_number) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(applications.referrer_internal_id) LIKE ?', [$term]);
            });
        }

        return match ($queue) {
            'mapped' => $query->whereNotNull('applications.referrer_id'),
            'skipped' => $query->whereNull('applications.referrer_id')
                ->where('latest_action.action', ReferrerLinkReview::ACTION_SKIPPED_UNLINKED),
            'all' => $query,
            default => $query->whereNull('applications.referrer_id')
                ->where(function (Builder $q) {
                    $q->whereNull('latest_action.action')
                        ->orWhere('latest_action.action', '!=', ReferrerLinkReview::ACTION_SKIPPED_UNLINKED);
                }),
        };
    }

    private function selectedApplication(bool $respectQueue = true): ?Application
    {
        if ($this->selectedApplicationId === null) {
            return null;
        }

        // Existence in a particular queue tab is a display concern only;
        // every write is re-validated and locked inside ReferrerLinkService.
        return Application::query()
            ->with(['referralCategory', 'referrer', 'referralCommission', 'user'])
            ->whereKey($this->selectedApplicationId)
            ->first();
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection}
     */
    private function candidatesFor(Application $application): array
    {
        if ($application->referral_category_id === null) {
            return [collect(), collect()];
        }

        $normalizedInternalId = ReferrerIdentity::normalizeInternalId($application->referrer_internal_id);
        $contact = ReferrerIdentity::normalizeContact($application->referrer_identity);
        $name = ReferrerIdentity::normalizeName($application->referrer_name);

        $sameCategory = Referrer::query()
            ->active()
            ->where('referral_category_id', $application->referral_category_id)
            ->with('referralCategory')
            ->get();

        $strong = $normalizedInternalId !== null
            ? $sameCategory->filter(fn (Referrer $r) => ReferrerIdentity::normalizeInternalId($r->internal_id) === $normalizedInternalId)
            : collect();

        $strongIds = $strong->pluck('id')->all();

        $hints = $sameCategory
            ->reject(fn (Referrer $r) => in_array($r->id, $strongIds, true))
            ->filter(function (Referrer $r) use ($contact, $name) {
                return ($contact !== null && ReferrerIdentity::normalizeContact($r->phone) === $contact)
                    || ($contact !== null && ReferrerIdentity::normalizeContact($r->email) === $contact)
                    || ($name !== null && ReferrerIdentity::normalizeName($r->name) === $name);
            });

        return [$strong->values(), $hints->values()];
    }

    private function finishWithMessage(string $message): void
    {
        $this->closeSelection();
        $this->resetPage();
        session()->flash('status', $message);
    }
}
