import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const publicDirectory = resolve(projectRoot, 'public');

function compressAssets(directory) {
    for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const assetPath = resolve(directory, entry.name);

        if (entry.isDirectory()) {
            compressAssets(assetPath);

            continue;
        }

        if (!entry.isFile() || !/\.(css|js)$/i.test(entry.name)) {
            continue;
        }

        const compressedAsset = gzipSync(readFileSync(assetPath), { level: 9 });

        writeFileSync(`${assetPath}.gz`, compressedAsset);
    }
}

compressAssets(publicDirectory);
