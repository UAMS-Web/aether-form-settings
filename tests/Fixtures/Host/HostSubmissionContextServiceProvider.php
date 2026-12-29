<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Tests\Fixtures\Host;

use Illuminate\Support\ServiceProvider;
use UAMSWeb\Aether\Forms\Settings\Contracts\SubmissionContext;

/**
 * A host application's provider, binding its own submission context in `register()`.
 *
 * Laravel registers a host's providers after its packages' providers, so a test
 * boots this one after the add-on's, as a host does.
 */
final class HostSubmissionContextServiceProvider extends ServiceProvider
{
    /**
     * Bind the host's own submission context.
     */
    #[\Override]
    public function register(): void
    {
        $this->app->bind(SubmissionContext::class, HostSubmissionContext::class);
    }
}
