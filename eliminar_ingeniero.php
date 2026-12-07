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

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

$esAdministrador =
    $_SESSION["rol"] === "Administrador" &&
    $_SESSION["tipoAcceso"] === "Administrador";

if (!$esAdministrador) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";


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

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            color: var(--blanco);

            padding: 22px 5%;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 25px;

            box-shadow:
                0 4px 12px
                rgba(3, 38, 69, .15);

        }


        .encabezado-principal {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .logo {

            width: 48px;
            height: 48px;

            object-fit: contain;

        }


        header h1 {

            margin: 0;

            font-size: 24px;

        }


        header p {

            margin: 5px 0 0;

            font-size: 14px;

        }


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

        }


        .salir img {

            width: 18px;
            height: 18px;

        }


        main {

            width: 92%;

            max-width: 650px;

            margin: 60px auto;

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

            background: var(--azul-oscuro);

            color: var(--blanco);

            padding: 22px 28px;

        }


        .encabezado-panel h2 {

            margin: 0;

            font-size: 21px;

        }


        .contenido {

            padding: 30px;

            text-align: center;

        }


        .icono {

            font-size: 45px;

            margin-bottom: 15px;

        }


        .nombre {

            color: var(--azul-oscuro);

            font-size: 20px;

            font-weight: 700;

            margin: 10px 0;

        }


        .mensaje {

            color: var(--gris);

            font-size: 14px;

            line-height: 1.6;

        }


        .advertencia {

            margin-top: 20px;

            padding: 14px;

            border-radius: 8px;

            background: #FFF1F1;

            border: 1px solid #F5C2C0;

            color: #B42318;

            font-size: 14px;

        }


        .botones {

            display: flex;

            justify-content: center;

            gap: 10px;

            margin-top: 25px;

        }


        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 10px 18px;

            border-radius: 8px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 14px;

            font-weight: 700;

        }


        .cancelar {

            background: #F4FAFF;

            color: var(--azul-oscuro);

            border: 1px solid var(--azul-suave);

        }


        .eliminar {

            background: #C62828;

            color: var(--blanco);

        }


        .eliminar:hover {

            background: #A91F1F;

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
            src="img/discusion.png"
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
            href="logout.php"
            class="salir"
        >

            <img
                src="img/apagar.png"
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

                    ¿Estás segura de que deseas eliminar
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
