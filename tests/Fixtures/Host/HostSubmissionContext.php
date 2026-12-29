<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Tests\Fixtures\Host;

use Statamic\Contracts\Forms\Submission;
use UAMSWeb\Aether\Forms\Settings\Contracts\SubmissionContext;

/**
 * A host application's own submission context, which captures a fixed value.
 */
final class HostSubmissionContext implements SubmissionContext
{
    /**
     * Capture a fixed context.
     *
     * @param  Submission  $submission  The submission the notification is about.
     * @return array<string, mixed> The context the host keeps.
     */
    #[\Override]
    public function capture(Submission $submission): array
    {
        return ['host' => true];
    }

    /**
     * Run the send as it is.
     *
     * @param  array<string, mixed>  $context  The array {@see capture()} returned.
     * @param  callable(): mixed  $send  Sends the email.
     * @return mixed What the send returned.
     */
    #[\Override]
    public function during(array $context, callable $send): mixed
    {
        return $send();
    }
}
