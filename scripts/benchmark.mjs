// Skrip benchmark ringan (zero-dependency, Node.js 18+) untuk mengukur waktu respons dan concurrency MINGLE.
// Contoh penggunaan:
//   node scripts/benchmark.mjs --url=http://127.0.0.1:8000 --path=/katalog --concurrency=100 --requests=500

const args = Object.fromEntries(
    process.argv.slice(2).map((arg) => {
        const [k, v] = arg.replace(/^--/, '').split('=');
        return [k, v ?? 'true'];
    })
);

const baseUrl = (args.url ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const path = args.path ?? '/';
const concurrency = Math.max(1, Number(args.concurrency ?? 100));
const totalRequests = Math.max(concurrency, Number(args.requests ?? 300));
const target = `${baseUrl}${path}`;

const latencies = [];
let completed = 0;
let errors = 0;
const statusCounts = new Map();

let nextIndex = 0;
const startedAt = performance.now();

async function worker() {
    while (true) {
        const idx = nextIndex++;
        if (idx >= totalRequests) {
            return;
        }

        const t0 = performance.now();
        try {
            const res = await fetch(target, {
                headers: { Accept: 'text/html' },
                redirect: 'manual',
            });
            const ms = performance.now() - t0;
            latencies.push(ms);
            statusCounts.set(res.status, (statusCounts.get(res.status) ?? 0) + 1);
            if (res.status >= 500) {
                errors++;
            }
            await res.arrayBuffer();
        } catch {
            latencies.push(performance.now() - t0);
            errors++;
        } finally {
            completed++;
        }
    }
}

await Promise.all(Array.from({ length: concurrency }, () => worker()));
const totalSeconds = (performance.now() - startedAt) / 1000;

latencies.sort((a, b) => a - b);
const percentile = (p) => {
    if (latencies.length === 0) return 0;
    const idx = Math.min(latencies.length - 1, Math.floor((p / 100) * latencies.length));
    return latencies[idx];
};

const avg = latencies.reduce((a, b) => a + b, 0) / Math.max(1, latencies.length);

console.log(JSON.stringify({
    target,
    concurrency,
    totalRequests: completed,
    durationSeconds: Number(totalSeconds.toFixed(2)),
    throughputRps: Number((completed / Math.max(0.001, totalSeconds)).toFixed(2)),
    errorCount: errors,
    errorRatePercent: Number(((errors / Math.max(1, completed)) * 100).toFixed(2)),
    statusCounts: Object.fromEntries(statusCounts),
    latencyMs: {
        min: Number((latencies[0] ?? 0).toFixed(1)),
        avg: Number(avg.toFixed(1)),
        p50: Number(percentile(50).toFixed(1)),
        p95: Number(percentile(95).toFixed(1)),
        p99: Number(percentile(99).toFixed(1)),
        max: Number((latencies[latencies.length - 1] ?? 0).toFixed(1)),
    },
}, null, 2));
