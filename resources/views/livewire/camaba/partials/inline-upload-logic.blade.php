<!-- Inline Upload Logic - Sudah diformat total, tanpa emoji, shadow-neo, gradient, bounce -->
<form wire:submit.prevent="save"
      x-data="{ uploading: false, progress: 0 }"
      x-on:livewire-upload-start="uploading = true"
      x-on:livewire-upload-finish="uploading = false"
      x-on:livewire-upload-error="uploading = false"
      x-on:livewire-upload-progress="progress = $event.detail.progress">

    <div class="mb-4">
        <div class="border-2 border-indigo-200 bg-indigo-50 rounded-lg p-6 text-center hover:bg-white transition cursor-pointer relative group overflow-hidden">

            <!-- PROGRESS BAR OVERLAY -->
            <div x-show="uploading" class="absolute inset-0 z-50 flex flex-col items-center justify-center bg-white/95 backdrop-blur transition-all" style="display: none;">
                <div class="text-md mb-2">Upload</div>
                <div class="w-2/4 bg-gray-200 rounded-full h-4 mb-2 overflow-hidden border border-gray-300">
                    <div class="bg-indigo-500 h-full rounded-full transition-all duration-300" :style="'width: ' + progress + '%'"></div>
                </div>
                <span class="text-sm font-black text-indigo-400" x-text="'Mengunggah... ' + progress + '%'"></span>
            </div>

            <div class="text-center w-full">
                @if ($bukti_transfer)
                    <!-- Preview Container -->
                    <div class="relative inline-block group/preview" x-init="uploading = false; progress = 0">
                        <!-- Image Preview -->
                        <img src="{{ $bukti_transfer->temporaryUrl() }}" class="h-24 mx-auto rounded shadow-sm border-2 border-indigo-200 object-contain bg-indigo-50">

                        <!-- Remove Button -->
                        <button type="button" wire:click="$set('bukti_transfer', null)" class="absolute -top-2 -right-2 bg-indigo-300 text-white rounded-full p-1.5 shadow-md border-2 border-white hover:bg-indigo-400 transition">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-indigo-400 font-kerning uppercase tracking-wide flex items-center justify-center gap-1">
                        <span>Foto Siap Kirim</span>
                    </p>
                @else
                    <!-- Upload Placeholder -->
                    <div class="flex justify-center mb-2">
                        <span class="text-3xl group-hover:scale-110 transition-transform block">Unggah</span>
                    </div>
                    <div class="flex flex-col items-center justify-center">
                        <label for="file-upload" class="relative cursor-pointer rounded-md font-black text-indigo-400 hover:underline">
                            <span>Pilih File</span>
                            <input id="file-upload" wire:model="bukti_transfer" type="file" class="sr-only" accept="image/png, image/jpeg, image/jpg">
                        </label>
                        <p class="text-xs font-bold text-gray-300 mt-1">JPG/PNG (Max 2MB)</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @error('bukti_transfer') 
    <div class="bg-indigo-50 border-l-4 border-indigo-300 text-indigo-300 p-2 mt-2 text-xs font-bold animate-fade-in-up">
        ⚠️ {{ $message }}
    </div>
    @enderror
    </div>

    @if($bukti_transfer)
    <button type="submit"
            :disabled="uploading"
            wire:loading.attr="disabled"
            wire:target="save"
            class="w-full bg-indigo-500 hover:bg-indigo-600 text-white font-black py-3 px-6 rounded-lg border-2 border-indigo-300 shadow-sm hover:shadow-none hover:-translate-y-0.5 transition-all uppercase tracking-wider flex justify-center items-center gap-2 disabled:opacity-70">
        <span x-show="!uploading" wire:loading.remove wire:target="save">KIRIM BUKTI BAYAR</span>
        <span x-show="uploading">MENUNGGU UPLOAD...</span>
        <span wire:loading wire:target="save" style="display:none;">MENYIMPAN DATA...</span>
    </button>
    @endif
</form>