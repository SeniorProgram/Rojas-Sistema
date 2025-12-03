<?php
// core/config.php

// Define la configuración principal de la aplicación
$config = [
    'moneda' => 'S/',
    'nombre_tienda' => 'Rojas Distribuciones'
];

// Función auxiliar para obtener un valor de la configuración
function getConfig($key) {
    global $config;
    return $config[$key] ?? null;
}

?>
