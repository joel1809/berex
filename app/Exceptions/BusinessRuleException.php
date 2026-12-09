<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when an action breaks a stock or order rule; its message is shown to the user.
 */
class BusinessRuleException extends RuntimeException {}
