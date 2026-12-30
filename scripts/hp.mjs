#!/usr/bin/env node
/**
 * Buka MINGLE dari HP (satu Wi-Fi / hotspot yang sama), tanpa hosting.
 *
 *   npm run hp        build aset lalu jalankan server (paling stabil di HP)
 *   npm run hp:dev    server + Vite HMR (perubahan kode langsung terlihat)
 *   npm run hp:reset  kembali ke mode laptop saja (localhost)
 *
 * Port aplikasi bisa dipilih dengan --port=8080. Untuk dev, Vite memakai --vite-port=5173.
 * Jika aplikasi harus memakai 5173, pilih port Vite lain, misalnya --port=5173 --vite-port=5174.
 * npm run fix:css  perbaiki typo @theme di mingle.css bila ada
 *
 * Opsi tambahan: --ip=192.168.x.x (paksa IP), --no-run (hanya atur .env), --dry (hanya tampilkan rencana)
 */
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { isIPv4 } from 'node:net';
import { networkInterfaces } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const flags = new Set(process.argv.slice(2));
const DEFAULT_PORT = 8000;
const DEFAULT_VITE_PORT = 5173;
const ENV_FILE = join(root, '.env');

const say = (m = '') => console.log(m);

// Nilai dasar proyek. Sekaligus merapikan .env yang kuncinya terdefinisi dua kali.
const BASE = { APP_NAME: 'MINGLE', APP_LOCALE: 'id', APP_FAKER_LOCALE: 'id_ID' };
// Contoh: npm run hp -- --ip=192.168.1.20 --port=8080
const forcedIp = process.argv.find((a) => a.startsWith('--ip='))?.slice(5);
const appPort = readPort('--port=', DEFAULT_PORT);
const vitePort = readPort('--vite-port=', readEnvPort('VITE_PORT', DEFAULT_VITE_PORT));

function readEnvPort(key, fallback) {
    if (!existsSync(ENV_FILE)) {
        return fallback;
    }

    const value = readFileSync(ENV_FILE, 'utf8').match(new RegExp(`^\\s*${key}\\s*=\\s*['"]?(\\d+)['"]?\\s*$`, 'm'))?.[1];
    const port = Number(value);

    return Number.isInteger(port) && port >= 1 && port <= 65535 ? port : fallback;
}

function readPort(prefix, fallback) {
    const option = process.argv.find((arg) => arg.startsWith(prefix));
    if (!option) return fallback;

    const port = Number(option.slice(prefix.length));
    if (!Number.isInteger(port) || port < 1 || port > 65535) {
        say(`x Port tidak valid pada ${prefix.slice(0, -1)}. Gunakan angka 1 sampai 65535.`);
        process.exit(1);
    }

    return port;
}

if (forcedIp && !isIPv4(forcedIp)) {
    say('x IP tidak valid. Gunakan alamat IPv4, misalnya --ip=192.168.1.20.');
    process.exit(1);
}

function lanIp() {
    const skip = /vethernet|virtual|vmware|vbox|loopback|bluetooth|wsl|docker|tailscale|zerotier|hyper-v/i;
    const wifi = /wi-?fi|wlan|wireless/i;
    const found = [];

    for (const [name, list] of Object.entries(networkInterfaces())) {
        if (skip.test(name)) continue;
        for (const i of list ?? []) {
            if (i.family === 'IPv4' && !i.internal && /^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/.test(i.address)) {
                found.push({ name, ip: i.address });
            }
        }
    }

    found.sort((a, b) => Number(wifi.test(b.name)) - Number(wifi.test(a.name)) || Number(b.ip.startsWith('192.168.')) - Number(a.ip.startsWith('192.168.')));

    return found[0] ?? null;
}

/** Isi/ganti satu kunci .env. Duplikat kunci yang sama dibuang, nilai pertama tidak lagi "menang" secara diam-diam. */
function setEnv(lines, key, value) {
    const re = new RegExp(`^\\s*${key}\\s*=`);
    let done = false;
    const out = [];

    for (const line of lines) {
        if (re.test(line)) {
            if (!done) out.push(`${key}=${value}`);
            done = true;
        } else {
            out.push(line);
        }
    }
    if (!done) out.push(`${key}=${value}`);

    return out;
}

function patchEnv(values) {
    if (!existsSync(ENV_FILE)) {
        say('x File .env tidak ditemukan. Jalankan: copy .env.example .env  lalu  php artisan key:generate');
        process.exit(1);
    }

    const raw = readFileSync(ENV_FILE, 'utf8');
    const eol = raw.includes('\r\n') ? '\r\n' : '\n';
    // Rapikan baris .env yang menjorok ("    DB_HOST=...") dan buang spasi di ujung.
    let lines = raw.split(/\r?\n/).map((l) => l.replace(/^\s+(?=[A-Z_][A-Z0-9_]*\s*=)/, '').replace(/\s+$/, ''));
    while (lines.length && lines[lines.length - 1] === '') lines.pop();

    for (const [k, v] of Object.entries(values)) lines = setEnv(lines, k, v);

    writeFileSync(ENV_FILE, lines.join(eol) + eol);

    return raw.match(/^\s*SEED_DEMO_PASSWORD\s*=\s*(.*)$/m)?.[1]?.trim() ?? '';
}

function openFirewall() {
    if (process.platform !== 'win32') return;

    const firewallPorts = flags.has('--dev') ? [...new Set([appPort, vitePort])] : [appPort];
    const ruleName = flags.has('--dev')
        ? `MINGLE dev ${appPort} ${vitePort}`
        : `MINGLE app ${appPort}`;
    const exists = spawnSync('netsh', ['advfirewall', 'firewall', 'show', 'rule', `name=${ruleName}`], { encoding: 'utf8' });
    if (exists.status === 0) return;

    const add = spawnSync('netsh', ['advfirewall', 'firewall', 'add', 'rule', `name=${ruleName}`, 'dir=in', 'action=allow', 'protocol=TCP', `localport=${firewallPorts.join(',')}`, 'profile=private'], { encoding: 'utf8' });

    if (add.status === 0) {
        say(`v Firewall Windows dibuka untuk jaringan Private (port ${appPort} dan ${vitePort}).`);
    } else {
        say('! Firewall belum dibuka (perlu hak Administrator). Buka PowerShell sebagai Administrator, lalu jalankan:');
        say(`  netsh advfirewall firewall add rule name="${ruleName}" dir=in action=allow protocol=TCP localport=${firewallPorts.join(',')} profile=private`);
    }
}

/**
 * mingle.css memakai `@theme inline { ... }`. Tanpa tanda @, Tailwind mengabaikannya diam-diam dan kelas seperti
 * text-brand-ink / bg-brand-soft tidak ter-generate (halaman tampil tanpa warna merek). Perbaiki otomatis.
 */
function checkCss() {
    const file = join(root, 'resources', 'css', 'mingle.css');
    if (!existsSync(file)) return;

    const css = readFileSync(file, 'utf8');
    if (/^theme inline\s*\{/m.test(css)) {
        writeFileSync(file, css.replace(/^theme inline(\s*\{)/m, '@theme inline$1'));
        say('v mingle.css diperbaiki: "theme inline" -> "@theme inline" (tanda @ hilang).');
    }
}

const sh = (cmd) => spawnSync(cmd, { cwd: root, stdio: 'inherit', shell: true });

if (flags.has('--fix-css')) {
    checkCss();
    say('v mingle.css sudah benar.');
    process.exit(0);
}

/* ---------------- reset ---------------- */
if (flags.has('--reset')) {
    if (!flags.has('--dry')) {
        patchEnv({
            ...BASE,
            APP_URL: `http://localhost:${DEFAULT_PORT}`,
            SERVER_HOST: '127.0.0.1',
            SERVER_PORT: String(DEFAULT_PORT),
            VITE_HMR_HOST: 'localhost',
            VITE_PORT: String(DEFAULT_VITE_PORT),
        });
    }
    say('v .env dikembalikan ke mode laptop (localhost). Jalankan: composer run dev');
    process.exit(0);
}

/* ---------------- mode HP ---------------- */
const lan = forcedIp ? { name: 'manual', ip: forcedIp } : lanIp();
if (!lan) {
    say('x IP Wi-Fi tidak ditemukan. Sambungkan laptop ke Wi-Fi atau aktifkan hotspot HP, lalu coba lagi.');
    process.exit(1);
}

const dev = flags.has('--dev');
if (dev && appPort === vitePort) {
    say(`x Port bentrok: Laravel dan Vite sama-sama akan memakai ${appPort}. Pilih --port dan --vite-port yang berbeda.`);
    process.exit(1);
}

const url = `http://${lan.ip}:${appPort}`;

say(`Jaringan : ${lan.name} (${lan.ip})`);
say(`Mode     : ${dev ? 'dev + HMR' : 'build (stabil)'}`);

if (flags.has('--dry')) {
    say(`Rencana  : APP_URL=${url}, SERVER_HOST=0.0.0.0, SERVER_PORT=${appPort}, VITE_HMR_HOST=${lan.ip}, VITE_PORT=${vitePort}`);
    say(`Alamat   : aplikasi ${url}${dev ? `, Vite HMR http://${lan.ip}:${vitePort}` : ''}`);
    say(`Jalankan : ${dev ? 'composer run dev' : 'npm run build lalu php artisan serve --host=0.0.0.0'}`);
    process.exit(0);
}

checkCss();

const demoPassword = patchEnv({
    ...BASE,
    APP_URL: url,
    SERVER_HOST: '0.0.0.0',
    SERVER_PORT: String(appPort),
    VITE_HMR_HOST: lan.ip,
    VITE_PORT: String(vitePort),
});

if (demoPassword === '' || demoPassword === 'isi-password-demo-lokal-anda') {
    say('! SEED_DEMO_PASSWORD kosong/bawaan README. Selama terbuka di Wi-Fi, ganti dengan password kuat lalu jalankan: php artisan migrate:fresh --seed');
}
openFirewall();

if (flags.has('--no-run')) {
    say('v .env sudah diatur. Server tidak dijalankan (--no-run).');
    process.exit(0);
}

say('');
say('==============================================================');
say(`  Alamat aplikasi (Wi-Fi sama): ${url}`);
if (dev) say(`  Vite HMR (jangan dibuka untuk aplikasi): http://${lan.ip}:${vitePort}`);
say('  Tekan Ctrl+C untuk berhenti. Ingat: jaringan umum/kampus tidak aman untuk ini.');
say('==============================================================');
say('');

for (const hotFile of ['hot', 'mingle-hot']) {
    const hotFilePath = join(root, 'public', hotFile);

    if (existsSync(hotFilePath)) {
        rmSync(hotFilePath);
    }
}

if (dev) {
    const child = spawn('composer run dev', { cwd: root, stdio: 'inherit', shell: true });
    child.on('exit', (code) => process.exit(code ?? 0));
} else {
    if (sh('npm run build').status !== 0) {
        say('x Build gagal. Perbaiki error di atas, lalu ulangi.');
        process.exit(1);
    }
    sh('php artisan config:clear');
    const child = spawn(`php artisan serve --host=0.0.0.0 --port=${appPort}`, { cwd: root, stdio: 'inherit', shell: true });
    child.on('exit', (code) => process.exit(code ?? 0));
}
