<?php

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Assert;
use Symfony\Component\Process\Process;

/*
 * The template owns this test. Rules and checks come only from the template:
 * a project keeps no rule files, no lint rules and no skills of its own, so
 * every project is held to the same standard. A project that needs a rule
 * raises it with the template. These tests refuse what a project adds and
 * check that Laravel Boost's own rule features stay off.
 *
 * The helpers are file-local, not in tests/Support, so a project cannot
 * replace them.
 */

/**
 * Names under a directory that are not in the allowed list. Files are listed
 * recursively by relative path, and dotfiles are skipped.
 *
 * @param  list<string>  $allowed
 * @return list<string>
 */
function projectRulesUnexpectedEntries(string $directory, array $allowed): array
{
    if (! is_dir($directory)) {
        return [];
    }

    $found = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        $relative = substr($file->getPathname(), strlen($directory) + 1);

        if (str_starts_with($file->getFilename(), '.')) {
            continue;
        }

        $found[] = $relative;
    }

    return array_values(array_diff($found, $allowed));
}

/**
 * Top-level names (files, folders or links) under a directory that are not
 * in the allowed list. Dotfiles are skipped.
 *
 * @param  list<string>  $allowed
 * @return list<string>
 */
function projectRulesUnexpectedTopLevel(string $directory, array $allowed): array
{
    if (! is_dir($directory)) {
        return [];
    }

    $names = array_filter(
        scandir($directory) ?: [],
        fn (string $name): bool => ! str_starts_with($name, '.'),
    );

    return array_values(array_diff($names, $allowed));
}

/**
 * The forbidden keys found directly inside the `lint: { ... }` object of a
 * Vite config. Strings and comments are ignored, and only keys at the
 * object's own depth count.
 *
 * @return list<string>
 */
function projectRulesLintProblems(string $viteConfig): array
{
    if (! preg_match('/\blint\s*:\s*\{/', $viteConfig, $match, PREG_OFFSET_CAPTURE)) {
        return [];
    }

    $start = $match[0][1] + strlen($match[0][0]);
    $length = strlen($viteConfig);
    $depth = 1;
    $body = '';

    for ($i = $start; $i < $length && $depth > 0; $i++) {
        $char = $viteConfig[$i];
        $next = $viteConfig[$i + 1] ?? '';

        if ($char === '/' && $next === '/') {
            $end = strpos($viteConfig, "\n", $i);
            $i = $end === false ? $length : $end;

            continue;
        }

        if ($char === '/' && $next === '*') {
            $end = strpos($viteConfig, '*/', $i + 2);
            $i = $end === false ? $length : $end + 1;

            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $literal = '';

            for ($i++; $i < $length && $viteConfig[$i] !== $char; $i++) {
                if ($viteConfig[$i] === '\\') {
                    $i++;
                }

                $literal .= $viteConfig[$i];
            }

            $isKey = preg_match('/\G\s*:/', $viteConfig, $unused, 0, $i + 1) === 1;
            $body .= $depth === 1 ? ($isKey ? " $literal" : ' ') : '';

            continue;
        }

        if ($char === '{' || $char === '[' || $char === '(') {
            $depth++;

            continue;
        }

        if ($char === '}' || $char === ']' || $char === ')') {
            $depth--;

            continue;
        }

        if ($depth === 1) {
            $body .= $char;
        }
    }

    preg_match_all('/\b(plugins|jsPlugins|rules|overrides|categories)\s*:/', $body, $keys);

    return array_values(array_unique($keys[1]));
}

test('has no .ai/rules folder', function () {
    $root = dirname(__DIR__, 2);

    Assert::assertDirectoryDoesNotExist(
        "$root/.ai/rules",
        'Remove .ai/rules: a project keeps no rules of its own; raise the rule with the template.',
    );
});

test('has only the template\'s guideline files', function () {
    $root = dirname(__DIR__, 2);

    $extra = projectRulesUnexpectedEntries("$root/.ai/guidelines", ['project.md', 'deployments/core.blade.php']);

    Assert::assertSame([], $extra, 'Remove from .ai/guidelines: '.implode(', ', $extra).'. A project keeps no guidelines of its own; raise the rule with the template.');
});

test('has only the template\'s own skills', function () {
    $root = dirname(__DIR__, 2);

    $extra = projectRulesUnexpectedTopLevel("$root/.ai/skills", ['quality-check', 'page-design', 'template-sync']);

    Assert::assertSame([], $extra, 'Remove from .ai/skills: '.implode(', ', $extra).'. A project keeps no skills of its own; raise the skill with the template.');
});

test('installs no skill of its own', function (string $agentDirectory) {
    $root = dirname(__DIR__, 2);
    $locked = array_keys(json_decode((string) file_get_contents("$root/skills-lock.json"), true)['skills'] ?? []);
    $boost = json_decode((string) file_get_contents("$root/boost.json"), true)['skills'] ?? [];
    $own = projectRulesUnexpectedTopLevel("$root/.ai/skills", []);

    $extra = projectRulesUnexpectedTopLevel("$root/$agentDirectory", [...$locked, ...$boost, ...$own]);

    Assert::assertSame([], $extra, "Remove from $agentDirectory: ".implode(', ', $extra).'. A project installs no skill of its own; raise the skill with the template.');
})->with(['.claude/skills']);

test('sets no lint rules of its own', function () {
    $root = dirname(__DIR__, 2);

    $keys = projectRulesLintProblems((string) file_get_contents("$root/vite.config.ts"));

    Assert::assertSame([], $keys, 'Remove from the lint block of vite.config.ts: '.implode(', ', $keys).'. A project sets no lint rules of its own; raise the rule with the template.');

    foreach (['.oxlintrc.json', 'oxlint.json', 'oxlint.config.ts'] as $file) {
        Assert::assertFileDoesNotExist("$root/$file", "Remove $file: a project sets no lint rules of its own; raise the rule with the template.");
    }
});

test('keeps Boost from writing project rules', function () {
    $root = dirname(__DIR__, 2);
    $config = require "$root/config/boost.php";

    $message = 'config/boost.php is the template\'s: take it as the template writes it, and raise any change with the template.';

    Assert::assertFalse($config['rules']['enabled'] ?? null, $message);
    Assert::assertFalse($config['rules']['scoped_guidelines'] ?? null, $message);
    Assert::assertContains('infer-conventions', $config['skills']['exclude'] ?? [], $message);

    $lines = array_filter(
        explode("\n", (string) file_get_contents("$root/config/boost.php")),
        fn (string $line): bool => str_contains($line, 'enabled') || str_contains($line, 'scoped_guidelines'),
    );

    Assert::assertStringNotContainsString('env(', implode("\n", $lines), $message);
});

/**
 * The hand fixes the template makes to app.css that a project must keep.
 *
 * @return list<string>
 */
function projectRulesCssProblems(string $css): array
{
    $flat = trim((string) preg_replace('/\s+/', ' ', $css));
    $problems = [];

    $themes = preg_match_all('/@theme(\s+inline)?\s*\{/', $flat);

    if ($themes !== 1) {
        $problems[] = "app.css needs exactly one @theme block, found $themes";
    }

    $cjk = ['PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', 'Noto Sans SC'];
    $fontsOk = false;

    if (preg_match('/--font-sans:([^;]*);/', $flat, $font)) {
        $items = array_map(
            fn (string $item): string => trim($item, " '\""),
            explode(',', $font[1]),
        );
        $fontsOk = array_slice($items, 1, 4) === $cjk;
    }

    if (! $fontsOk) {
        $problems[] = '--font-sans needs the CJK fallback right after its first family';
    }

    $base = '';

    if (preg_match('/@layer base \{(.*)$/', $flat, $layer)) {
        $base = $layer[1];
    }

    if (! preg_match('/\bbody \{[^}]*font-variant-numeric: tabular-nums;/', $base)) {
        $problems[] = 'body needs font-variant-numeric: tabular-nums in @layer base';
    }

    if (! preg_match('/button:not\(:disabled\)[^{}]*\{[^}]*cursor: pointer;/', $base)) {
        $problems[] = 'buttons need the pointer cursor rule in @layer base';
    }

    return $problems;
}

test('has the template\'s hand fixes in app.css', function () {
    $root = dirname(__DIR__, 2);

    $problems = projectRulesCssProblems((string) file_get_contents("$root/resources/css/app.css"));

    Assert::assertSame([], $problems, 'resources/css/app.css lost the template\'s hand fixes ('.implode('; ', $problems).'). Put them back as the template\'s version writes them: `git show template/main:resources/css/app.css` prints it.');
});

/**
 * PHP files, by path relative to $root, that call Pest's architecture
 * function: under tests/ and under each module's own tests directory,
 * which a project runs as well. The template's tests/Unit/ArchTest.php is
 * the only architecture test, and tests/Unit/ProjectRulesTest.php is left
 * out because it names the call.
 *
 * @return list<string>
 */
function projectRulesArchTestFiles(string $root): array
{
    $found = [];

    foreach (['tests', ...array_map(fn (string $directory): string => substr($directory, strlen($root) + 1), glob("$root/app-modules/*/tests", GLOB_ONLYDIR) ?: [])] as $testsDirectory) {
        if (! is_dir("$root/$testsDirectory")) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator("$root/$testsDirectory", FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);

            if ($file->getExtension() !== 'php' || in_array($relative, ['tests/Unit/ArchTest.php', 'tests/Unit/ProjectRulesTest.php'], true)) {
                continue;
            }

            if (preg_match('/(^|[^A-Za-z0-9_$>])arch\(/m', (string) file_get_contents($file->getPathname())) === 1) {
                $found[] = $relative;
            }
        }
    }

    sort($found);

    return $found;
}

test('has no architecture tests of its own', function () {
    $root = dirname(__DIR__, 2);

    $files = projectRulesArchTestFiles($root);

    Assert::assertSame([], $files, 'Remove '.implode(', ', $files).': tests/Unit/ArchTest.php is the only architecture test, and a project adds no arch() test of its own; raise the rule with the template.');
});

test('finds arch() tests in the project and its modules', function () {
    $root = sys_get_temp_dir().'/project-rules-arch-'.bin2hex(random_bytes(4));
    $files = [
        'tests/Unit/ArchTest.php' => "<?php\narch()->preset()->php();\n",
        'tests/Feature/LayersTest.php' => "<?php\narch()->expect('App')->not->toUse('Modules');\n",
        'app-modules/crm/tests/Unit/BoundaryTest.php' => "<?php\narch()->expect('Modules')->toBeClasses();\n",
        'app-modules/crm/tests/Unit/DealTest.php' => "<?php\ntest('closes a deal', fn () => expect(true)->toBeTrue());\n",
        'app-modules/crm/tests/Unit/ArchTest.php' => "<?php\narch()->preset()->laravel();\n",
    ];

    foreach ($files as $path => $contents) {
        is_dir(dirname("$root/$path")) || mkdir(dirname("$root/$path"), 0777, true);
        file_put_contents("$root/$path", $contents);
    }

    try {
        expect(projectRulesArchTestFiles($root))->toBe([
            'app-modules/crm/tests/Unit/ArchTest.php',
            'app-modules/crm/tests/Unit/BoundaryTest.php',
            'tests/Feature/LayersTest.php',
        ]);
    } finally {
        (new Filesystem)->deleteDirectory($root);
    }
});

/**
 * What opens a visible browser, as `relative/path: matched text`: Pest's
 * headed and debug modes in tests under tests/ and each module's tests
 * directory, and the same flags in composer.json and the workflows.
 * tests/Unit/ProjectRulesTest.php is left out because it names them.
 *
 * @return list<string>
 */
function projectRulesHeadedBrowserUses(string $root): array
{
    $files = glob("$root/.github/workflows/*.yml") ?: [];
    is_file("$root/composer.json") && $files[] = "$root/composer.json";

    foreach (['tests', ...array_map(fn (string $directory): string => substr($directory, strlen($root) + 1), glob("$root/app-modules/*/tests", GLOB_ONLYDIR) ?: [])] as $testsDirectory) {
        if (! is_dir("$root/$testsDirectory")) {
            continue;
        }

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$testsDirectory", FilesystemIterator::SKIP_DOTS)) as $file) {
            $file->getExtension() === 'php' && $files[] = $file->getPathname();
        }
    }

    $found = [];

    foreach ($files as $path) {
        $relative = substr($path, strlen($root) + 1);

        if ($relative === 'tests/Unit/ProjectRulesTest.php') {
            continue;
        }

        preg_match_all('/->headed\(|->debug\(|--headed|--debug/', (string) file_get_contents($path), $matches);

        foreach (array_unique($matches[0]) as $match) {
            $found[] = "$relative: $match";
        }
    }

    sort($found);

    return $found;
}

test('finds what opens a visible browser', function () {
    $root = sys_get_temp_dir().'/project-rules-headed-'.bin2hex(random_bytes(4));
    $files = [
        'tests/Browser/ATest.php' => "<?php\nvisit('/')->debug();\n",
        'app-modules/crm/tests/Browser/BTest.php' => "<?php\npest()->browser()->headed();\n",
        'composer.json' => "{\"scripts\": {\"check:browser\": \"php artisan test --headed\"}}\n",
        '.github/workflows/check.yml' => "jobs:\n  check:\n    steps:\n      - run: composer check:browser --debug\n",
        'tests/Unit/ProjectRulesTest.php' => "<?php\n// ->headed(\n",
        'tests/Browser/CleanTest.php' => "<?php\nvisit('/')->assertSee('x');\n",
    ];

    foreach ($files as $path => $contents) {
        is_dir(dirname("$root/$path")) || mkdir(dirname("$root/$path"), 0777, true);
        file_put_contents("$root/$path", $contents);
    }

    try {
        expect(projectRulesHeadedBrowserUses($root))->toBe([
            '.github/workflows/check.yml: --debug',
            'app-modules/crm/tests/Browser/BTest.php: ->headed(',
            'composer.json: --headed',
            'tests/Browser/ATest.php: ->debug(',
        ]);
    } finally {
        (new Filesystem)->deleteDirectory($root);
    }
});

test('opens no visible browser in tests, scripts or workflows', function () {
    $uses = projectRulesHeadedBrowserUses(dirname(__DIR__, 2));

    Assert::assertSame([], $uses, 'Remove '.implode(', ', $uses).': a visible browser window interrupts whoever is at the machine. Browser tests and `composer screenshots` run headless; read the screenshots in tests/Browser/Screenshots/pages instead.');
});

test('keeps the tools that open a visible browser denied', function () {
    $settings = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/.claude/settings.json'), true);

    $required = [
        'mcp__claude-in-chrome__*',
        'mcp__plugin_superpowers-chrome_chrome__*',
        'Skill(superpowers-chrome:browsing)',
        'Skill(superpowers-chrome:browsing *)',
        'Agent(superpowers-chrome:browser-user)',
        'Agent(browser-user)',
        'Bash(chrome-ws *)',
        'Bash(open -a *Chrome*)',
        'Bash(open -a *Chromium*)',
        'Bash(open http://*)',
        'Bash(open https://*)',
        'Bash(npx playwright open *)',
        'Bash(npx playwright codegen *)',
        'Bash(npx playwright show-report *)',
        'Bash(npx playwright show-trace *)',
        'Bash(* --headed*)',
        'Bash(* --debug*)',
    ];

    $missing = array_values(array_diff($required, $settings['permissions']['deny'] ?? []));

    Assert::assertSame([], $missing, '.claude/settings.json lost these permissions.deny entries: '.implode(', ', $missing).'. They keep AI tools from opening a visible browser; a template sync puts them back.');
});

test('keeps pint.json as the template writes it', function () {
    $root = dirname(__DIR__, 2);

    Assert::assertSame(
        ['preset' => 'laravel'],
        json_decode((string) file_get_contents("$root/pint.json"), true),
        'pint.json is the template\'s: it holds only {"preset": "laravel"}. Restore it, and raise any Pint rule with the template.',
    );
});

/**
 * What a project changed in phpstan.neon that loosens the template's setup.
 * The file is read as text, line by line, so any valid neon passes through.
 *
 * @return list<string>
 */
function projectRulesPhpstanProblems(string $neon): array
{
    $problems = [];

    $hasListItem = fn (string $item): bool => preg_match('/^\s*-\s*[\'"]?'.preg_quote($item, '/').'[\'"]?\s*(#.*)?$/m', $neon) === 1;

    $level = preg_match('/^\s*level:\s*[\'"]?(\w+)/m', $neon, $match) === 1 ? $match[1] : '';

    if ($level !== 'max' && (! ctype_digit($level) || (int) $level < 7)) {
        $problems[] = 'level must stay at 7 or higher';
    }

    foreach (['vendor/larastan/larastan/extension.neon', 'vendor/nesbot/carbon/extension.neon'] as $required) {
        if (! $hasListItem($required)) {
            $problems[] = "includes must keep $required";
        }
    }

    if (preg_match('/^\s*-\s*[^#\n]*baseline[^#\n]*\.neon/mi', $neon) === 1) {
        $problems[] = 'remove the baseline include';
    }

    foreach (['ignoreErrors', 'excludePaths'] as $key) {
        if (preg_match('/^\s*'.$key.'\s*:/m', $neon) === 1) {
            $problems[] = "remove parameters.$key";
        }
    }

    foreach (['app/', 'bootstrap/app.php', 'config/', 'database/', 'routes/'] as $path) {
        if (! $hasListItem($path)) {
            $problems[] = "paths must keep $path";
        }
    }

    return $problems;
}

test('does not loosen PHPStan', function () {
    $root = dirname(__DIR__, 2);

    $problems = projectRulesPhpstanProblems((string) file_get_contents("$root/phpstan.neon"));

    Assert::assertSame([], $problems, 'phpstan.neon loosens the template\'s setup ('.implode('; ', $problems).'). A project may only add to paths; silence a single line with an inline @phpstan-ignore and its reason, and raise any other change with the template.');
});

test('lists only allowed skills in boost.json', function () {
    $root = dirname(__DIR__, 2);
    $listed = json_decode((string) file_get_contents("$root/boost.json"), true)['skills'] ?? [];

    $script = <<<'PHP'
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo json_encode($app->make(Laravel\Boost\Install\SkillComposer::class)->skills()
            ->reject(fn (Laravel\Boost\Install\Skill $skill): bool => $skill->custom)
            ->keys()
            ->all());
        PHP;

    $process = new Process([PHP_BINARY, '-r', $script], $root);
    $process->run();

    Assert::assertTrue($process->isSuccessful(), 'Could not ask Boost for its skills: '.$process->getErrorOutput());

    $provided = json_decode($process->getOutput(), true);

    $extra = array_values(array_diff($listed, $provided, ['page-design', 'quality-check', 'template-sync']));

    Assert::assertSame([], $extra, 'Remove from the skills of boost.json: '.implode(', ', $extra).'. A project adds no skill of its own, and Boost lists only the skills of the packages it has; raise the skill with the template.');
});

test('finds what loosens phpstan.neon', function (string $neon, array $expected) {
    expect(projectRulesPhpstanProblems($neon))->toBe($expected);
})->with(function () {
    $template = file_get_contents(dirname(__DIR__, 2).'/phpstan.neon');
    $valid = "includes:\n\t- vendor/larastan/larastan/extension.neon\n\t- vendor/nesbot/carbon/extension.neon\n\n"
        ."services:\n\t- '@foo'\n\nparameters:\n\ttmpDir: %currentWorkingDirectory%/storage\n\tpaths:\n"
        ."\t\t- app/\n\t\t- bootstrap/app.php\n\t\t- config/\n\t\t- database/\n\t\t- routes/\n\t\t- extra/\n\tlevel: max\n";

    return [
        'the template\'s own file' => [$template, []],
        'percent, @, tabs, level max, extra path' => [$valid, []],
        'lower level' => [str_replace('level: 7', 'level: 6', $template), ['level must stay at 7 or higher']],
        'ignoreErrors' => ["$template\n    ignoreErrors:\n        - '#x#'\n", ['remove parameters.ignoreErrors']],
        'excludePaths' => ["$template\n    excludePaths:\n        - app/\n", ['remove parameters.excludePaths']],
        'baseline include' => ["$template\nincludes:\n    - phpstan-baseline.neon\n", ['remove the baseline include']],
        'missing include' => [str_replace('    - vendor/nesbot/carbon/extension.neon', '', $template), ['includes must keep vendor/nesbot/carbon/extension.neon']],
        'missing path' => [str_replace('        - routes/', '', $template), ['paths must keep routes/']],
    ];
});
