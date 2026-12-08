@props(['label', 'champ'])

{{-- Un champ « libellé : ________ » relié à l'état Alpine (identite.*). --}}
<div class="flex items-baseline gap-3">
    <label class="text-sm font-semibold text-gray-700 whitespace-nowrap">{{ $label }} :</label>
    <input type="text" x-model="{{ $champ }}" @input="touche()" :disabled="!peut"
        class="flex-1 min-w-0 border-0 border-b border-gray-400 focus:border-indigo-500 focus:ring-0 px-1 py-0.5 text-sm bg-transparent disabled:text-gray-700">
</div>
