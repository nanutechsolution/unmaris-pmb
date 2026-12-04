@props([
    'id' => 'password',
    'label' => 'Kata Sandi',
    'model' => 'password',
    'autocomplete' => 'current-password',
    'placeholder' => 'Kata sandi',
    'required' => true,
    'autofocus' => false,
])

<div x-data="{ visible: false }">
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <label for="{{ $id }}" class="block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</label>
        @if (isset($aside))
            {{ $aside }}
        @endif
    </div>

    <div class="relative">
        <input id="{{ $id }}" type="password" x-ref="input" :type="visible ? 'text' : 'password'"
               wire:model="{{ $model }}" autocomplete="{{ $autocomplete }}" autocapitalize="none" spellcheck="false"
               @if ($required) required @endif @if ($autofocus) autofocus @endif
               placeholder="{{ $placeholder }}"
               {{ $attributes->merge(['class' => 'block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3 pr-11 text-sm text-slate-900 shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue']) }}>

        <button type="button"
                @click="visible = !visible; $nextTick(() => $refs.input.focus())"
                aria-label="Tampilkan kata sandi" aria-pressed="false"
                :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                :aria-pressed="visible.toString()"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-slate-400 transition hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-unmaris-blue">
            <x-camaba.icon name="eye" x-show="! visible" />
            <x-camaba.icon name="eye-slash" x-show="visible" x-cloak />
        </button>
    </div>

    @error($model) <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
</div>
