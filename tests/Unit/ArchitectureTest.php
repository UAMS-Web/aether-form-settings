<?php

declare(strict_types=1);

use UAMSWeb\Aether\Forms\Settings\ServiceProvider;
use UAMSWeb\Aether\Forms\Settings\Support\ConditionalLogicEvaluator;
use UAMSWeb\Aether\Forms\Settings\Support\SubmittedFieldDisplay;

/*
 * Architecture rules (UAMS-Web/aether-form-settings#173).
 *
 * `arch()` reads direct references only: a class named in a string, or
 * reached by dynamic dispatch, is not seen, so a green rule is not a behavior
 * guarantee. A rule that matches nothing also passes, so each rule is paired
 * with controls: one per kind of name it forbids (a namespace prefix, a
 * function), showing the matcher sees that kind where it is used, and one
 * showing each namespace the rule is written for still holds classes.
 */

// The scoring results are plain value objects returned to templates and
// listeners; they stay free of the framework and of any I/O.
arch('the scoring result value objects use no framework class, network or filesystem function')
    ->expect([
        'UAMSWeb\Aether\Forms\Settings\Scoring\Quiz',
        'UAMSWeb\Aether\Forms\Settings\Scoring\Survey',
    ])
    ->not->toUse([
        'Illuminate',
        'Statamic',
        'curl_init',
        'file_get_contents',
        'file_put_contents',
        'fopen',
        'fsockopen',
    ]);

// The add-on is installed into a host site and must not depend on it.
arch('the add-on uses no class from the host application')
    ->expect('UAMSWeb\Aether\Forms\Settings')
    ->not->toUse('App');

// Debugging calls left in shipped code print into a visitor's response.
arch('the add-on calls no debugging function')
    ->expect('UAMSWeb\Aether\Forms\Settings')
    ->not->toUse(['dd', 'dump', 'var_dump', 'ray']);

// Controls: the matcher sees a namespace prefix where one is used.
arch('the boundary check sees a framework class where one is used')
    ->expect(ServiceProvider::class)
    ->toUse(['Illuminate', 'Statamic']);

// Controls: the matcher sees a function call where one is made.
arch('the boundary check sees a function call where one is made')
    ->expect(ConditionalLogicEvaluator::class)
    ->toUse('preg_match');

arch('the boundary check sees a second function call where one is made')
    ->expect(SubmittedFieldDisplay::class)
    ->toUse('json_encode');

// Controls: a positive `toUse` fails on an empty namespace, so each namespace
// the scoring rule names still resolves to classes.
arch('each scoring namespace the rule names still holds classes')
    ->expect([
        'UAMSWeb\Aether\Forms\Settings\Scoring\Quiz',
        'UAMSWeb\Aether\Forms\Settings\Scoring\Survey',
    ])
    ->toUse('UAMSWeb\Aether\Forms\Settings');
