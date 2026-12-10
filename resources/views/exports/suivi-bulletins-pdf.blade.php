<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a1a1a; padding: 24px 28px; }
    h1 { font-size: 16px; text-align: center; }
    .sous { text-align: center; color: #666; font-size: 9px; margin-top: 2px; margin-bottom: 14px; }
    .cartes { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .cartes td { width: 25%; border: 1px solid #e5e5e5; padding: 8px; text-align: center; }
    .cartes .n { font-size: 17px; font-weight: bold; }
    .cartes .l { font-size: 8px; text-transform: uppercase; letter-spacing: .3px; color: #555; }
    h2 { font-size: 12px; margin: 14px 0 6px; border-bottom: 1.5px solid #1a1a1a; padding-bottom: 3px; }
    table.grille { width: 100%; border-collapse: collapse; }
    table.grille th { background: #1a1a1a; color: #fff; padding: 5px 6px; font-size: 8.5px; text-align: left; }
    table.grille th.c, table.grille td.c { text-align: center; }
    table.grille td { padding: 4px 6px; font-size: 8.8px; border-bottom: 0.5px solid #e5e5e5; }
    tr:nth-child(even) td { background: #fafafa; }
    .ok { color: #166534; font-weight: bold; }
    .mid { color: #92400e; }
    .no { color: #991b1b; }
    .pied { margin-top: 16px; text-align: center; font-size: 7.5px; color: #888; }
</style>
</head>
<body>
    <h1>Suivi des bulletins — GSBM</h1>
    <div class="sous">Groupe Scolaire Bilingue La Majestueuse · Année {{ $annee }} · édité le {{ $editeLe }}</div>

    <table class="cartes">
        <tr>
            <td><div class="n" style="color:#166534">{{ $stats['rempli'] }}</div><div class="l">Remplis</div></td>
            <td><div class="n" style="color:#92400e">{{ $stats['non_rempli'] }}</div><div class="l">Non remplis</div></td>
            <td><div class="n" style="color:#991b1b">{{ $stats['pas_commence'] }}</div><div class="l">Pas commencés</div></td>
            <td><div class="n">{{ $stats['total'] }}</div><div class="l">Effectif</div></td>
        </tr>
    </table>

    <h2>Bulletins par classe</h2>
    <table class="grille">
        <thead>
            <tr>
                <th>Classe</th><th>Enseignant</th>
                <th class="c">Remplis</th><th class="c">Non remplis</th><th class="c">Effectif</th>
                <th>Dernière activité</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($parClasse as $c)
                <tr>
                    <td><strong>{{ $c->classe }}</strong></td>
                    <td>{{ $c->enseignant }}</td>
                    <td class="c ok">{{ $c->rempli }}</td>
                    <td class="c {{ $c->pas_commence > 0 ? 'no' : 'mid' }}">{{ $c->non_rempli }}@if ($c->pas_commence > 0) <span style="font-size:7px;color:#b91c1c;">(dont {{ $c->pas_commence }} pas commencé{{ $c->pas_commence > 1 ? 's' : '' }})</span>@endif</td>
                    <td class="c">{{ $c->effectif }}</td>
                    <td>{{ $c->maj ? \Illuminate\Support\Carbon::parse($c->maj)->format('d/m/Y H:i') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;color:#888;padding:14px;">Aucune classe.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Historique de remplissage</h2>
    <table class="grille">
        <thead>
            <tr><th>Quand</th><th>Enseignant</th><th>Élève</th><th>Classe</th><th class="c">Avancement</th></tr>
        </thead>
        <tbody>
            @forelse ($historique as $h)
                <tr>
                    <td>{{ $h->quand ? \Illuminate\Support\Carbon::parse($h->quand)->format('d/m/Y H:i') : '—' }}</td>
                    <td>{{ $h->auteur }}</td>
                    <td>{{ $h->eleve }}</td>
                    <td>{{ $h->classe }}</td>
                    <td class="c">{{ $h->progression }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;color:#888;padding:14px;">Aucun remplissage enregistré.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="pied">Document généré automatiquement — GSBM, La Majestueuse.</div>
</body>
</html>
