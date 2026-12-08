import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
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
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/.worktrees/**',
                '**/vendor/**',
            ],
        },
    },
    // Frontend unit tests: `npm run test` (vp test), part of `composer check`.
    test: {
        include: ['tests/js/**/*.test.{ts,tsx}'],
        environment: 'node',
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
            // Skills written by Laravel Boost and the skills CLI: their
            // example files are not the project's code.
            '.claude/skills/**',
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
            // Claude Code rewrites it with two-space indents whenever it
            // saves a permission.
            '.claude/settings.json',
            // Written by Laravel Boost (boost:install and boost:update) and,
            // in the skills folders, by the skills CLI (npx skills add), which
            // would undo any reformatting.
            '.claude/skills/**',
            '.mcp.json',
            'boost.json',
            'CLAUDE.md',
            // Written by the skills CLI (npx skills add), which would undo
            // any reformatting.
            'skills-lock.json',
        ],
        // The starter kit's YAML files use two-space indents.
        overrides: [
            {
                files: ['*.yml', '*.yaml'],
                options: { tabWidth: 2 },
            },
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
