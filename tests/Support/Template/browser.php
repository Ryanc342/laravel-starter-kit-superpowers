<?php

/*
 * The template's own browser test helpers. tests/Pest.php loads this file
 * after the project's tests/Support/*.php, and each helper is declared only
 * when no function of its name exists yet: a project's own one replaces it.
 */

if (! function_exists('projectSweptPages')) {
    /**
     * The signed-in pages the page sweep (tests/Browser/PageSweepTest.php)
     * opens, by what they are, name ⇒ path. The sweep has no list of its own:
     * these are the pages of the starter kit, and it opens each as a verified
     * user, on a desktop and on a phone. A project declares its own
     * `projectSweptPages()` in a tests/Support/*.php file, which replaces this
     * one, so it lists every signed-in page of its app, the starter kit's
     * ones it keeps among them: `['the invoices' => '/invoices']`. It may
     * return `[]`, and the sweep then skips this list, as long as
     * `projectSweptGuestPages()` lists a page.
     *
     * @return array<string, string>
     */
    function projectSweptPages(): array
    {
        return [
            'dashboard' => '/dashboard',
            'profile settings' => '/settings/profile',
            'security settings' => '/settings/security',
            'appearance settings' => '/settings/appearance',
            'password confirmation' => '/user/confirm-password',
        ];
    }
}

if (! function_exists('projectSweptGuestPages')) {
    /**
     * The pages the page sweep opens as a guest, by what they are,
     * name ⇒ path. The sweep has no list of its own: these are the starter
     * kit's welcome page and its sign-in pages. A project declares its own
     * `projectSweptGuestPages()` next to its `projectSweptPages()`, which
     * replaces this one, so it lists every page a guest opens in its app:
     * `['the pricing page' => '/pricing']`. It may return `[]`, and the sweep
     * then skips this list, as long as `projectSweptPages()` lists a page.
     *
     * @return array<string, string>
     */
    function projectSweptGuestPages(): array
    {
        return [
            'welcome' => '/',
            'login' => '/login',
            'registration' => '/register',
            'forgot password' => '/forgot-password',
            'password reset' => '/reset-password/a-token?email=taylor%40example.com',
        ];
    }
}

if (! function_exists('pageScreenshotsDirectory')) {
    /**
     * The folder `pageScreenshots()` saves into, as an absolute path. Git
     * ignores it with the rest of tests/Browser/Screenshots.
     */
    function pageScreenshotsDirectory(): string
    {
        return dirname(__DIR__, 2).'/Browser/Screenshots/pages';
    }
}

if (! function_exists('pageScreenshots')) {
    /**
     * Save two full-page screenshots of the page as it is now, a 1440 pixel
     * wide one and a 390 pixel wide one, as `<name>-1440.png` and
     * `<name>-390.png` in `pageScreenshotsDirectory()`, and hand the page back
     * at the size it had, so a call chains into the assertions that follow.
     *
     * It saves only when the environment variable `PAGE_SCREENSHOTS` is on
     * (`1` or `true`); otherwise it does nothing, so the browser tests run as
     * they always did. The screenshots come from the headless browser the
     * tests already use: `composer screenshots` turns the switch on and runs
     * the browser tests.
     *
     * @template TPage of \Pest\Browser\Api\PendingAwaitablePage|\Pest\Browser\Api\Webpage|\Pest\Browser\Api\On
     *
     * @param  TPage  $page
     * @return TPage
     */
    function pageScreenshots(object $page, string $name): object
    {
        if (! filter_var(getenv('PAGE_SCREENSHOTS'), FILTER_VALIDATE_BOOLEAN)) {
            return $page;
        }

        // Pest creates only tests/Browser/Screenshots itself.
        if (! is_dir(pageScreenshotsDirectory())) {
            mkdir(pageScreenshotsDirectory(), 0755, true);
        }

        /** @var array{0: int, 1: int} $viewport */
        $viewport = $page->script('() => [window.innerWidth, window.innerHeight]');

        $page->resize(1440, 900)->screenshot(true, 'pages/'.$name.'-1440');
        $page->resize(390, 844)->screenshot(true, 'pages/'.$name.'-390');
        $page->resize($viewport[0], $viewport[1]);

        return $page;
    }
}
