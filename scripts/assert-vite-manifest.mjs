import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { dirname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const configPath = resolve(projectRoot, 'vite.config.js');
const buildDirectory = resolve(projectRoot, 'public/build');
const manifestPath = resolve(buildDirectory, 'manifest.json');
const fontsManifestPath = resolve(buildDirectory, 'fonts-manifest.json');

if (!existsSync(manifestPath)) {
    throw new Error('Vite no generó public/build/manifest.json.');
}

if (!existsSync(fontsManifestPath)) {
    throw new Error('Vite no generó public/build/fonts-manifest.json.');
}

const config = readFileSync(configPath, 'utf8');
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const fontsManifest = JSON.parse(readFileSync(fontsManifestPath, 'utf8'));
const configuredEntries = [
    ...config.matchAll(/['\"](resources[/](?:css|js)[/][^'\"]+)['\"]/g),
].map((match) => match[1]);
const missingEntries = configuredEntries.filter((entry) => !(entry in manifest));

if (missingEntries.length > 0) {
    throw new Error(`El manifiesto no contiene entradas Vite: ${missingEntries.join(', ')}`);
}

const emittedFiles = new Set();

for (const entry of Object.values(manifest)) {
    if (entry.file) emittedFiles.add(entry.file);
    for (const file of entry.css ?? []) emittedFiles.add(file);
    for (const file of entry.assets ?? []) emittedFiles.add(file);
}

const fontFiles = [fontsManifest.style?.file, ...(fontsManifest.preloads ?? []).map((font) => font.file)]
    .filter(Boolean);
const fontStyles = Object.values(fontsManifest.style?.familyStyles ?? {}).filter((style) => typeof style === 'string');
const fontAssetPaths = fontStyles.flatMap((style) =>
    [...style.matchAll(/url\(["']?([^"')]+)["']?\)/g)].map((match) => {
        const path = new URL(match[1], 'https://local.invalid').pathname;
        const buildMarker = '/build/';
        const buildIndex = path.lastIndexOf(buildMarker);

        if (buildIndex === -1) {
            throw new Error(`La fuente referencia una URL que no apunta al build público: ${match[1]}`);
        }

        return path.slice(buildIndex + buildMarker.length);
    }),
);

if (fontFiles.length === 0 || fontAssetPaths.length === 0) {
    throw new Error('El manifiesto de fuentes no contiene archivos de fuente.');
}

for (const fontFile of [...fontFiles, ...fontAssetPaths]) emittedFiles.add(fontFile);

const bootstrapIconFiles = [...emittedFiles].filter((file) =>
    /bootstrap-icons[^/]*\.(?:woff2?|ttf)$/i.test(file),
);

if (bootstrapIconFiles.length === 0) {
    throw new Error('El build no generó el archivo de fuente Bootstrap Icons.');
}

const missingFiles = [...emittedFiles].filter((file) => {
    const assetPath = resolve(buildDirectory, file);

    return !assetPath.startsWith(`${buildDirectory}${sep}`) || !existsSync(assetPath);
});

const publicImageReferences = new Set();

function collectPublicImageReferences(directory) {
    for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const path = resolve(directory, entry.name);

        if (entry.isDirectory()) {
            collectPublicImageReferences(path);

            continue;
        }

        if (!entry.isFile() || !/\.(?:css|blade\.php)$/i.test(entry.name)) {
            continue;
        }

        const source = readFileSync(path, 'utf8');

        for (const match of source.matchAll(/\/?assets\/img\/([^'"\s)]+)/g)) {
            publicImageReferences.add(match[1]);
        }
    }
}

collectPublicImageReferences(resolve(projectRoot, 'resources'));

const missingPublicImages = [...publicImageReferences].filter((image) =>
    !existsSync(resolve(projectRoot, 'public/assets/img', image)),
);

if (missingFiles.length > 0) {
    throw new Error(`Los manifiestos apuntan a archivos ausentes o fuera de public/build: ${missingFiles.join(', ')}`);
}

if (missingPublicImages.length > 0) {
    throw new Error(`Faltan imágenes públicas referenciadas por CSS o Blade: ${missingPublicImages.join(', ')}`);
}

console.log(`Manifiestos Vite/fuentes válidos: ${configuredEntries.length} entradas, ${emittedFiles.size} archivos, ${fontAssetPaths.length} archivos de fuente y ${bootstrapIconFiles.length} archivos de iconos; ${publicImageReferences.size} imágenes públicas.`);
