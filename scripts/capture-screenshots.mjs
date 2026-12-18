/**
 * Capture portfolio screenshots from a running CakraHR instance.
 *
 * Usage:
 *   node scripts/capture-screenshots.mjs [baseUrl] [outDir]
 *
 * Requires: Chrome/Edge installed, app running (php artisan serve),
 * database already seeded with demo data.
 */
import { spawn } from 'node:child_process';
import { mkdir, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const baseUrl = (process.argv[2] ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const outDir = process.argv[3] ?? 'docs/screenshots';
const port = 9333;

const chromeCandidates = [
  'C:/Program Files/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
];
const { existsSync } = await import('node:fs');
const chrome = chromeCandidates.find((path) => existsSync(path));
if (!chrome) throw new Error('Chrome/Edge tidak ditemukan.');

const profile = join(tmpdir(), 'cakrahr-shots-' + Date.now());
const child = spawn(chrome, [
  '--headless=new',
  `--remote-debugging-port=${port}`,
  `--user-data-dir=${profile}`,
  '--no-first-run',
  '--no-default-browser-check',
  '--disable-gpu',
  '--hide-scrollbars',
  '--window-size=1440,900',
  'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function waitForDebugger() {
  for (let i = 0; i < 60; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/version`);
      if (res.ok) return;
    } catch {}
    await sleep(250);
  }
  throw new Error('Chrome DevTools tidak merespons.');
}

await waitForDebugger();

const version = await (await fetch(`http://127.0.0.1:${port}/json/version`)).json();
const ws = new WebSocket(version.webSocketDebuggerUrl);
await new Promise((resolve, reject) => {
  ws.addEventListener('open', resolve, { once: true });
  ws.addEventListener('error', reject, { once: true });
});

let nextId = 0;
const pending = new Map();
const listeners = new Map();

ws.addEventListener('message', (event) => {
  const msg = JSON.parse(event.data);
  if (msg.id && pending.has(msg.id)) {
    const { resolve, reject } = pending.get(msg.id);
    pending.delete(msg.id);
    msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
  } else if (msg.method && listeners.has(msg.method)) {
    listeners.get(msg.method).forEach((fn) => fn(msg.params));
  }
});

function send(method, params = {}, sessionId) {
  const id = ++nextId;
  return new Promise((resolve, reject) => {
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params, sessionId }));
  });
}

function once(method) {
  return new Promise((resolve) => {
    const set = listeners.get(method) ?? new Set();
    const fn = (params) => {
      set.delete(fn);
      resolve(params);
    };
    set.add(fn);
    listeners.set(method, set);
  });
}

// Attach to a fresh page target.
const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
const { sessionId } = await send('Target.attachToTarget', { targetId, flatten: true });

await send('Page.enable', {}, sessionId);
await send('Runtime.enable', {}, sessionId);
await send('Emulation.setDeviceMetricsOverride', {
  width: 1440, height: 900, deviceScaleFactor: 1, mobile: false,
}, sessionId);

async function goto(url) {
  const loaded = once('Page.loadEventFired');
  await send('Page.navigate', { url }, sessionId);
  await Promise.race([loaded, sleep(10_000)]);
  await sleep(600);
}

async function evaluate(expression) {
  const { result } = await send('Runtime.evaluate', {
    expression, returnByValue: true, awaitPromise: true,
  }, sessionId);
  return result.value;
}

async function shot(name, { fullPage = false } = {}) {
  let params = { format: 'png' };
  if (fullPage) {
    const { contentSize } = await send('Page.getLayoutMetrics', {}, sessionId);
    params = {
      format: 'png',
      captureBeyondViewport: true,
      clip: {
        x: 0, y: 0,
        width: Math.ceil(contentSize.width),
        height: Math.min(Math.ceil(contentSize.height), 4000),
        scale: 1,
      },
    };
  }
  const { data } = await send('Page.captureScreenshot', params, sessionId);
  await writeFile(join(outDir, `${name}.png`), Buffer.from(data, 'base64'));
  console.log(`  ${name}.png`);
}

await mkdir(outDir, { recursive: true });
console.log(`Base URL: ${baseUrl}`);
console.log(`Output  : ${outDir}`);

// 1. Login page (logged out).
await goto(`${baseUrl}/login`);
await shot('01-login');

// 2. Log in via the demo form.
await evaluate(`
  document.querySelector('#email').value = 'admin@cakrahr.test';
  document.querySelector('#password').value = 'password';
  document.querySelector('form').submit();
`);
for (let i = 0; i < 40; i++) {
  await sleep(250);
  if ((await evaluate('location.pathname')) === '/dashboard') break;
}
await sleep(800);

const pages = [
  ['02-dashboard', '/dashboard', true],
  ['03-employees', '/employees', true],
  ['04-employee-detail', '/employees/1', true],
  ['05-attendance', '/attendance', false],
  ['06-leave', '/leave', true],
  ['07-overtime', '/overtime', true],
  ['08-payroll-periods', '/payroll', true],
  ['09-payroll-detail', '/payroll/1', true],
  ['10-payslip', '/payroll/1/payslip', true],
  ['11-reports', '/reports', true],
  ['12-master-data', '/master', true],
  ['13-users', '/users', true],
  ['14-audit-log', '/logs', false],
];

for (const [name, path, fullPage] of pages) {
  await goto(baseUrl + path);
  await shot(name, { fullPage });
}

// 3. Employee self-service: dashboard with clock-in/out and account security.
await send('Network.enable', {}, sessionId);
await send('Network.clearBrowserCookies', {}, sessionId);
await goto(`${baseUrl}/login`);
await evaluate(`
  document.querySelector('#email').value = 'erik@cakrahr.test';
  document.querySelector('#password').value = 'password';
  document.querySelector('form').submit();
`);
for (let i = 0; i < 40; i++) {
  await sleep(250);
  if ((await evaluate('location.pathname')) === '/dashboard') break;
}
await sleep(800);
await shot('15-employee-dashboard', { fullPage: true });

await goto(`${baseUrl}/profile/password`);
await shot('16-account-security', { fullPage: true });

ws.close();
child.kill();
await sleep(500);
await rm(profile, { recursive: true, force: true }).catch(() => {});
console.log('Selesai.');
