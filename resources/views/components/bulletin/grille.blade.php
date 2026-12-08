@props(['modele', 'peutModifier' => false])

@php
    $trimestres = \App\Bulletins\ModeleBulletin::TRIMESTRES;
    $colspans = ['PREMIER' => 3, 'DEUXIÈME' => 3, 'TROISIÈME' => 2];
@endphp

<div class="overflow-x-auto -mx-2 sm:mx-0">
    <table class="border-collapse text-[11px] w-full" style="min-width: 760px;">
        <thead>
            <tr class="bg-slate-50">
                <th rowspan="2" class="border border-gray-300 p-1.5 text-left align-bottom w-36">COMPÉTENCES</th>
                <th rowspan="2" class="border border-gray-300 p-1.5 w-24"></th>
                @foreach ($trimestres as $nom => $mois)
                    <th colspan="{{ $colspans[$nom] }}" class="border border-gray-300 p-1 text-center font-semibold">{{ $nom }}</th>
                @endforeach
            </tr>
            <tr class="bg-slate-50">
                @foreach ($trimestres as $mois)
                    @foreach ($mois as $m)
                        <th class="border border-gray-300 p-1 text-center w-9">{{ $m }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            {{-- Ligne « Évaluation de l'appréciation » --}}
            <tr>
                <td colspan="2" class="border border-gray-300 p-1.5 font-medium italic text-gray-600">Évaluation de l'appréciation</td>
                @foreach (range(1, 8) as $m)
                    @php($k = "appreciation.$m")
                    <td class="border border-gray-300 p-0 text-center">
                        <button type="button" @click="cycle('{{ $k }}')" :style="styleCase('{{ $k }}')" x-text="face('{{ $k }}')"
                            class="w-full h-7 flex items-center justify-center text-sm leading-none {{ $peutModifier ? 'cursor-pointer hover:bg-slate-100' : 'cursor-default' }}"></button>
                    </td>
                @endforeach
            </tr>

            {{-- Compétences × sous-domaines --}}
            @foreach ($modele['competences'] as $ci => $comp)
                @foreach ($comp['sous'] as $si => $sous)
                    <tr>
                        @if ($si === 0)
                            <td rowspan="{{ count($comp['sous']) }}" class="border border-gray-300 p-1.5 align-top font-medium text-gray-800">{{ $comp['nom'] }}</td>
                        @endif
                        <td class="border border-gray-300 p-1.5 text-gray-600">{{ $sous }}</td>
                        @foreach (range(1, 8) as $m)
                            @php($k = "c{$ci}.s{$si}.{$m}")
                            <td class="border border-gray-300 p-0 text-center">
                                <button type="button" @click="cycle('{{ $k }}')" :style="styleCase('{{ $k }}')" x-text="face('{{ $k }}')"
                                    class="w-full h-7 flex items-center justify-center text-sm leading-none {{ $peutModifier ? 'cursor-pointer hover:bg-slate-100' : 'cursor-default' }}"></button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>
