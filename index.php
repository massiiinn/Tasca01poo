<?php
// Activar visualització d'errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Carregar automàticament les classes
require __DIR__ . '/autoload.php';

use Classes\Biblioteca;
use Classes\Llibre;
use Classes\Revista;
use Classes\DVD;
use Classes\Usuari;
use Exceptions\EmailInvalidException;
use Exceptions\MaterialNoDisponibleException;
use Exceptions\UsuariNoTrobatException;
use Exceptions\MaterialJaPrestatException;

// Iniciar sessió
session_start();

// --- Inicialització de la biblioteca i exemples si no existeix sessió ---
if (!isset($_SESSION['biblioteca'])) {
    $b = new Biblioteca("Biblioteca Central");
    
    // Afegir materials d'exemple
    $l1 = new Llibre(1, "Cien años de soledad", "Gabriel García Márquez", 1967, 417);
    $l2 = new Llibre(2, "1984", "George Orwell", 1949, 328);
    $r1 = new Revista(3, "National Geographic - Octubre", "National Geographic", 2021, 10);
    $d1 = new DVD(4, "Interstellar", "Christopher Nolan", 2014, 169);
    $b->afegirMaterial($l1);
    $b->afegirMaterial($l2);
    $b->afegirMaterial($r1);
    $b->afegirMaterial($d1);

    // Afegir usuaris d'exemple
    try {
        $u1 = new Usuari("Alice", "alice@example.com");
        $u2 = new Usuari("Bob", "bob@example.com");
        $b->afegirUsuari($u1);
        $b->afegirUsuari($u2);
    } catch (EmailInvalidException $e) {}

    // Guardar biblioteca a sessió
    $_SESSION['biblioteca'] = serialize($b);
} else {
    // Recuperar biblioteca de la sessió
    $b = unserialize($_SESSION['biblioteca']);
}

// Funció per persistir la biblioteca a la sessió
function persist(Biblioteca $b) {
    $_SESSION['biblioteca'] = serialize($b);
}

// Funció per redirigir amb missatge opcional
function redirectWithMsg(string $page = 'home', string $msg = '') {
    $url = "index.php?page=$page";
    if ($msg !== '') $url .= "&msg=" . urlencode($msg);
    header("Location: $url");
    exit;
}

// Obtenir pàgina i missatge de la URL
$page = $_GET['page'] ?? 'home';
$msg = $_GET['msg'] ?? '';

// --- Accions que modifiquen dades ---
// Préstec per nom d'usuari
if ($page === 'prestec' && isset($_GET['material_id'], $_GET['usuari_nom'])) {
    $mid = (int)$_GET['material_id'];
    $uname = trim((string)$_GET['usuari_nom']);
    try {
        $b->prestarMaterial($mid, $uname);
        persist($b);
        redirectWithMsg('prestecs', "Material ID {$mid} prestat a {$uname}.");
    } catch (\Throwable $e) {
        redirectWithMsg('prestecs', "Error: ".$e->getMessage());
    }
}

// Préstec per ID d'usuari
if ($page === 'prestec' && isset($_GET['material_id'], $_GET['usuari_id'])) {
    $mid = (int)$_GET['material_id'];
    $uid = (int)$_GET['usuari_id'];
    $usuari = $b->cercarUsuariPerId($uid);
    if ($usuari) {
        try {
            $b->prestarMaterial($mid, $usuari->nom);
            persist($b);
            redirectWithMsg('prestecs', "Material ID {$mid} prestat a {$usuari->nom}.");
        } catch (\Throwable $e) {
            redirectWithMsg('prestecs', "Error: ".$e->getMessage());
        }
    } else {
        redirectWithMsg('prestecs', "Usuari no trobat.");
    }
}

// Retorn de material
if ($page === 'retorn' && isset($_GET['material_id'])) {
    $mid = (int)$_GET['material_id'];
    try {
        $ok = $b->retornarMaterial($mid);
        persist($b);
        redirectWithMsg('prestecs', $ok ? "Material retornat." : "No s'ha trobat préstec actiu per a aquest material.");
    } catch (\Throwable $e) {
        redirectWithMsg('prestecs', "Error: ".$e->getMessage());
    }
}

// Reserva per nom d'usuari
if ($page === 'reserva' && isset($_GET['material_id'], $_GET['usuari_nom'])) {
    $mid = (int)$_GET['material_id'];
    $uname = trim((string)$_GET['usuari_nom']);
    $material = $b->cercarPerId($mid);
    if ($material && in_array($material->getTipus(), ['Llibre','DVD'])) {
        try {
            $ok = $material->reservar($uname);
            persist($b);
            redirectWithMsg('materials', $ok ? "Reservat correctament." : "No s'ha pogut reservar (ja reservat).");
        } catch (\Throwable $e) {
            redirectWithMsg('materials', "Error reserva: ".$e->getMessage());
        }
    } else {
        redirectWithMsg('materials', "Aquest material no es pot reservar o no existeix.");
    }
}

// Reserva per ID d'usuari
if ($page === 'reserva' && isset($_GET['material_id'], $_GET['usuari_id'])) {
    $mid = (int)$_GET['material_id'];
    $uid = (int)$_GET['usuari_id'];
    $usuari = $b->cercarUsuariPerId($uid);
    $material = $b->cercarPerId($mid);
    if ($material && $usuari && in_array($material->getTipus(), ['Llibre','DVD'])) {
        try {
            $material->reservar($usuari->nom);
            persist($b);
            redirectWithMsg('materials', "Reservat correctament.");
        } catch (\Throwable $e) {
            redirectWithMsg('materials', "Error reserva: ".$e->getMessage());
        }
    } else {
        redirectWithMsg('materials', "Aquest material no es pot reservar o usuari no trobat.");
    }
}

// Cancel·lar reserva
if ($page === 'cancelar_reserva' && isset($_GET['material_id'])) {
    $mid = (int)$_GET['material_id'];
    $material = $b->cercarPerId($mid);
    if ($material && method_exists($material,'cancelarReserva')) {
        try {
            $ok = $material->cancelarReserva();
            persist($b);
            redirectWithMsg('materials', $ok ? "Reserva cancel·lada." : "No hi havia reserva.");
        } catch (\Throwable $e) {
            redirectWithMsg('materials', "Error: ".$e->getMessage());
        }
    } else {
        redirectWithMsg('materials', "Aquest material no té reserva o no existeix.");
    }
}

// Afegir usuari des de formulari
if ($page === 'add_user' && isset($_POST['nom'], $_POST['email'])) {
    $nom = trim((string)$_POST['nom']);
    $email = trim((string)$_POST['email']);
    try {
        $u = new Usuari($nom, $email);
        $b->afegirUsuari($u);
        persist($b);
        redirectWithMsg('usuaris', "Usuari afegit.");
    } catch (EmailInvalidException $e) {
        redirectWithMsg('usuaris', "Email invàlid.");
    }
}

// Funció d'escapament per evitar XSS
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="ca">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Biblioteca - <?= h($b->getNom()) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<!-- Barra de navegació principal -->
<nav class="navbar">
    <a href="index.php">🏠 Inici</a>
    <a href="index.php?page=materials">📚 Materials</a>
    <a href="index.php?page=usuaris">👥 Usuaris</a>
    <a href="index.php?page=prestecs">🔄 Préstecs</a>
    <a href="index.php?page=estadistiques">📊 Stats</a>
    <a href="index.php?page=auditoria">📝 Auditoria</a>
</nav>

<!-- Mostrar missatge si existeix -->
<?php if ($msg): ?>
    <div class="msg"><?= h($msg) ?></div>
<?php endif; ?>

<?php
// Canvi de contingut segons la pàgina
switch ($page) {
    // --- Pàgina principal ---
    case 'home':
        // Obtenir estadístiques de la biblioteca
        $st = $b->obtenirEstadistiques();
        ?>
        <h1>Benvingut a <?= h($b->getNom()) ?></h1>

        <!-- Targetes amb estadístiques resumides -->
        <div class="stat-grid">
            <div class="stat-card"><h3>Total materials</h3><div class="number"><?= $st['total'] ?></div></div>
            <div class="stat-card"><h3>Disponibles</h3><div class="number"><?= $st['disponibles'] ?></div></div>
            <div class="stat-card"><h3>Prestats</h3><div class="number"><?= $st['prestats'] ?></div></div>
        </div>

        <!-- Llista dels últims materials -->
        <h2>Últims materials</h2>
        <table class="table">
            <thead><tr><th>ID</th><th>Títol</th><th>Tipus</th><th>Estat</th><th>Accions</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($b->getMaterials(),0,10) as $m): ?>
                <tr>
                    <td><?= h($m->getId()) ?></td>
                    <td><?= h($m->getTitol()) ?></td>
                    <td><?= h($m->getTipus()) ?></td>
                    <td><?= $m->isDisponible() ? 'Disponible' : 'No disponible' ?></td>
                    <td>
                        <!-- Enllaç per veure detalls del material -->
                        <a href="index.php?page=material&id=<?= $m->getId() ?>">Veure</a>

                        <!-- Formulari per prestar material si està disponible -->
                        <?php if ($m->isDisponible() && count($b->getUsuaris()) > 0): ?>
                            <form method="get" style="display:inline;">
                                <input type="hidden" name="page" value="prestec">
                                <input type="hidden" name="material_id" value="<?= $m->getId() ?>">
                                <select name="usuari_nom">
                                    <?php foreach ($b->getUsuaris() as $u): ?>
                                        <option value="<?= h($u->nom) ?>"><?= h($u->nom) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button>Prestar</button>
                            </form>
                        <?php endif; ?>

                        <!-- Formulari per reservar material si és reservable -->
                        <?php if (method_exists($m,'reservar') && count($b->getUsuaris()) > 0): ?>
                            <form method="get" style="display:inline;">
                                <input type="hidden" name="page" value="reserva">
                                <input type="hidden" name="material_id" value="<?= $m->getId() ?>">
                                <select name="usuari_nom">
                                    <?php foreach ($b->getUsuaris() as $u): ?>
                                        <option value="<?= h($u->nom) ?>"><?= h($u->nom) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button>Reservar</button>
                            </form>
                            <!-- Enllaç per cancel·lar reserva -->
                            | <a href="index.php?page=cancelar_reserva&material_id=<?= $m->getId() ?>">Cancelar</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        break;

    case 'materials':
        // --- Afegir un nou material ---
        if (isset($_POST['titol'], $_POST['autor'], $_POST['any'], $_POST['tipus'])) {
            $titol = trim((string)$_POST['titol']);
            $autor = trim((string)$_POST['autor']);
            $any = (int)$_POST['any'];
            $tipus = $_POST['tipus'];
            $idNou = count($b->getMaterials()) + 1; // ID incremental simple
    
            // Crear objecte segons el tipus
            if ($tipus === 'Llibre') {
                $m = new Llibre($idNou, $titol, $autor, $any, 1);
            } elseif ($tipus === 'Revista') {
                $m = new Revista($idNou, $titol, $autor, $any, 1);
            } elseif ($tipus === 'DVD') {
                $m = new DVD($idNou, $titol, $autor, $any, 1);
            }
    
            $b->afegirMaterial($m);
            persist($b);
    
            echo "<p style='color:green; margin-top:10px;'>Material '{$titol}' afegit correctament.</p>";
        }
    
        // --- Eliminar material si s'ha enviat el formulari ---
        if (isset($_POST['eliminar_material_id'])) {
            $mid = (int)$_POST['eliminar_material_id'];
            $material = $b->cercarPerId($mid);
            if ($material) {
                $b->eliminarMaterial($mid);
                persist($b);
                echo "<p style='color:red; margin-top:10px;'>Material '".h($material->getTitol())."' eliminat correctament.</p>";
            }
        }
    
        // Obtenir llista de materials, amb possible filtrat per tipus
        $type = $_GET['type'] ?? null;
        $materials = $type ? $b->llistarPerTipus($type) : $b->getMaterials();
        ?>
    
        <h1>Materials <?= $type ? '- '.h($type) : '' ?></h1>
    
        <!-- Enllaços de filtratge -->
        <p class="small">Filtrar: 
            <a href="index.php?page=materials">Tots</a> | 
            <a href="index.php?page=materials&type=Llibre">Llibres</a> | 
            <a href="index.php?page=materials&type=Revista">Revistes</a> | 
            <a href="index.php?page=materials&type=DVD">DVDs</a>
        </p>
    
        <!-- Formulari per afegir un nou material -->
        <div style="margin:15px 0;">
            <h3>Afegir material</h3>
            <form method="post">
                <label>Títol: <input name="titol" required></label>
                <label>Autor: <input name="autor" required></label>
                <label>Any: <input name="any" required type="number"></label>
                <label>Tipus: 
                    <select name="tipus" required>
                        <option value="Llibre">Llibre</option>
                        <option value="Revista">Revista</option>
                        <option value="DVD">DVD</option>
                    </select>
                </label>
                <button>Afegir</button>
            </form>
        </div>
    
        <!-- Taula de materials -->
        <table class="table">
            <thead><tr><th>ID</th><th>Títol</th><th>Autor</th><th>Any</th><th>Tipus</th><th>Estat</th><th>Accions</th></tr></thead>
            <tbody>
            <?php foreach ($materials as $m): ?>
                <tr>
                    <td><?= h($m->getId()) ?></td>
                    <td><?= h($m->getTitol()) ?></td>
                    <td><?= h($m->getAutor()) ?></td>
                    <td><?= h($m->getAnyPublicacio()) ?></td>
                    <td><?= h($m->getTipus()) ?></td>
                    <td><?= $m->isDisponible() ? 'Disponible' : 'No disponible' ?></td>
                    <td>
                        <!-- Enllaç per veure el material -->
                        <a href="index.php?page=material&id=<?= $m->getId() ?>">Veure</a>
    
                        <!-- Formulari per prestar material -->
                        <?php if ($m->isDisponible() && count($b->getUsuaris()) > 0): ?>
                            <form method="get" style="display:inline;">
                                <input type="hidden" name="page" value="prestec">
                                <input type="hidden" name="material_id" value="<?= $m->getId() ?>">
                                <select name="usuari_nom">
                                    <?php foreach ($b->getUsuaris() as $u): ?>
                                        <option value="<?= h($u->nom) ?>"><?= h($u->nom) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button>Prestar</button>
                            </form>
                        <?php endif; ?>
    
                        <!-- Formulari per reservar material si és reservable -->
                        <?php if (method_exists($m,'reservar') && count($b->getUsuaris()) > 0): ?>
                            <form method="get" style="display:inline;">
                                <input type="hidden" name="page" value="reserva">
                                <input type="hidden" name="material_id" value="<?= $m->getId() ?>">
                                <select name="usuari_nom">
                                    <?php foreach ($b->getUsuaris() as $u): ?>
                                        <option value="<?= h($u->nom) ?>"><?= h($u->nom) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button>Reservar</button>
                            </form>
                            | <a href="index.php?page=cancelar_reserva&material_id=<?= $m->getId() ?>">Cancelar</a>
                        <?php endif; ?>
    
                        <!-- Botó per eliminar material -->
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="eliminar_material_id" value="<?= $m->getId() ?>">
                            <button style="background:red;color:white;border:none;padding:4px 8px;border-radius:4px;cursor:pointer;">Eliminar</button>
                        </form>
    
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php
    break;
    
    
    case 'material':
        // Obtenir l'ID del material des de la query string
        $id = (int)($_GET['id'] ?? 0);
        $m = $b->cercarPerId($id);
    
        // Si no existeix el material, mostrar missatge
        if (!$m) {
            echo "<h1>Material no trobat</h1>";
        } else {
            ?>
            <!-- Títol del material -->
            <h1><?= h($m->getTitol()) ?></h1>
    
            <!-- Llista de detalls del material -->
            <ul class="list-group">
                <li>ID: <?= $m->getId() ?></li>
                <li>Autor: <?= h($m->getAutor()) ?></li>
                <li>Any: <?= $m->getAnyPublicacio() ?></li>
                <li>Tipus: <?= h($m->getTipus()) ?></li>
    
                <!-- Detalls específics segons tipus de material -->
                <?php if ($m->getTipus() === 'Llibre'): ?>
                    <li>Pàgines: <?= h($m->getNumeroPagines()) ?></li>
                <?php elseif ($m->getTipus() === 'Revista'): ?>
                    <li>Edició: <?= h($m->getNumeroEdicio()) ?></li>
                <?php elseif ($m->getTipus() === 'DVD'): ?>
                    <li>Duració: <?= h($m->getDuracioFormatada()) ?></li>
                <?php endif; ?>
    
                <!-- Si és reservable i està reservat, mostrar usuari que ha reservat -->
                <?php if (method_exists($m,'estaReservat') && $m->estaReservat()): ?>
                    <li>Reservat per: <?= h($m->getUsuariReserva()) ?></li>
                <?php endif; ?>
            </ul>
    
            <!-- Secció d'auditoria / historial -->
            <h3>Historial (Auditoria)</h3>
    
            <?php $hist = $m->obtenirHistorial(); ?>
    
            <?php if (!empty($hist)): ?>
                <!-- Taula amb historial de les accions -->
                <table border="1" cellpadding="5" style="border-collapse:collapse; margin-top:10px;">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Acció</th>
                            <th>Detalls</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($hist as $h): ?>
                        <tr>
                            <td><?= h($h['timestamp']) ?></td>
                            <td><?= h($h['accio']) ?></td>
                            <td><?= h($h['detalls']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hi ha historial per aquest material.</p>
            <?php endif; ?>
    
            <?php
        }
        break;
    

    case 'usuaris':
        ?>
        <!-- Títol de la pàgina -->
        <h1>Usuaris</h1>
    
        <!-- Taula amb tots els usuaris registrats -->
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Prestecs</th>
                    <th>Accions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($b->getUsuaris() as $u): ?>
                <tr>
                    <!-- Nom i email de l'usuari -->
                    <td><?= h($u->nom) ?></td>
                    <td><?= h($u->email) ?></td>
    
                    <!-- Nombre de materials que té en préstec -->
                    <td><?= $u->getNumeroMaterialsPrestat() ?></td>
    
                    <!-- Enllaç per veure el detall de l'usuari -->
                    <td><a href="index.php?page=usuari&id=<?= urlencode($u->nom) ?>">Veure</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    
        <!-- Formulari per afegir un nou usuari -->
        <h3>Afegir usuari</h3>
        <form method="post" action="index.php?page=add_user">
            <label>Nom: <input name="nom" required></label>
            <label>Email: <input name="email" required type="email"></label>
            <button>Afegir</button>
        </form>
        <?php
        break;
    

    case 'usuari':
        // Agafem el nom de l'usuari passat com a paràmetre GET
        $nom = (string)($_GET['id'] ?? '');
        $u = $b->cercarUsuari($nom);
    
        if (!$u) {
            // Si l'usuari no existeix, mostrem missatge d'error
            echo "<h1>Usuari no trobat</h1>";
        } else {
            ?>
            <!-- Dades generals de l'usuari -->
            <h1><?= h($u->nom) ?></h1>
            <p>Email: <?= h($u->email) ?></p>
            <p>Registre: <?= $u->dataRegistre->format('Y-m-d H:i') ?></p>
    
            <!-- Llistat dels materials que té en préstec -->
            <h3>Prestecs actius</h3>
            <ul class="list-group">
                <?php foreach ($u->getMaterialsPrestat() as $m): ?>
                    <li>
                        <?= h($m->getTitol()) ?> (ID <?= $m->getId() ?>) - 
                        <a href="index.php?page=retorn&material_id=<?= $m->getId() ?>">Retornar</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php
        }
        break;
        

    case 'prestecs':
        ?>
        <h1>Préstecs actius</h1>
        <table class="table">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Usuari</th>
                    <th>Data préstec</th>
                    <th>Dies límit</th>
                    <th>Multa</th>
                    <th>Accions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($b->getPrestecsActius() as $p): ?>
                <tr>
                    <!-- Títol del material prestat -->
                    <td><?= h($p->getMaterial()->getTitol()) ?></td>
                    <!-- Nom de l'usuari que té el préstec -->
                    <td><?= h($p->getUsuari()->nom) ?></td>
                    <!-- Data en què es va fer el préstec -->
                    <td><?= $p->getDataPrestec()->format('Y-m-d') ?></td>
                    <!-- Dies límit del préstec -->
                    <td><?= $p->getDiesLimitPrestec() ?></td>
                    <!-- Multa calculada segons dies de retard -->
                    <td><?= number_format($p->calcularMulta(),2) ?>€</td>
                    <!-- Acció per retornar el material -->
                    <td>
                        <a href="index.php?page=retorn&material_id=<?= $p->getMaterial()->getId() ?>">Retornar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    break;
    

    case 'reservas':
        ?>
        <h1>Reserves actives</h1>
        <table class="table">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Usuari</th>
                    <th>Accions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($b->getReservesActives() as $m): ?>
                <tr>
                    <!-- Nom del material reservat -->
                    <td><?= h($m->getTitol()) ?></td>
                    <!-- Nom de l'usuari que té la reserva -->
                    <td><?= h($m->getUsuariReserva()) ?></td>
                    <!-- Acció per cancel·lar la reserva -->
                    <td>
                        <a href="index.php?page=cancelar_reserva&material_id=<?= $m->getId() ?>">Cancelar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    break;
    

    case 'estadistiques':
        // 🔹 Obtenir les estadístiques de la biblioteca
        $s = $b->obtenirEstadistiques();
        ?>
        <h1>Estadístiques</h1>
    
        <!-- 🔹 Mostra resum amb targetes (total, disponibles, prestats) -->
        <div class="stat-grid">
            <div class="stat-card">
                <h3>Total</h3>
                <div class="number"><?= $s['total'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Disponibles</h3>
                <div class="number"><?= $s['disponibles'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Prestats</h3>
                <div class="number"><?= $s['prestats'] ?></div>
            </div>
        </div>
    
        <!-- 🔹 Mostra estadístiques detallades per tipus de material -->
        <h3>Per tipus</h3>
        <table border="1" cellpadding="5" style="border-collapse:collapse;">
            <thead>
                <tr>
                    <th>Tipus</th>
                    <th>Quantitat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($s['per_tipus'] as $tipus => $quantitat): ?>
                    <tr>
                        <td><?= h($tipus) ?></td>
                        <td><?= $quantitat ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php
    break;
    
    case 'auditoria':
        $missatge = '';
    
        // 🔹 Netejar historial de tots els materials si s'ha premut el botó
        if (isset($_POST['netejar_historial'])) {
            foreach ($b->getMaterials() as $m) {
                $m->netejarHistorial(); // esborrar l'historial del material
            }
    
            $_SESSION['biblioteca'] = serialize($b); // actualitzar la sessió
            $missatge = "Historial netejat correctament!";
        }
    
        $uid = $_GET['usuari_id'] ?? null;
        if ($uid) {
            // 🔹 Mostrar historial filtrat per usuari
            $u = $b->cercarUsuariPerId((int)$uid);
            if ($u) {
                echo "<h1>Auditoria de ".h($u->nom)."</h1>";
                foreach ($b->getMaterials() as $m) {
                    foreach ($m->obtenirHistorial() as $h) {
                        if (str_contains($h['detalls'], $u->nom)) {
                            // 🔹 Mostrar cada registre en taula
                            echo "<table border='1' cellpadding='5'>";
                            echo "<tr><th>Timestamp</th><th>Acció</th><th>Detalls</th></tr>";
                            echo "<tr>
                                    <td>".h($h['timestamp'])."</td>
                                    <td>".h($h['accio'])."</td>
                                    <td>".h($h['detalls'])."</td>
                                </tr>";
                            echo "</table>";
                        }
                    }
                }
            } else {
                echo "<h1>Usuari no trobat</h1>";
            }
        } else {
            // 🔹 Mostrar historial de tot el sistema
            echo "<h1>Auditoria - Tot el sistema</h1>";
    
            if ($missatge) {
                echo "<p style='color:green'>{$missatge}</p>";
            }
    
            // 🔹 Botó per netejar historial
            echo "<form method='post'>
                    <button type='submit' name='netejar_historial' style='padding:8px 12px; background:#007bff; color:white; border:none; border-radius:4px; cursor:pointer;'>🧹 Netejar historial</button>
                </form><br>";
    
            foreach ($b->getMaterials() as $m) {
                echo "<h3>".h($m->getTitol())." (ID ".$m->getId().")</h3>";
                $historial = $m->obtenirHistorial();
                if (!empty($historial)) {
                    // 🔹 Mostrar taula amb tots els registres del material
                    echo "<table border='1' cellpadding='5'>";
                    echo "<tr><th>Timestamp</th><th>Acció</th><th>Detalls</th></tr>";
                    foreach ($historial as $h) {
                        echo "<tr>
                                <td>".h($h['timestamp'])."</td>
                                <td>".h($h['accio'])."</td>
                                <td>".h($h['detalls'])."</td>
                            </tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<p>No hi ha historial per aquest material.</p>";
                }
            }
        }
    break;
    

        
    // --- Demos tècniques ---
    case 'demo_autoload':
        // 🔹 Prova de l'autoload: comprova si la classe Biblioteca existeix
        echo "<h1>Test Autoloading</h1>";
        var_dump(class_exists('Classes\Biblioteca'));
        break;

    case 'demo_magic':
        // 🔹 Demostració dels mètodes màgics (__toString, etc.)
        echo "<h1>Demostració mètodes màgics</h1>";
        $llib = new Classes\Llibre(99,'Demo','Autor',2025,123);
        // Mostra la representació en string del llibre gràcies a __toString
        echo $llib;
        // Mostra el tipus del material (Llibre)
        var_dump($llib->getTipus());
        break;

    case 'demo_serialization':
        // 🔹 Serialització i deserialització d'un usuari
        echo "<h1>Serialització d'usuaris</h1>";
        $u = $b->getUsuaris()[0] ?? null;
        if ($u) {
            // Serialitza l'objecte usuari a string
            $s = serialize($u);
            echo "<pre>".h($s)."</pre>";
            // Torna a crear l'objecte des del string serialitzat
            $d = unserialize($s);
            var_dump($d);
        }
        break;

    case 'demo_exceptions':
        // 🔹 Prova de captura d'excepcions quan es presta un material inexistent
        echo "<h1>Proves d'excepcions</h1>";
        try {
            $b->prestarMaterial(999,'UsuariInexistent');
        } catch (\Throwable $e) {
            // Mostra el missatge de l'excepció capturada
            echo "<p>Excepció capturada: ".h($e->getMessage())."</p>";
        }
        break;
    
    default:
        // 🔹 Cas per defecte si la pàgina no existeix
        echo "<h1>Pàgina no no trobada</h1>";
    }
    ?>

<footer class="small">
    <p>Projecte M0613-B2 — Sistema de Gestió de Biblioteca Digital</p>
</footer>
</body>
</html>
