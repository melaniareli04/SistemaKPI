<?php

session_start();

/* =========================================
   TOKEN CSRF
========================================= */

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] =
        bin2hex(
            random_bytes(32)
        );
}

$csrfToken =
    $_SESSION["csrf_token"];


/* =========================================
   VALIDACIÓN DE ACCESO
========================================= */

require_once __DIR__ . "/../includes/auth.php";

requerirAdministrador();

$esAdministrador = true;

require_once __DIR__ . "/../includes/conexion.php";


/* =========================================
   VALIDAR ID
========================================= */

if (
    !isset($_GET["id"]) ||
    !is_numeric($_GET["id"])
) {
    header("Location: gestion_cuentas.php");
    exit;
}

$idCuenta = (int) $_GET["id"];


/* =========================================
   VARIABLES
========================================= */

$mensaje = "";
$puedeEliminar = true;
$cuenta = null;


/* =========================================
   PROCESO
========================================= */

try {

    /* =========================================
       BUSCAR CUENTA
    ========================================= */

    $sql = "
        SELECT
            IdCuenta,
            Usuario,
            Rol,
            TipoAcceso
        FROM cuentas_acceso
        WHERE IdCuenta = ?
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        $idCuenta
    ]);

    $cuenta =
        $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$cuenta) {

        header(
            "Location: gestion_cuentas.php"
        );

        exit;
    }


    /* =========================================
       NO ELIMINAR LA CUENTA ACTUAL
    ========================================= */

    if (
        isset($_SESSION["idCuenta"]) &&
        (int) $_SESSION["idCuenta"] === $idCuenta
    ) {

        $mensaje =
            "No puedes eliminar la cuenta con la que estás conectado actualmente.";

        $puedeEliminar = false;
    }


    /* =========================================
       ELIMINAR
    ========================================= */

    if (
        $_SERVER["REQUEST_METHOD"] === "POST" &&
        $puedeEliminar
    ) {

        /* =========================================
           VALIDAR CSRF
        ========================================= */

        $tokenEnviado =
            $_POST["csrf_token"] ?? "";

        if (
            empty($_SESSION["csrf_token"]) ||
            !hash_equals(
                $_SESSION["csrf_token"],
                $tokenEnviado
            )
        ) {

            http_response_code(403);

            exit(
                "La solicitud no es válida o ha expirado."
            );
        }


        /* =========================================
           ELIMINAR CUENTA
        ========================================= */

        $sqlEliminar = "
            DELETE FROM cuentas_acceso
            WHERE IdCuenta = ?
        ";

        $stmtEliminar =
            $conexion->prepare($sqlEliminar);

        $stmtEliminar->execute([
            $idCuenta
        ]);


        header(
            "Location: gestion_cuentas.php"
        );

        exit;
    }

} catch (PDOException $e) {

    $mensaje =
        "No fue posible eliminar la cuenta.";

    $puedeEliminar = false;

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Eliminar Cuenta | Sistema KPI</title>


    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;

            --fondo: #E7F3FE;

            --blanco: #FFFFFF;

            --borde: #D7EAF8;

        }


        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            color: var(--azul-profundo);

            background: var(--fondo);

        }


        /* ENCABEZADO */

        header {

            background:
                linear-gradient(
                    110deg,
                    #032645 0%,
                    #075DA6 48%,
                    #369DF7 100%
                );

            color: var(--blanco);

            padding: 20px 5%;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .12);

        }


        .encabezado-principal {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .logo {

            width: 58px;
            height: 58px;

            object-fit: contain;

        }


        header h1 {

            margin: 0;

            font-size: 25px;

            font-weight: 700;

        }


        header p {

            margin: 5px 0 0;

            color: #DCEEFF;

            font-size: 14px;

            font-weight: 500;

            line-height: 1.2;

        }


        /* SESIÓN */

        .sesion {

            text-align: right;

            font-size: 14px;

        }


        .etiqueta {

            font-size: 13px;

            color: #DCEEFF;

        }


        .usuario {

            font-size: 15px;

            font-weight: 700;

            color: var(--blanco);

        }


        .salir {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            margin-top: 10px;

            padding: 9px 16px;

            border-radius: 8px;

            color: var(--azul-oscuro);

            background: var(--blanco);

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            transition: .2s ease;

        }


        .salir:hover {

            background: #F4FAFF;

            transform: translateY(-1px);

        }


        .salir img {

            width: 18px;
            height: 18px;

        }


        /* CONTENEDOR */

        main {

            width: 92%;

            max-width: 700px;

            margin: 28px auto 44px;

        }


        .panel {

            background: var(--blanco);

            border-radius: 14px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            overflow: hidden;

        }


        .encabezado-panel {

            background: #B42318;

            color: var(--blanco);

            padding: 20px 26px;

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .encabezado-panel img {

            width: 38px;
            height: 38px;

        }


        .encabezado-panel h2 {

            margin: 0;

            font-size: 21px;

        }


        .encabezado-panel p {

            margin: 5px 0 0;

            font-size: 13px;

            color: #FFE9E7;

        }


        .contenido {

            padding: 22px 24px;

        }


        /* INFORMACIÓN */

        .informacion {

            background: #F4FAFF;

            border: 1px solid var(--borde);

            border-radius: 10px;

            padding: 16px;

            margin-bottom: 18px;

        }


        .fila {

            display: flex;

            justify-content: space-between;

            gap: 20px;

            padding: 8px 0;

            border-bottom: 1px solid #E5F0F8;

        }


        .fila:last-child {

            border-bottom: none;

        }


        .etiqueta-dato {

            font-weight: 700;

            color: var(--azul-profundo);

        }


        .valor-dato {

            color: #536879;

            text-align: right;

        }


        /* MENSAJE */

        .mensaje {

            padding: 12px 15px;

            border-radius: 8px;

            margin-bottom: 18px;

            font-size: 14px;

        }


        .error {

            background: #FFF1F1;

            border: 1px solid #F5C2C0;

            color: #B42318;

        }


        /* BOTONES */

        .botones {

            display: flex;

            justify-content: flex-end;

            gap: 10px;

            margin-top: 20px;

            padding-top: 18px;

            border-top:
                1px solid
                var(--borde);

        }


        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 10px 17px;

            border-radius: 8px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 14px;

            font-weight: 700;

            transition: .2s ease;

        }


        .eliminar {

            background: #B42318;

            color: var(--blanco);

        }


        .eliminar:hover {

            background: #8F1C13;

            transform: translateY(-1px);

        }


        .regresar {

            background: #F4FAFF;

            color: var(--azul-oscuro);

            border:
                1px solid
                var(--azul-suave);

        }


        .regresar:hover {

            background: var(--azul-suave);

        }


        @media (max-width: 650px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                text-align: left;

            }


            .contenido {

                padding: 20px;

            }


            .fila {

                flex-direction: column;

                gap: 4px;

            }


            .valor-dato {

                text-align: left;

            }


            .botones {

                flex-direction: column;

            }


            .boton {

                width: 100%;

            }

        }

    </style>

</head>


<body>


<header>

    <div class="encabezado-principal">

        <img
            src="../assets/img/apagar.png"
            alt="Eliminar"
            class="logo"
        >

        <div>

            <h1>
                Sistema de Gestión
            </h1>

            <p>
                Solicitudes de Atención y Obtención de KPI's
            </p>

        </div>

    </div>


    <div class="sesion">

        <div class="etiqueta">
            Administrador:
        </div>

        <div class="usuario">

            <?= htmlspecialchars(
                $_SESSION["usuario"],
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

        <a
            href="../CSRF/logout.php"
            class="salir"
        >

            <img
                src="../assets/img/cerrar-sesion.png"
                alt="Salir"
            >

            Salir

        </a>

    </div>

</header>


<main>

    <section class="panel">

        <div class="encabezado-panel">

            <img
                src="../assets/img/apagar.png"
                alt="Eliminar"
            >

            <div>

                <h2>
                    Eliminar cuenta
                </h2>

                <p>
                    Esta acción eliminará permanentemente la cuenta seleccionada.
                </p>

            </div>

        </div>


        <div class="contenido">


            <?php if ($mensaje !== ""): ?>

                <div class="mensaje error">

                    <?= htmlspecialchars(
                        $mensaje,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php endif; ?>


            <?php if ($cuenta): ?>

                <div class="informacion">

                    <div class="fila">

                        <span class="etiqueta-dato">
                            ID de cuenta
                        </span>

                        <span class="valor-dato">
                            <?= htmlspecialchars(
                                $cuenta["IdCuenta"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>

                    </div>


                    <div class="fila">

                        <span class="etiqueta-dato">
                            Usuario
                        </span>

                        <span class="valor-dato">
                            <?= htmlspecialchars(
                                $cuenta["Usuario"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>

                    </div>


                    <div class="fila">

                        <span class="etiqueta-dato">
                            Rol
                        </span>

                        <span class="valor-dato">
                            <?= htmlspecialchars(
                                $cuenta["Rol"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>

                    </div>


                    <div class="fila">

                        <span class="etiqueta-dato">
                            Tipo de acceso
                        </span>

                        <span class="valor-dato">
                            <?= htmlspecialchars(
                                $cuenta["TipoAcceso"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>

                    </div>

                </div>


                <?php if ($puedeEliminar): ?>

                    <form
                        method="POST"
                        action=""
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                        <div class="botones">

                            <a
                                href="gestion_cuentas.php"
                                class="boton regresar"
                            >
                                Cancelar
                            </a>

                            <button
                                type="submit"
                                class="boton eliminar"
                                onclick="return confirm('¿Deseas eliminar esta cuenta definitivamente?');"
                            >
                                <img
                                    src="../assets/img/apagar.png"
                                    alt=""
                                    width="16"
                                    height="16"
                                >
                                Eliminar cuenta
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="botones">

                        <a
                            href="gestion_cuentas.php"
                            class="boton regresar"
                        >
                            Regresar
                        </a>

                    </div>

                <?php endif; ?>

            <?php endif; ?>


        </div>

    </section>

</main>

</body>

</html>