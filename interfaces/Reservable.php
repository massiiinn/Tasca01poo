<?php
namespace Interfaces;

// Interfície per materials que es poden reservar (llibres i DVDs)
interface Reservable
{
    // Reserva el material per un usuari, retorna false si ja està reservat
    public function reservar(string $nomUsuari): bool;

    // Cancel·la la reserva actual, retorna false si no hi ha reserva
    public function cancelarReserva(): bool;

    // Comprova si el material està reservat
    public function estaReservat(): bool;

    // Retorna el nom de l'usuari que ha reservat, o null si no està reservat
    public function getUsuariReserva(): ?string;
}
