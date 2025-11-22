<?php
// Registra una funció d'autoload per carregar automàticament les classes segons el namespace
spl_autoload_register(function ($class) {
    // Associació de namespaces amb els directoris corresponents
    $prefixes = [
        'Classes\\' => __DIR__ . '/classes/',
        'Interfaces\\' => __DIR__ . '/interfaces/',
        'Traits\\' => __DIR__ . '/traits/',
        'Exceptions\\' => __DIR__ . '/exceptions/',
    ];

    // Comprova cada prefix per veure si la classe pertany a aquest namespace
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue; // Si no coincideix, passa al següent prefix
        }

        // Obté la part relativa de la classe (sense el namespace)
        $relativeClass = substr($class, $len);

        // Construeix el path del fitxer substituint '\' per '/' i afegint '.php'
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        // Inclou el fitxer si existeix
        if (file_exists($file)) {
            require $file;
        }
    }
});
