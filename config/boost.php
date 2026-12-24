<?php

declare(strict_types=1);

/*
 * Only the options this kit changes. Boost merges its own defaults
 * (vendor/laravel/boost/config/boost.php) in for everything else.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Test Enforcement Guideline
    |--------------------------------------------------------------------------
    |
    | Always include Boost's "Test Enforcement" rules in CLAUDE.md.
    | Without this, Boost decides by listing the tests, which prints
    | nothing under `-q` and silently drops the rules.
    |
    */

    'enforce_tests' => true,

    /*
    |--------------------------------------------------------------------------
    | Project Rules
    |--------------------------------------------------------------------------
    |
    | Rules come only from the template. Boost's project rules would let
    | agents write rule files into .ai/rules of a project, so they stay off,
    | scoped guidelines included.
    |
    */

    'rules' => [
        'enabled' => false,
        'scoped_guidelines' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Excluded Skills
    |--------------------------------------------------------------------------
    |
    | "infer-conventions" writes the conventions it finds into .ai/rules, so
    | it stays out with the project rules.
    |
    */

    'skills' => [
        'exclude' => ['infer-conventions'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Excluded Guidelines
    |--------------------------------------------------------------------------
    |
    | Pint runs in composer check and composer fix, and the Stop hook runs
    | composer check, so Boost's pint/core guideline only repeats them.
    |
    */

    'guidelines' => [
        'exclude' => ['pint/core'],
    ],

];
