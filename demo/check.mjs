/*
 * Opens the built demo in Chrome, and compares what PHP does in the browser with what it does here:
 *
 *     composer demo:build && node demo/check.mjs [path of Chrome]
 */
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, readdir, rm } from 'node:fs/promises';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import { extname, join, normalize } from 'node:path';

const DIST = join(import.meta.dirname, 'dist');
const TYPES = { '.css': 'text/css', '.html': 'text/html', '.js': 'text/javascript', '.json': 'application/json', '.mjs': 'text/javascript', '.svg': 'image/svg+xml' };
const TIMEOUT = 60_000;

const server = createServer(async (request, response) => {
    const path = normalize(new URL(request.url, 'http://localhost').pathname).replace(/\/$/, '/index.html');

    try {
        const content = await readFile(join(DIST, path));
        response.writeHead(200, { 'Content-Type': TYPES[extname(path)] ?? 'application/octet-stream' }).end(content);
    } catch {
        response.writeHead(404).end();
    }
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));

const profile = await mkdtemp(join(tmpdir(), 'adf-tools-demo-'));
const chrome = spawn(process.argv[2] ?? 'google-chrome', [
    '--headless', '--no-sandbox', '--no-first-run', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank',
], { stdio: ['ignore', 'ignore', 'pipe'] });

const timer = setTimeout(() => {
    console.error('The check took too long.');
    chrome.kill();
    process.exit(1);
}, TIMEOUT);

const endpoint = await new Promise((resolve, reject) => {
    let output = '';
    chrome.on('error', reject);
    chrome.stderr.on('data', data => {
        output += data;
        const match = /DevTools listening on ws:\/\/([^/]+)/.exec(output);

        if (match) {
            resolve(`http://${match[1]}`);
        }
    });
});

const [{ webSocketDebuggerUrl }] = (await (await fetch(`${endpoint}/json/list`)).json()).filter(({ type }) => type === 'page');
const socket = new WebSocket(webSocketDebuggerUrl);
await new Promise(resolve => socket.addEventListener('open', resolve));

let id = 0;
const errors = [];

function send(method, params = {}) {
    const message = ++id;
    socket.send(JSON.stringify({ id: message, method, params }));

    return new Promise((resolve, reject) => {
        socket.addEventListener('message', function listen({ data }) {
            const { id, result, error } = JSON.parse(data);

            if (id === message) {
                socket.removeEventListener('message', listen);
                error ? reject(new Error(error.message)) : resolve(result);
            }
        });
    });
}

async function evaluate(expression) {
    const { result, exceptionDetails } = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });

    if (exceptionDetails) {
        throw new Error(exceptionDetails.exception?.description ?? exceptionDetails.text);
    }

    return result.value;
}

socket.addEventListener('message', ({ data }) => {
    const { method, params } = JSON.parse(data);

    if (method === 'Log.entryAdded' && params.entry.level === 'error') {
        errors.push(params.entry.text);
    }

    if (method === 'Runtime.exceptionThrown') {
        errors.push(params.exceptionDetails.exception?.description ?? params.exceptionDetails.text);
    }
});

await send('Log.enable');
await send('Runtime.enable');
await send('Page.enable');
const loaded = new Promise(resolve => socket.addEventListener('message', ({ data }) => JSON.parse(data).method === 'Page.loadEventFired' && resolve()));
await send('Page.navigate', { url: `http://127.0.0.1:${server.address().port}/` });
await loaded;

const state = await evaluate(`new Promise(resolve => {
    const root = document.documentElement;
    const check = () => root.dataset.state !== 'loading' && resolve(root.dataset.state);
    new MutationObserver(check).observe(root, { attributes: true });
    check();
})`);

if (state !== 'ready') {
    errors.push(`The page is in the state "${state}".`);
}

const examples = (await readdir(join(DIST, 'examples'))).filter(name => name.endsWith('.result.json')).map(name => name.replace('.result.json', ''));
const results = await evaluate(`(async () => {
    const { Library } = await import('./php.js');
    const library = await Library.load(() => {});
    const results = {};

    for (const name of ${JSON.stringify(examples)}) {
        const json = await (await fetch('examples/' + name + '.json')).text();
        results[name] = await library.convert(json, { media: false, localIds: false });
    }

    return results;
})()`);

for (const name of examples) {
    const expected = JSON.parse(await readFile(join(DIST, 'examples', `${name}.result.json`), 'utf8'));

    for (const [key, value] of Object.entries(expected)) {
        const actual = JSON.stringify(results[name][key]) ?? 'nothing';
        const wanted = JSON.stringify(value);

        if (actual !== wanted) {
            const start = Math.max(0, [...wanted].findIndex((character, index) => character !== actual[index]) - 40);
            errors.push(`${name}, ${key}: …${actual.slice(start, start + 80)}… instead of …${wanted.slice(start, start + 80)}…`);
        }
    }
}

clearTimeout(timer);
socket.close();
server.close();
await new Promise(resolve => {
    chrome.on('exit', resolve);
    chrome.kill();
});
await rm(profile, { recursive: true, force: true, maxRetries: 3 });

if (errors.length > 0) {
    console.error(errors.join('\n'));
    process.exit(1);
}

console.log(`The demo works: ${examples.length} examples converted in the browser as by PHP here.`);
