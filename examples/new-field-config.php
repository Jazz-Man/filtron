<?php

use Filtron\Core\Filtron;
use Filtron\Data\DataLoader;
use Filtron\Data\FieldConfigCollection;
use Filtron\Data\FieldConfigDto;
use Filtron\Validation\TypeEnum;
use Filtron\Validation\TypeValidator;
use Random\RandomException;

require_once __DIR__.'/../vendor/autoload.php';

// Sample data
$firstNames = ['John', 'Jane', 'Bob', 'Alice', 'Mike', 'Sarah', 'Emma', 'Oliver', 'Isabella', 'Liam', 'Olivia', 'Noah', 'Mia', 'Ethan', 'Sophia', 'Lucas', 'Ava', 'Mason', 'Charlotte', 'Logan', 'Amelia', 'Elijah', 'Harper', 'James', 'Evelyn', 'Benjamin', 'Abigail', 'Jacob', 'Emily', 'Michael', 'Elizabeth', 'Alexander', 'Mila', 'William', 'Ella', 'Daniel', 'Avery', 'Matthew', 'Sofia', 'Henry', 'Camila', 'Joseph', 'Aria', 'Jackson', 'Scarlett', 'Samuel', 'Victoria', 'Sebastian', 'Madison', 'David', 'Luna', 'Carter', 'Grace', 'Wyatt', 'Chloe', 'Jayden', 'Penelope', 'John', 'Layla', 'Owen', 'Riley', 'Dylan', 'Zoey', 'Luke', 'Nora', 'Gabriel', 'Lily', 'Anthony', 'Eleanor', 'Isaac', 'Hannah', 'Grayson', 'Lillian', 'Jack', 'Addison', 'Julian', 'Aubrey', 'Levi', 'Ellie', 'Christopher', 'Stella', 'Joshua', 'Natalie', 'Andrew', 'Zoe', 'Theodore', 'Leah', 'Caleb', 'Hazel', 'Ryan', 'Violet', 'Asher', 'Aurora', 'Nathan', 'Savannah', 'Thomas', 'Audrey', 'Leo', 'Brooklyn', 'Isaiah', 'Bella', 'Charles', 'Claire', 'Josiah', 'Skylar', 'Maverick', 'Lucy', 'Declan', 'Paisley', 'Eli', 'Everly', 'Wayne', 'Anna', 'Luca', 'Caroline', 'Hunter', 'Nova', 'Connor', 'Genesis', 'Adrian', 'Emilia', 'Miles', 'Kennedy', 'Kai', 'Samantha', 'Zachary', 'Maya', 'Bryson', 'Willow', 'Landon', 'Kinsley', 'Xavier', 'Naomi', 'Adam', 'Aaliyah', 'Camden', 'Elena', 'Brayden', 'Sarah', 'Blake', 'Ariana', 'Jordan', 'Allison', 'Ian', 'Gabriella', 'Cooper', 'Alice', 'Jace', 'Madelyn', 'Parker', 'Cora', 'Aiden', 'Ruby', 'Jason', 'Eva', 'Dominic', 'Serenity', 'Sean', 'Autumn', 'Gavin', 'Adeline', 'Carson', 'Hailey', 'Jaxson', 'Gianna', 'Aaron', 'Valentina', 'Jose', 'Isla', 'Colton', 'Eliana', 'Beau', 'Quinn', 'Brody', 'Nevaeh', 'Robert', 'Ivy', 'Ashton', 'Sadie', 'Silas', 'Piper', 'Arthur', 'Lydia', 'Nolan', 'Alexa', 'Ryder', 'Roma', 'Bentley', 'Josephine', 'Max', 'Emery', 'George', 'Julia', 'Axel', 'Delilah', 'Jaxon', 'Arianna', 'Greyson', 'Vivian', 'Rowan', 'Kaylee', 'Tyson', 'Sophie', 'Diego', 'Brielle', 'Austin', 'Madeline', 'Jesus', 'Hadley'];

$lastNames = ['Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Garcia', 'Miller', 'Davis', 'Rodriguez', 'Martinez', 'Hernandez', 'Lopez', 'Gonzalez', 'Wilson', 'Anderson', 'Thomas', 'Taylor', 'Moore', 'Jackson', 'Martin', 'Lee', 'Perez', 'Thompson', 'White', 'Harris', 'Sanchez', 'Clark', 'Ramirez', 'Lewis', 'Robinson', 'Walker', 'Young', 'Allen', 'King', 'Wright', 'Scott', 'Torres', 'Nguyen', 'Hill', 'Flores', 'Green', 'Adams', 'Nelson', 'Baker', 'Hall', 'Rivera', 'Campbell', 'Mitchell', 'Carter', 'Roberts', 'Gomez', 'Phillips', 'Evans', 'Turner', 'Diaz', 'Parker', 'Cruz', 'Edwards', 'Collins', 'Reyes', 'Stewart', 'Morris', 'Morales', 'Murphy', 'Cook', 'Rogers', 'Gutierrez', 'Ortiz', 'Morgan', 'Cooper', 'Peterson', 'Bailey', 'Reed', 'Kelly', 'Howard', 'Ramos', 'Kim', 'Cox', 'Ward', 'Richardson', 'Watson', 'Brooks', 'Chavez', 'Wood', 'James', 'Bennett', 'Gray', 'Mendoza', 'Ruiz', 'Hughes', 'Price', 'Alvarez', 'Castillo', 'Sanders', 'Patel', 'Myers', 'Long', 'Ross', 'Foster', 'Jimenez'];

$data = [];
$usedEmails = [];

for ( $i = 1; 200 >= $i; ++$i ) {
    $firstName = $firstNames[array_rand( $firstNames )];
    $lastName = $lastNames[array_rand( $lastNames )];
    $name = $firstName.' '.$lastName;

    // Generate unique email
    do {
        $emailBase = strtolower( $firstName.$i.'@example.com' );
    } while ( in_array( $emailBase, $usedEmails, true ) );

    $usedEmails[] = $emailBase;

    // Randomly assign null age to some entries (about 5%)
    try {
        $age = ( random_int( 1, 20 ) === 1 ) ? null : random_int( 10, 80 );
    } catch ( RandomException $e ) {
        $age = null;
    }

    $data[] = [
        'id' => $i,
        'name' => $name,
        'age' => $age,
        'email' => $emailBase,
    ];
}

try {

    $fieldConfigs = new FieldConfigCollection();

    $fieldConfigs->add(
        new FieldConfigDto(
            name: 'id',
            type: TypeEnum::Int
        )
    )
        ->add(
            new FieldConfigDto(
                name: 'name',
                validatorCallback: static fn (
                    $value
                ) => TypeValidator::isString( $value ) && ! empty(
                    trim(
                        $value
                    )
                ) ? true : 'Name must be a string and cannot be empty',
                type: TypeEnum::String
            )
        )
        ->add(
            new FieldConfigDto(
                name: 'email',
                extractCallback: static fn ( $object ) => $object['email'] ?? null,
                validatorCallback: static fn ( $value ) => TypeValidator::isEmail(
                    $value
                ) ? true : 'Must be a valid email address',
                type: TypeEnum::String
            ),
        )
        ->add(
            new FieldConfigDto(
                name: 'age',
                extractCallback: static fn ( $object ) => $object['age'] ?? null,
                validatorCallback: static fn ( $value ) => null === $value || ( TypeValidator::isInt(
                    $value
                ) && 0 <= $value ) ? true : 'Age must be an integer and non-negative',
                type: TypeEnum::Int
            ),
        )
    ;

    $loader = new DataLoader( source: $data, fieldCollection: $fieldConfigs );

    $filtron = Filtron::make(
        dataLoader: $loader,
        fieldCollection: $fieldConfigs,
        pageSize: 5
    )->whereContains( 'name', 'John' )
//        ->whereGreaterThanOrEqual( 'age', 40 )
        ->orderBy( 'age', 'DESC' )
    ;

    $result = $filtron->getPage();

    dump( $result );

} catch ( Exception $e ) {

    dump( $e->getMessage() );

}
