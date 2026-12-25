<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Custom validation rule for Quiz fieldtype to ensure proper answer selection
 * based on the question fieldtype.
 *
 *   - For radio/select: exactly one answer must be marked as correct
 *   - For checkbox: at least one answer must be marked as correct
 *   - With weighted scoring enabled: every answer must carry a numeric weight
 *
 * The weight is checked here, over the whole grid, because a sub-field rule cannot
 * read the grid's sibling `weighted_score_query` setting: Statamic resolves `$parent.`
 * only in the Control Panel's `if:` conditions, never in a server-side rule string.
 */
class QuizAnswerValidation implements DataAwareRule, ValidationRule
{
    // A property default has no executable line for the coverage driver, so its mutants can never be covered.
    // The declared value is pinned by tests/Unit/Fieldtypes/DeclaredDefaultsTest.php through reflection instead.
    // @pest-mutate-ignore: TrueToFalse
    /**
     * Fire on a missing or empty-string grid, so it still fails the rule's
     * checks rather than passing without validation.
     *
     * Without this, Laravel skips a non-implicit rule when the attribute is
     * missing or an empty string; a present empty array is validated either way.
     */
    public bool $implicit = true;

    /**
     * All of the data under validation.
     *
     * @var array<string, mixed>
     */
    protected $data = [];

    /**
     * Set the data under validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function setData(
        array $data
    ): static {
        // Store the data array for use in validation
        $this->data = $data;

        // Return this instance for method chaining
        return $this;
    }

    /**
     * Run the validation rule.
     *
     * @param  string  $attribute  The name of the field being validated
     * @param  mixed  $value  The value of the field
     * @param  Closure  $fail  The closure to call if validation fails
     */
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        // Get the question fieldtype from the data
        $questionFieldtype = $this->data['question_fieldtype'] ?? null;

        // Check if no question fieldtype is set
        if (! $questionFieldtype) {
            // Return early to skip validation
            return;
        }

        // ---
        // Ensure value is an array (grid data)
        // ---

        // Check if the value is not an array
        if (! \is_array($value)) {
            // Fail validation with a specific message
            $fail(__('aether-form-settings::validation.quiz_answer.array'));

            // Return early to prevent further validation
            return;
        }

        // ---
        // Require a weight on every answer when weighted scoring is enabled
        // ---

        // Check if the question scores each answer by its own weight
        if (filter_var($this->data['weighted_score_query'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            // Walk the answers by position, so the message can name the row
            foreach (array_values($value) as $index => $option) {
                // Read the answer's weight, treating a row that is not an array as having none
                $weight = \is_array($option) ? ($option['weighted_score'] ?? null) : null;

                // Check if the weight is missing, empty, or not a number
                if (! is_numeric($weight)) {
                    // Fail validation, naming the answer by its row number
                    $fail(__('aether-form-settings::validation.quiz_answer.weighted_score_required', ['row' => $index + 1]));
                }
            }
        }

        // Count correct answers
        $correctAnswers = collect($value)->filter(
            fn ($option): bool => \is_array($option) && isset($option['is_correct']) && $option['is_correct'] === true
        )->count();

        // Check if the question takes a single answer (radio or select)
        if (\in_array($questionFieldtype, ['radio', 'select'], true)) {
            // Check if exactly one answer is marked as correct
            if ($correctAnswers !== 1) {
                // Fail validation with a specific message
                $fail(__('aether-form-settings::validation.quiz_answer.marked_correct.exactly_one'));
            }

            // Return early, since a single-answer question is fully checked
            return;
        }

        // Check if at least one answer is marked as correct for checkboxes and
        // any other fieldtype
        if ($correctAnswers < 1) {
            // Fail validation with a specific message
            $fail(__('aether-form-settings::validation.quiz_answer.marked_correct.at_least_one'));
        }
    }
}
