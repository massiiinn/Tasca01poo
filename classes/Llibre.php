<?php
namespace Classes;

use Interfaces\Reservable;
use Traits\Auditoria;

class Llibre extends Material implements Reservable
{
    use Auditoria; // Inclou trait d'auditoria per registrar accions

    private int $numeroPagines; // Número de pàgines del llibre
    private bool $reservado = false; // Estat de reserva
    private ?string $usuarioReserva = null; // Usuari que ha reservat el llibre

    public function __construct(int $id, string $titol, string $autor, int $anyPublicacio, int $numeroPagines)
    {
        parent::__construct($id, $titol, $autor, $anyPublicacio); // Constructor de la classe pare
        $this->setNumeroPagines($numeroPagines); // Assigna número de pàgines amb validació
    }

    public function calcularMulta(int $diesRetard): float
    {
        return 0.50 * $diesRetard; // Multa: 0.50€ per dia de retard
    }

    public function getTipus(): string
    {
        return "Llibre"; // Retorna tipus de material
    }

    public function getNumeroPagines(): int
    {
        return $this->numeroPagines; // Retorna número de pàgines
    }

    public function setNumeroPagines(int $pagines): void
    {
        if ($pagines <= 0) {
            throw new \InvalidArgumentException("El número de pàgines ha de ser > 0"); // Validació
        }
        $this->numeroPagines = $pagines;
    }

    // --- Gestió de reserves ---
    public function reservar(string $nomUsuari): bool
    {
        if ($this->estaReservat()) return false; // Si ja està reservat, retorna false
        $this->reservado = true;
        $this->usuarioReserva = $nomUsuari;
        $this->registrarAccio('reservat', "ID: {$this->id}, usuari: {$nomUsuari}"); // Registra acció
        return true;
    }

    public function cancelarReserva(): bool
    {
        if (!$this->estaReservat()) return false; // Si no està reservat, retorna false
        $this->reservado = false;
        $this->registrarAccio('reserva_cancel·lada', "ID: {$this->id}, usuari: {$this->usuarioReserva}"); // Registra acció
        $this->usuarioReserva = null;
        return true;
    }

    public function estaReservat(): bool
    {
        return $this->reservado; // Retorna estat de reserva
    }

    public function getUsuariReserva(): ?string
    {
        return $this->usuarioReserva; // Retorna nom de l'usuari que té la reserva o null
    }
}
