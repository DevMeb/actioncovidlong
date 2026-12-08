/**
 * Prépare dans public/ les fichiers de marque tirés de resources/brand/ (voir LOGO.md) :
 * favicons et image de partage fournis tels quels, logo du sceau pour les données
 * structurées, versions WebP des illustrations (images de repli de l'accueil et de la 404).
 * Usage : npm run images (à relancer si un fichier de resources/brand/ change).
 */
import { copyFile, mkdir } from 'node:fs/promises';
import sharp from 'sharp';

await mkdir('public/images', { recursive: true });

// Favicons fournis avec le logo (le manifeste public/site.webmanifest les référence).
for (const fichier of ['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png']) {
    await copyFile(`resources/brand/favicon/${fichier}`, `public/${fichier}`);
}

// Image de partage par défaut (Open Graph, 1200 × 630) et sceau (logo des données structurées).
await copyFile('resources/brand/og-image.png', 'public/images/og-image.png');
await copyFile('resources/brand/logo-acl-sceau.png', 'public/images/logo-acl-sceau.png');

// Illustrations en WebP responsives (repli quand l'admin n'a pas choisi d'image).
for (const [source, nom, largeurs] of [
    ['resources/brand/logo-escargot.png', 'escargot', [480, 960]],
    ['resources/brand/mosaique-actions.png', 'mosaique-actions', [480, 960, 1600]],
]) {
    for (const largeur of largeurs) {
        await sharp(source).resize({ width: largeur }).webp({ quality: 80 }).toFile(`public/images/${nom}-${largeur}.webp`);
    }
}

console.log('Favicons, image de partage, sceau et illustrations prêts dans public/.');
