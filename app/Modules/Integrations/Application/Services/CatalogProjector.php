<?php

namespace App\Modules\Integrations\Application\Services;

use App\Modules\Integrations\Core\Entities\ActionDefinition;
use App\Modules\Integrations\Core\Entities\IntegrationDefinition;
use App\Modules\Integrations\Core\Entities\TriggerDefinition;
use App\Modules\Integrations\Core\ValueObjects\FieldDefinition;
use App\Modules\Integrations\Core\ValueObjects\PickerResourceType;
use Illuminate\Support\Facades\Cache;

final class CatalogProjector
{
    public function __construct(
        private readonly IntegrationCatalog $catalog,
    ) {}

    /**
     * @return array{integrations: array<int, array<string, mixed>>}
     */
    public function project(): array
    {
        // The catalog is static application data (it changes only
        // when code is deployed) and contains no user data at all,
        // so it is safe to cache. Labels are locale-dependent, so
        // the cache key includes the current locale. Deploys must
        // clear the cache (php artisan cache:clear), the same rule
        // as the config cache.
        return Cache::rememberForever(
            'brooklynai.catalog.projected.'.app()->getLocale(),
            function (): array {
                $integrations = array_map(
                    fn (IntegrationDefinition $definition) => $this->projectIntegration($definition),
                    $this->catalog->all(),
                );

                return ['integrations' => array_values($integrations)];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function projectIntegration(IntegrationDefinition $integration): array
    {
        $triggers = array_values(array_map(
            fn (TriggerDefinition $trigger) => $this->projectTrigger($trigger),
            $integration->triggers,
        ));
        $actions = array_values(array_map(
            fn (ActionDefinition $action) => $this->projectAction($action),
            $integration->actions,
        ));

        // Integration-level availability is derived, never hardcoded:
        // an integration is executable when at least one of its
        // triggers or actions has an execution handler. Docs and
        // Calendar have none, so they project implemented/executable
        // false as a whole — the frontend greys the integration out
        // instead of hardcoding its key.
        $implemented = false;
        foreach (array_merge($triggers, $actions) as $node) {
            if ($node['implemented']) {
                $implemented = true;
                break;
            }
        }

        return [
            'integration_key' => $integration->key->value,
            'provider_key' => $integration->providerKey->value,
            'name' => $this->resolve($integration->nameKey, $integration->name),
            'description' => $this->resolve($integration->descriptionKey, $integration->description),
            'category' => $integration->category,
            'implemented' => $implemented,
            'executable' => $implemented,
            'auth' => [
                'type' => $integration->auth->type,
            ],
            'triggers' => $triggers,
            'actions' => $actions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function projectTrigger(TriggerDefinition $trigger): array
    {
        return [
            'trigger_key' => $trigger->key,
            'label' => $this->resolve($trigger->labelKey, $trigger->label),
            'description' => $this->resolve($trigger->descriptionKey, $trigger->description),
            'strategy' => $trigger->strategy->value,
            'capability' => $trigger->capability,
            // Availability: `implemented` is the backend fact (a poll
            // strategy / handler exists), `executable` is the flag the
            // frontend gates on. They are equal today; both are emitted
            // so the editor never has to guess or hardcode a key.
            'implemented' => $trigger->implemented,
            'executable' => $trigger->implemented,
            'config' => $this->projectConfig($trigger->fields),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function projectAction(ActionDefinition $action): array
    {
        return [
            'action_key' => $action->key,
            'label' => $this->resolve($action->labelKey, $action->label),
            'description' => $this->resolve($action->descriptionKey, $action->description),
            'capability' => $action->capability,
            'implemented' => $action->implemented,
            'executable' => $action->implemented,
            'config' => $this->projectConfig($action->fields),
        ];
    }

    /**
     * Empty configs must serialize as JSON `{}`, not `[]` (mobile contract §4.4).
     *
     * @param  array<int, FieldDefinition>  $fields
     * @return array<string, array<string, mixed>>|object
     */
    private function projectConfig(array $fields): array|object
    {
        $config = [];

        foreach ($fields as $field) {
            $config[$field->key] = $this->projectField($field);
        }

        return $config === [] ? (object) [] : $config;
    }

    /**
     * @return array<string, mixed>
     */
    private function projectField(FieldDefinition $field): array
    {
        $projected = [
            'label' => $this->resolve($field->labelKey, $field->label),
            'type' => $field->type,
            'required' => $field->required,
        ];

        if ($field->descriptionKey !== null) {
            $projected['description'] = $this->resolve($field->descriptionKey, $field->description ?? '');
        } elseif ($field->description !== null) {
            $projected['description'] = $field->description;
        }

        if ($field->default !== null) {
            $projected['default'] = $field->default;
        }

        if ($field->options !== null) {
            $projected['options'] = array_values($field->options);
        }

        if ($field->options_source !== null) {
            $projected['options_source'] = $field->options_source;
        }

        // Picker-configured field: the frontend must offer Google Picker
        // (resource_type) instead of a free-text input, and POST the
        // ticket to /api/picker/attach. The field's own key is the config
        // key the stable resource ID is persisted under.
        if ($field->pickerResourceType !== null) {
            $projected['picker'] = [
                'resource_type' => $field->pickerResourceType,
                'mime_type' => PickerResourceType::mimeFor($field->pickerResourceType),
            ];
        }

        return $projected;
    }

    /**
     * Resolve a translation key. When the key is null, empty, or returns itself
     * (Laravel's signal that the key is missing), fall back to the raw English.
     */
    private function resolve(?string $key, string $fallback): string
    {
        if ($key === null || $key === '') {
            return $fallback;
        }

        $translated = __($key);

        if (! is_string($translated) || $translated === $key) {
            return $fallback;
        }

        return $translated;
    }
}
