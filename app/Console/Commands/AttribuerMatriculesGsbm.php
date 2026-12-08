<?php

namespace App\Console\Commands;

use App\Models\Eleve;
use App\Models\Inscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Attribue à chaque élève GSBM son matricule dans le format adopté :
 *
 *     <LETTRE><ANNÉE>/<N°>   ex. N2026/25, M2026/15, P2026/52
 *
 * La lettre dit le niveau — N : maternelle anglophone (PRE NURSERY, NURSERY 1/2),
 * M : maternelle francophone (PETITE/MOYENNE/GRANDE SECTION), P : primaire (CLASS
 * 1–6 anglophones et SIL/CP/CE1/CE2/CM1/CM2 francophones). L'année est celle de la
 * rentrée. Le numéro se suit par lettre, toutes classes confondues.
 *
 * Les matricules déjà posés sont conservés tels quels ; seuls les élèves qui n'en
 * ont pas en reçoivent un, à la suite du plus grand numéro déjà pris pour leur
 * lettre. La commande est donc rejouable sans rien bousculer.
 */
class AttribuerMatriculesGsbm extends Command
{
    protected $signature = 'gsbm:matricules {--annee=2026-2027} {--dry-run}';

    protected $description = 'Attribue les matricules des élèves GSBM au format <N|M|P><année>/<n°>';

    /** Maternelle anglophone → N, maternelle francophone → M, le reste → P. */
    private const NURSERY = ['PRE NURSERY', 'NURSERY 1', 'NURSERY 2'];

    private const MATERNELLE_FRANCO = ['PETITE SECTION', 'MOYENNE SECTION', 'GRANDE SECTION'];

    public function handle(): int
    {
        $annee = (string) $this->option('annee');
        $an = substr($annee, 0, 4);
        $sec = $this->option('dry-run');

        $inscriptions = Inscription::query()
            ->with(['eleve', 'specialite.filiere'])
            ->where('annee_scolaire', $annee)
            ->whereHas('specialite.filiere', fn ($q) => $q->where('institution', 'GSBM'))
            ->get()
            // Un même élève peut avoir plusieurs lignes : on garde une par élève.
            ->unique(fn ($i) => $i->eleve_id)
            ->filter(fn ($i) => $i->eleve && $i->specialite)
            // Ordre stable : section, classe, nom — pour une numérotation reproductible.
            ->sortBy(fn ($i) => [
                $i->specialite->filiere->name ?? '',
                $i->specialite->name ?? '',
                trim(($i->eleve->nom ?? '').' '.($i->eleve->prenoms ?? '')),
            ])
            ->values();

        // Plus grand numéro déjà pris pour chaque lettre, sur tous les élèves.
        $compteur = ['N' => 0, 'M' => 0, 'P' => 0];
        foreach (Eleve::whereNotNull('matricule')->pluck('matricule') as $m) {
            if (preg_match('#^([NMP])'.preg_quote($an, '#').'/(\d+)$#', (string) $m, $x)) {
                $compteur[$x[1]] = max($compteur[$x[1]], (int) $x[2]);
            }
        }

        $poses = 0;
        $garde = 0;
        $parLettre = ['N' => 0, 'M' => 0, 'P' => 0];

        DB::transaction(function () use ($inscriptions, $an, &$compteur, &$poses, &$garde, &$parLettre, $sec) {
            foreach ($inscriptions as $i) {
                $eleve = $i->eleve;
                if (trim((string) $eleve->matricule) !== '') {
                    $garde++;

                    continue;
                }

                $lettre = $this->lettre((string) $i->specialite->name);
                $compteur[$lettre]++;
                $parLettre[$lettre]++;
                $matricule = $lettre.$an.'/'.$compteur[$lettre];

                $this->line(sprintf('  %-14s %-16s → %s',
                    $i->specialite->name,
                    trim(($eleve->nom ?? '').' '.($eleve->prenoms ?? '')),
                    $matricule));

                if (! $sec) {
                    $eleve->forceFill(['matricule' => $matricule])->save();
                }
                $poses++;
            }
        });

        $this->newLine();
        $this->info(sprintf('%s%d matricule(s) posé(s) — N:%d M:%d P:%d — %d conservé(s).',
            $sec ? '[dry-run] ' : '', $poses, $parLettre['N'], $parLettre['M'], $parLettre['P'], $garde));

        return self::SUCCESS;
    }

    private function lettre(string $classe): string
    {
        $c = mb_strtoupper(trim($classe));
        if (in_array($c, self::NURSERY, true)) {
            return 'N';
        }
        if (in_array($c, self::MATERNELLE_FRANCO, true)) {
            return 'M';
        }

        return 'P';
    }
}
