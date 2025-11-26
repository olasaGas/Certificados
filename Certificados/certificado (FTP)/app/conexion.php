<?php
/**
 * Archivo: conexion.php
 * Propósito: establecer conexión PDO con la base de datos 'curs_certificados'
 * Entorno: XAMPP (localhost)
 *
 * 
 * Descripción:
 * Este archivo crea una conexión segura con la base de datos utilizando PDO.
 * Define los parámetros de conexión, establece el modo de errores como excepciones
 * para facilitar la depuración en desarrollo y configura el modo de obtención
 * de resultados por defecto como array asociativo.
 */

$host = 'localhost';
$dbname = 'sistemas_certifi';
$user = 'sistemas_certifi';
$pass = 'Saladillo2021*';

// Mantener la sesión activa hasta que el usuario cierre manualmente
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 0,
        'read_and_close' => false
    ]);
}

try {
    // Crear instancia PDO con codificación UTF-8
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);

    // Configuración del modo de errores (muestra excepciones)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Definir que los resultados se obtienen como arrays asociativos
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Mensaje opcional de prueba
    // echo "Conexión establecida correctamente.";

} catch (PDOException $e) {
    // En caso de error, mostrar mensaje en pantalla
    echo "Error al conectar a la base de datos: " . $e->getMessage();
    exit;
}
$pdo->exec("SET time_zone = '-03:00'");
date_default_timezone_set('America/Argentina/Buenos_Aires');

// ------------------------------------------------------
// BASE_URL GLOBAL PARA PRODUCCIÓN
// ------------------------------------------------------
define('BASE_URL', '/');


?>
