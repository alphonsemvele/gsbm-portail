<?php
use function Laravel\Folio\name;

name('impression.classe');
?>
@php
    use App\Models\Specialite;
    use App\Models\Inscription;
    use App\Models\Bulletin;
    use App\Bulletins\ModeleBulletin;
    use App\Services\InscriptionService;

    $classe = Specialite::with('filiere.section', 'responsable')->findOrFail((int) $specialiteId);
    $annee = InscriptionService::anneeCourante();

    $inscriptions = Inscription::where('specialite_id', $classe->id)
        ->where('annee_scolaire', $annee)
        ->with('eleve')
        ->get()
        ->filter(fn ($i) => $i->eleve)
        ->unique('eleve_id')
        ->sortBy(fn ($i) => $i->eleve->nomComplet())
        ->values();

    $bulletins = Bulletin::where('annee_scolaire', $annee)
        ->whereIn('eleve_id', $inscriptions->pluck('eleve_id'))
        ->get()->keyBy('eleve_id');

    $titulaire = $classe->responsable;
    $titNom = $titulaire ? trim(($titulaire->name ?? '').' '.($titulaire->lastname ?? '')) : '—';
@endphp

<x-layouts.impression :title="'Impression — '.$classe->name">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
        <a href="{{ route('impression.index') }}" class="text-gray-500 hover:text-gray-800 text-sm">← Toutes les classes</a>

        <div class="mt-3 mb-6">
            <h1 class="text-2xl font-bold text-gray-900">{{ $classe->name }}</h1>
            <p class="text-gray-500">
                {{ $classe->filiere?->section?->name ?? '' }} · Enseignant : {{ $titNom }} · {{ $annee }}
            </p>
            <p class="text-gray-400 text-sm mt-1">{{ $inscriptions->count() }} élève(s)</p>
        </div>

        <div class="rounded-2xl bg-white shadow-sm border border-gray-100 divide-y divide-gray-100">
            @forelse ($inscriptions as $ins)
                @php($b = $bulletins->get($ins->eleve_id))
                @php($type = $b?->type ?? ModeleBulletin::typePour($ins->eleve, $annee))
                {{-- Avancement du niveau de CETTE classe uniquement (on ignore un
                     niveau d'une année passée resté rempli dans le même livret). --}}
                @php($pref = ($b && $type) ? ModeleBulletin::prefPourClasse($type, $classe->name, $b->grille ?? []) : null)
                @php($prog = ($b && $type) ? ModeleBulletin::progressionNiveau($type, $b->grille ?? [], $pref) : 0)
                @php($aDonnees = ($b && $type) ? ModeleBulletin::aDonneesNiveau($type, $b->grille ?? [], $b->observations ?? [], $pref) : false)
                @php($rang = ($b && $type) ? ModeleBulletin::rangNiveau($type, $b->grille ?? [], $b->observations ?? [], $pref) : '')
                <div class="flex items-center gap-3 p-3 sm:p-4 {{ ! $aDonnees ? 'bg-rose-50' : '' }}">
                    <div class="flex-1 min-w-0">
                        <div class="font-medium text-gray-900 truncate">{{ $ins->eleve->nomComplet() }}</div>
                        <div class="text-xs text-gray-400 font-mono">{{ $ins->eleve->matricule }}</div>
                    </div>
                    @if ($rang !== '')
                        <div class="shrink-0 rounded-lg bg-indigo-50 border border-indigo-100 px-2.5 py-1 text-center">
                            <div class="text-[10px] uppercase tracking-wide text-indigo-400 leading-none">Rang</div>
                            <div class="text-sm font-bold text-indigo-700 leading-tight">{{ $rang }}</div>
                        </div>
                    @endif
                    @if (! $aDonnees)
                        <div class="text-xs font-semibold text-rose-600">VIDE</div>
                    @elseif ($prog > 0)
                        <div class="text-xs font-semibold text-emerald-600">{{ $prog }}% rempli</div>
                    @else
                        <div class="text-xs font-semibold text-amber-600">en cours</div>
                    @endif
                    @if ($type && ModeleBulletin::existe($type))
                        <a href="{{ route('impression.eleve', ['eleveId' => $ins->eleve_id]) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            📥 Télécharger le PDF
                        </a>
                    @else
                        <span class="text-xs text-gray-400">—</span>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-gray-500">Aucun élève inscrit dans cette classe pour {{ $annee }}.</div>
            @endforelse
        </div>
    </div>
</x-layouts.impression>
