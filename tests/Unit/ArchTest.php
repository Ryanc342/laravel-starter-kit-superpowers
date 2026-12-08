<?php

use Composer\Autoload\ClassLoader;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Pest\Arch\Repositories\ObjectsRepository;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\ExpectationFailedException;

/*
 * Pest's built-in architecture presets: no debugging leftovers (dd, dump,
 * var_dump, ray), no unsafe functions (eval, exec, md5, unserialize), and
 * the Laravel conventions for where classes live and how they are named.
 * They run over every namespace Composer autoloads outside vendor/ and the
 * root tests/, so their function bans reach modules too.
 *
 * Modules (app-modules/<module>, `Modules\<Module>\`, installed by Composer)
 * get three rules more, skipped when there is no module: they follow the
 * same Laravel conventions, the core uses nothing in them, and they use
 * each other only through `Contracts` and `Events`. The tests below the
 * rules prove each one on fixture modules in a temporary directory.
 */

arch()->preset()->php();

arch()->preset()->security();

arch()->preset()->laravel();

/**
 * Composer's class loader, the one the suite autoloads with.
 */
function archLoader(): ClassLoader
{
    return require dirname(__DIR__, 2).'/vendor/autoload.php';
}

/**
 * The modules Composer installed from $modulesDirectory, by namespace
 * (`Modules\Crm`), sorted: the loader's `Modules\<Name>\` namespaces with a
 * directory inside $modulesDirectory. Composer installs a module as a
 * symlink in vendor/modules, so the directory is compared by its real path.
 * A module whose src/ does not exist yet has nothing to check and is left
 * out.
 *
 * @return list<string>
 */
function archModules(ClassLoader $loader, string $modulesDirectory): array
{
    $modulesPath = realpath($modulesDirectory);

    if ($modulesPath === false) {
        return [];
    }

    $modules = [];

    foreach ($loader->getPrefixesPsr4() as $prefix => $directories) {
        if (preg_match('/^Modules\\\\[A-Za-z0-9_]+\\\\$/', $prefix) !== 1) {
            continue;
        }

        foreach ($directories as $directory) {
            $path = realpath($directory);

            if ($path !== false && str_starts_with($path, $modulesPath.DIRECTORY_SEPARATOR)) {
                $modules[] = rtrim($prefix, '\\');

                break;
            }
        }
    }

    sort($modules);

    return $modules;
}

/**
 * A message for each module in $modulesDirectory that no rule would see:
 * one whose composer.json maps namespaces the loader does not know (Composer
 * has not installed it), and one the loader reads from a copy rather than
 * from app-modules (a path repository with symlinking off copies it into
 * vendor/, which every architecture rule skips).
 *
 * @return list<string>
 */
function archModulesNotInstalled(ClassLoader $loader, string $modulesDirectory): array
{
    $modulesPath = realpath($modulesDirectory);
    $prefixes = $loader->getPrefixesPsr4();
    $messages = [];

    foreach (glob($modulesDirectory.'/*/composer.json') ?: [] as $composerFile) {
        /** @var array{name?: string, autoload?: array{psr-4?: array<string, string>}} $composer */
        $composer = json_decode((string) file_get_contents($composerFile), true) ?: [];
        $namespaces = array_values(array_intersect(array_keys($composer['autoload']['psr-4'] ?? []), array_keys($prefixes)));
        $directory = basename(dirname($composerFile));
        $package = $composer['name'] ?? "modules/$directory";

        if ($namespaces === []) {
            $messages[] = "app-modules/$directory is not installed, so no rule checks it. Run `composer update $package`.";

            continue;
        }

        $readFrom = array_filter(array_map(
            fn (string $path): string|false => realpath($path),
            array_merge(...array_map(fn (string $namespace): array => $prefixes[$namespace], $namespaces)),
        ));
        $readFromModules = array_filter($readFrom, fn (string $path): bool => $modulesPath !== false && str_starts_with($path, $modulesPath.DIRECTORY_SEPARATOR));

        if ($readFrom !== [] && $readFromModules === []) {
            $messages[] = "app-modules/$directory is installed as a copy, so no rule checks it and the app runs the copy, not your edits. Install it as a symlink (the path repository's \"symlink\" option, on by default) and run `composer update $package`.";
        }
    }

    return $messages;
}

/**
 * Runs an architecture expectation and, when it fails, puts the rule it
 * enforces before Pest's message and the fix after it.
 *
 * @param  Closure(): mixed  $expectation
 */
function archBecause(string $rule, string $fix, Closure $expectation): void
{
    try {
        // Pest checks an architecture expectation when it is destroyed.
        $pending = $expectation();
        unset($pending);
    } catch (AssertionFailedError $failure) {
        throw new ExpectationFailedException("$rule: {$failure->getMessage()} $fix");
    }
}

/**
 * What a rule about using a module looks at: its src/, its factories and
 * its seeders. Pest finds a namespace's files only through a loader prefix
 * the namespace starts with, and a module's factories and seeders have
 * prefixes of their own, so `Modules\<Module>\` alone never reaches them.
 *
 * @return list<string>
 */
function archModuleTargets(string $module): array
{
    return ["$module\\", "$module\\Database\\Factories\\", "$module\\Database\\Seeders\\"];
}

/**
 * The core (every autoloaded namespace outside the modules: App, the root
 * Database\Factories and Database\Seeders) uses nothing in a module, not
 * even its Contracts or Events.
 *
 * @param  list<string>  $modules
 */
function archAssertCoreUsesNoModule(array $modules): void
{
    $moduleNamespaces = array_map(fn (string $module): string => "$module\\", $modules);

    foreach ($modules as $module) {
        archBecause(
            'The core uses a module',
            'The core knows modules only through the manifest or registry they register; move the dependency behind it.',
            fn () => expect(archModuleTargets($module))->toOnlyBeUsedIn($moduleNamespaces),
        );
    }
}

/**
 * A module's internals are used only by the module itself: other modules
 * use only its Contracts and Events namespaces.
 *
 * @param  list<string>  $modules
 */
function archAssertModuleBoundaries(array $modules): void
{
    foreach ($modules as $module) {
        archBecause(
            "Only $module itself may use its internals",
            "Modules use each other only through Contracts and Events; expose what the other module needs in $module\\Contracts or $module\\Events.",
            fn () => expect(archModuleTargets($module))->toOnlyBeUsedIn(["$module\\"])->ignoring(["$module\\Contracts\\", "$module\\Events\\"]),
        );
    }
}

/**
 * The Laravel conventions Pest's laravel preset checks in App, restated for
 * each module: vendor/pestphp/pest/src/ArchPresets/Laravel.php with App
 * replaced by the module's namespace. Its function bans (dd, dump, env,
 * exit, ray) are left out: the presets already apply them to every
 * namespace Composer autoloads, modules included. Compare this list with
 * the preset when Pest is upgraded.
 *
 * @param  list<string>  $modules
 */
function archAssertModuleConventions(array $modules): void
{
    foreach ($modules as $module) {
        $m = "$module\\";
        $outside = fn (string ...$namespaces): array => [...array_map(fn (string $namespace): string => "$m$namespace\\", $namespaces), "{$m}Database\\", "{$m}Tests\\"];

        $expectations = [
            fn () => expect("{$m}Traits\\")->toBeTraits(),
            fn () => expect("{$m}Concerns\\")->toBeTraits(),
            fn () => expect($m)->not->toBeEnums()->ignoring($outside('Enums')),
            fn () => expect("{$m}Enums\\")->toBeEnums()->ignoring("{$m}Enums\\Concerns\\"),
            fn () => expect("{$m}Features\\")->toBeClasses()->ignoring("{$m}Features\\Concerns\\"),
            fn () => expect("{$m}Features\\")->toHaveMethod('resolve')->ignoring("{$m}Features\\Concerns\\"),
            fn () => expect("{$m}Exceptions\\")->classes()->toImplement('Throwable')->ignoring("{$m}Exceptions\\Handler"),
            fn () => expect($m)->not->toImplement(Throwable::class)->ignoring($outside('Exceptions')),
            fn () => expect("{$m}Http\\Middleware\\")->classes()->toHaveMethod('handle'),
            fn () => expect("{$m}Models\\")->classes()->toExtend('Illuminate\Database\Eloquent\Model')->ignoring("{$m}Models\\Scopes\\"),
            fn () => expect("{$m}Models\\")->classes()->not->toHaveSuffix('Model'),
            fn () => expect($m)->not->toExtend('Illuminate\Database\Eloquent\Model')->ignoring($outside('Models')),
            fn () => expect("{$m}Http\\Requests\\")->classes()->toHaveSuffix('Request'),
            fn () => expect("{$m}Http\\Requests\\")->classes()->toExtend('Illuminate\Foundation\Http\FormRequest'),
            fn () => expect("{$m}Http\\Requests\\")->toHaveMethod('rules'),
            fn () => expect($m)->not->toExtend('Illuminate\Foundation\Http\FormRequest')->ignoring($outside('Http\\Requests')),
            fn () => expect("{$m}Console\\Commands\\")->classes()->toHaveSuffix('Command'),
            fn () => expect("{$m}Console\\Commands\\")->classes()->toExtend('Illuminate\Console\Command'),
            fn () => expect("{$m}Console\\Commands\\")->classes()->toHaveMethod('handle'),
            fn () => expect($m)->not->toExtend('Illuminate\Console\Command')->ignoring($outside('Console\\Commands')),
            fn () => expect("{$m}Mail\\")->classes()->toExtend('Illuminate\Mail\Mailable'),
            fn () => expect("{$m}Mail\\")->classes()->toImplement('Illuminate\Contracts\Queue\ShouldQueue'),
            fn () => expect($m)->not->toExtend('Illuminate\Mail\Mailable')->ignoring($outside('Mail')),
            fn () => expect("{$m}Jobs\\")->classes()->toImplement('Illuminate\Contracts\Queue\ShouldQueue'),
            fn () => expect("{$m}Jobs\\")->classes()->toHaveMethod('handle'),
            fn () => expect("{$m}Listeners\\")->toHaveMethod('handle'),
            fn () => expect("{$m}Notifications\\")->classes()->toExtend('Illuminate\Notifications\Notification'),
            fn () => expect($m)->not->toExtend('Illuminate\Notifications\Notification')->ignoring($outside('Notifications')),
            fn () => expect("{$m}Providers\\")->toHaveSuffix('ServiceProvider'),
            fn () => expect("{$m}Providers\\")->classes()->toExtend('Illuminate\Support\ServiceProvider'),
            fn () => expect("{$m}Providers\\")->not->toBeUsed(),
            fn () => expect($m)->not->toExtend('Illuminate\Support\ServiceProvider')->ignoring($outside('Providers')),
            fn () => expect($m)->not->toHaveSuffix('ServiceProvider')->ignoring($outside('Providers')),
            fn () => expect($m)->not->toHaveSuffix('Controller')->ignoring($outside('Http\\Controllers')),
            fn () => expect("{$m}Http\\Controllers\\")->classes()->toHaveSuffix('Controller'),
            fn () => expect("{$m}Http\\")->toOnlyBeUsedIn(["{$m}Http\\", "{$m}Providers\\"]),
            fn () => expect("{$m}Http\\Controllers\\")->not->toHavePublicMethodsBesides(['__construct', '__invoke', 'index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'middleware']),
            fn () => expect("{$m}Policies\\")->classes()->toHaveSuffix('Policy'),
            fn () => expect("{$m}Attributes\\")->classes()->toImplement('Illuminate\Contracts\Container\ContextualAttribute')->toHaveAttribute('Attribute')->toHaveMethod('resolve'),
        ];

        foreach ($expectations as $expectation) {
            archBecause(
                "$module breaks a Laravel convention that the laravel preset checks in app/",
                'Put the class where Laravel expects it and name it as Laravel does.',
                $expectation,
            );
        }
    }
}

/**
 * Sets Pest's cache of autoloaded namespaces aside. Pest reads the loader's
 * namespaces once, so namespaces a fixture registers later stay invisible
 * to it until the cache is rebuilt.
 */
function archResetObjects(): void
{
    Closure::bind(static function (): void {
        ObjectsRepository::$instance = null;
    }, null, ObjectsRepository::class)();
}

/**
 * Where archFixture() writes the fixture of the given id: inside the
 * project, under storage/framework/testing (which git ignores), so Pest
 * prints its file paths relative to the project as it does for real code.
 */
function archFixtureRoot(string $id): string
{
    return dirname(__DIR__, 2)."/storage/framework/testing/arch-fixture-$id";
}

/**
 * Writes fixture files under archFixtureRoot($id) and registers them on
 * Composer's loader the way Composer installs a module: every
 * `app-modules/<dir>/` path as `Modules\<Studly dir>\` (its `src/`, and its
 * `database/factories/` and `database/seeders/`), unless the dir is listed
 * in $uninstalled, and a `core/` path as the stand-in core namespace
 * `ArchFixtureCore<id>\`. A dir listed in $copied is also written to
 * `vendor/modules/<dir>/` and registered from there, the way Composer
 * installs a path repository with symlinking off. Classes stay loaded after
 * a test, so each test passes an $id of its own and puts it in every name.
 * The fixture is recorded before anything is written, so cleanup removes
 * whatever a failed write left behind.
 *
 * @param  array<string, string>  $files  path relative to the root ⇒ PHP source
 * @param  list<string>  $uninstalled  module dirs left unregistered
 * @param  list<string>  $copied  module dirs registered from a copy
 */
function archFixture(string $id, array $files, array $uninstalled = [], array $copied = []): string
{
    $root = archFixtureRoot($id);
    $fixture = count($GLOBALS['archFixtures'] ?? []);
    $GLOBALS['archFixtures'][$fixture] = ['root' => $root, 'prefixes' => []];

    $write = function (string $path, string $contents) use ($root): void {
        if (str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
            throw new InvalidArgumentException("Fixture path [$path] leaves the fixture's root.");
        }

        is_dir(dirname("$root/$path")) || mkdir(dirname("$root/$path"), 0777, true);
        file_put_contents("$root/$path", $contents);
    };

    $prefixes = [];

    foreach ($files as $path => $contents) {
        $write($path, $contents);

        if (preg_match('#^app-modules/([^/]+)/(.*)$#', $path, $match) === 1 && ! in_array($match[1], $uninstalled, true)) {
            $installed = "$root/app-modules/$match[1]";

            if (in_array($match[1], $copied, true)) {
                $write("vendor/modules/$match[1]/$match[2]", $contents);
                $installed = "$root/vendor/modules/$match[1]";
            }

            $module = 'Modules\\'.Str::studly($match[1]).'\\';
            $prefixes[$module] = "$installed/src";
            $prefixes[$module.'Database\\Factories\\'] = "$installed/database/factories";
            $prefixes[$module.'Database\\Seeders\\'] = "$installed/database/seeders";
        }

        if (str_starts_with($path, 'core/')) {
            $prefixes["ArchFixtureCore$id\\"] = "$root/core";
        }
    }

    foreach ($prefixes as $prefix => $directory) {
        archLoader()->addPsr4($prefix, $directory);
    }

    $GLOBALS['archFixtures'][$fixture]['prefixes'] = array_keys($prefixes);

    archResetObjects();

    return $root;
}

/**
 * Removes every fixture archFixture() wrote and unregisters its namespaces.
 */
function archFixtureCleanup(): void
{
    foreach ($GLOBALS['archFixtures'] ?? [] as $fixture) {
        foreach ($fixture['prefixes'] as $prefix) {
            archLoader()->setPsr4($prefix, []);
        }

        (new Filesystem)->deleteDirectory($fixture['root']);
    }

    $GLOBALS['archFixtures'] = [];

    archResetObjects();
}

afterEach(fn () => archFixtureCleanup());

test('installs every module in app-modules', function () {
    $messages = archModulesNotInstalled(archLoader(), dirname(__DIR__, 2).'/app-modules');

    expect($messages)->toBe([], implode(' ', $messages));
});

$modules = archModules(archLoader(), dirname(__DIR__, 2).'/app-modules');

arch('the core uses no module', fn () => archAssertCoreUsesNoModule($modules))
    ->skip($modules === [], 'No modules in app-modules.');

arch('modules use each other only through Contracts and Events', fn () => archAssertModuleBoundaries($modules))
    ->skip($modules === [], 'No modules in app-modules.');

arch('modules follow the Laravel conventions', fn () => archAssertModuleConventions($modules))
    ->skip($modules === [], 'No modules in app-modules.');

function archFixtureId(): string
{
    return 'x'.bin2hex(random_bytes(4));
}

test('finds the modules installed from app-modules', function () {
    $id = archFixtureId();
    $root = archFixture($id, [
        "app-modules/crm$id/src/Models/Deal.php" => "<?php\nnamespace Modules\\Crm$id\\Models;\nclass Deal {}\n",
        "app-modules/sales$id/src/Models/Invoice.php" => "<?php\nnamespace Modules\\Sales$id\\Models;\nclass Invoice {}\n",
    ]);

    expect(archModules(archLoader(), "$root/app-modules"))->toBe([
        'Modules\\'.Str::studly("crm$id"),
        'Modules\\'.Str::studly("sales$id"),
    ]);
});

test('finds no modules without app-modules', function () {
    expect(archModules(archLoader(), '/nonexistent/app-modules'))->toBe([])
        ->and(archModulesNotInstalled(archLoader(), '/nonexistent/app-modules'))->toBe([]);
});

test('ignores modules installed from another app-modules', function () {
    $id = archFixtureId();
    archFixture($id, [
        "app-modules/crm$id/src/Models/Deal.php" => "<?php\nnamespace Modules\\Crm$id\\Models;\nclass Deal {}\n",
    ]);
    $elsewhere = sys_get_temp_dir().'/arch-fixture-other-'.$id;
    mkdir("$elsewhere/app-modules", 0777, true);

    try {
        expect(archModules(archLoader(), "$elsewhere/app-modules"))->toBe([]);
    } finally {
        rmdir("$elsewhere/app-modules");
        rmdir($elsewhere);
    }
});

test('names a module that is not installed', function () {
    $id = archFixtureId();
    $root = archFixture($id, [
        "app-modules/crm$id/src/Models/Deal.php" => "<?php\nnamespace Modules\\Crm$id\\Models;\nclass Deal {}\n",
        "app-modules/billing$id/composer.json" => json_encode([
            'name' => "modules/billing$id",
            'autoload' => ['psr-4' => ['Modules\\'.Str::studly("billing$id").'\\' => 'src/']],
        ]),
    ], uninstalled: ["billing$id"]);

    $messages = archModulesNotInstalled(archLoader(), "$root/app-modules");

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toContain("app-modules/billing$id")
        ->and($messages[0])->toContain("composer update modules/billing$id")
        ->and(archModules(archLoader(), "$root/app-modules"))->toBe(['Modules\\'.Str::studly("crm$id")]);
});

test('leaves out a module that has no src yet', function () {
    $id = archFixtureId();
    $root = archFixture($id, [
        "app-modules/crm$id/composer.json" => json_encode([
            'name' => "modules/crm$id",
            'autoload' => ['psr-4' => ['Modules\\'.Str::studly("crm$id").'\\' => 'src/']],
        ]),
    ]);

    expect(archModules(archLoader(), "$root/app-modules"))->toBe([])
        ->and(archModulesNotInstalled(archLoader(), "$root/app-modules"))->toBe([]);
});

/**
 * A fixture class: `<?php namespace …; use …; class|interface …`.
 *
 * @param  list<string>  $uses
 */
function archClass(string $class, array $uses = [], string $kind = 'class', string $body = ''): string
{
    $namespace = substr($class, 0, (int) strrpos($class, '\\'));
    $name = substr($class, (int) strrpos($class, '\\') + 1);
    $imports = implode('', array_map(fn (string $use): string => "use $use;\n", $uses));
    $references = implode(' ', array_map(fn (string $use): string => '\\'.$use.'::class;', $uses));
    $body = $body !== '' ? $body : ($uses === [] || $kind !== 'class' ? '' : "public function uses(): void { $references }");

    return "<?php\n\nnamespace $namespace;\n\n$imports\n$kind $name\n{\n    $body\n}\n";
}

test('stops the core from using a module', function () {
    $id = archFixtureId();
    $sales = 'Modules\\'.Str::studly("sales$id");
    archFixture($id, [
        "app-modules/sales$id/src/Contracts/Totals.php" => archClass("$sales\\Contracts\\Totals", kind: 'interface'),
        'core/Reports.php' => archClass("ArchFixtureCore$id\\Reports", ["$sales\\Contracts\\Totals"]),
    ]);

    expect(fn () => archAssertCoreUsesNoModule([$sales]))->toThrow(function (ExpectationFailedException $exception) use ($id, $sales) {
        expect($exception->getMessage())
            ->toContain('The core uses a module')
            ->toContain("ArchFixtureCore$id\\Reports")
            ->toContain("$sales\\Contracts\\Totals");
    });
});

test('lets the core use its own namespace named Modules', function () {
    $id = archFixtureId();
    $crm = 'Modules\\'.Str::studly("crm$id");
    archFixture($id, [
        'core/Modules/Catalog.php' => archClass("ArchFixtureCore$id\\Modules\\Catalog"),
        'core/Reports.php' => archClass("ArchFixtureCore$id\\Reports", ["ArchFixtureCore$id\\Modules\\Catalog"]),
        "app-modules/crm$id/src/Models/Deal.php" => archClass("$crm\\Models\\Deal"),
    ]);

    archAssertCoreUsesNoModule([$crm]);

    expect(true)->toBeTrue();
});

test('stops a module from using another module\'s internals', function () {
    $id = archFixtureId();
    $crm = 'Modules\\'.Str::studly("crm$id");
    $sales = 'Modules\\'.Str::studly("sales$id");
    archFixture($id, [
        "app-modules/sales$id/src/Models/Invoice.php" => archClass("$sales\\Models\\Invoice"),
        "app-modules/crm$id/src/Models/Deal.php" => archClass("$crm\\Models\\Deal", ["$sales\\Models\\Invoice"]),
    ]);

    expect(fn () => archAssertModuleBoundaries([$crm, $sales]))->toThrow(function (ExpectationFailedException $exception) use ($crm, $sales) {
        expect($exception->getMessage())
            ->toContain("Only $sales itself")
            ->toContain("$sales\\Models\\Invoice")
            ->toContain("$crm\\Models\\Deal")
            ->toContain('Contracts and Events');
    });
});

test('lets modules use each other\'s Contracts and Events', function () {
    $id = archFixtureId();
    $crm = 'Modules\\'.Str::studly("crm$id");
    $sales = 'Modules\\'.Str::studly("sales$id");
    archFixture($id, [
        "app-modules/sales$id/src/Contracts/Totals.php" => archClass("$sales\\Contracts\\Totals", kind: 'interface'),
        "app-modules/sales$id/src/Contracts/Dto/Line.php" => archClass("$sales\\Contracts\\Dto\\Line"),
        "app-modules/sales$id/src/Events/Deals/InvoicePaid.php" => archClass("$sales\\Events\\Deals\\InvoicePaid"),
        "app-modules/sales$id/src/Models/Invoice.php" => archClass("$sales\\Models\\Invoice"),
        "app-modules/sales$id/src/Actions/PayInvoice.php" => archClass("$sales\\Actions\\PayInvoice", ["$sales\\Models\\Invoice"]),
        "app-modules/crm$id/src/Listeners/MarkDealPaid.php" => archClass("$crm\\Listeners\\MarkDealPaid", [
            "$sales\\Contracts\\Totals",
            "$sales\\Contracts\\Dto\\Line",
            "$sales\\Events\\Deals\\InvoicePaid",
        ]),
    ]);

    archAssertModuleBoundaries([$crm, $sales]);

    expect(true)->toBeTrue();
});

test('keeps modules with a shared name prefix apart', function () {
    $id = archFixtureId();
    $crm = 'Modules\\Crm'.Str::studly($id);
    $reports = 'Modules\\Crm'.Str::studly($id).'Reports';
    archFixture($id, [
        "app-modules/crm-$id/src/Models/Deal.php" => archClass("$crm\\Models\\Deal"),
        "app-modules/crm-$id-reports/src/Actions/RunReport.php" => archClass("$reports\\Actions\\RunReport", ["$crm\\Models\\Deal"]),
    ]);

    expect(fn () => archAssertModuleBoundaries([$crm, $reports]))->toThrow(function (ExpectationFailedException $exception) use ($crm, $reports) {
        expect($exception->getMessage())
            ->toContain("Only $crm itself")
            ->toContain("$reports\\Actions\\RunReport");
    });
});

test('holds modules to the Laravel conventions', function (string $path, string $source, string $broken) {
    $id = archFixtureId();
    $shop = 'Modules\\'.Str::studly("shop$id");
    archFixture($id, ["app-modules/shop$id/src/$path" => str_replace('{module}', $shop, $source)]);

    expect(fn () => archAssertModuleConventions([$shop]))->toThrow(function (ExpectationFailedException $exception) use ($shop, $broken, $id, $path) {
        expect($exception->getMessage())
            ->toContain("$shop breaks a Laravel convention")
            ->toContain($broken)
            ->toContain("app-modules/shop$id/src/$path");
    });
})->with([
    'a model that is not an Eloquent model' => ['Models/Order.php', "<?php\nnamespace {module}\\Models;\nclass Order {}\n", 'to extend [Illuminate\\Database\\Eloquent\\Model]'],
    'a controller without the Controller suffix' => ['Http/Controllers/Orders.php', "<?php\nnamespace {module}\\Http\\Controllers;\nclass Orders { public function index(): void {} }\n", 'to have suffix [Controller]'],
    'a service provider outside Providers' => ['Support/Boot.php', "<?php\nnamespace {module}\\Support;\nclass Boot extends \\Illuminate\\Support\\ServiceProvider {}\n", 'not to extend [Illuminate\\Support\\ServiceProvider]'],
    'a form request that is not a FormRequest' => ['Http/Requests/StoreOrderRequest.php', "<?php\nnamespace {module}\\Http\\Requests;\nclass StoreOrderRequest { public function rules(): array { return []; } }\n", 'to extend [Illuminate\\Foundation\\Http\\FormRequest]'],
]);

test('accepts a module that follows the Laravel conventions', function () {
    $id = archFixtureId();
    $shop = 'Modules\\'.Str::studly("shop$id");
    archFixture($id, [
        "app-modules/shop$id/src/Models/Order.php" => "<?php\nnamespace $shop\\Models;\nclass Order extends \\Illuminate\\Database\\Eloquent\\Model {}\n",
        "app-modules/shop$id/src/Http/Controllers/OrderController.php" => "<?php\nnamespace $shop\\Http\\Controllers;\nclass OrderController { public function index(): void {} }\n",
        "app-modules/shop$id/src/Providers/ShopServiceProvider.php" => "<?php\nnamespace $shop\\Providers;\nclass ShopServiceProvider extends \\Illuminate\\Support\\ServiceProvider {}\n",
        "app-modules/shop$id/database/factories/OrderFactory.php" => "<?php\nnamespace $shop\\Database\\Factories;\nclass OrderFactory extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory { public function definition(): array { return []; } }\n",
        "app-modules/shop$id/database/seeders/ShopSeeder.php" => "<?php\nnamespace $shop\\Database\\Seeders;\nclass ShopSeeder extends \\Illuminate\\Database\\Seeder {}\n",
    ]);

    archAssertModuleConventions([$shop]);

    expect(true)->toBeTrue();
});

test('stops the core from using a module\'s seeders', function () {
    $id = archFixtureId();
    $crm = 'Modules\\'.Str::studly("crm$id");
    archFixture($id, [
        "app-modules/crm$id/src/Models/Deal.php" => archClass("$crm\\Models\\Deal"),
        "app-modules/crm$id/database/seeders/CrmSeeder.php" => archClass("$crm\\Database\\Seeders\\CrmSeeder"),
        'core/DatabaseSeeder.php' => archClass("ArchFixtureCore$id\\DatabaseSeeder", ["$crm\\Database\\Seeders\\CrmSeeder"]),
    ]);

    expect(fn () => archAssertCoreUsesNoModule([$crm]))->toThrow(function (ExpectationFailedException $exception) use ($crm) {
        expect($exception->getMessage())->toContain("$crm\\Database\\Seeders\\CrmSeeder");
    });
});

test('stops a module from using another module\'s factories', function () {
    $id = archFixtureId();
    $crm = 'Modules\\'.Str::studly("crm$id");
    $sales = 'Modules\\'.Str::studly("sales$id");
    archFixture($id, [
        "app-modules/sales$id/src/Models/Invoice.php" => archClass("$sales\\Models\\Invoice"),
        "app-modules/sales$id/database/factories/InvoiceFactory.php" => archClass("$sales\\Database\\Factories\\InvoiceFactory"),
        "app-modules/crm$id/src/Actions/BillDeal.php" => archClass("$crm\\Actions\\BillDeal", ["$sales\\Database\\Factories\\InvoiceFactory"]),
    ]);

    expect(fn () => archAssertModuleBoundaries([$crm, $sales]))->toThrow(function (ExpectationFailedException $exception) use ($sales) {
        expect($exception->getMessage())->toContain("$sales\\Database\\Factories\\InvoiceFactory");
    });
});

test('lets a module keep an exception Handler', function () {
    $id = archFixtureId();
    $shop = 'Modules\\'.Str::studly("shop$id");
    archFixture($id, [
        "app-modules/shop$id/src/Exceptions/Handler.php" => "<?php\nnamespace $shop\\Exceptions;\nclass Handler extends \\Illuminate\\Foundation\\Exceptions\\Handler {}\n",
    ]);

    archAssertModuleConventions([$shop]);

    expect(true)->toBeTrue();
});

test('names a module installed as a copy', function () {
    $id = archFixtureId();
    $root = archFixture($id, [
        "app-modules/crm$id/composer.json" => json_encode([
            'name' => "modules/crm$id",
            'autoload' => ['psr-4' => ['Modules\\'.Str::studly("crm$id").'\\' => 'src/']],
        ]),
        "app-modules/crm$id/src/Models/Deal.php" => archClass('Modules\\'.Str::studly("crm$id").'\\Models\\Deal'),
    ], copied: ["crm$id"]);

    $messages = archModulesNotInstalled(archLoader(), "$root/app-modules");

    expect($messages)->toHaveCount(1)
        ->and($messages[0])->toContain("app-modules/crm$id is installed as a copy")
        ->and($messages[0])->toContain('symlink')
        ->and($messages[0])->toContain("composer update modules/crm$id");
});

test('cleans up a fixture that fails partway', function () {
    $id = archFixtureId();

    expect(fn () => archFixture($id, [
        'core/Reports.php' => archClass("ArchFixtureCore$id\\Reports"),
        '../escaped.php' => '<?php',
    ]))->toThrow(InvalidArgumentException::class);

    archFixtureCleanup();

    expect(archFixtureRoot($id))->not->toBeDirectory();
});
