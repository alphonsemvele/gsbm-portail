{{-- Rendu statique (lecture seule) des feuilles d'un bulletin pour impression.
     Variables attendues : $pages, $type, $annee, $valeurs, $grille, $observations, $identite.
     Les champs réutilisent les mêmes composants que l'éditeur ; « peut:false » les
     rend désactivés (ils affichent leur valeur sans être modifiables), set()/touche()
     sont neutralisés. Aucun Livewire : tout est figé côté Alpine. --}}
<div
    x-data="{
        grille: @js((object) $grille),
        observations: @js((object) $observations),
        identite: @js((object) $identite),
        peut: false,
        set() {},
        touche() {},
    }"
    class="impression-feuilles pour-pdf flex flex-col items-center gap-5 py-6"
>
    @foreach ($pages as $i => $page)
        @php($large = in_array($page['kind'] ?? '', ['primaire_fr_grid', 'primary_grid', 'grille_visages'], true))
        <div class="feuille-a4 {{ $large ? 'feuille-large' : '' }}">
            @if (isset($page['img']))
                <img src="/bulletins/{{ $page['img'] }}" alt="Page {{ $i + 1 }}" class="feuille-img select-none" draggable="false">
                @foreach ($page['champs'] ?? [] as $c)
                    @if ($c['t'] === 'fixe')
                        <div class="champ-fixe" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;text-align:{{ $c['align'] }};font-size:calc({{ $c['taille'] }} * 1.55cqw);">{{ $valeurs[$c['cle']] ?? '' }}</div>
                    @elseif ($c['t'] === 'saisie')
                        @php($mdl = ($c['cible'] === 'identite' ? 'identite' : 'observations')."['".$c['cle']."']")
                        @if (($c['h'] ?? 0) > 0)
                            <textarea x-model="{{ $mdl }}" disabled class="champ-zone" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;height:{{ $c['h'] }}%;"></textarea>
                        @else
                            <input type="text" x-model="{{ $mdl }}" disabled class="champ-saisie" style="left:{{ $c['x'] }}%;top:{{ $c['y'] }}%;width:{{ $c['w'] }}%;">
                        @endif
                    @endif
                @endforeach
            @else
                <div class="feuille-contenu">
                    @include('components.bulletin.page', ['page' => $page, 'type' => $type, 'annee' => $annee, 'valeurs' => $valeurs])
                </div>
            @endif
        </div>
    @endforeach
</div>

<style>
    .feuille-a4 { position: relative; width: 794px; max-width: 100%; background: #fff; box-shadow: 0 1px 10px rgba(0,0,0,.18); container-type: inline-size; }
    .feuille-img { display: block; width: 100%; height: auto; }
    .feuille-contenu { padding: 22px 26px; }
    @media (max-width: 640px) { .feuille-contenu { padding: 12px 9px; } }
    .champ-fixe { position: absolute; transform: translateY(-50%); font-weight: 600; color: #111; line-height: 1; overflow: hidden; white-space: nowrap; pointer-events: none; }
    .champ-saisie { position: absolute; transform: translateY(-50%); height: 1.7em; background: transparent; border: 0; font-size: 1.45cqw; padding: 0 2px; color: #111; }
    .champ-zone { position: absolute; background: transparent; border: 0; resize: none; font-size: 1.35cqw; line-height: 1.25; padding: 2px 4px; color: #111; overflow: hidden; }
    /* Les champs désactivés doivent rester nets et noirs à l'impression. */
    input:disabled, textarea:disabled { opacity: 1; -webkit-text-fill-color: currentColor; }
    /* Grille à visages */
    .gv { border-collapse: collapse; width: 100%; table-layout: fixed; }
    .gv td, .gv th { border: 0.5px solid #555; padding: 0; }
    .gv .lbl { padding: 1px 3px; font-size: 7.5px; line-height: 1.05; }
    .gv .cel { height: 15px; }
    .gv .vwrap { display: flex; align-items: center; justify-content: space-around; height: 100%; }
    .gv .vis { width: 13px; height: 13px; flex: 0 0 auto; color: #cfcfcf; border-radius: 50%; }
    .gv .vis.on-SA { color: #16a34a; }
    .gv .vis.on-SPA { color: #ca8a04; }
    .gv .vis.on-SNA { color: #dc2626; }
    .gv .fsvg { width: 100%; height: 100%; display: block; }
    .gv .fsvg .face { stroke: currentColor; stroke-width: 1.4; fill: #fff; }
    .gv .fsvg path { stroke: currentColor; stroke-width: 1.4; fill: none; stroke-linecap: round; }
    .gv .fsvg .eye { fill: currentColor; stroke: none; }
    .gv .vis.on-SA .face, .gv .vis.on-SPA .face, .gv .vis.on-SNA .face { fill: currentColor; }
    .gv .vis.on-SA .eye, .gv .vis.on-SPA .eye, .gv .vis.on-SNA .eye { fill: #fff; }
    .gv .vis.on-SA path, .gv .vis.on-SPA path, .gv .vis.on-SNA path { stroke: #fff; }

    /* Mise en page utilisée au moment de générer le PDF téléchargeable (html2canvas).
       Reproduit les règles d'impression : grilles ramenées à la largeur de page,
       les feuilles de grilles en largeur paysage. */
    .pour-pdf .feuille-a4 { box-shadow: none; margin: 0; }
    .pour-pdf .feuille-a4:not(.feuille-large) { width: 794px; }
    .pour-pdf .feuille-large { width: 1123px; }
    .pour-pdf .feuille-contenu { padding: 8px 10px; }
    .pour-pdf .feuille-contenu .overflow-x-auto { overflow: visible; }
    .pour-pdf .feuille-contenu table.grille-impr, .pour-pdf .feuille-contenu table.gv { table-layout: fixed; width: 100%; min-width: 0; }
    .pour-pdf .feuille-contenu table.grille-impr input { width: 100%; font-size: 10px; height: auto; box-sizing: border-box; }
    .pour-pdf .feuille-contenu table.grille-impr textarea { width: 100%; font-size: 9px; box-sizing: border-box; }
    .pour-pdf .feuille-contenu table.grille-fr tr:first-child td:first-child { width: 15%; }
    .pour-pdf .feuille-contenu table.grille-fr tr:first-child td:nth-child(2) { width: 11%; }
    .pour-pdf .feuille-contenu table.grille-ang tr:first-child td:first-child { width: 4%; }
    .pour-pdf .feuille-contenu table.grille-ang tr:first-child td:nth-child(2) { width: 15%; }
    .pour-pdf .feuille-contenu table.grille-ang tr:first-child td:nth-child(3) { width: 9%; }

    @media print {
        @page { size: A4 portrait; margin: 6mm; }
        /* Les pages de grilles (16 colonnes de notes) sont imprimées en paysage. */
        @page paysage { size: A4 landscape; margin: 6mm; }
        html, body { background: #fff !important; }
        .no-print { display: none !important; }
        .impression-feuilles { gap: 0 !important; padding: 0 !important; }
        .feuille-a4 { box-shadow: none !important; width: 100% !important; page-break-after: always; break-after: page; }
        .feuille-a4:last-child { page-break-after: auto; break-after: auto; }
        .feuille-large { page: paysage; }

        /* Les grilles de notes sont larges (défilement horizontal à l'écran).
           À l'impression on les force à tenir dans la largeur A4 : disposition
           fixe à 100 %, colonnes de gauche (nom de compétence / libellé) larges,
           colonnes de notes réparties sur le reste. Police de saisie compacte. */
        .feuille-contenu { padding: 8px 10px !important; }
        .feuille-contenu .overflow-x-auto { overflow: visible !important; }
        .feuille-contenu table.grille-impr, .feuille-contenu table.gv {
            table-layout: fixed; width: 100% !important; min-width: 0 !important;
        }
        .feuille-contenu table.grille-impr input { width: 100% !important; font-size: 10px !important; height: auto !important; box-sizing: border-box; }
        .feuille-contenu table.grille-impr textarea { width: 100% !important; font-size: 9px !important; box-sizing: border-box; }
        /* Francophone : nom de compétence (col 1) + libellé de ligne (col 2). */
        .feuille-contenu table.grille-fr tr:first-child td:first-child { width: 15%; }
        .feuille-contenu table.grille-fr tr:first-child td:nth-child(2) { width: 11%; }
        /* Anglophone : code (col 1) + nom (col 2) + libellé ligne « Term/Oral… » (col 3). */
        .feuille-contenu table.grille-ang tr:first-child td:first-child { width: 4%; }
        .feuille-contenu table.grille-ang tr:first-child td:nth-child(2) { width: 15%; }
        .feuille-contenu table.grille-ang tr:first-child td:nth-child(3) { width: 9%; }
        /* Éviter de couper une compétence en plein milieu entre deux pages. */
        .feuille-contenu tbody { break-inside: avoid; page-break-inside: avoid; }
    }
</style>
