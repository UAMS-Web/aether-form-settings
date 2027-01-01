<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Support;

use Statamic\Forms\Form;
use UAMSWeb\Aether\Forms\Settings\Features;
use UAMSWeb\Aether\Forms\Settings\Scoring\Quiz\QuizQuestionResult;
use UAMSWeb\Aether\Forms\Settings\Scoring\Quiz\QuizResults;
use UAMSWeb\Aether\Forms\Settings\Scoring\QuizScorer;

/**
 * Selects which confirmation a form submission should produce (UAMS-Web/uams-statamic-archive#203).
 *
 * A form carries a default confirmation (`confirmation_settings_default`) plus an ordered list of
 * additional confirmations (`confirmation_additional`), each a `{confirmation_settings, conditional_logic}`
 * set. The first additional confirmation whose conditional logic passes against the submitted values
 * wins (reusing {@see ConditionalLogicEvaluator}, the UAMS-Web/uams-statamic-archive#202 engine); otherwise the default applies.
 *
 * On a form with quiz questions, a condition may also name one of the quiz results in
 * {@see self::QUIZ_RESULTS} (#279).
 *
 * {@see self::resolve()} returns the chosen confirmation-settings array (`{confirmation_type,
 * confirmation_message, confirmation_redirect_url, confirmation_page, confirmation_query_string, …}`)
 * or `null` when the form has no confirmation config, in which case the caller leaves Statamic's
 * default post-submit behavior untouched.
 */
final class FormConfirmationResolver
{
    /**
     * The names a condition reads the quiz results under.
     *
     * @var list<string>
     */
    private const array QUIZ_RESULTS = ['quiz_score', 'quiz_percent', 'quiz_grade'];

    public function __construct(
        private readonly ConditionalLogicEvaluator $evaluator = new ConditionalLogicEvaluator,
        private readonly QuizScorer $scorer = new QuizScorer,
    ) {}

    /**
     * Resolve the confirmation settings to apply for a submission, or null for default behavior.
     *
     * @param  Form  $form  The submitted form.
     * @param  array<string, mixed>  $values  The submitted field values, keyed by handle.
     * @return array<string, mixed>|null
     */
    public function resolve(Form $form, array $values): ?array
    {
        $additional = $form->get('confirmation_additional');

        if (\is_array($additional)) {
            foreach ($additional as $set) {
                if (! \is_array($set)) {
                    continue;
                }

                if (! $this->passes($form, $set['conditional_logic'] ?? null, $values)) {
                    continue;
                }

                $settings = $set['confirmation_settings'] ?? null;
                if (\is_array($settings) && $settings !== []) {
                    /** @var array<string, mixed> $settings */
                    return $settings;
                }
            }
        }

        $default = $form->get('confirmation_settings_default');

        if (\is_array($default) && $default !== []) {
            /** @var array<string, mixed> $default */
            return $default;
        }

        return null;
    }

    /**
     * Whether an additional confirmation's conditions pass for a submission.
     *
     * Conditions that read a quiz result the submission does not have never pass: `not` and
     * `unless` would otherwise be true of the missing value, and show a result nobody scored.
     *
     * @param  array<string, mixed>  $values  The submitted field values, keyed by handle.
     */
    private function passes(Form $form, mixed $conditionalLogic, array $values): bool
    {
        $read = array_intersect(self::QUIZ_RESULTS, $this->evaluator->fields($conditionalLogic));
        if ($read === []) {
            return $this->evaluator->passes($conditionalLogic, $values);
        }

        // Without a quiz question these are ordinary field handles
        $results = $this->scorer->score($form, $values);
        if (! $results->hasQuestions()) {
            return $this->evaluator->passes($conditionalLogic, $values);
        }

        $scored = $this->quizValues($results);
        if (array_diff($read, array_keys($scored)) !== []) {
            return false;
        }

        // The results come last, so a submitted value of the same name cannot replace one
        return $this->evaluator->passes($conditionalLogic, [...$values, ...$scored]);
    }

    /**
     * The results a condition can read, as strings, the way a submitted value arrives.
     *
     * Empty when quiz scoring is switched off or no question was answered. The grade is left
     * out when the form gives none.
     *
     * @return array<string, string>
     */
    private function quizValues(QuizResults $results): array
    {
        $answered = array_any($results->questions, static fn (QuizQuestionResult $question): bool => $question->answered);

        if (! $answered || ! Features::quizScoring()) {
            return [];
        }

        $values = [
            // Adding decimal weights leaves a remainder that would miss a threshold
            'quiz_score' => (string) round($results->score, 6),
            'quiz_percent' => (string) $results->percent,
        ];

        if ($results->grade !== '') {
            $values['quiz_grade'] = $results->grade;
        }

        return $values;
    }
}
