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

        Schema::table('filieres', function (Blueprint $table) {
            $table->unsignedBigInteger('section_id')->nullable()->after('departement_id');
            $table->foreign('section_id')->references('id')->on('sections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('filieres', 'section_id')) {
            return;
        }

        Schema::table('filieres', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropColumn('section_id');
        });
    }
};
