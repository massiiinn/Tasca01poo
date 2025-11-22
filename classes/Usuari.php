<?php
namespace Classes;

use Exceptions\EmailInvalidException;

class Usuari
{
    private string $nom; // Nom de l'usuari
    private string $email; // Email de l'usuari
    private array $materialsPrestat = []; // Llista de materials actualment prestats
    private \DateTime $dataRegistre; // Data de registre de l'usuari
    private ?string $dataRegistreSerialized = null; // Auxiliar per serialització

    public function __construct(string $nom, string $email)
    {
        $this->nom = $nom;
        $this->setEmail($email); // Assigna email amb validació
        $this->dataRegistre = new \DateTime(); // Inicialitza data registre
    }

    // Mètode màgic per obtenir propietats privades
    public function __get(string $prop)
    {
        if (property_exists($this, $prop)) {
            return $this->$prop;
        }
        return null;
    }

    // Mètode màgic per modificar propietats (només email)
    public function __set(string $prop, $valor): void
    {
        if ($prop === 'email') {
            $this->setEmail($valor);
        }
    }

    // Mètode màgic per serialitzar objecte
    public function __sleep(): array
    {
        $this->dataRegistreSerialized = $this->dataRegistre->format(\DateTime::ATOM);
        return ['nom', 'email', 'materialsPrestat', 'dataRegistreSerialized'];
    }

    // Mètode màgic per deserialitzar objecte
    public function __wakeup(): void
    {
        if (!empty($this->dataRegistreSerialized)) {
            $this->dataRegistre = new \DateTime($this->dataRegistreSerialized);
            $this->dataRegistreSerialized = null;
        } else {
            $this->dataRegistre = new \DateTime();
        }
    }

    // Representació en string de l'usuari
    public function __toString(): string
    {
        return "{$this->nom} <{$this->email}>";
    }

    // Afegeix un material a la llista de préstecs
    public function afegirPrestec(Material $material): void
    {
        $this->materialsPrestat[$material->getId()] = $material;
    }

    // Elimina un material de la llista de préstecs
    public function eliminarPrestec(int $materialId): void
    {
        unset($this->materialsPrestat[$materialId]);
    }

    // Retorna array de materials actualment prestats
    public function getMaterialsPrestat(): array
    {
        return array_values($this->materialsPrestat);
    }

    // Retorna el número de materials prestats
    public function getNumeroMaterialsPrestat(): int
    {
        return count($this->materialsPrestat);
    }

    // Valida format d'email
    private function validarEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // Assigna email amb validació i excepció si és invàlid
    private function setEmail(string $email): void
    {
        if (!$this->validarEmail($email)) {
            throw new EmailInvalidException("Email '{$email}' invàlid");
        }
        $this->email = $email;
    }
}
