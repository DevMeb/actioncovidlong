/**
 * Génère, à partir de resources/brand/ : favicons, image de partage par défaut et
 * versions WebP des illustrations de marque (images de repli de l'accueil et de la 404).
 * Usage : npm run images (à relancer si un fichier de resources/brand/ change).
 */
import { copyFile, mkdir, writeFile } from 'node:fs/promises';
import sharp from 'sharp';
import pngToIco from 'png-to-ico';

const icone = 'resources/brand/logo-acl-icone.svg';
const logoComplet = 'resources/brand/logo-acl.svg';
const blanc = { r: 255, g: 255, b: 255, alpha: 1 };
const transparent = { r: 255, g: 255, b: 255, alpha: 0 };

// Icône carrée : le logo (plus large que haut) centré, avec une marge proportionnelle.
async function carre(taille, { fond = transparent, marge = 0 } = {}) {
    const interieur = Math.round(taille * (1 - 2 * marge));
    const logo = await sharp(icone, { density: 600 })
        .resize(interieur, interieur, { fit: 'contain', background: transparent })
        .png()
        .toBuffer();

    return sharp({ create: { width: taille, height: taille, channels: 4, background: fond } })
        .composite([{ input: logo, gravity: 'center' }])
        .png()
        .toBuffer();
}

await mkdir('public/images', { recursive: true });

await writeFile('public/favicon.ico', await pngToIco([await carre(16), await carre(32), await carre(48)]));
await copyFile(icone, 'public/favicon.svg');
await writeFile('public/apple-touch-icon.png', await carre(180, { fond: blanc, marge: 0.08 }));
await writeFile('public/icon-192.png', await carre(192, { fond: blanc, marge: 0.08 }));
await writeFile('public/icon-512.png', await carre(512, { fond: blanc, marge: 0.08 }));
await writeFile('public/icon-maskable-512.png', await carre(512, { fond: blanc, marge: 0.2 }));

// Image de partage par défaut (réseaux sociaux) : 1200 × 630, logo complet sur fond blanc.
const logoPartage = await sharp(logoComplet, { density: 600 })
    .resize(1000, 520, { fit: 'contain', background: blanc })
    .png()
    .toBuffer();
await sharp({ create: { width: 1200, height: 630, channels: 4, background: blanc } })
    .composite([{ input: logoPartage, gravity: 'center' }])
    .flatten({ background: blanc })
    .png({ compressionLevel: 9 })
    .toFile('public/images/partage-defaut.png');

// Illustrations de marque en WebP responsives (repli quand l'admin n'a pas choisi d'image).
for (const [source, nom, largeurs] of [
    ['resources/brand/logo-escargot.png', 'escargot', [480, 960]],
    ['resources/brand/mosaique-actions.png', 'mosaique-actions', [480, 960, 1600]],
]) {
    for (const largeur of largeurs) {
        await sharp(source).resize({ width: largeur }).webp({ quality: 80 }).toFile(`public/images/${nom}-${largeur}.webp`);
    }
}

console.log('Favicons, image de partage et illustrations générés.');
