@props(['label', 'champ'])

{{-- Une case d'observation (Enseignant / Directeur / Parent) par trimestre. --}}
<div>
    <div class="text-xs font-semibold text-gray-600 uppercase mb-1">{{ $label }}</div>
    <textarea rows="3" x-model="observations.{{ $champ }}" @input="touche()" :disabled="!peut"
        class="w-full rounded-lg border border-gray-300 p-2 text-sm disabled:bg-gray-50"></textarea>
</div>
