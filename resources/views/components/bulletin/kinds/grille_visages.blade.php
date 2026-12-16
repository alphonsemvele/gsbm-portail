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

    $base = '<svg viewBox="0 0 20 20" class="fsvg"><circle class="face" cx="10" cy="10" r="8.5"/><circle class="eye" cx="7" cy="8" r="1.1"/><circle class="eye" cx="13" cy="8" r="1.1"/>%s</svg>';
    $svg = [
        'SA' => sprintf($base, '<path d="M6 12 Q10 16 14 12"/>'),
        'SPA' => sprintf($base, '<path d="M6.5 13 H13.5"/>'),
        'SNA' => sprintf($base, '<path d="M6 14.5 Q10 10.5 14 14.5"/>'),
    ];
    // En-tête dans la langue du bulletin : anglais pour la nursery (anglophone), sinon français.
    $en = $jeu === 'nursery';
    $t = [
        'ecole' => $en ? 'School' : 'École', 'annee' => $en ? 'Year' : 'Année',
        'classe' => $en ? 'Class' : 'Classe', 'ens' => $en ? 'Teacher' : 'Enseignant',
        'comp' => $en ? 'COMPETENCES' : 'COMPÉTENCES', 'terme' => $en ? 'TERM' : 'TERME',
        'mois' => $en ? 'Months' : 'Mois', 'appr' => $en ? 'Appreciation Evaluation' : "Évaluation de l'appréciation",
    ];
    $trimLabels = $en
        ? ['PREMIER' => 'FIRST', 'DEUXIÈME' => 'SECOND', 'TROISIÈME' => 'THIRD']
        : ['PREMIER' => 'PREMIER', 'DEUXIÈME' => 'DEUXIÈME', 'TROISIÈME' => 'TROISIÈME'];
@endphp

@if ($avecEntete)
    <div class="flex flex-wrap gap-x-5 gap-y-0.5 mb-1" style="font-size:9px;">
        <div>{{ $t['ecole'] }} : <span class="font-semibold">{{ $valeurs['ecole'] ?? '' }}</span></div>
        <div>{{ $t['annee'] }} : <span class="font-semibold">{{ $valeurs['annee'] ?? '' }}</span></div>
        <div>{{ $t['classe'] }} : <span class="font-semibold">{{ $valeurs['classe'] ?? '' }}</span></div>
        <div style="font-size:12px;">{{ $t['ens'] }} : <span class="font-bold" style="font-size:13px;">{{ $valeurs['enseignant'] ?? '' }}</span></div>
    </div>
@endif

<div class="overflow-x-auto">
<table class="gv" style="min-width:740px;">
    <colgroup>
        <col style="width:16%"><col style="width:9%">
        @foreach (range(1,8) as $m)<col>@endforeach
    </colgroup>
    @if ($avecEntete)
    <thead>
        <tr>
            <th rowspan="2" class="lbl" style="text-align:left;vertical-align:bottom;">{{ $t['comp'] }}</th>
            <th class="lbl" style="text-align:center;">{{ $t['terme'] }}</th>
            @foreach ($trimestres as $nom => $mois)<th colspan="{{ $colspans[$nom] }}" class="lbl" style="text-align:center;">{{ $trimLabels[$nom] }}</th>@endforeach
        </tr>
        <tr>
            <th class="lbl" style="text-align:center;">{{ $t['mois'] }}</th>
            @foreach ($trimestres as $mois)@foreach ($mois as $m)<th class="lbl" style="text-align:center;">{{ $m }}</th>@endforeach @endforeach
        </tr>
    </thead>
    @endif
    <tbody>
        @if ($avecEntete)
        <tr>
            <td colspan="2" class="lbl" style="font-style:italic;color:#555;">{{ $t['appr'] }}</td>
            @foreach (range(1,8) as $m)
                @php($k = "$pref.appreciation.$m")
                <td class="cel"><div class="vwrap">@foreach ($svg as $code => $markup)<span class="vis" @click="set('{{ $k }}','{{ $code }}')" :class="grille['{{ $k }}']==='{{ $code }}' ? 'on-{{ $code }}' : ''">{!! $markup !!}</span>@endforeach</div></td>
            @endforeach
        </tr>
        @endif
        @foreach ($indices as $ci)
            @php($comp = $comps[$ci])
            @php($cid = $comp['code'] ?? $ci)
            @foreach ($comp['sous'] as $si => $sous)
                <tr>
                    @if ($si === 0)<td rowspan="{{ count($comp['sous']) }}" class="lbl" style="vertical-align:top;font-weight:600;">{{ $comp['nom'] }}</td>@endif
                    <td class="lbl" style="white-space:nowrap;">{{ $sous }}</td>
                    @foreach (range(1,8) as $m)
                        @php($k = "$pref.c$cid.s$si.$m")
                        <td class="cel"><div class="vwrap">@foreach ($svg as $code => $markup)<span class="vis" @click="set('{{ $k }}','{{ $code }}')" :class="grille['{{ $k }}']==='{{ $code }}' ? 'on-{{ $code }}' : ''">{!! $markup !!}</span>@endforeach</div></td>
                    @endforeach
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
</div>
<p class="mt-1 text-gray-500" style="font-size:8px;">Cliquez un visage pour l'entourer : <span style="color:#16a34a">S.A (vert)</span> · <span style="color:#ca8a04">S.P.A (jaune)</span> · <span style="color:#dc2626">S.N.A (rouge)</span>.</p>
