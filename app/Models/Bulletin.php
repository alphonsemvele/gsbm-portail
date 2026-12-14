<?php

namespace App\Models;

use App\Bulletins\ModeleBulletin;
use App\Services\InscriptionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bulletin extends Model
{
    protected $fillable = [
        'eleve_id', 'annee_scolaire', 'type',
        'identite', 'grille', 'observations',
        'progression', 'rempli_par',
        'valide_le', 'valide_par',
    ];

    protected $casts = [
        'identite' => 'array',
        'grille' => 'array',
        'observations' => 'array',
        'progression' => 'integer',
        'valide_le' => 'datetime',
    ];

    /** Validé par l'admin → l'enseignant ne peut plus modifier (lecture seule). */
    public function estValide(): bool
    {
        return $this->valide_le !== null;
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rempli_par');
    }

    public function statut(): string
    {
        return match (true) {
            $this->progression >= 100 => 'complet',
            $this->progression > 0 => 'en_cours',
            default => 'vide',
        };
    }

    public function statutLibelle(): string
    {
        return match ($this->statut()) {
            'complet' => 'Complet',
            'en_cours' => 'En cours',
            default => 'À remplir',
        };
    }

    /**
     * Récupère (ou prépare) le bulletin d'un élève pour l'année courante, avec
     * l'identité pré-remplie depuis sa fiche. Rend null si l'élève n'a pas de
     * type de bulletin (pas d'inscription, ou primaire francophone à venir).
     */
    public static function pour(Eleve $eleve, ?string $annee = null): ?self
    {
        $annee ??= InscriptionService::anneeCourante();
        $type = ModeleBulletin::typePour($eleve, $annee);

        if (! $type) {
            return null;
        }

        $bulletin = static::firstOrNew([
            'eleve_id' => $eleve->id,
            'annee_scolaire' => $annee,
        ]);

        $bulletin->type = $type;
        $bulletin->identite = array_merge(self::identiteParDefaut($eleve), $bulletin->identite ?? []);

        return $bulletin;
    }

    /** Identité reprise de la fiche de l'élève (modifiable ensuite dans le bulletin). */
    private static function identiteParDefaut(Eleve $eleve): array
    {
        return [
            'nom' => $eleve->nom,
            'prenoms' => $eleve->prenoms,
            'date_naissance' => $eleve->date_naissance?->format('d/m/Y'),
            'lieu_naissance' => $eleve->lieu_naissance,
            'quartier' => $eleve->lieu_residence,
            'etat_sante' => trim((string) ($eleve->allergies.' '.$eleve->besoins_particuliers)) ?: null,
            'pere' => $eleve->pere_nom,
            'mere' => $eleve->mere_nom,
            'tuteur' => $eleve->tuteur_nom,
            'telephone' => $eleve->pere_telephone ?: ($eleve->mere_telephone ?: $eleve->tuteur_telephone),
            'adresse_parent' => $eleve->pere_adresse ?: ($eleve->mere_adresse ?: $eleve->lieu_residence),
            'directeur' => null,
            'tel_directeur' => null,
        ];
    }
}
