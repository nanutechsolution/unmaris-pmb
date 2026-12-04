<?php

namespace App\Livewire\Camaba;

use Livewire\Attributes\Layout;

#[Layout('layouts.camaba')]
class Result extends CamabaComponent
{
    public function render()
    {
        return view('livewire.camaba.result');
    }
}
