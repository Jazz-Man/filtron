<?php

namespace Filtron\SimpleFiltron;

class FieldConfig {

    public function __construct( protected string $name, protected bool $required ) {}

    public function isRequired(): bool {
        return $this->required;
    }

    public function getName(): string {
        return $this->name;
    }
}
