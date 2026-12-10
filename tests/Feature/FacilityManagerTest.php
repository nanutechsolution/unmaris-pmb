<?php

use App\Livewire\Admin\Master\FacilityManager;
use App\Models\Facility;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('brochure facilities are seeded in order', function () {
    expect(Facility::query()->count())->toBe(16)
        ->and(Facility::query()->where('is_active', true)->count())->toBe(16)
        ->and(Facility::query()->orderBy('sort_order')->first()?->name)->toBe('Ruang Kuliah')
        ->and(Facility::query()->orderByDesc('sort_order')->first()?->name)->toBe('Laboratorium Teknik Lingkungan')
        ->and(Facility::query()->whereNotNull('description')->count())->toBe(16)
        ->and(Facility::where('name', 'Laboratorium Aplikasi')->first()?->image_path)
        ->toBe('images/kampus/laboratorium-komputer.webp');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Fasilitas Unggulan')
        ->assertSee('Laboratorium Multimedia')
        ->assertSee('Aula Kampus')
        ->assertSee('images/kampus/laboratorium-komputer.webp', false);
});

test('deleting a seeded facility does not delete the bundled repo photo', function () {
    $this->actingAs(makeUser('admin'));
    $facility = Facility::where('name', 'Laboratorium Aplikasi')->firstOrFail();

    Livewire::test(FacilityManager::class)
        ->call('delete', $facility->id)
        ->assertHasNoErrors();

    expect(Facility::whereKey($facility->id)->exists())->toBeFalse()
        ->and(file_exists(public_path('images/kampus/laboratorium-komputer.webp')))->toBeTrue();
});

test('admin can add a facility with a photo and toggle its public visibility', function () {
    Storage::fake('public');
    $this->actingAs(makeUser('admin'));

    Livewire::test(FacilityManager::class)
        ->call('create')
        ->set('form.name', 'Ruang Seminar Kampus')
        ->set('form.description', 'Ruang seminar untuk kegiatan mahasiswa.')
        ->set('form.sort_order', 20)
        ->set('form.is_active', true)
        ->set('photo', UploadedFile::fake()->image('seminar.jpg', 800, 600))
        ->call('save')
        ->assertHasNoErrors();

    $facility = Facility::where('name', 'Ruang Seminar Kampus')->firstOrFail();
    expect($facility->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($facility->image_path);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Ruang Seminar Kampus')
        ->assertSee('storage/'.$facility->image_path, false);

    Livewire::test(FacilityManager::class)
        ->call('toggle', $facility->id)
        ->assertHasNoErrors();

    expect($facility->fresh()->is_active)->toBeFalse();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Ruang Seminar Kampus');
});

test('deleting a facility removes its uploaded photo', function () {
    Storage::fake('public');
    $this->actingAs(makeUser('admin'));

    Livewire::test(FacilityManager::class)
        ->call('create')
        ->set('form.name', 'Bengkel Praktik')
        ->set('form.is_active', true)
        ->set('photo', UploadedFile::fake()->image('bengkel.jpg', 800, 600))
        ->call('save')
        ->assertHasNoErrors();

    $facility = Facility::where('name', 'Bengkel Praktik')->firstOrFail();
    $path = $facility->image_path;
    Storage::disk('public')->assertExists($path);

    Livewire::test(FacilityManager::class)
        ->call('delete', $facility->id)
        ->assertHasNoErrors();

    expect(Facility::whereKey($facility->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($path);
});
