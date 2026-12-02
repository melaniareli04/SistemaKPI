<?php

require_once "conexion.php";

$cuentas = [

    [
        "usuario" => "GerardoCartonera",
        "contrasena" => "gerardo1*",
        "rol" => "Ingeniero",
        "tipoAcceso" => "KPI",
        "idIngeniero" => 1
    ],

    [
        "usuario" => "JulioCartonera",
        "contrasena" => "julio2*",
        "rol" => "Ingeniero",
        "tipoAcceso" => "Gestion",
        "idIngeniero" => 2
    ],

    [
        "usuario" => "ElioCartonera",
        "contrasena" => "elio3*",
        "rol" => "Ingeniero",
        "tipoAcceso" => "Gestion",
        "idIngeniero" => 3
    ],

    [
        "usuario" => "admin",
        "contrasena" => "admin123*",
        "rol" => "Administrador",
        "tipoAcceso" => "Administrador",
        "idIngeniero" => null
    ]

];

try {

    $sql = "
        INSERT INTO cuentas_acceso
        (
            Usuario,
            Contrasena,
            Rol,
            TipoAcceso,
            IdIngeniero
        )
        VALUES
        (
            :usuario,
            :contrasena,
            :rol,
            :tipoAcceso,
            :idIngeniero
        )
    ";

    $stmt = $conexion->prepare($sql);

    foreach ($cuentas as $cuenta) {

        $hash = password_hash(
            $cuenta["contrasena"],
            PASSWORD_DEFAULT
        );

        $stmt->execute([

            ":usuario" =>
                $cuenta["usuario"],

            ":contrasena" =>
                $hash,

            ":rol" =>
                $cuenta["rol"],

            ":tipoAcceso" =>
                $cuenta["tipoAcceso"],

            ":idIngeniero" =>
                $cuenta["idIngeniero"]

        ]);
    }

    echo "Las cuatro cuentas se crearon correctamente.";

} catch (PDOException $e) {

    echo "Error al crear las cuentas. ";
    echo "Verifica si los alias ya existen en la tabla.";

}

?>

