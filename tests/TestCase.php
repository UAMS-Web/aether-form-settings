<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Tests;

use Illuminate\Foundation\Application;
use Statamic\Testing\AddonTestCase;
use UAMSWeb\Aether\Forms\Settings\ServiceProvider;

/**
 * Base class for the Integration suite: boots a minimal Statamic through
 * Orchestra Testbench with this add-on's provider registered.
 */
abstract class TestCase extends AddonTestCase
{
    /**
     * The add-on provider Statamic's test case registers before each test.
     *
     * @var string Class name of this add-on's service provider.
     */
    protected string $addonServiceProvider = ServiceProvider::class;

    /**
     * Config values set before the add-on boots, for a test that rebooted with
     * {@see self::rebootWithConfig()}.
     *
     * @var array<string, mixed> Values keyed by their dot-notation config key.
     */
    private array $configBeforeBoot = [];

    /**
     * Host application providers to register after the add-on's, for a test
     * that rebooted with {@see self::rebootWithHostProviders()}.
     *
     * @var list<class-string> Class names of the providers, in registration order.
     */
    private array $hostProviders = [];

    /**
     * Boot a fresh application with the given config values set before the
     * add-on boots.
     *
     * The add-on reads its feature switches, and whether the host has set its
     * own notification job, while booting, so a test of either has to set them
     * first. This tears the booted application down and boots another, and
     * calls this class's setUp() rather than the generated test class's, so a
     * file's beforeEach hooks do not run a second time.
     *
     * @param  array<string, mixed>  $config  Values keyed by their dot-notation config key.
     */
    public function rebootWithConfig(array $config): void
    {
        // Remember the values for defineEnvironment(), which the new boot runs
        $this->configBeforeBoot = $config;

        // Tear the current application down and boot a new one
        parent::tearDown();
        self::setUp();
    }

    /**
     * Boot a fresh application with the given host providers registered after
     * the add-on's.
     *
     * Laravel registers a host's own providers after its packages' providers,
     * so the order the add-on's registrations take against a host's can only be
     * tested by booting the host's providers in that place. Like
     * {@see self::rebootWithConfig()}, this does not run a file's beforeEach
     * hooks a second time.
     *
     * @param  list<class-string>  $providers  Class names of the host's providers, in registration order.
     */
    public function rebootWithHostProviders(array $providers): void
    {
        // Remember the providers for getPackageProviders(), which the new boot runs
        $this->hostProviders = $providers;

        // Tear the current application down and boot a new one
        parent::tearDown();
        self::setUp();
    }

    /**
     * Register Statamic's and the add-on's providers, then any host providers.
     *
     * This method also gives each parallel worker its own add-on manifest.
     * Testbench's workers share one application skeleton, and Testbench gives each
     * its own `services.php` and `packages.php` but not Statamic's `addons.php`.
     * On Windows two workers rewriting that file at once can fail with "Access is
     * denied" (UAMS-Web/aether-logo-list#89). Statamic reads `STATAMIC_ADDONS_CACHE`
     * when its provider registers, so it is set on every boot before that:
     * Testbench calls this method ahead of registering providers, while
     * `getEnvironmentSetUp()` runs after they have registered.
     *
     * @param  Application  $app  The application being configured.
     * @return array<int, class-string> Class names of the providers, in registration order.
     */
    #[\Override]
    protected function getPackageProviders($app): array
    {
        // Point Statamic's add-on manifest at this worker's file, if any
        $manifest = self::addonsCachePath($_SERVER['TEST_TOKEN'] ?? null);
        if ($manifest !== null) {
            $_SERVER['STATAMIC_ADDONS_CACHE'] = $manifest;
        }

        return [...parent::getPackageProviders($app), ...$this->hostProviders];
    }

    /**
     * Give each parallel worker its own license-check cache, after Statamic's
     * test case sets the shared one.
     *
     * Every authenticated Control Panel page asks Statamic's license check, which
     * takes a file lock in the `outpost` cache store. Statamic's `AddonTestCase`
     * points that store at one directory for every worker, so on Windows a worker
     * opening the lock file while another holds it fails with "Permission denied",
     * failing whichever test was rendering a page (#126). A directory per worker
     * keeps the lock and the cached response apart, and still keeps the response
     * between tests, so the check does not reach the network on every test.
     *
     * Statamic sets the store here rather than in `defineEnvironment()`, which runs
     * first, so the override must follow the parent call.
     *
     * @param  Application  $app  The application being configured.
     */
    #[\Override]
    protected function getEnvironmentSetUp($app): void
    {
        // Let Statamic's test case configure the environment first
        parent::getEnvironmentSetUp($app);

        // Point the license-check cache at this worker's directory, if any
        $path = self::outpostCachePath($_SERVER['TEST_TOKEN'] ?? null);
        if ($path !== null) {
            $app['config']->set('cache.stores.outpost.path', $path);
        }

        // Keep this worker's asset containers apart from every other worker's
        $containersPath = self::assetContainersPath(
            $app['config']->get('statamic.stache.stores.asset-containers.directory'),
            $_SERVER['TEST_TOKEN'] ?? null
        );
        if ($containersPath !== null) {
            $app['config']->set('statamic.stache.stores.asset-containers.directory', $containersPath);
        }

        // Keep this worker's collections and entries apart too: both stores read one directory,
        // so a collection file another worker deletes mid-read fails this worker's Stache load
        foreach (['collections', 'entries'] as $store) {
            $storePath = self::assetContainersPath(
                $app['config']->get("statamic.stache.stores.{$store}.directory"),
                $_SERVER['TEST_TOKEN'] ?? null
            );
            if ($storePath !== null) {
                $app['config']->set("statamic.stache.stores.{$store}.directory", $storePath);
            }
        }
    }

    /**
     * The asset container directory for a parallel worker token, or null
     * outside a parallel run.
     *
     * Statamic's `AddonTestCase` points the asset container store at one fixtures directory,
     * so a container one worker saves is a container every other worker loads. A container
     * whose disk only the saving worker has faked then fails the other worker's entry save
     * with "Disk [...] does not have a configured driver" (#19).
     *
     * @param  mixed  $shared  The directory Statamic's test case configured for every worker.
     * @param  mixed  $token  The parallel worker token, or null outside a parallel run.
     * @return ?string The worker's container directory, or null without a usable token.
     */
    public static function assetContainersPath(mixed $shared, mixed $token): ?string
    {
        if (! is_string($shared) || (! is_string($token) && ! is_int($token))) {
            return null;
        }

        return rtrim($shared, '/\\')."-{$token}";
    }

    /**
     * The add-on manifest path for a parallel worker token, or null outside a
     * parallel run. It is relative to the application's base path, because
     * Statamic treats a Windows drive path as relative.
     *
     * @param  mixed  $token  The parallel worker token, or null outside a parallel run.
     * @return ?string The worker's manifest path, or null without a usable token.
     */
    public static function addonsCachePath(mixed $token): ?string
    {
        return is_string($token) || is_int($token) ? "bootstrap/cache/test_{$token}_addons.php" : null;
    }

    /**
     * The license-check cache directory for a parallel worker token, or null
     * outside a parallel run.
     *
     * @param  mixed  $token  The parallel worker token, or null outside a parallel run.
     * @return ?string The worker's cache directory, or null without a usable token.
     */
    public static function outpostCachePath(mixed $token): ?string
    {
        return is_string($token) || is_int($token) ? storage_path("framework/cache/outpost-data-{$token}") : null;
    }

    /**
     * Give the application an encryption key, which a Control Panel request
     * needs for its session, and register the REST and GraphQL routes.
     *
     * @param  Application  $app  The application being configured.
     */
    protected function defineEnvironment($app): void
    {
        // Set an encryption key for the session
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));

        // Statamic registers the REST and GraphQL routes while booting, and only when
        // enabled, so they are enabled here; which resources they expose, and the Pro
        // edition they require, are read per request and left to each test.
        $app['config']->set('statamic.api.enabled', true);
        $app['config']->set('statamic.graphql.enabled', true);

        // Capture sent mail in memory, so a notification test can read what was sent
        $app['config']->set('mail.default', 'array');

        // Quiz scoring is on by default; set here too, so a test that turns it off has a known start.
        $app['config']->set('aether-form-settings.quiz_scoring', true);

        // Apply the values a test rebooted with, before the add-on boots
        foreach ($this->configBeforeBoot as $key => $value) {
            $app['config']->set($key, $value);
        }
    }
}
