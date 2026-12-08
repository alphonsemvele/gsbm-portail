{{-- Note explicative + légende des visages --}}
@php($en = $page['langue'] === 'en')
<h2 class="text-center text-xl font-bold text-gray-800 mb-4">{{ $en ? 'Dear parents' : 'Chers parents' }}</h2>
<p class="text-sm text-gray-700 leading-relaxed">
    {{ $en
        ? 'This report booklet is a follow-up tool intended to measure the child’s level of acquisition in relation to the national core skills. The faces below show the level of competence development of the child.'
        : 'Ce livret de rapport est un outil de suivi destiné à mesurer le niveau d’acquisition de l’enfant par rapport aux compétences fondamentales nationales. Les visages ci-dessous indiquent le niveau de développement des compétences de l’enfant.' }}
</p>
<div class="mt-6 space-y-3">
    @foreach (\App\Bulletins\ModeleBulletin::APPRECIATIONS as $code => $a)
        <div class="flex items-center gap-3 text-sm">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full text-white text-base" style="background: {{ $a[2] }}">{{ $code === 'SA' ? '☺' : ($code === 'SPA' ? '😐' : '☹') }}</span>
            <span><strong>{{ $a[0] }}</strong> — {{ $en ? ($code==='SA'?'the skill has been acquired':($code==='SPA'?'the skill is in the process of acquisition':'the skill has not been acquired')) : $a[1] }}</span>
        </div>
    @endforeach
</div>
<p class="mt-6 text-sm text-gray-600 italic">
    {{ $en ? 'Skills to be developed: communicate in the two official languages and a national one; basic notions in mathematics, science and technology; social and citizenship values; autonomy and initiative; ICT; physical, sports and artistic activities.'
        : 'Compétences à développer : communiquer dans les deux langues officielles et une langue nationale ; notions de base en mathématiques, sciences et technologie ; valeurs sociales et citoyennes ; autonomie et initiative ; TIC ; activités physiques, sportives et artistiques.' }}
</p>
