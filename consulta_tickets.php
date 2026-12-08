<?php
session_start();

/* =========================================================
   VALIDACIÓN DE ACCESO
========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

$accesoValido =
    (
        $_SESSION["rol"] === "Administrador" &&
        $_SESSION["tipoAcceso"] === "Administrador"
    )
    ||
    (
        $_SESSION["rol"] === "Ingeniero" &&
        in_array(
            $_SESSION["tipoAcceso"],
            ["Gestion", "KPI"],
            true
        )
    );

if (!$accesoValido) {
    header("Location: index.php");
    exit;
}
require_once "conexion.php";

$paginaRegreso =
    $_SESSION["rol"] === "Administrador"
        ? "admin.php"
        : "ingeniero.php";

$sql = "
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        u.Nombre AS Solicitante,
        u.Correo AS Correo,
        u.Area AS Area,
        p.Descripcion AS Problema,
        t.IdEstado,
        e.Descripcion AS Estado,
        t.IdIngeniero,
        i.Nombre AS Ingeniero

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN problema p
        ON t.IdProblema = p.IdProblema

    LEFT JOIN estadoticket e
        ON t.IdEstado = e.IdEstado

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    ORDER BY CAST(t.NumeroTicket AS UNSIGNED) ASC
";


try {

    $consulta = $conexion->prepare($sql);
    $consulta->execute();

    $tickets = $consulta->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die(
        "Error al consultar los tickets: " .
        htmlspecialchars($e->getMessage())
    );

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

    <title>
        Consulta de Tickets | Sistema KPI
    </title>

    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-claro: #8EC8FA;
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

            background: var(--fondo);

            color: var(--azul-profundo);

        }


        /* =========================================
           ENCABEZADO
        ========================================= */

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

            font-weight: 700;

        }


        header p {

            margin: 5px 0 0;

            font-size: 14px;

            opacity: .95;

        }


        .sesion {

            text-align: right;

            font-size: 14px;

        }


        .usuario {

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

    transition:
        background .2s ease,
        color .2s ease,
        transform .2s ease,
        box-shadow .2s ease;
}

.salir:hover {
    background: #F4FAFF;
    color: var(--azul-oscuro);

    transform: translateY(-1px);

    box-shadow:
        0 4px 10px
        rgba(3, 38, 69, .15);
}

.salir img {
    width: 18px;
    height: 18px;
    object-fit: contain;
}


        /* =========================================
           CONTENEDOR
        ========================================= */

        .contenedor {

            width: 92%;

            max-width: 1500px;

            margin: 35px auto 45px;

        }


        /* =========================================
           PANEL PRINCIPAL
        ========================================= */

        .panel {

            background: var(--blanco);

            border-radius: 14px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            overflow: hidden;

        }


        /* =========================================
           ENCABEZADO DEL PANEL
        ========================================= */

        .encabezado-panel {

            background: var(--azul-oscuro);

            color: var(--blanco);

            padding: 22px 28px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

        }


        .titulo-panel {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .titulo-panel img {

            width: 38px;

            height: 38px;

            object-fit: contain;

        }


        .titulo-panel h2 {

            margin: 0;

            font-size: 21px;

            font-weight: 700;

        }


        .titulo-panel p {

            margin: 5px 0 0;

            font-size: 13px;

            color: #DCEEFF;

        }


        /* =========================================
           CONTENIDO
        ========================================= */

        .contenido-panel {

            padding: 28px;

        }


        .barra-superior {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            margin-bottom: 22px;

        }


        .descripcion {

            margin: 0;

            color: var(--gris);

            font-size: 14px;

            line-height: 1.5;

        }


        /* =========================================
           BOTÓN REGRESAR
        ========================================= */

        .boton-regresar {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 10px 17px;

            border-radius: 8px;

            background: var(--azul);

            color: var(--blanco);

            text-decoration: none;

            font-size: 14px;

            font-weight: 700;

            white-space: nowrap;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .boton-regresar:hover {

            background: var(--azul-oscuro);

            transform: translateY(-2px);

            box-shadow:
                0 5px 12px
                rgba(7, 93, 166, .20);

        }


        /* =========================================
           TABLA
        ========================================= */

        .tabla-contenedor {

            overflow-x: auto;

            border:
                1px solid
                var(--borde);

            border-radius: 10px;

        }


        table {

            width: 100%;

            min-width: 1100px;

            border-collapse: collapse;

        }


        thead th {

            padding: 14px 16px;

            background: var(--azul-oscuro);

            color: var(--blanco);

            text-align: left;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

        }


        tbody td {

            padding: 15px 16px;

            border-bottom:
                1px solid
                var(--borde);

            color: #34495E;

            font-size: 14px;

            vertical-align: middle;

        }


        tbody tr {

            transition:
                background .2s ease;

        }


        tbody tr:hover {

            background: #F4FAFF;

        }


        tbody tr:last-child td {

            border-bottom: none;

        }


        /* =========================================
           TICKET
        ========================================= */

        tbody td:first-child {

            color: var(--azul-oscuro);

            font-weight: 700;

            white-space: nowrap;

        }


        /* =========================================
           ESTADOS
        ========================================= */

        .estado {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 6px 11px;

            border-radius: 15px;

            font-size: 12px;

            font-weight: 700;

            white-space: nowrap;

        }


        .abierto {

            background: #DBEEFF;

            color: #075DA6;

        }


        .atendiendo {

            background: #FFF2CC;

            color: #856404;

        }


        .cerrado {

            background: #DFF5E5;

            color: #23733B;

        }


        .sin-estado {

            background: #EEEEEE;

            color: #666666;

        }


        /* =========================================
           INGENIERO
        ========================================= */

        .sin-asignar {

            color: #8A98A6;

            font-style: italic;

        }


        /* =========================================
           BOTÓN DETALLE
        ========================================= */

        .boton-detalle {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 8px 13px;

            border-radius: 8px;

            background: var(--azul);

            color: var(--blanco);

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .boton-detalle:hover {

            background: var(--azul-oscuro);

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(7, 93, 166, .18);

        }


        .boton-detalle img {

            width: 17px;

            height: 17px;

            object-fit: contain;

        }


        /* =========================================
           SIN REGISTROS
        ========================================= */

        .sin-registros {

            padding: 40px 20px;

            text-align: center;

            color: var(--gris);

            background: #F7FBFF;

            border-radius: 10px;

            border:
                1px solid
                var(--borde);

            font-size: 14px;

        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 800px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                text-align: left;

            }


            .encabezado-panel {

                align-items: flex-start;

                flex-direction: column;

            }


            .contenido-panel {

                padding: 20px;

            }


            .barra-superior {

                align-items: flex-start;

                flex-direction: column;

            }


            .boton-regresar {

                width: 100%;

            }

        }

    </style>

</head>


<body>


<header>


    <div class="encabezado-principal">

        <img
            src="img/boleto.png"
            alt="Tickets"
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


        <a
            class="salir"
            href="logout.php"
        >

            <img
                src="img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar sesión

        </a>

    </div>


</header>


<main class="contenedor">


    <section class="panel">


        <div class="encabezado-panel">


            <div class="titulo-panel">

                <img
                    src="img/boleto.png"
                    alt="Consulta de tickets"
                >


                <div>

                    <h2>
                        Consulta de Tickets
                    </h2>

                    <p>
                        Consulta las solicitudes registradas y revisa su información detallada.
                    </p>

                </div>

            </div>


        </div>


        <div class="contenido-panel">


            <div class="barra-superior">


                <p class="descripcion">

                    Consulta el solicitante, área, problema, estado e ingeniero
                    asignado de cada solicitud registrada.

                </p>


                <a
                    href="<?= htmlspecialchars($paginaRegreso) ?>"
                    class="boton-regresar"
                >

                    ← Regresar

                </a>


            </div>


            <div class="tabla-contenedor">


                <?php if (count($tickets) > 0): ?>


                    <table>


                        <thead>

                            <tr>

                                <th>
                                    Ticket
                                </th>

                                <th>
                                    Solicitante
                                </th>

                                <th>
                                    Correo
                                </th>

                                <th>
                                    Área
                                </th>

                                <th>
                                    Problema
                                </th>

                                <th>
                                    Estado
                                </th>

                                <th>
                                    Ingeniero
                                </th>

                                <th>
                                    Acción
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($tickets as $ticket): ?>


                            <?php

                            /*
                             * El estado actual se toma directamente
                             * de tickets.IdEstado.
                             *
                             * 3 = Abierto
                             * 1 = Atendiéndose
                             * 2 = Cerrado
                             */

                            $idEstado = (int)(
                                $ticket["IdEstado"] ?? 0
                            );


                            if ($idEstado === 3) {

                                $textoEstado = "Ticket abierto";

                                $claseEstado = "abierto";

                            } elseif ($idEstado === 1) {

                                $textoEstado = "Ticket atendiéndose";

                                $claseEstado = "atendiendo";

                            } elseif ($idEstado === 2) {

                                $textoEstado = "Ticket cerrado";

                                $claseEstado = "cerrado";

                            } else {

                                $textoEstado = "Sin estado";

                                $claseEstado = "sin-estado";

                            }

                            ?>


                            <tr>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["NumeroTicket"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Solicitante"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Correo"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Area"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Problema"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <span
                                        class="estado <?= htmlspecialchars(
                                            $claseEstado
                                        ) ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $textoEstado
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <?php if (
                                        !empty($ticket["Ingeniero"])
                                    ): ?>

                                        <?= htmlspecialchars(
                                            $ticket["Ingeniero"]
                                        ) ?>

                                    <?php else: ?>

                                        <span class="sin-asignar">
                                            Sin asignar
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <a
                                        href="detalle_ticket.php?ticket=<?= urlencode($ticket["NumeroTicket"]) ?>"
                                        class="boton-detalle"
                                    >

                                        <img
                                            src="img/ojo.png"
                                            alt=""
                                        >

                                        Ver detalle

                                    </a>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>


                    </table>


                <?php else: ?>


                    <div class="sin-registros">

                        No hay tickets registrados.

                    </div>


                <?php endif; ?>


            </div>


        </div>


    </section>


</main>


</body>

</html>