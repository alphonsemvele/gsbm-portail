<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialite extends Model
{
    public $timestamps = true;

    /**
     * Désigner le responsable d'une classe, c'est lui attribuer cette classe :
     * son compte pointe vers elle (specialite_id), ce qui lui ouvre l'interface
     * « Ma classe ». Changer de responsable détache l'ancien. Vaut pour l'écran
     * d'administration comme pour l'import — un seul endroit, pas d'oubli.
     */
    protected static function booted(): void
    {
        static::updating(function (self $classe): void {
            if ($classe->isDirty('responsable_id')) {
                $ancien = $classe->getOriginal('responsable_id');
                if ($ancien && (int) $ancien !== (int) $classe->responsable_id) {
                    User::where('id', $ancien)->where('specialite_id', $classe->id)
                        ->update(['specialite_id' => null, 'filiere_id' => null, 'section_id' => null]);
                }
            }
        });

        static::saved(function (self $classe): void {
            if (! $classe->responsable_id) {
                return;
            }
            if (! $classe->wasRecentlyCreated && ! $classe->wasChanged('responsable_id')) {
                return;
            }
            $enseignant = User::find($classe->responsable_id);
            if (! $enseignant) {
                return;
            }
            $maj = ['specialite_id' => $classe->id, 'filiere_id' => $classe->filiere_id];
            // La section (Anglophone/Francophone) de l'enseignant découle de sa
            // classe : la filière porte ce nom, la Section de même nom le reçoit.
            $filiere = $classe->filiere()->first();
            if ($filiere) {
                $section = Section::where('name', $filiere->name)->first();
                if ($section) {
                    $maj['section_id'] = $section->id;
                }
            }
            if (in_array($enseignant->role, ['student', 'etudiant', 'personnel', null], true)) {
                $maj['role'] = 'enseignant';
            }
            $enseignant->forceFill($maj)->save();
        });
    }

    protected $fillable = [
        'name',
        'filiere_id',
        'responsable_id',
        'price',
        'status',
        'cycle_id',           // ← on le garde
    ];

    protected $casts = [
        'status' => 'string',
    ];

    // Relations
    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class, 'filiere_id');
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');   // ← utile pour l'affichage
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id')
            ->whereNotIn('role', ['student', 'etudiant', 'admin'])
            ->where('status', 'Success');
    }

    public function etudiants(): HasMany
    {
        return $this->hasMany(User::class, 'specialite_id')
            ->whereIn('role', ['student', 'etudiant'])
            ->where('status', 'Success');
    }

    public function ues(): HasMany
    {
        return $this->hasMany(Ue::class, 'specialite_id');
    }

    // Accessors
    public function getResponsableNameAttribute(): string
    {
        return $this->responsable?->name ?? 'Non assigné';
    }

    public function getCycleNameAttribute(): string
    {
        return $this->cycle?->name ?? '—';
    }

    public function getEtudiantsCountAttribute(): int
    {
        return $this->etudiants()->count();
    }

    public function getUeCountAttribute(): int
    {
        return $this->ues()->count();
    }
    public function cours() {
    return $this->hasMany(Cour::class);
}
}