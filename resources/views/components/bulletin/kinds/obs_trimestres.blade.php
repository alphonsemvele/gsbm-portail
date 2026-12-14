{{-- Observations générales par trimestre --}}
@php($en = $page['langue'] === 'en')
@php($pref = $page['pref'])
<h2 class="text-center text-base font-bold text-gray-800 mb-4">{{ $en ? 'GENERAL OBSERVATIONS' : 'OBSERVATIONS GÉNÉRALES' }}</h2>

<div class="overflow-x-auto">
<table class="w-full border-collapse text-xs" style="min-width:520px;">
    <thead>
        <tr class="bg-slate-50">
            <th class="border border-gray-400 p-2 w-36">{{ $en ? 'TERMS' : 'CONDITIONS' }}</th>
            <th class="border border-gray-400 p-2">{{ $en ? 'TEACHER' : 'ENSEIGNANT' }}</th>
            <th class="border border-gray-400 p-2">{{ $en ? 'HEAD TEACHER' : 'DIRECTEUR' }}</th>
            <th class="border border-gray-400 p-2">PARENT</th>
        </tr>
    </thead>
    <tbody>
        @foreach (['t1' => ($en?'FIRST TERM':'PREMIER TRIMESTRE'), 't2' => ($en?'SECOND TERM':'DEUXIÈME TRIMESTRE'), 't3' => ($en?'THIRD TERM':'TROISIÈME TRIMESTRE')] as $tk => $tl)
            <tr>
                <td class="border border-gray-400 p-2 align-top w-40">
                    <div class="font-semibold mb-1">{{ $tl }}</div>
                    <textarea rows="2" x-model="observations['{{ $pref }}.{{ $tk }}_condition']" @input="touche()" :disabled="!peut" placeholder="{{ $en ? 'Acquired skills…' : 'Compétences acquises…' }}" class="w-full border border-gray-200 rounded resize-none bg-white/60 p-1 text-xs"></textarea>
                </td>
                @foreach (['enseignant', 'directeur', 'parent'] as $role)
                    <td class="border border-gray-400 p-0 align-top">
                        <textarea rows="4" x-model="observations['{{ $pref }}.{{ $tk }}_{{ $role }}']" @input="touche()" :disabled="!peut" class="w-full h-full p-1.5 border-0 resize-none bg-transparent text-xs"></textarea>
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
</div>

<div class="mt-4 border border-gray-400 p-2">
    <div class="font-semibold text-xs mb-1">{{ $en ? 'Remarks' : 'Remarques' }} :</div>
    <textarea rows="3" x-model="observations['{{ $pref }}.remarques']" @input="touche()" :disabled="!peut" class="w-full border-0 resize-none bg-transparent text-xs"></textarea>
</div>

<div class="mt-4 border border-gray-400 p-2">
    <div class="font-semibold text-xs mb-1">{{ $en ? 'Decision' : 'Décision' }} :</div>
    <textarea rows="2" x-model="observations['{{ $pref }}.decision']" @input="touche()" :disabled="!peut" placeholder="{{ $en ? 'Promoted to…' : 'Admis(e) en classe de…' }}" class="w-full border-0 resize-none bg-transparent text-xs"></textarea>
</div>

<div class="mt-4 grid grid-cols-2 gap-4">
    <div class="border border-gray-400 p-2">
        <div class="font-semibold text-xs mb-6">{{ $en ? 'Class teacher' : 'Enseignant' }}</div>
    </div>
    <div class="border border-gray-400 p-2">
        <div class="font-semibold text-xs mb-6">{{ $en ? 'Head Teacher / Parent' : 'Directeur / Parent' }}</div>
    </div>
</div>
