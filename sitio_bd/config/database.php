<?php
/**
 * database.php — Conexión a MySQL con PDO.
 *
 * Los datos de conexión (host, base, usuario y contraseña) salen del archivo .env
 * a través de config/env.php. En XAMPP los valores por defecto funcionan sin tocar nada:
 * host localhost, base mi_sitio_web, usuario root y sin contraseña.
 *
 * Todas las consultas del sitio usan CONSULTAS PREPARADAS (marcadores :nombre o ?),
 * de modo que lo que escribe el usuario nunca se pega dentro del texto SQL: esa es la
 * defensa contra la inyección SQL (SQL Injection).
 */
require_once __DIR__ . '/env.php';

/**
 * Devuelve la conexión PDO (se crea una sola vez por petición).
 *
 * @throws PDOException si no se puede conectar.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $usuario = null;
    $clave   = null;

    // DB_DSN es opcional: permite probar con otro motor. En XAMPP no se usa.
    if (defined('DB_DSN') && DB_DSN !== '') {
        $dsn = DB_DSN;
    } else {
        $dsn     = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $usuario = DB_USER;
        $clave   = DB_PASS;
    }

    $pdo = new PDO($dsn, $usuario, $clave, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // los errores SQL lanzan excepciones
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // filas como arreglos asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                    // preparación real en el servidor
    ]);

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');                   // solo para pruebas con SQLite
    }

    return $pdo;
}

/**
 * Texto amigable para mostrar cuando falla la base de datos.
 * En entorno local agrega el detalle técnico para facilitar el diagnóstico.
 */
function mensaje_error_bd(Throwable $e): string
{
    $mensaje = 'No se pudo usar la base de datos. Verificá que MySQL esté iniciado en XAMPP '
             . 'y que hayas importado tp6/schema.sql y tp6/consultas.sql.';
    if (defined('APP_ENV') && APP_ENV === 'local') {
        $mensaje .= ' Detalle técnico: ' . $e->getMessage();
    }
    return $mensaje;
}
