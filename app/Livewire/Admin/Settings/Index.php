<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Announcement;
use App\Models\ContactPerson;
use App\Models\Faq;
use App\Services\ActivityLogger;
use App\Services\SettingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Pengaturan Situs', 'section' => 'Sistem'])]
class Index extends Component
{
    public string $tab = 'identity';

    /** @var array<string, string> */
    public array $settings = [];

    public bool $announcementForm = false;

    public ?int $announcementEditingId = null;

    /** @var array<string, mixed> */
    public array $announcement = [];

    public bool $faqForm = false;

    public ?int $faqEditingId = null;

    /** @var array<string, mixed> */
    public array $faq = [];

    public bool $contactForm = false;

    public ?int $contactEditingId = null;

    /** @var array<string, mixed> */
    public array $contact = [];

    public function mount(): void
    {
        Gate::authorize('settings.manage');

        $this->fillSettings();
        $this->resetAnnouncement();
        $this->resetFaq();
        $this->resetContact();
    }

    private function fillSettings(): void
    {
        $current = app(SettingService::class)->all();

        $this->settings = [
            'campus_name' => (string) ($current['campus_name'] ?? ''),
            'campus_short_name' => (string) ($current['campus_short_name'] ?? ''),
            'campus_address' => (string) ($current['campus_address'] ?? ''),
            'campus_email' => (string) ($current['campus_email'] ?? ''),
            'campus_whatsapp' => (string) ($current['campus_whatsapp'] ?? ''),
            'pmb_tagline' => (string) ($current['pmb_tagline'] ?? ''),
            'registration_fee_note' => (string) ($current['registration_fee_note'] ?? ''),
            'payment_instructions' => (string) ($current['payment_instructions'] ?? ''),
        ];
    }

    public function saveSettings(SettingService $service): void
    {
        Gate::authorize('settings.manage');

        $this->settings['campus_whatsapp'] = preg_replace('/\D+/', '', $this->settings['campus_whatsapp']) ?? '';

        $validated = $this->validate([
            'settings.campus_name' => ['required', 'string', 'max:255'],
            'settings.campus_short_name' => ['required', 'string', 'max:50'],
            'settings.campus_address' => ['required', 'string', 'max:500'],
            'settings.campus_email' => ['required', 'email', 'max:255'],
            'settings.campus_whatsapp' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'settings.pmb_tagline' => ['nullable', 'string', 'max:255'],
            'settings.registration_fee_note' => ['nullable', 'string', 'max:1000'],
            'settings.payment_instructions' => ['nullable', 'string', 'max:2000'],
        ], [
            'settings.campus_whatsapp.regex' => 'Nomor WhatsApp harus berupa angka 10-15 digit, contoh 6281216156883.',
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $service->set($key, $value, 'identity');
        }

        $service->set('registration_fee_note', $validated['settings']['registration_fee_note'], 'admission');
        $service->set('payment_instructions', $validated['settings']['payment_instructions'], 'admission');

        ActivityLogger::log('settings.updated', 'Pengaturan situs diperbarui.');

        session()->flash('status', 'Pengaturan situs berhasil disimpan.');
    }

    public function createAnnouncement(): void
    {
        Gate::authorize('settings.manage');
        $this->resetAnnouncement();
        $this->announcementForm = true;
    }

    public function editAnnouncement(int $id): void
    {
        Gate::authorize('settings.manage');

        $item = Announcement::findOrFail($id);
        $this->announcementEditingId = $item->id;
        $this->announcement = [
            'title' => $item->title,
            'body' => $item->body,
            'is_published' => (bool) $item->is_published,
            'published_at' => $item->published_at?->format('Y-m-d\TH:i'),
        ];
        $this->announcementForm = true;
    }

    public function saveAnnouncement(): void
    {
        Gate::authorize('settings.manage');

        $validated = $this->validate([
            'announcement.title' => ['required', 'string', 'max:255'],
            'announcement.body' => ['required', 'string', 'max:20000'],
            'announcement.is_published' => ['boolean'],
            'announcement.published_at' => ['nullable', 'date'],
        ]);

        $slugBase = Str::slug($validated['announcement']['title']);
        $slug = $slugBase ?: 'pengumuman';
        $suffix = 2;
        while (Announcement::query()->where('slug', $slug)->whereKeyNot($this->announcementEditingId ?? 0)->exists()) {
            $slug = $slugBase.'-'.$suffix++;
        }

        $isPublished = (bool) $validated['announcement']['is_published'];
        $publishedAt = $validated['announcement']['published_at'] ?: null;

        if ($isPublished && ! $publishedAt) {
            $publishedAt = now();
        }

        $payload = [
            'title' => $validated['announcement']['title'],
            'slug' => $slug,
            'body' => $validated['announcement']['body'],
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ];

        if (! $this->announcementEditingId) {
            $payload['created_by'] = auth()->id();
        }

        Announcement::updateOrCreate(['id' => $this->announcementEditingId], $payload);

        session()->flash('status', $this->announcementEditingId ? 'Pengumuman berhasil diperbarui.' : 'Pengumuman berhasil ditambahkan.');
        $this->resetAnnouncement();
    }

    public function toggleAnnouncement(int $id): void
    {
        Gate::authorize('settings.manage');

        $item = Announcement::findOrFail($id);
        $item->forceFill([
            'is_published' => ! $item->is_published,
            'published_at' => ! $item->is_published ? ($item->published_at ?? now()) : $item->published_at,
        ])->save();

        session()->flash('status', 'Status pengumuman diperbarui.');
    }

    public function deleteAnnouncement(int $id): void
    {
        Gate::authorize('settings.manage');

        Announcement::findOrFail($id)->delete();
        session()->flash('status', 'Pengumuman berhasil dihapus.');
    }

    public function createFaq(): void
    {
        Gate::authorize('settings.manage');
        $this->resetFaq();
        $this->faqForm = true;
    }

    public function editFaq(int $id): void
    {
        Gate::authorize('settings.manage');

        $item = Faq::findOrFail($id);
        $this->faqEditingId = $item->id;
        $this->faq = [
            'category' => $item->category,
            'question' => $item->question,
            'answer' => $item->answer,
            'sort_order' => $item->sort_order,
            'is_active' => (bool) $item->is_active,
        ];
        $this->faqForm = true;
    }

    public function saveFaq(): void
    {
        Gate::authorize('settings.manage');

        $validated = $this->validate([
            'faq.category' => ['required', 'string', 'max:50'],
            'faq.question' => ['required', 'string', 'max:255'],
            'faq.answer' => ['required', 'string', 'max:5000'],
            'faq.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'faq.is_active' => ['boolean'],
        ]);

        Faq::updateOrCreate(
            ['id' => $this->faqEditingId],
            [
                'category' => $validated['faq']['category'],
                'question' => $validated['faq']['question'],
                'answer' => $validated['faq']['answer'],
                'sort_order' => (int) ($validated['faq']['sort_order'] ?? 0),
                'is_active' => (bool) $validated['faq']['is_active'],
            ],
        );

        session()->flash('status', $this->faqEditingId ? 'FAQ berhasil diperbarui.' : 'FAQ berhasil ditambahkan.');
        $this->resetFaq();
    }

    public function deleteFaq(int $id): void
    {
        Gate::authorize('settings.manage');

        Faq::findOrFail($id)->delete();
        session()->flash('status', 'FAQ berhasil dihapus.');
    }

    public function createContact(): void
    {
        Gate::authorize('settings.manage');
        $this->resetContact();
        $this->contactForm = true;
    }

    public function editContact(int $id): void
    {
        Gate::authorize('settings.manage');

        $item = ContactPerson::findOrFail($id);
        $this->contactEditingId = $item->id;
        $this->contact = [
            'name' => $item->name,
            'position' => $item->position,
            'phone' => $item->phone,
            'email' => $item->email,
            'sort_order' => $item->sort_order,
            'is_active' => (bool) $item->is_active,
        ];
        $this->contactForm = true;
    }

    public function saveContact(): void
    {
        Gate::authorize('settings.manage');

        $this->contact['phone'] = preg_replace('/\D+/', '', (string) $this->contact['phone']) ?? '';

        $validated = $this->validate([
            'contact.name' => ['required', 'string', 'max:150'],
            'contact.position' => ['nullable', 'string', 'max:100'],
            'contact.phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'contact.is_active' => ['boolean'],
        ], [
            'contact.phone.regex' => 'Nomor WhatsApp harus berupa angka 10-15 digit, contoh 6281216156883.',
        ]);

        ContactPerson::updateOrCreate(
            ['id' => $this->contactEditingId],
            [
                'name' => $validated['contact']['name'],
                'position' => $validated['contact']['position'] ?: null,
                'phone' => $validated['contact']['phone'],
                'email' => $validated['contact']['email'] ?: null,
                'sort_order' => (int) ($validated['contact']['sort_order'] ?? 0),
                'is_active' => (bool) $validated['contact']['is_active'],
            ],
        );

        session()->flash('status', $this->contactEditingId ? 'Kontak berhasil diperbarui.' : 'Kontak berhasil ditambahkan.');
        $this->resetContact();
    }

    public function deleteContact(int $id): void
    {
        Gate::authorize('settings.manage');

        ContactPerson::findOrFail($id)->delete();
        session()->flash('status', 'Kontak berhasil dihapus.');
    }

    public function resetAnnouncement(): void
    {
        $this->announcementEditingId = null;
        $this->announcementForm = false;
        $this->announcement = [
            'title' => '',
            'body' => '',
            'is_published' => false,
            'published_at' => '',
        ];
        $this->resetErrorBag();
    }

    public function resetFaq(): void
    {
        $this->faqEditingId = null;
        $this->faqForm = false;
        $this->faq = [
            'category' => 'umum',
            'question' => '',
            'answer' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function resetContact(): void
    {
        $this->contactEditingId = null;
        $this->contactForm = false;
        $this->contact = [
            'name' => '',
            'position' => 'Panitia PMB',
            'phone' => '',
            'email' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.settings.index', [
            'announcements' => Announcement::query()->latest('created_at')->get(),
            'faqs' => Faq::query()->orderBy('sort_order')->get(),
            'contacts' => ContactPerson::query()->orderBy('sort_order')->get(),
        ]);
    }
}
