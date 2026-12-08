{{-- Page identité de l'élève --}}
@php($en = $page['langue'] === 'en')
<div class="flex justify-end mb-6">
    <div class="w-28 h-32 border border-gray-500 flex items-center justify-center text-gray-400 text-sm">Photo</div>
</div>
<div class="space-y-4">
    <x-bulletin.ligne :label="$en ? 'Pupil’s Name' : 'Nom'" champ="identite.nom" />
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-bulletin.ligne :label="$en ? 'Date of birth' : 'Date de naissance'" champ="identite.date_naissance" />
        <x-bulletin.ligne :label="$en ? 'Place' : 'à'" champ="identite.lieu_naissance" />
    </div>
    <x-bulletin.ligne :label="$en ? 'Quarter' : 'Quartier'" champ="identite.quartier" />
    <x-bulletin.ligne :label="$en ? 'Health status' : 'État de santé'" champ="identite.etat_sante" />

    <div class="pt-3 font-bold text-gray-800">{{ $en ? 'Parent or Guardian' : 'Parent ou Tuteur' }}</div>
    <x-bulletin.ligne :label="$en ? 'Father’s name' : 'Nom du père'" champ="identite.pere" />
    <x-bulletin.ligne :label="$en ? 'Mother’s name' : 'Nom de la mère'" champ="identite.mere" />
    <x-bulletin.ligne :label="$en ? 'Tutor’s name' : 'Tuteur'" champ="identite.tuteur" />
    <x-bulletin.ligne :label="$en ? 'Phone number' : 'Numéro'" champ="identite.telephone" />

    <div class="pt-3 font-bold text-gray-800">Administration</div>
    <x-bulletin.ligne :label="$en ? 'Head-teacher' : 'Directeur'" champ="identite.directeur" />
    <x-bulletin.ligne :label="$en ? 'Phone number' : 'Numéro de téléphone'" champ="identite.tel_directeur" />
</div>
