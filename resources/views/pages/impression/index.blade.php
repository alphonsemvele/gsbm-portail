<?php
use function Laravel\Folio\name;

name('impression.index');
?>
@php
    use App\Models\Specialite;
    use App\Models\Inscription;
    use App\Services\InscriptionService;

    $annee = InscriptionService::anneeCourante();

    $classes = Specialite::whereHas('filiere', fn ($q) => $q->where('institution', 'GSBM'))
        ->with('filiere.section')
        ->get();

    // Effectif par classe (année en cours).
    $effectifs = Inscription::where('annee_scolaire', $annee)
        ->whereIn('specialite_id', $classes->pluck('id'))
        ->selectRaw('specialite_id, count(distinct eleve_id) as n')
        ->groupBy('specialite_id')
        ->pluck('n', 'specialite_id');

    $parSection = $classes
        ->sortBy(fn ($c) => $c->name)
        ->groupBy(fn ($c) => $c->filiere?->section?->name ?? 'Autres');
@endphp

<x-layouts.impression title="Impression des bulletins">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Impression des bulletins</h1>
        <p class="text-gray-500 mt-1">Choisissez une classe, puis imprimez (ou enregistrez en PDF) le bulletin de chaque élève. Année {{ $annee }}.</p>

        @forelse ($parSection as $section => $liste)
            <div class="mt-8">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500 mb-3">{{ $section }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($liste as $c)
                        <a href="{{ route('impression.classe', ['specialiteId' => $c->id]) }}"
                           class="flex items-center justify-between rounded-xl bg-white border border-gray-100 shadow-sm px-4 py-3 hover:border-indigo-300 hover:shadow transition">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $c->name }}</div>
                                <div class="text-xs text-gray-400">{{ $c->filiere?->name }}</div>
                            </div>
                            <div class="text-sm text-gray-500">{{ $effectifs[$c->id] ?? 0 }} élève(s) →</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="mt-8 text-gray-500">Aucune classe GSBM trouvée.</p>
        @endforelse
    </div>
</x-layouts.impression>
