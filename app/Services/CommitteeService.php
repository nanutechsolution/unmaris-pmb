<?php

namespace App\Services;

use App\Enums\CommitteeDecreeType;
use App\Enums\CommitteeMemberStatus;
use App\Models\AcademicYear;
use App\Models\Committee;
use App\Models\CommitteeDecree;
use App\Models\CommitteeMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommitteeService
{
    /**
     * Copy the active structure of a committee into a new academic year as a
     * draft. The source committee is never modified, so the history of the
     * previous year stays intact.
     */
    public function duplicateForYear(Committee $source, AcademicYear $targetYear, string $name): Committee
    {
        return DB::transaction(function () use ($source, $targetYear, $name) {
            $copy = Committee::create([
                'academic_year_id' => $targetYear->id,
                'name' => $name,
                'description' => $source->description,
                'decree_number' => null,
                'decree_date' => null,
                'is_active' => false,
            ]);

            $source->members()
                ->where('status', CommitteeMemberStatus::Active->value)
                ->get()
                ->each(function (CommitteeMember $member) use ($copy) {
                    CommitteeMember::create([
                        'committee_id' => $copy->id,
                        'user_id' => $member->user_id,
                        'position' => $member->position,
                        'status' => CommitteeMemberStatus::Active,
                        'joined_at' => null,
                        'ended_at' => null,
                        'notes' => $member->notes,
                    ]);
                });

            return $copy->load('members');
        });
    }

    /**
     * Issue an immutable SK snapshot. Only members who are active at this
     * exact moment are included; later changes never rewrite this document.
     */
    public function issueDecree(
        Committee $committee,
        CommitteeDecreeType $type,
        string $number,
        string $decreeDate,
        ?string $notes,
        User $actor,
    ): CommitteeDecree {
        return DB::transaction(function () use ($committee, $type, $number, $decreeDate, $notes, $actor) {
            $committee->loadMissing('academicYear');
            $issuedAt = now();

            $members = $committee->activeMembers()
                ->with('user')
                ->get()
                ->map(fn (CommitteeMember $member) => [
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                    'role' => $member->user?->role?->label(),
                    'position' => $member->position->value,
                    'position_label' => $member->position->label(),
                    'joined_at' => $member->joined_at?->toDateString(),
                    'notes' => $member->notes,
                ])
                ->values()
                ->all();

            $decree = CommitteeDecree::create([
                'committee_id' => $committee->id,
                'type' => $type,
                'number' => $number,
                'decree_date' => $decreeDate,
                'snapshot' => [
                    'committee' => [
                        'id' => $committee->id,
                        'name' => $committee->name,
                        'description' => $committee->description,
                        'academic_year' => $committee->academicYear?->name,
                        'academic_year_id' => $committee->academic_year_id,
                    ],
                    'type' => $type->value,
                    'number' => $number,
                    'decree_date' => $decreeDate,
                    'issued_at' => $issuedAt->toIso8601String(),
                    'members' => $members,
                ],
                'issued_by' => $actor->id,
                'issued_at' => $issuedAt,
                'notes' => $notes,
            ]);

            // Keep the committee card's SK metadata aligned with the latest
            // issued decree. Old decree snapshots remain untouched.
            $committee->forceFill([
                'decree_number' => $number,
                'decree_date' => $decreeDate,
            ])->save();

            return $decree;
        });
    }
}
