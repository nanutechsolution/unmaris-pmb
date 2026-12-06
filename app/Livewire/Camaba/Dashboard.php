<?php

namespace App\Livewire\Camaba;

use Livewire\Attributes\Layout;

#[Layout('layouts.camaba')]
class Dashboard extends CamabaComponent
{
    public function render()
    {
        return view('livewire.camaba.dashboard', [
            'progress' => $this->application?->progress() ?? [],
            'checklist' => $this->application?->actionChecklist() ?? [],
            'nextAction' => $this->application?->nextAction(),
        ]);
    }
}
