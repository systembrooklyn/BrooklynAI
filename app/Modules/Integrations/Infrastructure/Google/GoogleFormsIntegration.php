<?php

namespace App\Modules\Integrations\Infrastructure\Google;

use App\Modules\Integrations\Core\Contracts\IntegrationProvider;
use App\Modules\Integrations\Core\Entities\ActionDefinition;
use App\Modules\Integrations\Core\Entities\AuthDefinition;
use App\Modules\Integrations\Core\Entities\IntegrationDefinition;
use App\Modules\Integrations\Core\Entities\TriggerDefinition;
use App\Modules\Integrations\Core\ValueObjects\FieldDefinition;
use App\Modules\Integrations\Core\ValueObjects\IntegrationKey;
use App\Modules\Integrations\Core\ValueObjects\ProviderKey;
use App\Modules\Integrations\Core\ValueObjects\ScopeIdentifier;
use App\Modules\Integrations\Core\ValueObjects\TriggerStrategy;

/**
 * Google Forms integration — drive.file only, by explicit user instruction.
 *
 * The Forms API normally requires forms.* scopes. No forms.* scope is
 * declared here: a Picker-selected form is a file the user opened with
 * this app, and the Forms client calls the API with drive.file only.
 * That has NOT been verified live against Google. If Google returns
 * 401/403, GoogleFormsClient re-throws with a message naming the exact
 * operation and stating that adding a forms.* scope needs the user's
 * explicit approval. A live 401/403 is the proof the user asked for
 * before any scope decision.
 */
final class GoogleFormsIntegration implements IntegrationProvider
{
    private const NS = 'integrations::catalog.google_forms';
    private const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    public function definition(): IntegrationDefinition
    {
        $scope = ScopeIdentifier::fromString(self::SCOPE);

        return new IntegrationDefinition(
            key: IntegrationKey::fromString('google.forms'),
            providerKey: ProviderKey::fromString('google'),
            name: 'Google Forms',
            description: 'Read forms and responses in Google Forms.',
            category: 'productivity',
            auth: new AuthDefinition(type: 'oauth2', providerKey: ProviderKey::fromString('google')),
            nameKey: self::NS . '.name',
            descriptionKey: self::NS . '.description',
            actions: $this->getActions($scope),
            triggers: $this->getTriggers($scope),
        );
    }

    private function getActions(ScopeIdentifier $scope): array
    {
        return [
            new ActionDefinition(
                key: 'get_form_details',
                label: 'Get Form Details',
                description: 'Retrieve a form\'s title, description and questions.',
                labelKey: self::NS . '.actions.get_form_details.label',
                descriptionKey: self::NS . '.actions.get_form_details.description',
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                ],
            ),
            new ActionDefinition(
                key: 'add_questions',
                label: 'Add Questions',
                description: 'Add questions to a form. Questions is a JSON array of {title, type, required, paragraph, options, choice_type, shuffle, low, high, low_label, high_label}.',
                labelKey: self::NS . '.actions.add_questions.label',
                descriptionKey: self::NS . '.actions.add_questions.description',
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                    new FieldDefinition(key: 'questions', label: 'Questions (JSON Array)', type: 'string', required: true),
                ],
            ),
            new ActionDefinition(
                key: 'update_form',
                label: 'Update Form',
                description: 'Update a form\'s title, description and/or questions.',
                labelKey: self::NS . '.actions.update_form.label',
                descriptionKey: self::NS . '.actions.update_form.description',
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                    new FieldDefinition(key: 'title', label: 'Title', type: 'string', required: false),
                    new FieldDefinition(key: 'description', label: 'Description', type: 'string', required: false),
                    new FieldDefinition(key: 'questions', label: 'Questions (JSON Array)', type: 'string', required: false),
                ],
            ),
            new ActionDefinition(
                key: 'read_form_responses',
                label: 'Read Form Responses',
                description: 'List responses submitted to a form.',
                labelKey: self::NS . '.actions.read_form_responses.label',
                descriptionKey: self::NS . '.actions.read_form_responses.description',
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                    new FieldDefinition(key: 'page_size', label: 'Page Size', type: 'integer', required: false),
                    new FieldDefinition(key: 'page_token', label: 'Page Token', type: 'string', required: false),
                ],
            ),
            new ActionDefinition(
                key: 'get_response_details',
                label: 'Get Response Details',
                description: 'Retrieve a single submitted response.',
                labelKey: self::NS . '.actions.get_response_details.label',
                descriptionKey: self::NS . '.actions.get_response_details.description',
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                    new FieldDefinition(key: 'response_id', label: 'Response ID', type: 'string', required: true),
                ],
            ),
        ];
    }

    private function getTriggers(ScopeIdentifier $scope): array
    {
        return [
            new TriggerDefinition(
                key: 'new_form_response',
                label: 'New Form Response',
                description: 'Trigger when a new response is submitted to the form.',
                labelKey: self::NS . '.triggers.new_form_response.label',
                descriptionKey: self::NS . '.triggers.new_form_response.description',
                strategy: TriggerStrategy::Poll,
                requiredScopes: [$scope],
                capability: 'forms',
                fields: [
                    new FieldDefinition(key: 'form_id', label: 'Form ID', type: 'string', required: true, pickerResourceType: 'form'),
                ],
            ),
        ];
    }
}
