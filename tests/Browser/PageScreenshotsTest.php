<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->get('/page-screenshots-fixture', fn () => '<html><head></head><body style="margin:0"><div style="height:2000px">fixture</div></body></html>');

    $this->previousPageScreenshots = getenv('PAGE_SCREENSHOTS');
    File::delete(File::glob(pageScreenshotsDirectory().'/fixture-*.png'));
});

afterEach(function () {
    putenv($this->previousPageScreenshots === false ? 'PAGE_SCREENSHOTS' : 'PAGE_SCREENSHOTS='.$this->previousPageScreenshots);
    File::delete(File::glob(pageScreenshotsDirectory().'/fixture-*.png'));
});

test('saves nothing when the switch is off', function () {
    putenv('PAGE_SCREENSHOTS');

    $page = visit('/page-screenshots-fixture');

    expect(pageScreenshots($page, 'fixture'))->toBe($page)
        ->and(pageScreenshotsDirectory().'/fixture-1440.png')->not->toBeFile()
        ->and(pageScreenshotsDirectory().'/fixture-390.png')->not->toBeFile();
});

test('saves a 1440 and a 390 wide full-page screenshot when the switch is on', function () {
    putenv('PAGE_SCREENSHOTS=1');

    pageScreenshots(visit('/page-screenshots-fixture'), 'fixture');

    $desktop = getimagesize(pageScreenshotsDirectory().'/fixture-1440.png');
    $phone = getimagesize(pageScreenshotsDirectory().'/fixture-390.png');

    expect($desktop[0])->toBe(1440)
        ->and($desktop[1])->toBeGreaterThanOrEqual(2000)
        ->and($phone[0])->toBe(390)
        ->and($phone[1])->toBeGreaterThanOrEqual(2000);
});

test('restores the viewport', function () {
    putenv('PAGE_SCREENSHOTS=1');

    $page = visit('/page-screenshots-fixture')->on()->mobile();
    $before = $page->script('() => [window.innerWidth, window.innerHeight]');

    pageScreenshots($page, 'fixture');

    expect($page->script('() => [window.innerWidth, window.innerHeight]'))->toBe($before);
});
