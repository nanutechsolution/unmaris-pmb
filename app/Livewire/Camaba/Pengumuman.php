<?php

namespace App\Livewire\Camaba;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.camaba')]
class Pengumuman extends Component
{
    public function mount()
    {
        if (! Auth::user()->pendaftar) {
            return redirect()->route('camaba.formulir');
        }
    }

    public function render()
    {
        return view('camaba.pengumuman', [
            'pendaftar' => Auth::user()->pendaftar,
        ]);
    }
}
