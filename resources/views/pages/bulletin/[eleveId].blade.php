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
    public array $modele = [];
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

        // Accès : l'admin, ou l'enseignant titulaire de la classe de l'élève.
        $u = auth()->user();
        $estAdmin = $u->aLeRole('admin');
        $estTitulaire = $u->aLeRole('enseignant') && $classeId && (int) $u->specialite_id === (int) $classeId;
        abort_unless($estAdmin || $estTitulaire, 403, "Ce bulletin n'est pas de votre ressort.");
        $this->peutModifier = $estAdmin || $estTitulaire;

        $bulletin = Bulletin::pour($eleve, $this->annee);
        $this->type = $bulletin?->type;
        if (! $bulletin || ! ($this->modele = ModeleBulletin::modele($this->type) ?? [])) {
            return; // type à venir (primaire francophone) ou pas d'inscription
        }

        $this->identite = $bulletin->identite ?? [];
        $this->grille = $bulletin->grille ?? [];
        $this->observations = $bulletin->observations ?? [];
        $this->progression = (int) ($bulletin->progression ?? 0);
    }

    public function enregistrer(array $identite, array $grille, array $observations): void
    {
        abort_unless($this->peutModifier && $this->modele, 403);

        $this->identite = $identite;
        $this->grille = $grille;
        $this->observations = $observations;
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

        $this->dispatch('bulletin-enregistre');
    }

    public function retour(): string
    {
        return auth()->user()->aLeRole('admin') && ! auth()->user()->aLeRole('enseignant')
            ? route('admin.bulletins') : route('specialite.etudiants');
    }
};
?>

@php($nomEleve = \App\Models\Eleve::find($eleveId)?->nomComplet() ?? 'Élève')

<x-layouts.app title="Bulletin — {{ $nomEleve }}">
    @volt
    <div class="max-w-5xl mx-auto px-3 sm:px-6 pb-16">

        @if (! $modele)
            {{-- Type à venir / pas d'inscription --}}
            <div class="rounded-2xl bg-white p-10 text-center shadow-sm border border-gray-100 mt-6">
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
            identite: @js($identite),
            grille: @js((object) $grille),
            observations: @js((object) $observations),
            progression: @js($progression),
            peut: @js($peutModifier),
            cles: @js(\App\Bulletins\ModeleBulletin::clesGrille($modele)),
            enEnvoi: false, sauvegarde: false,
            ordre: ['', 'SA', 'SPA', 'SNA'],
            couleurs: { SA: '#1e3a8a', SPA: '#ca8a04', SNA: '#dc2626' },
            faces: { '': '', SA: '☺', SPA: '😐', SNA: '☹' },
            cycle(cle) {
                if (!this.peut) return;
                const i = this.ordre.indexOf(this.grille[cle] || '');
                this.grille[cle] = this.ordre[(i + 1) % this.ordre.length];
                this.recalc(); this.touche();
            },
            styleCase(cle) { const v = this.grille[cle] || ''; return v ? ('background:' + this.couleurs[v] + ';color:#fff;') : ''; },
            face(cle) { return this.faces[this.grille[cle] || '']; },
            recalc() { let n = 0; this.cles.forEach(c => { if (this.grille[c]) n++; }); this.progression = this.cles.length ? Math.round(n / this.cles.length * 100) : 0; },
            touche() { this.sauvegarde = false; },
            enregistrer() {
                this.enEnvoi = true;
                $wire.enregistrer(this.identite, this.grille, this.observations).then(() => {
                    this.enEnvoi = false; this.sauvegarde = true;
                    setTimeout(() => this.sauvegarde = false, 2500);
                }).catch(() => { this.enEnvoi = false; });
            },
        }">

            {{-- Barre d'action --}}
            <div class="sticky top-0 z-30 -mx-3 sm:mx-0 mb-5 bg-white/95 backdrop-blur border-b border-gray-200 px-3 sm:px-5 py-3 flex flex-wrap items-center gap-3 sm:rounded-b-2xl shadow-sm">
                <a href="{{ $this->retour() }}" class="text-gray-500 hover:text-gray-800 text-sm">← Retour</a>
                <div class="flex-1 min-w-[180px]">
                    <div class="font-bold text-gray-900 leading-tight">{{ $this->eleve->nomComplet() }}</div>
                    <div class="text-xs text-gray-500">{{ $classeNom }} · {{ \App\Bulletins\ModeleBulletin::libelleType($type) }} · {{ $annee }}</div>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-28 h-2 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full bg-emerald-500 transition-all" :style="`width: ${progression}%`"></div>
                    </div>
                    <span class="text-xs font-semibold text-gray-600" x-text="progression + '%'"></span>
                </div>
                @if ($peutModifier)
                    <button type="button" @click="enregistrer()"
                        class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm"
                        :class="enEnvoi ? 'bg-emerald-400' : 'bg-emerald-600 hover:bg-emerald-700'" :disabled="enEnvoi">
                        <span x-show="!enEnvoi">Enregistrer</span><span x-show="enEnvoi">Enregistrement…</span>
                    </button>
                @endif
                <span x-show="sauvegarde" x-transition.opacity class="text-xs font-medium text-emerald-600">✓ Enregistré</span>
            </div>

            {{-- ============ PAGE 1 : COUVERTURE ============ --}}
            <x-bulletin.feuille>
                <x-bulletin.entete :type="$type" />
                <div class="my-6 bg-[#1e2a52] text-white text-center rounded py-6 px-4 shadow-lg">
                    <div class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $modele['titre'] }}</div>
                    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $modele['sous_titre'] }}</div>
                </div>
                <p class="text-center italic text-gray-600">
                    {{ $type === 'anglophone' ? '“A child that we educate is a Nation that we build”' : '« Un enfant que nous éduquons est une nation que nous construisons »' }}
                </p>
                <p class="text-center text-gray-700 mt-1">Année académique : <strong>{{ $annee }}</strong></p>
                <div class="mt-8 space-y-4 max-w-xl mx-auto">
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Name' : 'Nom'" champ="identite.nom" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Surname' : 'Prénom'" champ="identite.prenoms" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Parent Address' : 'Adresse Parent'" champ="identite.adresse_parent" />
                </div>
            </x-bulletin.feuille>

            {{-- ============ PAGE 2 : IDENTITÉ ============ --}}
            <x-bulletin.feuille titre="{{ $type === 'anglophone' ? 'Pupil' : 'Élève' }}">
                <div class="flex justify-end mb-4">
                    <div class="w-28 h-32 border border-gray-400 flex items-center justify-center text-gray-400 text-sm">Photo</div>
                </div>
                <div class="space-y-4">
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Pupil’s Name' : 'Nom'" champ="identite.nom" />
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-bulletin.ligne :label="$type === 'anglophone' ? 'Date of birth' : 'Date de naissance'" champ="identite.date_naissance" />
                        <x-bulletin.ligne :label="$type === 'anglophone' ? 'Place' : 'à'" champ="identite.lieu_naissance" />
                    </div>
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Quarter' : 'Quartier'" champ="identite.quartier" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Health status' : 'État de santé'" champ="identite.etat_sante" />
                    <div class="pt-2 font-bold text-gray-800">{{ $type === 'anglophone' ? 'Parent or Guardian' : 'Parent ou Tuteur' }}</div>
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Father’s name' : 'Nom du père'" champ="identite.pere" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Mother’s name' : 'Nom de la mère'" champ="identite.mere" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Tutor’s name' : 'Tuteur'" champ="identite.tuteur" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Phone number' : 'Numéro'" champ="identite.telephone" />
                    <div class="pt-2 font-bold text-gray-800">Administration</div>
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Head-teacher' : 'Directeur'" champ="identite.directeur" />
                    <x-bulletin.ligne :label="$type === 'anglophone' ? 'Phone number' : 'Numéro de téléphone'" champ="identite.tel_directeur" />
                </div>
            </x-bulletin.feuille>

            {{-- ============ PAGE 3 : ACCUEIL (statique) ============ --}}
            <x-bulletin.feuille>
                <div class="my-10 bg-[#1e2a52] text-white text-center rounded py-10 px-4 shadow-lg">
                    @foreach ($modele['welcome'] as $ligne)
                        <div class="text-2xl sm:text-3xl font-extrabold">{{ $ligne }}</div>
                    @endforeach
                </div>
            </x-bulletin.feuille>

            {{-- ============ PAGE 4 : NOTE + LÉGENDE (statique) ============ --}}
            <x-bulletin.feuille titre="{{ $type === 'anglophone' ? 'Dear parents' : 'Chers parents' }}">
                <p class="text-sm text-gray-700 leading-relaxed">
                    {{ $type === 'anglophone'
                        ? 'This report booklet is a follow-up tool intended to measure the child’s level of acquisition in relation to the national core skills. The faces below show the level of competence development of the child.'
                        : 'Ce livret de rapport est un outil de suivi destiné à mesurer le niveau d’acquisition de l’enfant par rapport aux compétences fondamentales nationales. Les visages ci-dessous indiquent le niveau de développement des compétences de l’enfant.' }}
                </p>
                <div class="mt-5 space-y-2">
                    @foreach (\App\Bulletins\ModeleBulletin::APPRECIATIONS as $code => $a)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-white text-xs font-bold" style="background: {{ $a[2] }}">{{ $code === 'SA' ? '☺' : ($code === 'SPA' ? '😐' : '☹') }}</span>
                            <span><strong>{{ $a[0] }}</strong> — {{ $a[1] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-bulletin.feuille>

            {{-- ============ PAGE 5-6 : GRILLE DES COMPÉTENCES ============ --}}
            <x-bulletin.feuille titre="Compétences" large>
                <x-bulletin.grille :modele="$modele" :peutModifier="$peutModifier" />
                <p class="mt-3 text-xs text-gray-500">Cliquez une case pour faire défiler : vide → <span style="color:#1e3a8a">S.A</span> → <span style="color:#ca8a04">S.P.A</span> → <span style="color:#dc2626">S.N.A</span>.</p>
            </x-bulletin.feuille>

            {{-- ============ PAGE 7 : OBSERVATIONS GÉNÉRALES ============ --}}
            <x-bulletin.feuille titre="{{ $type === 'anglophone' ? 'General Observations' : 'Observations générales' }}">
                <div class="space-y-5">
                    @foreach (['t1' => ($type==='anglophone'?'First Term':'Premier trimestre'), 't2' => ($type==='anglophone'?'Second Term':'Deuxième trimestre'), 't3' => ($type==='anglophone'?'Third Term':'Troisième trimestre')] as $tk => $tl)
                        <div class="border border-gray-300 rounded-lg p-3">
                            <div class="font-semibold text-gray-800 mb-2">{{ $tl }}</div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <x-bulletin.obs :label="$type==='anglophone'?'Teacher':'Enseignant'" :champ="$tk.'_enseignant'" />
                                <x-bulletin.obs :label="$type==='anglophone'?'Head Teacher':'Directeur'" :champ="$tk.'_directeur'" />
                                <x-bulletin.obs label="Parent" :champ="$tk.'_parent'" />
                            </div>
                        </div>
                    @endforeach
                    <div>
                        <div class="font-semibold text-gray-800 mb-1">{{ $type === 'anglophone' ? 'Remarks' : 'Remarques' }}</div>
                        <textarea rows="3" @input="touche()" x-model="observations.remarques" {{ $peutModifier ? '' : 'disabled' }}
                            class="w-full rounded-lg border border-gray-300 p-2 text-sm"></textarea>
                    </div>
                </div>
            </x-bulletin.feuille>

        </div>
        @endif
    </div>
    @endvolt
</x-layouts.app>
