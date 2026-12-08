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
            ->with('classe')->latest('id')->first();
        $classeId = $inscription?->specialite_id;
        $this->classeNom = $inscription?->classe?->name ?? '—';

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

        $this->pages = ModeleBulletin::pages($this->type);
        $this->identite = $bulletin->identite ?? [];
        $this->grille = $bulletin->grille ?? [];
        $this->observations = $bulletin->observations ?? [];
        $this->progression = (int) ($bulletin->progression ?? 0);
    }

    public function enregistrer(array $identite, array $grille, array $observations): void
    {
        abort_unless($this->peutModifier && $this->pages, 403);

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
    <div class="pb-10">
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
            identite: @js((object) $identite),
            grille: @js((object) $grille),
            observations: @js((object) $observations),
            peut: @js($peutModifier),
            progression: @js($progression),
            cles: @js(\App\Bulletins\ModeleBulletin::clesVisages($type)),
            enEnvoi: false, sauvegarde: false, minuteur: null,
            ordre: ['', 'SA', 'SPA', 'SNA'],
            couleurs: { SA: '#1e3a8a', SPA: '#ca8a04', SNA: '#dc2626' },
            faces: { '': '', SA: '☺', SPA: '😐', SNA: '☹' },
            suivant() { if (this.page < this.total - 1) { this.page++; this.haut(); } },
            precedent() { if (this.page > 0) { this.page--; this.haut(); } },
            haut() { window.scrollTo({ top: 0, behavior: 'instant' }); },
            cycle(cle) { if (!this.peut) return; const i = this.ordre.indexOf(this.grille[cle] || ''); this.grille[cle] = this.ordre[(i + 1) % this.ordre.length]; this.recalc(); this.touche(); },
            styleCase(cle) { const v = this.grille[cle] || ''; return v ? ('background:' + this.couleurs[v] + ';color:#fff;') : ''; },
            face(cle) { return this.faces[this.grille[cle] || '']; },
            recalc() { let n = 0; this.cles.forEach(c => { if (this.grille[c]) n++; }); this.progression = this.cles.length ? Math.round(n / this.cles.length * 100) : 0; },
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
                <div class="flex items-center gap-1.5">
                    <div class="w-20 h-1.5 rounded-full bg-gray-200 overflow-hidden"><div class="h-full bg-emerald-500 transition-all" :style="`width:${progression}%`"></div></div>
                    <span class="text-xs font-semibold text-gray-500" x-text="progression + '%'"></span>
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

            {{-- Les feuilles A4 : seule la page courante est dans le DOM (x-if), navigation instantanée --}}
            <div class="px-2 sm:px-4 flex justify-center">
                @foreach ($pages as $i => $page)
                    <template x-if="page === {{ $i }}">
                        <div class="feuille-a4">
                            @include('components.bulletin.page', ['page' => $page, 'type' => $type, 'annee' => $annee])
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
            .feuille-a4 { width: 794px; max-width: 100%; min-height: 1123px; background: #fff; box-shadow: 0 1px 8px rgba(0,0,0,.12); border: 1px solid #e5e7eb; padding: 40px 44px; margin-bottom: 24px; }
            @media (max-width: 834px) { .feuille-a4 { padding: 18px; min-height: 0; } }
        </style>
        @endif
    </div>
    @endvolt
</x-layouts.app>
