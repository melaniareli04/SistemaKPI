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
    header("Location: gestion_ingenieros.php");
    exit;
}

$idIngeniero = (int) $_GET["id"];


/* =========================================
   VARIABLES
========================================= */

$mensaje = "";
$puedeEliminar = false;


/* =========================================
   PROCESO
========================================= */

try {

    /* =========================================
       BUSCAR INGENIERO
    ========================================= */

    $sql = "
        SELECT
            IdIngeniero,
            Nombre,
            Correo
        FROM ingenieros
        WHERE IdIngeniero = ?
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        $idIngeniero
    ]);

    $ingeniero =
        $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$ingeniero) {

        header(
            "Location: gestion_ingenieros.php"
        );

        exit;
    }


    /* =========================================
       VERIFICAR TICKETS ASIGNADOS
    ========================================= */

    $sqlTickets = "
        SELECT COUNT(*)
        FROM tickets
        WHERE IdIngeniero = ?
    ";

    $stmtTickets =
        $conexion->prepare($sqlTickets);

    $stmtTickets->execute([
        $idIngeniero
    ]);

    $ticketsAsignados =
        (int) $stmtTickets->fetchColumn();


    /* =========================================
       SI TIENE TICKETS, NO BORRAR
    ========================================= */

    if ($ticketsAsignados > 0) {

        $mensaje =
            "No es posible eliminar a " .
            $ingeniero["Nombre"] .
            " porque tiene " .
            $ticketsAsignados .
            " ticket(s) asociado(s).";

        $puedeEliminar = false;

    } else {

        $puedeEliminar = true;

    }


    /* =========================================
       ELIMINAR
    ========================================= */

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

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
           CONFIRMAR QUE PUEDE ELIMINARSE
        ========================================= */

        if ($puedeEliminar) {

            $sqlEliminar = "
                DELETE FROM ingenieros
                WHERE IdIngeniero = ?
            ";

            $stmtEliminar =
                $conexion->prepare($sqlEliminar);

            $stmtEliminar->execute([
                $idIngeniero
            ]);


            header(
                "Location: gestion_ingenieros.php"
            );

            exit;
        }
    }

} catch (PDOException $e) {

    $mensaje =
        "No fue posible eliminar el ingeniero.";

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

    <title>Eliminar Ingeniero | Sistema KPI</title>


    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;

            --fondo: #E7F3FE;

            --blanco: #FFFFFF;

            --gris: #536879;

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


        header {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                110deg,
                #032645 0%,
                #075DA6 48%,
                #369DF7 100%
            );
            color: var(--blanco);
            padding: 22px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            box-shadow: 0 4px 14px rgba(3, 38, 69, .18);
        }

        header::before,
        header::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .07);
            pointer-events: none;
        }

        header::before {
            width: 180px;
            height: 180px;
            right: -55px;
            top: -95px;
        }

        header::after {
            width: 110px;
            height: 110px;
            left: 42%;
            bottom: -75px;
        }

        .encabezado-principal {
            position: relative;
            z-index: 1;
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
            font-size: 24px;
            line-height: 1.2;
        }

        header p {
            margin: 5px 0 0;
            font-size: 14px;
            line-height: 1.4;
        }

        .sesion {
            position: relative;
            z-index: 1;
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
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(3, 38, 69, .18);
        }

        .salir img {
            width: 18px;
            height: 18px;
        }

        main {
            width: 92%;
            max-width: 760px;
            margin: 34px auto 52px;
        }

        .panel {
            background: var(--blanco);
            border: 1px solid #DCEEFF;
            border-radius: 14px;
            box-shadow: 0 6px 20px rgba(3, 38, 69, .08);
            overflow: hidden;
        }

        .encabezado-panel {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                110deg,
                #032645 0%,
                #075DA6 52%,
                #369DF7 100%
            );
            color: var(--blanco);
            padding: 22px 28px;
        }

        .encabezado-panel::after {
            content: "";
            position: absolute;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            right: -35px;
            top: -70px;
            background: rgba(255, 255, 255, .08);
            pointer-events: none;
        }

        .encabezado-panel h2 {
            position: relative;
            z-index: 1;
            margin: 0;
            font-size: 21px;
        }

        .contenido {
            padding: 26px 30px;
            text-align: center;
        }

        .icono {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: #E7F3FE;
            border: 1px solid #BADDFC;
            color: #075DA6;
            font-size: 31px;
        }

        .nombre {
            color: var(--azul-oscuro);
            font-size: 20px;
            font-weight: 700;
            margin: 8px 0 10px;
        }

        .mensaje {
            max-width: 560px;
            margin: 0 auto;
            color: var(--gris);
            font-size: 14px;
            line-height: 1.65;
        }

        .advertencia {
            max-width: 600px;
            margin: 16px auto 0;
            padding: 12px 14px;
            border-radius: 9px;
            background: #F4FAFF;
            border: 1px solid #BADDFC;
            color: #075DA6;
            font-size: 14px;
            line-height: 1.55;
        }

        .botones {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 22px;
        }

        .boton {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 120px;
            padding: 9px 16px;
            border-radius: 9px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
            font-weight: 700;
            transition: .2s ease;
        }

        .cancelar {
            background: #F4FAFF;
            color: var(--azul-oscuro);
            border: 1px solid var(--azul-suave);
        }

        .cancelar:hover {
            background: #E7F3FE;
            transform: translateY(-1px);
        }

        .eliminar {
            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #032645
                );
            color: var(--blanco);
            border: 1px solid #075DA6;
            box-shadow: 0 4px 10px rgba(7,93,166,.14);
        }

        .eliminar:hover {
            background:
                linear-gradient(
                    135deg,
                    #032645,
                    #075DA6
                );
            transform: translateY(-1px);
            box-shadow: 0 6px 13px rgba(7,93,166,.20);
        }
        @media (max-width: 600px) {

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
            src="../assets/img/discusion.png"
            alt="Gestión"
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
                src="../assets/img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar sesión

        </a>

    </div>

</header>


<main>


    <section class="panel">


        <div class="encabezado-panel">

            <h2>
                Eliminar Ingeniero
            </h2>

        </div>


        <div class="contenido">


            <div class="icono">
                🗑️
            </div>


            <div class="nombre">

                <?= htmlspecialchars(
                    $ingeniero["Nombre"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </div>


            <?php if ($puedeEliminar): ?>


                <p class="mensaje">

                    ¿Estás seguro de que deseas eliminar
                    este ingeniero del sistema?

                    <br><br>

                    Esta acción no se puede deshacer.

                </p>


                <div class="botones">


                    <a
                        href="gestion_ingenieros.php"
                        class="boton cancelar"
                    >

                        Cancelar

                    </a>


                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $csrfToken,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >


                        <button
                            type="submit"
                            class="boton eliminar"
                        >

                            Sí, eliminar

                        </button>

                    </form>


                </div>


            <?php else: ?>


                <div class="advertencia">

                    <?= htmlspecialchars(
                        $mensaje,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                    <br><br>

                    Para conservar la información relacionada
                    con los tickets, primero deben mantenerse
                    los registros asociados.

                </div>


                <div class="botones">

                    <a
                        href="gestion_ingenieros.php"
                        class="boton cancelar"
                    >

                        ← Regresar

                    </a>

                </div>


            <?php endif; ?>

        </div>


    </section>


</main>


</body>

</html>
