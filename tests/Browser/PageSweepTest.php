<?php

use App\Models\User;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Pest\Browser\Api\On;
use Pest\Browser\Api\PendingAwaitablePage;
use Symfony\Component\HttpFoundation\Response;

/*
 * Every page in the project's lists, on a desktop and on a phone. The lists
 * are `projectSweptPages()`, opened signed in as a verified user, and
 * `projectSweptGuestPages()`, opened as a guest (tests/Support/Template/
 * browser.php has the starter kit's pages; a project's own functions of those
 * names replace them). A page:
 *
 * - answers with a status below 400, so neither an error page nor a page
 *   the app does not have passes, even when it renders through Inertia;
 * - mounts the Inertia app in the browser (the build the sweep loads has no
 *   server-side rendering);
 * - ends up on the path that was asked for, and not on a redirect;
 * - raises no JavaScript error and writes nothing to the console, not even a
 *   warning;
 * - is no wider than the screen and has no text cut off by a hidden overflow.
 */

/**
 * At the top of every page, before its own scripts. Pest records what the
 * page writes with `console.log`; this adds what it writes with `console.warn`
 * and `console.error` to the same record, which `assertNoConsoleLogs()` reads.
 */
const RECORD_THE_CONSOLE = <<<'HTML'
    <script>
        for (const level of ['warn', 'error']) {
            const write = console[level];

            console[level] = (...args) => {
                window.__pestBrowserReport?.({ kind: 'log', timestamp: Date.now(), message: `${level}: ${args.map(String).join(' ')}` });
                write.apply(console, args);
            };
        }
    </script>
    HTML;

beforeEach(function () {
    // The security page asks for the password first; the page itself is what is checked here.
    $this->withoutMiddleware(RequirePassword::class);

    app()->instance('the-sweep-recorder', new class
    {
        /**
         * The status of the first response to each path, by path.
         *
         * @var array<string, int>
         */
        public array $statuses = [];

        public function handle(Request $request, Closure $next): Response
        {
            $response = $next($request);
            $this->statuses[$request->getPathInfo()] ??= $response->getStatusCode();
            $html = $response->getContent();

            if (is_string($html) && str_contains($html, '<head>')) {
                $response->setContent(preg_replace('/<head>/', '<head>'.RECORD_THE_CONSOLE, $html, 1));
            }

            return $response;
        }
    });
    // Around every route, so it also sees the answer to a path no route matches.
    app(HttpKernel::class)->pushMiddleware('the-sweep-recorder');
});

/**
 * Wait, in the browser, until React has rendered the Inertia app and the
 * effects that run right after it have settled. It fails when React has not
 * rendered the page within 10 seconds. The wait runs in the browser, so the
 * test's server keeps answering the page's requests meanwhile.
 *
 * @param  PendingAwaitablePage|On  $page
 */
function waitForHydration(object $page): void
{
    expect($page->script(<<<'JS'
        () => new Promise((resolve) => {
            const started = performance.now();
            const check = () => {
                const root = document.getElementById('app')?.firstElementChild;

                if (root && Object.getOwnPropertyNames(root).some((key) => key.startsWith('__reactFiber$'))) {
                    requestAnimationFrame(() => requestAnimationFrame(() => resolve(true)));
                } else if (performance.now() - started > 10000) {
                    resolve(false);
                } else {
                    setTimeout(check, 20);
                }
            };

            check();
        })
        JS))->toBeTrue('React did not render the page within 10 seconds.');
}

/**
 * `data-slot` values of shadcn components that cut off their own content on
 * purpose, such as a collapsed sidebar. Text they clip is not reported. Each
 * entry says why. The template keeps this list: a project adds nothing here.
 *
 * @var list<string>
 */
const SWEEP_CLIPPING_EXEMPT_SLOTS = [
    // Carousel shows one slide at a time and hides the others outside its viewport.
    'carousel-content',
];

/**
 * What is wider than the screen or cut off on the page as it is now: the page
 * itself wider than the viewport, and text that a hidden overflow cuts off.
 * Intentional truncation (an ellipsis or a line clamp), scroll containers,
 * visually hidden text, images and media are not reported.
 *
 * @return list<string>
 */
function pageLayoutProblems(object $page): array
{
    $exempt = json_encode(SWEEP_CLIPPING_EXEMPT_SLOTS);

    /** @var list<string> $problems */
    $problems = $page->script(<<<JS
        () => {
            const exempt = {$exempt};
            const problems = [];
            const root = document.documentElement;

            if (root.scrollWidth > window.innerWidth + 1) {
                problems.push(`page wider than the screen: \${root.scrollWidth}px on a \${window.innerWidth}px screen`);
            }

            const media = new Set(['IMG', 'VIDEO', 'SVG', 'CANVAS', 'PICTURE', 'svg']);
            const describe = (element) => {
                const text = (element.textContent || '').trim().replace(/\\s+/g, ' ').slice(0, 60);
                const slot = element.closest('[data-slot]')?.getAttribute('data-slot');

                return `\${element.tagName.toLowerCase()}\${slot ? ` in \${slot}` : ''} "\${text}"`;
            };
            const truncates = (style) => style.textOverflow === 'ellipsis' || (style.webkitLineClamp && style.webkitLineClamp !== 'none');
            const hides = (value) => value === 'hidden' || value === 'clip';
            const visuallyHidden = (element) => {
                const box = element.getBoundingClientRect();

                return box.width <= 1 && box.height <= 1;
            };

            for (const element of document.body.querySelectorAll('*')) {
                if (media.has(element.tagName) || element.closest('svg')) {
                    continue;
                }

                const hasText = [...element.childNodes].some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '');

                if (!hasText || element.getClientRects().length === 0 || visuallyHidden(element)) {
                    continue;
                }

                const style = getComputedStyle(element);

                if (style.visibility === 'hidden' || truncates(style)) {
                    continue;
                }

                const range = document.createRange();
                range.selectNodeContents(element);
                const text = range.getBoundingClientRect();

                for (let box = element; box && box !== document.body; box = box.parentElement) {
                    const boxStyle = getComputedStyle(box);

                    if (box !== element && truncates(boxStyle)) {
                        break;
                    }

                    if (visuallyHidden(box)) {
                        break;
                    }

                    if (box !== element && ['auto', 'scroll'].some((value) => [boxStyle.overflowX, boxStyle.overflowY].includes(value))) {
                        break;
                    }

                    const clipsX = hides(boxStyle.overflowX);
                    const clipsY = hides(boxStyle.overflowY);

                    if (!clipsX && !clipsY) {
                        continue;
                    }

                    if (exempt.includes(box.getAttribute('data-slot'))) {
                        break;
                    }

                    const edge = box.getBoundingClientRect();
                    const cutX = clipsX && (text.right > edge.right + 1 || text.left < edge.left - 1);
                    const cutY = clipsY && (text.bottom > edge.bottom + 1 || text.top < edge.top - 1);

                    if (cutX || cutY) {
                        problems.push(`text cut off: \${describe(element)}`);
                    }

                    break;
                }
            }

            return problems;
        }
        JS);

    return $problems;
}

/**
 * Fail when the page is wider than the screen or has text cut off, naming where.
 */
function assertPageIsSound(object $page, string $where): void
{
    $problems = pageLayoutProblems($page);

    expect($problems)->toBe([], "{$where}:\n- ".implode("\n- ", $problems)."\nFix the page. If the problem comes from inside a shadcn component, report it to the template.");
}

/**
 * Open a page on a desktop or a phone and check it as the sweep does.
 */
function sweep(string $path, string $device): void
{
    $page = $device === 'phone' ? visit($path)->on()->mobile() : visit($path);
    $page->url(); // Opens it.

    $status = app('the-sweep-recorder')->statuses[(string) parse_url($path, PHP_URL_PATH)] ?? null;
    $hint = $status === 404 ? ' If the app has no such page, list only the pages it has in projectSweptPages() and projectSweptGuestPages() in tests/Support/*.php.' : '';

    expect($status)
        ->not->toBeNull("The sweep saw no answer to {$path}.")
        ->toBeLessThan(400, "{$path} answered with HTTP {$status}.{$hint}");

    waitForHydration($page);

    $page->assertPathIs((string) parse_url($path, PHP_URL_PATH))
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();

    assertPageIsSound($page, "{$path} on a {$device}");

    if ($device === 'desktop') {
        pageScreenshots($page, 'sweep-'.(Str::slug(str_replace('/', ' ', (string) parse_url($path, PHP_URL_PATH))) ?: 'home'));
    }
}

// A project may leave one list empty: Pest fails on an empty dataset, so an
// empty list gives a single case, which is skipped.
test('a signed-in page mounts the app and raises no JavaScript error or console message', function (?string $path, string $device) {
    if ($path === null) {
        $this->markTestSkipped('projectSweptPages() lists no page.');
    }

    $this->actingAs(User::factory()->create());

    sweep($path, $device);
})->with(projectSweptPages() ?: ['no page' => null])->with(['desktop', 'phone']);

test('a guest page mounts the app and raises no JavaScript error or console message', function (?string $path, string $device) {
    if ($path === null) {
        $this->markTestSkipped('projectSweptGuestPages() lists no page.');
    }

    sweep($path, $device);
})->with(projectSweptGuestPages() ?: ['no page' => null])->with(['desktop', 'phone']);

test('the sweep records what a page writes with console.warn and console.error', function () {
    // A page of the test's own: the project may have no page this could rely on.
    Route::middleware('web')->get('/the-sweep-console-recorder', fn () => '<html><head></head><body></body></html>');

    $page = visit('/the-sweep-console-recorder');
    $page->script("console.warn('a warning'); console.error('an error')");

    expect(fn () => $page->assertNoConsoleLogs())->toThrow(Exception::class, 'found 2: warn: a warning, error: an error');
});

/**
 * Register a page of the test's own with the given body, so the checks run on
 * markup the project cannot change.
 */
function sweepFixture(string $path, string $body): void
{
    Route::middleware('web')->get($path, fn () => '<!DOCTYPE html><html lang="en"><head><title>Fixture</title></head><body><main>'.$body.'</main></body></html>');
}

test('the sweep finds a page wider than the screen', function () {
    sweepFixture('/the-sweep-wide', '<div style="width:3000px">wide</div>');

    $problems = pageLayoutProblems(visit('/the-sweep-wide'));

    expect($problems)->toHaveCount(1)
        ->and($problems[0])->toStartWith('page wider than the screen');
});

test('the sweep finds text cut off by a hidden overflow', function () {
    sweepFixture('/the-sweep-clipped', '<div style="width:80px;overflow:hidden;white-space:nowrap">a long line of text that does not fit</div>');

    $problems = pageLayoutProblems(visit('/the-sweep-clipped'));

    expect($problems)->toHaveCount(1)
        ->and($problems[0])->toStartWith('text cut off');
});

test('the sweep lets truncated text, scroll containers and cropped images pass', function () {
    sweepFixture('/the-sweep-allowed', implode('', [
        '<div style="width:80px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis">a long line of text that does not fit</div>',
        '<div style="width:80px;overflow:auto;white-space:nowrap">a long line of text that scrolls instead</div>',
        '<div style="width:40px;height:40px;overflow:hidden"><img alt="avatar" width="400" height="400" src="data:image/gif;base64,R0lGODlhAQABAAAAACw="></div>',
        '<span style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap">only for screen readers</span>',
    ]));

    expect(pageLayoutProblems(visit('/the-sweep-allowed')))->toBe([]);
});

test('every ui component passes the sweep\'s checks', function (string $component) {
    $this->actingAs(User::factory()->create());

    Route::middleware(['web', 'auth'])->get('/the-sweep-component-gallery/{component}', fn (string $component) => Inertia::render('template/component-gallery', ['component' => $component]));

    $page = visit("/the-sweep-component-gallery/{$component}")->on()->mobile();

    waitForHydration($page);

    $page->assertNoJavaScriptErrors()->assertNoConsoleLogs();

    assertPageIsSound($page, "the {$component} component");
})->with(fn (): array => array_map(
    fn (string $file): string => basename($file, '.tsx'),
    glob(dirname(__DIR__, 2).'/resources/js/components/ui/*.tsx') ?: [],
));

test('the sweep lets a scrolling table inside a card pass', function () {
    sweepFixture('/the-sweep-card-table', '<div style="width:200px;overflow:hidden;border:1px solid"><div style="overflow-x:auto"><table><tr><td style="white-space:nowrap">first column</td><td style="white-space:nowrap">second column</td><td style="white-space:nowrap">third column far right</td></tr></table></div></div>');

    expect(pageLayoutProblems(visit('/the-sweep-card-table')))->toBe([]);
});
