// Audit SEO / accessibilité / performance (étape 6) : Lighthouse + axe-core + contrôles clavier et zoom.
import fs from 'node:fs';
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';

// BASE : adresse auditée (pile locale sur sites_network, ou https://covidlong.devmeb.com).
const BASE = process.env.BASE || 'http://acl_web';
const PAGES = ['/', '/l-association', '/comprendre-le-covid-long', '/droits-et-enjeux-sociaux', '/articles/demonstration-plaidoyer', '/actualites-et-ressources', '/contact', '/mentions-legales', '/page-inexistante'];
const axeSource = fs.readFileSync('/audit/node_modules/axe-core/axe.min.js', 'utf8');
const resultats = { lighthouse: {}, axe: {}, clavier: {}, reflow: {} };

const navigateur = await puppeteer.launch({
    executablePath: process.env.CHROME_PATH,
    args: ['--no-sandbox', '--headless=new', '--disable-gpu', '--remote-debugging-port=9222'],
});
const port = 9222;

// 1. Lighthouse, mobile et desktop
for (const chemin of PAGES.filter((p) => p !== '/page-inexistante')) {
    for (const [mode, config] of [['mobile', undefined], ['desktop', desktopConfig]]) {
        const { lhr } = await lighthouse(BASE + chemin, { port, output: 'json', logLevel: 'error' }, config);
        const scores = Object.fromEntries(Object.entries(lhr.categories).map(([k, c]) => [k, Math.round(c.score * 100)]));
        const echecs = Object.values(lhr.audits)
            .filter((a) => a.score !== null && a.score < 0.9 && a.scoreDisplayMode !== 'informative' && a.scoreDisplayMode !== 'notApplicable' && a.scoreDisplayMode !== 'manual')
            .map((a) => `${a.id} (${a.displayValue || a.score})`);
        const details = Object.fromEntries(['cache-insight', 'image-delivery-insight', 'lcp-discovery-insight', 'network-dependency-tree-insight', 'render-blocking-insight']
            .filter((id) => lhr.audits[id] && lhr.audits[id].score !== null && lhr.audits[id].score < 0.9)
            .map((id) => [id, (lhr.audits[id].details?.items || []).slice(0, 5).map((i) => ({ url: i.url, taille: i.totalBytes || i.wastedBytes, cache: i.cacheLifetimeMs, gain: i.wastedBytes }))]));
        resultats.lighthouse[`${chemin} [${mode}]`] = { scores, echecs, details, lcp: lhr.audits['largest-contentful-paint']?.displayValue, cls: lhr.audits['cumulative-layout-shift']?.displayValue };
        process.stdout.write('.');
    }
}

const page = await navigateur.newPage();

for (const chemin of PAGES) {
    // 2. axe-core, toutes les règles WCAG 2.0/2.1 A et AA
    await page.setViewport({ width: 1280, height: 900 });
    await page.goto(BASE + chemin, { waitUntil: 'networkidle0' });
    await page.evaluate(axeSource);
    const axe = await page.evaluate(async () => {
        const r = await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] });
        return r.violations.map((v) => ({ id: v.id, impact: v.impact, aide: v.help, noeuds: v.nodes.slice(0, 3).map((n) => n.target.join(' ')) }));
    });
    resultats.axe[chemin] = axe;

    // 3. Reflow : 320 px (WCAG 1.4.10) et zoom 200 % d'un écran de 1280 px (= 640 px CSS)
    resultats.reflow[chemin] = {};
    for (const largeur of [320, 640]) {
        await page.setViewport({ width: largeur, height: 800 });
        await page.goto(BASE + chemin, { waitUntil: 'networkidle0' });
        resultats.reflow[chemin][largeur] = await page.evaluate(() => {
            const debord = document.documentElement.scrollWidth - document.documentElement.clientWidth;
            const fautifs = debord > 0 ? [...document.querySelectorAll('body *')].filter((e) => e.getBoundingClientRect().right > document.documentElement.clientWidth + 1).slice(0, 4).map((e) => e.tagName.toLowerCase() + (e.className && typeof e.className === 'string' ? '.' + e.className.split(' ').slice(0, 2).join('.') : '')) : [];
            return { debord, fautifs };
        });
    }

    // 4. Clavier : chaque élément atteint au Tab a un focus visible
    await page.setViewport({ width: 1280, height: 900 });
    await page.goto(BASE + chemin, { waitUntil: 'networkidle0' });
    const sansFocusVisible = [];
    let premier = null;
    for (let i = 0; i < 80; i++) {
        await page.keyboard.press('Tab');
        const info = await page.evaluate(() => {
            const e = document.activeElement;
            if (!e || e === document.body) return null;
            const s = getComputedStyle(e);
            const visible = (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none';
            const r = e.getBoundingClientRect();
            return { nom: (e.tagName + ' ' + (e.textContent || e.getAttribute('aria-label') || '').trim().slice(0, 40)).trim(), visible, taille: r.width > 0 && r.height > 0 };
        });
        if (!info) break;
        if (i === 0) premier = info.nom;
        if (!info.visible && info.taille) sansFocusVisible.push(info.nom);
    }
    resultats.clavier[chemin] = { premierElement: premier, sansFocusVisible: [...new Set(sansFocusVisible)] };
}

// 5. Menu burger au clavier (390 px) : ouverture, sous-menu, fermeture par Échap
await page.setViewport({ width: 390, height: 844 });
await page.goto(BASE + '/', { waitUntil: 'networkidle0' });
const menu = {};
await page.focus('button[aria-controls="menu-principal"]');
menu.cacheAvant = await page.$eval('#menu-principal', (n) => getComputedStyle(n).display === 'none');
await page.keyboard.press('Enter');
await new Promise((r) => setTimeout(r, 300));
menu.visibleApresEntree = await page.$eval('#menu-principal', (n) => getComputedStyle(n).display !== 'none');
menu.ariaExpanded = await page.$eval('button[aria-controls="menu-principal"]', (b) => b.getAttribute('aria-expanded'));
await page.keyboard.press('Escape');
await new Promise((r) => setTimeout(r, 300));
menu.cacheApresEchap = await page.$eval('#menu-principal', (n) => getComputedStyle(n).display === 'none');
resultats.clavier.menuBurger = menu;

// 6. Lien d'évitement : premier Tab, puis Entrée → focus dans <main>
await page.setViewport({ width: 1280, height: 900 });
await page.goto(BASE + '/l-association', { waitUntil: 'networkidle0' });
await page.keyboard.press('Tab');
const lien = await page.evaluate(() => document.activeElement.textContent.trim());
await page.keyboard.press('Enter');
await new Promise((r) => setTimeout(r, 200));
resultats.clavier.lienEvitement = { texte: lien, focusDansMain: await page.evaluate(() => document.activeElement.id === 'contenu' || !!document.activeElement.closest('main')) };

await navigateur.close();
fs.writeFileSync('/audit/rapports/resultats.json', JSON.stringify(resultats, null, 2));
console.log('\nAudit terminé.');
