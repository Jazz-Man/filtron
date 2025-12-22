<?php

namespace Filtron\Traits;

use Filtron\Collections\FieldConfigCollection;
use JetBrains\PhpStorm\Deprecated;

trait DeprecatedMethods {

    #[Deprecated( 'This method is no longer needed.' )]
    public function withFieldConfigs( FieldConfigCollection $fieldConfigs ): self {

        return $this;
    }

    #[Deprecated( 'This method is no longer needed.' )]
    public function validateOnly(): self {

        return $this;
    }

    #[Deprecated( 'This method is no longer needed.' )]
    public function getFieldConfig(): self {

        return $this;
    }

    #[Deprecated( 'This method is no longer needed.' )]
    public function validateField( ...$args ): self {

        return $this;
    }

    #[Deprecated( 'This method is no longer needed.' )]
    public function validateItem( ...$args ): self {

        return $this;
    }
}
