<?php

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('public pages render with database driven content', function () {
    $pages = [
        'home',
        'public.programs',
        'public.requirements',
        'public.fees',
        'public.schedule',
        'public.guide',
        'public.announcements',
        'public.faq',
        'public.contact',
    ];

    foreach ($pages as $name) {
        $this->get(route($name))->assertOk();
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Universitas Stella Maris Sumba')
        ->assertSee('Teknik Informatika');

    $this->get(route('public.programs'))
        ->assertOk()
        ->assertSee('Manajemen Informatika')
        ->assertSee('Bisnis Digital');

    $this->get(route('public.contact'))
        ->assertOk()
        ->assertSee('6281216156883');
});

test('public layout renders an alpine powered mobile navigation', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('x-data="{ open: false }"', false)
        ->assertSee('id="public-mobile-menu"', false)
        ->assertSee('aria-controls="public-mobile-menu"', false)
        ->assertSee('@click="open = !open"', false)
        ->assertSee('Masuk ke akun');
});

test('public portal only lists active study programs', function () {
    $program = \App\Models\StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();
    $program->forceFill(['is_active' => false])->save();

    $this->get(route('public.programs'))
        ->assertOk()
        ->assertDontSee('Teknik Informatika')
        ->assertSee('Manajemen Informatika');
});

test('guest is redirected to login from the applicant portal', function () {
    $this->get(route('camaba.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});
