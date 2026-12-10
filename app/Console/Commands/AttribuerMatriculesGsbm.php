<?php

namespace App\Console\Commands;

use App\Models\Eleve;
use App\Models\Inscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Attribue à chaque élève GSBM son matricule dans le format adopté,
 * aligné sur celui des étudiants IUM (SIGLE-AA-NNNN) :
 *
 *     GSBM-<AA>-<NNNN>   ex. GSBM-26-0001, GSBM-26-0002…
 *
 * GSBM = le groupe scolaire, AA = l'année (2026 → « 26 »), NNNN = un numéro à
 * quatre chiffres. Une seule suite pour toute l'école, toutes sections, niveaux
 * et classes confondus.
 *
 * Les matricules déjà au format sont conservés tels quels ; les autres (ancien
 * format, ou absents) sont (ré)attribués à la suite du plus grand numéro déjà
 * pris. Rejouable sans rien bousculer une fois tout le monde au format.
 */
class AttribuerMatriculesGsbm extends Command
{
    protected $signature = 'gsbm:matricules {--annee=2026-2027} {--dry-run}';

    protected $description = 'Attribue les matricules des élèves GSBM au format LM-GSBM-<AA><NNNNN>';

    public function handle(): int
    {
        $annee = (string) $this->option('annee');
        $aa = substr($annee, 2, 2);           // 2026-2027 → « 26 »
        $prefixe = 'GSBM-'.$aa.'-';
        $sec = (bool) $this->option('dry-run');
        $motif = '#^'.preg_quote($prefixe, '#').'(\d{4})$#';

        $inscriptions = Inscription::query()
            ->with(['eleve', 'classe.filiere.section'])
            ->where('annee_scolaire', $annee)
            ->whereHas('classe.filiere', fn ($q) => $q->where('institution', 'GSBM'))
            ->get()
            // Un même élève peut avoir plusieurs lignes : une par élève.
            ->unique(fn ($i) => $i->eleve_id)
            ->filter(fn ($i) => $i->eleve && $i->classe)
            // Ordre stable : section, niveau, classe, nom — numérotation reproductible.
            ->sortBy(fn ($i) => [
                optional(optional($i->classe->filiere)->section)->name ?? '',
                $i->classe->filiere->name ?? '',
                $i->classe->name ?? '',
                trim(($i->eleve->nom ?? '').' '.($i->eleve->prenoms ?? '')),
            ])
            ->values();

        // Plus grand numéro déjà pris au format, sur tous les élèves.
        $max = 0;
        foreach (Eleve::whereNotNull('matricule')->pluck('matricule') as $m) {
            if (preg_match($motif, (string) $m, $x)) {
                $max = max($max, (int) $x[1]);
            }
        }

        $poses = 0;
        $garde = 0;

        DB::transaction(function () use ($inscriptions, $prefixe, $motif, &$max, &$poses, &$garde, $sec) {
            foreach ($inscriptions as $i) {
                $eleve = $i->eleve;
                if (preg_match($motif, trim((string) $eleve->matricule))) {
                    $garde++;

                    continue;
                }

                $max++;
                $matricule = $prefixe.str_pad((string) $max, 4, '0', STR_PAD_LEFT);

                $this->line(sprintf('  %-14s %-24s → %s',
                    $i->classe->name,
                    trim(($eleve->nom ?? '').' '.($eleve->prenoms ?? '')),
                    $matricule));

                if (! $sec) {
                    $eleve->forceFill(['matricule' => $matricule])->save();
                }
                $poses++;
            }
        });

        $this->newLine();
        $this->info(sprintf('%s%d matricule(s) posé(s), %d déjà au format conservé(s).',
            $sec ? '[dry-run] ' : '', $poses, $garde));

        return self::SUCCESS;
    }
}
