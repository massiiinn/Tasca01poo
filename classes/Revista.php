<?php
namespace Classes;

use Traits\Auditoria;

class Revista extends Material
{
    use Auditoria;

    private int $numeroEdicio; // Número d'edició de la revista

    public function __construct(int $id, string $titol, string $autor, int $anyPublicacio, int $numeroEdicio)
    {
        parent::__construct($id, $titol, $autor, $anyPublicacio); // Crida constructor pare
        $this->setNumeroEdicio($numeroEdicio); // Assigna número d'edició amb validació
    }

    // Calcula multa segons dies de retard (0.25€/dia)
    public function calcularMulta(int $diesRetard): float
    {
        return 0.25 * $diesRetard;
    }

    // Retorna tipus de material
    public function getTipus(): string
    {
        return "Revista";
    }

    // Getter del número d'edició
    public function getNumeroEdicio(): int
    {
        return $this->numeroEdicio;
    }

    // Setter amb validació (>0)
    public function setNumeroEdicio(int $numero): void
    {
        if ($numero <= 0) {
            throw new \InvalidArgumentException("El número d'edició ha de ser > 0");
        }
        $this->numeroEdicio = $numero;
    }
}
