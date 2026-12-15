import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { dirname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const configPath = resolve(projectRoot, 'vite.config.js');
const buildDirectory = resolve(projectRoot, 'public/build');
const manifestPath = resolve(buildDirectory, 'manifest.json');

if (!existsSync(manifestPath)) {
    throw new Error('Vite no generó public/build/manifest.json.');
}

const config = readFileSync(configPath, 'utf8');
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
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
    throw new Error(`El manifiesto apunta a archivos ausentes o fuera de public/build: ${missingFiles.join(', ')}`);
}

if (missingPublicImages.length > 0) {
    throw new Error(`Faltan imágenes públicas referenciadas por CSS o Blade: ${missingPublicImages.join(', ')}`);
}

console.log(`Manifiesto Vite válido: ${configuredEntries.length} entradas, ${emittedFiles.size} archivos y ${publicImageReferences.size} imágenes públicas.`);
