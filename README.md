# Biblioteca — Sistema de Gestió de Biblioteca Digital (M0613-B2 - PHP OOP)

## 📚 Descripció
Aquest projecte és un sistema de gestió de biblioteca digital desenvolupat en PHP, amb suport per a llibres, revistes i DVDs. Permet gestionar préstecs, reserves, usuaris i auditoria d'accions. També inclou demos tècniques per validar funcionalitats com l'autoloading, mètodes màgics, serialització i gestió d'excepcions.


## Estructura del projecte
biblioteca/
├── classes/
│   ├── Material.php
│   ├── Llibre.php
│   ├── Revista.php
│   ├── DVD.php
│   ├── Biblioteca.php
│   ├── Usuari.php
│   └── Prestec.php
├── interfaces/
│   └── Reservable.php
├── traits/
│   └── Auditoria.php
├── exceptions/
│   ├── MaterialNoDisponibleException.php
│   ├── UsuariNoTrobatException.php
│   ├── EmailInvalidException.php
│   └── MaterialJaPrestatException.php
├── autoload.php
├── index.php
└── README.md

- **autoload.php**: Autoloading PSR-4 per carregar classes automàticament.  
- **index.php**: Pàgina principal amb totes les funcionalitats i demos.  
- **style.css**: Estils de la interfície.  
- **classes/**: Classes PHP principals del sistema.  
- **traits/**: Traits reutilitzables (ex: Auditoria).  
- **interfaces/**: Interfaces (ex: Reservable).  
- **exceptions/**: Classes d'excepció personalitzades.

## ⚡ Funcionalitats

### Gestió de materials
- Afegir, llistar i eliminar llibres, revistes i DVDs.
- Mostra informació detallada per a cada material.
- Visualitza si el material està disponible, prestat o reservat.

### Gestió d'usuaris
- Afegir i llistar usuaris amb nom, email i data de registre.
- Veure préstecs actius d'un usuari.

### Préstecs i retorns
- Prestar material a un usuari.
- Retornar material prestat.
- Càlcul automàtic de multes segons dies de retard.

### Reserves
- Reservar llibres i DVDs.
- Cancel·lar reserves actives.
- Visualitzar reserves per material i per usuari.

### Auditoria
- Registrar totes les accions sobre materials (prestar, retornar, reservar, etc.).
- Veure historial complet per material o per usuari.
- Netejar historial.

### Estadístiques
- Total de materials, disponibles i prestats.
- Estadístiques per tipus de material.

### Demos tècniques
- **Autoloading**: Comprova si l'autoload funciona correctament.
- **Mètodes màgics**: Mostra __toString i getTipus.
- **Serialització**: Serialitza i deserialitza objectes d'usuaris.
- **Exceptions**: Mostra captura d'excepcions quan es presta material inexistent.

---

## Objectius d'Aprenentatge

Aquest projecte té com a objectiu desenvolupar un sistema complet de gestió de biblioteca aplicant els conceptes de **Programació Orientada a Objectes (POO)**:

- ✅ Classes abstractes i herència  
- ✅ Interfaces i implementació  
- ✅ Traits i reutilització de codi  
- ✅ Mètodes màgics avançats  
- ✅ Gestió d'errors i excepcions personalitzades  
- ✅ Visibilitat de propietats i mètodes  
- ✅ Autoloading PSR-4  
- ✅ Typed properties (PHP 8)  
- ✅ Union types i nullable types  

## Requeriments
- PHP 8+
- Extensió sessions habilitada (s'utilitza `$_SESSION` per persistència en memòria durant la sessió)

## Com executar
1. Clonar el repositori:
2. Copia la carpeta `Tasca01poo/` a un servidor PHP , en aquest cas l'afegim a htdocs.
3. Assegura't que `autoload.php` i tots els fitxers estan en la posició indicada.
4. Obre al navegador `http://localhost/Tasca01poo/index.php`.
5. Navegar entre les pàgines amb la barra superior: Inici, Materials, Usuaris, Préstecs, Estadístiques i Auditoria

## Funcionament
- `autoload.php` implementa un autoload simple (PSR-like) per carregar classes, interfaces, traits i excepcions.
- `index.php` proveeix una interfície web bàsica amb les pàgines següents:
  - `index.php` — Dashboard
  - `index.php?page=materials` — Llistat de materials (filtrable per tipus amb `type=...`)
  - `index.php?page=material&id=X` — Detall d'un material
  - `index.php?page=usuaris` — Llistat d'usuaris (i formulari per afegir-ne)
  - `index.php?page=usuari&id=NAME` — Perfil d'usuari i préstecs actius
  - `index.php?page=prestec&material_id=X&usuari_nom=NAME` — Realitzar préstec
  - `index.php?page=retorn&material_id=X` — Retornar material
  - `index.php?page=reserva&material_id=X&usuari_nom=NAME` — Reservar material (només Llibres i DVDs)
  - `index.php?page=cancelar_reserva&material_id=X` — Cancel·lar reserva
  - `index.php?page=prestecs` — Llistat de préstecs actius
  - `index.php?page=estadistiques` — Estadístiques bàsiques
  - `index.php?page=auditoria` — Historial d'accions (auditoria) per cada material
  - `index.php?page=demo_magic` — Demostracions de mètodes màgics

## Notes tècniques
- Les dades es guarden en `$_SESSION` com a serialització de l'objecte `Biblioteca`. Això és només per facilitar la demo. En un projecte real, substituïr per persistència a BD.
- Les validacions (ex. emails) llancen excepcions personalitzades (`EmailInvalidException`, `UsuariNoTrobatException`, etc).
- Les reserves només estan disponibles per a `Llibre` i `DVD`.
- Les classes fan ús de typed properties, promoted constructors, traits i interfaces tal com demana l'enunciat.

## Notes tècniques
- L'aplicació utilitza sessions per emmagatzemar l'estat de la biblioteca.
- L'autoload segueix PSR-4.
- Les excepcions gestionen errors com emails invàlids, materials no disponibles i usuaris inexistents.
- Els materials i usuaris inicials es carreguen automàticament si la sessió no existeix.

--- Fi del README
