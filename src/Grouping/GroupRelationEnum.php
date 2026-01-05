<?php

declare( strict_types=1 );

namespace Filtron\Grouping;

/**
 * Defines relationship between filters within a group.
 */
enum GroupRelationEnum: string {

    /**
     * OR - Any filter in the group can match (at least one must match)
     * Example: age > 18 OR status = 'verified' OR country = 'US'.
     */
    case OR = 'or';

    /**
     * XOR - Exactly one filter must match (exclusive OR)
     * Example: Either VIP customer XOR has referral code (but not both).
     */
    case XOR = 'xor';

    /**
     * AND - All filters in the group must match
     * Example: age > 18 AND status = 'active' AND verified = true.
     */
    case AND = 'and';
}
