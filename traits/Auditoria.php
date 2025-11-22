<?php
namespace Traits;

// Trait per afegir funcionalitat d'auditoria a les classes
trait Auditoria
{
    // Historial d'accions realitzades al material
    private array $historial = [];

    // Registra una acció amb timestamp i detalls opcionals
    public function registrarAccio(string $accio, string $detalls = ''): void
    {
        $this->historial[] = [
            'timestamp' => (new \DateTime())->format('c'),
            'accio' => $accio,
            'detalls' => $detalls
        ];
    }

    // Retorna tot l'historial d'accions
    public function obtenirHistorial(): array
    {
        return $this->historial;
    }

    // Retorna l'última acció realitzada o null si no n'hi ha cap
    public function obtenirUltimaAccio(): ?array
    {
        if (empty($this->historial)) {
            return null;
        }
        return end($this->historial);
    }

    // Buida l'historial d'accions
    public function netejarHistorial(): void
    {
        $this->historial = [];
    }
}
