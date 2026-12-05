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
        ->assertSee('hero-pmb-almamater-desktop-2560.webp')
        ->assertSee('Selamat datang kembali');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('hero-pmb-almamater-desktop-2560.webp')
        ->assertSee('Daftar calon mahasiswa');
});
