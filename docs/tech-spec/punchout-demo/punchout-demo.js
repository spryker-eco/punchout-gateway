#!/usr/bin/env node
/**
 * Demo procurement system and headless shop for the PunchOut Storefront API.
 * Local use only. See README.md for the setup.
 *
 * http://localhost:4170   procurement system: starts the PunchOut session
 * https://localhost:4171  headless shop (/shop) and cart return (/return)
 */
const http = require('node:http');
const https = require('node:https');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');

const env = (name, fallback) => process.env[name] || fallback;

const API_URL = env('API_URL', 'http://glue-storefront.eu.spryker.local').replace(/\/$/, '');
const BUYER_EMAIL = env('BUYER_EMAIL', '');
const CXML_IDENTITY = env('CXML_IDENTITY', 'E2eApiIdentity');
const CXML_SECRET = env('CXML_SECRET', 'e2e-shared-secret');
const OCI_SLUG = env('OCI_SLUG', 'e2e-api');
const OCI_USERNAME = env('OCI_USERNAME', 'e2e-buyer');
const OCI_PASSWORD = env('OCI_PASSWORD', 'e2e-oci-pass');
const SKU = env('SKU', '091_25873091');
const PROCUREMENT_PORT = Number(env('PROCUREMENT_PORT', 4170));
const SHOP_PORT = Number(env('SHOP_PORT', 4171));
const RETURN_URL = `https://localhost:${SHOP_PORT}/return`;

const escapeHtml = (value) => String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const toScriptValue = (value) => JSON.stringify(value).replace(/</g, '\\u003c');

const page = (title, color, body) => `<!doctype html><html lang="en"><meta charset="utf-8"><title>${title}</title>
<link rel="icon" href="data:,">
<style>
body{font:15px system-ui;margin:0;background:#f6f7f9}
header{background:${color};color:#fff;padding:14px 24px;font-size:18px}
main{padding:24px;max-width:900px}
button{padding:9px 16px;margin:4px 8px 4px 0}
pre,table{background:#fff;border:1px solid #ddd;padding:12px;overflow:auto;max-height:420px}
td,th{padding:4px 12px;text-align:left}
</style><header>${title}</header><main>${body}</main></html>`;

const errorPage = (message) => page('PunchOut failed', '#900', `<pre id="error">${escapeHtml(message)}</pre>`);

const hidden = (fields) => Object.entries(fields)
    .map(([name, value]) => `<input type="hidden" name="${escapeHtml(name)}" value="${escapeHtml(value)}">`).join('');

const procurementPage = () => page('Procurement system (demo)', '#7a4b00', `
<p>Start a PunchOut session in the supplier shop.</p>
<form method="post" action="/start-cxml"><button id="cxml">PunchOut with cXML</button></form>
<form method="post" action="${escapeHtml(`${API_URL}/punchout-gateway/oci/${OCI_SLUG}`)}">
${hidden({ USERNAME: OCI_USERNAME, PASSWORD: OCI_PASSWORD, HOOK_URL: RETURN_URL, '~TARGET': '_top', '~OkCode': 'ADDI', '~CALLER': 'CTLG' })}
<button id="oci">PunchOut with OCI</button></form>`);

// Runs in the browser.
function shopScript(sku) {
    const element = (id) => document.getElementById(id);
    let session;

    const request = async (method, url, type, attributes) => {
        const headers = { Accept: 'application/vnd.api+json' };
        if (session) headers.Authorization = `Bearer ${session.accessToken}`;
        if (type) headers['Content-Type'] = 'application/vnd.api+json';
        const response = await fetch(`/api${url}`, { method, headers, body: type ? JSON.stringify({ data: { type, attributes } }) : undefined });
        const text = await response.text();
        if (!response.ok) throw new Error(`${response.status} ${text}`);
        return JSON.parse(text);
    };

    const showCart = async () => {
        const cart = await request('GET', `/carts/${session.cartId}?include=items`);
        const { isPunchout, totals, currency } = cart.data.attributes;
        element('status').textContent = `Session active: ${session.protocol}, store ${session.storeName}, expires in ${session.expiresIn} s, isPunchout=${isPunchout}`;
        element('transfer').hidden = !isPunchout;
        element('cart').replaceChildren();
        const addRow = (...cells) => cells.forEach((cell, index) => {
            const row = index === 0 ? element('cart').insertRow() : element('cart').rows[element('cart').rows.length - 1];
            row.insertCell().textContent = cell;
        });
        addRow('SKU', 'Quantity');
        (cart.included || []).filter((entry) => entry.type === 'items').forEach((entry) => addRow(entry.attributes.sku, entry.attributes.quantity));
        addRow('Total', `${totals.grandTotal / 100} ${currency}`);
    };

    const run = (action) => async () => {
        try { await action(); } catch (error) { element('status').textContent = `ERROR ${error.message}`; }
    };

    element('add').onclick = run(async () => {
        await request('POST', `/carts/${session.cartId}/items`, 'items', { sku, quantity: 1 });
        await showCart();
    });

    element('transfer').onclick = run(async () => {
        const { actionUrl, formTarget, fields } = (await request('GET', `/punchout-cart-transfers/${session.cartId}`)).data.attributes;
        const form = document.createElement('form');
        form.method = 'post';
        form.action = actionUrl;
        if (formTarget) form.target = formTarget;
        Object.entries(fields).forEach(([name, value]) => {
            const input = document.createElement('input');
            Object.assign(input, { type: 'hidden', name, value });
            form.append(input);
        });
        document.body.append(form);
        session = null;
        form.submit();
    });

    run(async () => {
        const sessionToken = new URLSearchParams(location.search).get('session');
        history.replaceState(null, '', location.pathname);
        session = (await request('POST', '/punchout-sessions', 'punchout-sessions', { sessionToken })).data.attributes;
        await showCart();
        element('shop').hidden = false;
    })();
}

const shopPage = () => page('Headless shop (demo)', '#005a8c', `
<p id="status">Exchanging the session token…</p>
<div id="shop" hidden><button id="add">Add ${escapeHtml(SKU)}</button><button id="transfer">Transfer cart</button><table id="cart"></table></div>
<script>(${shopScript})(${toScriptValue(SKU)})</script>`);

const returnPage = (body) => page('Procurement system: cart received', '#1d6b2a', `<table id="received">${
    [...new URLSearchParams(body)].map(([name, value]) => `<tr><th>${escapeHtml(name)}</th><td><pre>${escapeHtml(value)}</pre></td></tr>`).join('')
}</table>`);

const buildSetupRequest = () => {
    const credential = (identity, secret = '') => `<Credential domain="NetworkId"><Identity>${escapeHtml(identity)}</Identity>${secret}</Credential>`;
    const id = `${Date.now()}.${process.pid}`;

    return `<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE cXML SYSTEM "http://xml.cxml.org/schemas/cXML/1.2.063/cXML.dtd">
<cXML payloadID="${id}@punchout-demo" timestamp="${new Date().toISOString().replace(/\.\d+Z$/, '+00:00')}">
<Header><From>${credential('DemoBuyer')}</From><To>${credential('DemoSupplier')}</To>
<Sender>${credential(CXML_IDENTITY, `<SharedSecret>${escapeHtml(CXML_SECRET)}</SharedSecret>`)}<UserAgent>PunchOut demo</UserAgent></Sender></Header>
<Request deploymentMode="test"><PunchOutSetupRequest operation="create"><BuyerCookie>demo-${id}</BuyerCookie>
<Extrinsic name="UserEmail">${escapeHtml(BUYER_EMAIL)}</Extrinsic>
<BrowserFormPost><URL>${RETURN_URL}</URL></BrowserFormPost></PunchOutSetupRequest></Request></cXML>`;
};

const startCxml = async () => {
    if (!BUYER_EMAIL) {
        return { error: 'Set the environment variable BUYER_EMAIL to the email of an existing customer. See README.md.' };
    }

    const response = await fetch(`${API_URL}/punchout-cxml-setup`, { method: 'POST', headers: { 'Content-Type': 'text/xml', Accept: 'text/xml' }, body: buildSetupRequest() });
    const xml = await response.text();
    const startPage = xml.match(/<StartPage>\s*<URL>([^<]+)<\/URL>/);

    return startPage ? { url: startPage[1].replace(/&amp;/g, '&') } : { error: `HTTP ${response.status}\n${xml}` };
};

// The shop calls the API through this proxy, so the demo needs no CORS configuration.
const proxyToApi = async (request, body) => {
    const headers = {};
    ['accept', 'content-type', 'authorization'].forEach((name) => {
        if (request.headers[name]) headers[name] = request.headers[name];
    });
    const response = await fetch(API_URL + request.url.slice('/api'.length), { method: request.method, headers, body: body || undefined });

    return { status: response.status, type: response.headers.get('content-type') || 'text/plain', body: await response.text() };
};

const readBody = async (request) => {
    const chunks = [];
    for await (const chunk of request) chunks.push(chunk);
    return Buffer.concat(chunks).toString('utf8');
};

const createHandler = (routes) => async (request, response) => {
    const send = (status, body, type = 'text/html; charset=utf-8') => {
        response.writeHead(status, { 'Content-Type': type, 'Referrer-Policy': 'no-referrer' });
        response.end(body);
    };

    try {
        const body = await readBody(request);
        await routes(`${request.method} ${request.url.split('?')[0]}`, { request, response, body, send });
    } catch (error) {
        send(502, errorPage(`${error.message}${error.cause ? `\n${error.cause.message}` : ''}`));
    }
};

const procurementRoutes = async (route, { response, send }) => {
    if (route === 'GET /') return send(200, procurementPage());
    if (route === 'POST /start-cxml') {
        const result = await startCxml();
        if (result.error) return send(502, errorPage(result.error));
        response.writeHead(302, { Location: result.url });
        return response.end();
    }
    return send(404, errorPage('Not found'));
};

const shopRoutes = async (route, { request, body, send }) => {
    if (request.url.startsWith('/api/')) {
        const result = await proxyToApi(request, body);
        return send(result.status, result.body, result.type);
    }
    if (route === 'GET /shop') return send(200, shopPage());
    if (route === 'POST /return') return send(200, returnPage(body));
    return send(404, errorPage('Not found'));
};

const createCertificate = () => {
    const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'punchout-demo-'));
    const [key, cert] = [path.join(directory, 'key.pem'), path.join(directory, 'cert.pem')];

    try {
        execFileSync('openssl', ['req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '7', '-subj', '/CN=localhost',
            '-addext', 'subjectAltName=DNS:localhost', '-keyout', key, '-out', cert], { stdio: ['ignore', 'ignore', 'pipe'] });
        return { key: fs.readFileSync(key), cert: fs.readFileSync(cert) };
    } finally {
        fs.rmSync(directory, { recursive: true, force: true });
    }
};

http.createServer(createHandler(procurementRoutes)).listen(PROCUREMENT_PORT, 'localhost');
https.createServer(createCertificate(), createHandler(shopRoutes)).listen(SHOP_PORT, 'localhost', () => {
    console.log(`Procurement system: http://localhost:${PROCUREMENT_PORT}`);
    console.log(`Frontend start URL: https://localhost:${SHOP_PORT}/shop`);
    console.log(`Storefront API:     ${API_URL}`);
    if (!BUYER_EMAIL) console.log('BUYER_EMAIL is not set: cXML does not work, OCI works.');
});
