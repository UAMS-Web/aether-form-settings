<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Blueprint;
use Statamic\Fields\BlueprintRepository;
use UAMSWeb\Aether\Forms\Settings\Support\ConditionalLogicEvaluator;
use UAMSWeb\Aether\Forms\Settings\Support\FormConfirmationResolver;

/**
 * An additional confirmation can depend on the quiz score, percentage or grade (#279). A submission
 * without that result shows the default confirmation, never one meant for a result.
 *
 * @command  vendor/bin/pest tests/Integration/Forms/QuizResultConfirmationTest.php
 */
covers(FormConfirmationResolver::class, ConditionalLogicEvaluator::class);

$quizConfirmationFormsDir = '';

beforeEach(function () use (&$quizConfirmationFormsDir): void {
    $quizConfirmationFormsDir = storage_path('framework/testing/forms-'.uniqid('', true));
    File::ensureDirectoryExists($quizConfirmationFormsDir);
    Config::set('statamic.forms.forms', $quizConfirmationFormsDir);
});

afterEach(function () use (&$quizConfirmationFormsDir): void {
    if ($quizConfirmationFormsDir !== '' && File::isDirectory($quizConfirmationFormsDir)) {
        File::deleteDirectory($quizConfirmationFormsDir);
    }
});

/**
 * A weighted question whose answers are worth 0, 1, 2 and 3 points.
 *
 * @return array<string, mixed>
 */
function screenerQuestion(): array
{
    return [
        'type' => 'quiz',
        'display' => 'How often?',
        'question_fieldtype' => 'radio',
        'weighted_score_query' => true,
        'options' => [
            ['label' => 'Never', 'is_correct' => false, 'weighted_score' => 0],
            ['label' => 'Some days', 'is_correct' => false, 'weighted_score' => 1],
            ['label' => 'Most days', 'is_correct' => false, 'weighted_score' => 2],
            ['label' => 'Every day', 'is_correct' => false, 'weighted_score' => 3],
        ],
    ];
}

/**
 * The message a submission gets from a form with one additional confirmation: `Result`, or `Default`.
 *
 * @param  array<string, mixed>  $values  The submitted values.
 * @param  array<string, mixed>  $config  More form settings.
 * @param  array<string, array<string, mixed>>|null  $fields  The form's fields; two weighted questions when null.
 */
function quizConfirmationMessage(mixed $logic, array $values, array $config = [], ?array $fields = null): mixed
{
    $handle = 'screener_'.str_replace('.', '', uniqid('', true));
    $fields ??= ['q1' => screenerQuestion(), 'q2' => screenerQuestion()];

    app(BlueprintRepository::class)->setFallback('forms.'.$handle, fn () => Blueprint::makeFromFields($fields));

    $form = makeForm($handle);
    $form->store(false);
    $form->set('confirmation_settings_default', ['confirmation_type' => 'message', 'confirmation_message' => 'Default']);
    $form->set('confirmation_additional', [[
        'conditional_logic' => $logic,
        'confirmation_settings' => ['confirmation_type' => 'message', 'confirmation_message' => 'Result'],
    ]]);

    foreach ($config as $key => $value) {
        $form->set($key, $value);
    }

    $form->save();

    return (new FormConfirmationResolver)->resolve($form, $values)['confirmation_message'] ?? null;
}

// Most days (2) and Every day (3): 5 of 6 points, 83 percent
const SCREENER_ANSWERS = ['q1' => 'Most days', 'q2' => 'Every day'];

it('chooses a confirmation by a quiz result', function (mixed $logic, string $message): void {
    expect(quizConfirmationMessage($logic, SCREENER_ANSWERS, [
        'quiz_grading' => 'letter',
        'quiz_grades' => [['text' => 'B', 'value' => 80], ['text' => 'F', 'value' => 0]],
    ]))->toBe($message);
})->with([
    'score equals' => [['if' => ['quiz_score' => 'equals 5']], 'Result'],
    'score equals another' => [['if' => ['quiz_score' => 'equals 4']], 'Default'],
    'score above' => [['if' => ['quiz_score' => '> 4']], 'Result'],
    'score not above' => [['if' => ['quiz_score' => '> 5']], 'Default'],
    'score below' => [['if' => ['quiz_score' => '< 6']], 'Result'],
    'score not below' => [['if' => ['quiz_score' => '< 5']], 'Default'],
    'score within a range' => [['if' => ['quiz_score' => ['> 4', '< 10']]], 'Result'],
    'score outside a range' => [['if' => ['quiz_score' => ['> 5', '< 10']]], 'Default'],
    'score in any of a list' => [['if_any' => ['quiz_score' => ['< 2', '> 4']]], 'Result'],
    'score in none of a list' => [['if_any' => ['quiz_score' => ['< 2', '> 5']]], 'Default'],
    'score under unless' => [['unless' => ['quiz_score' => '> 5']], 'Result'],
    'percent' => [['if' => ['quiz_percent' => 'equals 83']], 'Result'],
    'another percent' => [['if' => ['quiz_percent' => '< 83']], 'Default'],
    'grade' => [['if' => ['quiz_grade' => 'equals B']], 'Result'],
    'another grade' => [['if' => ['quiz_grade' => 'equals F']], 'Default'],
    'imported rule list' => [['if' => [['field' => 'quiz_score', 'operator' => 'greater_than', 'value' => '4']]], 'Result'],
    'score and an answer' => [['if' => ['quiz_score' => '> 4', 'q1' => 'equals Most days']], 'Result'],
    'score and another answer' => [['if' => ['quiz_score' => '> 4', 'q1' => 'equals Never']], 'Default'],
]);

it('reads an answered result of zero as a result', function (string $name, string $rhs): void {
    expect(quizConfirmationMessage(['if' => [$name => $rhs]], ['q1' => 'Never', 'q2' => 'Never']))->toBe('Result');
})->with(['quiz_score', 'quiz_percent'])->with(['equals 0', '< 1', 'includes_any 0, 1']);

it('scores a partly answered form on the answers it has', function (): void {
    expect(quizConfirmationMessage(['if' => ['quiz_score' => 'equals 3']], ['q2' => 'Every day']))->toBe('Result');
});

it('shows the default when no question was answered, whatever the condition', function (array $logic): void {
    expect(quizConfirmationMessage($logic, ['q1' => null, 'q2' => '']))->toBe('Default');
})->with([
    'below' => [['if' => ['quiz_score' => '< 5']]],
    'equals zero' => [['if' => ['quiz_score' => 'equals 0']]],
    'not' => [['if' => ['quiz_score' => 'not 5']]],
    'empty' => [['if' => ['quiz_score' => 'empty']]],
    'unless' => [['unless' => ['quiz_score' => '> 5']]],
    'any, with a condition that passes' => [['if_any' => ['quiz_score' => '> 5', 'q1' => 'null']]],
]);

it('shows the default for a grade the form does not give', function (): void {
    expect(quizConfirmationMessage(['if' => ['quiz_grade' => 'not A']], SCREENER_ANSWERS))->toBe('Default')
        // The same form still has a score
        ->and(quizConfirmationMessage(['if' => ['quiz_score' => 'not 1']], SCREENER_ANSWERS))->toBe('Result');
});

it('shows the default while quiz scoring is switched off', function (): void {
    config(['aether-form-settings.quiz_scoring' => false]);

    expect(quizConfirmationMessage(['if' => ['quiz_score' => '> 4']], SCREENER_ANSWERS))->toBe('Default')
        ->and(quizConfirmationMessage(['unless' => ['quiz_score' => '> 5']], SCREENER_ANSWERS))->toBe('Default');
});

it('ignores a submitted value named as a quiz result', function (): void {
    $submitted = ['quiz_score' => '1', 'quiz_percent' => '1', 'quiz_grade' => 'A'];

    expect(quizConfirmationMessage(['if' => ['quiz_score' => 'equals 1']], [...SCREENER_ANSWERS, ...$submitted]))->toBe('Default')
        ->and(quizConfirmationMessage(['if' => ['quiz_percent' => 'equals 1']], [...SCREENER_ANSWERS, ...$submitted]))->toBe('Default')
        ->and(quizConfirmationMessage(['if' => ['quiz_grade' => 'equals A']], [...SCREENER_ANSWERS, ...$submitted]))->toBe('Default')
        // With no answer there is no score to replace it
        ->and(quizConfirmationMessage(['if' => ['quiz_score' => 'equals 1']], $submitted))->toBe('Default');
});

it('reads the names as ordinary fields on a form with no quiz question', function (): void {
    $fields = ['quiz_score' => ['type' => 'text', 'display' => 'Your score']];

    expect(quizConfirmationMessage(['if' => ['quiz_score' => 'equals 7']], ['quiz_score' => '7'], fields: $fields))->toBe('Result')
        ->and(quizConfirmationMessage(['if' => ['quiz_score' => 'equals 7']], ['quiz_score' => '8'], fields: $fields))->toBe('Default');
});

/**
 * A weighted question whose answer Yes is worth the given weight.
 *
 * @return array<string, mixed>
 */
function weightedYesQuestion(float $weight): array
{
    return [
        ...screenerQuestion(),
        'options' => [['label' => 'Yes', 'weighted_score' => $weight], ['label' => 'No', 'weighted_score' => 0]],
    ];
}

it('compares a sum of decimal weights at its threshold', function (): void {
    $fields = ['q1' => weightedYesQuestion(0.7), 'q2' => weightedYesQuestion(0.1)];

    // PHP adds 0.7 and 0.1 to a little under 0.8
    expect(quizConfirmationMessage(['if' => ['quiz_score' => '>= 0.8']], ['q1' => 'Yes', 'q2' => 'Yes'], fields: $fields))->toBe('Result');
});

it('compares a score to six decimal places', function (float $weight, string $message): void {
    expect(quizConfirmationMessage(['if' => ['quiz_score' => '> 0']], ['q1' => 'Yes'], fields: ['q1' => weightedYesQuestion($weight)]))->toBe($message);
})->with([
    'the sixth place counts' => [0.000001, 'Result'],
    'the seventh is rounded away' => [0.0000004, 'Default'],
]);

it('names the fields of the one group it evaluates', function (mixed $logic, array $fields): void {
    expect((new ConditionalLogicEvaluator)->fields($logic))->toBe($fields);
})->with([
    'none' => [null, []],
    'custom method' => [['if' => 'someMethod'], []],
    'no recognized key' => [['always_save' => true], []],
    'map' => [['if' => ['a' => 'equals 1', 'b' => ['> 1', '< 5']]], ['a', 'b', 'b']],
    'imported list' => [['if_any' => [['field' => 'a', 'operator' => 'equals', 'value' => '1']]], ['a']],
    'first key only' => [['unless' => ['b' => '1'], 'if' => ['a' => '1']], ['a']],
]);
