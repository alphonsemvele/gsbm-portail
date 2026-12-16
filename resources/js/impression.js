// Téléchargement du bulletin en PDF — par le moteur du navigateur lui-même
// (celui qui affiche l'aperçu), donc le PDF est RIGOUREUSEMENT identique à
// l'aperçu, sur n'importe quel navigateur. L'enregistrement en PDF se fait via
// la boîte « Destination : Enregistrer au format PDF ».

// Largeur réelle (px) d'une feuille A4 portrait @96dpi.
function largeurFeuille() {
    return 794;
}

// Ajuste l'AFFICHAGE : chaque feuille est réduite (zoom) pour tenir dans la
// largeur de l'écran (sinon les grilles débordent à droite sur petit écran).
// Ce zoom n'est QUE pour l'aperçu ; il est annulé à l'impression (voir @media
// print dans feuilles.blade.php et retirerZoom()).
function ajusterApercu() {
    const cont = document.querySelector('.impression-feuilles');
    if (!cont) return;
    const dispo = cont.clientWidth || window.innerWidth;
    cont.querySelectorAll('.feuille-a4').forEach((el) => {
        const z = Math.min(1, (dispo - 4) / largeurFeuille());
        el.style.zoom = z < 1 ? String(z) : '';
    });
}

function retirerZoom() {
    document.querySelectorAll('.impression-feuilles .feuille-a4').forEach((el) => {
        el.style.zoom = '';
    });
}

window.ajusterApercu = ajusterApercu;
window.addEventListener('DOMContentLoaded', ajusterApercu);
window.addEventListener('load', ajusterApercu);
window.addEventListener('resize', ajusterApercu);
// Au cas où l'utilisateur lance l'impression au clavier (Ctrl+P).
window.addEventListener('beforeprint', retirerZoom);
window.addEventListener('afterprint', ajusterApercu);

// Lance l'enregistrement en PDF via le moteur du navigateur.
window.telechargerBulletinPdf = function () {
    retirerZoom();
    // Laisse le navigateur refaire la mise en page à taille réelle avant d'imprimer.
    setTimeout(() => window.print(), 60);
};
