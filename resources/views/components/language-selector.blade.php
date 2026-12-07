@props(['variant' => 'dark'])

@php
    $current = app()->getLocale();
    $locales = \App\Support\LocaleManager::SUPPORTED;
    $isDark = $variant === 'dark';
@endphp

<form
    method="POST"
    action="{{ route('locale.switch') }}"
    class="inline-flex items-center"
    aria-label="{{ __('bico.common.language_selector') }}"
>
    @csrf
    <div class="inline-flex items-center rounded-full p-0.5 border {{ $isDark ? 'bg-white/10 border-white/15' : 'bg-stone-100 border-stone-200' }}">
        @foreach($locales as $code => $meta)
            @php $active = $current === $code; @endphp
            <button
                type="submit"
                name="locale"
                value="{{ $code }}"
                title="{{ $meta['name'] }}"
                aria-label="{{ $meta['name'] }}"
                aria-pressed="{{ $active ? 'true' : 'false' }}"
                class="px-2.5 py-1 rounded-full text-[11px] sm:text-xs font-extrabold tracking-wide transition cursor-pointer flex items-center gap-1 {{ $active ? ($isDark ? 'bg-amber-400 text-[#24140d] shadow-xs' : 'bg-[#24140d] text-amber-300 shadow-xs') : ($isDark ? 'text-amber-100/80 hover:text-white hover:bg-white/10' : 'text-stone-600 hover:text-[#24140d] hover:bg-white') }}"
            >
                <span>{{ $meta['short'] }}</span>
            </button>
        @endforeach
    </div>
</form>
