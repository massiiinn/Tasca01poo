<?php
namespace Classes;

use Exceptions\MaterialNoDisponibleException;
use Exceptions\UsuariNoTrobatException;
use Exceptions\MaterialJaPrestatException;
use Interfaces\Reservable;

class Biblioteca
{
    private array $materials = []; // Array de materials de la biblioteca
    private array $usuaris = [];   // Array d'usuaris registrats
    private array $prestecs = [];  // Array de préstecs actius
    private string $nom;           // Nom de la biblioteca

    public function __construct(string $nom)
    {
        $this->nom = $nom; // Assigna el nom a la biblioteca
    }

    // --- Materials ---
    public function afegirMaterial(Material $material): void
    {
        $this->materials[$material->getId()] = $material; // Afegeix un material
    }

    public function eliminarMaterial(int $id): bool
    {
        if (!isset($this->materials[$id])) return false; // Comprova si existeix
        unset($this->materials[$id]); // Elimina material
        return true;
    }

    public function cercarPerTitol(string $titol): array
    {
        // Retorna materials que continguin el títol (sense diferenciar majúscules/minúscules)
        return array_values(array_filter($this->materials, fn($m) => stripos($m->getTitol(), $titol) !== false));
    }

    public function cercarPerAutor(string $autor): array
    {
        // Retorna materials que coincideixin amb l'autor
        return array_values(array_filter($this->materials, fn($m) => stripos($m->getAutor(), $autor) !== false));
    }

    public function cercarPerId(int $id): ?Material
    {
        // Cerca un material per ID o retorna null si no existeix
        return $this->materials[$id] ?? null;
    }

    public function llistarDisponibles(): array
    {
        // Retorna només materials disponibles
        return array_values(array_filter($this->materials, fn($m) => $m->isDisponible()));
    }

    public function llistarPrestat(): array
    {
        // Retorna només materials prestats
        return array_values(array_filter($this->materials, fn($m) => !$m->isDisponible()));
    }

    public function llistarPerTipus(string $tipus): array
    {
        // Retorna materials filtrats per tipus
        return array_values(array_filter($this->materials, fn($m) => $m->getTipus() === $tipus));
    }

    // --- Usuaris ---
    public function afegirUsuari(Usuari $usuari): void
    {
        $this->usuaris[$usuari->__get('nom')] = $usuari; // Afegeix un usuari
    }

    public function cercarUsuari(string $nom): ?Usuari
    {
        // Cerca un usuari per nom o retorna null
        return $this->usuaris[$nom] ?? null;
    }

    // --- Préstecs ---
    public function prestarMaterial(int $materialId, string $nomUsuari, int $diesLimit = 14): bool
    {
        $material = $this->cercarPerId($materialId);
        if (!$material) throw new \InvalidArgumentException("Material no existeix");

        $usuari = $this->cercarUsuari($nomUsuari);
        if (!$usuari) throw new UsuariNoTrobatException("Usuari '{$nomUsuari}' no trobat");

        // Comprova si el material està reservat per un altre usuari
        if ($material instanceof Reservable && $material->estaReservat() && $material->getUsuariReserva() !== $nomUsuari) {
            throw new MaterialNoDisponibleException($materialId, "Material reservat per un altre usuari");
        }

        if (!$material->isDisponible()) {
            throw new MaterialJaPrestatException($materialId, "El material no està disponible");
        }

        $ok = $material->prestar(); // Marca el material com prestat
        if (!$ok) throw new MaterialNoDisponibleException($materialId);

        $prestec = new Prestec($material, $usuari, $diesLimit);
        $this->prestecs[] = $prestec; // Afegeix el préstec a l'array
        $usuari->afegirPrestec($material);

        // Cancel·la la reserva si l'usuari que presteja és el que tenia reserva
        if ($material instanceof Reservable && $material->estaReservat() && $material->getUsuariReserva() === $nomUsuari) {
            $material->cancelarReserva();
        }

        // --- Afegeix acció al historial ---
        $material->afegirAccioHistorial('prestat', "ID: {$materialId}, usuari: {$usuari->nom}");

        return true;
    }

    public function retornarMaterial(int $materialId): bool
    {
        foreach ($this->prestecs as $prestec) {
            if ($prestec->getMaterial()->getId() === $materialId && $prestec->getDataRetorn() === null) {
                $prestec->retornar(); // Marca el préstec com retornat
                $prestec->getMaterial()->retornar(); // Marca el material com disponible
                $prestec->getUsuari()->eliminarPrestec($materialId); // Elimina el material de l'usuari

                // --- Afegeix acció de retorn al historial ---
                $material = $prestec->getMaterial();
                $usuari = $prestec->getUsuari();
                $material->afegirAccioHistorial('retornat', "ID: {$materialId}, usuari: {$usuari->nom}");

                return true;
            }
        }
        return false;
    }

    // --- Estadístiques ---
    public function obtenirEstadistiques(): array
    {
        $perTipus = [];
        foreach ($this->materials as $m) {
            $t = $m->getTipus();
            $perTipus[$t] = ($perTipus[$t] ?? 0) + 1; // Comptatge per tipus
        }

        return [
            'total' => count($this->materials),
            'disponibles' => count($this->llistarDisponibles()),
            'prestats' => count($this->llistarPrestat()),
            'per_tipus' => $perTipus
        ];
    }

    // --- Getters ---
    public function getMaterials(): array
    {
        return array_values($this->materials); // Retorna tots els materials
    }

    public function getUsuaris(): array
    {
        return array_values($this->usuaris); // Retorna tots els usuaris
    }

    public function getNom(): string
    {
        return $this->nom; // Retorna nom de la biblioteca
    }

    public function __call($name, $arguments)
    {
        // Mètodes dinàmics per obtenir materials segons tipus
        switch (strtolower($name)) {
            case 'getllibres': return $this->llistarPerTipus('Llibre');
            case 'getrevistes': return $this->llistarPerTipus('Revista');
            case 'getdvds': return $this->llistarPerTipus('DVD');
        }
        throw new \BadMethodCallException("Mètode {$name} no existent");
    }

    // --- Préstecs i reserves actius ---
    public function getPrestecsActius(): array
    {
        // Retorna només préstecs no retornats
        return array_values(array_filter($this->prestecs, fn($p) => $p->getDataRetorn() === null));
    }

    public function getReservesActives(): array
    {
        // Retorna materials reservats
        return array_values(array_filter($this->materials, fn($m) => $m instanceof Reservable && $m->estaReservat()));
    }
}
