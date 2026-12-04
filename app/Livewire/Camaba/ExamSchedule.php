<?php

namespace App\Livewire\Camaba;

use App\Services\ExamPlacementService;
use Livewire\Attributes\Layout;

#[Layout('layouts.camaba', ['title' => 'Jadwal Ujian'])]
class ExamSchedule extends CamabaComponent
{
    public function render()
    {
        $participants = $this->application
            ? app(ExamPlacementService::class)->historyForApplication($this->application)
            : collect();

        return view('livewire.camaba.exam-schedule', [
            'participants' => $participants,
        ]);
    }
}
