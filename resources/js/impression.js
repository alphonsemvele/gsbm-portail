// Génère et télécharge le bulletin en PDF, entièrement côté navigateur
// (aucune donnée envoyée ailleurs). Chaque feuille A4 est capturée telle
// qu'affichée puis placée sur une page PDF à la bonne orientation
// (paysage pour les grilles de notes, portrait pour le reste).
import { jsPDF } from 'jspdf';
import html2canvas from 'html2canvas';

// Largeur réelle (px) d'une feuille A4 portrait @96dpi (tout est en portrait).
function largeurFeuille() {
    return 794;
}

// Ajuste l'AFFICHAGE : chaque feuille est réduite (zoom) pour tenir dans la
// largeur disponible — sinon les grilles paysage débordent à droite à l'écran.
// Le PDF, lui, est toujours capturé à taille réelle (voir construire()).
function ajusterApercu() {
    const cont = document.querySelector('.impression-feuilles');
    if (!cont) return;
    const dispo = cont.clientWidth || window.innerWidth;
    cont.querySelectorAll('.feuille-a4').forEach((el) => {
        const z = Math.min(1, (dispo - 4) / largeurFeuille());
        el.style.zoom = z < 1 ? String(z) : '';
    });
}
window.ajusterApercu = ajusterApercu;
window.addEventListener('DOMContentLoaded', ajusterApercu);
window.addEventListener('load', ajusterApercu);
window.addEventListener('resize', ajusterApercu);

// html2canvas rend mal les <input>/<textarea> (texte rogné) et les textes serrés.
// Dans la COPIE capturée (onclone), on remplace les champs par du texte simple et
// on aère les cellules. L'aperçu réel affiché à l'écran n'est pas modifié.
function preparerCapture(doc) {
    const win = doc.defaultView || window;
    doc.querySelectorAll('.impression-feuilles input, .impression-feuilles textarea').forEach((el) => {
        const cs = win.getComputedStyle(el);
        const abs = cs.position === 'absolute';
        const span = doc.createElement('span');
        span.textContent = el.value || '';
        span.setAttribute('style', el.getAttribute('style') || '');
        if (abs) span.style.position = 'absolute';
        span.style.display = abs ? 'block' : 'inline-block';
        span.style.boxSizing = 'border-box';
        if (!abs) span.style.width = '100%';
        span.style.textAlign = cs.textAlign || 'center';
        span.style.fontSize = cs.fontSize;
        span.style.fontWeight = cs.fontWeight;
        span.style.fontFamily = cs.fontFamily;
        span.style.color = cs.color;
        span.style.lineHeight = '1.4';
        span.style.whiteSpace = el.tagName === 'TEXTAREA' ? 'pre-wrap' : 'nowrap';
        span.style.overflow = 'visible';
        el.replaceWith(span);
    });
    doc.querySelectorAll('.impression-feuilles .grille-impr td, .impression-feuilles .grille-impr th').forEach((el) => {
        el.style.lineHeight = '1.5';
        el.style.overflow = 'visible';
        el.style.paddingTop = '1px';
        el.style.paddingBottom = '1px';
    });
    doc.querySelectorAll('.impression-feuilles .champ-fixe').forEach((el) => {
        el.style.overflow = 'visible';
        el.style.lineHeight = '1.3';
    });
}

async function construire(nom, onProgress) {
    const cont = document.querySelector('.impression-feuilles');
    if (!cont) return null;
    const feuilles = [...cont.querySelectorAll('.feuille-a4')];
    if (!feuilles.length) return null;

    // La page est déjà affichée dans la mise en page « pour-pdf » : ce qu'on voit
    // à l'écran est exactement ce qui est capturé ici (WYSIWYG).
    cont.classList.add('pour-pdf');
    // Capture à TAILLE RÉELLE (sans le zoom d'aperçu) pour une bonne résolution.
    feuilles.forEach((el) => { el.style.zoom = ''; });
    await new Promise((r) => setTimeout(r, 60));

    let doc = null;
    try {
        for (let i = 0; i < feuilles.length; i++) {
            const el = feuilles[i];

            const canvas = await html2canvas(el, {
                scale: 2,
                backgroundColor: '#ffffff',
                useCORS: true,
                logging: false,
                windowWidth: el.scrollWidth,
                onclone: preparerCapture,
            });
            const img = canvas.toDataURL('image/jpeg', 0.92);

            const pw = 210; // mm (A4 portrait)
            const ph = 297;

            if (!doc) {
                doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
            } else {
                doc.addPage('a4', 'portrait');
            }

            // Ajuste l'image à la page en conservant les proportions.
            let w = pw;
            let h = (pw * canvas.height) / canvas.width;
            if (h > ph) {
                h = ph;
                w = (ph * canvas.width) / canvas.height;
            }
            doc.addImage(img, 'JPEG', (pw - w) / 2, (ph - h) / 2, w, h);

            if (onProgress) onProgress(i + 1, feuilles.length);
        }
    } finally {
        // Rétablit le zoom d'aperçu (pour que l'écran reste ajusté après coup).
        ajusterApercu();
    }
    return doc;
}

function nomFichier(nom) {
    const propre = (nom || 'bulletin').replace(/[\\/:*?"<>|]+/g, ' ').trim();
    return `Bulletin - ${propre}.pdf`;
}

// Téléchargement réel (déclenche l'enregistrement du fichier).
window.telechargerBulletinPdf = async function (nom, onProgress) {
    const doc = await construire(nom, onProgress);
    if (!doc) throw new Error('Rien à imprimer');
    doc.save(nomFichier(nom));
};

// Variante de test : renvoie le PDF en data URI sans le télécharger.
window.__genererBulletinPdfTest = async function (nom) {
    const doc = await construire(nom, null);
    return doc ? doc.output('datauristring') : '';
};
