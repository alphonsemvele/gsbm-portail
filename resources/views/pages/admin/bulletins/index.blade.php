<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;
use App\Models\Inscription;
use App\Models\Bulletin;
use App\Bulletins\ModeleBulletin;
use App\Services\InscriptionService;

name('admin.bulletins');
middleware(['auth', 'verified']);

new class extends Component {
    public string $annee = '';
    public string $recherche = '';
    public string $filtreClasse = '';
    public string $filtreStatut = '';
    public array $selection = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);
        $this->annee = InscriptionService::anneeCourante();
    }

    /** Verrouille le bulletin d'un élève (lecture seule pour l'enseignant). */
    public function valider(int $eleveId): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);

        $eleve = \App\Models\Eleve::find($eleveId);
        $bulletin = $eleve ? Bulletin::pour($eleve, $this->annee) : null;
        if ($bulletin) {
            $bulletin->forceFill(['valide_le' => now(), 'valide_par' => auth()->id()])->save();
        }
        unset($this->base);
    }

    /** Rouvre le bulletin d'un élève (l'enseignant peut de nouveau le remplir). */
    public function rouvrir(int $eleveId): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);

        $bulletin = Bulletin::where(['eleve_id' => $eleveId, 'annee_scolaire' => $this->annee])->first();
        $bulletin?->forceFill(['valide_le' => null, 'valide_par' => null])->save();
        unset($this->base);
    }

    /** Coche / décoche tous les bulletins actuellement affichés (hors « à venir »). */
    public function basculerTout(): void
    {
        $ids = $this->lignes->where('statut', '!=', 'na')->pluck('eleve_id')->map(fn ($i) => (string) $i)->all();
        $this->selection = (count($ids) > 0 && count($this->selection) >= count($ids)) ? [] : $ids;
    }

    /** Valide d'un coup tous les bulletins cochés. */
    public function validerSelection(): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);

        foreach (array_map('intval', $this->selection) as $eleveId) {
            $eleve = \App\Models\Eleve::find($eleveId);
            $bulletin = $eleve ? Bulletin::pour($eleve, $this->annee) : null;
            $bulletin?->forceFill(['valide_le' => now(), 'valide_par' => auth()->id()])->save();
        }
        $this->selection = [];
        unset($this->base);
    }

    /** Rouvre d'un coup tous les bulletins cochés. */
    public function rouvrirSelection(): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);

        $bulletins = Bulletin::where('annee_scolaire', $this->annee)
            ->whereIn('eleve_id', array_map('intval', $this->selection))->get();
        foreach ($bulletins as $b) {
            $b->forceFill(['valide_le' => null, 'valide_par' => null])->save();
        }
        $this->selection = [];
        unset($this->base);
    }

    #[Computed]
    public function annees()
    {
        return Inscription::distinct()->pluck('annee_scolaire')
            ->push(InscriptionService::anneeCourante())->unique()->sortDesc()->values();
    }

    #[Computed]
    public function classes()
    {
        return Inscription::query()
            ->whereHas('classe.filiere', fn ($q) => $q->where('institution', 'GSBM'))
            ->where('annee_scolaire', $this->annee)
            ->with('classe')->get()->pluck('classe.name')->filter()->unique()->sort()->values();
    }

    // Tous les élèves GSBM de l'année, avec l'état de leur bulletin (non filtré).
    #[Computed]
    public function base()
    {
        $inscriptions = Inscription::query()
            ->whereHas('classe.filiere', fn ($q) => $q->where('institution', 'GSBM'))
            ->where('annee_scolaire', $this->annee)
            ->with(['eleve', 'classe.filiere.section', 'classe.responsable'])
            ->get()
            ->unique('eleve_id')
            ->filter(fn ($i) => $i->eleve && $i->classe);

        // Bulletins existants, indexés par élève.
        $bulletins = Bulletin::where('annee_scolaire', $this->annee)
            ->whereIn('eleve_id', $inscriptions->pluck('eleve_id'))
            ->get()->keyBy('eleve_id');

        return $inscriptions->map(function ($i) use ($bulletins) {
                $b = $bulletins->get($i->eleve_id);
                $type = $b?->type ?? ModeleBulletin::typePour($i->eleve, $this->annee);
                $t = $i->classe->responsable;

                // Progression recalculée en direct depuis les données saisies :
                // la colonne stockée a pu être calculée par une ancienne formule.
                $prog = ($b && $type) ? ModeleBulletin::progression($type, $b->grille ?? []) : 0;
                $statut = $type ? ($prog >= 100 ? 'complet' : ($prog > 0 ? 'en_cours' : 'vide')) : 'na';

                return (object) [
                    'eleve_id' => $i->eleve_id,
                    'nom' => $i->eleve->nomComplet(),
                    'matricule' => $i->eleve->matricule,
                    'classe' => $i->classe->name,
                    'enseignant' => $t ? trim(($t->name ?? '').' '.($t->lastname ?? '')) : '—',
                    'section' => $i->classe->filiere?->section?->name ?? '—',
                    'niveau' => $i->classe->filiere?->name ?? '—',
                    'type' => $type,
                    'progression' => $prog,
                    'statut' => $statut,
                    'valide' => $b?->estValide() ?? false,
                    'maj' => $b?->updated_at,
                ];
            })
            ->sortBy([['classe', 'asc'], ['nom', 'asc']])
            ->values();
    }

    #[Computed]
    public function lignes()
    {
        $terme = trim($this->recherche);

        return $this->base
            ->when($terme !== '', fn ($c) => $c->filter(fn ($l) => str_contains(mb_strtolower($l->nom), mb_strtolower($terme)) || str_contains(mb_strtolower((string) $l->matricule), mb_strtolower($terme))))
            ->when($this->filtreClasse !== '', fn ($c) => $c->where('classe', $this->filtreClasse))
            ->when($this->filtreStatut !== '', fn ($c) => $c->where('statut', $this->filtreStatut))
            ->values();
    }

    #[Computed]
    public function stats()
    {
        $t = $this->base->where('statut', '!=', 'na');
        $complet = $t->where('statut', 'complet')->count();
        return [
            'total' => $t->count(),
            'rempli' => $complet,
            'non_rempli' => $t->count() - $complet,
            'pas_commence' => $t->where('statut', 'vide')->count(),
        ];
    }

    // Bilan par classe : combien de bulletins remplis / non remplis sur l'effectif,
    // avec le titulaire et la dernière activité. « pas_commence » = pas encore touché.
    #[Computed]
    public function parClasse()
    {
        return $this->base->groupBy('classe')->map(function ($g) {
            $actifs = $g->where('statut', '!=', 'na');
            $rempli = $actifs->where('statut', 'complet')->count();
            return (object) [
                'classe' => $g->first()->classe,
                'enseignant' => $g->first()->enseignant,
                'section' => $g->first()->section,
                'effectif' => $actifs->count(),
                'rempli' => $rempli,
                'non_rempli' => $actifs->count() - $rempli,
                'pas_commence' => $actifs->where('statut', 'vide')->count(),
                'maj' => $g->max('maj'),
            ];
        })->sortBy('classe')->values();
    }

    // Historique : qui a rempli quoi, et quand (le plus récent d'abord).
    #[Computed]
    public function historique()
    {
        $parEleve = $this->base->keyBy('eleve_id');

        return Bulletin::where('annee_scolaire', $this->annee)
            ->whereIn('eleve_id', $parEleve->keys())
            ->whereNotNull('rempli_par')
            ->with('auteur')
            ->orderByDesc('updated_at')->take(50)->get()
            ->map(function ($b) use ($parEleve) {
                $l = $parEleve->get($b->eleve_id);
                $a = $b->auteur;
                $prog = $b->type ? ModeleBulletin::progression($b->type, $b->grille ?? []) : (int) $b->progression;
                return (object) [
                    'quand' => $b->updated_at,
                    'auteur' => $a ? trim(($a->name ?? '').' '.($a->lastname ?? '')) : '—',
                    'eleve' => $l?->nom ?? '—',
                    'classe' => $l?->classe ?? '—',
                    'progression' => $prog,
                    'statut' => $prog >= 100 ? 'complet' : ($prog > 0 ? 'en_cours' : 'vide'),
                ];
            });
    }

    public function exporterPdf()
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);

        $html = view('exports.suivi-bulletins-pdf', [
            'annee' => $this->annee,
            'stats' => $this->stats,
            'parClasse' => $this->parClasse,
            'historique' => $this->historique,
            'editeLe' => now()->format('d/m/Y à H:i'),
        ])->render();

        return response()->streamDownload(function () use ($html) {
            echo \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
                ->setPaper('a4', 'portrait')
                ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false, 'defaultFont' => 'sans-serif', 'dpi' => 150])
                ->output();
        }, 'suivi-bulletins-'.$this->annee.'.pdf', ['Content-Type' => 'application/pdf']);
    }
};
?>

<x-layouts.app title="Suivi des bulletins">
    @volt
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-10">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6 mt-2">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Suivi des bulletins</h1>
                <p class="text-gray-500">Avancement du remplissage, par élève et par classe.</p>
            </div>
            <div class="flex items-center gap-2">
                <select wire:model.live="annee" class="rounded-lg border border-gray-300 p-2.5 text-sm">
                    @foreach ($this->annees as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                </select>
                <button type="button" wire:click="exporterPdf" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3.5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                    Exporter PDF
                </button>
            </div>
        </div>

        {{-- Statistiques : rempli / non rempli / effectif --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
            @foreach ([['Bulletins remplis', $this->stats['rempli'], 'bg-emerald-100 text-emerald-700'], ['Non remplis', $this->stats['non_rempli'], 'bg-amber-100 text-amber-700'], ['Pas commencés', $this->stats['pas_commence'], 'bg-rose-100 text-rose-700'], ['Effectif', $this->stats['total'], 'bg-gray-100 text-gray-700']] as [$lib, $val, $cls])
                <div class="rounded-xl p-4 {{ $cls }}">
                    <div class="text-2xl font-bold">{{ $val }}</div>
                    <div class="text-xs font-medium uppercase tracking-wide">{{ $lib }}</div>
                </div>
            @endforeach
        </div>

        {{-- Bilan par classe --}}
        <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto mb-5">
            <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800">Bulletins par classe</div>
            <table class="w-full text-sm" style="min-width:680px;">
                <thead class="bg-slate-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">Classe</th><th class="p-3">Enseignant</th>
                        <th class="p-3 text-center">Remplis</th><th class="p-3 text-center">Non remplis</th>
                        <th class="p-3 text-center">Effectif</th>
                        <th class="p-3">Dernière activité</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->parClasse as $c)
                        {{-- Classe où personne n'a commencé : surlignée en rouge --}}
                        <tr class="{{ $c->pas_commence === $c->effectif && $c->effectif > 0 ? 'bg-rose-50' : 'hover:bg-slate-50' }}">
                            <td class="p-3 font-medium">{{ $c->classe }}</td>
                            <td class="p-3 text-gray-600">{{ $c->enseignant }}</td>
                            <td class="p-3 text-center font-semibold text-emerald-700">{{ $c->rempli }}</td>
                            <td class="p-3 text-center font-semibold {{ $c->pas_commence > 0 ? 'text-rose-600' : 'text-amber-700' }}">
                                {{ $c->non_rempli }}
                                @if ($c->pas_commence > 0)<span class="block text-[11px] font-normal text-rose-500">dont {{ $c->pas_commence }} pas commencé{{ $c->pas_commence > 1 ? 's' : '' }}</span>@endif
                            </td>
                            <td class="p-3 text-center text-gray-700">{{ $c->effectif }}</td>
                            <td class="p-3 text-gray-500 text-xs">{{ $c->maj?->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-gray-500">Aucune classe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Historique de remplissage --}}
        <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto mb-5">
            <div class="px-4 py-3 border-b border-gray-100 font-semibold text-gray-800">Historique de remplissage</div>
            <table class="w-full text-sm" style="min-width:640px;">
                <thead class="bg-slate-50 text-left text-gray-600">
                    <tr><th class="p-3">Quand</th><th class="p-3">Enseignant</th><th class="p-3">Élève</th><th class="p-3">Classe</th><th class="p-3 text-center">Avancement</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->historique as $h)
                        <tr class="hover:bg-slate-50">
                            <td class="p-3 text-gray-600 text-xs whitespace-nowrap">{{ $h->quand?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="p-3">{{ $h->auteur }}</td>
                            <td class="p-3">{{ $h->eleve }}</td>
                            <td class="p-3 text-gray-600">{{ $h->classe }}</td>
                            <td class="p-3 text-center text-xs text-gray-500">{{ $h->progression }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-6 text-center text-gray-500">Aucun remplissage enregistré pour l'instant.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Filtres --}}
        <div class="flex flex-wrap gap-2 mb-4">
            <input type="search" wire:model.live.debounce.300ms="recherche" placeholder="Nom ou matricule…" class="rounded-lg border border-gray-300 p-2.5 text-sm">
            <select wire:model.live="filtreClasse" class="rounded-lg border border-gray-300 p-2.5 text-sm">
                <option value="">Toutes les classes</option>
                @foreach ($this->classes as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select>
            <select wire:model.live="filtreStatut" class="rounded-lg border border-gray-300 p-2.5 text-sm">
                <option value="">Tous les statuts</option>
                <option value="complet">Complet</option>
                <option value="en_cours">En cours</option>
                <option value="vide">À remplir</option>
            </select>
        </div>

        {{-- Barre d'action groupée : apparaît dès qu'un bulletin est coché --}}
        @if (count($selection) > 0)
            <div class="flex flex-wrap items-center gap-2 mb-3 rounded-xl bg-indigo-50 border border-indigo-100 px-4 py-2.5">
                <span class="text-sm font-semibold text-indigo-800">{{ count($selection) }} bulletin{{ count($selection) > 1 ? 's' : '' }} sélectionné{{ count($selection) > 1 ? 's' : '' }}</span>
                <button type="button" wire:click="validerSelection" wire:confirm="Valider les {{ count($selection) }} bulletins cochés ? Les enseignants ne pourront plus les modifier." class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">🔒 Valider la sélection</button>
                <button type="button" wire:click="rouvrirSelection" wire:confirm="Rouvrir les {{ count($selection) }} bulletins cochés ? Les enseignants pourront de nouveau les modifier." class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">🔓 Rouvrir la sélection</button>
                <button type="button" wire:click="$set('selection', [])" class="ml-auto text-xs font-medium text-gray-500 hover:text-gray-800">Annuler</button>
            </div>
        @endif

        <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-gray-600">
                    <tr>
                        @php($selectionnables = $this->lignes->where('statut', '!=', 'na')->count())
                        <th class="p-3 w-10"><input type="checkbox" wire:click="basculerTout" @checked($selectionnables > 0 && count($selection) >= $selectionnables) class="rounded border-gray-300" title="Tout cocher / décocher"></th>
                        <th class="p-3">Élève</th><th class="p-3">Classe</th><th class="p-3">Section / Niveau</th>
                        <th class="p-3">Avancement</th><th class="p-3">Statut</th><th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->lignes as $l)
                        {{-- Pas encore commencé : ligne surlignée en rouge --}}
                        <tr class="{{ $l->statut === 'vide' ? 'bg-rose-50 hover:bg-rose-100' : 'hover:bg-slate-50' }}" wire:key="b-{{ $l->eleve_id }}">
                            <td class="p-3">
                                @if ($l->statut !== 'na')
                                    <input type="checkbox" value="{{ $l->eleve_id }}" wire:model.live="selection" class="rounded border-gray-300">
                                @endif
                            </td>
                            <td class="p-3"><div class="font-medium">{{ $l->nom }}</div><div class="font-mono text-xs text-gray-400">{{ $l->matricule }}</div></td>
                            <td class="p-3">{{ $l->classe }}</td>
                            <td class="p-3 text-gray-600">{{ $l->section }} · {{ $l->niveau }}</td>
                            <td class="p-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-24 h-2 rounded-full bg-gray-200 overflow-hidden"><div class="h-full bg-emerald-500" style="width: {{ $l->progression }}%"></div></div>
                                    <span class="text-xs text-gray-500">{{ $l->progression }}%</span>
                                </div>
                            </td>
                            <td class="p-3">
                                @php($badge = ['complet' => 'bg-emerald-100 text-emerald-700', 'en_cours' => 'bg-amber-100 text-amber-700', 'vide' => 'bg-rose-100 text-rose-700', 'na' => 'bg-gray-100 text-gray-500'][$l->statut])
                                @php($txt = ['complet' => 'Complet', 'en_cours' => 'En cours', 'vide' => 'À remplir', 'na' => 'À venir'][$l->statut])
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">{{ $txt }}</span>
                                @if ($l->valide)<span class="ml-1 inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">🔒 Validé</span>@endif
                            </td>
                            <td class="p-3">
                                @if ($l->statut !== 'na')
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('bulletin.remplir', ['eleveId' => $l->eleve_id]) }}" class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Voir</a>
                                        @if ($l->valide)
                                            <button type="button" wire:click="rouvrir({{ $l->eleve_id }})" wire:confirm="Rouvrir ce bulletin ? L'enseignant pourra de nouveau le modifier." class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">🔓 Rouvrir</button>
                                        @else
                                            <button type="button" wire:click="valider({{ $l->eleve_id }})" wire:confirm="Valider ce bulletin ? L'enseignant ne pourra plus le modifier (lecture seule)." class="rounded-lg bg-gray-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-black">🔒 Valider</button>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-gray-500">Aucun élève pour ces filtres.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endvolt
</x-layouts.app>
