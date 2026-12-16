// Génère et télécharge le bulletin en PDF, entièrement côté navigateur
// (aucune donnée envoyée ailleurs). Chaque feuille A4 est capturée telle
// qu'affichée puis placée sur une page PDF à la bonne orientation
// (paysage pour les grilles de notes, portrait pour le reste).
import { jsPDF } from 'jspdf';
import html2canvas from 'html2canvas';

async function construire(nom, onProgress) {
    const cont = document.querySelector('.impression-feuilles');
    if (!cont) return null;
    const feuilles = [...cont.querySelectorAll('.feuille-a4')];
    if (!feuilles.length) return null;

    // Active la mise en page « fit PDF » (grilles ramenées à la largeur de page).
    cont.classList.add('pour-pdf');
    // Laisse le navigateur refaire la mise en page avant la capture.
    await new Promise((r) => setTimeout(r, 60));

    let doc = null;
    try {
        for (let i = 0; i < feuilles.length; i++) {
            const el = feuilles[i];
            const paysage = el.classList.contains('feuille-large');

            const canvas = await html2canvas(el, {
                scale: 2,
                backgroundColor: '#ffffff',
                useCORS: true,
                logging: false,
                windowWidth: el.scrollWidth,
            });
            const img = canvas.toDataURL('image/jpeg', 0.92);

            const pw = paysage ? 297 : 210; // mm (A4)
            const ph = paysage ? 210 : 297;

            if (!doc) {
                doc = new jsPDF({ orientation: paysage ? 'landscape' : 'portrait', unit: 'mm', format: 'a4' });
            } else {
                doc.addPage('a4', paysage ? 'landscape' : 'portrait');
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
        cont.classList.remove('pour-pdf');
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
