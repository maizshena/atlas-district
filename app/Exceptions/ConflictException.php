<?php

namespace App\Exceptions;

use RuntimeException;

// reported as http 409 with a readable message
class ConflictException extends RuntimeException {}
