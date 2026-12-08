<?php

namespace App\Bulletins;

use App\Models\Eleve;

/**
 * Les deux bulletins du GSBM, fidèles aux documents officiels : le « REPORT CARD »
 * anglophone (Nursery + Primary) et le « BULLETIN SCOLAIRE MATERNELLE » francophone.
 * Le primaire francophone viendra plus tard.
 *
 * Chaque modèle décrit ses compétences et leurs sous-domaines (Oral/Écrit/…), la
 * grille se remplissant sur 8 mois répartis en 3 trimestres, chaque case valant
 * un visage : S.A (acquise, bleu), S.P.A (en cours, jaune), S.N.A (non acquise,
 * rouge), ou vide. Le type est choisi d'après la section et le niveau de l'élève.
 */
class ModeleBulletin
{
    /** Les mois de l'année scolaire, regroupés par trimestre (comme au dos du bulletin). */
    public const TRIMESTRES = [
        'PREMIER' => [1, 2, 3],
        'DEUXIÈME' => [4, 5, 6],
        'TROISIÈME' => [7, 8],
    ];

    /** Les appréciations possibles : code => [libellé, couleur]. */
    public const APPRECIATIONS = [
        'SA' => ['S.A', 'acquise (9-10)', '#1e3a8a'],      // bleu
        'SPA' => ['S.P.A', 'en cours (6-8)', '#ca8a04'],   // jaune
        'SNA' => ['S.N.A', 'non acquise (0-5)', '#dc2626'], // rouge
    ];

    /**
     * Le type de bulletin d'un élève : 'anglophone', 'maternelle' ou
     * 'primaire_franco' (à venir), d'après sa classe → niveau → section.
     * Rend null si l'élève n'a pas d'inscription pour l'année.
     */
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

    /** La définition complète d'un type, ou null si inconnu/à venir. */
    public static function modele(string $type): ?array
    {
        return self::modeles()[$type] ?? null;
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

    /** Toutes les clés de cases de la grille (appréciation + compétences × sous-domaines × 8 mois). */
    public static function clesGrille(array $modele): array
    {
        $cles = [];
        foreach (range(1, 8) as $m) {
            $cles[] = 'appreciation.'.$m;
        }
        foreach ($modele['competences'] as $ci => $comp) {
            foreach ($comp['sous'] as $si => $sous) {
                foreach (range(1, 8) as $m) {
                    $cles[] = "c{$ci}.s{$si}.{$m}";
                }
            }
        }

        return $cles;
    }

    /**
     * Progression (0-100) d'un bulletin : part des cases de la grille renseignées.
     * Simple et parlante pour le suivi de l'admin.
     */
    public static function progression(string $type, array $grille): int
    {
        $modele = self::modele($type);
        if (! $modele) {
            return 0;
        }
        $cles = self::clesGrille($modele);
        if (empty($cles)) {
            return 0;
        }
        $remplies = 0;
        foreach ($cles as $cle) {
            // Clés plates ('c0.s0.1') : accès direct, pas de data_get (qui lirait
            // les points comme une imbrication).
            if (! empty($grille[$cle] ?? null)) {
                $remplies++;
            }
        }

        return (int) round($remplies / count($cles) * 100);
    }

    /** @return array<string,array> */
    private static function modeles(): array
    {
        $o3 = ['Oral', 'Pratique', 'Savoir-Être'];
        $o3en = ['Oral', 'Pratical', 'Attitude'];

        return [
            'anglophone' => [
                'titre' => 'REPORT CARD',
                'sous_titre' => 'NURSERY AND PRIMARY SCHOOL',
                'welcome' => ['WELCOME TO NURSERY SCHOOL', 'BIENVENUE À L’ÉCOLE MATERNELLE'],
                'langue' => 'en',
                'competences' => [
                    ['nom' => 'Communicate in english', 'sous' => ['Oral', 'Written', 'Pratical', 'Attitude']],
                    ['nom' => 'Communiquer en français', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
                    ['nom' => 'Use at least one national language', 'sous' => $o3en],
                    ['nom' => 'Use basic Notions in Mathematics', 'sous' => $o3en],
                    ['nom' => 'Use basic notions Science and Technology', 'sous' => $o3en],
                    ['nom' => 'Practice social values', 'sous' => $o3en],
                    ['nom' => 'Practice citizen ship values', 'sous' => $o3en],
                    ['nom' => 'Demonstrate a spirit of autonomy, a sense of initiative', 'sous' => $o3en],
                    ['nom' => 'Use basic ICT Concepts and tools', 'sous' => $o3en],
                    ['nom' => 'Practice physical and sports activities', 'sous' => $o3en],
                    ['nom' => 'Practice artistic activities', 'sous' => $o3en],
                ],
            ],

            'maternelle' => [
                'titre' => 'BULLETIN SCOLAIRE',
                'sous_titre' => 'MATERNELLE',
                'welcome' => ['BIENVENUE À L’ÉCOLE MATERNELLE'],
                'langue' => 'fr',
                'competences' => [
                    ['nom' => 'Language', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir être']],
                    ['nom' => 'Initiation à la lecture / écriture (graphique)', 'sous' => ['Oral', 'Ecrit', 'Pratique', 'Savoir-Être']],
                    ['nom' => 'Expression gestuelle', 'sous' => $o3],
                    ['nom' => 'English', 'sous' => $o3],
                    ['nom' => 'Langue Nationales', 'sous' => $o3],
                    ['nom' => 'Mathématiques', 'sous' => $o3],
                    ['nom' => 'TIC', 'sous' => $o3],
                    ['nom' => 'Education sensirielle et perceptive', 'sous' => $o3],
                    ['nom' => 'Sciences et technologie', 'sous' => $o3],
                    ['nom' => 'Activités agro-pastorales', 'sous' => $o3],
                    ['nom' => 'Education civique et morale', 'sous' => $o3],
                    ['nom' => 'Education à l’environnement', 'sous' => $o3],
                    ['nom' => 'Education à la sécurité', 'sous' => $o3],
                    ['nom' => 'Education à la santé et à la nutrition', 'sous' => $o3],
                    ['nom' => 'Dessin et coloriage', 'sous' => $o3],
                    ['nom' => 'Peinture', 'sous' => $o3],
                    ['nom' => 'Activités manuelles', 'sous' => $o3],
                    ['nom' => 'Musique, chant, danse', 'sous' => $o3],
                    ['nom' => 'Motricité générale', 'sous' => $o3],
                ],
            ],
        ];
    }
}
