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
        $this->peutModifier = $estAdmin || $estTitulaire;

        $bulletin = Bulletin::pour($eleve, $this->annee);
        $this->type = $bulletin?->type;
        if (! $bulletin || ! ModeleBulletin::existe((string) $this->type)) {
            return;
        }

        $this->pages = ModeleBulletin::pagesImages($this->type);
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

        $this->grille = $grille;
        $this->progression = ModeleBulletin::progression($this->type, $grille);

        $bulletin = Bulletin::firstOrNew(['eleve_id' => $this->eleveId, 'annee_scolaire' => $this->annee]);
        $bulletin->forceFill([
            'type' => $this->type,
            'identite' => $identite,
            'grille' => $grille,
            'observations' => $observations,
            'progression' => $this->progression,
            'rempli_par' => auth()->id(),
        ])->save();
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
        @php($rings = ['SA' => '#1e3a8a', 'SPA' => '#ca8a04', 'SNA' => '#dc2626'])
        <div x-cloak x-data="{
            page: 0,
            total: {{ count($pages) }},
            identite: @js((object) $identite),
            grille: @js((object) $grille),
            observations: @js((object) $observations),
            peut: @js($peutModifier),
            enEnvoi: false, sauvegarde: false, minuteur: null,
            suivant() { if (this.page < this.total - 1) { this.page++; this.haut(); } },
            precedent() { if (this.page > 0) { this.page--; this.haut(); } },
            haut() { window.scrollTo({ top: 0, behavior: 'instant' }); },
            set(cle, val) { if (!this.peut) return; this.grille[cle] = (this.grille[cle] === val ? '' : val); this.touche(); },
            touche() { this.sauvegarde = false; if (this.peut) { clearTimeout(this.minuteur); this.minuteur = setTimeout(() => this.sauver(), 2500); } },
            sauver() { if (!this.peut || this.enEnvoi) return; clearTimeout(this.minuteur); this.enEnvoi = true; $wire.enregistrer(this.identite, this.grille, this.observations).then(() => { this.enEnvoi = false; this.sauvegarde = true; setTimeout(() => this.sauvegarde = false, 2000); }).catch(() => { this.enEnvoi = false; }); },
        }">

            {{-- Barre d'action --}}
            <div class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200 px-3 sm:px-5 py-2.5 flex flex-wrap items-center gap-3 shadow-sm">
                <a href="{{ $this->retour() }}" class="text-gray-500 hover:text-gray-800 text-sm">← Retour</a>
                <div class="flex-1 min-w-[160px]">
                    <div class="font-bold text-gray-900 leading-tight text-sm">{{ $this->eleve->nomComplet() }}</div>
                    <div class="text-xs text-gray-500">{{ $classeNom }} · {{ \App\Bulletins\ModeleBulletin::libelleType($type) }}</div>
                </div>
                @if ($peutModifier)
                    <button type="button" @click="sauver()" class="px-4 py-2 rounded-lg text-white text-sm font-semibold" :class="enEnvoi ? 'bg-emerald-400' : 'bg-emerald-600 hover:bg-emerald-700'" :disabled="enEnvoi">
                        <span x-show="!enEnvoi">Enregistrer</span><span x-show="enEnvoi">…</span>
                    </button>
                @endif
                <span x-show="sauvegarde" x-transition.opacity class="text-xs font-medium text-emerald-600">✓ enregistré</span>
            </div>

            {{-- Navigation haut --}}
            <div class="flex items-center justify-center gap-4 py-3 px-3">
                <button type="button" @click="precedent()" :disabled="page===0" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold disabled:opacity-40 hover:bg-gray-50">← Précédent</button>
                <div class="text-sm text-gray-600">Page <span class="font-bold" x-text="page + 1"></span> / {{ count($pages) }}</div>
                <button type="button" @click="suivant()" :disabled="page===total-1" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold disabled:opacity-40 hover:bg-gray-50">Suivant →</button>
            </div>

            {{-- La feuille A4 courante : image du PDF + champs superposés --}}
            <div class="px-2 sm:px-4 flex justify-center">
                @foreach ($pages as $i => $page)
                    <template x-if="page === {{ $i }}">
                        <div class="feuille-a4">
                            @if ($page['img'])
                                <img src="/bulletins/{{ $page['img'] }}" alt="Page {{ $i + 1 }}" class="w-full h-full object-contain block select-none" draggable="false">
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
                                    @elseif ($c['t'] === 'grille')
                                        <div class="grille-overlay" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;height:{{ $c['hauteur'] }}%;grid-template-rows:{{ $c['grt'] }};">
                                            @for ($r = 0; $r < $c['lignes']; $r++)
                                                @for ($fc = 0; $fc < 24; $fc++)
                                                    @php($mois = intdiv($fc, 3))
                                                    @php($code = ['SA','SPA','SNA'][$fc % 3])
                                                    @php($k = $c['pref'].'.r'.$r.'.m'.$mois)
                                                    <div class="gf" @click="set('{{ $k }}','{{ $code }}')" :style="grille['{{ $k }}']==='{{ $code }}' ? 'box-shadow:inset 0 0 0 1.4px {{ $rings[$code] }};border-radius:50%' : ''"></div>
                                                @endfor
                                            @endfor
                                        </div>
                                    @endif
                                @endforeach
                            @else
                                {{-- Page sans image (4e de couverture) --}}
                                <div class="flex flex-col items-center justify-center h-full">
                                    <img src="/images/logo.png" alt="GSBM" class="w-40 h-40 object-contain" onerror="this.style.display='none'">
                                    <div class="mt-4 text-center text-[#1e2a52]"><div class="font-extrabold text-xl">GROUPE SCOLAIRE BILINGUE</div><div class="font-extrabold text-lg">LA MAJESTUEUSE</div></div>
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
            .feuille-a4 { position: relative; width: 794px; max-width: 100%; aspect-ratio: 210 / 297; background: #fff; box-shadow: 0 1px 10px rgba(0,0,0,.18); margin-bottom: 24px; overflow: hidden; container-type: inline-size; }
            .champ-fixe { position: absolute; transform: translateY(-50%); font-weight: 600; color: #111; line-height: 1; overflow: hidden; white-space: nowrap; pointer-events: none; }
            .champ-saisie { position: absolute; transform: translateY(-50%); height: 1.7em; background: rgba(255,255,100,.18); border: 0; border-bottom: 1px solid #2563eb; font-size: 1.45cqw; padding: 0 2px; color: #1d4ed8; }
            .champ-saisie:disabled { background: transparent; border-bottom-color: transparent; color: #111; }
            .champ-zone { position: absolute; background: rgba(255,255,100,.14); border: 0; resize: none; font-size: 1.35cqw; line-height: 1.25; padding: 2px 4px; color: #1d4ed8; overflow: hidden; }
            .champ-zone:disabled { background: transparent; color: #111; }
            .grille-overlay { position: absolute; display: grid; grid-template-columns: repeat(24, 1fr); }
            .gf { cursor: pointer; }
            .gf:hover { background: rgba(37,99,235,.10); }
        </style>
        @endif
    </div>
    @endvolt
</x-layouts.app>
