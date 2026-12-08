<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

test('a test run keeps the test database locked so a second run waits for it', function () {
    $lockName = env('TEST_DATABASE_LOCK');

    expect(DB::scalar('SELECT IS_FREE_LOCK(?)', [$lockName]))->toBe(0);
});

test('a second test run gives up at once when TEST_DATABASE_LOCK_WAIT is 0', function () {
    $lockName = env('TEST_DATABASE_LOCK');
    $startedAt = microtime(true);

    $result = Process::path(base_path())
        ->timeout(60)
        ->env([
            'TEST_DATABASE_LOCK' => false,
            'TEST_DATABASE_LOCK_WAIT' => '0',
            'DB_DATABASE' => Str::chopEnd($lockName, '_test'),
        ])
        ->run(['php', 'vendor/bin/pest', '--filter=a test run keeps the test database locked']);

    expect($result->exitCode())->toBe(1)
        ->and($result->errorOutput())->toContain('Another test run is using the')
        ->and(microtime(true) - $startedAt)->toBeLessThan(30);
});

test('a test uses the test database, or its own numbered copy in a parallel run', function () {
    $database = env('TEST_DATABASE_LOCK');
    $token = ParallelTesting::token();

    expect(DB::connection()->getDatabaseName())
        ->toBe($token === false ? $database : "{$database}_test_{$token}");
});

test('a parallel run leaves no doubly suffixed test database behind', function () {
    $database = env('TEST_DATABASE_LOCK');

    expect(DB::table('information_schema.schemata')->where('schema_name', "{$database}_test")->exists())
        ->toBeFalse();
});

/*
 * A process that inherits TEST_DATABASE_LOCK, from the run or from a stray
 * export, must use the database the lock names, never the DB_DATABASE it also
 * has. The stand-in name keeps a broken bootstrap away from any real database;
 * a separate connection drops it, since DDL would end this test's transaction.
 */
test('a process that inherits the lock uses the test database it names, whatever DB_DATABASE says', function () {
    $lockName = env('TEST_DATABASE_LOCK');
    $standIn = "{$lockName}_stray_probe";

    try {
        $result = Process::path(base_path())
            ->timeout(60)
            ->env([
                'TEST_DATABASE_NAME_PROBE' => '1',
                'TEST_DATABASE_LOCK' => $lockName,
                'DB_DATABASE' => $standIn,
                'PARATEST' => false,
                'TEST_TOKEN' => false,
                'UNIQUE_TEST_TOKEN' => false,
                'LARAVEL_PARALLEL_TESTING' => false,
            ])
            ->run(['php', 'vendor/bin/pest', 'tests/Unit/TestRunProbesTest.php', '--filter=test database name probe']);
    } finally {
        DB::connectUsing('stray-probe-cleanup', config('database.connections.mysql'))
            ->statement("DROP DATABASE IF EXISTS `{$standIn}`");
        DB::purge('stray-probe-cleanup');
    }

    expect($result->exitCode())->toBe(0);
});
