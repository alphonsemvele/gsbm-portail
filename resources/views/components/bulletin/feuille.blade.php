@props(['titre' => null, 'large' => false])

{{-- Une « feuille » A4 du bulletin, reproduite à l'écran. --}}
<div {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm border border-gray-200 p-5 sm:p-8 mb-6 '.($large ? '' : 'max-w-3xl mx-auto')]) }}>
    @if ($titre)
        <h2 class="text-base font-bold uppercase tracking-wide text-gray-700 mb-4 pb-2 border-b border-gray-200">{{ $titre }}</h2>
    @endif
    {{ $slot }}
</div>
