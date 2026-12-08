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

    public function mount(): void
    {
        abort_unless(auth()->user()->aLeRole('admin'), 403);
        $this->annee = InscriptionService::anneeCourante();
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

    #[Computed]
    public function lignes()
    {
        $terme = trim($this->recherche);

        $inscriptions = Inscription::query()
            ->whereHas('classe.filiere', fn ($q) => $q->where('institution', 'GSBM'))
            ->where('annee_scolaire', $this->annee)
            ->with(['eleve', 'classe.filiere.section'])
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

                return (object) [
                    'eleve_id' => $i->eleve_id,
                    'nom' => $i->eleve->nomComplet(),
                    'matricule' => $i->eleve->matricule,
                    'classe' => $i->classe->name,
                    'section' => $i->classe->filiere?->section?->name ?? '—',
                    'niveau' => $i->classe->filiere?->name ?? '—',
                    'type' => $type,
                    'progression' => $b?->progression ?? 0,
                    'statut' => $b?->statut() ?? ($type ? 'vide' : 'na'),
                    'maj' => $b?->updated_at,
                ];
            })
            ->when($terme !== '', fn ($c) => $c->filter(fn ($l) => str_contains(mb_strtolower($l->nom), mb_strtolower($terme)) || str_contains(mb_strtolower((string) $l->matricule), mb_strtolower($terme))))
            ->when($this->filtreClasse !== '', fn ($c) => $c->where('classe', $this->filtreClasse))
            ->when($this->filtreStatut !== '', fn ($c) => $c->where('statut', $this->filtreStatut))
            ->sortBy([['classe', 'asc'], ['nom', 'asc']])
            ->values();
    }

    #[Computed]
    public function stats()
    {
        $t = $this->lignes;
        return [
            'total' => $t->count(),
            'complet' => $t->where('statut', 'complet')->count(),
            'en_cours' => $t->where('statut', 'en_cours')->count(),
            'vide' => $t->where('statut', 'vide')->count(),
        ];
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
            <select wire:model.live="annee" class="rounded-lg border border-gray-300 p-2.5 text-sm">
                @foreach ($this->annees as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
            </select>
        </div>

        {{-- Statistiques --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
            @foreach ([['Élèves', $this->stats['total'], 'bg-gray-100 text-gray-700'], ['Complets', $this->stats['complet'], 'bg-emerald-100 text-emerald-700'], ['En cours', $this->stats['en_cours'], 'bg-amber-100 text-amber-700'], ['À remplir', $this->stats['vide'], 'bg-rose-100 text-rose-700']] as [$lib, $val, $cls])
                <div class="rounded-xl p-4 {{ $cls }}">
                    <div class="text-2xl font-bold">{{ $val }}</div>
                    <div class="text-xs font-medium uppercase tracking-wide">{{ $lib }}</div>
                </div>
            @endforeach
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

        <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-gray-600">
                    <tr>
                        <th class="p-3">Élève</th><th class="p-3">Classe</th><th class="p-3">Section / Niveau</th>
                        <th class="p-3">Avancement</th><th class="p-3">Statut</th><th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->lignes as $l)
                        <tr class="hover:bg-slate-50" wire:key="b-{{ $l->eleve_id }}">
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
                            </td>
                            <td class="p-3">
                                @if ($l->statut !== 'na')
                                    <a href="{{ route('bulletin.remplir', ['eleveId' => $l->eleve_id]) }}" class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Ouvrir</a>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-500">Aucun élève pour ces filtres.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endvolt
</x-layouts.app>
