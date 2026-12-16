<?php

namespace Beliven\PasswordHistory\Exceptions;

use Beliven\PasswordHistory\Entities\Enums\DomainErrorsEnum;
use Exception;

class BaseException extends Exception
{
    public function __construct(DomainErrorsEnum $error, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $error->message(), $error->code());
    }
}
