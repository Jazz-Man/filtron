<?php

namespace Filtron\SimpleFiltron;

use JetBrains\PhpStorm\Deprecated;

#[Deprecated]
class FieldConfig {

    public function __construct( protected string $name, protected bool $required ) {}

    public function isRequired(): bool {
        return $this->required;
    }

    public function getName(): string {
        return $this->name;
    }
}
