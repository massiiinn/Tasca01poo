<?php
namespace Classes;

class Prestec
{
    private Material $material; // Material prestat
    private Usuari $usuari; // Usuari que pren el material
    private \DateTime $dataPrestec; // Data del préstec
    private ?\DateTime $dataRetorn = null; // Data de retorn (null si no s'ha retornat)
    private int $diesLimitPrestec; // Dies límit per retornar

    public function __construct(Material $material, Usuari $usuari, int $diesLimit = 14)
    {
        $this->material = $material;
        $this->usuari = $usuari;
        $this->dataPrestec = new \DateTime(); // Data actual com a inici del préstec
        $this->diesLimitPrestec = $diesLimit; // Assigna dies límit
    }

    // Marca el material com retornat establint dataRetorn a ara
    public function retornar(): void
    {
        $this->dataRetorn = new \DateTime();
    }

    // Calcula els dies de retard segons dies límit
    public function calcularDiesRetard(): int
    {
        $limit = (clone $this->dataPrestec)->modify("+{$this->diesLimitPrestec} days"); // Data límit
        $ara = $this->dataRetorn ?? new \DateTime(); // Data de retorn o actual

        if ($ara <= $limit) {
            return 0; // Sense retard
        }

        $diff = $ara->diff($limit);
        return max(0, (int)$diff->format('%a')); // Retorna dies positius
    }

    // Calcula la multa del préstec segons dies de retard
    public function calcularMulta(): float
    {
        $diesRetard = $this->calcularDiesRetard();
        return $this->material->calcularMulta($diesRetard);
    }

    // Comprova si el préstec ha vençut
    public function estaVençut(): bool
    {
        $limit = (clone $this->dataPrestec)->modify("+{$this->diesLimitPrestec} days");
        $ara = $this->dataRetorn ?? new \DateTime();
        return $ara > $limit;
    }

    // Retorna dies que queden fins al límit (negatiu si vençut)
    public function getDiesPendents(): int
    {
        $limit = (clone $this->dataPrestec)->modify("+{$this->diesLimitPrestec} days");
        $ara = new \DateTime();
        $diff = $ara->diff($limit);
        $days = (int)$diff->format('%r%a');
        return $days;
    }

    // --- Getters ---
    public function getMaterial(): Material
    {
        return $this->material;
    }

    public function getUsuari(): Usuari
    {
        return $this->usuari;
    }

    public function getDataPrestec(): \DateTime
    {
        return $this->dataPrestec;
    }

    public function getDataRetorn(): ?\DateTime
    {
        return $this->dataRetorn;
    }

    public function getDiesLimitPrestec(): int
    {
        return $this->diesLimitPrestec;
    }
}
