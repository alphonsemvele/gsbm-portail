{{-- Grille des compétences à visages (maternelle francophone / nursery anglophone) --}}
@php
    $jeu = $page['competences'];
    $pref = $page['pref'];
    $moitie = $page['moitie'] ?? null;
    $comps = \App\Bulletins\ModeleBulletin::competences($jeu);
    $trimestres = \App\Bulletins\ModeleBulletin::TRIMESTRES;
    $colspans = ['PREMIER' => 3, 'DEUXIÈME' => 3, 'TROISIÈME' => 2];
    // Découpage de la maternelle sur deux pages.
    if ($moitie === 1) { $indices = range(0, 10); $avecEntete = true; }
    elseif ($moitie === 2) { $indices = range(11, count($comps) - 1); $avecEntete = false; }
    else { $indices = range(0, count($comps) - 1); $avecEntete = true; }
@endphp

@if ($avecEntete)
    <div class="flex flex-wrap gap-x-6 gap-y-1 text-xs mb-2">
        <div>École : <span class="font-semibold border-b border-gray-400">{{ $valeurs['ecole'] ?? '' }}</span></div>
        <div>Année : <span class="font-semibold border-b border-gray-400">{{ $valeurs['annee'] ?? '' }}</span></div>
        <div>Classe : <span class="font-semibold border-b border-gray-400">{{ $valeurs['classe'] ?? '' }}</span></div>
    </div>
    <div class="text-xs mb-2">Enseignant : <span class="font-semibold border-b border-gray-400">{{ $valeurs['enseignant'] ?? '' }}</span></div>
@endif

<div class="overflow-x-auto">
    <table class="border-collapse text-[10px] w-full" style="min-width: 700px;">
        @if ($avecEntete)
        <thead>
            <tr class="bg-slate-50">
                <th rowspan="2" class="border border-gray-400 p-1 text-left align-bottom w-32">COMPÉTENCES</th>
                <th rowspan="2" class="border border-gray-400 p-1 w-20">TERME</th>
                @foreach ($trimestres as $nom => $mois)
                    <th colspan="{{ $colspans[$nom] }}" class="border border-gray-400 p-1 text-center">{{ $nom }}</th>
                @endforeach
            </tr>
            <tr class="bg-slate-50">
                @foreach ($trimestres as $mois)@foreach ($mois as $m)<th class="border border-gray-400 p-1 w-8 text-center">{{ $m }}</th>@endforeach @endforeach
            </tr>
        </thead>
        @endif
        <tbody>
            @if ($avecEntete)
            <tr>
                <td colspan="2" class="border border-gray-400 p-1 italic text-gray-600">Évaluation de l'appréciation</td>
                @foreach (range(1,8) as $m)
                    <td class="border border-gray-400 p-0 text-center">
                        <button type="button" @click="cycle('{{ $pref }}.appreciation.{{ $m }}')" :style="styleCase('{{ $pref }}.appreciation.{{ $m }}')" x-text="face('{{ $pref }}.appreciation.{{ $m }}')" class="w-full h-6 flex items-center justify-center {{ $peutModifier ?? true ? 'cursor-pointer hover:bg-slate-100' : '' }}"></button>
                    </td>
                @endforeach
            </tr>
            @endif
            @foreach ($indices as $ci)
                @php($comp = $comps[$ci])
                @foreach ($comp['sous'] as $si => $sous)
                    <tr>
                        @if ($si === 0)
                            <td rowspan="{{ count($comp['sous']) }}" class="border border-gray-400 p-1 align-top font-medium text-gray-800">{{ $comp['nom'] }}</td>
                        @endif
                        <td class="border border-gray-400 p-1 text-gray-600 whitespace-nowrap">{{ $sous }}</td>
                        @foreach (range(1,8) as $m)
                            @php($k = "$pref.c$ci.s$si.$m")
                            <td class="border border-gray-400 p-0 text-center">
                                <button type="button" @click="cycle('{{ $k }}')" :style="styleCase('{{ $k }}')" x-text="face('{{ $k }}')" class="w-full h-6 flex items-center justify-center cursor-pointer hover:bg-slate-100"></button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>
<p class="mt-2 text-[10px] text-gray-500">Cliquez une case : vide → <span style="color:#1e3a8a">S.A</span> → <span style="color:#ca8a04">S.P.A</span> → <span style="color:#dc2626">S.N.A</span>.</p>
