import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import * as fs from 'node:fs';
import { defineConfig, type Plugin } from 'vite';

// The emoji picker (frimousse) loads Emojibase data from `${base}/emojibase/en/*.json`.
// Serve those files from node_modules in dev and copy them into the build, so
// production doesn't depend on a third-party CDN.
const EMOJIBASE_FILES = ['data.json', 'messages.json'];
const emojibaseFile = (file: string) =>
    `node_modules/emojibase-data/en/${file}`;

function emojibaseData(): Plugin {
    let ssr = false;

    return {
        name: 'emojibase-data',
        configResolved(config) {
            ssr = Boolean(config.build.ssr);
        },
        configureServer(server) {
            server.middlewares.use((req, res, next) => {
                const file = req.url
                    ?.split('?')[0]
                    .match(/\/emojibase\/en\/([a-z]+\.json)$/)?.[1];
                if (!file || !EMOJIBASE_FILES.includes(file)) return next();

                res.setHeader('Content-Type', 'application/json');
                fs.createReadStream(emojibaseFile(file)).pipe(res);
            });
        },
        generateBundle() {
            if (ssr) return;
            for (const file of EMOJIBASE_FILES) {
                this.emitFile({
                    type: 'asset',
                    fileName: `emojibase/en/${file}`,
                    source: fs.readFileSync(emojibaseFile(file)),
                });
            }
        },
    };
}

export default defineConfig(({ command }) => ({
    plugins: [
        laravel({
            hotFile: 'public/hot',
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.tsx',
            refresh: false,
        }),
        react(),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        emojibaseData(),
        // this is necessary for the "hot" file which contains the dev server url that laravel uses to attach the frontend to the vite server
        {
            name: 'patch-hot-file',
            enforce: 'post' as const,
            configureServer(server) {
                server.httpServer?.once('listening', () => {
                    const devUrl = process.env.VITE_DEV_URL;
                    if (devUrl) {
                        fs.writeFileSync('public/hot', `${devUrl}/vite`);
                    }
                });
            },
        },
    ],
    // dev server is proxied under /vite; production builds use laravel-vite-plugin's /build/
    base: command === 'serve' ? '/vite' : undefined,
    server: {
        cors: true,
        host: '0.0.0.0',
        port: 80,
        allowedHosts: true,
        // Watching agent worktrees' vendor/ (or storage/) exhausts inotify watchers (ENOSPC).
        watch: {
            ignored: ['**/.claude/**', '**/vendor/**', '**/storage/**'],
        },
        hmr: {
            host: process.env.VITE_DEV_URL?.replace(/^https?:\/\//, ''),
            protocol: 'wss',
            clientPort: 443,
        },
    },
    esbuild: {
        jsx: 'automatic',
    },
}));
