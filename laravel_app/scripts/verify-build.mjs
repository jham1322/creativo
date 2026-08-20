import { readFile, stat } from 'node:fs/promises';

const manifestPath = new URL('../public/build/manifest.json', import.meta.url);
const buildRoot = new URL('../public/build/', import.meta.url);
const manifest = JSON.parse(await readFile(manifestPath, 'utf8'));
const cssFile = manifest['resources/css/app.css']?.file;

if (!cssFile) {
    throw new Error('Build guard: the Vite manifest does not contain the main CSS entry.');
}

const cssUrl = new URL(cssFile, buildRoot);
const cssSize = (await stat(cssUrl)).size;
const css = await readFile(cssUrl, 'utf8');
const requiredSelectors = [
    '.admin-sidebar',
    '.lms-sidebar',
    '.lms-sidebar-nav',
    '.grid',
    '.flex',
    '.hidden',
];
const missingSelectors = requiredSelectors.filter((selector) => !css.includes(selector));

if (cssSize < 150_000 || missingSelectors.length > 0) {
    throw new Error(
        `Build guard: refusing incomplete CSS (${cssSize} bytes). Missing: ${missingSelectors.join(', ') || 'none'}.`,
    );
}

console.log(`Build guard passed: ${cssFile} (${cssSize} bytes).`);
