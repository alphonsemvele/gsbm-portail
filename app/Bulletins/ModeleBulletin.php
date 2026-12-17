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
        'SA' => ['S.A', 'acquise (9-10)', '#16a34a'],
        'SPA' => ['S.P.A', 'en cours (6-8)', '#ca8a04'],
        'SNA' => ['S.N.A', 'non acquise (0-5)', '#dc2626'],
    ];

    /** Les compétences du primaire anglophone (grille à notes), communes aux niveaux. */
    public const PRIMAIRE_COMPETENCES = [
        ['code' => '1A', 'nom' => 'Communicate in english (40 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (30 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '1B', 'nom' => 'Communiquer en français (40 Marks)', 'sous' => ['Oral (20 Marks)', 'Written (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '1C', 'nom' => 'Use at least one national language (20 Marks)', 'sous' => ['Oral (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '2A', 'nom' => 'Use basic notions in mathematics (30 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (20 Marks)', 'Practical (3 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '2B', 'nom' => 'Use basic notions and technology (30 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (20 Marks)', 'Practical (3 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '3A', 'nom' => 'Practice social value (30 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (20 Marks)', 'Practical (3 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '3B', 'nom' => 'Practice citizenship value (30 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (20 Marks)', 'Practical (3 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '4', 'nom' => 'Demonstrate autonomy, spirit of initiative, creativity and entrepreneurship (30 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (12 Marks)', 'Practical (10 Marks)', 'Attitudes (3 Marks)']],
        ['code' => '5', 'nom' => 'Use basic concepts and tools of ICT (20 Marks)', 'sous' => ['Oral (3 Marks)', 'Written (4 Marks)', 'Practical (10 Marks)', 'Attitudes (3 Marks)']],
        ['code' => '6A1', 'nom' => 'Practice physical and sport activities (20 Marks)', 'sous' => ['Oral (3 Marks)', 'Written (4 Marks)', 'Practical (10 Marks)', 'Attitudes (3 Marks)']],
        ['code' => '6A2', 'nom' => 'Practice physical/sport — physically challenged (20 Marks)', 'sous' => ['Oral (12 Marks)', 'Written (0 Marks)', 'Practical (0 Marks)', 'Attitudes (8 Marks)']],
        ['code' => '6B', 'nom' => 'Practice artistic activities (20 Marks)', 'sous' => ['Oral (4 Marks)', 'Written (2 Marks)', 'Practical (10 Marks)', 'Attitudes (4 Marks)']],
    ];

    /** Répartition des compétences du primaire sur les 3 pages de grille. */
    public const PRIMAIRE_PAGES = [
        ['1A', '1B', '1C', '2A'],
        ['2B', '3A', '3B', '4', '5'],
        ['6A1', '6A2', '6B'],
    ];

    /**
     * Barème du primaire anglophone NIVEAU 2 (classes 3-4) — saisi d'après le
     * livret à jour fourni par l'établissement. Diffère du niveau 1 : C2 à 100,
     * compétences 4A/4B (alternatives, comme 6A1/6A2), total général /340.
     */
    public const PRIMAIRE_COMPETENCES_N2 = [
        ['code' => '1A', 'nom' => 'Communicate in english (40 Marks)', 'sous' => ['Oral (20 Marks)', 'Written (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '1B', 'nom' => 'Communicate in french (40 Marks)', 'sous' => ['Oral (20 Marks)', 'Written (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '1C', 'nom' => 'Communicate in one national language (20 Marks)', 'sous' => ['Oral (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '2A', 'nom' => 'Use basic notions in mathematics (50 Marks)', 'sous' => ['Oral (10 Marks)', 'Written (20 Marks)', 'Practical (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '2B', 'nom' => 'Use basic notions and technology (50 Marks)', 'sous' => ['Oral (10 Marks)', 'Written (20 Marks)', 'Practical (15 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '3A', 'nom' => 'Practise social value (20 Marks)', 'sous' => ['Oral (6 Marks)', 'Written (2 Marks)', 'Practical (2 Marks)', 'Attitudes (10 Marks)']],
        ['code' => '3B', 'nom' => 'Practise citizenship values (20 Marks)', 'sous' => ['Oral (6 Marks)', 'Written (2 Marks)', 'Practical (2 Marks)', 'Attitudes (10 Marks)']],
        ['code' => '4A', 'nom' => 'Demonstrate autonomy, spirit of initiative, creativity and entrepreneurship (20 Marks)', 'sous' => ['Oral (3 Marks)', 'Written (5 Marks)', 'Practical (10 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '4B', 'nom' => 'Demonstrate autonomy, spirit of initiative, creativity and entrepreneurship (20 Marks)', 'sous' => ['Oral (3 Marks)', 'Written (5 Marks)', 'Practical (10 Marks)', 'Attitudes (2 Marks)']],
        ['code' => '5', 'nom' => 'Use basic concepts and tools of ICT (40 Marks)', 'sous' => ['Oral (5 Marks)', 'Written (10 Marks)', 'Practical (20 Marks)', 'Attitudes (5 Marks)']],
        ['code' => '6A1', 'nom' => 'Practice physical and sport activities (20 Marks)', 'sous' => ['Oral (3 Marks)', 'Written (4 Marks)', 'Practical (10 Marks)', 'Attitudes (3 Marks)']],
        ['code' => '6A2', 'nom' => 'Practice physical/sport — physically challenged (20 Marks)', 'sous' => ['Oral (12 Marks)', 'Written (0 Marks)', 'Practical (0 Marks)', 'Attitudes (8 Marks)']],
        ['code' => '6B', 'nom' => 'Practice artistic activities (20 Marks)', 'sous' => ['Oral (4 Marks)', 'Written (2 Marks)', 'Practical (10 Marks)', 'Attitudes (4 Marks)']],
    ];

    /** Répartition des compétences du niveau 2 sur les pages de grille. */
    public const PRIMAIRE_PAGES_N2 = [
        ['1A', '1B', '1C', '2A'],
        ['2B', '3A', '3B', '4A', '4B', '5'],
        ['6A1', '6A2', '6B'],
    ];

    /** Les niveaux/classes du primaire anglophone, tels quels dans le livret. */
    public const PRIMAIRE_NIVEAUX = [
        'LEVEL 1 CLASS ONE', 'LEVEL 1 CLASS TWO', 'LEVEL 1 CLASS ..........',
        'LEVEL 2 CLASS THREE', 'LEVEL 2 CLASS FOUR', 'LEVEL 2 CLASS ..........',
        'LEVEL 3 CLASS FIVE', 'LEVEL 3 CLASS SIX', 'LEVEL 3 CLASS ..........',
    ];

    /** Compétences du primaire FRANCOPHONE (grille à notes : Notes/Cote par UA1-UA8). */
    public const PRIMAIRE_FR_COMPETENCES = [
        ['code' => '1a', 'nom' => 'Communiquer en Français (40 pts)', 'lignes' => ['Orale (20)', 'Écrite (15)', 'Savoir-être (5)']],
        ['code' => '1B', 'nom' => 'Communicate in English (40 marks)', 'lignes' => ['Oral (20)', 'Written (15)', 'Attitudes (5)']],
        ['code' => '1C', 'nom' => 'Pratiquer une Langue Nationale (20 pts)', 'lignes' => ['Orale (10)', 'Écrite (5)', 'Pratique (3)', 'Savoir-être (2)']],
        ['code' => '2A', 'nom' => 'Utiliser les Notions de Base en Mathématique (30 pts)', 'lignes' => ['Orale (5)', 'Écrite (20)', 'Savoir-être (5)']],
        ['code' => '2B', 'nom' => 'Utiliser les notions de base en Science et Technologie (30 pts)', 'lignes' => ['Orale (5)', 'Écrite (15)', 'Pratique (5)', 'Savoir-être (5)']],
        ['code' => '3a', 'nom' => 'Pratiquer les Valeurs Sociales (20 pts)', 'lignes' => ['Orale (3)', 'Écrite (3)', 'Pratique (10)', 'Savoir-être (4)']],
        ['code' => '3b', 'nom' => 'Pratiquer les Valeurs Citoyennes (20 pts)', 'lignes' => ['Orale (5)', 'Écrite (5)', 'Pratique (8)', 'Savoir-être (2)']],
        ['code' => '4', 'nom' => "Démontrer l'Autonomie, l'Esprit d'Initiative, de Créativité et d'Entrepreneuriat (20 pts)", 'lignes' => ['Orale (5)', 'Écrite (3)', 'Pratique (10)', 'Savoir-être (2)']],
        ['code' => '5', 'nom' => 'Utiliser les concepts de base et les outils des TIC (40 pts)', 'lignes' => ['Orale (4)', 'Écrite (10)', 'Pratique (20)', 'Savoir-être (6)']],
        ['code' => '6A', 'nom' => 'Pratiquer les activités physiques et sportives (20 pts)', 'lignes' => ['Orale (2)', 'Écrite (2)', 'Pratique (12)', 'Savoir-être (4)']],
        ['code' => '6B', 'nom' => 'Pratiquer les activités artistiques (20 pts)', 'lignes' => ['Orale (2)', 'Écrite (4)', 'Pratique (12)', 'Savoir-être (2)']],
    ];

    /** Répartition des compétences du primaire francophone sur les 3 pages de grille. */
    public const PRIMAIRE_FR_PAGES = [
        ['1a', '1B', '1C', '2A'],
        ['2B', '3a', '3b', '4'],
        ['5', '6A', '6B'],
    ];

    /**
     * Barème du primaire francophone NIVEAU III (CM1 / CM2), d'après le livret
     * « BULLETIN PRIMAIRE 2 » fourni par l'établissement. Mêmes codes et mêmes
     * lignes que le barème commun — seuls les POINTS changent, donc aucune
     * donnée déjà saisie n'est touchée (clés identiques).
     */
    public const PRIMAIRE_FR_COMPETENCES_N3 = [
        ['code' => '1a', 'nom' => 'Communiquer en Français (30 pts)', 'lignes' => ['Orale (12)', 'Écrite (15)', 'Savoir-être (3)']],
        ['code' => '1B', 'nom' => 'Communicate in English (30 marks)', 'lignes' => ['Oral (12)', 'Written (15)', 'Attitudes (3)']],
        ['code' => '1C', 'nom' => 'Pratiquer une Langue Nationale (20 pts)', 'lignes' => ['Orale (10)', 'Écrite (6)', 'Pratique (2)', 'Savoir-être (2)']],
        ['code' => '2A', 'nom' => 'Utiliser les Notions de Base en Mathématique (40 pts)', 'lignes' => ['Orale (8)', 'Écrite (28)', 'Savoir-être (4)']],
        ['code' => '2B', 'nom' => 'Utiliser les notions de base en Science et Technologie (40 pts)', 'lignes' => ['Orale (6)', 'Écrite (7)', 'Pratique (20)', 'Savoir-être (7)']],
        ['code' => '3a', 'nom' => 'Pratiquer les Valeurs Sociales (20 pts)', 'lignes' => ['Orale (3)', 'Écrite (8)', 'Pratique (5)', 'Savoir-être (4)']],
        ['code' => '3b', 'nom' => 'Pratiquer les Valeurs Citoyennes (20 pts)', 'lignes' => ['Orale (3)', 'Écrite (9)', 'Pratique (5)', 'Savoir-être (3)']],
        ['code' => '4', 'nom' => "Démontrer l'Autonomie, l'Esprit d'Initiative, de Créativité et d'Entrepreneuriat (20 pts)", 'lignes' => ['Orale (5)', 'Écrite (3)', 'Pratique (11)', 'Savoir-être (2)']],
        ['code' => '5', 'nom' => 'Utiliser les concepts de base et les outils des TIC (40 pts)', 'lignes' => ['Orale (4)', 'Écrite (10)', 'Pratique (20)', 'Savoir-être (6)']],
        ['code' => '6A', 'nom' => 'Pratiquer les activités physiques et sportives — apprenants aptes (20 pts)', 'lignes' => ['Orale (2)', 'Écrite (2)', 'Pratique (12)', 'Savoir-être (4)']],
        ['code' => '6B', 'nom' => 'Pratiquer les activités artistiques (20 pts)', 'lignes' => ['Orale (2)', 'Écrite (4)', 'Pratique (12)', 'Savoir-être (2)']],
    ];

    /** Les niveaux/classes du primaire francophone. */
    public const PRIMAIRE_FR_NIVEAUX = [
        'Niveau I — Classe : SIL', 'Niveau I — Classe : CP',
        'Niveau II — Classe : CE1', 'Niveau II — Classe : CE2',
        'Niveau III — Classe : CM1', 'Niveau III — Classe : CM2',
    ];

    /**
     * Compétences de la grille maternelle (à visages) — francophone.
     *
     * « code » = identifiant STABLE de la compétence : c'est lui, et non la
     * position dans la liste, qui sert de clé de stockage des visages. On peut
     * donc réordonner la liste ou en insérer (Conte, Poésie…) sans décaler les
     * bulletins déjà saisis. Tout nouveau code doit être unique et jamais
     * réutilisé. Codes 0–18 : l'ordre d'origine ; 19+ : ajouts.
     */
    public const MATERNELLE_COMPETENCES = [
        ['code' => 0, 'nom' => 'Language', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir être']],
        ['code' => 19, 'nom' => 'Conte', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
        ['code' => 20, 'nom' => 'Poésie / Comptine', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 1, 'nom' => 'Initiation à la lecture / écriture (graphique)', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
        ['code' => 2, 'nom' => 'Expression gestuelle', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 3, 'nom' => 'English', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 4, 'nom' => 'Langue Nationales', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 5, 'nom' => 'Mathématiques', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 6, 'nom' => 'TIC', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 7, 'nom' => 'Education sensirielle et perceptive', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 8, 'nom' => 'Sciences et technologie', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 9, 'nom' => 'Activités agro-pastorales', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 10, 'nom' => 'Education civique et morale', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 11, 'nom' => 'Education à l’environnement', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 12, 'nom' => 'Education à la sécurité', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 13, 'nom' => 'Education à la santé et à la nutrition', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 14, 'nom' => 'Dessin et coloriage', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 15, 'nom' => 'Peinture', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 16, 'nom' => 'Activités manuelles', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 17, 'nom' => 'Musique, chant, danse', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
        ['code' => 18, 'nom' => 'Motricité générale', 'sous' => ['Oral', 'Pratique', 'Savoir-Être']],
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
        return in_array($type, ['anglophone', 'maternelle', 'primaire_franco'], true);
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

    /**
     * Livret HYBRIDE : les pages de saisie sont digitalisées (HTML natif, « kind »),
     * les pages décoratives/informatives sont posées en image (« img »).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function pagesHybride(string $type): array
    {
        return match ($type) {
            'anglophone' => self::hybrideAnglophone(),
            'primaire_franco' => self::hybridePrimaireFranco(),
            default => self::hybrideMaternelle(),
        };
    }

    private static function hybridePrimaireFranco(): array
    {
        $p = [
            ['img' => 'pf/p-01.jpg', 'champs' => self::coverChamps()],   // couverture
            ['kind' => 'identity', 'langue' => 'fr'],                     // identité (natif)
            ['img' => 'pf/p-03.jpg'],                                     // Bienvenue (décoratif)
        ];
        // 6 niveaux (SIL→CM2) : grilles à NOTES natives (remplissables) + récapitulatif.
        foreach (self::PRIMAIRE_FR_NIVEAUX as $i => $niveau) {
            $pref = 'fp'.$i;
            foreach (self::PRIMAIRE_FR_PAGES as $codes) {
                $p[] = ['kind' => 'primaire_fr_grid', 'niveau' => $niveau, 'codes' => $codes, 'pref' => $pref, 'rang' => $i];
            }
            $p[] = ['kind' => 'primaire_fr_recap', 'niveau' => $niveau, 'pref' => $pref];
        }
        $p[] = ['img' => 'pf/p-29.jpg'];   // carte Afrique
        $p[] = ['img' => 'pf/p-30.jpg'];   // carte Cameroun
        $p[] = ['img' => 'pf/p-31.jpg'];   // hymne + règlement
        $p[] = ['img' => 'pf/p-32.jpg'];   // 4e de couverture (planche photos officielle)

        return $p;
    }

    private static function hybrideAnglophone(): array
    {
        $p = [
            ['img' => 'ang/p-01.jpg', 'champs' => self::coverChamps()],   // couverture : capture + zones remplies
            ['kind' => 'identity', 'langue' => 'en'],
            ['img' => 'ang/p-03.jpg'],   // Welcome to nursery
            ['img' => 'ang/p-04.jpg'],   // Dear parents / légende
        ];
        foreach (['na1', 'na2', 'na3'] as $pref) {
            $p[] = ['kind' => 'grille_visages', 'competences' => 'nursery', 'pref' => $pref];
            $p[] = ['kind' => 'obs_trimestres', 'langue' => 'en', 'pref' => $pref];
        }
        $p[] = ['img' => 'ang/p-11.jpg'];   // Welcome to primary
        $p[] = ['img' => 'ang/p-12.jpg'];   // Note to teachers
        foreach (self::PRIMAIRE_NIVEAUX as $i => $niveau) {
            $pref = 'pp'.$i;
            $total = self::totalPrimaireAnglophone($i);
            $grilles = self::pagesPrimaire($i);
            foreach ($grilles as $gi => $codes) {
                $p[] = ['kind' => 'primary_grid', 'niveau' => $niveau, 'codes' => $codes, 'pref' => $pref, 'rang' => $i, 'total' => $total, 'dernier' => $gi === count($grilles) - 1];
            }
            $p[] = ['kind' => 'primary_summary', 'niveau' => $niveau, 'pref' => $pref];
        }
        $p[] = ['img' => 'ang/p-49.jpg'];   // carte Afrique
        $p[] = ['img' => 'ang/p-50.jpg'];   // carte Cameroun
        $p[] = ['img' => 'ang/p-51.jpg'];   // hymne + règlement
        $p[] = ['img' => 'ang/p-52.jpg'];   // 4e de couverture

        return $p;
    }

    private static function hybrideMaternelle(): array
    {
        $p = [
            ['img' => 'fr/p-01.jpg', 'champs' => self::coverChamps()],   // couverture : capture + zones remplies
            ['kind' => 'identity', 'langue' => 'fr'],
            ['img' => 'fr/p-03.jpg'],   // Bienvenue
            ['img' => 'fr/p-04.jpg'],   // Note / légende
        ];
        foreach (['mf1', 'mf2'] as $pref) {
            $p[] = ['kind' => 'grille_visages', 'competences' => 'maternelle', 'pref' => $pref, 'moitie' => 1];
            $p[] = ['kind' => 'grille_visages', 'competences' => 'maternelle', 'pref' => $pref, 'moitie' => 2];
            $p[] = ['kind' => 'obs_trimestres', 'langue' => 'fr', 'pref' => $pref];
        }
        $p[] = ['img' => 'fr/p-11.jpg'];   // carte Afrique
        $p[] = ['img' => 'fr/p-12.jpg'];   // carte Cameroun
        $p[] = ['img' => 'fr/p-13.jpg'];   // hymne + règlement
        $p[] = ['img' => 'fr/p-14.jpg'];   // 4e de couverture (planche photos officielle)

        return $p;
    }

    /** Nom officiel de l'école, tel qu'imprimé sur chaque livret. */
    public static function ecole(string $type): string
    {
        return $type === 'anglophone'
            ? '« LA MAJESTUEUSE » BILINGUAL NURSERY AND PRIMARY SCHOOL'
            : 'GROUPE SCOLAIRE BILINGUE LA MAJESTUEUSE';
    }

    /**
     * Les pages du livret en IMAGES (les vraies pages du PDF), avec par-dessus les
     * champs : « fixe » = rempli automatiquement et figé (Name, School, Teacher,
     * Class, Year…) ; « saisie » = à remplir (identité, observations…).
     * Coordonnées en % de la page. img = chemin de l'image, ou null (page logo).
     *
     * @return array<int,array{img:?string,champs:array}>
     */
    public static function pagesImages(string $type): array
    {
        return $type === 'anglophone' ? self::imagesAnglophone() : self::imagesMaternelle();
    }

    private static function fx(string $cle, float $x, float $y, float $w, float $taille = 1.0, string $align = 'left'): array
    {
        return ['t' => 'fixe', 'cle' => $cle, 'x' => $x, 'y' => $y, 'w' => $w, 'taille' => $taille, 'align' => $align];
    }

    private static function sa(string $cible, string $cle, float $x, float $y, float $w, float $h = 0, int $lignes = 1): array
    {
        return ['t' => 'saisie', 'cible' => $cible, 'cle' => $cle, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'lignes' => $lignes];
    }

    private static function coverChamps(): array
    {
        return [
            self::fx('nom', 26, 78.6, 62, 1.5),            // sur le trait « Name / Nom »
            self::fx('prenoms', 31, 83.7, 57, 1.5),        // sur le trait « Surname / Prénom »
            self::sa('identite', 'adresse_parent', 33, 88.9, 53),  // trait « Parent Address »
        ];
    }

    private static function identityChamps(): array
    {
        return [
            self::fx('nom', 20, 33, 58),
            self::fx('date_naissance_lieu', 22, 37.5, 60),
            self::sa('identite', 'quartier', 14, 42, 64),
            self::sa('identite', 'etat_sante', 20, 46.3, 58),
            self::sa('identite', 'pere', 20, 55.8, 58),
            self::sa('identite', 'mere', 20, 60.3, 58),
            self::sa('identite', 'tuteur', 20, 64.8, 58),
            self::sa('identite', 'telephone', 20, 69.3, 58),
            self::sa('identite', 'directeur', 20, 78, 58),
            self::sa('identite', 'tel_directeur', 20, 82.5, 58),
        ];
    }

    /** En-tête de la grille maternelle anglophone (Shool / Year / Class / Teacher). */
    private static function nurseryHeader(): array
    {
        return [
            self::fx('ecole', 14, 10.6, 40),
            self::fx('annee', 61, 10.6, 17),
            self::fx('classe', 85, 10.6, 13),
            self::fx('enseignant', 14, 13.4, 84),
        ];
    }

    private static function primaryHeader(): array
    {
        return [
            self::fx('annee', 55, 6.2, 24),
            self::fx('enseignant', 17, 8.9, 70),
        ];
    }

    /** Zones de saisie de la page « Observations générales » (mesurées sur le PDF). */
    private static function obsChamps(string $pref): array
    {
        $cols = ['enseignant' => [28.3, 21.3], 'directeur' => [49.6, 21.3], 'parent' => [70.9, 21.4]];
        $terms = ['t1' => [19.3, 12.3], 't2' => [35.8, 12.3], 't3' => [52.1, 12.4]];
        $champs = [];
        foreach ($terms as $tk => [$ty, $th]) {
            foreach ($cols as $role => [$cx, $cw]) {
                $champs[] = self::sa('observations', $pref.'_'.$tk.'_'.$role, $cx, $ty, $cw, $th, 3);
            }
        }
        $champs[] = self::sa('observations', $pref.'_remarques', 7, 65.8, 85.3, 10.2, 2);

        return $champs;
    }

    /** Bornes horizontales (en % de la page) des grilles à visages, mesurées sur les PDF. */
    private const H_GRILLE_36 = [18.5, 21.3, 23.3, 25.3, 27.2, 29.2, 31.2, 33.2, 35.2, 37.2, 39.1, 41.1, 43.1, 45.1, 47.1, 49.1, 51.0, 53.1, 55.0, 57.0, 59.0, 61.0, 63.0, 64.9, 66.9, 68.9, 70.9, 72.9, 74.9, 76.9, 78.8, 80.8, 82.8, 84.8, 86.8, 88.8, 90.8];

    private const H_GRILLE_24 = [10.2, 12.2, 14.2, 16.2, 18.1, 20.1, 22.1, 24.1, 26.1, 28.1, 30.0, 32.0, 34.0, 36.0, 38.0, 40.0, 42.0, 44.0, 46.0, 47.9, 49.9, 51.9, 53.9, 55.9, 57.9];

    /** Grille à visages cliquable (8 mois × 3 visages), posée sur l'image aux coordonnées exactes. */
    private static function grille(string $pref, string $jeu): array
    {
        $h = $jeu === '24' ? self::H_GRILLE_24 : self::H_GRILLE_36;
        $gaps = [];
        for ($i = 1; $i < count($h); $i++) {
            $gaps[] = round($h[$i] - $h[$i - 1], 2).'fr';
        }

        return [
            't' => 'grille',
            'pref' => $pref,
            'x' => 29.9,
            'w' => 62.7,          // 92.6 - 29.9
            'y' => $h[0],
            'hauteur' => round($h[count($h) - 1] - $h[0], 2),
            'lignes' => count($h) - 1,
            'grt' => implode(' ', $gaps),
        ];
    }

    private static function imagesAnglophone(): array
    {
        $pages = [];
        for ($n = 1; $n <= 52; $n++) {
            $champs = match (true) {
                $n === 1 => self::coverChamps(),
                $n === 2 => self::identityChamps(),
                $n === 5 => [...self::nurseryHeader(), self::grille('na1', '36')],
                $n === 6 => self::obsChamps('na1'),
                $n === 7 => [...self::nurseryHeader(), self::grille('na2', '36')],
                $n === 8 => self::obsChamps('na2'),
                $n === 9 => [...self::nurseryHeader(), self::grille('na3', '36')],
                $n === 10 => self::obsChamps('na3'),
                // 1re page de grille de chaque niveau du primaire (13,17,21,…,45).
                $n >= 13 && $n <= 45 && (($n - 13) % 4) === 0 => self::primaryHeader(),
                default => [],
            };
            $pages[] = ['img' => sprintf('ang/p-%02d.jpg', $n), 'champs' => $champs];
        }

        return $pages;
    }

    private static function imagesMaternelle(): array
    {
        $header = [
            self::fx('ecole', 20, 7.3, 45),
            self::fx('annee', 70, 7.3, 18),
            self::fx('classe', 88, 7.3, 11),
            self::fx('enseignant', 20, 9.6, 78),
        ];
        $pages = [];
        for ($n = 1; $n <= 14; $n++) {
            $champs = match (true) {
                $n === 1 => self::coverChamps(),
                $n === 2 => self::identityChamps(),
                $n === 5 => [...$header, self::grille('mf1a', '36')],
                $n === 6 => [self::grille('mf1b', '24')],
                $n === 7 => self::obsChamps('mf1'),
                $n === 8 => [...$header, self::grille('mf2a', '36')],
                $n === 9 => [self::grille('mf2b', '24')],
                $n === 10 => self::obsChamps('mf2'),
                default => [],
            };
            $img = $n === 14 ? null : sprintf('fr/p-%02d.jpg', $n); // p-14 (photos) → page logo
            $pages[] = ['img' => $img, 'champs' => $champs];
        }

        return $pages;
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

    /**
     * Total général (dénominateur « General / X ») du primaire anglophone,
     * par rang de niveau. Le barème change selon le niveau :
     *   indices 0-2 = Niveau 1 (classes 1-2)  → 280
     *   indices 3-5 = Niveau 2 (classes 3-4)  → 340
     *   indices 6-8 = Niveau 3 (classes 5-6)  → à confirmer
     * (Le PDF officiel est incohérent — récap figé à /280 partout — ces valeurs
     * viennent du barème réel communiqué par l'établissement.)
     */
    public static function totalPrimaireAnglophone(int $rang): int
    {
        return match (intdiv($rang, 3)) {
            1 => 340,       // Niveau 2 (classes 3-4)
            default => 280, // Niveau 1, et Niveau 3 provisoire (= barème niv.1 en attendant)
        };
    }

    /** Les compétences du primaire anglophone pour un rang de niveau donné. */
    public static function competencesPrimaire(int $rang): array
    {
        return match (intdiv($rang, 3)) {
            1 => self::PRIMAIRE_COMPETENCES_N2,  // Niveau 2 (classes 3-4)
            default => self::PRIMAIRE_COMPETENCES, // Niveau 1 ; Niveau 3 à faire
        };
    }

    /** La répartition des compétences sur les pages, pour un rang de niveau. */
    public static function pagesPrimaire(int $rang): array
    {
        return match (intdiv($rang, 3)) {
            1 => self::PRIMAIRE_PAGES_N2,
            default => self::PRIMAIRE_PAGES,
        };
    }

    public static function competences(string $jeu): array
    {
        return match ($jeu) {
            'nursery' => self::NURSERY_COMPETENCES,
            'maternelle' => self::MATERNELLE_COMPETENCES,
            default => [],
        };
    }

    /**
     * Compétences du primaire FRANCOPHONE pour un rang de niveau donné.
     * Le barème diffère par niveau (points par sous-compétence) ; mêmes codes
     * et mêmes lignes partout, donc les clés de saisie restent identiques.
     * Rangs : 0-1 = Niveau I (SIL, CP) ; 2-3 = Niveau II (CE1, CE2) ;
     *          4-5 = Niveau III (CM1, CM2).
     */
    public static function competencesPrimaireFr(int $rang): array
    {
        return match (intdiv($rang, 2)) {
            2 => self::PRIMAIRE_FR_COMPETENCES_N3,  // Niveau III (CM1, CM2)
            default => self::PRIMAIRE_FR_COMPETENCES, // Niveaux I et II (à vérifier)
        };
    }

    /**
     * Toutes les clés des cases remplissables d'un livret (visages ET notes du
     * primaire), telles que les composants les écrivent dans `grille`. On
     * parcourt le livret réellement rendu (pagesHybride), pour que les clés
     * collent exactement à ce que l'enseignant remplit.
     *
     * @return array<int,string>
     */
    public static function clesRemplissables(string $type): array
    {
        static $memo = [];
        if (isset($memo[$type])) {
            return $memo[$type];
        }

        $cles = [];
        $primaireFr = collect(self::PRIMAIRE_FR_COMPETENCES)->keyBy('code');
        $nbColPrimary = 12; // colonnes de notes (mois + totaux + annuel)

        foreach (self::pagesHybride($type) as $page) {
            $kind = $page['kind'] ?? '';
            $pref = $page['pref'] ?? null;

            if ($kind === 'grille_visages') {
                $comps = self::competences($page['competences']);
                foreach (range(1, 8) as $m) {
                    $cles[] = "$pref.appreciation.$m";
                }
                foreach ($comps as $ci => $comp) {
                    $cid = $comp['code'] ?? $ci;
                    foreach ($comp['sous'] as $si => $sous) {
                        foreach (range(1, 8) as $m) {
                            $cles[] = "$pref.c$cid.s$si.$m";
                        }
                    }
                }
            } elseif ($kind === 'primary_grid') {
                $primaire = collect(self::competencesPrimaire($page['rang'] ?? 0))->keyBy('code');
                foreach ($page['codes'] as $code) {
                    $comp = $primaire[$code] ?? null;
                    if ($comp === null) {
                        continue;
                    }
                    foreach (array_keys($comp['sous']) as $si) {
                        for ($ki = 0; $ki < $nbColPrimary; $ki++) {
                            $cles[] = "$pref.$code.$si.k$ki";
                        }
                    }
                    for ($ki = 0; $ki < $nbColPrimary; $ki++) {
                        $cles[] = "$pref.$code.total.k$ki";
                    }
                    $cles[] = "$pref.$code.app";
                }
            } elseif ($kind === 'primaire_fr_grid') {
                foreach ($page['codes'] as $code) {
                    $comp = $primaireFr[$code] ?? null;
                    if ($comp === null) {
                        continue;
                    }
                    foreach (array_keys($comp['lignes']) as $li) {
                        foreach (range(1, 8) as $u) {
                            $cles[] = "$pref.$code.l$li.u$u.n";
                            $cles[] = "$pref.$code.l$li.u$u.c";
                        }
                    }
                    foreach (range(1, 8) as $u) {
                        $cles[] = "$pref.$code.tot.u$u.n";
                        $cles[] = "$pref.$code.tot.u$u.c";
                        $cles[] = "$pref.$code.cote.u$u";
                    }
                }
            }
        }

        return $memo[$type] = array_values(array_unique($cles));
    }

    /**
     * Avancement 0-100. Le livret est générique (tous les niveaux) : on ne
     * compte QUE les niveaux (préfixes) déjà entamés, pour qu'un enseignant qui
     * remplit sa classe atteigne 100 % sans être pénalisé par les pages
     * vierges des autres classes.
     */
    public static function progression(string $type, array $grille): int
    {
        $cles = self::clesRemplissables($type);
        if (empty($cles)) {
            return 0;
        }

        // Regrouper les clés par préfixe (le niveau/la grille).
        $parPref = [];
        foreach ($cles as $c) {
            $pref = strstr($c, '.', true) ?: $c;
            $parPref[$pref][] = $c;
        }

        $num = 0;
        $den = 0;
        foreach ($parPref as $keys) {
            $remplis = 0;
            foreach ($keys as $k) {
                if (! empty($grille[$k] ?? null)) {
                    $remplis++;
                }
            }
            if ($remplis > 0) {            // niveau entamé : il compte
                $num += $remplis;
                $den += count($keys);
            }
        }

        return $den > 0 ? (int) round($num / $den * 100) : 0;
    }

    /**
     * Les préfixes de niveau (fp4, pp3, na1, mf1…) qui portent au moins une donnée
     * dans la grille. Sert à repérer ce qui a été rempli.
     *
     * @return array<int,string>
     */
    public static function prefsAvecDonnees(string $type, array $grille): array
    {
        $prefs = [];
        foreach (self::clesRemplissables($type) as $c) {
            if (! empty($grille[$c] ?? null)) {
                $prefs[strstr($c, '.', true) ?: $c] = true;
            }
        }

        return array_keys($prefs);
    }

    /**
     * Avancement 0-100 pour UN SEUL niveau (préfixe) — ex. la classe de l'année
     * en cours. Contrairement à progression(), on ne compte QUE les cases de ce
     * niveau, pour savoir si le bulletin de CETTE année est rempli (en ignorant
     * d'éventuelles données d'une année passée restées dans le même livret).
     */
    public static function progressionNiveau(string $type, array $grille, ?string $pref): int
    {
        if ($pref === null) {
            return self::progression($type, $grille);
        }
        $cles = array_filter(self::clesRemplissables($type), fn ($c) => str_starts_with($c, $pref.'.'));
        if (empty($cles)) {
            return 0;
        }
        $remplis = 0;
        foreach ($cles as $c) {
            if (! empty($grille[$c] ?? null)) {
                $remplis++;
            }
        }

        return (int) round($remplis / count($cles) * 100);
    }

    /**
     * Le bulletin de ce niveau contient-il la moindre donnée ? On regarde TOUT :
     * grilles de notes, récapitulatif (moyennes/rangs/cotes) ET synthèse /
     * observations (appréciations, décision…). Sert à ne marquer « VIDE » que
     * ce qui est réellement vierge.
     */
    public static function aDonneesNiveau(string $type, array $grille, array $observations, ?string $pref): bool
    {
        if ($pref === null) {
            return self::prefsAvecDonnees($type, $grille) !== [];
        }
        foreach ([$grille, $observations] as $source) {
            foreach ($source as $k => $v) {
                if (str_starts_with((string) $k, $pref.'.') && trim((string) $v) !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Le RANG de l'élève tel que saisi dans le récapitulatif, pour le niveau
     * donné : on renvoie le plus récent rempli (annuel, sinon 3e, 2e, 1er
     * trimestre). Francophone : grille recap.rang* ; anglophone : observations
     * sum.*_rang. Vide si rien n'est saisi.
     */
    public static function rangNiveau(string $type, array $grille, array $observations, ?string $pref): string
    {
        if ($pref === null) {
            return '';
        }
        if ($type === 'anglophone') {
            foreach (['an', 't3', 't2', 't1'] as $t) {
                $v = trim((string) ($observations[$pref.'.sum.'.$t.'_rang'] ?? ''));
                if ($v !== '') {
                    return $v;
                }
            }
            return '';
        }
        foreach (['rangan', 'rangt.3', 'rangt.2', 'rangt.1'] as $k) {
            $v = trim((string) ($grille[$pref.'.recap.'.$k] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return '';
    }

    /**
     * Préfixe du niveau correspondant à la CLASSE actuelle de l'élève. Un même
     * livret couvre plusieurs années (SIL→CM2…) ; on n'imprime que le niveau de
     * l'année en cours, pour ignorer un niveau d'une année passée resté rempli.
     * Si le nom de classe n'est pas reconnu : on retombe sur l'unique niveau
     * renseigné (s'il n'y en a qu'un), sinon null (on imprimera tout).
     */
    public static function prefPourClasse(string $type, string $classeNom, array $grille = []): ?string
    {
        $n = mb_strtoupper($classeNom);
        $cherche = function (array $map) use ($n): ?string {
            foreach ($map as $tok => $p) {
                if (str_contains($n, $tok)) {
                    return $p;
                }
            }
            return null;
        };

        $pref = match ($type) {
            // Ordre important : jetons les plus spécifiques d'abord (CE1 avant CE…).
            'primaire_franco' => $cherche(['SIL' => 'fp0', 'CP' => 'fp1', 'CE1' => 'fp2', 'CE2' => 'fp3', 'CM1' => 'fp4', 'CM2' => 'fp5']),
            'anglophone' => $cherche([
                'NURSERY 1' => 'na1', 'NURSERY 2' => 'na2', 'NURSERY 3' => 'na3',
                'NURSERY ONE' => 'na1', 'NURSERY TWO' => 'na2', 'NURSERY THREE' => 'na3',
                // Noms en toutes lettres…
                'CLASS ONE' => 'pp0', 'CLASS TWO' => 'pp1', 'CLASS THREE' => 'pp3',
                'CLASS FOUR' => 'pp4', 'CLASS FIVE' => 'pp6', 'CLASS SIX' => 'pp7',
                // …ou en chiffres (ex. « CLASS 2 »). Niveau 1 : classes 1-2 ;
                // Niveau 2 : 3-4 ; Niveau 3 : 5-6.
                'CLASS 1' => 'pp0', 'CLASS 2' => 'pp1', 'CLASS 3' => 'pp3',
                'CLASS 4' => 'pp4', 'CLASS 5' => 'pp6', 'CLASS 6' => 'pp7',
            ]),
            default => $cherche(['PETITE' => 'mf1', 'MOYENNE' => 'mf1', 'GRANDE' => 'mf2', 'SECTION 1' => 'mf1', 'SECTION 2' => 'mf2', 'MF1' => 'mf1', 'MF2' => 'mf2']),
        };

        if ($pref !== null) {
            return $pref;
        }

        $avecDonnees = self::prefsAvecDonnees($type, $grille);

        return count($avecDonnees) === 1 ? $avecDonnees[0] : null;
    }

    /**
     * Les pages à IMPRIMER pour un élève : le squelette (couverture, identité,
     * pages décoratives, 4e de couverture) + UNIQUEMENT les grilles/récap du
     * préfixe donné (le niveau de l'année en cours). Si $pref est null, on garde
     * tout le livret.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function pagesImpression(string $type, ?string $pref): array
    {
        $pages = self::pagesHybride($type);
        if ($pref === null) {
            return $pages;
        }

        return array_values(array_filter($pages, fn ($p) => ! isset($p['pref']) || $p['pref'] === $pref));
    }
}
