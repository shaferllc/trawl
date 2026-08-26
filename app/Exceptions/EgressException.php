<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an outbound fetch target is refused by the egress guard
 * (bad scheme, or a host that resolves to a private/reserved address).
 */
class EgressException extends RuntimeException {}
