<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Forms\Settings\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Statamic\Facades\Blink;
use Statamic\Fields\Fieldtype;
use Statamic\Fields\FieldtypeRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use UAMSWeb\Aether\Forms\Settings\Mail\FormNotificationEmail;

/**
 * Declares the `attach_to_email` setting on upload fields while a form blueprint's field is edited.
 *
 * {@see FormNotificationEmail} leaves an `assets` or `form_upload` field out of a notification
 * unless the field's config sets `attach_to_email`. Statamic has no such setting, so the add-on
 * declares it: a toggle in the field's settings, shown only for a field of a form blueprint, where
 * the email reads it (UAMS-Web/aether-form-settings#199).
 *
 * Statamic builds the settings the field editor shows in the `fields.edit` request. It does not say
 * which blueprint the field is in, so the page the editor was opened from decides: the referer must
 * be a form blueprint's edit page, the signal Statamic's own `fields.update` reads to reserve the
 * `date` handle in forms. `fields.update` and the blueprint save need no declaration: each keeps a
 * config key Statamic does not know, and a key that is missing or false reads as off.
 *
 * Two limits follow from reading the field editor's page. A field of a fieldset is edited on the
 * fieldset's page, so a field a form imports from a fieldset is not offered the toggle and is left
 * out of the email. An `assets` field nested in a Group is offered it, though the email, like
 * Statamic's own, attaches only the form's top-level fields.
 *
 * The setting is added to the class that each handle resolves to, so it follows an add-on that
 * replaces the `assets` fieldtype with a subclass, and `form_upload` only where the installed
 * Statamic has that fieldtype. It is removed again when the request ends, so a long-running worker
 * does not carry it into the next request, and an existing setting of the same name is put back.
 */
final class DeclareAttachToEmailSetting
{
    /**
     * The config key the notification email reads.
     */
    public const string SETTING = 'attach_to_email';

    /**
     * The fieldtype handles the notification email filters by the setting.
     *
     * @var list<string>
     */
    public const array FIELDTYPES = ['assets', 'form_upload'];

    /**
     * The route that builds a field's settings for the field editor.
     */
    private const string FIELD_SETTINGS_ROUTE = 'statamic.cp.fields.edit';

    /**
     * The route of a form blueprint's edit page.
     */
    private const string FORM_BLUEPRINT_ROUTE = 'statamic.cp.blueprints.forms.edit';

    /**
     * Create the middleware.
     *
     * @param  Router  $router  Matches the referer against the registered routes.
     * @param  FieldtypeRepository  $fieldtypes  Resolves each handle to its registered class.
     */
    public function __construct(
        private readonly Router $router,
        private readonly FieldtypeRepository $fieldtypes,
    ) {}

    /**
     * Declare the setting for the duration of a form blueprint's field request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Leave every request but a form blueprint's field settings alone
        if (! $request->routeIs(self::FIELD_SETTINGS_ROUTE) || ! $this->refersFromFormBlueprint($request)) {
            return $next($request);
        }

        // Declare the toggle on every filtered fieldtype, remembering what was there
        $classes = $this->fieldtypeClasses();
        $previous = self::swap($classes, array_map(self::setting(...), $classes));

        try {
            return $next($request);
        } finally {
            // Put the settings back as they were, whatever the request did
            self::swap($classes, $previous);
        }
    }

    /**
     * The toggle the setting is declared as.
     *
     * @return array<string, mixed>
     */
    public static function setting(): array
    {
        return [
            'type' => 'toggle',
            'display' => __('Attach to Email'),
            'instructions' => __("Attach the files uploaded to this field to the form's notification emails. A notification attaches files only when its own Attachments setting is on."),
        ];
    }

    /**
     * Whether the request was sent from a form blueprint's edit page.
     */
    private function refersFromFormBlueprint(Request $request): bool
    {
        $referer = $request->headers->get('referer');

        // Match on the referer's path alone, without the base path of a site served from a subdirectory
        $path = \is_string($referer) ? parse_url($referer, PHP_URL_PATH) : null;

        if (! \is_string($path)) {
            return false;
        }

        $base = $request->getBaseUrl();

        if (str_starts_with($path, $base.'/')) {
            $path = substr($path, \strlen($base));
        }

        // Match on this request's own host: a cached route table reads the host, and a site that limits
        // its trusted hosts refuses the `localhost` that a path alone would be given
        $url = $request->getSchemeAndHttpHost().$path;

        try {
            $route = $this->router->getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            // A referer that matches no route is no form blueprint
            return false;
        }

        return $route->getName() === self::FORM_BLUEPRINT_ROUTE;
    }

    /**
     * The registered class of each filtered fieldtype the installed Statamic has, keyed by handle.
     *
     * @return array<string, class-string<Fieldtype>>
     */
    private function fieldtypeClasses(): array
    {
        $registered = $this->fieldtypes->classes();
        $classes = [];

        foreach (self::FIELDTYPES as $handle) {
            $class = data_get($registered, $handle);

            // Skip a handle this Statamic does not have, such as `form_upload` before it was added
            if (\is_string($class) && is_a($class, Fieldtype::class, true)) {
                $classes[$handle] = $class;
            }
        }

        return $classes;
    }

    /**
     * Set the extra config field of each fieldtype, and return what each held before.
     *
     * Statamic keeps the fields appended to a fieldtype's config in a protected static map keyed by
     * class, with no way to remove one, so the map is read and written in the scope of the class
     * that declares it. Each fieldtype's cached config is forgotten, so the next read sees the change.
     *
     * @param  array<string, class-string<Fieldtype>>  $classes  The class of each fieldtype, keyed by handle.
     * @param  array<string, array<array-key, mixed>|null>  $fields  The field config to set, keyed by handle,
     *                                                               where null or a missing handle removes the field.
     * @return array<string, array<array-key, mixed>|null> Each fieldtype's previous field config, keyed by handle,
     *                                                     or null where it had none.
     */
    private static function swap(array $classes, array $fields): array
    {
        $previous = [];
        $setting = self::SETTING;

        // Bound to Fieldtype, where `self` would name Fieldtype, so the key travels in as a variable
        $swap = Closure::bind(static function () use ($classes, $fields, $setting, &$previous): void {
            $map = \is_array(Fieldtype::$extraConfigFields) ? Fieldtype::$extraConfigFields : [];

            foreach ($classes as $handle => $class) {
                $own = \is_array($map[$class] ?? null) ? $map[$class] : [];
                $before = $own[$setting] ?? null;
                $previous[$handle] = \is_array($before) ? $before : null;

                $field = $fields[$handle] ?? null;

                if ($field === null) {
                    unset($own[$setting]);
                } else {
                    $own[$setting] = $field;
                }

                $map[$class] = $own;
                Blink::forget('config-fields-'.$handle);
            }

            Fieldtype::$extraConfigFields = $map;
        }, null, Fieldtype::class);

        $swap();

        return $previous;
    }
}
