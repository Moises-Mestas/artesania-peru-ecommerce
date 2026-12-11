import { readFile, rename, rm, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { createHash } from 'node:crypto';
import { setTimeout as pause } from 'node:timers/promises';

const [list, directory] = process.argv.slice(2);
const photos = JSON.parse(await readFile(list, 'utf8'));
const hosts = new Set(['upload.wikimedia.org', 'thumb.wikimedia.org', 'images.metmuseum.org', 'www.metmuseum.org']);
const digest = (file) => createHash('sha256').update(file).digest('hex');

if (photos.length !== 15 || new Set(photos.map((photo) => photo.file)).size !== 15) {
    throw new Error('La demostración requiere quince fotografías distintas.');
}

for (const photo of photos) {
    const source = new URL(photo.image);
    if (!/^(0[1-9]|1[0-5])\.jpg$/.test(photo.file) || source.protocol !== 'https:' || !hosts.has(source.hostname)) {
        throw new Error('Origen o nombre inválido en el catálogo de fotografías.');
    }
    const target = join(directory, photo.file);
    const existing = await readFile(target).catch((error) => {
        if (error.code !== 'ENOENT') {
            throw error;
        }

        return null;
    });
    if (existing && digest(existing) === photo.sha256) {
        continue;
    }

    let response;
    for (let attempt = 0; attempt < 3; attempt++) {
        response = await fetch(source, {
            headers: { 'User-Agent': 'ArtesaniaPeruLocalDemo/1.0 (educational demo; source attribution retained)' },
            signal: AbortSignal.timeout(15000),
        });
        if (response.status !== 429) {
            break;
        }
        const retry = Number(response.headers.get('Retry-After'));
        await pause(Number.isFinite(retry) && retry > 0 ? Math.min(retry, 30) * 1000 : 2500 * (attempt + 1));
    }
    if (!response.ok || !hosts.has(new URL(response.url).hostname)) {
        throw new Error('No se pudo descargar la fotografía ' + photo.file + ' (HTTP ' + response.status + ').');
    }
    const buffer = Buffer.from(await response.arrayBuffer());
    if (buffer.length > 8 * 1024 * 1024 || buffer[0] !== 0xff || buffer[1] !== 0xd8 || digest(buffer) !== photo.sha256) {
        throw new Error('La fotografía cambió o no es un JPEG válido: ' + photo.file);
    }

    const temporary = target + '.partial-' + process.pid;
    try {
        await writeFile(temporary, buffer, { flag: 'wx' });
        await rename(temporary, target);
    } finally {
        await rm(temporary, { force: true });
    }
}
