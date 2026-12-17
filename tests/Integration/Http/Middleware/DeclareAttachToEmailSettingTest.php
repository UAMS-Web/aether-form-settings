<?php

declare(strict_types=1);

// cspell:ignore subcp

use Illuminate\Http\Request;
use Illuminate\Routing\CompiledRouteCollection;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Support\Collection;
use Statamic\Auth\File\User;
use Statamic\Fields\Field;
use Statamic\Fields\FieldTransformer;
use Statamic\Fields\Fieldtype;
use Statamic\Fields\FieldtypeRepository;
use Statamic\Fieldtypes\Assets\Assets as CoreAssets;
use Statamic\Http\Controllers\CP\Fields\FieldsController;
use Symfony\Component\HttpFoundation\Response;
use UAMSWeb\Aether\Forms\Settings\Http\Middleware\DeclareAttachToEmailSetting;

/**
 * Drives {@see DeclareAttachToEmailSetting} with hand-built Control Panel requests, and Statamic's
 * own `FieldsController` behind it, so each check reads the settings an editor is shown and the
 * values the field editor sends back (UAMS-Web/aether-form-settings#199): the toggle is offered for
 * an `assets` field, and a `form_upload` field where that fieldtype exists, only in a form blueprint;
 * it follows a subclass that replaces `assets`; and it is gone again once the request ends. That an
 * unflagged field is left out of the email is pinned by FormEmailAttachToEmailTest.
 *
 * @covers \UAMSWeb\Aether\Forms\Settings\Http\Middleware\DeclareAttachToEmailSetting
 *
 * @command  vendor/bin/pest tests/Integration/Http/Middleware/DeclareAttachToEmailSettingTest.php
 */

/**
 * A request to a named Control Panel route, resolved to that route, sent from the given page.
 *
 * @param  string  $route  The route name without the `statamic.cp.` prefix.
 * @param  string|null  $referer  The page the request came from, or null for none.
 * @param  array<string, mixed>  $payload  The request body.
 */
function attachSettingRequest(string $route, ?string $referer, array $payload = []): Request
{
    $request = Request::create(mustBeString(cp_route($route), 'route URL'), 'POST', $payload);

    if ($referer !== null) {
        $request->headers->set('referer', $referer);
    }

    $resolved = mustBe(Route::class, app(Router::class)->getRoutes()->getByName('statamic.cp.'.$route), 'route');
    $resolved->bind($request);

    $request->setRouteResolver(fn (): object => $resolved);

    return $request;
}

afterEach(function (): void {
    // Trusted hosts are static too, so a test that limits them would limit the next one
    Request::setTrustedHosts([]);

    // Statamic's appended config fields are static, so they outlive the application a test boots
    Closure::bind(static function (): void {
        $map = mustBeArray(Fieldtype::$extraConfigFields, 'appended config fields');

        foreach ($map as $class => $fields) {
            $fields = mustBeArray($fields, 'appended fields of '.$class);
            unset($fields[DeclareAttachToEmailSetting::SETTING]);
            $map[$class] = $fields;
        }

        Fieldtype::$extraConfigFields = $map;
    }, null, Fieldtype::class)();
});

/**
 * The edit page of the `contact` form's blueprint.
 */
function attachSettingFormBlueprintPage(): string
{
    return mustBeString(cp_route('blueprints.forms.edit', 'contact'), 'form blueprint URL');
}

/**
 * The fieldtype registered for a handle.
 */
function attachSettingFieldtype(string $handle): Fieldtype
{
    return mustBe(Fieldtype::class, app(FieldtypeRepository::class)->find($handle), $handle.' fieldtype');
}

/**
 * Run the middleware around a call, and return what the call returned.
 *
 * @param  Closure(Request): mixed  $inside  Runs where the controller would.
 */
function attachSettingThrough(Request $request, Closure $inside): mixed
{
    $result = null;

    app(DeclareAttachToEmailSetting::class)->handle($request, function (Request $request) use ($inside, &$result): Response {
        $result = $inside($request);

        return new Response;
    });

    return $result;
}

/**
 * What Statamic's field editor is given to open a field of a fieldtype.
 *
 * @param  string|null  $referer  The page the editor was opened from, or null for none.
 * @param  array<string, mixed>  $values  The field's current config.
 * @return array<string, mixed>
 */
function attachSettingEditorResponse(?string $referer, string $type = 'assets', array $values = []): array
{
    $request = attachSettingRequest('fields.edit', $referer, ['type' => $type, 'values' => $values]);

    return mustBeStringKeyed(attachSettingThrough($request, fn (Request $request): mixed => app(FieldsController::class)->edit($request)), 'edit response');
}

/**
 * The settings Statamic's field editor is given for a fieldtype, keyed by handle.
 *
 * @param  string|null  $referer  The page the editor was opened from, or null for none.
 * @return array<string, array<string, mixed>>
 */
function attachSettingEditorFields(?string $referer, string $type = 'assets'): array
{
    $response = attachSettingEditorResponse($referer, $type);
    $blueprint = mustBeStringKeyed($response['blueprint'] ?? null, 'settings blueprint');
    $fields = [];

    // Collect every field of every section of every tab, keyed by its handle
    foreach (mustBeArray($blueprint['tabs'] ?? null, 'tabs') as $tab) {
        foreach (mustBeArray(mustBeStringKeyed($tab, 'tab')['sections'] ?? null, 'sections') as $section) {
            foreach (mustBeArray(mustBeStringKeyed($section, 'section')['fields'] ?? null, 'fields') as $field) {
                $field = mustBeStringKeyed($field, 'field');
                $fields[mustBeString($field['handle'] ?? null, 'field handle')] = $field;
            }
        }
    }

    return $fields;
}

/**
 * Whether a fieldtype's config, read outside any request, declares the setting.
 */
function attachSettingDeclaredNow(string $handle = 'assets'): bool
{
    return attachSettingFieldtype($handle)->configFields()->get(DeclareAttachToEmailSetting::SETTING) instanceof Field;
}

it('offers the toggle, off by default, in an assets field of a form blueprint', function (): void {
    $fields = attachSettingEditorFields(attachSettingFormBlueprintPage());

    expect($fields)->toHaveKey(DeclareAttachToEmailSetting::SETTING)
        ->and($fields[DeclareAttachToEmailSetting::SETTING])->toMatchArray([
            'type' => 'toggle',
            'display' => 'Attach to Email',
        ])
        ->and($fields[DeclareAttachToEmailSetting::SETTING]['instructions'])->toContain('Attachments setting')
        ->and(mustBeStringKeyed(attachSettingEditorResponse(attachSettingFormBlueprintPage())['values'] ?? null, 'values'))
        ->toMatchArray([DeclareAttachToEmailSetting::SETTING => false]);
});

it('opens a flagged field with the toggle on', function (): void {
    $response = attachSettingEditorResponse(attachSettingFormBlueprintPage(), values: [DeclareAttachToEmailSetting::SETTING => true]);

    expect(mustBeStringKeyed($response['values'] ?? null, 'values'))->toMatchArray([DeclareAttachToEmailSetting::SETTING => true]);
});

it('keeps the value the editor turns on or off', function (bool $attach): void {
    $request = attachSettingRequest('fields.update', attachSettingFormBlueprintPage(), [
        'type' => 'assets',
        'values' => ['handle' => 'upload', 'display' => 'Upload', 'container' => ['uploads'], DeclareAttachToEmailSetting::SETTING => $attach],
    ]);

    $values = mustBeStringKeyed(attachSettingThrough($request, fn (Request $request): mixed => app(FieldsController::class)->update($request)), 'update response');

    expect($values)->toHaveKey(DeclareAttachToEmailSetting::SETTING)
        ->and($values[DeclareAttachToEmailSetting::SETTING])->toBe($attach);
})->with(['on' => true, 'off' => false]);

it('leaves the field settings alone outside a form blueprint', function (?string $referer): void {
    expect(attachSettingEditorFields($referer))->not->toHaveKey(DeclareAttachToEmailSetting::SETTING);
})->with([
    'a collection blueprint' => fn (): string => mustBeString(cp_route('blueprints.collections.edit', ['pages', 'page']), 'collection blueprint URL'),
    'a page no route matches' => 'http://localhost/nowhere/at/all',
    'an empty referer' => '',
    'a referer with no path' => 'https://localhost',
    'a malformed referer' => 'http:///cp/fields/blueprints/forms/contact/edit',
    'no referer' => null,
]);

it('reads the referer of a site served from a subdirectory without its base path', function (string $referer, bool $declared): void {
    $request = Request::create('http://localhost/sub/cp/fields/edit', 'POST', server: [
        'SCRIPT_FILENAME' => '/var/www/public/index.php',
        'SCRIPT_NAME' => '/sub/index.php',
        'PHP_SELF' => '/sub/index.php',
    ]);
    $request->headers->set('referer', 'http://localhost'.$referer);

    $resolved = mustBe(Route::class, app(Router::class)->getRoutes()->getByName('statamic.cp.fields.edit'), 'route');
    $request->setRouteResolver(fn (): object => $resolved);

    expect($request->getBaseUrl())->toBe('/sub')
        ->and(attachSettingThrough($request, fn (): bool => attachSettingDeclaredNow()))->toBe($declared);
})->with([
    'the form blueprint under the base path' => ['/sub/cp/fields/blueprints/forms/contact/edit', true],
    'the form blueprint outside the base path, matched as it stands' => ['/cp/fields/blueprints/forms/contact/edit', true],
    "a path that only begins with the base path's text" => ['/subcp/fields/blueprints/forms/contact/edit', false],
    "a first segment that only begins with the base path's text" => ['/subway/cp/fields/blueprints/forms/contact/edit', false],
]);

it('answers a field settings request on a site with cached routes and limited trusted hosts', function (string $page, bool $declared): void {
    $host = 'https://site.example.test';
    $router = app(Router::class);

    // Sign in first: the test's boot request is for `localhost`, which is refused once the hosts are limited
    $user = new User;
    $user->id('editor');
    $user->email('editor@example.test');
    $user->makeSuper();
    $this->actingAs($user);

    // Swap in the compiled route table `route:cache` gives a site, which reads the host of what it matches
    $router->setCompiledRoutes(mustBe(RouteCollection::class, $router->getRoutes(), 'uncached routes')->compile());

    // Accept the site's own host only, as Laravel's `trustHosts()` middleware does outside local and tests
    Request::setTrustedHosts(['^site\\.example\\.test$']);

    $response = $this->postJson(
        $host.'/cp/fields/edit',
        ['type' => 'assets', 'reference' => false, 'values' => ['type' => 'assets']],
        ['referer' => $host.$page],
    );

    $response->assertOk();

    expect($router->getRoutes())->toBeInstanceOf(CompiledRouteCollection::class)
        ->and(\array_key_exists(DeclareAttachToEmailSetting::SETTING, mustBeArray($response->json('values'), 'values')))->toBe($declared);
})->with([
    'from a collection blueprint' => ['/cp/fields/blueprints/collections/pages/page/edit', false],
    'from a form blueprint' => ['/cp/fields/blueprints/forms/contact/edit', true],
]);

it('declares nothing when no route matches the referer', function (): void {
    // With no routes at all the referer matches nothing, as on a site whose front-end routes are off
    $middleware = new DeclareAttachToEmailSetting(new Router(app('events')), app(FieldtypeRepository::class));
    $declared = null;

    $middleware->handle(attachSettingRequest('fields.edit', attachSettingFormBlueprintPage()), function () use (&$declared): Response {
        $declared = attachSettingDeclaredNow();

        return new Response;
    });

    expect($declared)->toBeFalse();
});

it('skips a filtered handle registered to a class that is not a fieldtype', function (): void {
    $extensions = mustBe(Collection::class, app('statamic.extensions'), 'extensions');
    $fieldtypes = mustBe(Collection::class, $extensions->get(Fieldtype::class), 'registered fieldtypes');
    $extensions->put(Fieldtype::class, $fieldtypes->put('form_upload', stdClass::class));

    $request = attachSettingRequest('fields.edit', attachSettingFormBlueprintPage());
    $appendedTo = attachSettingThrough($request, fn (): array => array_keys(mustBeArray(Closure::bind(
        static fn (): mixed => Fieldtype::$extraConfigFields,
        null,
        Fieldtype::class,
    )(), 'appended config fields')));

    expect($appendedTo)->toContain(CoreAssets::class)->not->toContain(stdClass::class);
});

it('declares nothing for a request that is not a field settings request', function (): void {
    $request = attachSettingRequest('fields.index', attachSettingFormBlueprintPage());

    expect(attachSettingThrough($request, fn (): bool => attachSettingDeclaredNow()))->toBeFalse();
});

it('removes the toggle again once the request ends', function (): void {
    $request = attachSettingRequest('fields.edit', attachSettingFormBlueprintPage());

    expect(attachSettingThrough($request, fn (): bool => attachSettingDeclaredNow()))->toBeTrue()
        ->and(attachSettingDeclaredNow())->toBeFalse();
});

it('puts back a setting of the same name that was declared before the request', function (): void {
    $earlier = ['type' => 'text', 'display' => 'Declared elsewhere'];
    CoreAssets::appendConfigField(DeclareAttachToEmailSetting::SETTING, $earlier);

    $request = attachSettingRequest('fields.edit', attachSettingFormBlueprintPage());
    $during = attachSettingThrough($request, fn (): array => mustBe(Field::class, attachSettingFieldtype('assets')->configFields()->get(DeclareAttachToEmailSetting::SETTING), 'setting during')->config());

    $after = mustBe(Field::class, attachSettingFieldtype('assets')->configFields()->get(DeclareAttachToEmailSetting::SETTING), 'setting after');

    expect($during)->toMatchArray(['type' => 'toggle'])
        ->and($after->config())->toMatchArray($earlier);
});

it('follows an add-on that replaces the assets fieldtype', function (): void {
    AttachSettingReplacementAssets::register();

    expect(attachSettingFieldtype('assets'))->toBeInstanceOf(AttachSettingReplacementAssets::class)
        ->and(attachSettingEditorFields(attachSettingFormBlueprintPage()))->toHaveKey(DeclareAttachToEmailSetting::SETTING);
});

it('offers the toggle in a form_upload field where Statamic has that fieldtype', function (): void {
    AttachSettingFormUpload::register();

    expect(attachSettingEditorFields(attachSettingFormBlueprintPage(), 'form_upload'))->toHaveKey(DeclareAttachToEmailSetting::SETTING)
        ->and(attachSettingEditorFields(attachSettingFormBlueprintPage(), 'text'))->not->toHaveKey(DeclareAttachToEmailSetting::SETTING);
});

it('keeps a flagged field flagged when the form blueprint is saved', function (): void {
    // The blueprint save is not a field settings request, so the setting is undeclared here, as it is there
    $saved = mustBeStringKeyed(FieldTransformer::fromVue([
        'type' => 'inline',
        'handle' => 'upload',
        'config' => ['type' => 'assets', 'display' => 'Upload', DeclareAttachToEmailSetting::SETTING => true],
    ]), 'saved field');

    expect(attachSettingDeclaredNow())->toBeFalse()
        ->and($saved['field'])->toMatchArray([DeclareAttachToEmailSetting::SETTING => true]);
});

it('registers the middleware only while the add-on sends the notifications', function (array $config, bool $registered): void {
    $this->rebootWithConfig(mustBeStringKeyed($config, 'config'));

    $group = mustBeArray(app(Router::class)->getMiddlewareGroups()['statamic.cp.authenticated'] ?? null, 'middleware group');

    expect(\in_array(DeclareAttachToEmailSetting::class, $group, true))->toBe($registered)
        ->and($group)->not->toBeEmpty();
})->with([
    'notifications on' => [['aether-form-settings.features.notifications' => true], true],
    'notifications off' => [['aether-form-settings.features.notifications' => false], false],
    "a job of the host's own" => [['statamic.forms.send_email_job' => AttachSettingHostJob::class], false],
]);

/**
 * Stands in for an add-on's subclass that takes over the `assets` handle.
 */
class AttachSettingReplacementAssets extends CoreAssets
{
    /**
     * The handle the subclass takes over.
     *
     * @var string
     */
    protected static $handle = 'assets';
}

/**
 * Stands in for the `form_upload` fieldtype that later Statamic releases have.
 */
class AttachSettingFormUpload extends Fieldtype
{
    /**
     * The handle of the Statamic fieldtype this stands in for.
     *
     * @var string
     */
    protected static $handle = 'form_upload';
}

/**
 * Stands in for a notification job a host names in place of Statamic's.
 */
class AttachSettingHostJob {}
