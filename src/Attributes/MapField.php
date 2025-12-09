<?php

declare( strict_types=1 );

namespace Filtron\Attributes;

use Attribute;
use Filtron\Enums\ErrorStrategy;

/**
 * Maps a JSON field to a class property.
 *
 * Example:
 * #[MapField('user_id')]
 * public int $id;
 *
 * #[MapField('user.profile.name', trim: true, required: true)]
 * public string $name;
 *
 * #[MapField('age', strict: true, onError: ErrorStrategy::Throw)]
 * public int $age;
 */
#[Attribute( Attribute::TARGET_PROPERTY )]
final readonly class MapField {

    public function __construct(
        public string $field,
        public bool $trim = false,
        public bool $convertEmptyToNull = false,
        public mixed $default = null,
        public bool $required = false,
        public bool $strict = false,
        public ErrorStrategy $onError = ErrorStrategy::UseDefault,
    ) {}
}
