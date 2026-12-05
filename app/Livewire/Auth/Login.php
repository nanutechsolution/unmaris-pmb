<?php

namespace App\Livewire\Auth;

use App\Livewire\Forms\LoginForm;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest', [
    'authImage' => 'images/auth/mahasiswa-login-desktop.webp',
    'authMobileImage' => 'images/auth/mahasiswa-login-mobile.webp',
    'authImageAlt' => 'Mahasiswa Universitas Stella Maris Sumba',
    'authImagePosition' => 'center 18%',
])]
class Login extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->form->validate();

        $this->form->authenticate();

        session()->regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
