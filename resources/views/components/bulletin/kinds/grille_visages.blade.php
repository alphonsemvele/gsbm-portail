{{-- Grille des compétences à visages — 3 visages (SVG) cliquables par case, on entoure celui choisi --}}
@php
    $jeu = $page['competences'];
    $pref = $page['pref'];
    $moitie = $page['moitie'] ?? null;
    $comps = \App\Bulletins\ModeleBulletin::competences($jeu);
    $trimestres = \App\Bulletins\ModeleBulletin::TRIMESTRES;
    $colspans = ['PREMIER' => 3, 'DEUXIÈME' => 3, 'TROISIÈME' => 2];
    if ($moitie === 1) { $indices = range(0, 10); $avecEntete = true; }
    elseif ($moitie === 2) { $indices = range(11, count($comps) - 1); $avecEntete = false; }
    else { $indices = range(0, count($comps) - 1); $avecEntete = true; }

    $base = '<svg viewBox="0 0 20 20" class="fsvg"><circle cx="10" cy="10" r="8.5"/><circle class="eye" cx="7" cy="8" r="1.1"/><circle class="eye" cx="13" cy="8" r="1.1"/>%s</svg>';
    $svg = [
        'SA' => sprintf($base, '<path d="M6 12 Q10 16 14 12"/>'),
        'SPA' => sprintf($base, '<path d="M6.5 13 H13.5"/>'),
        'SNA' => sprintf($base, '<path d="M6 14.5 Q10 10.5 14 14.5"/>'),
    ];
@endphp

@once
<style>
    .gv { border-collapse: collapse; width: 100%; table-layout: fixed; }
    .gv td, .gv th { border: 0.5px solid #555; padding: 0; }
    .gv .lbl { padding: 1px 3px; font-size: 7.5px; line-height: 1.05; }
    .gv .cel { height: 14px; }
    .gv .vwrap { display: flex; align-items: center; justify-content: space-around; height: 100%; }
    .gv .vis { cursor: pointer; width: 12px; height: 12px; display: flex; color: #cfcfcf; border-radius: 50%; }
    .gv .vis.on-SA { color: #1e3a8a; box-shadow: 0 0 0 1.3px #1e3a8a; }
    .gv .vis.on-SPA { color: #ca8a04; box-shadow: 0 0 0 1.3px #ca8a04; }
    .gv .vis.on-SNA { color: #dc2626; box-shadow: 0 0 0 1.3px #dc2626; }
    .gv .vis:hover { background: #eef2ff; }
    .gv .fsvg { width: 100%; height: 100%; }
    .gv .fsvg circle, .gv .fsvg path { stroke: currentColor; stroke-width: 1.3; fill: none; stroke-linecap: round; }
    .gv .fsvg .eye { fill: currentColor; stroke: none; }
</style>
@endonce

@if ($avecEntete)
    <div class="flex flex-wrap gap-x-5 gap-y-0.5 mb-1" style="font-size:9px;">
        <div>École : <span class="font-semibold">{{ $valeurs['ecole'] ?? '' }}</span></div>
        <div>Année : <span class="font-semibold">{{ $valeurs['annee'] ?? '' }}</span></div>
        <div>Classe : <span class="font-semibold">{{ $valeurs['classe'] ?? '' }}</span></div>
        <div>Enseignant : <span class="font-semibold">{{ $valeurs['enseignant'] ?? '' }}</span></div>
    </div>
@endif

<table class="gv">
    <colgroup>
        <col style="width:16%"><col style="width:9%">
        @foreach (range(1,8) as $m)<col>@endforeach
    </colgroup>
    @if ($avecEntete)
    <thead>
        <tr>
            <th rowspan="2" class="lbl" style="text-align:left;vertical-align:bottom;">COMPÉTENCES</th>
            <th rowspan="2" class="lbl">TERME</th>
            @foreach ($trimestres as $nom => $mois)<th colspan="{{ $colspans[$nom] }}" class="lbl" style="text-align:center;">{{ $nom }}</th>@endforeach
        </tr>
        <tr>
            @foreach ($trimestres as $mois)@foreach ($mois as $m)<th class="lbl" style="text-align:center;">{{ $m }}</th>@endforeach @endforeach
        </tr>
    </thead>
    @endif
    <tbody>
        @if ($avecEntete)
        <tr>
            <td colspan="2" class="lbl" style="font-style:italic;color:#555;">Évaluation de l'appréciation</td>
            @foreach (range(1,8) as $m)
                @php($k = "$pref.appreciation.$m")
                <td class="cel"><div class="vwrap">@foreach ($svg as $code => $markup)<span class="vis" @click="set('{{ $k }}','{{ $code }}')" :class="grille['{{ $k }}']==='{{ $code }}' ? 'on-{{ $code }}' : ''">{!! $markup !!}</span>@endforeach</div></td>
            @endforeach
        </tr>
        @endif
        @foreach ($indices as $ci)
            @php($comp = $comps[$ci])
            @foreach ($comp['sous'] as $si => $sous)
                <tr>
                    @if ($si === 0)<td rowspan="{{ count($comp['sous']) }}" class="lbl" style="vertical-align:top;font-weight:600;">{{ $comp['nom'] }}</td>@endif
                    <td class="lbl" style="white-space:nowrap;">{{ $sous }}</td>
                    @foreach (range(1,8) as $m)
                        @php($k = "$pref.c$ci.s$si.$m")
                        <td class="cel"><div class="vwrap">@foreach ($svg as $code => $markup)<span class="vis" @click="set('{{ $k }}','{{ $code }}')" :class="grille['{{ $k }}']==='{{ $code }}' ? 'on-{{ $code }}' : ''">{!! $markup !!}</span>@endforeach</div></td>
                    @endforeach
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
<p class="mt-1 text-gray-500" style="font-size:8px;">Cliquez un visage pour l'entourer : <span style="color:#1e3a8a">S.A (bleu)</span> · <span style="color:#ca8a04">S.P.A (jaune)</span> · <span style="color:#dc2626">S.N.A (rouge)</span>.</p>
