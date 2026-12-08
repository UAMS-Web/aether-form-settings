<?php

declare(strict_types=1);

// Temporary probe for #173: each candidate rule, and whether a misspelled
// namespace passes vacuously.

arch('probe: Scoring value objects use no framework class')
    ->expect(['UAMSWeb\Aether\Forms\Settings\Scoring\Quiz', 'UAMSWeb\Aether\Forms\Settings\Scoring\Survey'])
    ->not->toUse(['Illuminate', 'Statamic']);

arch('probe: Scoring value objects use no network or filesystem function')
    ->expect(['UAMSWeb\Aether\Forms\Settings\Scoring\Quiz', 'UAMSWeb\Aether\Forms\Settings\Scoring\Survey'])
    ->not->toUse(['curl_init', 'file_get_contents', 'file_put_contents', 'fopen', 'fsockopen']);

arch('probe: whole Scoring namespace uses no framework class')
    ->expect('UAMSWeb\Aether\Forms\Settings\Scoring')
    ->not->toUse(['Illuminate', 'Statamic']);

arch('probe: Support uses no framework class')
    ->expect('UAMSWeb\Aether\Forms\Settings\Support')
    ->not->toUse(['Illuminate', 'Statamic']);

arch('probe: add-on uses no host App class')
    ->expect('UAMSWeb\Aether\Forms\Settings')
    ->not->toUse('App');

arch('probe: add-on uses no debugging function')
    ->expect('UAMSWeb\Aether\Forms\Settings')
    ->not->toUse(['dd', 'dump', 'var_dump', 'ray', 'eval']);

arch('probe: add-on uses no network or filesystem function')
    ->expect('UAMSWeb\Aether\Forms\Settings')
    ->not->toUse(['curl_init', 'file_get_contents', 'file_put_contents', 'fopen', 'fsockopen']);

arch('probe: absent namespace (vacuity)')
    ->expect('UAMSWeb\Aether\Forms\Settings\Scoring\Absent')
    ->not->toUse(['Illuminate', 'Statamic']);

arch('probe: absent namespace, positive expectation (vacuity)')
    ->expect('UAMSWeb\Aether\Forms\Settings\Scoring\Absent')
    ->toBeFinal();

arch('probe: absent namespace, positive toUse (expected to FAIL)')
    ->expect('UAMSWeb\Aether\Forms\Settings\Scoring\Absent')
    ->toUse('UAMSWeb\Aether\Forms\Settings');

arch('probe: scoring value objects, positive toUse of own namespace')
    ->expect(['UAMSWeb\Aether\Forms\Settings\Scoring\Quiz', 'UAMSWeb\Aether\Forms\Settings\Scoring\Survey'])
    ->toUse('UAMSWeb\Aether\Forms\Settings');
