<?php

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('home renders the optimized hero picture and preloads it', function () {
    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('hero-pmb-almamater-desktop-2560.webp');
    $response->assertSee('hero-pmb-almamater-mobile-1080.webp');
    $response->assertSee('<picture', false);
    $response->assertSee('fetchpriority="high"', false);
    $response->assertSee('rel="preload"', false);
    $response->assertSee('media="(max-width: 767px)"', false);
    $response->assertSee('imagesrcset', false);

    $html = $response->getContent();
    preg_match('/<img[^>]*fetchpriority="high"[^>]*>/', $html, $matches);

    $heroImage = $matches[0] ?? '';

    expect($heroImage)->not->toBe('')
        ->and($heroImage)->not->toContain('loading="lazy"');
});

test('auth pages use the split screen image layout', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('mahasiswa-login-desktop.webp')
        ->assertSee('mahasiswa-login-mobile.webp')
        ->assertSee('Selamat datang kembali');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('gedung-register-desktop.webp')
        ->assertSee('gedung-register-mobile.webp')
        ->assertSee('Daftar calon mahasiswa');

    foreach (['mahasiswa-login-desktop.webp', 'mahasiswa-login-mobile.webp', 'gedung-register-desktop.webp', 'gedung-register-mobile.webp'] as $asset) {
        expect(file_exists(public_path('images/auth/'.$asset)))->toBeTrue($asset);
    }

    // Public sections carry campus imagery inside their content sections.
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Belajar di lingkungan yang mendukung')
        ->assertSee('gedung-utama.webp')
        ->assertSee('laboratorium.webp')
        ->assertSee('laboratorium-komputer.webp');

    $this->get(route('public.programs'))
        ->assertOk()
        ->assertSee('gedung-register-mobile.webp');

    $this->get(route('public.contact'))
        ->assertOk()
        ->assertSee('mahasiswa-login-mobile.webp');

    foreach (['gedung-utama.webp', 'laboratorium.webp', 'laboratorium-komputer.webp'] as $asset) {
        expect(file_exists(public_path('images/kampus/'.$asset)))->toBeTrue($asset);
    }

    // Other guest pages keep the default hero imagery.
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('hero-pmb-almamater-desktop-2560.webp');
});
