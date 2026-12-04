<?php

/*
|--------------------------------------------------------------------------
| CONFIGURACIÓN DE LA BASE DE DATOS
|--------------------------------------------------------------------------
| Los datos se obtienen desde el archivo .env.
| El archivo .env está incluido en .gitignore y no se sube al repositorio.
|--------------------------------------------------------------------------
*/

$archivoEnv = __DIR__ . DIRECTORY_SEPARATOR . ".env";

if (is_file($archivoEnv)) {

    $lineas = file(
        $archivoEnv,
        FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
    );

    foreach ($lineas as $linea) {

        $linea = trim($linea);

        if ($linea === "" || str_starts_with($linea, "#")) {
            continue;
        }

        $partes = explode("=", $linea, 2);

        $clave = trim($partes[0]);
        $valor = isset($partes[1])
            ? trim($partes[1])
            : "";

        if ($clave !== "") {
            putenv($clave . "=" . $valor);
        }
    }
}

/*
|--------------------------------------------------------------------------
| VARIABLES DE CONEXIÓN
|--------------------------------------------------------------------------
*/

$host = getenv("DB_HOST") ?: "localhost";
$db   = getenv("DB_NAME") ?: "bd_kpis";
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS") ?: "";

/*
|--------------------------------------------------------------------------
| CONEXIÓN PDO
|--------------------------------------------------------------------------
*/

try {

    $conexion = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass
    );

    $conexion->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die("Error de conexión con la base de datos.");

}