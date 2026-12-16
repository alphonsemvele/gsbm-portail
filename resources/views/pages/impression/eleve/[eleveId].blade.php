<?php
use function Laravel\Folio\name;

name('impression.eleve');
?>
@php
    use App\Models\Eleve;
    use App\Models\Bulletin;
    use App\Bulletins\ModeleBulletin;
    use App\Services\InscriptionService;

    $eleve = Eleve::findOrFail((int) $eleveId);
    $annee = InscriptionService::anneeCourante();

    $inscription = $eleve->inscriptions()
        ->where('annee_scolaire', $annee)
        ->with(['classe.filiere.section', 'classe.responsable'])
        ->latest('id')->first();
    $classe = $inscription?->classe;
    $classeNom = $classe?->name ?? '—';

    $bulletin = Bulletin::pour($eleve, $annee);
    $type = $bulletin?->type;
    abort_unless($bulletin && ModeleBulletin::existe((string) $type), 404, "Aucun bulletin pour cet élève.");

    $grille = $bulletin->grille ?? [];
    $observations = $bulletin->observations ?? [];
    // Identité : on force les infos d'état civil depuis la FICHE ÉLÈVE (fiable),
    // car les champs saisis dans le bulletin sont parfois décalés (prénom dans la
    // date, etc.). Le reste (parents, directeur…) est conservé tel que saisi.
    $identite = array_merge($bulletin->identite ?? [], [
        'nom' => trim(($eleve->nom ?? '').' '.($eleve->prenoms ?? '')),
        'date_naissance' => $eleve->date_naissance?->format('d/m/Y'),
        'lieu_naissance' => (string) $eleve->lieu_naissance,
    ]);

    // Seulement le niveau de l'année en cours (on ignore un niveau d'une année
    // passée resté rempli dans le même livret).
    $pref = ModeleBulletin::prefPourClasse((string) $type, $classeNom, $grille);
    $pages = ModeleBulletin::pagesImpression((string) $type, $pref);

    $titulaire = $classe?->responsable;
    $valeurs = [
        'nom' => (string) $eleve->nom,
        'prenoms' => (string) $eleve->prenoms,
        'ecole' => ModeleBulletin::ecole((string) $type),
        'enseignant' => $titulaire ? trim(($titulaire->name ?? '').' '.($titulaire->lastname ?? '')) : '',
        'classe' => $classeNom,
        'annee' => $annee,
    ];

    $nomEleve = $eleve->nomComplet();
    $retour = $classe ? route('impression.classe', ['specialiteId' => $classe->id]) : route('impression.index');
@endphp

<x-layouts.impression :title="'Bulletin — '.$nomEleve">
    @vite('resources/js/impression.js')

    {{-- Barre d'action (non imprimée) --}}
    <div class="no-print sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200 px-4 py-3 flex flex-wrap items-center gap-3 shadow-sm">
        <a href="{{ $retour }}" class="text-gray-500 hover:text-gray-800 text-sm">← Retour à la classe</a>
        <div class="flex-1 min-w-[160px]">
            <div class="font-bold text-gray-900 leading-tight">{{ $nomEleve }}</div>
            <div class="text-xs text-gray-500">{{ $classeNom }} · {{ ModeleBulletin::libelleType((string) $type) }}</div>
        </div>
        <button type="button" onclick="window.telechargerBulletinPdf()"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            📥 Enregistrer en PDF
        </button>
    </div>

    <div class="no-print max-w-3xl mx-auto px-4 pt-4 text-xs text-gray-600">
        Le bulletin s'enregistre à l'identique de l'aperçu. Dans la fenêtre qui s'ouvre,
        choisissez <strong>« Destination : Enregistrer au format PDF »</strong> puis
        <strong>Enregistrer</strong>.
    </div>

    @include('impression.feuilles', compact('pages', 'type', 'annee', 'valeurs', 'grille', 'observations', 'identite'))
</x-layouts.impression>
