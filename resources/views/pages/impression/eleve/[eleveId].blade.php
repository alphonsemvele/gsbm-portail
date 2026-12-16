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
    <div x-data="{ gen: false, p: 0, total: 0, async go() {
            if (this.gen) return;
            this.gen = true; this.p = 0; this.total = 0;
            try {
                await window.telechargerBulletinPdf(@js($nomEleve), (i, t) => { this.p = i; this.total = t; });
            } catch (e) {
                alert('Désolé, la génération du PDF a échoué : ' + (e?.message || e));
            } finally {
                this.gen = false;
            }
        } }"
        class="no-print sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200 px-4 py-3 flex flex-wrap items-center gap-3 shadow-sm">
        <a href="{{ $retour }}" class="text-gray-500 hover:text-gray-800 text-sm">← Retour à la classe</a>
        <div class="flex-1 min-w-[160px]">
            <div class="font-bold text-gray-900 leading-tight">{{ $nomEleve }}</div>
            <div class="text-xs text-gray-500">{{ $classeNom }} · {{ ModeleBulletin::libelleType((string) $type) }}</div>
        </div>
        <button type="button" @click="go()" :disabled="gen"
            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
            <span x-show="!gen">📥 Télécharger en PDF</span>
            <span x-show="gen">⏳ Génération… <span x-text="p"></span>/<span x-text="total"></span></span>
        </button>
    </div>

    <div class="no-print max-w-3xl mx-auto px-4 pt-4 text-xs text-gray-500">
        Le fichier PDF du bulletin se télécharge directement. La génération prend quelques secondes.
    </div>

    @include('impression.feuilles', compact('pages', 'type', 'annee', 'valeurs', 'grille', 'observations', 'identite'))
</x-layouts.impression>
