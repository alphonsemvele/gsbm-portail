{{-- Page de couverture --}}
<x-bulletin.entete :type="$type" />
<div class="my-6 bg-[#1e2a52] text-white text-center rounded py-6 px-4 shadow-lg">
    <div class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $page['titre'] }}</div>
    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $page['sous_titre'] }}</div>
</div>
<p class="text-center italic text-gray-600">
    {{ $page['langue'] === 'en' ? '“A child that we educate is a Nation that we build”' : '« Un enfant que nous éduquons est une nation que nous construisons »' }}
</p>
<p class="text-center text-gray-700 mt-1">
    {{ $page['langue'] === 'en' ? 'Academic Year' : 'Année académique' }} : <strong>{{ $annee }}</strong>
</p>
<div class="mt-10 space-y-5 max-w-xl mx-auto">
    <x-bulletin.fige :label="$page['langue'] === 'en' ? 'Name' : 'Nom'" :valeur="$valeurs['nom'] ?? ''" />
    <x-bulletin.fige :label="$page['langue'] === 'en' ? 'Surname' : 'Prénom'" :valeur="$valeurs['prenoms'] ?? ''" />
    <x-bulletin.ligne :label="$page['langue'] === 'en' ? 'Parent Address' : 'Adresse Parent'" champ="identite.adresse_parent" />
</div>
