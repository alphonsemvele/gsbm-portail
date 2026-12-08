<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le bulletin numérique d'un élève pour une année : son identité (reprise de la
 * fiche, modifiable), la grille des compétences (visages par mois) et les
 * observations par trimestre. Une fiche par élève et par année scolaire.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bulletins')) {
            return;
        }

        Schema::create('bulletins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('eleve_id');
            $table->string('annee_scolaire', 20);
            $table->string('type', 30);                 // anglophone | maternelle | primaire_franco
            $table->json('identite')->nullable();
            $table->json('grille')->nullable();
            $table->json('observations')->nullable();
            $table->unsignedTinyInteger('progression')->default(0);
            $table->unsignedBigInteger('rempli_par')->nullable();
            $table->timestamps();

            $table->unique(['eleve_id', 'annee_scolaire']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulletins');
    }
};
