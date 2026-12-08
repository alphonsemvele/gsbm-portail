@props(['type' => 'maternelle'])

@php
    $fr = [
        'REPUBLIQUE DU CAMEROUN', 'Paix-Travail-Patrie',
        'MINISTÈRE DE L’ÉDUCATION DE BASE', 'DÉLÉGATION RÉGIONALE DU CENTRE',
        'GROUPE SCOLAIRE BILINGUE LA MAJESTUEUSE', 'Devise : Travail - Discipline - Succès',
    ];
    $en = [
        'REPUBLIC OF CAMEROON', 'Peace-Work-Fatherland',
        'MINISTRY OF BASIC EDUCATION', 'REGIONAL DELEGATION FOR CENTRE',
        'LA MAJESTUEUSE BILINGUAL NURSERY AND PRIMARY SCHOOL', 'Moho : Work - Discipline - Success',
    ];
    // L'anglophone met l'anglais à gauche ; le francophone, le français à gauche.
    [$gauche, $droite] = $type === 'anglophone' ? [$en, $fr] : [$fr, $en];
@endphp

<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center text-[10px] sm:text-[11px] leading-tight text-gray-700">
    <div>
        <div class="font-semibold">{{ $gauche[0] }}</div>
        <div class="italic">{{ $gauche[1] }}</div>
        <div class="mt-1">{{ $gauche[2] }}</div>
        <div>{{ $gauche[3] }}</div>
        <div class="mt-1 font-semibold">{{ $gauche[4] }}</div>
        <div class="italic">{{ $gauche[5] }}</div>
    </div>
    <div class="shrink-0">
        <img src="/images/logo.png" alt="GSBM" class="w-16 h-16 object-contain mx-auto" onerror="this.style.display='none'">
    </div>
    <div>
        <div class="font-semibold">{{ $droite[0] }}</div>
        <div class="italic">{{ $droite[1] }}</div>
        <div class="mt-1">{{ $droite[2] }}</div>
        <div>{{ $droite[3] }}</div>
        <div class="mt-1 font-semibold">{{ $droite[4] }}</div>
        <div class="italic">{{ $droite[5] }}</div>
    </div>
</div>
<div class="mt-3 border-t border-gray-200"></div>
