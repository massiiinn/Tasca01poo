<?php
namespace Classes;

use Interfaces\Reservable;
use Traits\Auditoria;

class DVD extends Material implements Reservable
{
    use Auditoria; // Inclou el trait d'auditoria per registrar accions

    private int $duracio; // Duració del DVD en minuts
    private bool $reservado = false; // Estat de reserva
    private ?string $usuarioReserva = null; // Usuari que ha reservat el DVD

    public function __construct(int $id, string $titol, string $autor, int $anyPublicacio, int $duracio)
    {
        parent::__construct($id, $titol, $autor, $anyPublicacio); // Constructor de la classe pare
        $this->setDuracio($duracio); // Assigna la duració amb validació
    }

    public function calcularMulta(int $diesRetard): float
    {
        return 1.00 * $diesRetard; // Multa: 1€ per dia de retard
    }

    public function getTipus(): string
    {
        return "DVD"; // Retorna tipus de material
    }

    public function getDuracio(): int
    {
        return $this->duracio; // Retorna duració en minuts
    }

    public function setDuracio(int $minuts): void
    {
        if ($minuts <= 0) {
            throw new \InvalidArgumentException("La duració ha de ser > 0"); // Validació
        }
        $this->duracio = $minuts;
    }

    public function getDuracioFormatada(): string
    {
        $hores = intdiv($this->duracio, 60);
        $minuts = $this->duracio % 60;
        return $hores > 0 ? "{$hores}h {$minuts}min" : "{$minuts}min"; // Format hores i minuts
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
