/**
 * Runs the library with PHP compiled to WebAssembly (https://github.com/seanmorris/php-wasm).
 *
 * The files are compressed by the build: the servers of static pages do not compress all of these types.
 */
import { PhpWeb } from './php-wasm/PhpWeb.mjs';

const FILES = ['php.wasm', 'php8.4-mbstring.so', 'libonig.so', 'library.json'];

const RUN = `<?php require '/demo/run.php';`;

async function download(name, onProgress) {
    const response = await fetch(new URL(`runtime/${name}.gz`, import.meta.url));

    if (!response.ok) {
        throw new Error(`${response.url}: HTTP ${response.status}`);
    }

    const chunks = [];

    for (let reader = response.body.getReader(), read; !(read = await reader.read()).done;) {
        chunks.push(read.value);
        onProgress(read.value.length);
    }

    const blob = new Blob(chunks);
    const [first, second] = new Uint8Array(await blob.slice(0, 2).arrayBuffer());

    // a server may have the browser decompress it already
    return first === 0x1f && second === 0x8b
        ? new Response(blob.stream().pipeThrough(new DecompressionStream('gzip'))).blob()
        : blob;
}

export class Library {
    #files;
    #php;

    /**
     * @param {(bytes: number) => void} onProgress receives the number of bytes downloaded so far
     */
    static async load(onProgress) {
        let total = 0;
        const blobs = await Promise.all(FILES.map(name => download(name, bytes => onProgress(total += bytes))));
        const library = new Library();
        library.#files = {
            wasm: URL.createObjectURL(blobs[0].slice(0, blobs[0].size, 'application/wasm')),
            mbstring: URL.createObjectURL(blobs[1]),
            oniguruma: URL.createObjectURL(blobs[2]),
            sources: JSON.parse(await blobs[3].text()),
        };
        await library.#start();

        return library;
    }

    async #start() {
        const { wasm, mbstring, oniguruma, sources } = this.#files;
        const php = new PhpWeb({
            version: '8.4',
            autoTransaction: false,
            locateFile: path => path.endsWith('.wasm') ? wasm : undefined,
            sharedLibs: [
                { name: 'php8.4-mbstring.so', url: mbstring, ini: true },
                { name: 'libonig.so', url: oniguruma },
            ],
        });
        const { FS } = await php.binary;

        for (const [path, content] of Object.entries(sources)) {
            FS.mkdirTree(path.slice(0, path.lastIndexOf('/')));
            FS.writeFile(path, content);
        }

        this.#php = php;
    }

    /**
     * @param {string} json
     * @param {{media: boolean, localIds: boolean}} options
     *
     * @returns {Promise<object>} what the PHP class Converter returns, or an object with an "error"
     */
    async convert(json, options) {
        const { FS } = await this.#php.binary;
        let output = '';
        const listener = event => { output += event.detail.join?.('') ?? event.detail; };

        FS.writeFile('/demo/request.json', JSON.stringify({ json, ...options }));
        FS.writeFile('/demo/response.json', '');
        this.#php.addEventListener('output', listener);

        try {
            await this.#php.run(RUN);

            return JSON.parse(FS.readFile('/demo/response.json', { encoding: 'utf8' }));
        } catch (error) {
            console.error(error, output);
            // PHP does not survive a fatal error, such as a document too deep for its stack
            await this.#start();

            return { error: 'PHP could not convert this document.' };
        } finally {
            this.#php.removeEventListener('output', listener);
        }
    }
}
