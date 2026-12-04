<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ExamParticipant;
use App\Models\User;

class ExamParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage)
            || $user->hasPermission(Permission::ExamAttendanceManage);
    }

    public function view(User $user, ExamParticipant $participant): bool
    {
        if ($user->hasPermission(Permission::ExamSchedulesManage)
            || $user->hasPermission(Permission::ExamAttendanceManage)) {
            return true;
        }

        return $user->id === $participant->application?->user_id;
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function markAttendance(User $user): bool
    {
        return $user->hasPermission(Permission::ExamAttendanceManage)
            || $user->hasPermission(Permission::ExamSchedulesManage);
    }
}
