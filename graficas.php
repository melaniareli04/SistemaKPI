<?php

session_start();

/* =========================================================
   VALIDACIÓN DE ACCESO
========================================================= */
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

require_once "conexion.php";

/* =========================================================
   FUNCIÓN PARA OBTENER INDICADORES
========================================================= */
function obtenerIndicadores($conexion)
{
    try {

        /* Total de tickets */
        $stmt = $conexion->query("
            SELECT COUNT(*) 
            FROM tickets
        ");

        $totalTickets = (int)$stmt->fetchColumn();

        /* Tickets cerrados */
        $stmt = $conexion->query("
            SELECT COUNT(*)
            FROM tickets
            WHERE IdEstado = 2
        ");

        $ticketsCerrados = (int)$stmt->fetchColumn();

        /* Porcentaje de tickets cerrados */
        $porcentajeCerrados = $totalTickets > 0
            ? round(($ticketsCerrados / $totalTickets) * 100, 1)
            : 0;

        /* Área con mayor cantidad de solicitudes */
        $stmt = $conexion->query("
            SELECT 
                u.Area,
                COUNT(*) AS cantidad
            FROM tickets t
            INNER JOIN usuarios u 
                ON t.IdUsuario = u.IdUsuario
            WHERE u.Area IS NOT NULL
              AND TRIM(u.Area) <> ''
            GROUP BY u.Area
            ORDER BY cantidad DESC
            LIMIT 1
        ");

        $area = $stmt->fetch(PDO::FETCH_ASSOC);

        $areaMayor = $area
            ? $area["Area"]
            : "Sin datos";

        /* Problema más frecuente */
        $stmt = $conexion->query("
            SELECT 
                p.Descripcion,
                COUNT(*) AS cantidad
            FROM tickets t
            INNER JOIN problema p
                ON t.IdProblema = p.IdProblema
            GROUP BY p.IdProblema, p.Descripcion
            ORDER BY cantidad DESC
            LIMIT 1
        ");

        $problema = $stmt->fetch(PDO::FETCH_ASSOC);

        $problemaMayor = $problema
            ? $problema["Descripcion"]
            : "Sin datos";

        return [
            "ok" => true,
            "total" => $totalTickets,
            "cerrados" => $ticketsCerrados,
            "porcentaje" => $porcentajeCerrados,
            "area" => $areaMayor,
            "problema" => $problemaMayor
        ];

    } catch (PDOException $e) {

        return [
            "ok" => false,
            "mensaje" => "No fue posible obtener los indicadores."
        ];
    }
}

/* =========================================================
   ACTUALIZACIÓN AJAX
========================================================= */
if (isset($_GET["actualizar"]) && $_GET["actualizar"] == "1") {

    header("Content-Type: application/json; charset=utf-8");

    echo json_encode(
        obtenerIndicadores($conexion),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/* =========================================================
   CARGA INICIAL
========================================================= */
$indicadores = obtenerIndicadores($conexion);

$totalTickets = $indicadores["total"] ?? 0;
$ticketsCerrados = $indicadores["cerrados"] ?? 0;
$porcentajeCerrados = $indicadores["porcentaje"] ?? 0;
$areaMayor = $indicadores["area"] ?? "Sin datos";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gráficas y estadísticas</title>

    <style>

        /* =====================================================
           VARIABLES
        ===================================================== */

        :root {
            --azul: #369DF7;
            --azul-medio: #075DA6;
            --azul-claro: #8EC8FA;
            --azul-muy-claro: #BADDFC;
            --azul-oscuro: #032645;
            --fondo: #E7F3FE;
            --gris: #9DA0A3;
            --blanco: #FFFFFF;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--fondo);
            color: var(--azul-oscuro);
        }

        /* =====================================================
           ENCABEZADO
        ===================================================== */

        .encabezado {
            width: 100%;
            background: linear-gradient(
                135deg,
                #369DF7 0%,
                #075DA6 100%
            );

            color: var(--blanco);

            padding: 20px 35px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 20px;

            box-shadow:
                0 5px 15px rgba(3, 38, 69, 0.18);
        }

        .encabezado-texto {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .icono-encabezado {
            width: 54px;
            height: 54px;

            flex-shrink: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(255, 255, 255, 0.16);

            border: 2px solid rgba(255, 255, 255, 0.35);

            border-radius: 13px;

            box-shadow:
                0 5px 12px rgba(3, 38, 69, 0.14);
        }

        .icono-encabezado img {
            width: 34px;
            height: 34px;

            object-fit: contain;

            display: block;
        }

        .texto-encabezado h1 {
            margin: 0;

            font-size: 24px;
            font-weight: 700;

            color: var(--blanco);
        }

        .texto-encabezado p {
            margin: 5px 0 0;

            font-size: 13px;

            color: #E7F3FE;
        }

        .boton-regresar {
            display: inline-flex;

            align-items: center;
            justify-content: center;

            gap: 7px;

            padding: 10px 17px;

            border-radius: 8px;

            background: var(--blanco);

            color: var(--azul-oscuro);

            text-decoration: none;

            font-size: 13px;
            font-weight: 600;

            border: 1px solid rgba(255,255,255,.7);

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;
        }

        .boton-regresar:hover {
            background: #E7F3FE;

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px rgba(3, 38, 69, .18);
        }

        /* =====================================================
           CONTENEDOR PRINCIPAL
        ===================================================== */

        .contenedor {
            width: 100%;

            max-width: 1400px;

            margin: 0 auto;

            padding: 25px 35px 40px;
        }

        /* =====================================================
           INDICADORES
        ===================================================== */

        .titulo-seccion {
            margin-bottom: 18px;
        }

        .titulo-seccion h2 {
            margin: 0;

            font-size: 21px;

            color: var(--azul-oscuro);
        }

        .titulo-seccion p {
            margin: 5px 0 0;

            color: #526579;

            font-size: 13px;
        }

        .contenedor-indicadores {
            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 18px;

            margin-bottom: 32px;
        }

        .indicador {
            position: relative;

            overflow: hidden;

            background: var(--blanco);

            border: 1px solid var(--azul-muy-claro);

            border-top: 4px solid var(--azul);

            border-radius: 13px;

            padding: 20px;

            min-height: 130px;

            box-shadow:
                0 4px 12px rgba(3, 38, 69, 0.08);
        }

        .indicador h3 {
            position: relative;

            z-index: 1;

            margin: 0 0 8px;

            color: var(--azul-medio);

            font-size: 13px;

            font-weight: 600;
        }

        .indicador .valor {
            position: relative;

            z-index: 1;

            color: var(--azul-oscuro);

            font-size: 28px;

            font-weight: 700;

            line-height: 1.15;
        }

        .indicador .detalle {
            position: relative;

            z-index: 1;

            margin-top: 7px;

            color: #617386;

            font-size: 12px;

            line-height: 1.4;
        }

        /* Círculo decorativo más claro */

        .indicador::after {
            content: "";

            position: absolute;

            right: -28px;
            bottom: -28px;

            width: 85px;
            height: 85px;

            background: #DCEEFF;

            border-radius: 50%;

            z-index: 0;
        }

        /* =====================================================
           SECCIÓN DE GRÁFICAS
        ===================================================== */

        .cabecera-graficas {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 18px;
        }

        .cabecera-graficas h2 {
            margin: 0;

            color: var(--azul-oscuro);

            font-size: 21px;
        }

        .cabecera-graficas p {
            margin: 5px 0 0;

            color: #526579;

            font-size: 13px;
        }

        .boton-descargar {
            display: inline-flex;

            align-items: center;
            justify-content: center;

            gap: 8px;

            padding: 10px 17px;

            border-radius: 8px;

            background: linear-gradient(
                135deg,
                #369DF7,
                #075DA6
            );

            color: var(--blanco);

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;

            box-shadow:
                0 4px 10px rgba(7, 93, 166, .18);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .boton-descargar:hover {
            transform: translateY(-1px);

            box-shadow:
                0 6px 14px rgba(7, 93, 166, .25);
        }

        /* =====================================================
           GRID DE TARJETAS
        ===================================================== */

        .contenedor-graficas {

            display: grid;

            grid-template-columns: repeat(4, minmax(0, 1fr));

            gap: 20px;

            width: 100%;
        }

        /* =====================================================
           TARJETA DE GRÁFICA
        ===================================================== */

        .tarjeta-grafica {

            position: relative;

            width: 100%;

            min-width: 0;

            min-height: 300px;

            background: var(--blanco);

            border: 1px solid var(--azul-muy-claro);

            border-top: 4px solid var(--azul);

            border-radius: 14px;

            padding: 28px 22px 80px 22px;

            overflow: hidden;

            box-shadow:
                0 4px 12px rgba(3, 38, 69, 0.10);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .tarjeta-grafica:hover {

            transform: translateY(-3px);

            box-shadow:
                0 7px 18px rgba(3, 38, 69, 0.15);
        }

        /* =====================================================
           TÍTULO DE TARJETA
        ===================================================== */

        .tarjeta-grafica h3 {

            margin: 0 0 12px 0;

            color: var(--azul-medio);

            font-size: 17px;

            line-height: 1.25;

            font-weight: 700;

            padding-right: 5px;
        }

        /* =====================================================
           DESCRIPCIÓN
        ===================================================== */

        .tarjeta-grafica p {

            margin: 0;

            color: #526579;

            font-size: 13px;

            line-height: 1.55;
        }

        /* =====================================================
           BOTÓN DE GRÁFICA
        ===================================================== */

        .tarjeta-grafica .boton-grafica {

            position: absolute;

            left: 18px;
            right: 18px;

            bottom: 18px;

            width: auto;

            min-height: 44px;

            display: flex;

            align-items: center;
            justify-content: center;

            gap: 8px;

            box-sizing: border-box;

            background: linear-gradient(
                135deg,
                #369DF7,
                #075DA6
            );

            color: var(--blanco);

            border-radius: 10px;

            text-decoration: none;

            font-size: 13px;

            font-weight: 600;

            padding: 10px 12px;

            text-align: center;

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }

        .tarjeta-grafica .boton-grafica:hover {

            transform: translateY(-2px);

            box-shadow:
                0 5px 12px rgba(7, 93, 166, 0.28);
        }

        /* =====================================================
           ICONOS DE LOS BOTONES
        ===================================================== */

        .tarjeta-grafica .boton-grafica img {

            width: 24px;

            height: 24px;

            object-fit: contain;

            flex-shrink: 0;

            display: block;
        }

        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1150px) {

            .contenedor-graficas {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .contenedor-indicadores {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 850px) {

            .contenedor {
                padding: 20px;
            }

            .contenedor-graficas {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .encabezado {
                padding: 18px 20px;
            }
        }

        @media (max-width: 650px) {

            .encabezado {
                flex-direction: column;

                align-items: flex-start;
            }

            .boton-regresar {
                align-self: flex-start;
            }

            .contenedor {
                padding: 15px;
            }

            .contenedor-indicadores {
                grid-template-columns: 1fr;
            }

            .contenedor-graficas {
                grid-template-columns: 1fr;
            }

            .cabecera-graficas {
                flex-direction: column;

                align-items: flex-start;
            }

            .boton-descargar {
                width: 100%;
            }

            .tarjeta-grafica {
                min-height: 280px;
            }
        }

    </style>

</head>

<body>

    <!-- =====================================================
         ENCABEZADO
    ====================================================== -->

    <header class="encabezado">

        <div class="encabezado-texto">

            <div class="icono-encabezado">

                <img
                    src="img/grafico.png"
                    alt="Gráficas y estadísticas"
                >

            </div>

            <div class="texto-encabezado">

                <h1>
                    Gráficas y estadísticas
                </h1>

                <p>
                    Sistema de Gestión de Solicitudes de Atención y Obtención de KPI’s
                </p>

            </div>

        </div>

        <a
            href="admin.php"
            class="boton-regresar"
        >
            ← Regresar
        </a>

    </header>


    <!-- =====================================================
         CONTENIDO
    ====================================================== -->

    <main class="contenedor">


        <!-- =================================================
             INDICADORES
        ================================================== -->

        <section>

            <div class="titulo-seccion">

                <h2>
                    Indicadores generales
                </h2>

                <p>
                    Resumen actual del comportamiento de las solicitudes.
                </p>

            </div>


            <div class="contenedor-indicadores">


                <!-- TOTAL -->

                <div class="indicador">

                    <h3>
                        Total de tickets
                    </h3>

                    <div
                        class="valor"
                        id="totalTickets"
                    >
                        <?= htmlspecialchars(
                            (string)$totalTickets,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </div>

                    <div class="detalle">
                        Solicitudes registradas en el sistema.
                    </div>

                </div>


                <!-- CERRADOS -->

                <div class="indicador">

                    <h3>
                        Tickets cerrados
                    </h3>

                    <div
                        class="valor"
                        id="ticketsCerrados"
                    >
                        <?= htmlspecialchars(
                            (string)$ticketsCerrados,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </div>

                    <div class="detalle">
                        Solicitudes que ya fueron resueltas.
                    </div>

                </div>


                <!-- PORCENTAJE -->

                <div class="indicador">

                    <h3>
                        Porcentaje de cierre
                    </h3>

                    <div
                        class="valor"
                        id="porcentajeCerrados"
                    >
                        <?= htmlspecialchars(
                            (string)$porcentajeCerrados,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>%
                    </div>

                    <div class="detalle">
                        Porcentaje de tickets cerrados.
                    </div>

                </div>


                <!-- ÁREA -->

                <div class="indicador">

                    <h3>
                        Área con más solicitudes
                    </h3>

                    <div
                        class="valor"
                        id="areaMayor"
                        style="font-size:20px;"
                    >
                        <?= htmlspecialchars(
                            $areaMayor,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </div>

                    <div class="detalle">
                        Área que registra la mayor cantidad de tickets.
                    </div>

                </div>


            </div>

        </section>


        <!-- =================================================
             CABECERA DE ESTADÍSTICAS
        ================================================== -->

        <section>

            <div class="cabecera-graficas">

                <div>

                    <h2>
                        Estadísticas del sistema
                    </h2>

                    <p>
                        Consulta diferentes indicadores mediante gráficas.
                    </p>

                </div>

                <a
                    href="exportar_graficas.php"
                    class="boton-descargar"
                >
                    📊 Descargar estadísticas
                </a>

            </div>


            <!-- =============================================
                 TARJETAS
            ============================================== -->

            <div class="contenedor-graficas">


                <!-- 1. TICKETS POR ESTADO -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets por estado
                    </h3>

                    <p>
                        Muestra la cantidad de tickets abiertos,
                        en atención y cerrados.
                    </p>

                    <a
                        href="grafica_tickets.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/ticket-estado.png"
                            alt=""
                        >

                        <span>
                            Tickets por Estado
                        </span>

                    </a>

                </div>


                <!-- 2. TICKETS POR ÁREA -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets por área
                    </h3>

                    <p>
                        Permite identificar las áreas que generan
                        una mayor cantidad de solicitudes.
                    </p>

                    <a
                        href="grafica_areas.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/alfiler.png"
                            alt=""
                        >

                        <span>
                            Tickets por Área
                        </span>

                    </a>

                </div>


                <!-- 3. TICKETS POR PROBLEMA -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets por problema
                    </h3>

                    <p>
                        Presenta los tipos de problemas registrados
                        y permite identificar los más frecuentes.
                    </p>

                    <a
                        href="grafica_problemas.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/problema.png"
                            alt=""
                        >

                        <span>
                            Tickets por Problema
                        </span>

                    </a>

                </div>


                <!-- 4. TICKETS CERRADOS POR INGENIERO -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets cerrados por ingeniero
                    </h3>

                    <p>
                        Muestra la cantidad de tickets cerrados
                        por cada ingeniero.
                    </p>

                    <a
                        href="grafica_ingenieros.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/empresario.png"
                            alt=""
                        >

                        <span>
                            Tickets por Ingeniero
                        </span>

                    </a>

                </div>


                <!-- 5. TICKETS POR MES -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets recibidos por mes
                    </h3>

                    <p>
                        Permite observar la cantidad de solicitudes
                        recibidas durante cada mes.
                    </p>

                    <a
                        href="grafica_mensual.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/calendario.png"
                            alt=""
                        >

                        <span>
                            Tickets por Mes
                        </span>

                    </a>

                </div>


                <!-- 6. TIEMPOS PROMEDIO -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tiempo promedio de respuesta y solución
                    </h3>

                    <p>
                        Compara el tiempo promedio utilizado para
                        responder y solucionar los tickets.
                    </p>

                    <a
                        href="grafica_tiempos.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/hora.png"
                            alt=""
                        >

                        <span>
                            Tiempos Promedio
                        </span>

                    </a>

                </div>


                <!-- 7. ESTADO POR MES -->

                <div class="tarjeta-grafica">

                    <h3>
                        Tickets por estado y mes
                    </h3>

                    <p>
                        Permite analizar mensualmente los tickets
                        abiertos, en atención y cerrados.
                    </p>

                    <a
                        href="grafica_estado_mes.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/mes.png"
                            alt=""
                        >

                        <span>
                            Estado por Mes
                        </span>

                    </a>

                </div>


                <!-- 8. SATISFACCIÓN POR ÁREA -->

                <div class="tarjeta-grafica">

                    <h3>
                        Satisfacción por área
                    </h3>

                    <p>
                        Muestra el porcentaje de solicitudes cerradas
                        respecto al total de tickets de cada área.
                    </p>

                    <a
                        href="grafica_satisfaccion.php"
                        class="boton-grafica"
                    >

                        <img
                            src="img/grafico.png"
                            alt=""
                        >

                        <span>
                            Porcentajes Tickets Atendidos por Área
                        </span>

                    </a>

                </div>


            </div>

        </section>

    </main>


    <!-- =====================================================
         ACTUALIZACIÓN AUTOMÁTICA DE INDICADORES
    ====================================================== -->

    <script>

        function actualizarIndicadores() {

            fetch("graficas.php?actualizar=1", {
                method: "GET",
                cache: "no-store"
            })

            .then(function(response) {

                return response.text();

            })

            .then(function(texto) {

                let datos;

                try {

                    datos = JSON.parse(texto);

                } catch (error) {

                    console.error(
                        "Respuesta no válida:",
                        texto
                    );

                    return;
                }

                if (!datos.ok) {

                    console.error(
                        datos.mensaje || "No fue posible actualizar los indicadores."
                    );

                    return;
                }


                /* Total */

                const total =
                    document.getElementById("totalTickets");

                if (total) {

                    total.textContent =
                        datos.total;
                }


                /* Cerrados */

                const cerrados =
                    document.getElementById("ticketsCerrados");

                if (cerrados) {

                    cerrados.textContent =
                        datos.cerrados;
                }


                /* Porcentaje */

                const porcentaje =
                    document.getElementById("porcentajeCerrados");

                if (porcentaje) {

                    porcentaje.textContent =
                        datos.porcentaje + "%";
                }


                /* Área */

                const area =
                    document.getElementById("areaMayor");

                if (area) {

                    area.textContent =
                        datos.area;
                }

            })

            .catch(function(error) {

                console.error(
                    "Error al actualizar indicadores:",
                    error
                );

            });

        }


        /* Actualizar cada 5 segundos */

        setInterval(
            actualizarIndicadores,
            5000
        );

    </script>

</body>

</html>