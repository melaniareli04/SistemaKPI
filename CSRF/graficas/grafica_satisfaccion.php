<?php

session_start();

require_once __DIR__ . "/../../includes/conexion.php";


/* =========================================================
   VALIDACIÓN DE ACCESO
========================================================= */

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

/* =========================================================
   OBTENER SATISFACCIÓN POR ÁREA
========================================================= */

function obtenerSatisfaccion($conexion)
{
    $sql = "
        SELECT
            u.Area AS Area,

            COUNT(t.IdTicket) AS TotalTickets,

            SUM(
                CASE
                    WHEN t.IdEstado = 2 THEN 1
                    ELSE 0
                END
            ) AS TicketsCerrados

        FROM tickets t

        INNER JOIN usuarios u
            ON u.IdUsuario = t.IdUsuario

        WHERE
            u.Area IS NOT NULL
            AND u.Area <> ''

        GROUP BY
            u.Area

        ORDER BY
            TotalTickets DESC
    ";

    $stmt = $conexion->query($sql);

    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);


    foreach ($datos as &$fila) {

        $total =
            (int)$fila["TotalTickets"];

        $cerrados =
            (int)$fila["TicketsCerrados"];


        if ($total > 0) {

            $porcentaje =
                ($cerrados / $total) * 100;

        } else {

            $porcentaje = 0;

        }


        $fila["Porcentaje"] =
            round($porcentaje, 1);


        /* =============================================
           CLASIFICACIÓN
        ============================================= */

        if ($porcentaje > 80) {

            $fila["Clasificacion"] =
                "Excelente";

        } elseif ($porcentaje > 60) {

            $fila["Clasificacion"] =
                "Bueno";

        } else {

            $fila["Clasificacion"] =
                "Malo";
        }
    }

    unset($fila);


    return $datos;
}


/* =========================================================
   ACTUALIZACIÓN AJAX
========================================================= */

if (
    isset($_GET["actualizar"]) &&
    $_GET["actualizar"] === "1"
) {

    header(
        "Content-Type: application/json; charset=UTF-8"
    );


    try {

        $datos =
            obtenerSatisfaccion($conexion);


        echo json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE
        );


    } catch (PDOException $e) {

        http_response_code(500);


        echo json_encode([
            "error" => true,
            "mensaje" =>
                "No se pudieron obtener los datos."
        ]);
    }


    exit;
}


/* =========================================================
   CARGA INICIAL
========================================================= */

try {

    $datos =
        obtenerSatisfaccion($conexion);

} catch (PDOException $e) {

    $datos = [];
}


/* =========================================================
   DATOS PARA LA GRÁFICA
========================================================= */

$areas = [];

$porcentajes = [];

$totalSolicitudes = 0;

$totalCerrados = 0;


foreach ($datos as $fila) {

    $areas[] =
        $fila["Area"];

    $porcentajes[] =
        (float)$fila["Porcentaje"];

    $totalSolicitudes +=
        (int)$fila["TotalTickets"];

    $totalCerrados +=
        (int)$fila["TicketsCerrados"];
}


$porcentajeGeneral = 0;

if ($totalSolicitudes > 0) {

    $porcentajeGeneral =
        ($totalCerrados / $totalSolicitudes) * 100;
}


$porcentajeGeneral =
    round($porcentajeGeneral, 1);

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
        Satisfacción por área
    </title>


    <!-- =====================================================
         CHART.JS
    ====================================================== -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


    <style>

        /* =====================================================
           CONFIGURACIÓN GENERAL
        ===================================================== */

        * {
            box-sizing: border-box;
        }


        html,
        body {

            margin: 0;

            padding: 0;

            width: 100%;

            min-height: 100%;
        }


        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #E7F3FE;

            color: #032645;
        }


        /* =====================================================
           ENCABEZADO PRINCIPAL
        ===================================================== */

        .encabezado {

            width: 100%;

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            color: #FFFFFF;

            padding: 22px 40px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .16);
        }


        /* =====================================================
           CONTENIDO DEL ENCABEZADO
        ===================================================== */

        .encabezado-principal {

            display: flex;

            align-items: center;

            gap: 15px;

            min-width: 0;

            flex: 1;
        }


        .icono-encabezado {

            width: 58px;

            height: 58px;

            min-width: 58px;

            min-height: 58px;

            flex-shrink: 0;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                rgba(255, 255, 255, .16);

            border:
                2px solid
                rgba(255, 255, 255, .35);

            border-radius: 14px;

            box-shadow:
                0 5px 13px
                rgba(3, 38, 69, .16);

            overflow: hidden;
        }


        .icono-encabezado img {

            width: 36px;

            height: 36px;

            max-width: 36px;

            max-height: 36px;

            object-fit: contain;

            display: block;

            margin: 0;

            padding: 0;
        }


        .encabezado-texto {

            flex: 1;

            min-width: 0;
        }


        .encabezado-texto h1 {

            margin: 0 0 6px 0;

            font-size: 27px;

            line-height: 1.2;

            font-weight: 700;
        }


        .encabezado-texto p {

            margin: 0;

            font-size: 14px;

            opacity: .95;
        }


        /* =====================================================
           BOTÓN REGRESAR
        ===================================================== */

        .boton-regresar {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 125px;

            padding: 11px 18px;

            background: #FFFFFF;

            color: #075DA6;

            text-decoration: none;

            border-radius: 8px;

            font-size: 14px;

            font-weight: bold;

            transition:
                background .2s ease,
                transform .2s ease;

            flex: 0 0 auto;
            position: relative;
            z-index: 4;
        }


        .boton-regresar:hover {

            background: #E7F3FE;

            transform: translateY(-1px);
        }


        /* =====================================================
           CONTENEDOR PRINCIPAL
        ===================================================== */

        .contenedor {

            width: 92%;

            max-width: 1200px;

            margin: 35px auto 50px;
        }


        /* =====================================================
           ENCABEZADO DE LA GRÁFICA
        ===================================================== */

        .encabezado-grafica {

            width: 100%;

            background: #FFFFFF;

            border: 1px solid #BADDFC;

            border-radius: 15px;

            padding: 20px;

            display: flex;

            align-items: center;

            gap: 18px;

            margin-bottom: 20px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);
        }


        .icono-titulo {

            width: 52px;

            height: 52px;

            min-width: 52px;

            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #369DF7
                );

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;
        }


        .icono-titulo img {

            width: 29px;

            height: 29px;

            object-fit: contain;
        }


        .texto-titulo {

            flex: 1;

            min-width: 0;
        }


        .texto-titulo h2 {

            margin: 0 0 6px 0;

            color: #032645;

            font-size: 22px;

            font-weight: 700;
        }


        .texto-titulo p {

            margin: 0;

            color: #6B7280;

            font-size: 14px;

            line-height: 1.5;
        }


        /* =====================================================
           BOTÓN EXPORTAR
        ===================================================== */

        .boton-exportar {

            flex: 0 0 auto;

            width: auto;

            min-height: auto;

            padding: 12px 18px;

            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #369DF7
                );

            border: none;

            border-radius: 10px;

            color: #FFFFFF;

            text-decoration: none;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 9px;

            font-size: 13px;

            font-weight: 700;

            box-shadow:
                0 4px 12px
                rgba(3, 38, 69, .12);

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }


        .boton-exportar:hover {

            transform: translateY(-2px);

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            box-shadow:
                0 7px 17px
                rgba(3, 38, 69, .18);
        }


        .boton-exportar img {

            width: 20px;

            height: 20px;

            object-fit: contain;
        }


        .boton-exportar span {

            color: #FFFFFF;

            font-size: 13px;

            font-weight: 700;
        }


        /* =====================================================
           INDICADORES
        ===================================================== */

        .indicadores {

            width: 100%;

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 18px;

            margin-bottom: 20px;
        }


        .indicador {

            background: #FFFFFF;

            border: 1px solid #BADDFC;

            border-top: 4px solid #369DF7;

            border-radius: 14px;

            padding: 20px;

            min-height: 120px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .indicador:hover {

            transform: translateY(-2px);

            box-shadow:
                0 7px 18px
                rgba(3, 38, 69, .12);
        }


        .indicador-titulo {

            color: #6B7280;

            font-size: 13px;

            font-weight: 700;

            margin-bottom: 8px;
        }


        .indicador-valor {

            color: #075DA6;

            font-size: 28px;

            font-weight: 700;

            line-height: 1.1;
        }


        .indicador-descripcion {

            margin-top: 7px;

            color: #6B7280;

            font-size: 12px;

            line-height: 1.4;
        }


        /* =====================================================
           TARJETA DE GRÁFICA
        ===================================================== */

        .tarjeta-grafica {

            width: 100%;

            background: #FFFFFF;

            border: 1px solid #BADDFC;

            border-top: 4px solid #369DF7;

            border-radius: 15px;

            padding: 25px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            margin-bottom: 20px;
        }


        .titulo-grafica {

            margin: 0 0 20px 0;

            color: #032645;

            font-size: 18px;

            font-weight: 700;
        }


        /* =====================================================
           CONTENEDOR DE LA GRÁFICA
        ===================================================== */

        .contenedor-grafica {

            position: relative;

            width: 100%;

            height: 430px;
        }


        /* =====================================================
           TABLA
        ===================================================== */

        .tabla-contenedor {

            margin-top: 30px;

            overflow-x: auto;

            border: 1px solid #BADDFC;

            border-radius: 10px;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            font-size: 13px;

            min-width: 650px;
        }


        th {

            background: #075DA6;

            color: #FFFFFF;

            padding: 12px;

            text-align: left;

            font-size: 13px;

            font-weight: 700;
        }


        td {

            padding: 11px 12px;

            border-bottom: 1px solid #BADDFC;

            color: #032645;

            background: #FFFFFF;
        }


        tbody tr:last-child td {

            border-bottom: none;
        }


        tbody tr:hover td {

            background: #E7F3FE;
        }


        th:nth-child(n + 2),
        td:nth-child(n + 2) {

            text-align: center;
        }


        /* =====================================================
           CLASIFICACIONES
        ===================================================== */

        .clasificacion {

            font-weight: 700;
        }


        .excelente {

            color: #16743B;
        }


        .bueno {

            color: #075DA6;
        }


        .malo {

            color: #B42318;
        }


        /* =====================================================
           PIE
        ===================================================== */

        .pie {

            margin-top: 25px;

            text-align: center;

            color: #6B7280;

            font-size: 12px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 900px) {

            .indicadores {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }


            .contenedor-grafica {

                height: 400px;
            }
        }


        @media (max-width: 700px) {

            .encabezado {

                padding: 20px;

                flex-direction: column;

                align-items: flex-start;
            }


            .encabezado-principal {

                width: 100%;
            }


            .encabezado-texto h1 {

                font-size: 23px;
            }


            .boton-regresar {

                width: 100%;
            }


            .contenedor {

                width: 94%;

                margin-top: 25px;
            }


            .encabezado-grafica {

                align-items: flex-start;

                flex-wrap: wrap;
            }


            .texto-titulo {

                min-width: calc(100% - 70px);
            }


            .boton-exportar {

                width: 100%;

                margin-top: 4px;
            }


            .indicadores {

                grid-template-columns: 1fr;
            }


            .contenedor-grafica {

                height: 350px;
            }


            .tarjeta-grafica {

                padding: 18px;
            }
        }


        @media (max-width: 450px) {

            .icono-encabezado {

                width: 50px;

                height: 50px;

                min-width: 50px;

                min-height: 50px;

                border-radius: 12px;
            }


            .icono-encabezado img {

                width: 31px;

                height: 31px;

                max-width: 31px;

                max-height: 31px;
            }


            .encabezado-texto h1 {

                font-size: 21px;
            }


            .encabezado-texto p {

                font-size: 13px;
            }


            .encabezado-grafica {

                flex-direction: column;
            }


            .texto-titulo {

                width: 100%;

                min-width: 0;
            }


            .contenedor-grafica {

                height: 320px;
            }
        }

    /* ENCABEZADO UNIFICADO */
.encabezado{
    position:sticky;
    top:0;
    z-index:1000;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
    padding:22px 4%;
    color:#fff;
    background:linear-gradient(120deg,#032645 0%,#075DA6 48%,#369DF7 100%);
    box-shadow:0 6px 24px rgba(3,38,69,.20);
    overflow:hidden;
}
.encabezado:before{
    content:"";
    position:absolute;
    width:420px;
    height:420px;
    right:-170px;
    top:-250px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.12);
    box-shadow:0 0 0 35px rgba(255,255,255,.035),0 0 0 70px rgba(255,255,255,.025);
}
.encabezado:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:170px;
    bottom:-150px;
    border-radius:50%;
    background:rgba(255,255,255,.06);
}
.encabezado-principal{
    position:relative;
    z-index:2;
    display:flex;
    align-items:center;
    min-width:0;
}
.icono-encabezado{
    width:58px;
    height:58px;
    margin-right:16px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    border:1px solid rgba(255,255,255,.18);
    border-radius:15px;
    background:rgba(255,255,255,.12);
    box-shadow:0 8px 18px rgba(3,38,69,.20),inset 0 1px 0 rgba(255,255,255,.15);
    backdrop-filter:blur(5px);
}
.icono-encabezado img{
    width:38px;
    height:38px;
    object-fit:contain;
}
.encabezado-principal h1{
    margin:0;
    font-size:26px;
    line-height:1.2;
    letter-spacing:.15px;
}
.encabezado-principal p{
    margin:7px 0 0;
    font-size:13px;
    line-height:1.4;
    color:rgba(255,255,255,.88);
}
.usuario-header{
    position:relative;
    z-index:3;
    text-align:right;
    font-size:13px;
    line-height:1.4;
    color:#FFFFFF;
    flex-shrink:0;
}
.usuario-header strong{
    display:block;
    font-size:14px;
    margin-bottom:3px;
}
@media (max-width:700px){
    .encabezado{
        align-items:flex-start;
        flex-direction:column;
    }
    .usuario-header{
        text-align:left;
    }
}
</style>

</head>


<body>


    <!-- =====================================================
         ENCABEZADO PRINCIPAL
    ====================================================== -->

    <header class="encabezado">

        <div class="encabezado-principal">

            <div class="icono-encabezado">

                <img
                    src="../../assets/img/grafico.png"
                    alt="Administrador"
                >

            </div>


            <div class="encabezado-texto">

                <h1>
                    Satisfacción por área
                </h1>

                <p>
                    Sistema de Gestión de Solicitudes de Atención
                    y Obtención de KPI’s
                </p>

            </div>

        </div>


        <a
            href="graficas.php"
            class="boton-regresar"
        >
            ← Regresar
        </a>

    </header>


    <!-- =====================================================
         CONTENIDO PRINCIPAL
    ====================================================== -->

    <main class="contenedor">


        <!-- =================================================
             TÍTULO + EXPORTAR
        ================================================== -->

        <section class="encabezado-grafica">

            <div class="icono-titulo">

                <img
                    src="../../assets/img/grafico.png"
                    alt="Satisfacción por área"
                >

            </div>


            <div class="texto-titulo">

                <h2>
                    Satisfacción por área
                </h2>

                <p>
                    Porcentaje de tickets cerrados respecto al total
                    de solicitudes realizadas por cada área.
                </p>

            </div>


            <a
                href="../exports/exportar_grafica_satisfaccion.php"
                class="boton-exportar"
            >

                <img
                    src="../../assets/img/sobresalir.png"
                    alt="Descargar Excel"
                >

                <span>
                    Descargar Excel
                </span>

            </a>

        </section>


        <!-- =================================================
             INDICADORES
        ================================================== -->

        <section class="indicadores">


            <article class="indicador">

                <div class="indicador-titulo">
                    Total de solicitudes
                </div>

                <div
                    class="indicador-valor"
                    id="totalSolicitudes"
                >
                    <?= $totalSolicitudes ?>
                </div>

                <div class="indicador-descripcion">
                    Tickets solicitados por las diferentes áreas.
                </div>

            </article>


            <article class="indicador">

                <div class="indicador-titulo">
                    Tickets cerrados
                </div>

                <div
                    class="indicador-valor"
                    id="totalCerrados"
                >
                    <?= $totalCerrados ?>
                </div>

                <div class="indicador-descripcion">
                    Solicitudes que ya fueron finalizadas.
                </div>

            </article>


            <article class="indicador">

                <div class="indicador-titulo">
                    Satisfacción general
                </div>

                <div
                    class="indicador-valor"
                    id="porcentajeGeneral"
                >
                    <?= $porcentajeGeneral ?>%
                </div>

                <div class="indicador-descripcion">
                    Porcentaje general de solicitudes cerradas.
                </div>

            </article>


        </section>


        <!-- =================================================
             GRÁFICA Y TABLA
        ================================================== -->

        <section class="tarjeta-grafica">

            <h3 class="titulo-grafica">
                Porcentaje de satisfacción por área
            </h3>


            <div class="contenedor-grafica">

                <canvas
                    id="graficaSatisfaccion"
                ></canvas>

            </div>


            <!-- =============================================
                 TABLA
            ============================================== -->

            <div class="tabla-contenedor">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Área
                            </th>

                            <th>
                                Solicitudes
                            </th>

                            <th>
                                Cerrados
                            </th>

                            <th>
                                Satisfacción
                            </th>

                            <th>
                                Resultado
                            </th>

                        </tr>

                    </thead>


                    <tbody id="tablaSatisfaccion">

                        <?php foreach ($datos as $fila): ?>

                            <?php

                            $clase =
                                strtolower(
                                    $fila["Clasificacion"]
                                );

                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        $fila["Area"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= $fila["TotalTickets"] ?>
                                </td>

                                <td>
                                    <?= $fila["TicketsCerrados"] ?>
                                </td>

                                <td>
                                    <?= $fila["Porcentaje"] ?>%
                                </td>

                                <td
                                    class="clasificacion <?= $clase ?>"
                                >
                                    <?= $fila["Clasificacion"] ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <div class="pie">

            Sistema de Gestión de Solicitudes de Atención
            y Obtención de KPI’s

        </div>


    </main>


    <!-- =====================================================
         JAVASCRIPT
    ====================================================== -->

    <script>

        let grafica;


        /* =====================================================
           CREAR GRÁFICA
        ===================================================== */

        function crearGrafica(datos) {

            const canvas =
                document.getElementById(
                    "graficaSatisfaccion"
                );


            if (grafica) {

                grafica.destroy();

            }


            const areas =
                datos.map(function(item) {

                    return item.Area;

                });


            const porcentajes =
                datos.map(function(item) {

                    return Number(
                        item.Porcentaje
                    );

                });


            grafica = new Chart(
                canvas,
                {

                    type: "bar",

                    data: {

                        labels: areas,

                        datasets: [

                            {

                                label:
                                    "Satisfacción (%)",

                                data:
                                    porcentajes,

                                backgroundColor:
                                    "#8EC8FA",

                                borderColor:
                                    "#369DF7",

                                borderWidth: 1,

                                borderRadius: 5,

                                hoverBackgroundColor:
                                    "#369DF7"

                            }

                        ]

                    },


                    options: {

                        responsive: true,

                        maintainAspectRatio: false,


                        plugins: {

                            legend: {

                                display: false

                            },

                            tooltip: {

                                callbacks: {

                                    label:
                                        function(context) {

                                            return (
                                                " " +
                                                context.raw +
                                                "%"
                                            );

                                        }

                                }

                            }

                        },


                        scales: {

                            y: {

                                beginAtZero: true,

                                max: 100,

                                title: {

                                    display: true,

                                    text:
                                        "Porcentaje (%)",

                                    color:
                                        "#032645",

                                    font: {

                                        weight:
                                            "bold"

                                    }

                                },

                                ticks: {

                                    callback:
                                        function(value) {

                                            return (
                                                value +
                                                "%"
                                            );

                                        },

                                    color:
                                        "#6B7280"

                                },

                                grid: {

                                    display: false

                                }

                            },


                            x: {

                                title: {

                                    display: true,

                                    text: "Área",

                                    color:
                                        "#032645",

                                    font: {

                                        weight:
                                            "bold"

                                    }

                                },

                                ticks: {

                                    color:
                                        "#6B7280",

                                    maxRotation: 45,

                                    minRotation: 0,

                                    autoSkip: false

                                },

                                grid: {

                                    display: false

                                }

                            }

                        }

                    }

                }
            );
        }


        /* =====================================================
           ACTUALIZAR TABLA
        ===================================================== */

        function actualizarTabla(datos) {

            const tabla =
                document.getElementById(
                    "tablaSatisfaccion"
                );


            tabla.innerHTML = "";


            datos.forEach(function(fila) {

                let clase = "";


                if (
                    fila.Clasificacion ===
                    "Excelente"
                ) {

                    clase = "excelente";

                } else if (
                    fila.Clasificacion ===
                    "Bueno"
                ) {

                    clase = "bueno";

                } else {

                    clase = "malo";

                }


                const tr =
                    document.createElement(
                        "tr"
                    );


                tr.innerHTML = `

                    <td>
                        ${escapeHTML(fila.Area)}
                    </td>

                    <td>
                        ${fila.TotalTickets}
                    </td>

                    <td>
                        ${fila.TicketsCerrados}
                    </td>

                    <td>
                        ${fila.Porcentaje}%
                    </td>

                    <td class="clasificacion ${clase}">
                        ${fila.Clasificacion}
                    </td>

                `;


                tabla.appendChild(tr);

            });
        }


        /* =====================================================
           ESCAPAR HTML
        ====================================================== */

        function escapeHTML(texto) {

            const div =
                document.createElement(
                    "div"
                );

            div.textContent =
                texto;

            return div.innerHTML;
        }


        /* =====================================================
           ACTUALIZAR INDICADORES
        ====================================================== */

        function actualizarIndicadores(datos) {

            let total =
                0;

            let cerrados =
                0;


            datos.forEach(function(fila) {

                total +=
                    Number(
                        fila.TotalTickets
                    );

                cerrados +=
                    Number(
                        fila.TicketsCerrados
                    );

            });


            let porcentaje =
                0;


            if (total > 0) {

                porcentaje =
                    (cerrados / total) * 100;

            }


            porcentaje =
                porcentaje.toFixed(1);


            document.getElementById(
                "totalSolicitudes"
            ).textContent =
                total;


            document.getElementById(
                "totalCerrados"
            ).textContent =
                cerrados;


            document.getElementById(
                "porcentajeGeneral"
            ).textContent =
                porcentaje + "%";
        }


        /* =====================================================
           ACTUALIZACIÓN AUTOMÁTICA
        ===================================================== */

        function actualizarGrafica() {

            fetch(
                "grafica_satisfaccion.php?actualizar=1",
                {
                    method: "GET",
                    cache: "no-store"
                }
            )

            .then(function(response) {

                if (!response.ok) {

                    throw new Error(
                        "Error al obtener los datos."
                    );

                }

                return response.json();

            })

            .then(function(data) {

                if (data.error) {

                    return;

                }


                crearGrafica(data);

                actualizarTabla(data);

                actualizarIndicadores(data);

            })

            .catch(function(error) {

                console.error(
                    "No fue posible actualizar la gráfica:",
                    error
                );

            });

        }


        /* =====================================================
           CARGA INICIAL
        ===================================================== */

        const datosIniciales =
            <?= json_encode(
                $datos,
                JSON_UNESCAPED_UNICODE
            ) ?>;


        crearGrafica(
            datosIniciales
        );


        /* =====================================================
           ACTUALIZAR CADA 5 SEGUNDOS
        ===================================================== */

        setInterval(
            actualizarGrafica,
            5000
        );

    </script>


</body>

</html>
