import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';
import { spawnSync } from 'node:child_process';
import { fileURLToPath, URL } from 'node:url';

function isCommandAvailable(command: string): boolean {
    try {
        const result = spawnSync(command, ['-v'], { stdio: 'ignore' });

        return result.status === 0;
    } catch {
        return false;
    }
}

const wayfinderCommand = process.env.WAYFINDER_COMMAND || 'php artisan wayfinder:generate';
const shouldUseWayfinder = isCommandAvailable(wayfinderCommand.split(' ')[0]);

if (!shouldUseWayfinder) {
    console.warn(
        '[vite.config] Wayfinder dev generation skipped because PHP was not found in PATH. Set WAYFINDER_COMMAND to a valid command if needed.'
    );
}

export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        inertia(),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        ...(shouldUseWayfinder
            ? [
                  wayfinder({
                      command: wayfinderCommand,
                      formVariants: true,
                  }),
              ]
            : []),
    ],
});
