<?php

use App\Models\User;
use Illuminate\Support\Facades\Process;

/*
 * The probe (tests/Unit/TestRunProbesTest.php) sleeps 3 seconds under a
 * 1-second limit. The run must fail, and the JUnit log must show the probe ran
 * with no error, failure or skip, cut off at the limit: the log records no
 * risky test, so the failure can only be the time limit. The log is read
 * instead of the output, whose format depends on where Pest runs. The child
 * drops the parallel worker variables it inherits, so it is not taken for a
 * worker of this run.
 */
test('a test that runs past the time limit fails instead of holding the run', function () {
    // A row this test's transaction holds: a child that rebuilt this database would wait on it.
    User::factory()->create();
    $log = tempnam(sys_get_temp_dir(), 'time-limit-probe');

    try {
        $result = Process::path(base_path())
            ->timeout(20)
            ->env([
                'TEST_TIME_LIMIT_PROBE' => '1',
                'PARATEST' => false,
                'TEST_TOKEN' => false,
                'UNIQUE_TEST_TOKEN' => false,
                'LARAVEL_PARALLEL_TESTING' => false,
            ])
            ->run(['php', 'vendor/bin/pest', '--default-time-limit=1', "--log-junit={$log}", 'tests/Unit/TestRunProbesTest.php', '--filter=time limit probe']);

        $probe = simplexml_load_file($log)->xpath('//testcase[@name="time limit probe"]');
    } finally {
        @unlink($log);
    }

    expect($result->exitCode())->not->toBe(0)
        ->and($probe)->toHaveCount(1)
        ->and($probe[0]->children()->count())->toBe(0)
        ->and((float) $probe[0]['time'])->toBeLessThan(2.0);
});
