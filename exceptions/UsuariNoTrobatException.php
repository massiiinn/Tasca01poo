<?php
namespace Exceptions;

// Excepció personalitzada quan un usuari no es troba al sistema
class UsuariNoTrobatException extends \Exception
{
    // Constructor que crida al constructor de la classe base Exception
    public function __construct(string $message = "Usuari no trobat", int $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
