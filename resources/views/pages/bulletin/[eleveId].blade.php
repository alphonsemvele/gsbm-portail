<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;
use App\Models\Eleve;
use App\Models\Bulletin;
use App\Bulletins\ModeleBulletin;
use App\Services\InscriptionService;

name('bulletin.remplir');
middleware(['auth', 'verified']);

new class extends Component {
    public int $eleveId = 0;
    public string $annee = '';
    public ?string $type = null;
    public array $pages = [];
    public array $valeurs = [];
    public array $identite = [];
    public array $grille = [];
    public array $observations = [];
    public int $progression = 0;
    public bool $peutModifier = false;
    public bool $estAdmin = false;
    public bool $verrouille = false;
    public string $classeNom = '';

    #[Computed]
    public function eleve(): Eleve
    {
        return Eleve::findOrFail($this->eleveId);
    }

    public function mount(string $eleveId): void
    {
        $this->eleveId = (int) $eleveId;
        $eleve = Eleve::findOrFail($this->eleveId);
        $this->annee = InscriptionService::anneeCourante();

        $inscription = $eleve->inscriptions()
            ->where('annee_scolaire', $this->annee)
            ->with('classe.responsable')->latest('id')->first();
        $classe = $inscription?->classe;
        $classeId = $inscription?->specialite_id;
        $this->classeNom = $classe?->name ?? '—';

        $u = auth()->user();
        $estAdmin = $u->aLeRole('admin');
        $estTitulaire = $u->aLeRole('enseignant') && $classeId && (int) $u->specialite_id === (int) $classeId;
        abort_unless($estAdmin || $estTitulaire, 403, "Ce bulletin n'est pas de votre ressort.");
        $this->estAdmin = $estAdmin;
        $peutBase = $estAdmin || $estTitulaire;

        $bulletin = Bulletin::pour($eleve, $this->annee);
        $this->type = $bulletin?->type;
        if (! $bulletin || ! ModeleBulletin::existe((string) $this->type)) {
            $this->peutModifier = $peutBase;
            return;
        }

        // Validé par l'admin → lecture seule pour tout le monde (l'admin rouvre).
        $this->verrouille = $bulletin->estValide();
        $this->peutModifier = $peutBase && ! $this->verrouille;

        $this->pages = ModeleBulletin::pagesHybride($this->type);
        $this->identite = $bulletin->identite ?? [];
        $this->grille = $bulletin->grille ?? [];
        $this->observations = $bulletin->observations ?? [];
        $this->progression = (int) ($bulletin->progression ?? 0);

        $titulaire = $classe?->responsable;
        $this->valeurs = [
            'nom' => (string) $eleve->nom,
            'prenoms' => (string) $eleve->prenoms,
            'ecole' => ModeleBulletin::ecole($this->type),
            'enseignant' => $titulaire ? trim($titulaire->name.' '.$titulaire->lastname) : '',
            'classe' => $this->classeNom,
            'annee' => $this->annee,
        ];
    }

    public function enregistrer(array $identite, array $grille, array $observations): void
    {
        abort_unless($this->peutModifier && $this->pages, 403);

        $bulletin = Bulletin::firstOrNew(['eleve_id' => $this->eleveId, 'annee_scolaire' => $this->annee]);
        // Un bulletin validé ne se modifie plus, même depuis un onglet resté ouvert.
        abort_if($bulletin->estValide(), 403, 'Bulletin validé — modification impossible.');

        // On NE touche PAS aux propriétés publiques ($this->grille / progression) :
        // sinon Livewire re-render tout le composant et « fait sauter » la saisie.
        // La saisie vit dans Alpine ; le serveur ne fait qu'enregistrer.
        $progression = ModeleBulletin::progression($this->type, $grille);

        $bulletin->forceFill([
            'type' => $this->type,
            'identite' => $identite,
            'grille' => $grille,
            'observations' => $observations,
            'progression' => $progression,
            'rempli_par' => auth()->id(),
        ])->save();
    }

    /** L'admin verrouille le bulletin : l'enseignant passe en lecture seule. */
    public function valider(): void
    {
        abort_unless($this->estAdmin, 403);

        $bulletin = Bulletin::firstOrNew(['eleve_id' => $this->eleveId, 'annee_scolaire' => $this->annee]);
        $bulletin->forceFill([
            'type' => $this->type ?? $bulletin->type,
            'valide_le' => now(),
            'valide_par' => auth()->id(),
        ])->save();

        $this->verrouille = true;
        $this->peutModifier = false;
        // L'affichage est déjà mis à jour côté Alpine ; on N'invoque PAS de re-render
        // (skipRender) → aucun re-morph du DOM, donc la page ne bouge pas.
        $this->skipRender();
    }

    /** L'admin rouvre le bulletin : l'enseignant peut de nouveau le remplir. */
    public function rouvrir(): void
    {
        abort_unless($this->estAdmin, 403);

        $bulletin = Bulletin::where(['eleve_id' => $this->eleveId, 'annee_scolaire' => $this->annee])->first();
        $bulletin?->forceFill(['valide_le' => null, 'valide_par' => null])->save();

        $this->verrouille = false;
        $this->peutModifier = true;
        $this->skipRender();
    }

    public function retour(): string
    {
        return auth()->user()->aLeRole('admin') && ! auth()->user()->aLeRole('enseignant')
            ? route('admin.bulletins') : route('specialite.bulletins');
    }
};
?>

@php($nomEleve = \App\Models\Eleve::find($eleveId)?->nomComplet() ?? 'Élève')

<x-layouts.app title="Bulletin — {{ $nomEleve }}">
    @volt
    <div class="pb-10 bg-gray-100 min-h-screen">
        @if (! $pages)
            <div class="max-w-2xl mx-auto rounded-2xl bg-white p-10 text-center shadow-sm border border-gray-100 mt-6">
                <h1 class="text-xl font-semibold text-gray-900">Bulletin indisponible</h1>
                <p class="mt-2 text-gray-500">
                    @if ($type === 'primaire_franco')
                        Le bulletin du <strong>primaire francophone</strong> sera disponible prochainement.
                    @else
                        Aucune classe/section reconnue pour {{ $this->eleve->nomComplet() }} en {{ $annee }}.
                    @endif
                </p>
                <a href="{{ $this->retour() }}" class="inline-block mt-6 px-5 py-2.5 rounded-xl bg-gray-900 text-white text-sm font-semibold">Retour</a>
            </div>
        @else
        <div x-cloak x-data="{
            page: 0,
            total: {{ count($pages) }},
            cle: 'gsbm-bulletin-{{ $eleveId }}-{{ $annee }}',
            identite: @js((object) $identite),
            grille: @js((object) $grille),
            observations: @js((object) $observations),
            peut: @js($peutModifier),
            verrou: @js($verrouille),
            enEnvoi: false, sauvegarde: false, modif: false, erreur: false, minuteur: null,
            init() {
                // Reprend un brouillon local non enregistré (coupure réseau, onglet fermé…).
                try {
                    const brut = localStorage.getItem(this.cle);
                    if (brut) {
                        const d = JSON.parse(brut);
                        if (d && d.dirty) {
                            if (d.identite) this.identite = d.identite;
                            if (d.grille) this.grille = d.grille;
                            if (d.observations) this.observations = d.observations;
                            this.modif = true;
                        }
                    }
                } catch (e) {}
                // Réessaie d'enregistrer dès que la connexion revient.
                window.addEventListener('online', () => { if (this.modif && this.peut) this.sauver(); });
                // Évite de quitter avec des modifications non enregistrées.
                window.addEventListener('beforeunload', (e) => { if (this.modif) { e.preventDefault(); e.returnValue = ''; } });
            },
            suivant() { if (this.page < this.total - 1) { this.page++; this.haut(); } },
            precedent() { if (this.page > 0) { this.page--; this.haut(); } },
            haut() { window.scrollTo({ top: 0, behavior: 'instant' }); },
            set(cle, val) { if (!this.peut) return; this.grille[cle] = (this.grille[cle] === val ? '' : val); this.touche(); },
            touche() {
                this.sauvegarde = false; this.modif = true; this.persiste();
                // Sauvegarde automatique après une pause de saisie (espacée pour ne
                // pas saturer une connexion lente). Les notes sont de toute façon
                // gardées en local à chaque frappe.
                clearTimeout(this.minuteur);
                this.minuteur = setTimeout(() => { if (this.modif && this.peut && navigator.onLine) this.sauver(); }, 8000);
            },
            persiste() {
                try { localStorage.setItem(this.cle, JSON.stringify({ dirty: true, identite: this.identite, grille: this.grille, observations: this.observations, t: Date.now() })); } catch (e) {}
            },
            sauver() {
                if (!this.peut || this.enEnvoi) return;
                clearTimeout(this.minuteur); this.enEnvoi = true; this.erreur = false;
                // Garde-fou : si l'envoi traîne (connexion très lente/coupée), on
                // débloque le bouton au bout de 25 s et on propose « Réessayer ».
                const secours = setTimeout(() => { if (this.enEnvoi) { this.enEnvoi = false; this.erreur = true; } }, 25000);
                $wire.enregistrer(this.identite, this.grille, this.observations)
                    .then(() => { clearTimeout(secours); this.enEnvoi = false; this.sauvegarde = true; this.modif = false; try { localStorage.setItem(this.cle, JSON.stringify({ dirty: false })); } catch (e) {} setTimeout(() => this.sauvegarde = false, 2500); })
                    .catch(() => { clearTimeout(secours); this.enEnvoi = false; this.erreur = true; }); // données gardées en local
            },
            // Valider / Rouvrir : on met l'affichage à jour tout de suite ici, et le
            // serveur enregistre SANS re-render (skipRender) → aucun re-morph du DOM,
            // donc la page ne bouge pas d'un pixel.
            verrouiller() {
                if (!confirm('Valider ce bulletin ? L’enseignant ne pourra plus le modifier (lecture seule).')) return;
                this.verrou = true; this.peut = false;
                $wire.valider();
            },
            deverrouiller() {
                if (!confirm('Rouvrir ce bulletin ? L’enseignant pourra de nouveau le modifier.')) return;
                this.verrou = false; this.peut = true;
                $wire.rouvrir();
            },
        }">

            {{-- Barre d'action --}}
            <div class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200 px-3 sm:px-5 py-2.5 flex flex-wrap items-center gap-3 shadow-sm">
                <a href="{{ $this->retour() }}" class="text-gray-500 hover:text-gray-800 text-sm">← Retour</a>
                <div class="flex-1 min-w-[160px]">
                    <div class="font-bold text-gray-900 leading-tight text-sm">{{ $this->eleve->nomComplet() }}</div>
                    <div class="text-xs text-gray-500">{{ $classeNom }} · {{ \App\Bulletins\ModeleBulletin::libelleType($type) }}</div>
                </div>
                @if ($peutModifier)
                  <template x-if="peut">
                   <div class="flex flex-wrap items-center gap-3">
                    <button type="button" @click="sauver()" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" :class="enEnvoi ? 'bg-emerald-400' : (erreur ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700')" :disabled="enEnvoi">
                        <span x-show="!enEnvoi" x-text="erreur ? 'Réessayer' : 'Enregistrer'"></span><span x-show="enEnvoi">Envoi…</span>
                    </button>
                    <span x-show="sauvegarde" x-transition.opacity class="text-xs font-medium text-emerald-600">✓ enregistré</span>
                    <span x-show="modif && !enEnvoi && !sauvegarde && !erreur" class="text-xs font-medium text-amber-600">● non enregistré</span>
                    <span x-show="erreur" class="text-xs font-medium text-rose-600">⚠ connexion perdue — vos notes sont gardées, cliquez Réessayer</span>
                   </div>
                  </template>
                @endif
                @if ($estAdmin)
                    <button type="button" x-show="verrou" style="display:none" @click="deverrouiller()" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold">🔓 Rouvrir</button>
                    <button type="button" x-show="!verrou" @click="verrouiller()" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">🔒 Valider</button>
                @endif
            </div>

            <div x-show="verrou" style="display:none" class="bg-amber-50 border-b border-amber-200 text-amber-800 text-sm text-center py-2 px-3">
                🔒 Bulletin <strong>validé</strong> — lecture seule.@if ($estAdmin) Cliquez « Rouvrir » pour autoriser à nouveau la saisie.@endif
            </div>

            {{-- Navigation haut --}}
            <div class="flex items-center justify-center gap-4 py-3 px-3">
                <button type="button" @click="precedent()" :disabled="page===0" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold disabled:opacity-40 hover:bg-gray-50">← Précédent</button>
                <div class="text-sm text-gray-600">Page <span class="font-bold" x-text="page + 1"></span> / {{ count($pages) }}</div>
                <button type="button" @click="suivant()" :disabled="page===total-1" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold disabled:opacity-40 hover:bg-gray-50">Suivant →</button>
            </div>

            {{-- La feuille A4 courante — wire:ignore : Livewire ne remorphe jamais
                 cette zone (saisie gérée par Alpine), pour que ça ne « saute » pas. --}}
            <div class="px-2 sm:px-4 flex justify-center" wire:ignore>
                @foreach ($pages as $i => $page)
                    <template x-if="page === {{ $i }}">
                        <div class="feuille-a4">
                            @if (isset($page['img']))
                                <img src="/bulletins/{{ $page['img'] }}?v={{ @filemtime(public_path('bulletins/'.$page['img'])) ?: 1 }}" alt="Page {{ $i + 1 }}" class="feuille-img select-none" draggable="false">
                                @foreach ($page['champs'] ?? [] as $c)
                                    @if ($c['t'] === 'fixe')
                                        <div class="champ-fixe" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;text-align:{{ $c['align'] }};font-size:calc({{ $c['taille'] }} * 1.55cqw);">{{ $valeurs[$c['cle']] ?? '' }}</div>
                                    @elseif ($c['t'] === 'saisie')
                                        @php($mdl = ($c['cible']==='identite' ? 'identite' : 'observations')."['".$c['cle']."']")
                                        @if (($c['h'] ?? 0) > 0)
                                            <textarea x-model="{{ $mdl }}" @input="touche()" :disabled="!peut" class="champ-zone" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;height:{{ $c['h'] }}%;"></textarea>
                                        @else
                                            <input type="text" x-model="{{ $mdl }}" @input="touche()" :disabled="!peut" class="champ-saisie" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;">
                                        @endif
                                    @endif
                                @endforeach
                            @else
                                <div class="feuille-contenu">
                                    @include('components.bulletin.page', ['page' => $page, 'type' => $type, 'annee' => $annee, 'valeurs' => $valeurs])
                                </div>
                            @endif
                        </div>
                    </template>
                @endforeach
            </div>

            {{-- Navigation bas --}}
            <div class="flex items-center justify-center gap-4 py-5 px-3">
                <button type="button" @click="precedent()" :disabled="page===0" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold disabled:opacity-40 hover:bg-gray-50">← Précédent</button>
                <button type="button" @click="suivant()" :disabled="page===total-1" class="px-5 py-2 rounded-lg bg-gray-900 text-white text-sm font-semibold disabled:opacity-40">Suivant →</button>
            </div>
        </div>

        <style>
            /* Feuille fluide : largeur A4 sur grand écran, 100% sur tablette/téléphone.
               Hauteur naturelle (pas de cadre fixe à défilement interne) → l'image
               garde son ratio A4 et les champs superposés restent alignés (positions
               en % de la feuille = de l'image). */
            .feuille-a4 { position: relative; width: 794px; max-width: 100%; background: #fff; box-shadow: 0 1px 10px rgba(0,0,0,.18); margin-bottom: 20px; container-type: inline-size; }
            .feuille-img { display: block; width: 100%; height: auto; }
            .feuille-contenu { padding: 22px 26px; }
            @media (max-width: 640px) { .feuille-contenu { padding: 12px 9px; } }
            .champ-fixe { position: absolute; transform: translateY(-50%); font-weight: 600; color: #111; line-height: 1; overflow: hidden; white-space: nowrap; pointer-events: none; }
            .champ-saisie { position: absolute; transform: translateY(-50%); height: 1.7em; background: rgba(255,255,100,.18); border: 0; border-bottom: 1px solid #2563eb; font-size: 1.45cqw; padding: 0 2px; color: #1d4ed8; }
            .champ-saisie:disabled { background: transparent; border-bottom-color: transparent; color: #111; }
            .champ-zone { position: absolute; background: rgba(255,255,100,.14); border: 0; resize: none; font-size: 1.35cqw; line-height: 1.25; padding: 2px 4px; color: #1d4ed8; overflow: hidden; }
            .champ-zone:disabled { background: transparent; color: #111; }
            /* Grille à visages (toujours chargé, pour toutes les pages) */
            .gv { border-collapse: collapse; width: 100%; table-layout: fixed; }
            .gv td, .gv th { border: 0.5px solid #555; padding: 0; }
            .gv .lbl { padding: 1px 3px; font-size: 7.5px; line-height: 1.05; }
            .gv .cel { height: 15px; }
            .gv .vwrap { display: flex; align-items: center; justify-content: space-around; height: 100%; }
            .gv .vis { cursor: pointer; width: 13px; height: 13px; flex: 0 0 auto; color: #cfcfcf; border-radius: 50%; }
            .gv .vis.on-SA { color: #16a34a; }
            .gv .vis.on-SPA { color: #ca8a04; }
            .gv .vis.on-SNA { color: #dc2626; }
            .gv .vis:hover { background: #eef2ff; }
            .gv .fsvg { width: 100%; height: 100%; display: block; }
            /* Au repos : visage blanc, contour et traits de la couleur (grise tant que non choisi). */
            .gv .fsvg .face { stroke: currentColor; stroke-width: 1.4; fill: #fff; }
            .gv .fsvg path { stroke: currentColor; stroke-width: 1.4; fill: none; stroke-linecap: round; }
            .gv .fsvg .eye { fill: currentColor; stroke: none; }
            /* Choisi : la frimousse est entièrement coloriée, yeux et bouche en blanc pour garder l'expression. */
            .gv .vis.on-SA .face, .gv .vis.on-SPA .face, .gv .vis.on-SNA .face { fill: currentColor; }
            .gv .vis.on-SA .eye, .gv .vis.on-SPA .eye, .gv .vis.on-SNA .eye { fill: #fff; }
            .gv .vis.on-SA path, .gv .vis.on-SPA path, .gv .vis.on-SNA path { stroke: #fff; }
        </style>
        @endif
    </div>
    @endvolt
</x-layouts.app>
