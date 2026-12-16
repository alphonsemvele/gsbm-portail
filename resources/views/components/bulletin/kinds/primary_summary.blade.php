{{-- Synthèse d'un niveau du primaire : totaux, efforts, observations, décision --}}
@php($pref = $page['pref'])
@php($efforts = ['1A','1B','1C','2A','2B','3A','3B','4','5','6A1','6B'])

<div class="text-sm font-bold mb-3">{{ $page['niveau'] }} — Synthèse</div>

<div class="overflow-x-auto">
<table class="w-full border-collapse text-[10px] mb-4" style="min-width:640px;">
    <thead class="bg-slate-50">
        <tr>
            <th class="border border-gray-400 p-1">Term</th>
            <th class="border border-gray-400 p-1">General Total /280</th>
            <th class="border border-gray-400 p-1">Average /20</th>
            <th class="border border-gray-400 p-1">Appreciation</th>
            <th class="border border-gray-400 p-1">Rank</th>
            <th class="border border-gray-400 p-1">Conduct</th>
        </tr>
    </thead>
    <tbody>
        @foreach (['t1'=>'1ʳ','t2'=>'2ⁿᵈ','t3'=>'3ʳᵈ','an'=>'Annual'] as $tk => $tl)
            <tr>
                <td class="border border-gray-400 p-1 font-semibold">{{ $tl }}</td>
                @foreach (['total','moy','appr','rang','conduite'] as $col)
                    <td class="border border-gray-400 p-0"><input type="text" x-model="observations['{{ $pref }}.sum.{{ $tk }}_{{ $col }}']" @input="touche()" :disabled="!peut" class="w-full h-6 text-center border-0 bg-transparent text-[11px] {{ in_array($col, ['moy', 'rang']) ? 'font-bold text-red-600' : 'font-bold' }}"></td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</div>

@foreach (['t1'=>'(1ˢᵗ Term) efforts needed','t2'=>'(2ⁿᵈ Term) efforts needed','t3'=>'(3ʳᵈ Term) efforts needed'] as $tk => $tl)
    <div class="overflow-x-auto">
    <table class="w-full border-collapse text-[9px] mb-2" style="min-width:680px;">
        <tr class="bg-slate-50"><td class="border border-gray-400 p-1 font-semibold text-center" colspan="{{ count($efforts)+1 }}">{{ $tl }}</td></tr>
        <tr>
            <td class="border border-gray-400 p-1 font-semibold">Competences</td>
            @foreach ($efforts as $c)<td class="border border-gray-400 p-1 text-center font-semibold">{{ $c }}</td>@endforeach
        </tr>
        <tr>
            <td class="border border-gray-400 p-1">Tick</td>
            @foreach ($efforts as $c)
                <td class="border border-gray-400 p-0 text-center">
                    <button type="button" @click="if(peut){ grille['{{ $pref }}.eff.{{ $tk }}.{{ $c }}'] = grille['{{ $pref }}.eff.{{ $tk }}.{{ $c }}'] ? '' : '✓'; touche(); }" x-text="grille['{{ $pref }}.eff.{{ $tk }}.{{ $c }}'] || ''" class="w-full h-5 flex items-center justify-center text-emerald-600 font-bold cursor-pointer hover:bg-slate-100"></button>
                </td>
            @endforeach
        </tr>
    </table>
    </div>
@endforeach

<div class="mt-4 border border-gray-400">
    <div class="text-center font-bold text-xs py-1 border-b border-gray-400 bg-slate-50">GENERAL OBSERVATION</div>
    @foreach (['t1'=>'Observation 1ˢᵗ Term','t2'=>'Observation 2ⁿᵈ Term','t3'=>'Observation 3ʳᵈ Term'] as $tk => $tl)
        <div class="border-b border-gray-400 p-2">
            <div class="font-semibold text-[10px] mb-1">{{ $tl }}</div>
            <textarea rows="2" x-model="observations['{{ $pref }}.gobs.{{ $tk }}']" @input="touche()" :disabled="!peut" class="w-full border border-gray-200 rounded p-1 text-[10px] resize-none"></textarea>
            <div class="grid grid-cols-3 gap-2 mt-1 text-[9px] text-gray-500">
                <div>Teacher</div><div>Head teacher</div><div>Parents/guardian</div>
            </div>
        </div>
    @endforeach
    <div class="p-2">
        <div class="font-semibold text-[10px] mb-1">Annual decision</div>
        <textarea rows="2" x-model="observations['{{ $pref }}.decision']" @input="touche()" :disabled="!peut" class="w-full border border-gray-200 rounded p-1 text-[10px] resize-none"></textarea>
    </div>
</div>
