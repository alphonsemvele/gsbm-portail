{{-- Rend une page du livret selon son type. Variables : $page, $type, $annee. --}}
@switch($page['kind'])
    @case('cover') @include('components.bulletin.kinds.cover') @break
    @case('identity') @include('components.bulletin.kinds.identity') @break
    @case('welcome') @include('components.bulletin.kinds.welcome') @break
    @case('note_visages') @include('components.bulletin.kinds.note_visages') @break
    @case('note_primary') @include('components.bulletin.kinds.note_primary') @break
    @case('grille_visages') @include('components.bulletin.kinds.grille_visages') @break
    @case('obs_trimestres') @include('components.bulletin.kinds.obs_trimestres') @break
    @case('primary_grid') @include('components.bulletin.kinds.primary_grid') @break
    @case('primary_summary') @include('components.bulletin.kinds.primary_summary') @break
    @case('primaire_fr_grid') @include('components.bulletin.kinds.primaire_fr_grid') @break
    @case('primaire_fr_recap') @include('components.bulletin.kinds.primaire_fr_recap') @break
    @case('carte') @include('components.bulletin.kinds.carte') @break
    @case('hymne_reglement') @include('components.bulletin.kinds.hymne_reglement') @break
    @case('back_cover') @include('components.bulletin.kinds.back_cover') @break
@endswitch
