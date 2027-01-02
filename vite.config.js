
import { defineConfig, loadEnv } from 'vite';
import { networkInterfaces } from 'node:os';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

function getLanIpv4() {
    const ignoredInterfaces = /vethernet|virtual|vmware|vbox|loopback|bluetooth|wsl|docker|tailscale|zerotier|hyper-v/i;
    const wifiInterface = /wi-?fi|wlan|wireless/i;
    const addresses = [];

    for (const [name, interfaces] of Object.entries(networkInterfaces())) {
        if (ignoredInterfaces.test(name)) {
            continue;
        }

        for (const networkInterface of interfaces ?? []) {
            if (
                networkInterface.family === 'IPv4'
                && !networkInterface.internal
                && /^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/.test(networkInterface.address)
            ) {
                addresses.push({
                    name,
                    address: networkInterface.address,
                });
            }
        }
    }

    addresses.sort((first, second) => (
        Number(wifiInterface.test(second.name)) - Number(wifiInterface.test(first.name))
        || Number(second.address.startsWith('192.168.')) - Number(first.address.startsWith('192.168.'))
    ));

    return addresses[0]?.address;
}

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const devServerHost = process.env.VITE_DEV_SERVER_HOST
        || env.VITE_DEV_SERVER_HOST
        || getLanIpv4()
        || process.env.VITE_HMR_HOST
        || env.VITE_HMR_HOST
        || '127.0.0.1';
    const devServerPort = Number(process.env.VITE_PORT ?? env.VITE_PORT ?? 5173);
    const appPort = Number(process.env.SERVER_PORT ?? env.SERVER_PORT ?? 8000);
    const devServerOrigin = `http://${devServerHost}:${devServerPort}`;

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            hotFile: 'public/mingle-hot',
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600],
                    }),
                ],
            }),
            tailwindcss(),
        ],

        server: {
            host: '0.0.0.0',
            port: devServerPort,
            strictPort: true,
            origin: devServerOrigin,

            cors: {
                origin: [
                    `http://${devServerHost}:${appPort}`,
                    `http://127.0.0.1:${appPort}`,
                    `http://localhost:${appPort}`,
                ],
            },

            hmr: {
                host: devServerHost,
            },
        },
    };
});
