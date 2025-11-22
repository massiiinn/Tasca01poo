<?php
namespace Classes;

use Traits\Auditoria;

abstract class Material
{
    use Auditoria; // Inclou trait d'auditoria per registrar accions

    protected int $id; // ID del material
    protected string $titol; // Títol del material
    protected string $autor; // Autor del material
    protected int $anyPublicacio; // Any de publicació
    protected bool $disponible = true; // Estat de disponibilitat

    public function __construct(
        int $id,
        string $titol,
        string $autor,
        int $anyPublicacio
    ) {
        $this->id = $id;
        $this->titol = $titol;
        $this->autor = $autor;
        $this->anyPublicacio = $anyPublicacio;
        $this->disponible = true; // Inicialment disponible
    }

    // --- Mètodes abstractes que han de implementar les classes filles ---
    abstract public function calcularMulta(int $diesRetard): float; // Calcula multa per retard
    abstract public function getTipus(): string; // Retorna tipus de material

    // --- Gestió de préstecs ---
    public function prestar(): bool
    {
        if (!$this->disponible) {
            return false; // No es pot prestar si no està disponible
        }
        $this->disponible = false; // Marca com prestat
        return true;
    }

    public function retornar(): void
    {
        $this->disponible = true; // Marca com disponible
    }

    // --- Auditoria ---
    public function afegirAccioHistorial(string $accio, string $detalls): void
    {
        $this->registrarAccio($accio, $detalls); // Registra acció al historial
    }

    // --- Representació en string ---
    public function __toString(): string
    {
        return sprintf(
            "[%d] %s — %s (%d) — %s",
            $this->id,
            $this->titol,
            $this->autor,
            $this->anyPublicacio,
            $this->disponible ? 'Disponible' : 'No disponible'
        );
    }

    // --- Getters ---
    public function getId(): int
    {
        return $this->id;
    }

    public function getTitol(): string
    {
        return $this->titol;
    }

    public function getAutor(): string
    {
        return $this->autor;
    }

    public function getAnyPublicacio(): int
    {
        return $this->anyPublicacio;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }
}
