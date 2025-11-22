<?php
namespace Exceptions;

// Excepció personalitzada quan un material no està disponible
class MaterialNoDisponibleException extends \Exception
{
    private int $materialId; // ID del material que provoca l'excepció

    public function __construct(int $materialId, string $message = "Material no disponible", int $code = 0, \Throwable $previous = null)
    {
        $this->materialId = $materialId;
        // Crida al constructor de la classe base Exception
        parent::__construct($message, $code, $previous);
    }

    // Retorna l'ID del material associat a l'excepció
    public function getMaterialId(): int
    {
        return $this->materialId;
    }

    // Representació en string de l'excepció
    public function __toString(): string
    {
        return "Error: Material amb ID {$this->materialId} no està disponible. " . $this->getMessage();
    }
}
