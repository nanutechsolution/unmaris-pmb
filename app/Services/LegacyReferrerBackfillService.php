<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ReferralCategory;
use App\Models\ReferralCommissionHistory;
use App\Models\Referrer;
use App\Support\ReferrerIdentity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Conservative legacy identity resolution for Phase 1.
 *
 * Auto-linking rules (the ONLY automatic merge):
 * - normalized referrer_internal_id (NIM/NIP) identical, AND
 * - referral_category_id identical.
 * A group formed this way maps to exactly one master (reused when an
 * officer already created it, otherwise created from the group).
 *
 * Name, contact text (referrer_identity), or email similarity NEVER merges
 * records automatically; those rows stay unlinked for the manual mapping
 * queue. Snapshot fields on applications/commissions are never rewritten —
 * backfill only fills referrer_id links, because it resolves the identity
 * of the very person already recorded in the snapshot (it does not change
 * the commission recipient, so approvals are not invalidated here; officer
 * initiated mapping/correction goes through ReferrerLinkService instead).
 */
class LegacyReferrerBackfillService
{
    /**
     * @return array<string, int>
     */
    public function run(): array
    {
        return DB::transaction(function () {
            $applications = Application::query()
                ->whereNotNull('referrer_name')
                ->where('referrer_name', '<>', '')
                ->orderBy('id')
                ->get();

            $report = [
                'total_applications' => Application::query()->count(),
                'with_referrer_snapshot' => $applications->count(),
                'already_linked' => 0,
                'mapped_by_backfill' => 0,
                'referrers_created' => 0,
                'ambiguous' => 0,
                'without_adequate_identity' => 0,
                'still_unmapped' => 0,
                'commissions_linked' => 0,
            ];

            $unlinked = $applications->reject(function (Application $application) use (&$report) {
                if ($application->referrer_id !== null) {
                    $report['already_linked']++;

                    return true;
                }

                return false;
            })->values();

            $strongGroups = $unlinked
                ->map(fn (Application $application) => [
                    'application' => $application,
                    'key' => $this->strongKey($application),
                ])
                ->filter(fn (array $row) => $row['key'] !== null)
                ->groupBy('key');

            foreach ($strongGroups as $key => $rows) {
                /** @var Collection<int, Application> $group */
                $group = $rows->pluck('application');
                [$categoryId, $normalizedInternalId] = explode('|', (string) $key);

                $master = $this->findExistingMaster((int) $categoryId, $normalizedInternalId)
                    ?? $this->createMasterFromGroup($group, (int) $categoryId);

                if ($master->wasRecentlyCreated) {
                    $report['referrers_created']++;
                }

                foreach ($group as $application) {
                    $application->forceFill(['referrer_id' => $master->id])->save();
                    $report['mapped_by_backfill']++;

                    $commission = $application->referralCommission()->first();
                    if ($commission && $commission->referrer_id !== $master->id) {
                        $oldReferrerId = $commission->referrer_id;
                        $commission->forceFill(['referrer_id' => $master->id])->save();
                        $report['commissions_linked']++;

                        ReferralCommissionHistory::create([
                            'referral_commission_id' => $commission->id,
                            'actor_id' => null,
                            'actor_name' => 'Sistem (backfill referer)',
                            'event_type' => 'referrer_linked_backfill',
                            'from_status' => $commission->status->value,
                            'to_status' => $commission->status->value,
                            'reason' => 'Resolusi identitas NIM/NIP yang sama pada backfill.',
                            'meta' => [
                                'old_referrer_id' => $oldReferrerId,
                                'new_referrer_id' => $master->id,
                                'normalized_internal_id' => $normalizedInternalId,
                                'referral_category_id' => (int) $categoryId,
                            ],
                        ]);
                    }
                }
            }

            $stillUnlinked = $unlinked->filter(
                fn (Application $application) => $application->fresh()?->referrer_id === null,
            );

            $ambiguousIds = $this->ambiguousApplicationIds($applications);

            $report['still_unmapped'] = $stillUnlinked->count();
            $report['ambiguous'] = $stillUnlinked->filter(
                fn (Application $application) => isset($ambiguousIds[$application->id]),
            )->count();
            $report['without_adequate_identity'] = $report['still_unmapped'] - $report['ambiguous'];

            return $report;
        });
    }

    private function strongKey(Application $application): ?string
    {
        $normalizedInternalId = ReferrerIdentity::normalizeInternalId($application->referrer_internal_id);

        if ($normalizedInternalId === null || $application->referral_category_id === null) {
            return null;
        }

        return $application->referral_category_id.'|'.$normalizedInternalId;
    }

    private function findExistingMaster(int $categoryId, string $normalizedInternalId): ?Referrer
    {
        return Referrer::query()
            ->where('referral_category_id', $categoryId)
            ->withNormalizedInternalId($normalizedInternalId)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  Collection<int, Application>  $group
     */
    private function createMasterFromGroup(Collection $group, int $categoryId): Referrer
    {
        $representativeName = $this->mostFrequentValue($group, 'referrer_name', $group->first()->referrer_name);
        $latest = $group->sortByDesc(fn (Application $a) => [$a->updated_at?->timestamp ?? 0, $a->id])->first();
        $phone = $this->mostFrequentValue(
            $group->filter(fn (Application $a) => filled($a->referrer_identity)),
            'referrer_identity',
            null,
        );
        $categoryName = ReferralCategory::query()->find($categoryId)?->name;

        return Referrer::create([
            'referral_category_id' => $categoryId,
            'name' => $representativeName,
            'internal_id' => $latest?->referrer_internal_id ? trim((string) $latest->referrer_internal_id) : null,
            'phone' => $phone !== null ? trim((string) $phone) : null,
            'email' => null,
            'is_internal' => ReferrerLinkService::inferIsInternal($categoryName),
            'is_active' => true,
            'notes' => null,
            'created_by' => null,
            'updated_by' => null,
        ]);
    }

    /**
     * @param  Collection<int, Application>  $rows
     */
    private function mostFrequentValue(Collection $rows, string $field, mixed $fallback): mixed
    {
        if ($rows->isEmpty()) {
            return $fallback;
        }

        $counts = $rows->countBy(fn (Application $a) => (string) $a->{$field});

        return $counts->sortKeys()->sortDesc()->keys()->first() ?? $fallback;
    }

    /**
     * Applications are "ambiguous" when a weak hint (contact text, name
     * within the same category, or an internal ID whose category does not
     * match) ties them to another snapshot record, so an officer should
     * look at them manually. They are never auto-merged.
     *
     * @param  Collection<int, Application>  $applications
     * @return array<int, true>
     */
    private function ambiguousApplicationIds(Collection $applications): array
    {
        $byContact = [];
        $byNameCategory = [];
        $byInternalId = [];

        foreach ($applications as $application) {
            $contact = ReferrerIdentity::normalizeContact($application->referrer_identity);
            if ($contact !== null) {
                $byContact[$contact][] = $application->id;
            }

            $name = ReferrerIdentity::normalizeName($application->referrer_name);
            if ($name !== null && $application->referral_category_id !== null) {
                $byNameCategory[$name.'|'.$application->referral_category_id][] = $application->id;
            }

            $internalId = ReferrerIdentity::normalizeInternalId($application->referrer_internal_id);
            if ($internalId !== null) {
                $byInternalId[$internalId][] = $application->id;
            }
        }

        $ambiguous = [];

        foreach ($applications as $application) {
            $contact = ReferrerIdentity::normalizeContact($application->referrer_identity);
            $name = ReferrerIdentity::normalizeName($application->referrer_name);
            $internalId = ReferrerIdentity::normalizeInternalId($application->referrer_internal_id);

            $hasHintDuplicate = ($contact !== null && count($byContact[$contact] ?? []) > 1)
                || ($name !== null && $application->referral_category_id !== null
                    && count($byNameCategory[$name.'|'.$application->referral_category_id] ?? []) > 1)
                || ($internalId !== null && count($byInternalId[$internalId] ?? []) > 1);

            if ($hasHintDuplicate) {
                $ambiguous[$application->id] = true;
            }
        }

        return $ambiguous;
    }
}
