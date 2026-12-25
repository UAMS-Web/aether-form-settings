<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Statamic\Fields\Fields;
use UAMSWeb\Aether\Forms\Settings\Fieldtypes\Quiz;

/**
 * Saving a quiz question's configuration through the fieldtype's own configuration blueprint, the
 * way the form blueprint editor does: the server-side rules must refuse a weighted answer with no
 * weight, because `$parent.` in a sub-field rule string is never resolved there.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/QuizWeightedScoreConfigTest.php
 */
covers(Quiz::class);

/**
 * Validate a quiz configuration through the fieldtype's configuration blueprint.
 *
 * @param  bool  $weighted  Whether weighted scoring is on.
 * @param  list<mixed>  $weights  The `weighted_score` of each answer; the first answer is the correct one.
 * @return list<string> The attributes that failed validation.
 */
function quizConfigFailures(bool $weighted, array $weights): array
{
    $options = array_map(
        static fn (mixed $weight, int $index): array => ['is_correct' => $index === 0, 'label' => "Answer {$index}", 'weighted_score' => $weight],
        $weights,
        array_keys($weights)
    );

    $fields = (new Quiz)->configBlueprint()->fields()->addValues([
        'question_fieldtype' => 'radio',
        'weighted_score_query' => $weighted,
        'options' => $options,
    ]);

    // addValues() is untyped in Statamic, so narrow it by control flow for the analyzer
    if (! $fields instanceof Fields) {
        throw new RuntimeException('Fields::addValues() did not return a Fields instance.');
    }

    try {
        $fields->validate();
    } catch (ValidationException $validationException) {
        return array_keys($validationException->errors());
    }

    return [];
}

it('refuses a weighted answer saved without a weight', function (): void {
    expect(quizConfigFailures(true, [2.0, null]))->toBe(['options']);
});

it('accepts every weighted answer carrying a weight, zero included', function (): void {
    expect(quizConfigFailures(true, [2.0, 0.0]))->toBe([]);
});

it('does not require a weight when weighted scoring is off', function (): void {
    expect(quizConfigFailures(false, [null, null]))->toBe([]);
});
