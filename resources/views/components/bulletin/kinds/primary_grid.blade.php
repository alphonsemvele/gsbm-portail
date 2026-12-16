{{-- Grille à notes du primaire anglophone (une partie des compétences d'un niveau) --}}
@php
    $pref = $page['pref'];
    $niveau = $page['niveau'];
    $tous = collect(\App\Bulletins\ModeleBulletin::competencesPrimaire($page['rang'] ?? 0))->keyBy('code');
    $codes = $page['codes'];
    // Colonnes de notes : 3 mois + total par trimestre, puis annuel.
    $colonnes = ['1', '2', '3', 'T', '4', '5', '6', 'T', '6', '7', 'T', 'An'];
    $notes = ['C', 'B', 'A', 'A+'];
@endphp

<div class="flex justify-between items-baseline mb-2 text-sm">
    <div class="font-bold">{{ $niveau }}</div>
    <div>SCHOOL YEAR : <strong>{{ $annee }}</strong></div>
</div>
<div class="text-sm mb-3">CLASS TEACHER : <span class="font-bold text-base border-b border-gray-400">{{ $valeurs['enseignant'] ?? '' }}</span></div>

<div class="overflow-x-auto">
<table class="border-collapse text-[10px] w-full grille-impr grille-ang" style="min-width: 760px;">
    @foreach ($codes as $code)
        @php($comp = $tous[$code])
        <tbody class="align-middle">
            {{-- En-tête de la compétence --}}
            <tr class="bg-slate-100">
                <td class="border border-gray-400 p-1 font-bold text-center w-10" rowspan="{{ count($comp['sous']) + 3 }}">{{ $code }}</td>
                <td class="border border-gray-400 p-1 w-28" rowspan="{{ count($comp['sous']) + 3 }}">{{ $comp['nom'] }}</td>
                <td class="border border-gray-400 p-1 font-semibold">Term</td>
                <td class="border border-gray-400 p-1 text-center" colspan="4">First</td>
                <td class="border border-gray-400 p-1 text-center" colspan="4">Second</td>
                <td class="border border-gray-400 p-1 text-center" colspan="3">Third</td>
                <td class="border border-gray-400 p-1 text-center" rowspan="2">An<br>total</td>
                <td class="border border-gray-400 p-1 text-center" colspan="4">Annual appreciation</td>
            </tr>
            <tr class="bg-slate-50 text-center">
                <td class="border border-gray-400 p-1">Month</td>
                @foreach ($colonnes as $c)@if($c!=='An')<td class="border border-gray-400 p-1 w-8">{{ $c }}</td>@endif @endforeach
                @foreach ($notes as $n)<td class="border border-gray-400 p-1 w-6 font-semibold">{{ $n }}</td>@endforeach
            </tr>
            {{-- Sous-domaines : saisie des notes (MK) --}}
            @foreach ($comp['sous'] as $si => $sous)
                <tr>
                    <td class="border border-gray-400 p-1 whitespace-nowrap">{{ $sous }}</td>
                    @foreach ($colonnes as $ki => $c)
                        <td class="border border-gray-400 p-0">
                            <input type="text" x-model="grille['{{ $pref }}.{{ $code }}.{{ $si }}.k{{ $ki }}']" @input="touche()" :disabled="!peut" class="w-10 h-8 text-center border-0 bg-transparent p-0 text-[16px] font-semibold">
                        </td>
                    @endforeach
                    @if ($si === 0)
                        @foreach ($notes as $n)
                            <td class="border border-gray-400 p-0 text-center" rowspan="{{ count($comp['sous']) + 2 }}">
                                <button type="button" @click="if(peut){ grille['{{ $pref }}.{{ $code }}.app'] = '{{ $n }}'; touche(); }" :class="grille['{{ $pref }}.{{ $code }}.app']==='{{ $n }}' ? 'bg-indigo-600 text-white' : 'hover:bg-slate-100'" class="w-6 h-full flex items-center justify-center font-semibold">{{ $n }}</button>
                            </td>
                        @endforeach
                    @endif
                </tr>
            @endforeach
            {{-- Total & appréciation de la compétence --}}
            <tr>
                <td class="border border-gray-400 p-1 font-semibold">Total</td>
                @foreach ($colonnes as $ki => $c)
                    <td class="border border-gray-400 p-0"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.total.k{{ $ki }}']" @input="touche()" :disabled="!peut" class="w-10 h-8 text-center border-0 bg-transparent p-0 text-[16px] font-bold text-red-600"></td>
                @endforeach
            </tr>
            <tr>
                <td class="border border-gray-400 p-1 font-semibold">Appreciation</td>
                <td class="border border-gray-400 p-1" colspan="{{ count($colonnes) }}"></td>
            </tr>
        </tbody>
    @endforeach
    @if (! empty($page['dernier']))
        <tbody>
            <tr class="bg-slate-50">
                <td class="border border-gray-400 p-1 font-bold" colspan="2">General</td>
                <td class="border border-gray-400 p-1 text-red-600 font-bold text-[13px]" colspan="5">......... / {{ $page['total'] ?? 280 }}</td>
                <td class="border border-gray-400 p-1 font-bold">Average</td>
                <td class="border border-gray-400 p-1" colspan="3">...... / 20</td>
                <td class="border border-gray-400 p-1 font-bold" colspan="5">Appreciation</td>
            </tr>
        </tbody>
    @endif
</table>
</div>
<p class="mt-2 text-[10px] text-gray-500">MK : notes (marks). Cliquez C / B / A / A+ pour l'appréciation annuelle de chaque compétence.</p>
