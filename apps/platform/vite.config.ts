import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        {
            name: 'amada-vida-pwa',
            apply: (config, { command }) =>
                command === 'build' && !config.build?.ssr,
            generateBundle(_, bundle) {
                const assets = Object.keys(bundle)
                    .filter(
                        (file) =>
                            file.startsWith('assets/') &&
                            /\.(?:js|css|woff2?|webp|png|svg)$/.test(file),
                    )
                    .sort()
                    .map((file) => `/build/${file}`);
                const worker = readFileSync(
                    new URL(
                        './resources/pwa/service-worker.js',
                        import.meta.url,
                    ),
                    'utf8',
                );
                const version = createHash('sha256')
                    .update(worker)
                    .update(JSON.stringify(assets))
                    .digest('hex')
                    .slice(0, 16);

                this.emitFile({
                    type: 'asset',
                    fileName: 'service-worker.js',
                    source: [
                        `const assetCache = ${JSON.stringify(`amada-vida-assets-${version}`)};`,
                        `const buildAssetPaths = ${JSON.stringify(assets)};`,
                        worker,
                    ].join('\n'),
                });
            },
        },
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
