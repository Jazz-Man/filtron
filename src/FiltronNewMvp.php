<?php

namespace Filtron;

use Filtron\Support\DataLoader;

readonly class FiltronNewMvp {

    public function __construct( private DataLoader $dataLoader ) {}

    public function getData() {
        return $this->dataLoader->getData();
    }
}
