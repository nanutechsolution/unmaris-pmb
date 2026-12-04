<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ExamSchedule;
use App\Models\User;

class ExamSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function view(User $user, ExamSchedule $schedule): bool
    {
        if ($user->hasPermission(Permission::ExamSchedulesManage)) {
            return true;
        }

        return $schedule->participants()
            ->whereHas('application', fn ($query) => $query->where('user_id', $user->id))
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function update(User $user, ExamSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function publish(User $user, ExamSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function cancel(User $user, ExamSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }

    public function delete(User $user, ExamSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::ExamSchedulesManage);
    }
}
