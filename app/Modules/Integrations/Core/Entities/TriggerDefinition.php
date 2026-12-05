<?php

namespace App\Modules\Integrations\Core\Entities;

use App\Modules\Integrations\Core\ValueObjects\FieldDefinition;
use App\Modules\Integrations\Core\ValueObjects\ScopeIdentifier;
use App\Modules\Integrations\Core\ValueObjects\TriggerStrategy;

final class TriggerDefinition
{
    /**
     * @param  ScopeIdentifier[]  $requiredScopes
     * @param  FieldDefinition[]  $fields
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
        public readonly TriggerStrategy $strategy,
        public readonly array $requiredScopes = [],
        public readonly ?string $capability = null,
        public readonly array $fields = [],
        public readonly ?string $labelKey = null,
        public readonly ?string $descriptionKey = null,
        /**
         * False when the catalog declares the trigger but no poll
         * strategy handles it yet. Same contract as
         * ActionDefinition::$implemented: projected by the catalog and
         * rejected by validation, so it can be displayed but never run.
         */
        public readonly bool $implemented = true,
    ) {}
}
