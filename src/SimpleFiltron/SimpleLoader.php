<?php

namespace Filtron\SimpleFiltron;

use Closure;
use Exception;
use Filtron\Dto\DataObject;
use JetBrains\PhpStorm\Deprecated;
use stdClass;

#[Deprecated]
class SimpleLoader {

    private bool $dataAdded = false;

    /**
     * @var FieldLoadConfig[]
     */
    private array $fields = [];

    /**
     * @var object[]
     */
    private array $data = [];

    public function __construct() {}

    /**
     * @throws Exception
     */
    public function addField( FieldConfig $fieldConfig, callable|Closure $loader ): void {
        if ( $this->dataAdded ) {
            throw new Exception( 'Cannot add fields after data has been added.' );
        }

        if ( ! $loader instanceof Closure ) {
            $loader = Closure::fromCallable( $loader );
        }
        $this->fields[] = new FieldLoadConfig( $fieldConfig, $loader );
    }

    public function addData( mixed $data ): void {
        $this->dataAdded = true;
        $dataObject = new DataObject($data);

        foreach ( $this->fields as $fieldLoadConfig ) {
            $fieldValue = \call_user_func( $fieldLoadConfig->loader, $data, $fieldLoadConfig->fieldConfig );

            $dataObject->{$fieldLoadConfig->fieldConfig->getName()} = $fieldValue;
        }
        $this->data[] = $dataObject;
    }

    public function getData(): FiltronConfigData {
        $fieldConfig = [];

        foreach ( $this->fields as $fieldLoadConfig ) {
            $fieldConfig[] = $fieldLoadConfig->fieldConfig;
        }

        return new FiltronConfigData( $this->data, $fieldConfig );
    }
}
