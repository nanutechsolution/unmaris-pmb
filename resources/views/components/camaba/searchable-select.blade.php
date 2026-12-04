@props([
    'property',
    'label',
    'options' => [],
    'value' => '',
    'placeholder' => 'Pilih',
    'disabled' => false,
    'disabledHint' => null,
    'required' => false,
    'emptyText' => 'Wilayah tidak ditemukan.',
])

@php
    $options = collect($options)
        ->map(fn ($option) => [
            'code' => (string) ($option['code'] ?? ''),
            'name' => (string) ($option['name'] ?? ''),
        ])
        ->filter(fn ($option) => $option['name'] !== '')
        ->values()
        ->all();

    $value = (string) $value;
    $selected = collect($options)->firstWhere('name', $value);
    $display = $selected['name'] ?? $value;
    $hasError = $errors->has($property);
    $inputId = 'wilayah-'.$property;
    $signature = md5($value.'|'.json_encode($options));
    $key = 'wilayah-select-'.$property.'-'.$signature;
    $hint = $disabledHint ?? $placeholder;
@endphp

<div wire:key="{{ $key }}">
    <label for="{{ $inputId }}" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">
        {{ $label }}
        @if ($required)
            <x-camaba.required />
        @endif
    </label>

    <div
        x-data="{
            open: false,
            query: @js($display),
            selected: @js($display),
            options: @js($options),
            disabled: @js((bool) $disabled),
            placeholder: @js($placeholder),
            disabledHint: @js($hint),
            emptyText: @js($emptyText),
            active: -1,
            loading: false,
            get filtered() {
                const term = this.query.trim().toLowerCase();
                if (term === '' || term === this.selected.trim().toLowerCase()) {
                    return this.options;
                }
                return this.options.filter((option) => option.name.toLowerCase().includes(term));
            },
            openList() {
                if (this.disabled) return;
                this.open = true;
                this.active = -1;
                if (this.query === this.selected) {
                    this.query = '';
                }
                this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
            },
            closeList() {
                this.open = false;
                this.active = -1;
                this.query = this.selected;
            },
            move(direction) {
                if (!this.open) { this.openList(); return; }
                const count = this.filtered.length;
                if (count === 0) { this.active = -1; return; }
                this.active = (this.active + direction + count) % count;
                this.$nextTick(() => {
                    const item = this.$refs.list && this.$refs.list.querySelector('[data-active=\'true\']');
                    if (item) item.scrollIntoView({ block: 'nearest' });
                });
            },
            choose(option) {
                if (!option || this.disabled) return;
                this.selected = option.name;
                this.query = option.name;
                this.open = false;
                this.active = -1;
                this.loading = true;
                Promise.resolve(this.$wire.set(@js($property), option.name)).finally(() => {
                    this.loading = false;
                });
            },
            restore() {
                if (!this.open) {
                    this.query = this.selected;
                }
            },
        }"
        x-on:click.outside="if (open) closeList()"
        class="relative"
    >
        <div class="relative">
            <input
                x-ref="search"
                id="{{ $inputId }}"
                type="text"
                x-model="query"
                x-bind:disabled="disabled"
                x-bind:placeholder="disabled ? disabledHint : (selected || placeholder)"
                x-on:focus="openList()"
                x-on:click="openList()"
                x-on:input="if (! disabled) { open = true; active = -1 }"
                x-on:keydown.arrow-down.prevent="move(1)"
                x-on:keydown.arrow-up.prevent="move(-1)"
                x-on:keydown.enter.prevent="if (open && active >= 0 && filtered[active]) choose(filtered[active])"
                x-on:keydown.escape.prevent="closeList()"
                x-on:keydown.tab="closeList()"
                x-on:blur="setTimeout(() => restore(), 150)"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                x-bind:aria-expanded="open"
                aria-controls="{{ $inputId }}-list"
                @class([
                    'block w-full rounded-lg border bg-white px-3 py-2.5 pr-10 text-base focus:outline-none focus:ring-1 sm:text-sm',
                    'border-red-500 focus:border-red-500 focus:ring-red-500' => $hasError,
                    'border-slate-300 focus:border-unmaris-blue focus:ring-unmaris-blue' => ! $hasError,
                    'cursor-not-allowed bg-slate-100 text-slate-400' => $disabled,
                ])
                @if ($hasError) aria-invalid="true" @endif
            >

            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center gap-1 pr-3">
                <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin text-unmaris-blue" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <svg x-show="! loading" class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>
        </div>

        <div
            x-show="open && ! disabled"
            x-cloak
            x-transition
            x-ref="list"
            id="{{ $inputId }}-list"
            role="listbox"
            class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
        >
            <template x-for="(option, index) in filtered" :key="option.code + '|' + option.name">
                <button
                    type="button"
                    role="option"
                    x-bind:aria-selected="option.name === selected"
                    x-bind:data-active="index === active"
                    x-on:click="choose(option)"
                    x-on:mousedown.prevent
                    class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-slate-100"
                    x-bind:class="index === active ? 'bg-slate-100' : ''"
                >
                    <span x-text="option.name"></span>
                    <svg x-show="option.name === selected" class="h-4 w-4 shrink-0 text-unmaris-blue" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.42l-7.5 7.5a1 1 0 01-1.42 0l-3.5-3.5a1 1 0 111.42-1.42l2.79 2.79 6.79-6.79a1 1 0 011.42 0z" clip-rule="evenodd" />
                    </svg>
                </button>
            </template>

            <p x-show="filtered.length === 0" class="px-3 py-3 text-sm text-slate-500">
                <span x-text="emptyText"></span>
                <span x-show="query.trim() !== ''" class="font-semibold text-slate-700" x-text="' &quot;' + query.trim() + '&quot;'"></span>
            </p>
        </div>
    </div>

    @error($property)
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
