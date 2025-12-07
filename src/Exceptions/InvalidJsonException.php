<?php

namespace Filtron\Exceptions;

use Exception;

class InvalidJsonException extends Exception {

    public static function fromError( string $error ): self {
        return new self( "Invalid JSON provided: {$error}" );
    }
}
