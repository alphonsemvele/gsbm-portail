<?php

namespace App\Bulletins;

use App\Models\Eleve;

/**
 * Les deux livrets du GSBM, numérisés page par page, fidèles aux PDF officiels :
 *
 *  - « REPORT CARD » anglophone (Nursery & Primary) : 52 pages (maternelle à
 *    visages + une section à notes par niveau du primaire + cartes, hymne, etc.).
 *  - « BULLETIN SCOLAIRE MATERNELLE » francophone : 14 pages.
 *
 * Chaque livret est une suite de pages A4, parcourues avec Précédent / Suivant.
 * Une page décrit son type (couverture, identité, grille à visages, grille à
 * notes, observations, carte, hymne…) et ses paramètres. Le type de livret est
 * choisi d'après la section et le niveau de l'élève.
 */
class ModeleBulletin
{
    /** Mois de l'année scolaire par trimestre (grille maternelle à visages). */
    public const TRIMESTRES = [
        'PREMIER' => [1, 2, 3],
        'DEUXIÈME' => [4, 5, 6],
        'TROISIÈME' => [7, 8],
    ];

    /** Appréciations à visages : code => [libellé, détail, couleur]. */
    public const APPRECIATIONS = [
        'SA' => ['S.A', 'acquise (9-10)', '#1e3a8a'],
        'SPA' => ['S.P.A', 'en cours (6-8)', '#ca8a04'],
        'SNA' => ['S.N.A', 'non acquise (0-5)', '#dc2626'],
    ];

    /** Les compétences du primaire anglophone (grille à notes), communes aux niveaux. */
    public const PRIMAIRE_COMPETENCES = [
        ['code' => '1A', 'nom' => 'Communicate in english', 'sous' => ['Oral', 'Written', 'Attitudes']],
        ['code' => '1B', 'nom' => 'Communiquer en français', 'sous' => ['Oral', 'Written', 'Attitudes']],
        ['code' => '1C', 'nom' => 'Use at least one national language', 'sous' => ['Oral', 'Attitudes']],
        ['code' => '2A', 'nom' => 'Use basic notions in mathematics', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '2B', 'nom' => 'Use basic notions and technology', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '3A', 'nom' => 'Practice social value', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '3B', 'nom' => 'Practice citizenship value', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '4', 'nom' => 'Demonstrate autonomy, spirit of initiative, creativity and entrepreneurship', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '5', 'nom' => 'Use basic concepts and tools of ICT', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '6A1', 'nom' => 'Practice physical and sport activities', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '6A2', 'nom' => 'Practice physical/sport (physically challenged)', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
        ['code' => '6B', 'nom' => 'Practice artistic activities', 'sous' => ['Oral', 'Written', 'Practical', 'Attitudes']],
    ];

    /** Répartition des compétences du primaire sur les 3 pages de grille. */
    public const PRIMAIRE_PAGES = [
        ['1A', '1B', '1C', '2A'],
        ['2B', '3A', '3B', '4', '5'],
        ['6A1', '6A2', '6B'],
    ];

    /** Les niveaux/classes du primaire anglophone, tels quels dans le livret. */
    public const PRIMAIRE_NIVEAUX = [
        'LEVEL 1 CLASS ONE', 'LEVEL 1 CLASS TWO', 'LEVEL 1 CLASS ..........',
        'LEVEL 2 CLASS THREE', 'LEVEL 2 CLASS FOUR', 'LEVEL 2 CLASS ..........',
        'LEVEL 3 CLASS FIVE', 'LEVEL 3 CLASS SIX', 'LEVEL 3 CLASS ..........',
    ];

    /** Compétences de la grille maternelle (à visages) — francophone. */
    public const MATERNELLE_COMPETENCES = [
        ['nom' => 'Language', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir être']],
        ['nom' => 'Initiation à la lecture / écriture (graphique)', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Expression gestuelle', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'English', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Langue Nationales', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Mathématiques', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'TIC', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Education sensirielle et perceptive', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Sciences et technologie', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Activités agro-pastorales', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Education civique et morale', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Education à l’environnement', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Education à la sécurité', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Education à la santé et à la nutrition', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Dessin et coloriage', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Peinture', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Activités manuelles', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Musique, chant, danse', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Motricité générale', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
    ];

    /** Compétences de la grille maternelle anglophone (à visages). */
    public const NURSERY_COMPETENCES = [
        ['nom' => 'Communicate in english', 'sous' => ['Oral', 'Written', 'Pratical', 'Attitude']],
        ['nom' => 'Communiquer en français', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
        ['nom' => 'Use at least one national language', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Use basic Notions in Mathematics', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Use basic notions Science and Technology', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Practice social values', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Practice citizen ship values', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Demonstrate a spirit of autonomy, a sense of initiative', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Use basic ICT Concepts and tools', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Practice physical and sports activities', 'sous' => ['Oral', 'Pratical', 'Attitude']],
        ['nom' => 'Practice artistic activities', 'sous' => ['Oral', 'Pratical', 'Attitude']],
    ];

    public static function typePour(Eleve $eleve, string $annee): ?string
    {
        $inscription = $eleve->inscriptions()
            ->where('annee_scolaire', $annee)
            ->with('classe.filiere.section')
            ->latest('id')->first();

        $niveau = $inscription?->classe?->filiere;
        $section = $niveau?->section?->name;

        if (! $section) {
            return null;
        }
        if ($section === 'Anglophone') {
            return 'anglophone';
        }

        return $niveau->name === 'Maternelle' ? 'maternelle' : 'primaire_franco';
    }

    public static function libelleType(string $type): string
    {
        return match ($type) {
            'anglophone' => 'Report Card (Nursery & Primary)',
            'maternelle' => 'Bulletin Maternelle',
            'primaire_franco' => 'Bulletin Primaire francophone',
            default => $type,
        };
    }

    public static function existe(string $type): bool
    {
        return in_array($type, ['anglophone', 'maternelle'], true);
    }

    /**
     * La suite ordonnée des pages d'un livret. Chaque page : ['kind' => …] plus
     * ses paramètres (titres, préfixe de données, libellé de niveau…).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function pages(string $type): array
    {
        return $type === 'anglophone' ? self::pagesAnglophone() : self::pagesMaternelle();
    }

    private static function pagesAnglophone(): array
    {
        $p = [
            ['kind' => 'cover', 'langue' => 'en', 'titre' => 'REPORT CARD', 'sous_titre' => 'NURSERY AND PRIMARY SCHOOL'],
            ['kind' => 'identity', 'langue' => 'en'],
            ['kind' => 'welcome', 'lignes' => ['WELCOME TO NURSERY SCHOOL', 'BIENVENUE À L’ÉCOLE MATERNELLE']],
            ['kind' => 'note_visages', 'langue' => 'en'],
        ];
        // Maternelle anglophone : 3 fois (grille à visages + observations).
        foreach (['na1', 'na2', 'na3'] as $pref) {
            $p[] = ['kind' => 'grille_visages', 'competences' => 'nursery', 'pref' => $pref];
            $p[] = ['kind' => 'obs_trimestres', 'langue' => 'en', 'pref' => $pref];
        }
        $p[] = ['kind' => 'welcome', 'lignes' => ['Good bye to Nursery School', 'Au revoir à l’École Maternelle', 'WELCOME TO PRIMARY SCHOOL', 'BIENVENUE À L’ÉCOLE PRIMAIRE']];
        $p[] = ['kind' => 'note_primary'];
        // Primaire : chaque niveau = 3 pages de grille à notes + 1 page de synthèse.
        foreach (self::PRIMAIRE_NIVEAUX as $i => $niveau) {
            $pref = 'pp'.$i;
            foreach (self::PRIMAIRE_PAGES as $gi => $codes) {
                $p[] = ['kind' => 'primary_grid', 'niveau' => $niveau, 'codes' => $codes, 'pref' => $pref, 'dernier' => $gi === count(self::PRIMAIRE_PAGES) - 1];
            }
            $p[] = ['kind' => 'primary_summary', 'niveau' => $niveau, 'pref' => $pref];
        }
        $p[] = ['kind' => 'carte', 'image' => 'afrique'];
        $p[] = ['kind' => 'carte', 'image' => 'cameroun'];
        $p[] = ['kind' => 'hymne_reglement'];
        $p[] = ['kind' => 'back_cover'];

        return $p;
    }

    private static function pagesMaternelle(): array
    {
        $p = [
            ['kind' => 'cover', 'langue' => 'fr', 'titre' => 'BULLETIN SCOLAIRE', 'sous_titre' => 'MATERNELLE'],
            ['kind' => 'identity', 'langue' => 'fr'],
            ['kind' => 'welcome', 'lignes' => ['BIENVENUE À L’ÉCOLE MATERNELLE']],
            ['kind' => 'note_visages', 'langue' => 'fr'],
        ];
        foreach (['mf1', 'mf2'] as $pref) {
            $p[] = ['kind' => 'grille_visages', 'competences' => 'maternelle', 'pref' => $pref, 'moitie' => 1];
            $p[] = ['kind' => 'grille_visages', 'competences' => 'maternelle', 'pref' => $pref, 'moitie' => 2];
            $p[] = ['kind' => 'obs_trimestres', 'langue' => 'fr', 'pref' => $pref];
        }
        $p[] = ['kind' => 'carte', 'image' => 'afrique'];
        $p[] = ['kind' => 'carte', 'image' => 'cameroun'];
        $p[] = ['kind' => 'hymne_reglement'];
        $p[] = ['kind' => 'back_cover'];

        return $p;
    }

    public static function competences(string $jeu): array
    {
        return match ($jeu) {
            'nursery' => self::NURSERY_COMPETENCES,
            'maternelle' => self::MATERNELLE_COMPETENCES,
            default => [],
        };
    }

    /** Toutes les clés de cases « à visages » (pour estimer l'avancement). */
    public static function clesVisages(string $type): array
    {
        $cles = [];
        foreach (self::pages($type) as $page) {
            if (($page['kind'] ?? '') !== 'grille_visages') {
                continue;
            }
            $comps = self::competences($page['competences']);
            $pref = $page['pref'];
            foreach (range(1, 8) as $m) {
                $cles[] = "$pref.appreciation.$m";
            }
            foreach ($comps as $ci => $comp) {
                foreach ($comp['sous'] as $si => $sous) {
                    foreach (range(1, 8) as $m) {
                        $cles[] = "$pref.c$ci.s$si.$m";
                    }
                }
            }
        }

        return array_values(array_unique($cles));
    }

    /** Avancement 0-100 : part des cases « à visages » renseignées (repère simple). */
    public static function progression(string $type, array $grille): int
    {
        $cles = self::clesVisages($type);
        if (empty($cles)) {
            return 0;
        }
        $n = 0;
        foreach ($cles as $c) {
            if (! empty($grille[$c] ?? null)) {
                $n++;
            }
        }

        return (int) round($n / count($cles) * 100);
    }
}
