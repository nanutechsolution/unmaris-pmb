<div class="adm-page">
    <x-admin.page-header title="Pengaturan Situs" eyebrow="Sistem" subtitle="Kelola identitas kampus, pengumuman, FAQ, dan kontak panitia PMB." />

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-1">
        @foreach (['identity' => 'Identitas & Pembayaran', 'announcements' => 'Pengumuman', 'faqs' => 'FAQ', 'contacts' => 'Kontak Panitia'] as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')"
                    class="adm-tab {{ $tab === $key ? 'adm-tab-active' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'identity')
        <x-admin.card title="Identitas Kampus" subtitle="Tampil pada portal publik dan halaman pembayaran.">
            <form wire:submit="saveSettings" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="adm-label" for="s-name">Nama Kampus</label>
                    <input id="s-name" type="text" wire:model="settings.campus_name" class="adm-input">
                    @error('settings.campus_name') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="adm-label" for="s-short">Nama Singkat</label>
                    <input id="s-short" type="text" wire:model="settings.campus_short_name" class="adm-input">
                    @error('settings.campus_short_name') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="s-address">Alamat</label>
                    <textarea id="s-address" rows="2" wire:model="settings.campus_address" class="adm-textarea"></textarea>
                    @error('settings.campus_address') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="adm-label" for="s-email">Email</label>
                    <input id="s-email" type="email" wire:model="settings.campus_email" class="adm-input">
                    @error('settings.campus_email') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="adm-label" for="s-wa">WhatsApp (angka)</label>
                    <input id="s-wa" type="text" wire:model="settings.campus_whatsapp" class="adm-input" placeholder="628xxxxxxxxxx">
                    @error('settings.campus_whatsapp') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="s-tagline">Tagline PMB</label>
                    <input id="s-tagline" type="text" wire:model="settings.pmb_tagline" class="adm-input">
                    @error('settings.pmb_tagline') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="s-fee-note">Catatan Biaya Pendaftaran</label>
                    <textarea id="s-fee-note" rows="3" wire:model="settings.registration_fee_note" class="adm-textarea"></textarea>
                    @error('settings.registration_fee_note') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="s-payment">Instruksi Pembayaran</label>
                    <textarea id="s-payment" rows="4" wire:model="settings.payment_instructions" class="adm-textarea"></textarea>
                    @error('settings.payment_instructions') <span class="adm-error">{{ $message }}</span> @enderror
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Pengaturan</button>
                </div>
            </form>
        </x-admin.card>
    @endif

    @if ($tab === 'announcements')
        <x-admin.card title="Pengumuman" subtitle="Informasi terbaru yang tampil di portal publik." :padding="false">
            <div class="flex justify-end border-b border-slate-100 px-5 py-3">
                <button type="button" wire:click="createAnnouncement" class="adm-btn-primary adm-btn-sm"><x-admin.icon name="plus" class="h-3.5 w-3.5" /> Tambah</button>
            </div>
            @if ($announcements->isEmpty())
                <x-admin.empty-state icon="megaphone" title="Belum ada pengumuman" description="Tambahkan pengumuman untuk calon mahasiswa." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($announcements as $item)
                        <div class="flex items-start justify-between gap-3 px-5 py-3" wire:key="announcement-{{ $item->id }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $item->title }}</p>
                                    <x-admin.badge :tone="$item->is_published ? 'green' : 'slate'" dot>{{ $item->is_published ? 'Terbit' : 'Draf' }}</x-admin.badge>
                                </div>
                                <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($item->body), 140) }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $item->published_at?->translatedFormat('d M Y H:i') ?? 'Belum diterbitkan' }}</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                <button type="button" wire:click="editAnnouncement({{ $item->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                <button type="button" wire:click="toggleAnnouncement({{ $item->id }})" class="adm-btn-ghost adm-btn-sm">{{ $item->is_published ? 'Tarik' : 'Terbitkan' }}</button>
                                <button type="button" wire:click="deleteAnnouncement({{ $item->id }})" wire:confirm="Hapus pengumuman ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        @if ($announcementForm)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
                <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ $announcementEditingId ? 'Edit Pengumuman' : 'Tambah Pengumuman' }}</h2>
                        <button type="button" wire:click="resetAnnouncement" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                    </div>
                    <div class="space-y-4 px-5 py-4">
                        <div>
                            <label class="adm-label" for="a-title">Judul</label>
                            <input id="a-title" type="text" wire:model="announcement.title" class="adm-input">
                            @error('announcement.title') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="a-body">Isi</label>
                            <textarea id="a-body" rows="6" wire:model="announcement.body" class="adm-textarea"></textarea>
                            @error('announcement.body') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="a-published">Tanggal Terbit</label>
                            <input id="a-published" type="datetime-local" wire:model="announcement.published_at" class="adm-input">
                            @error('announcement.published_at') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="announcement.is_published" class="adm-checkbox"> Terbitkan sekarang
                        </label>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="resetAnnouncement" class="adm-btn-secondary">Batal</button>
                        <button type="button" wire:click="saveAnnouncement" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    @if ($tab === 'faqs')
        <x-admin.card title="Pertanyaan Umum (FAQ)" :padding="false">
            <div class="flex justify-end border-b border-slate-100 px-5 py-3">
                <button type="button" wire:click="createFaq" class="adm-btn-primary adm-btn-sm"><x-admin.icon name="plus" class="h-3.5 w-3.5" /> Tambah</button>
            </div>
            @if ($faqs->isEmpty())
                <x-admin.empty-state icon="chat" title="Belum ada FAQ" description="Tambahkan pertanyaan yang sering diajukan calon mahasiswa." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($faqs as $item)
                        <div class="flex items-start justify-between gap-3 px-5 py-3" wire:key="faq-{{ $item->id }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $item->question }}</p>
                                    <x-admin.badge tone="slate">{{ $item->category }}</x-admin.badge>
                                    <x-admin.badge :tone="$item->is_active ? 'green' : 'slate'" dot>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                </div>
                                <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ $item->answer }}</p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <button type="button" wire:click="editFaq({{ $item->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                <button type="button" wire:click="deleteFaq({{ $item->id }})" wire:confirm="Hapus FAQ ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        @if ($faqForm)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
                <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ $faqEditingId ? 'Edit FAQ' : 'Tambah FAQ' }}</h2>
                        <button type="button" wire:click="resetFaq" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                    </div>
                    <div class="space-y-4 px-5 py-4">
                        <div>
                            <label class="adm-label" for="f-category">Kategori</label>
                            <input id="f-category" type="text" wire:model="faq.category" class="adm-input">
                            @error('faq.category') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="f-question">Pertanyaan</label>
                            <input id="f-question" type="text" wire:model="faq.question" class="adm-input">
                            @error('faq.question') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="f-answer">Jawaban</label>
                            <textarea id="f-answer" rows="5" wire:model="faq.answer" class="adm-textarea"></textarea>
                            @error('faq.answer') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="adm-label" for="f-sort">Urutan</label>
                                <input id="f-sort" type="number" min="0" wire:model="faq.sort_order" class="adm-input">
                            </div>
                            <label class="flex items-center gap-2 self-end pb-2 text-sm text-slate-700">
                                <input type="checkbox" wire:model="faq.is_active" class="adm-checkbox"> Tampilkan
                            </label>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="resetFaq" class="adm-btn-secondary">Batal</button>
                        <button type="button" wire:click="saveFaq" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    @if ($tab === 'contacts')
        <x-admin.card title="Kontak Panitia" subtitle="Nomor yang dapat dihubungi calon mahasiswa." :padding="false">
            <div class="flex justify-end border-b border-slate-100 px-5 py-3">
                <button type="button" wire:click="createContact" class="adm-btn-primary adm-btn-sm"><x-admin.icon name="plus" class="h-3.5 w-3.5" /> Tambah</button>
            </div>
            @if ($contacts->isEmpty())
                <x-admin.empty-state icon="chat" title="Belum ada kontak" description="Tambahkan kontak panitia PMB." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($contacts as $item)
                        <div class="flex items-center justify-between gap-3 px-5 py-3" wire:key="contact-{{ $item->id }}">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $item->name }} <span class="font-normal text-slate-500">· {{ $item->position ?? 'Panitia' }}</span></p>
                                <p class="text-xs text-slate-500">{{ $item->phone }}@if ($item->email) · {{ $item->email }}@endif</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <x-admin.badge :tone="$item->is_active ? 'green' : 'slate'" dot>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                <button type="button" wire:click="editContact({{ $item->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                <button type="button" wire:click="deleteContact({{ $item->id }})" wire:confirm="Hapus kontak ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        @if ($contactForm)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
                <div class="w-full max-w-lg overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ $contactEditingId ? 'Edit Kontak' : 'Tambah Kontak' }}</h2>
                        <button type="button" wire:click="resetContact" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                    </div>
                    <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="adm-label" for="c-name">Nama</label>
                            <input id="c-name" type="text" wire:model="contact.name" class="adm-input">
                            @error('contact.name') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="c-position">Jabatan</label>
                            <input id="c-position" type="text" wire:model="contact.position" class="adm-input">
                            @error('contact.position') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="c-phone">WhatsApp</label>
                            <input id="c-phone" type="text" wire:model="contact.phone" class="adm-input" placeholder="628xxxxxxxxxx">
                            @error('contact.phone') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="adm-label" for="c-email">Email</label>
                            <input id="c-email" type="email" wire:model="contact.email" class="adm-input">
                            @error('contact.email') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="c-sort">Urutan</label>
                            <input id="c-sort" type="number" min="0" wire:model="contact.sort_order" class="adm-input">
                        </div>
                        <label class="flex items-center gap-2 self-end pb-2 text-sm text-slate-700">
                            <input type="checkbox" wire:model="contact.is_active" class="adm-checkbox"> Tampilkan
                        </label>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="resetContact" class="adm-btn-secondary">Batal</button>
                        <button type="button" wire:click="saveContact" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
