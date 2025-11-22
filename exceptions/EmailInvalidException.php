<?php
namespace Exceptions;

// Excepció personalitzada per email invàlid
class EmailInvalidException extends \Exception
{
    public function __construct(string $message = "Email invàlid", int $code = 0, \Throwable $previous = null)
    {
        // Crida al constructor de la classe base Exception
        parent::__construct($message, $code, $previous);
    }
}
