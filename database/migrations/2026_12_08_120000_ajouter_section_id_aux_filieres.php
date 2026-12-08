<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un niveau (« filière » dans ce schéma — Nursery, Primary, Maternelle,
 * Primaire pour le GSBM) appartient à une section (Anglophone/Francophone).
 * On ajoute le lien ; nullable, pour ne rien casser des filières héritées d'IUM.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('filieres', 'section_id')) {
            return;
        }

        // Pas de contrainte FK au niveau base : le type de sections.id diffère
        // (schéma hérité d'IUM) et MariaDB refuse la clé étrangère (errno 150).
        // Le lien est porté par la relation Eloquent Filiere::section(), suffisante.
        Schema::table('filieres', function (Blueprint $table) {
            $table->unsignedBigInteger('section_id')->nullable()->after('departement_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('filieres', 'section_id')) {
            return;
        }

        Schema::table('filieres', function (Blueprint $table) {
            $table->dropColumn('section_id');
        });
    }
};
