<?php

require_once __DIR__.'/../vendor/autoload.php';

$data = [
    ['id' => 1, 'name' => 'John Doe', 'age' => 35, 'email' => 'john@example.com'],
    ['id' => 2, 'name' => 'Jane Smith', 'age' => 28, 'email' => 'jane@example.com'],
    ['id' => 3, 'name' => 'Bob Johnson', 'age' => 42, 'email' => 'bob@example.com'],
    ['id' => 4, 'name' => 'Alice Brown', 'age' => null, 'email' => 'alice@example.com'], // nullable age
    ['id' => 5, 'name' => 'Mike Anderson', 'age' => 33, 'email' => 'mike@example.com'],
    ['id' => 6, 'name' => 'Sarah Davis', 'age' => 22, 'email' => 'sarah@example.com'],
    ['id' => 7, 'name' => 'Emma Wilson', 'age' => 55, 'email' => 'emma@example.com'],
    ['id' => 8, 'name' => 'Oliver Thompson', 'age' => 19, 'email' => 'oliver@example.com'],
    ['id' => 9, 'name' => 'Isabella Martinez', 'age' => 48, 'email' => 'isabella@example.com'],
    ['id' => 10, 'name' => 'Liam Clinton', 'age' => 15, 'email' => 'liam@example.com'],
    ['id' => 11, 'name' => 'Olivia Taylor', 'age' => 38, 'email' => 'olivia@example.com'],
    ['id' => 12, 'name' => 'Noah Thompson', 'age' => 25, 'email' => 'noah@example.com'],
    ['id' => 13, 'name' => 'Mia Patel', 'age' => 12, 'email' => 'mia@example.com'],
    ['id' => 14, 'name' => 'Ethan Lee', 'age' => 66, 'email' => 'ethan@example.com'],
    ['id' => 15, 'name' => 'Sophia Sanchez', 'age' => 21, 'email' => 'sophia@example.com'],
];

/**
 * Paginate an array of data.
 *
 * @param array $data     The data to paginate
 * @param int   $page     Current page number (1-based)
 * @param int   $pageSize Number of items per page
 *
 * @return array Returns array with 'data', 'pagination' keys
 */
function paginate( array $data, int $page = 1, int $pageSize = 5 ): array {
    // Create an iterator
    $iterator = new ArrayIterator( $data );

    // Calculate total pages
    $totalItems = $iterator->count();
    $totalPages = max( 1, ceil( $totalItems / $pageSize ) );

    // Ensure current page is within valid range
    $currentPage = max( 1, min( $page, $totalPages ) );

    // Calculate offset for current page
    $offset = ( $currentPage - 1 ) * $pageSize;

    try {
        // Create limited iterator with proper offset and limit
        $paginator = new LimitIterator( $iterator, $offset, $pageSize );

        // Collect paginated data
        $paginatedData = [];

        foreach ( $paginator as $item ) {
            $paginatedData[] = $item;
        }

        // Prepare pagination info
        $paginationInfo = [
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'total_items' => $totalItems,
            'page_size' => $pageSize,
            'offset' => $offset,
            'has_previous' => 1 < $currentPage,
            'has_next' => $currentPage < $totalPages,
            'previous_page' => 1 < $currentPage ? $currentPage - 1 : null,
            'next_page' => $currentPage < $totalPages ? $currentPage + 1 : null,
            'items_on_page' => count( $paginatedData ),
            'from_item' => $offset + 1,
            'to_item' => min( $offset + $pageSize, $totalItems ),
        ];

        return [
            'data' => $paginatedData,
            'pagination' => $paginationInfo,
        ];

    } catch ( Exception $e ) {
        throw new RuntimeException( 'Pagination error: '.$e->getMessage() );
    }
}
