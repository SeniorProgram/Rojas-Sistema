<?php
// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- CONFIGURACIÓN GLOBAL DE LA APLICACIÓN ---
$config = [
    'moneda' => '$',
    'nombre_tienda' => 'ROJAS YA'
];
function getConfig($key) {
    global $config;
    return $config[$key] ?? null;
}
function getMoneda() {
    if (isset($_SESSION['moneda_usuario']) && !empty($_SESSION['moneda_usuario'])) {
        return $_SESSION['moneda_usuario'];
    }
    return getConfig('moneda');
}
// --- FIN DE LA CONFIGURACIÓN GLOBAL ---

// Configuración de la base de datos para MySQL Workbench
define('DB_HOST', 'localhost:3306');
define('DB_USER', 'root');
define('DB_PASS', '123456789');
define('DB_NAME', 'tienda_sistema2');

// Crear la conexión con MySQLi
$conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Verificar la conexión
if ($conexion->connect_error) {
    die("Error de Conexión con MySQL Workbench: " . $conexion->connect_error . " (Verifica host: localhost:3302, usuario, contraseña y que MySQL esté en ejecución en XAMPP)");
}

// Establecer el charset a utf8mb4 para compatibilidad con la base de datos
if (!$conexion->set_charset("utf8mb4")) {
    die("Error al establecer el charset utf8mb4: " . $conexion->error);
}

function redirigir($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
    } else {
        echo "<script>window.location.href='" . addslashes($url) . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES) . "'></noscript>";
    }
    exit();
}

function tienePermiso($permiso) {
    if (isset($_SESSION['permisos']) && in_array($permiso, $_SESSION['permisos'])) {
        return true;
    }
    return false;
}
