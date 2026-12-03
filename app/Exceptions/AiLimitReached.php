<?php

namespace App\Exceptions;

use RuntimeException;

/** Every configured provider is out of free quota for now. */
class AiLimitReached extends RuntimeException {}
