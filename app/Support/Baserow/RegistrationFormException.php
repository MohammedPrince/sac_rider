<?php

namespace App\Support\Baserow;

use RuntimeException;

/** The registration form did not take the member. The message never carries the member's answers. */
class RegistrationFormException extends RuntimeException
{
}
