<?php

namespace App\Console\Commands;

use App\Models\Departement;
use App\Models\Eleve;
use App\Models\Filiere;
use App\Models\Inscription;
use App\Models\Section;
use App\Models\Specialite;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prépare la rentrée GSBM depuis les documents officiels : les deux sections
 * (Anglophone, Francophone), les classes, leur enseignant titulaire, et les
 * élèves inscrits pour l'année.
 *
 * Idempotent : on peut la relancer, elle ne crée pas de doublon.
 */
class ImporterRentreeGsbm extends Command
{
    protected $signature = 'gsbm:rentree {--annee=2026-2027} {--fresh : Vide d\'abord la scolarité GSBM} {--fichier= : Chemin explicite du tableur}';

    protected $description = 'Crée les classes, enseignants et élèves GSBM à partir des documents';

    /**
     * L'école en trois étages : section → niveau → classes, dans l'ordre de
     * scolarité. Deux sections (Anglophone/Francophone), chacune avec deux
     * niveaux. Il n'y a pas de « cycle » au GSBM.
     */
    private const STRUCTURE = [
        'Anglophone' => [
            'Nursery' => ['PRE NURSERY', 'NURSERY 1', 'NURSERY 2'],
            'Primary' => ['CLASS 1', 'CLASS 2', 'CLASS 3', 'CLASS 4', 'CLASS 5', 'CLASS 6'],
        ],
        'Francophone' => [
            'Maternelle' => ['PETITE SECTION', 'MOYENNE SECTION', 'GRANDE SECTION'],
            'Primaire' => ['SIL', 'CP', 'CE1', 'CE2', 'CM1', 'CM2'],
        ],
    ];

    /** Le bulletin qui va avec une classe : anglophone, ou maternelle francophone. */
    private const MATERNELLE_FRANCO = ['PETITE SECTION', 'MOYENNE SECTION', 'GRANDE SECTION'];

    /** Titulaire de chaque classe (liste du personnel enseignant permanent). */
    private const TITULAIRES = [
        'PRE NURSERY' => 'MUNYAH EKU EVELTINE',
        'NURSERY 1' => 'ANYE MAMBO ALVINE',
        'NURSERY 2' => 'NSOSE VECINI SARIM',
        'CLASS 1' => 'TOSI VERA NANGUE',
        'CLASS 2' => 'MASSAGA Lissa Muriel',
        'CLASS 3' => 'DENIS TANGYIESHU TANTOH',
        'CLASS 4' => 'EYOUNG VANILLI EGBE TINSON',
        'CLASS 5' => 'KEYAH CONSCIENCE NKUONYUI',
        'CLASS 6' => 'MBEATEM ATABONG LIVINUS',
        'PETITE SECTION' => 'ATEDZOE BITOGO Marie',
        'MOYENNE SECTION' => "ANYOUZO'O EKONO Doriane",
        'GRANDE SECTION' => 'OKONO EKOTTO Guettonne',
        'SIL' => 'MANGA Odette Rosine',
        'CP' => 'NOUBISSI NJAMENY Judith',
        'CE1' => 'MBÉLÉ Simone',
        'CE2' => 'ANGAYENE MINGZEME Marie Louise',
        'CM1' => 'FOKOU KENFACK Beatrice',
        'CM2' => 'NGO BALEMA Pauline',
    ];

    public function handle(): int
    {
        $annee = (string) $this->option('annee');

        DB::transaction(function () use ($annee) {
            if ($this->option('fresh')) {
                $this->viderScolarite();
            }

            // Pas de cycle au GSBM : le département reste (contrainte IUM) mais
            // sans cycle.
            $departement = Departement::firstOrCreate(['nom' => 'GSBM'], ['code' => 'GSBM', 'status' => 'Success']);

            $classes = [];
            foreach (self::STRUCTURE as $section => $niveaux) {
                $sectionModel = Section::firstOrCreate(['code' => Str::slug($section)], [
                    'name' => $section, 'abbreviation' => $section === 'Anglophone' ? 'ANG' : 'FRA', 'status' => 'Success',
                ]);

                foreach ($niveaux as $niveau => $noms) {
                    // Le niveau est une « filière » (Nursery/Primary,
                    // Maternelle/Primaire), rattachée à sa section. « institution »
                    // n'est pas remplissable : on la force. On retrouve le niveau
                    // par (nom, institution) pour ne pas le recréer à chaque passage.
                    $filiere = Filiere::firstOrNew(['name' => $niveau, 'institution' => 'GSBM']);
                    $filiere->forceFill([
                        'institution' => 'GSBM', 'departement_id' => $departement->id,
                        'section_id' => $sectionModel->id, 'cycle_id' => null,
                        'status' => 'Success', 'code' => Str::upper(Str::substr($niveau, 0, 3)),
                    ])->save();

                    foreach ($noms as $nom) {
                        $titulaire = $this->enseignant(self::TITULAIRES[$nom] ?? null);

                        $specialite = Specialite::firstOrCreate(
                            ['name' => $nom, 'filiere_id' => $filiere->id],
                            ['cycle_id' => null, 'price' => 0, 'status' => 'Success']
                        );
                        // Le titulaire est le responsable de la classe, et sa classe
                        // devient « sa » classe (specialite_id) : l'interface enseignant
                        // montre alors ses élèves. L'admin peut tout modifier ensuite.
                        if ($titulaire) {
                            $specialite->update(['responsable_id' => $titulaire->id]);
                            $maj = [
                                'specialite_id' => $specialite->id,
                                'filiere_id' => $filiere->id,
                                'section_id' => $sectionModel->id,
                            ];
                            if (in_array($titulaire->role, ['student', 'etudiant', null], true)) {
                                $maj['role'] = 'enseignant';
                            }
                            $titulaire->forceFill($maj)->save();
                        }
                        $classes[$section.'|'.$nom] = $specialite->id;
                        $this->line(sprintf('  %-12s %-16s %s', $niveau, $nom,
                            $titulaire ? '→ '.trim($titulaire->name.' '.$titulaire->lastname) : '(titulaire introuvable : '.(self::TITULAIRES[$nom] ?? '—').')'));
                    }
                }
            }

            $this->importerEleves($annee, $classes);
        });

        $this->info('Rentrée GSBM prête.');

        return self::SUCCESS;
    }

    private function importerEleves(string $annee, array $classes): void
    {
        $fichier = $this->fichierInscriptions();
        if ($fichier === null) {
            $this->error('Tableur d\'inscriptions introuvable dans public/ (INSCRIPTIONS*.xlsx).');

            return;
        }
        $this->line('Lecture du tableur : '.basename($fichier));

        $classeur = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($fichier);
        $classeur->setReadDataOnly(true);
        $classeur = $classeur->load($fichier);

        $ok = 0; $sansClasse = 0; $vus = [];

        foreach ($classeur->getWorksheetIterator() as $feuille) {
            if (in_array($feuille->getTitle(), ['Feuil1'], true)) {
                continue;
            }
            $lignes = $feuille->toArray(null, true, false, false);
            // Ligne d'en-tete : celle qui porte « NOMS ET PRENOMS ».
            $hdr = null;
            foreach ($lignes as $n => $r) {
                if (collect($r)->contains(fn ($c) => $c && str_contains(Str::upper((string) $c), 'NOMS ET PRENOMS'))) {
                    $hdr = $n;

                    break;
                }
            }
            if ($hdr === null) {
                continue;
            }
            $H = array_map(fn ($c) => Str::upper(trim((string) $c)), $lignes[$hdr]);
            $iNom = $this->colonne($H, 'NOMS ET PRENOMS');
            $iCla = $this->colonne($H, 'CLASSE');
            $iMat = $this->colonne($H, 'MATRICULE');
            if ($iNom === null || $iCla === null) {
                continue;
            }

            foreach (array_slice($lignes, $hdr + 1) as $r) {
                $nom = trim((string) ($r[$iNom] ?? ''));
                if ($nom === '' || is_numeric($nom)) {
                    continue;
                }
                $nom = (string) preg_replace('/\s+/', ' ', $nom);
                [$classe, $section] = $this->normaliserClasse((string) ($r[$iCla] ?? ''));
                if ($classe === null) {
                    continue;
                }
                $cleLigne = Str::upper($nom).'|'.$classe;
                if (isset($vus[$cleLigne])) {
                    continue;
                }
                $vus[$cleLigne] = true;

                $specialiteId = $classes[$section.'|'.$classe] ?? null;
                if ($specialiteId === null) {
                    $sansClasse++;

                    continue;
                }

                $matricule = $iMat !== null ? (trim((string) ($r[$iMat] ?? '')) ?: null) : null;
                [$fam, $prenoms] = $this->couperNom($nom);

                $eleve = Eleve::firstOrCreate(
                    ['cle_doublon' => Str::slug($nom)],
                    ['nom' => $fam, 'prenoms' => $prenoms, 'matricule' => $matricule]
                );
                Inscription::firstOrCreate(
                    ['eleve_id' => $eleve->id, 'annee_scolaire' => $annee],
                    ['specialite_id' => $specialiteId, 'type' => 'inscription', 'source' => 'import', 'redoublant' => false, 'remise_10' => false]
                );
                $ok++;
            }
        }

        $this->info(sprintf('Élèves inscrits : %d (sans classe reconnue : %d)', $ok, $sansClasse));
    }

    /** Retrouve un enseignant du portail par son nom, quelle que soit la casse ou l'ordre. */
    private function enseignant(?string $nom): ?User
    {
        if (! $nom) {
            return null;
        }
        $mots = collect(preg_split('/\s+/', Str::lower(Str::ascii($nom))))->filter()->sort()->values()->all();

        return User::query()->whereNotIn('role', ['student', 'etudiant'])->get()
            ->first(function (User $u) use ($mots) {
                $sien = collect(preg_split('/\s+/', Str::lower(Str::ascii(trim($u->name.' '.$u->lastname)))))->filter()->sort()->values()->all();

                return count(array_intersect($mots, $sien)) >= min(2, count($mots));
            });
    }

    /**
     * Le tableur d'inscriptions le plus récent, cherché dans public/ puis dans
     * ses sous-dossiers (le fichier déposé peut être à la racine ou rangé dans
     * public/document/inscription/). Un chemin explicite peut être donné avec
     * l'option --fichier.
     */
    private function fichierInscriptions(): ?string
    {
        if ($explicite = (string) $this->option('fichier')) {
            return is_file($explicite) ? $explicite : null;
        }

        $candidats = array_merge(
            glob(public_path('INSCRIPTION*.xlsx')) ?: [],
            glob(public_path('*/INSCRIPTION*.xlsx')) ?: [],
            glob(public_path('*/*/INSCRIPTION*.xlsx')) ?: [],
        );
        if ($candidats === []) {
            return null;
        }
        usort($candidats, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return $candidats[0];
    }

    /** L'indice de la colonne dont l'en-tête contient ce mot. */
    private function colonne(array $entete, string $mot): ?int
    {
        foreach ($entete as $j => $c) {
            if (str_contains((string) $c, $mot)) {
                return (int) $j;
            }
        }

        return null;
    }

    /**
     * Normalise une classe en (classe canonique, section), quelles que soient
     * les variantes d'écriture. Rend [null, null] si ce n'est pas une classe.
     *
     * @return array{0:?string,1:?string}
     */
    private function normaliserClasse(string $brut): array
    {
        $c = Str::upper((string) preg_replace('/\s+/', ' ', trim($brut)));
        $anglo = [
            'PRE NURSERY' => 'PRE NURSERY', 'PRENURSERY' => 'PRE NURSERY',
            'NURSERY 1' => 'NURSERY 1', 'NURSERY ONE' => 'NURSERY 1',
            'NURSERY 2' => 'NURSERY 2', 'NURSERY TWO' => 'NURSERY 2',
            'CLASS 1' => 'CLASS 1', 'CLASS1' => 'CLASS 1', 'CLASS 2' => 'CLASS 2', 'CLASS2' => 'CLASS 2',
            'CLASS 3' => 'CLASS 3', 'CLASS3' => 'CLASS 3', 'CLASS 4' => 'CLASS 4', 'CLASS4' => 'CLASS 4',
            'CLASS 5' => 'CLASS 5', 'CLASS5' => 'CLASS 5', 'CLASS 6' => 'CLASS 6', 'CLASS6' => 'CLASS 6',
        ];
        $franco = ['PETITE SECTION' => 'PETITE SECTION', 'MOYENNE SECTION' => 'MOYENNE SECTION',
            'GRANDE SECTION' => 'GRANDE SECTION', 'SIL' => 'SIL', 'CP' => 'CP',
            'CE1' => 'CE1', 'CE2' => 'CE2', 'CM1' => 'CM1', 'CM2' => 'CM2'];

        if (isset($anglo[$c])) {
            return [$anglo[$c], 'Anglophone'];
        }
        if (isset($franco[$c])) {
            return [$franco[$c], 'Francophone'];
        }

        return [null, null];
    }

    /** @return array{0:string,1:?string} */
    private function couperNom(string $nom): array
    {
        $parts = preg_split('/\s+/', trim($nom));
        $fam = []; $reste = [];
        foreach ($parts as $p) {
            if ($reste === [] && $p === Str::upper($p) && Str::length($p) > 1) {
                $fam[] = $p;
            } else {
                $reste[] = $p;
            }
        }
        if ($fam === []) {
            $fam[] = array_shift($reste);
        }

        return [implode(' ', $fam), $reste ? implode(' ', $reste) : null];
    }

    private function viderScolarite(): void
    {
        Inscription::query()->delete();
        Eleve::query()->delete();
        Specialite::whereHas('filiere', fn ($q) => $q->where('institution', 'GSBM'))->delete();
        Filiere::where('institution', 'GSBM')->delete();
        $this->warn('Scolarité GSBM vidée.');
    }
}
