<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bulletins', function (Blueprint $table) {
            // Validation par l'admin : une fois validé, l'enseignant passe en
            // lecture seule. L'admin peut rouvrir (remet valide_le à null).
            $table->timestamp('valide_le')->nullable()->after('rempli_par');
            $table->foreignId('valide_par')->nullable()->after('valide_le')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bulletins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('valide_par');
            $table->dropColumn('valide_le');
        });
    }
};
