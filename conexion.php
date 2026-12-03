<?php
$jawsdb_url = getenv('JAWSDB_URL');

if ($jawsdb_url) {
    $url = parse_url($jawsdb_url);
    $host = $url['host'];
    $user = $url['user'];
    $pass = $url['pass'];
    $db   = ltrim($url['path'], '/');
    $port = $url['port'] ?? 3306;
    $conexion = new mysqli($host, $user, $pass, $db, $port);
} else {
    $conexion = new mysqli("localhost", "root", "", "ciberseguridad");
}

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$conexion->set_charset("utf8mb4");
?>