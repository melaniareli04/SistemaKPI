<?php

session_start();

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

ob_start();
require_once __DIR__ . "/../../includes/conexion.php";
ob_end_clean();

$meses = [
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
];

try {

    $fechaInicio = new DateTime("first day of this month");
    $fechaInicio->modify("-11 months");

    $fechaFin = new DateTime("first day of next month");

    $inicioSQL = $fechaInicio->format("Y-m-d");
    $finSQL = $fechaFin->format("Y-m-d");

    $sql = "
        SELECT
            YEAR(FechaCreacion) AS Anio,
            MONTH(FechaCreacion) AS Mes,

            SUM(
                CASE
                    WHEN IdEstado = 3 THEN 1
                    ELSE 0
                END
            ) AS Abiertos,

            SUM(
                CASE
                    WHEN IdEstado = 1 THEN 1
                    ELSE 0
                END
            ) AS EnAtencion,

            SUM(
                CASE
                    WHEN IdEstado = 2 THEN 1
                    ELSE 0
                END
            ) AS Cerrados

        FROM tickets

        WHERE FechaCreacion >= :inicio
          AND FechaCreacion < :fin

        GROUP BY
            YEAR(FechaCreacion),
            MONTH(FechaCreacion)

        ORDER BY
            Anio ASC,
            Mes ASC
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":inicio" => $inicioSQL,
        ":fin" => $finSQL
    ]);

    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $datosMensuales = [];

    $periodo = clone $fechaInicio;

    for ($i = 0; $i < 12; $i++) {

        $anio = (int)$periodo->format("Y");
        $mes = (int)$periodo->format("n");

        $clave = $anio . "-" . str_pad(
            $mes,
            2,
            "0",
            STR_PAD_LEFT
        );

        $datosMensuales[$clave] = [
            "mes" => $meses[$mes] . " " . $anio,
            "abiertos" => 0,
            "atencion" => 0,
            "cerrados" => 0
        ];

        $periodo->modify("+1 month");
    }

    foreach ($resultados as $fila) {

        $clave = $fila["Anio"] . "-" . str_pad(
            $fila["Mes"],
            2,
            "0",
            STR_PAD_LEFT
        );

        if (isset($datosMensuales[$clave])) {

            $datosMensuales[$clave]["abiertos"] =
                (int)$fila["Abiertos"];

            $datosMensuales[$clave]["atencion"] =
                (int)$fila["EnAtencion"];

            $datosMensuales[$clave]["cerrados"] =
                (int)$fila["Cerrados"];
        }
    }

    $etiquetas = [];
    $abiertos = [];
    $atencion = [];
    $cerrados = [];

    foreach ($datosMensuales as $dato) {

        $etiquetas[] = $dato["mes"];

        $abiertos[] = $dato["abiertos"];

        $atencion[] = $dato["atencion"];

        $cerrados[] = $dato["cerrados"];
    }

    $totalAbiertos = array_sum($abiertos);

    $totalAtencion = array_sum($atencion);

    $totalCerrados = array_sum($cerrados);

    $totalTickets = (
        $totalAbiertos +
        $totalAtencion +
        $totalCerrados
    );

} catch (Throwable $e) {

    error_log(
        "Error en grafica_estado_mes.php: " .
        $e->getMessage()
    );

    die(
        "No fue posible obtener la información de la gráfica. " .
        "Verifica la conexión con la base de datos."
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

<title>Tickets por estado y mes - Sistema KPI</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

:root {

    --azul: #369DF7;
    --azul-oscuro: #075DA6;
    --azul-profundo: #032645;
    --azul-suave: #BADDFC;

    --fondo: #E7F3FE;
    --blanco: #FFFFFF;

    --texto: #253B50;
    --gris: #6B7280;

    --verde: #36A879;
    --naranja: #F2A541;
}

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: var(--fondo);

    color: var(--texto);
}


/* =========================
   ENCABEZADO PRINCIPAL
========================= */

.encabezado-principal {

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
        0 4px 14px rgba(3, 38, 69, .16);
}


/* =========================
   TITULO + ICONO ENCABEZADO
========================= */

.titulo-header {

    display: flex;

    align-items: center;

    gap: 15px;

    min-width: 0;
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

    background: rgba(255, 255, 255, .16);

    border: 2px solid rgba(255, 255, 255, .35);

    border-radius: 14px;

    box-shadow:
        0 5px 13px rgba(3, 38, 69, .16);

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


.texto-header {

    min-width: 0;
}


.titulo-header h1 {

    margin: 0;

    font-size: 24px;

    font-weight: 700;
}


.titulo-header p {

    margin: 6px 0 0;

    font-size: 14px;

    opacity: .95;
}


.usuario-header {

    text-align: right;

    font-size: 13px;

    line-height: 1.5;
}


.usuario-header strong {

    display: block;

    font-size: 14px;

    color: #FFFFFF;
}


/* =========================
   CONTENEDOR
========================= */

.contenedor {

    width: 92%;

    max-width: 1200px;

    margin: 35px auto 50px;
}


/* =========================
   TITULO
========================= */

.tarjeta-principal {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-radius: 15px;

    padding: 28px;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);
}


.titulo-grafica {

    display: flex;

    align-items: center;

    gap: 18px;

    padding: 0 0 24px;

    margin-bottom: 24px;

    border-bottom: 1px solid #E1EEF8;
}


.icono-titulo {

    width: 52px;

    height: 52px;

    min-width: 52px;

    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );

    border-radius: 12px;

    display: flex;

    align-items: center;

    justify-content: center;

    box-shadow:
        0 4px 10px rgba(7, 93, 166, .18);
}


.icono-titulo img {

    width: 29px;

    height: 29px;

    object-fit: contain;

    display: block;
}


.texto-titulo {

    flex: 1;

    min-width: 0;
}


.texto-titulo h2 {

    margin: 0 0 7px;

    color: var(--azul-profundo);

    font-size: 23px;

    font-weight: 700;

    line-height: 1.3;
}


.texto-titulo p {

    margin: 0;

    color: var(--gris);

    font-size: 14px;

    line-height: 1.6;
}


/* =========================
   INDICADORES
========================= */

.indicadores {

    display: grid;

    grid-template-columns: repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}


.indicador {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-top: 4px solid var(--azul);

    border-radius: 15px;

    padding: 20px;

    text-align: center;

    min-height: 120px;

    display: flex;

    flex-direction: column;

    justify-content: center;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}


.indicador:hover {

    transform: translateY(-3px);

    box-shadow:
        0 8px 20px rgba(3, 38, 69, .13);
}


.indicador h3 {

    margin: 0 0 12px;

    color: var(--gris);

    font-size: 14px;

    font-weight: 600;
}


.indicador .valor {

    font-size: 28px;

    font-weight: bold;

    color: var(--azul-oscuro);
}


.valor.abierto {

    color: var(--azul);
}


.valor.atencion {

    color: var(--naranja);
}


.valor.cerrado {

    color: var(--verde);
}


/* =========================
   CONTENEDOR DE GRAFICA
========================= */

.contenedor-grafica {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-top: 4px solid var(--azul);

    border-radius: 15px;

    padding: 28px;

    margin-bottom: 25px;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);
}


.titulo-grafica-interior {

    margin-bottom: 20px;
}


.titulo-grafica-interior h2 {

    margin: 0 0 8px;

    color: var(--azul-profundo);

    font-size: 20px;
}


.titulo-grafica-interior p {

    margin: 0;

    color: var(--gris);

    font-size: 14px;

    line-height: 1.5;
}


/* =========================
   AREA DE GRAFICA
========================= */

.area-grafica {

    position: relative;

    width: 100%;

    height: 430px;
}


/* =========================
   BOTONES
========================= */

.botones {

    display: flex;

    justify-content: flex-end;

    gap: 12px;

    flex-wrap: wrap;
}


.regresar {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 12px 20px;

    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );

    color: #FFFFFF;

    text-decoration: none;

    border-radius: 9px;

    font-weight: 700;

    font-size: 13px;

    box-shadow:
        0 4px 10px rgba(7, 93, 166, .18);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}


.regresar:hover {

    transform: translateY(-2px);

    box-shadow:
        0 7px 15px rgba(7, 93, 166, .25);
}


/* =========================
   RESPONSIVE
========================= */

@media (max-width: 900px) {

    .indicadores {

        grid-template-columns: repeat(2, 1fr);
    }
}


@media (max-width: 700px) {

    .encabezado-principal {

        flex-direction: column;

        align-items: flex-start;

        gap: 12px;

        padding: 20px;
    }


    .usuario-header {

        text-align: left;
    }


    .contenedor {

        width: 94%;

        margin-top: 25px;
    }


    .tarjeta-principal {

        padding: 20px;
    }


    .titulo-grafica {

        align-items: flex-start;
    }


    .icono-titulo {

        width: 46px;

        height: 46px;

        min-width: 46px;
    }


    .icono-titulo img {

        width: 25px;

        height: 25px;
    }


    .texto-titulo h2 {

        font-size: 20px;
    }


    .indicadores {

        grid-template-columns: 1fr;
    }


    .contenedor-grafica {

        padding: 20px;
    }


    .area-grafica {

        height: 350px;
    }


    .botones {

        justify-content: stretch;
    }


    .regresar {

        width: 100%;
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


    .titulo-header h1 {

        font-size: 21px;
    }


    .titulo-header p {

        font-size: 13px;
    }
}

/* ENCABEZADO UNIFICADO */
.encabezado-principal{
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
.encabezado-principal:before{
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
.encabezado-principal:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:170px;
    bottom:-150px;
    border-radius:50%;
    background:rgba(255,255,255,.06);
}
.titulo-header{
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
.texto-header{
    min-width:0;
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
    .encabezado-principal{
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

<header class="encabezado-principal">

    <div class="titulo-header">

        <div class="icono-encabezado">

            <img
                src="../../assets/img/mes.png"
                alt="Administrador"
            >

        </div>

        <div class="texto-header">

            <h1>
                Sistema de Gestión
            </h1>

            <p>
                Solicitudes de Atención y Obtención de KPI’s
            </p>

        </div>

    </div>


    <div class="usuario-header">

        <strong>
            Administrador
        </strong>

        <?= htmlspecialchars(
            $_SESSION["usuario"] ?? "Administrador"
        ) ?>

    </div>

</header>


<div class="contenedor">

    <div class="tarjeta-principal">


        <!-- TITULO PRINCIPAL -->

        <div class="titulo-grafica">

            <div class="icono-titulo">

                <img
                    src="../../assets/img/mes.png"
                    alt="Tickets por estado y mes"
                >

            </div>


            <div class="texto-titulo">

                <h2>
                    Tickets por estado y mes
                </h2>

                <p>

                    Analiza el comportamiento mensual de las
                    solicitudes registradas en el sistema,
                    identificando cuántas se encuentran abiertas,
                    en atención y cerradas. La información
                    corresponde a los últimos 12 meses.

                </p>

            </div>

        </div>


        <!-- INDICADORES -->

        <div class="indicadores">


            <div class="indicador">

                <h3>
                    Total de tickets
                </h3>

                <div class="valor">

                    <?= $totalTickets ?>

                </div>

            </div>


            <div class="indicador">

                <h3>
                    Tickets abiertos
                </h3>

                <div class="valor abierto">

                    <?= $totalAbiertos ?>

                </div>

            </div>


            <div class="indicador">

                <h3>
                    Tickets en atención
                </h3>

                <div class="valor atencion">

                    <?= $totalAtencion ?>

                </div>

            </div>


            <div class="indicador">

                <h3>
                    Tickets cerrados
                </h3>

                <div class="valor cerrado">

                    <?= $totalCerrados ?>

                </div>

            </div>

        </div>


        <!-- GRAFICA -->

        <div class="contenedor-grafica">

            <div class="titulo-grafica-interior">

                <h2>
                    Distribución mensual de tickets
                </h2>

                <p>

                    Cada barra representa un mes y muestra
                    la cantidad de tickets registrados en cada estado.

                </p>

            </div>


            <div class="area-grafica">

                <canvas id="graficaEstadoMes"></canvas>

            </div>

        </div>


        <!-- BOTONES -->

        <div class="botones">

            <a
                href="../exports/exportar_grafica_estado_mes.php"
                class="regresar"
            >

                Descargar gráfica en Excel

            </a>


            <a
                href="graficas.php"
                class="regresar"
            >

                ← Regresar a las gráficas

            </a>

        </div>


    </div>

</div>


<script>

const etiquetas = <?= json_encode(
    $etiquetas,
    JSON_UNESCAPED_UNICODE
) ?>;


const datosAbiertos = <?= json_encode($abiertos) ?>;

const datosAtencion = <?= json_encode($atencion) ?>;

const datosCerrados = <?= json_encode($cerrados) ?>;


const contexto = document
    .getElementById("graficaEstadoMes")
    .getContext("2d");


new Chart(contexto, {

    type: "bar",

    data: {

        labels: etiquetas,

        datasets: [

            {
                label: "Abiertos",

                data: datosAbiertos,

                backgroundColor: "#369DF7",

                borderColor: "#075DA6",

                borderWidth: 1,

                borderRadius: 4

            },

            {
                label: "En atención",

                data: datosAtencion,

                backgroundColor: "#F2A541",

                borderColor: "#D68A1F",

                borderWidth: 1,

                borderRadius: 4

            },

            {
                label: "Cerrados",

                data: datosCerrados,

                backgroundColor: "#36A879",

                borderColor: "#23845D",

                borderWidth: 1,

                borderRadius: 4

            }

        ]

    },


    options: {

        responsive: true,

        maintainAspectRatio: false,

        interaction: {

            intersect: false,

            mode: "index"

        },


        plugins: {

            legend: {

                display: true,

                position: "top",

                labels: {

                    usePointStyle: true,

                    padding: 22,

                    font: {
                        size: 13
                    }

                }

            },

            tooltip: {

                enabled: false

            }

        },


        scales: {

            x: {

                stacked: true,

                grid: {

                    display: false,

                    drawTicks: false

                },

                border: {

                    display: false

                },

                ticks: {

                    color: "#253B50",

                    font: {
                        size: 11
                    },

                    maxRotation: 45,

                    minRotation: 0

                }

            },


            y: {

                stacked: true,

                beginAtZero: true,

                grid: {

                    display: false,

                    drawTicks: false

                },

                border: {

                    display: false

                },

                ticks: {

                    precision: 0,

                    stepSize: 1,

                    color: "#6B7280"

                },

                title: {

                    display: true,

                    text: "Cantidad de tickets",

                    color: "#253B50"

                }

            }

        }

    }

});

</script>

</body>

</html>
