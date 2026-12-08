@props(['label', 'valeur'])

{{-- Un champ rempli automatiquement et figé (lecture seule). --}}
<div class="flex items-baseline gap-3">
    <label class="text-sm font-semibold text-gray-700 whitespace-nowrap">{{ $label }} :</label>
    <span class="flex-1 min-w-0 border-b border-gray-400 px-1 py-0.5 text-sm font-semibold text-gray-900">{{ $valeur }}</span>
</div>
