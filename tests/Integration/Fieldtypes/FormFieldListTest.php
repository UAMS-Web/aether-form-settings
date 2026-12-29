<?php

declare(strict_types=1);

use Statamic\Fields\Fieldtype;
use Statamic\Fields\FieldtypeRepository;

/**
 * Which of the add-on's fieldtypes a form's blueprint offers in its field list: the two an
 * editor builds a form from, and not the four that only draw the form settings screen.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldtypes/FormFieldListTest.php
 */
it("offers a fieldtype in a form's field list only when an editor builds a form from it", function (string $handle, bool $offered): void {
    $fieldtype = app(FieldtypeRepository::class)->find($handle);
    if (! $fieldtype instanceof Fieldtype) {
        throw new RuntimeException("No fieldtype is registered as {$handle}");
    }

    expect($fieldtype->selectableInForms())->toBe($offered);
})->with([
    'likert_scale' => ['likert_scale', true],
    'quiz' => ['quiz', true],
    'form_conditional_logic' => ['form_conditional_logic', false],
    'form_email_field_select' => ['form_email_field_select', false],
    'form_email_routing' => ['form_email_routing', false],
    'form_settings_subsection' => ['form_settings_subsection', false],
]);
