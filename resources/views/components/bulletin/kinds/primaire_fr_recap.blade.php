{{-- Récapitulatifs + Appréciations du primaire francophone — remplissable --}}
@php($pref = $page['pref'])
@php($ua = range(1, 8))

<div class="text-xs font-bold mb-2">{{ $page['niveau'] }} — Récapitulatifs</div>

<div class="overflow-x-auto">
<table class="w-full border-collapse text-[9px] mb-4 [&_td]:border [&_td]:border-gray-500 [&_th]:border [&_th]:border-gray-500" style="min-width:640px;">
    <tr class="bg-slate-50 text-center">
        <td class="p-1">Trimestre</td>
        <td class="p-1" colspan="3">Premier</td>
        <td class="p-1" colspan="3">Deuxième</td>
        <td class="p-1" colspan="2">Troisième</td>
    </tr>
    <tr class="text-center font-semibold">
        <td class="p-1">UA</td>
        @foreach ($ua as $u)<td class="p-1">UA{{ $u }}</td>@endforeach
    </tr>
    @foreach (['moy' => 'Moyenne', 'rang' => 'Rang', 'cote' => 'Cote'] as $k => $lib)
        <tr>
            <td class="p-1 font-medium">{{ $lib }}</td>
            @foreach ($ua as $u)<td class="p-0"><input type="text" x-model="grille['{{ $pref }}.recap.{{ $k }}.u{{ $u }}']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] {{ $k === 'cote' ? 'font-bold' : 'font-bold text-red-600' }}"></td>@endforeach
        </tr>
    @endforeach
    @foreach (['moyt' => 'Moyenne trimestrielle /20', 'rangt' => 'Rang trimestriel', 'moygen' => 'Moyenne Générale de la classe'] as $k => $lib)
        <tr>
            <td class="p-1 font-medium">{{ $lib }}</td>
            <td class="p-0" colspan="3"><input type="text" x-model="grille['{{ $pref }}.recap.{{ $k }}.1']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] font-bold text-red-600"></td>
            <td class="p-0" colspan="3"><input type="text" x-model="grille['{{ $pref }}.recap.{{ $k }}.2']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] font-bold text-red-600"></td>
            <td class="p-0" colspan="2"><input type="text" x-model="grille['{{ $pref }}.recap.{{ $k }}.3']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] font-bold text-red-600"></td>
        </tr>
    @endforeach
</table>
</div>

<div class="text-xs font-bold mb-2 text-center">Appréciations</div>
<div class="overflow-x-auto">
<table class="w-full border-collapse text-[9px] [&_td]:border [&_td]:border-gray-500 [&_th]:border [&_th]:border-gray-500" style="min-width:480px;">
    <tr class="bg-slate-50 text-center font-semibold">
        <td class="p-1 w-28"></td><td class="p-1">1ᵉʳ Trimestre</td><td class="p-1">2ᵉ Trimestre</td><td class="p-1">3ᵉ Trimestre</td>
    </tr>
    @foreach (['titulaire' => 'Titulaire', 'directeur' => 'Directeur', 'parent' => 'Parent'] as $k => $lib)
        <tr>
            <td class="p-1 font-medium align-top">{{ $lib }}</td>
            @foreach ([1,2,3] as $t)<td class="p-0 align-top"><textarea rows="2" x-model="observations['{{ $pref }}.app.t{{ $t }}.{{ $k }}']" @input="touche()" :disabled="!peut" class="w-full border-0 resize-none bg-transparent text-[9px] p-1"></textarea></td>@endforeach
        </tr>
    @endforeach
    <tr>
        <td class="p-1 font-medium">Moyenne annuelle /20</td>
        <td class="p-0" colspan="3"><input type="text" x-model="grille['{{ $pref }}.recap.moyan']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] font-bold text-red-600"></td>
    </tr>
    <tr>
        <td class="p-1 font-medium">Rang</td>
        <td class="p-0" colspan="3"><input type="text" x-model="grille['{{ $pref }}.recap.rangan']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] font-bold text-red-600"></td>
    </tr>
    <tr>
        <td class="p-1 font-medium">Décision du conseil de classe</td>
        <td class="p-0" colspan="3"><textarea rows="2" x-model="observations['{{ $pref }}.decision']" @input="touche()" :disabled="!peut" class="w-full border-0 resize-none bg-transparent text-[9px] p-1"></textarea></td>
    </tr>
</table>
</div>
