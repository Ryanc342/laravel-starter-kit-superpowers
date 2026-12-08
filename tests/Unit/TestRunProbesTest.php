<?php

/*
 * Probes that tests/Feature/TestTimeLimitTest.php and
 * tests/Feature/TestDatabaseTest.php run in a process of their own. They are
 * unit tests so that they boot no application and touch no database.
 */
test('time limit probe', function () {
    sleep(3);

    expect(true)->toBeTrue();
})->skip(fn () => getenv('TEST_TIME_LIMIT_PROBE') !== '1', 'Only run by the time limit test.');

test('test database name probe', function () {
    expect(getenv('DB_DATABASE'))->toBe(getenv('TEST_DATABASE_LOCK'));
})->skip(fn () => getenv('TEST_DATABASE_NAME_PROBE') !== '1', 'Only run by the test database test.');
