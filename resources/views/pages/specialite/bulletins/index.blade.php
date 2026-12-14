<?php
use function Laravel\Folio\{name, middleware};
use Livewire\Volt\Component;
use Livewire\Attributes\Computed;
use App\Models\Inscription;
use App\Models\Bulletin;
use App\Bulletins\ModeleBulletin;
use App\Services\InscriptionService;

name('specialite.bulletins');
middleware(['auth', 'verified', 'role']);

new class extends Component {
    public string $annee = '';
    public string $recherche = '';

    public function mount(): void
    {
        $this->annee = InscriptionService::anneeCourante();
    }

    #[Computed]
    public function classe()
    {
        return auth()->user()->specialite;
    }

    #[Computed]
    public function lignes()
    {
        if (! $this->classe) {
            return collect();
        }
        $terme = trim($this->recherche);

        $inscriptions = Inscription::query()
            ->where('specialite_id', $this->classe->id)
            ->where('annee_scolaire', $this->annee)
            ->with('eleve')->get()
            ->unique('eleve_id')
            ->filter(fn ($i) => $i->eleve);

        $bulletins = Bulletin::where('annee_scolaire', $this->annee)
            ->whereIn('eleve_id', $inscriptions->pluck('eleve_id'))
            ->get()->keyBy('eleve_id');

        return $inscriptions->map(function ($i) use ($bulletins) {
                $b = $bulletins->get($i->eleve_id);
                $type = $b?->type ?? ModeleBulletin::typePour($i->eleve, $this->annee);

                // Progression recalculée en direct depuis les données saisies.
                $prog = ($b && $type) ? ModeleBulletin::progression($type, $b->grille ?? []) : 0;
                $statut = $type ? ($prog >= 100 ? 'complet' : ($prog > 0 ? 'en_cours' : 'vide')) : 'na';

                return (object) [
                    'eleve_id' => $i->eleve_id,
                    'nom' => $i->eleve->nomComplet(),
                    'matricule' => $i->eleve->matricule,
                    'type' => $type,
                    'progression' => $prog,
                    'statut' => $statut,
                ];
            })
            ->when($terme !== '', fn ($c) => $c->filter(fn ($l) => str_contains(mb_strtolower($l->nom), mb_strtolower($terme)) || str_contains(mb_strtolower((string) $l->matricule), mb_strtolower($terme))))
            ->sortBy('nom')->values();
    }
};
?>

<x-layouts.app title="Bulletins de ma classe">
    @volt
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-10">
        @if (! $this->classe)
            <div class="rounded-2xl bg-white p-10 text-center shadow-sm border border-gray-100 mt-6">
                <h1 class="text-xl font-semibold text-gray-900">Aucune classe ne vous est attribuée</h1>
                <p class="mt-2 text-gray-500">L'administration doit vous désigner comme responsable d'une classe.</p>
            </div>
        @else
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6 mt-2">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">Bulletins — {{ $this->classe->name }}</h1>
                    <p class="text-gray-500">Ouvrez le bulletin d'un élève pour le remplir.</p>
                </div>
                <input type="search" wire:model.live.debounce.300ms="recherche" placeholder="Nom ou matricule…" class="rounded-lg border border-gray-300 p-2.5 text-sm">
            </div>

            <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-gray-600">
                        <tr>
                            <th class="p-3">N°</th><th class="p-3">Élève</th><th class="p-3">Bulletin</th>
                            <th class="p-3">Avancement</th><th class="p-3">Statut</th><th class="p-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($this->lignes as $n => $l)
                            <tr class="hover:bg-slate-50" wire:key="tb-{{ $l->eleve_id }}">
                                <td class="p-3 text-gray-500">{{ $n + 1 }}</td>
                                <td class="p-3"><div class="font-medium">{{ $l->nom }}</div><div class="font-mono text-xs text-gray-400">{{ $l->matricule }}</div></td>
                                <td class="p-3 text-gray-600">{{ $l->type ? \App\Bulletins\ModeleBulletin::libelleType($l->type) : '—' }}</td>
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
                            <tr><td colspan="6" class="p-8 text-center text-gray-500">Aucun élève dans votre classe pour {{ $this->annee }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @endvolt
</x-layouts.app>
