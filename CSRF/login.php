<?php

session_start();

require_once __DIR__ . "/../includes/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$usuario = trim($_POST["usuario"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";
$rolSeleccionado = $_POST["rol"] ?? "";

try {

    $sql = "SELECT
                IdCuenta,
                Usuario,
                Contrasena,
                Rol,
                TipoAcceso,
                IdIngeniero
            FROM cuentas_acceso
            WHERE Usuario = :usuario
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":usuario" => $usuario
    ]);

    $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $cuenta &&
        password_verify($contrasena, $cuenta["Contrasena"]) &&
        $rolSeleccionado === $cuenta["Rol"]
    ) {

        session_regenerate_id(true);

        $_SESSION["idCuenta"] = $cuenta["IdCuenta"];
        $_SESSION["usuario"] = $cuenta["Usuario"];
        $_SESSION["rol"] = $cuenta["Rol"];
        $_SESSION["tipoAcceso"] = $cuenta["TipoAcceso"];
        $_SESSION["idIngeniero"] = $cuenta["IdIngeniero"];

        if ($cuenta["TipoAcceso"] === "Administrador") {

            header("Location: admin.php");
            exit;
        }

        if ($cuenta["TipoAcceso"] === "KPI") {

            header("Location: kpi.php");
            exit;
        }

        if ($cuenta["TipoAcceso"] === "Gestion") {

            header("Location: ingeniero.php");
            exit;
        }

        header("Location: index.php?error=1");
        exit;
    }

    header("Location: index.php?error=1");
    exit;

} catch (PDOException $e) {

    http_response_code(500);

    exit("OcurriÃ³ un error al validar el acceso.");

}

?>
