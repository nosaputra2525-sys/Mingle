
// Executed with Node.js; kept as a comment so it remains valid if the file has a leading BOM.

import { spawn, spawnSync } from 'node:child_process';
import { delimiter, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const args = process.argv.slice(2);

const env = {
    ...process.env,
    PHP_INI_SCAN_DIR:
        join(root, 'scripts', 'php') +
        (process.env.PHP_INI_SCAN_DIR
            ? delimiter + process.env.PHP_INI_SCAN_DIR
            : '')
};

// Periksa konfigurasi PHP yang benar-benar aktif
const check = spawnSync(
    'php',
    [
        '-r',
        'echo "INI=" . (php_ini_loaded_file() ?: "(none)") . PHP_EOL; echo "UPLOAD=" . ini_get("upload_max_filesize") . PHP_EOL; echo "POST=" . ini_get("post_max_size") . PHP_EOL; echo "SCANNED=" . php_ini_scanned_files() . PHP_EOL;'
    ],
    {
        cwd: root,
        env,
        encoding: 'utf8',
        shell: false
    }
);

if (check.error || check.status !== 0) {
    console.error('Gagal memeriksa PHP:', check.error || check.stderr);
    process.exit(1);
}

console.log('PHP aktif:\n' + check.stdout);

// Bersihkan konfigurasi Laravel
const clear = spawnSync(
    'php',
    ['artisan', 'config:clear'],
    { cwd: root, env, stdio: 'inherit', shell: false }
);

if (clear.status !== 0) {
    console.error('Gagal membersihkan konfigurasi Laravel.');
    process.exit(clear.status ?? 1);
}

// Jalankan Laravel
const child = spawn(
    'php',
    ['artisan', 'serve', ...args],
    { cwd: root, env, stdio: 'inherit', shell: false }
);

child.on('error', (error) => {
    console.error('Gagal menjalankan Laravel:', error);
    process.exit(1);
});

child.on('exit', (code) => {
    process.exit(code ?? 1);
});
