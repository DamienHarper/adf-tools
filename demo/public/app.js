import { Library } from './php.js';

const $ = id => document.getElementById(id);
const source = $('source'), message = $('message'), output = $('output'), preview = $('preview'), runtime = $('runtime');
const tabs = [...document.querySelectorAll('[role=tab]')];

const CALLS = {
    preview: media => `new HtmlExporter(${media ? 'includeMedia: true' : ''})->export(Document::fromJson($json))`,
    html: media => `new HtmlExporter(${media ? 'includeMedia: true' : ''})->export(Document::fromJson($json)) // indented here, to read it`,
    markdown: media => `new MarkdownExporter(${media ? 'includeMedia: true' : ''})->export(Document::fromJson($json))`,
    text: () => 'new PlainTextExporter()->export(Document::fromJson($json))',
    php: () => '$json = $document->toJson(); // to send it to Jira or Confluence',
};

let library = null;
let result = null;
let tab = 'preview';
let previewStyles = '';
let conversion = 0;

// --- Result -----------------------------------------------------------------

function show() {
    $('call').textContent = CALLS[tab]($('media').checked);
    preview.hidden = tab !== 'preview';
    output.hidden = tab === 'preview';

    for (const option of document.querySelectorAll('[data-tabs]')) {
        option.hidden = !option.dataset.tabs.split(' ').includes(tab);
    }

    if (!result) {
        return;
    }

    if (tab === 'preview') {
        // the frame has no script, and no access to the page
        preview.srcdoc = `<!doctype html><base target="_blank"><style>${previewStyles}</style>${result.html}`;
    } else if (tab === 'php') {
        // escaped by highlight_string()
        output.innerHTML = result.highlightedPhp;
    } else if (tab === 'html') {
        // escaped by HtmlFormatter
        output.innerHTML = result.highlightedHtml;
    } else {
        output.textContent = result[tab];
    }

    output.classList.toggle('wrap', tab !== 'php');
}

function select(name) {
    tab = name;

    for (const button of tabs) {
        const selected = button.id === `tab-${name}`;
        button.setAttribute('aria-selected', selected);
        button.tabIndex = selected ? 0 : -1;
    }

    $('panel').setAttribute('aria-labelledby', `tab-${name}`);
    $('panel').scrollTop = 0;
    show();
}

function say(text, isError = false) {
    message.textContent = text;
    message.hidden = text === '';
    message.classList.toggle('error', isError);
    source.setAttribute('aria-invalid', isError);
    document.querySelector('.result').classList.toggle('stale', isError);
}

/** Tells where a JSON is malformed: the browsers know, PHP does not. */
function syntaxError(json) {
    try {
        JSON.parse(json);
    } catch (error) {
        return `This is not valid JSON. ${error.message}`;
    }

    return null;
}

function describe({ documents, omissions, warning }) {
    const sentences = [];

    if (documents > 1) {
        sentences.push(`There are ${documents} documents in this JSON: here is the first one.`);
    }

    if (warning) {
        sentences.push(`Strict mode refuses this document: ${warning} By default, adf-tools keeps such elements as they are.`);
    }

    if (omissions.length > 0) {
        sentences.push(`The PHP code leaves out ${omissions.length === 1 ? 'one element' : `${omissions.length} elements`}, shown in its comments.`);
    }

    return sentences.join(' ');
}

async function convert() {
    const json = source.value;
    const current = ++conversion;

    if (json.trim() === '') {
        say('Paste an ADF document, or choose an example.');

        return;
    }

    const error = syntaxError(json);

    if (error) {
        say(error, true);

        return;
    }

    if (!library) {
        say('This document will be converted as soon as PHP has started.');

        return;
    }

    const converted = await library.convert(json, { media: $('media').checked, localIds: $('local-ids').checked });

    if (current !== conversion) {
        return;
    }

    if (converted.error) {
        say(converted.error, true);

        return;
    }

    result = converted;
    say(describe(result));
    show();
}

// --- Source -----------------------------------------------------------------

async function fetchText(path) {
    const response = await fetch(path);

    if (!response.ok) {
        throw new Error(`${path}: HTTP ${response.status}`);
    }

    return response.text();
}

async function useExample(name) {
    source.value = await fetchText(`examples/${name}.json`);
    source.scrollTop = 0;

    if (!library) {
        // converted by the build, to have something to show while PHP starts
        result = JSON.parse(await fetchText(`examples/${name}.result.json`));
        say(describe(result));
        show();

        return;
    }

    await convert();
}

async function encode(text) {
    const stream = new Blob([text]).stream().pipeThrough(new CompressionStream('deflate-raw'));
    const bytes = new Uint8Array(await new Response(stream).arrayBuffer());
    let binary = '';

    for (const byte of bytes) {
        binary += String.fromCharCode(byte);
    }

    return btoa(binary).replaceAll('+', '-').replaceAll('/', '_').replaceAll('=', '');
}

function decode(encoded) {
    const bytes = Uint8Array.from(atob(encoded.replaceAll('-', '+').replaceAll('_', '/')), character => character.charCodeAt(0));

    return new Response(new Blob([bytes]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).text();
}

/** The document of a link is after the "#": the browsers do not send it to the server. */
async function useLink() {
    const encoded = new URLSearchParams(location.hash.slice(1)).get('adf');

    if (!encoded) {
        return false;
    }

    try {
        source.value = await decode(encoded);
    } catch {
        say('The document of this link cannot be read: the link may be cut.', true);

        return true;
    }

    $('example').value = '';
    await convert();

    return true;
}

// --- Controls ---------------------------------------------------------------

async function copy(button, getText) {
    const label = button.dataset.label ??= button.textContent;

    try {
        await navigator.clipboard.writeText(await getText());
        button.textContent = 'Copied';
    } catch {
        button.textContent = 'Copy refused';
    }

    setTimeout(() => { button.textContent = label; }, 1500);
}

let typing;

source.addEventListener('input', () => {
    $('example').value = '';
    clearTimeout(typing);
    typing = setTimeout(convert, 250);
});

$('example').addEventListener('change', event => useExample(event.target.value));
$('media').addEventListener('change', () => { show(); convert(); });
$('local-ids').addEventListener('change', convert);
$('copy').addEventListener('click', event => copy(event.currentTarget, () => result?.[tab === 'html' ? 'formattedHtml' : tab === 'preview' ? 'html' : tab] ?? ''));

$('share').addEventListener('click', event => copy(event.currentTarget, async () => {
    const url = new URL(location.href);
    url.hash = `adf=${await encode(source.value)}`;

    return url.href;
}));

$('format').addEventListener('click', () => {
    const error = syntaxError(source.value);

    if (error) {
        say(error, true);

        return;
    }

    source.value = JSON.stringify(JSON.parse(source.value), null, 2);
});

for (const button of tabs) {
    button.addEventListener('click', () => select(button.id.slice('tab-'.length)));
    button.addEventListener('keydown', event => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];

        if (step) {
            const next = tabs[(tabs.indexOf(button) + step + tabs.length) % tabs.length];
            next.focus();
            next.click();
        }
    });
}

addEventListener('hashchange', useLink);

// --- Start ------------------------------------------------------------------

async function start() {
    const build = JSON.parse(await fetchText('build.json'));

    try {
        library = await Library.load(bytes => {
            runtime.textContent = `Starting PHP: ${Math.min(100, Math.round(100 * bytes / build.size))}%`;
        });
    } catch (error) {
        console.error(error);
        runtime.textContent = 'PHP could not start in this browser: only the examples can be shown.';
        runtime.classList.add('error');
        document.documentElement.dataset.state = 'error';

        return;
    }

    runtime.textContent = `adf-tools ${build.version}, on PHP 8.4`;
    await convert();
    document.documentElement.dataset.state = 'ready';
}

const started = start();
previewStyles = await fetchText('preview.css');

if (!await useLink()) {
    await useExample($('example').value);
}

await started;
