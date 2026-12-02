<?php

session_start();

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"]) ||
    $_SESSION["rol"] !== "Administrador" ||
    $_SESSION["tipoAcceso"] !== "Administrador"
) {
    header("Location: index.php");
    exit;
}

ob_start();

require_once "conexion.php";

if (ob_get_length()) {
    ob_clean();
}

/* =========================================================
   FILTROS
========================================================= */

$filtroEstado = $_GET["estado"] ?? "";
$filtroIngeniero = $_GET["ingeniero"] ?? "";
$filtroArea = $_GET["area"] ?? "";

$where = [];
$parametros = [];

/* Estado */
if ($filtroEstado !== "") {

    if ($filtroEstado === "abierto") {

        $where[] = "t.IdEstado IN (1, 3)";

    } elseif ($filtroEstado === "cerrado") {

        $where[] = "t.IdEstado = 2";
    }
}

/* Ingeniero */
if ($filtroIngeniero !== "") {

    $where[] = "t.IdIngeniero = :ingeniero";
    $parametros[":ingeniero"] = $filtroIngeniero;
}

/* Área */
if ($filtroArea !== "") {

    $where[] = "u.Area = :area";
    $parametros[":area"] = $filtroArea;
}

$whereSQL = "";

if (!empty($where)) {
    $whereSQL = " WHERE " . implode(" AND ", $where);
}

/* =========================================================
   LISTA DE ÁREAS
========================================================= */

$stmtAreas = $conexion->query("
    SELECT DISTINCT Area
    FROM usuarios
    WHERE Area IS NOT NULL
      AND TRIM(Area) <> ''
    ORDER BY Area ASC
");

$areas = $stmtAreas->fetchAll(PDO::FETCH_COLUMN);

/* =========================================================
   LISTA DE INGENIEROS
========================================================= */

$stmtIngenieros = $conexion->query("
    SELECT IdIngeniero, Nombre
    FROM ingenieros
    ORDER BY Nombre ASC
");

$ingenieros = $stmtIngenieros->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   INDICADORES
========================================================= */

$sqlTotal = "
    SELECT COUNT(*)
    FROM tickets t
    INNER JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario
    $whereSQL
";

$stmtTotal = $conexion->prepare($sqlTotal);
$stmtTotal->execute($parametros);

$totalTickets = (int)$stmtTotal->fetchColumn();

/* =========================================================
   ABIERTOS
========================================================= */

$sqlAbiertos = "
    SELECT COUNT(*)
    FROM tickets t
    INNER JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario
    " . (!empty($where) ? $whereSQL . " AND " : " WHERE ") . "
    t.IdEstado IN (1, 3)
";

$stmtAbiertos = $conexion->prepare($sqlAbiertos);
$stmtAbiertos->execute($parametros);

$totalAbiertos = (int)$stmtAbiertos->fetchColumn();

/* =========================================================
   CERRADOS
========================================================= */

$sqlCerrados = "
    SELECT COUNT(*)
    FROM tickets t
    INNER JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario
    " . (!empty($where) ? $whereSQL . " AND " : " WHERE ") . "
    t.IdEstado = 2
";

$stmtCerrados = $conexion->prepare($sqlCerrados);
$stmtCerrados->execute($parametros);

$totalCerrados = (int)$stmtCerrados->fetchColumn();

/* =========================================================
   TICKETS
========================================================= */

$sqlTickets = "
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        u.Nombre AS Solicitante,
        u.Area,
        p.Descripcion AS Problema,
        e.Estado,
        i.Nombre AS Ingeniero,
        t.FechaCreacion,
        t.FechaCierre
    FROM tickets t

    INNER JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario

    LEFT JOIN problema p
        ON p.IdProblema = t.IdProblema

    LEFT JOIN estadoticket e
        ON e.IdEstado = t.IdEstado

    LEFT JOIN ingenieros i
        ON i.IdIngeniero = t.IdIngeniero

    $whereSQL

    ORDER BY t.IdTicket DESC
";

$stmtTickets = $conexion->prepare($sqlTickets);
$stmtTickets->execute($parametros);

$tickets = $stmtTickets->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   RENDIMIENTO POR INGENIERO
========================================================= */

$sqlRendimiento = "
    SELECT
        i.IdIngeniero,
        i.Nombre,

        COUNT(
            CASE
                WHEN t.IdEstado = 2 THEN 1
            END
        ) AS TicketsCerrados,

        AVG(
            CASE
                WHEN t.IdEstado = 2
                     AND tt.TiempoSolucion IS NOT NULL
                     AND TRIM(tt.TiempoSolucion) <> ''
                THEN TIME_TO_SEC(tt.TiempoSolucion)
            END
        ) AS PromedioSolucion

    FROM ingenieros i

    LEFT JOIN tickets t
        ON t.IdIngeniero = i.IdIngeniero

    LEFT JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario

    LEFT JOIN tiemposticket tt
        ON tt.IdTicket = t.IdTicket

    " . (!empty($where) ? "WHERE " . implode(" AND ", $where) : "") . "

    GROUP BY
        i.IdIngeniero,
        i.Nombre

    ORDER BY i.Nombre ASC
";

$stmtRendimiento = $conexion->prepare($sqlRendimiento);
$stmtRendimiento->execute($parametros);

$rendimiento = $stmtRendimiento->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   FORMATO DE TIEMPO
========================================================= */

function formatoTiempo($segundos)
{
    if ($segundos === null || $segundos === "") {
        return "Sin datos";
    }

    $segundos = (int)$segundos;

    $horas = floor($segundos / 3600);
    $minutos = floor(($segundos % 3600) / 60);
    $segundosRestantes = $segundos % 60;

    return $horas . " h, "
        . $minutos . " min, "
        . $segundosRestantes . " s";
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

    <title>Reportes | Sistema KPI</title>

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

            --verde: #247A3B;
        }

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            background: var(--fondo);

            color: var(--azul-profundo);
        }

        /* =====================================================
           ENCABEZADO PRINCIPAL
        ===================================================== */

        header {

            background:
                linear-gradient(
                    135deg,
                    var(--azul-oscuro),
                    var(--azul)
                );

            color: var(--blanco);

            padding: 22px 5%;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

            box-shadow:
                0 5px 18px
                rgba(3, 38, 69, .18);
        }

        .encabezado-principal {

            display: flex;

            align-items: center;

            gap: 15px;
        }

        .logo {

            width: 48px;

            height: 48px;

            object-fit: contain;
        }

        header h1 {

            margin: 0;

            font-size: 23px;

            font-weight: 700;
        }

        header p {

            margin: 4px 0 0;

            font-size: 13px;

            color: #EAF6FF;
        }

        /* =====================================================
           SESIÓN
        ===================================================== */

        .sesion {

            display: flex;

            align-items: center;

            gap: 15px;

            text-align: right;

            font-size: 13px;
        }

        .usuario {

            font-weight: 700;

            color: #FFFFFF;
        }

        .salir {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 9px 15px;

            border-radius: 8px;

            background: #FFFFFF;

            color: var(--azul-oscuro);

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;

            border: 1px solid rgba(255,255,255,.7);

            transition:
                background .2s ease,
                transform .2s ease,
                color .2s ease,
                box-shadow .2s ease;
        }

        .salir:hover {

            background: #E7F3FE;

            color: var(--azul-oscuro);

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(3,38,69,.18);
        }

        .salir img {

            width: 18px;

            height: 18px;

            object-fit: contain;
        }

        /* =====================================================
           CONTENEDOR
        ===================================================== */

        .contenedor {

            width: 90%;

            max-width: 1450px;

            margin: 35px auto 50px;
        }

        /* =====================================================
           PANEL
        ===================================================== */

        .panel {

            background: var(--blanco);

            border-radius: 14px;

            overflow: hidden;

            box-shadow:
                0 6px 20px
                rgba(3, 38, 69, .10);

            border: 1px solid var(--borde);

            margin-bottom: 28px;
        }

        /* =====================================================
           ENCABEZADO REPORTES
        ===================================================== */

        .encabezado-panel {

            background: var(--azul-oscuro);

            color: var(--blanco);

            padding: 18px 28px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;
        }

        .titulo-reporte {

            display: flex;

            align-items: center;

            gap: 14px;
        }

        .titulo-reporte > img {

            width: 38px;

            height: 38px;

            object-fit: contain;
        }

        .encabezado-panel h2 {

            margin: 0;

            font-size: 21px;

            font-weight: 700;
        }

        .encabezado-panel p {

            margin: 5px 0 0;

            color: #DCEEFF;

            font-size: 13px;
        }

        /* =====================================================
           BOTÓN REGRESAR
        ===================================================== */

        .boton-regresar {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 9px 15px;

            border-radius: 8px;

            background: #FFFFFF;

            color: var(--azul-oscuro);

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;

            border: 1px solid rgba(255,255,255,.7);

            white-space: nowrap;

            transition:
                background .2s ease,
                transform .2s ease,
                color .2s ease,
                box-shadow .2s ease;
        }

        .boton-regresar:hover {

            background: #E7F3FE;

            color: var(--azul-oscuro);

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(3,38,69,.18);
        }

        /* =====================================================
           CONTENIDO PANEL
        ===================================================== */

        .contenido-panel {

            padding: 28px;
        }

        /* =====================================================
           FORMULARIO FILTROS
        ===================================================== */

        .formulario-filtros {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 18px;

            margin-bottom: 25px;
        }

        .campo {

            display: flex;

            flex-direction: column;

            gap: 7px;
        }

        .campo label {

            font-size: 13px;

            font-weight: 700;

            color: var(--azul-profundo);
        }

        .campo select {

            width: 100%;

            padding: 11px 12px;

            border: 1px solid var(--borde);

            border-radius: 8px;

            background: #FFFFFF;

            color: var(--azul-profundo);

            font-size: 13px;

            outline: none;

            transition:
                border .2s ease,
                box-shadow .2s ease;
        }

        .campo select:focus {

            border-color: var(--azul);

            box-shadow:
                0 0 0 3px
                rgba(54,157,247,.15);
        }

        .botones {

            grid-column: 1 / -1;

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 10px;
        }

        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 10px 18px;

            border-radius: 8px;

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;

            cursor: pointer;

            border: none;

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }

        .boton:hover {

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(3,38,69,.15);
        }

        .boton-principal {

            background: var(--azul-oscuro);

            color: #FFFFFF;
        }

        .boton-principal:hover {

            background: var(--azul-profundo);
        }

        .boton-secundario {

            background: #EAF5FD;

            color: var(--azul-oscuro);

            border: 1px solid var(--borde);
        }

        .boton-exportar {

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            color: #FFFFFF;
        }

        /* =====================================================
           INDICADORES
        ===================================================== */

        .indicadores {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 18px;

            margin-bottom: 30px;
        }

        .indicador {

            padding: 20px;

            border-radius: 12px;

            border: 1px solid var(--borde);

            background: #F8FCFF;
        }

        .indicador h3 {

            margin: 0 0 8px;

            font-size: 13px;

            color: var(--gris);

            font-weight: 600;
        }

        .indicador .valor {

            font-size: 30px;

            font-weight: 800;

            color: var(--azul-oscuro);
        }

        .indicador.abiertos {

            border-left: 5px solid var(--azul);
        }

        .indicador.cerrados {

            border-left: 5px solid var(--verde);
        }

        .indicador.total {

            border-left: 5px solid var(--azul-profundo);
        }

        /* =====================================================
           TÍTULOS INTERNOS
        ===================================================== */

        .titulo-seccion {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 15px;
        }

        .titulo-seccion h3 {

            margin: 0;

            font-size: 18px;

            color: var(--azul-profundo);
        }

        .titulo-seccion p {

            margin: 4px 0 0;

            color: var(--gris);

            font-size: 12px;
        }

        /* =====================================================
           TABLAS
        ===================================================== */

        .tabla-contenedor {

            width: 100%;

            overflow-x: auto;

            border: 1px solid var(--borde);

            border-radius: 10px;
        }

        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 900px;
        }

        thead {

            background: var(--azul-oscuro);

            color: #FFFFFF;
        }

        th {

            padding: 12px 10px;

            text-align: left;

            font-size: 12px;

            font-weight: 700;

            white-space: nowrap;
        }

        td {

            padding: 11px 10px;

            border-top: 1px solid var(--borde);

            font-size: 12px;

            color: #334E60;

            vertical-align: middle;
        }

        tbody tr:hover {

            background: #F3FAFF;
        }

        .estado {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 5px 9px;

            border-radius: 20px;

            font-size: 11px;

            font-weight: 700;

            white-space: nowrap;
        }

        .estado-cerrado {

            background: #E5F5E9;

            color: var(--verde);
        }

        .estado-abierto {

            background: #E4F2FF;

            color: var(--azul-oscuro);
        }

        .estado-sin {

            background: #EEF1F3;

            color: #687783;
        }

        /* =====================================================
           SEPARACIÓN
        ===================================================== */

        .separador {

            height: 1px;

            background: var(--borde);

            margin: 35px 0;
        }

        /* =====================================================
           BOTÓN EXPORTAR
        ===================================================== */

        .acciones-tabla {

            display: flex;

            justify-content: flex-end;

            margin-bottom: 15px;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1000px) {

            .formulario-filtros {

                grid-template-columns:
                    repeat(2, 1fr);
            }

            .indicadores {

                grid-template-columns:
                    repeat(3, 1fr);
            }
        }

        @media (max-width: 850px) {

            .formulario-filtros {

                grid-template-columns: 1fr;
            }

            .botones {

                grid-column: auto;
            }

            .indicadores {

                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 800px) {

            .encabezado-panel {

                flex-direction: column;

                align-items: flex-start;
            }

            .boton-regresar {

                align-self: flex-start;
            }
        }

        @media (max-width: 650px) {

            header {

                align-items: flex-start;

                flex-direction: column;
            }

            .sesion {

                text-align: left;

                width: 100%;

                justify-content: space-between;
            }

            .contenedor {

                width: 94%;

                margin-top: 25px;
            }

            .contenido-panel {

                padding: 20px;
            }

            .encabezado-panel {

                padding: 20px;
            }

            .botones {

                flex-direction: column;

                align-items: stretch;
            }

            .boton {

                width: 100%;
            }

            .boton-regresar {

                width: 100%;
            }

            .titulo-reporte {

                align-items: flex-start;
            }
        }

    </style>

</head>

<body>

<header>

    <div class="encabezado-principal">

        <img
            src="img/reporte.png"
            alt="Reportes"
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

        <div>

            Administrador:

            <span class="usuario">
                <?= htmlspecialchars(
                    $_SESSION["usuario"] ?? "Administrador",
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </span>

        </div>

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

    <!-- =====================================================
         PANEL REPORTES
    ====================================================== -->

    <section class="panel">

        <div class="encabezado-panel">

            <div class="titulo-reporte">

                <img
                    src="img/reporte.png"
                    alt="Reportes"
                >

                <div>

                    <h2>
                        Reportes
                    </h2>

                    <p>
                        Consulta información detallada y analiza el comportamiento de los tickets.
                    </p>

                </div>

            </div>

            <a
                href="admin.php"
                class="boton-regresar"
            >
                ← Regresar
            </a>

        </div>


        <div class="contenido-panel">

            <!-- =================================================
                 FILTROS
            ================================================== -->

            <form
                method="GET"
                class="formulario-filtros"
            >

                <div class="campo">

                    <label for="estado">
                        Estado del ticket
                    </label>

                    <select
                        name="estado"
                        id="estado"
                    >

                        <option value="">
                            Todos los estados
                        </option>

                        <option
                            value="abierto"
                            <?= $filtroEstado === "abierto" ? "selected" : "" ?>
                        >
                            Abiertos
                        </option>

                        <option
                            value="cerrado"
                            <?= $filtroEstado === "cerrado" ? "selected" : "" ?>
                        >
                            Cerrados
                        </option>

                    </select>

                </div>


                <div class="campo">

                    <label for="ingeniero">
                        Ingeniero
                    </label>

                    <select
                        name="ingeniero"
                        id="ingeniero"
                    >

                        <option value="">
                            Todos los ingenieros
                        </option>

                        <?php foreach ($ingenieros as $ingeniero): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $ingeniero["IdIngeniero"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>"
                                <?= $filtroIngeniero == $ingeniero["IdIngeniero"] ? "selected" : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $ingeniero["Nombre"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="campo">

                    <label for="area">
                        Área
                    </label>

                    <select
                        name="area"
                        id="area"
                    >

                        <option value="">
                            Todas las áreas
                        </option>

                        <?php foreach ($areas as $area): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $area,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>"
                                <?= $filtroArea === $area ? "selected" : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $area,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="botones">

                    <a
                        href="reportes.php"
                        class="boton boton-secundario"
                    >
                        Limpiar filtros
                    </a>

                    <button
                        type="submit"
                        class="boton boton-principal"
                    >
                        Aplicar filtros
                    </button>

                </div>

            </form>


            <!-- =================================================
                 INDICADORES
            ================================================== -->

            <div class="indicadores">

                <div class="indicador total">

                    <h3>
                        Total de tickets
                    </h3>

                    <div class="valor">
                        <?= number_format($totalTickets) ?>
                    </div>

                </div>


                <div class="indicador abiertos">

                    <h3>
                        Tickets abiertos
                    </h3>

                    <div class="valor">
                        <?= number_format($totalAbiertos) ?>
                    </div>

                </div>


                <div class="indicador cerrados">

                    <h3>
                        Tickets cerrados
                    </h3>

                    <div class="valor">
                        <?= number_format($totalCerrados) ?>
                    </div>

                </div>

            </div>


            <!-- =================================================
                 DETALLE DE TICKETS
            ================================================== -->

            <div class="titulo-seccion">

                <div>

                    <h3>
                        Detalle de tickets
                    </h3>

                    <p>
                        Detalle de ticket de acuerdo con los filtros seleccionados.
                    </p>

                </div>

            </div>


            <div class="acciones-tabla">

                <a
                    href="exportar_reporte.php?estado=<?= urlencode($filtroEstado) ?>&ingeniero=<?= urlencode($filtroIngeniero) ?>&area=<?= urlencode($filtroArea) ?>"
                    class="boton boton-exportar"
                >
                    📊 Exportar a Excel
                </a>

            </div>


            <div class="tabla-contenedor">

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
                                Fecha de creación
                            </th>

                            <th>
                                Fecha de cierre
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($tickets)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    style="text-align:center; padding:30px;"
                                >
                                    No se encontraron tickets con los filtros seleccionados.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($tickets as $ticket): ?>

                                <?php

                                $estadoTexto =
                                    trim((string)($ticket["Estado"] ?? ""));

                                $estadoClase = "estado-sin";

                                if ($ticket["Estado"] === "Closed") {

                                    $estadoClase = "estado-cerrado";

                                } elseif (
                                    $ticket["Estado"] === "On Hold" ||
                                    $ticket["Estado"] === "Open"
                                ) {

                                    $estadoClase = "estado-abierto";
                                }

                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $ticket["NumeroTicket"] ?? "",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["Solicitante"] ?? "Sin información",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["Area"] ?? "Sin área",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["Problema"] ?? "Sin problema",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>

                                        <span class="estado <?= $estadoClase ?>">

                                            <?= htmlspecialchars(
                                                $estadoTexto !== ""
                                                    ? $estadoTexto
                                                    : "Sin estado",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["Ingeniero"] ?? "Sin asignar",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["FechaCreacion"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $ticket["FechaCierre"] ?? "Sin cerrar",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <div class="separador"></div>


            <!-- =================================================
                 RENDIMIENTO DE INGENIEROS
            ================================================== -->

            <div class="titulo-seccion">

                <div>

                    <h3>
                        Rendimiento por ingeniero
                    </h3>

                    <p>
                        Tickets cerrados y tiempo promedio de solución.
                    </p>

                </div>

            </div>


            <div class="tabla-contenedor">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Ingeniero
                            </th>

                            <th>
                                Tickets cerrados
                            </th>

                            <th>
                                Tiempo promedio de solución
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (empty($rendimiento)): ?>

                            <tr>

                                <td
                                    colspan="3"
                                    style="text-align:center; padding:30px;"
                                >
                                    No hay información disponible.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($rendimiento as $fila): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $fila["Nombre"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)$fila["TicketsCerrados"]
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= formatoTiempo(
                                            $fila["PromedioSolucion"]
                                        ) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

</body>

</html>