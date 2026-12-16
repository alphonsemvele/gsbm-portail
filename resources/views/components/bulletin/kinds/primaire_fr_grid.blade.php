{{-- Grille à NOTES du primaire francophone (Notes/Cote par UA1-UA8) — native, remplissable --}}
@php
    $pref = $page['pref'];
    $niveau = $page['niveau'];
    $codes = $page['codes'];
    $tous = collect(\App\Bulletins\ModeleBulletin::competencesPrimaireFr($page['rang'] ?? 0))->keyBy('code');
    $ua = range(1, 8); // UA1..UA8
@endphp

<div class="text-xs mb-2">
    <span class="font-bold">{{ $niveau }}</span>
    &nbsp;·&nbsp; École : <span class="font-semibold">{{ $valeurs['ecole'] ?? '' }}</span>
    &nbsp;·&nbsp; Année : <span class="font-semibold">{{ $valeurs['annee'] ?? '' }}</span>
</div>
<div class="text-sm mb-2">Nom de l'enseignant : <span class="font-bold text-base">{{ $valeurs['enseignant'] ?? '' }}</span></div>

<div class="overflow-x-auto">
<table class="border-collapse text-[10px] grille-impr grille-fr" style="min-width:720px;width:100%;">
    @foreach ($codes as $code)
        @php($comp = $tous[$code])
        @php($nl = count($comp['lignes']))
        <tbody class="[&_td]:border [&_td]:border-gray-500 [&_th]:border [&_th]:border-gray-500 align-middle">
            {{-- En-tête compétence --}}
            <tr class="bg-slate-100 text-center">
                <td class="p-1 font-bold w-28" rowspan="{{ $nl + 4 }}">{{ $code }} — {{ $comp['nom'] }}</td>
                <td class="p-1 font-semibold">Trimestre</td>
                <td class="p-1" colspan="6">Premier</td>
                <td class="p-1" colspan="6">Deuxième</td>
                <td class="p-1" colspan="4">Troisième</td>
            </tr>
            <tr class="text-center">
                <td class="p-1">Unité d'app.</td>
                @foreach ($ua as $u)<td class="p-1" colspan="2">UA{{ $u }}</td>@endforeach
            </tr>
            <tr class="text-center bg-slate-50">
                <td class="p-1">Évaluation</td>
                @foreach ($ua as $u)<td class="p-0.5 w-6">Notes</td><td class="p-0.5 w-6">Cote</td>@endforeach
            </tr>
            {{-- Lignes d'évaluation (Orale / Écrite / Pratique / Savoir-être) --}}
            @foreach ($comp['lignes'] as $li => $ligne)
                <tr>
                    <td class="p-1 whitespace-nowrap">{{ $ligne }}</td>
                    @foreach ($ua as $u)
                        <td class="p-0"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.l{{ $li }}.u{{ $u }}.n']" @input="touche()" :disabled="!peut" class="w-9 h-8 text-center border-0 bg-transparent p-0 text-[15px] font-semibold"></td>
                        <td class="p-0"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.l{{ $li }}.u{{ $u }}.c']" @input="touche()" :disabled="!peut" class="w-9 h-8 text-center border-0 bg-transparent p-0 text-[15px]"></td>
                    @endforeach
                </tr>
            @endforeach
            <tr class="font-semibold">
                <td class="p-1">TOTAL</td>
                @foreach ($ua as $u)
                    <td class="p-0"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.tot.u{{ $u }}.n']" @input="touche()" :disabled="!peut" class="w-9 h-8 text-center border-0 bg-transparent p-0 text-[15px] font-bold text-red-600"></td>
                    <td class="p-0"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.tot.u{{ $u }}.c']" @input="touche()" :disabled="!peut" class="w-9 h-8 text-center border-0 bg-transparent p-0 text-[15px] font-bold text-red-600"></td>
                @endforeach
            </tr>
            <tr class="font-semibold">
                <td class="p-1">COTE</td>
                @foreach ($ua as $u)<td class="p-0" colspan="2"><input type="text" x-model="grille['{{ $pref }}.{{ $code }}.cote.u{{ $u }}']" @input="touche()" :disabled="!peut" class="w-full h-8 text-center border-0 bg-transparent p-0 text-[15px] font-semibold"></td>@endforeach
            </tr>
        </tbody>
        <tbody><tr><td colspan="15" class="h-1 border-0"></td></tr></tbody>
    @endforeach
</table>
</div>
<p class="mt-2 text-[9px] text-gray-500">Saisissez les <b>Notes</b> et la <b>Cote</b> (C / B / A / A+) de chaque UA. C : 0-10 · B : 11-14 · A : 15-17 · A+ : 18-20.</p>
