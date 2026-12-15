<?php

session_start();

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

ob_start();
require_once __DIR__ . "/../../includes/conexion.php";
ob_end_clean();


/* =====================================================
   ACTUALIZACIÓN AJAX
===================================================== */

if (isset($_GET["actualizar"]) && $_GET["actualizar"] === "1") {

    $sqlAbiertos = "
        SELECT COUNT(*)
        FROM tickets
        WHERE IdEstado IN (1,3)
    ";

    $stmtAbiertos = $conexion->query($sqlAbiertos);

    $ticketsAbiertos = (int) $stmtAbiertos->fetchColumn();


    $sqlCerrados = "
        SELECT COUNT(*)
        FROM tickets
        WHERE IdEstado = 2
    ";

    $stmtCerrados = $conexion->query($sqlCerrados);

    $ticketsCerrados = (int) $stmtCerrados->fetchColumn();


    $totalTickets = $ticketsAbiertos + $ticketsCerrados;


    $porcentajeAbiertos = 0;
    $porcentajeCerrados = 0;


    if ($totalTickets > 0) {

        $porcentajeAbiertos =
            round(($ticketsAbiertos / $totalTickets) * 100, 1);

        $porcentajeCerrados =
            round(($ticketsCerrados / $totalTickets) * 100, 1);
    }


    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "abiertos" => $ticketsAbiertos,
        "cerrados" => $ticketsCerrados,
        "total" => $totalTickets,
        "porcentajeAbiertos" => $porcentajeAbiertos,
        "porcentajeCerrados" => $porcentajeCerrados
    ]);

    exit;
}


/* =====================================================
   DATOS INICIALES
===================================================== */

$sqlAbiertos = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado IN (1,3)
";

$stmtAbiertos = $conexion->query($sqlAbiertos);

$ticketsAbiertos = (int) $stmtAbiertos->fetchColumn();


$sqlCerrados = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado = 2
";

$stmtCerrados = $conexion->query($sqlCerrados);

$ticketsCerrados = (int) $stmtCerrados->fetchColumn();


$totalTickets = $ticketsAbiertos + $ticketsCerrados;


$porcentajeAbiertos = 0;
$porcentajeCerrados = 0;


if ($totalTickets > 0) {

    $porcentajeAbiertos =
        round(($ticketsAbiertos / $totalTickets) * 100, 1);

    $porcentajeCerrados =
        round(($ticketsCerrados / $totalTickets) * 100, 1);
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
        Tickets por estado
    </title>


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

            padding: 18px 40px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

            box-shadow:
                0 5px 16px
                rgba(3, 38, 69, .18);
        }


        .encabezado-texto {

            display: flex;

            align-items: center;

            gap: 15px;
        }


        /* =====================================================
           ICONO DEL ENCABEZADO
        ===================================================== */

        .icono-encabezado {

            width: 56px;

            height: 56px;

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

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .icono-encabezado:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 8px 17px
                rgba(3, 38, 69, .23);
        }


        .icono-encabezado img {

            width: 35px;

            height: 35px;

            object-fit: contain;

            display: block;
        }


        .encabezado h1 {

            margin: 0 0 5px 0;

            font-size: 26px;

            line-height: 1.2;

            font-weight: 700;
        }


        .encabezado p {

            margin: 0;

            font-size: 13px;

            line-height: 1.4;

            color: #E7F3FE;
        }


        .usuario-header {

            text-align: right;

            font-size: 13px;

            line-height: 1.4;

            color: #FFFFFF;
        }


        .usuario-header strong {

            display: block;

            font-size: 14px;

            margin-bottom: 3px;
        }


        /* =====================================================
           CONTENEDOR PRINCIPAL
        ===================================================== */

        .contenedor {

            width: 92%;

            max-width: 1200px;

            margin: 32px auto 50px;
        }


        /* =====================================================
           CABECERA DE LA PÁGINA
        ===================================================== */

        .titulo-seccion {

            background:
                linear-gradient(
                    135deg,
                    #FFFFFF 0%,
                    #F7FBFF 100%
                );

            padding: 22px 26px;

            border-radius: 15px;

            margin-bottom: 22px;

            border:
                1px solid
                #BADDFC;

            box-shadow:
                0 5px 16px
                rgba(3, 38, 69, .07);

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;
        }


        .titulo-informacion {

            display: flex;

            align-items: center;

            gap: 15px;

            min-width: 0;
        }


        /* =====================================================
           ICONO TICKETS POR ESTADO
        ===================================================== */

        .icono-titulo {

            width: 52px;

            height: 52px;

            flex-shrink: 0;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            border-radius: 13px;

            box-shadow:
                0 5px 12px
                rgba(7, 93, 166, .20);
        }


        .icono-titulo img {

            width: 31px;

            height: 31px;

            object-fit: contain;
        }


        .titulo-texto h2 {

            margin: 0 0 6px 0;

            color: #032645;

            font-size: 23px;

            font-weight: 700;
        }


        .titulo-texto p {

            margin: 0;

            color: #6B7280;

            font-size: 13px;

            line-height: 1.5;
        }


        /* =====================================================
           BOTONES SUPERIORES
        ===================================================== */

        .acciones-superiores {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 10px;

            flex-shrink: 0;
        }


        .boton-superior {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            min-height: 42px;

            padding: 10px 15px;

            border-radius: 9px;

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }


        /* =====================================================
           BOTÓN DESCARGAR
        ===================================================== */

        .boton-descargar {

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            color: #FFFFFF;

            border:
                1px solid
                #075DA6;

            box-shadow:
                0 4px 10px
                rgba(7, 93, 166, .18);
        }


        .boton-descargar:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 7px 15px
                rgba(7, 93, 166, .25);

            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #369DF7
                );
        }


        /* =====================================================
           BOTÓN REGRESAR
        ===================================================== */

        .boton-regresar {

            background: #FFFFFF;

            color: #075DA6;

            border:
                1px solid
                #BADDFC;

            box-shadow:
                0 3px 9px
                rgba(3, 38, 69, .06);
        }


        .boton-regresar:hover {

            transform:
                translateY(-2px);

            background: #E7F3FE;

            border-color: #369DF7;

            box-shadow:
                0 5px 12px
                rgba(3, 38, 69, .11);
        }


        /* =====================================================
           RESUMEN
        ===================================================== */

        .resumen {

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 18px;

            margin-bottom: 24px;
        }


        .tarjeta {

            position: relative;

            min-height: 135px;

            background: #FFFFFF;

            border:
                1px solid
                #BADDFC;

            border-top:
                4px solid
                #369DF7;

            border-radius: 14px;

            padding: 21px;

            display: flex;

            flex-direction: column;

            justify-content: space-between;

            overflow: hidden;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .tarjeta:hover {

            transform:
                translateY(-3px);

            box-shadow:
                0 8px 20px
                rgba(3, 38, 69, .13);
        }


        .tarjeta::after {

            content: "";

            position: absolute;

            width: 75px;

            height: 75px;

            right: -25px;

            bottom: -25px;

            background: #E7F3FE;

            border-radius: 50%;
        }


        .tarjeta h3 {

            position: relative;

            z-index: 1;

            margin: 0 0 10px 0;

            color: #6B7280;

            font-size: 13px;

            font-weight: 700;
        }


        .tarjeta .numero {

            position: relative;

            z-index: 1;

            font-size: 30px;

            font-weight: 700;

            color: #075DA6;

            line-height: 1.2;
        }


        /* =====================================================
           CONTENEDOR DE GRÁFICA
        ===================================================== */

        .grafica-contenedor {

            background:
                linear-gradient(
                    180deg,
                    #FFFFFF 0%,
                    #FBFDFF 100%
                );

            border:
                1px solid
                #BADDFC;

            border-radius: 16px;

            padding: 28px;

            box-shadow:
                0 5px 16px
                rgba(3, 38, 69, .08);
        }


        .encabezado-grafica {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 25px;

            padding-bottom: 17px;

            border-bottom:
                1px solid
                #E1EEF8;
        }


        .encabezado-grafica h2 {

            margin: 0;

            color: #032645;

            font-size: 20px;

            font-weight: 700;
        }


        .etiqueta-grafica {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 7px 13px;

            background: #E7F3FE;

            color: #075DA6;

            border:
                1px solid
                #BADDFC;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;

            white-space: nowrap;
        }


        /* =====================================================
           GRÁFICA DE BARRAS
        ===================================================== */

        .grafica {

            height: 400px;

            display: flex;

            align-items: flex-end;

            justify-content: center;

            gap: 100px;

            border-bottom:
                2px solid
                #BADDFC;

            padding:
                20px 50px 0;

            position: relative;
        }


        .barra-contenedor {

            height: 100%;

            width: 160px;

            display: flex;

            flex-direction: column;

            justify-content: flex-end;

            align-items: center;
        }


        .valor-barra {

            font-size: 18px;

            font-weight: 700;

            color: #032645;

            margin-bottom: 8px;
        }


        .barra {

            width: 100px;

            background:
                linear-gradient(
                    180deg,
                    #369DF7,
                    #8EC8FA
                );

            border-radius:
                10px 10px 0 0;

            min-height: 5px;

            transition:
                height .5s ease;

            box-shadow:
                0 3px 10px
                rgba(54, 157, 247, .20);
        }


        .barra.cerrados {

            background:
                linear-gradient(
                    180deg,
                    #075DA6,
                    #369DF7
                );

            box-shadow:
                0 3px 10px
                rgba(7, 93, 166, .20);
        }


        .nombre-barra {

            margin-top: 12px;

            font-size: 15px;

            font-weight: 700;

            color: #032645;
        }


        .porcentaje {

            margin-top: 5px;

            font-size: 13px;

            color: #6B7280;
        }


        /* =====================================================
           ACTUALIZACIÓN
        ===================================================== */

        .actualizacion {

            text-align: center;

            margin-top: 20px;

            color: #6B7280;

            font-size: 12px;
        }


        .indicador-actualizacion {

            display: inline-block;

            width: 8px;

            height: 8px;

            border-radius: 50%;

            background: #369DF7;

            margin-right: 6px;

            box-shadow:
                0 0 0 3px #E7F3FE;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 900px) {

            .titulo-seccion {

                flex-direction: column;

                align-items: flex-start;
            }


            .acciones-superiores {

                width: 100%;

                justify-content: flex-start;
            }


            .resumen {

                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
            }


            .grafica {

                gap: 55px;

                padding-left: 25px;

                padding-right: 25px;
            }
        }


        @media (max-width: 700px) {

            .encabezado {

                padding: 18px 20px;

                flex-direction: column;

                align-items: flex-start;
            }


            .usuario-header {

                text-align: left;
            }


            .contenedor {

                width: 94%;

                margin-top: 25px;
            }


            .titulo-seccion {

                padding: 20px;
            }


            .titulo-informacion {

                align-items: flex-start;
            }


            .acciones-superiores {

                flex-direction: column;

                width: 100%;
            }


            .boton-superior {

                width: 100%;
            }


            .resumen {

                grid-template-columns: 1fr;
            }


            .grafica-contenedor {

                padding: 20px;
            }


            .encabezado-grafica {

                flex-direction: column;

                align-items: flex-start;
            }


            .grafica {

                height: 350px;

                gap: 35px;

                padding:
                    20px 10px 0;
            }


            .barra-contenedor {

                width: 110px;
            }


            .barra {

                width: 75px;
            }
        }


        @media (max-width: 450px) {

            .encabezado h1 {

                font-size: 23px;
            }


            .icono-encabezado {

                width: 50px;

                height: 50px;
            }


            .icono-encabezado img {

                width: 31px;

                height: 31px;
            }


            .icono-titulo {

                width: 46px;

                height: 46px;
            }


            .icono-titulo img {

                width: 27px;

                height: 27px;
            }


            .titulo-texto h2 {

                font-size: 20px;
            }


            .grafica {

                gap: 20px;
            }


            .barra-contenedor {

                width: 90px;
            }


            .barra {

                width: 60px;
            }


            .valor-barra {

                font-size: 16px;
            }


            .nombre-barra {

                font-size: 13px;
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
.encabezado-texto{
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
.encabezado-texto h1{
    margin:0;
    font-size:26px;
    line-height:1.2;
    letter-spacing:.15px;
}
.encabezado-texto p{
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

    <div class="encabezado-texto">


        <!-- ICONO BOLETO -->

        <div class="icono-encabezado">

            <img
                src="../../assets/img/boleto.png"
                alt="Tickets"
            >

        </div>


        <div>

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
            <?= htmlspecialchars($_SESSION["rol"]) ?>
        </strong>

        <?= htmlspecialchars($_SESSION["usuario"]) ?>

    </div>

</header>


<!-- =====================================================
     CONTENIDO PRINCIPAL
====================================================== -->

<div class="contenedor">


    <!-- =================================================
         TÍTULO Y ACCIONES
    ================================================== -->

    <div class="titulo-seccion">


        <!-- INFORMACIÓN -->

        <div class="titulo-informacion">


            <!-- ICONO -->

            <div class="icono-titulo">

                <img
                    src="../../assets/img/boleto.png"
                    alt="Tickets por estado"
                >

            </div>


            <!-- TEXTO -->

            <div class="titulo-texto">

                <h2>
                    Tickets por estado
                </h2>

                <p>
                    Visualiza la cantidad de tickets abiertos y
                    cerrados registrados actualmente en el sistema.
                </p>

            </div>

        </div>


        <!-- =================================================
             BOTONES
        ================================================== -->

        <div class="acciones-superiores">


            <!-- DESCARGAR -->

            <a
                href="../exports/exportar_grafica_tickets.php"
                class="boton-superior boton-descargar"
            >

                <img
                    src="../../assets/img/sobresalir (1).png"
                    alt=""
                    style="
                        width:21px;
                        height:21px;
                        object-fit:contain;
                    "
                >

                Descargar gráfica

            </a>


            <!-- REGRESAR -->

            <?php

            if (
                $_SESSION["rol"] === "Ingeniero" &&
                $_SESSION["tipoAcceso"] === "KPI"
            ):

            ?>

                <a
                    href="../kpi.php"
                    class="boton-superior boton-regresar"
                >

                    ← Regresar

                </a>


            <?php elseif ($_SESSION["rol"] === "Administrador"): ?>


                <a
                    href="graficas.php"
                    class="boton-superior boton-regresar"
                >

                    <img
                        src="../../assets/img/boleto.png"
                        alt=""
                        style="
                            width:20px;
                            height:20px;
                            object-fit:contain;
                        "
                    >

                    Regresar a gráficas

                </a>


            <?php else: ?>


                <a
                    href="../ingeniero.php"
                    class="boton-superior boton-regresar"
                >

                    <img
                        src="../../assets/img/boleto.png"
                        alt=""
                        style="
                            width:20px;
                            height:20px;
                            object-fit:contain;
                        "
                    >

                    Regresar

                </a>


            <?php endif; ?>


        </div>

    </div>


    <!-- =================================================
         RESUMEN
    ================================================== -->

    <div class="resumen">


        <!-- ABIERTOS -->

        <div class="tarjeta">

            <div>

                <h3>
                    Tickets abiertos
                </h3>

                <div
                    class="numero"
                    id="ticketsAbiertos"
                >
                    <?= $ticketsAbiertos ?>
                </div>

            </div>

        </div>


        <!-- CERRADOS -->

        <div class="tarjeta">

            <div>

                <h3>
                    Tickets cerrados
                </h3>

                <div
                    class="numero"
                    id="ticketsCerrados"
                >
                    <?= $ticketsCerrados ?>
                </div>

            </div>

        </div>


        <!-- TOTAL -->

        <div class="tarjeta">

            <div>

                <h3>
                    Total de tickets
                </h3>

                <div
                    class="numero"
                    id="totalTickets"
                >
                    <?= $totalTickets ?>
                </div>

            </div>

        </div>


    </div>


    <!-- =================================================
         CONTENEDOR DE GRÁFICA
    ================================================== -->

    <div class="grafica-contenedor">


        <!-- ENCABEZADO DE LA GRÁFICA -->

        <div class="encabezado-grafica">

            <h2>
                Distribución de tickets
            </h2>

            <div class="etiqueta-grafica">

                Actualización automática

            </div>

        </div>


        <!-- =================================================
             GRÁFICA
        ================================================== -->

        <div class="grafica">


            <!-- =============================================
                 TICKETS ABIERTOS
            ============================================== -->

            <div class="barra-contenedor">

                <div
                    class="valor-barra"
                    id="valorAbiertos"
                >
                    <?= $ticketsAbiertos ?>
                </div>


                <div
                    id="barraAbiertos"
                    class="barra"
                    style="
                        height:
                        <?= $totalTickets > 0
                            ? ($ticketsAbiertos / $totalTickets) * 300
                            : 5
                        ?>px;
                    "
                ></div>


                <div class="nombre-barra">

                    Abiertos

                </div>


                <div
                    class="porcentaje"
                    id="porcentajeAbiertos"
                >
                    <?= $porcentajeAbiertos ?>%
                </div>

            </div>


            <!-- =============================================
                 TICKETS CERRADOS
            ============================================== -->

            <div class="barra-contenedor">

                <div
                    class="valor-barra"
                    id="valorCerrados"
                >
                    <?= $ticketsCerrados ?>
                </div>


                <div
                    id="barraCerrados"
                    class="barra cerrados"
                    style="
                        height:
                        <?= $totalTickets > 0
                            ? ($ticketsCerrados / $totalTickets) * 300
                            : 5
                        ?>px;
                    "
                ></div>


                <div class="nombre-barra">

                    Cerrados

                </div>


                <div
                    class="porcentaje"
                    id="porcentajeCerrados"
                >
                    <?= $porcentajeCerrados ?>%
                </div>

            </div>


        </div>


        <!-- =================================================
             ACTUALIZACIÓN
        ================================================== -->

        <div class="actualizacion">

            <span
                class="indicador-actualizacion"
            ></span>

            Actualización automática cada 5 segundos

        </div>


    </div>


</div>


<!-- =====================================================
     ACTUALIZACIÓN AUTOMÁTICA
====================================================== -->

<script>

function actualizarGrafica() {

    fetch(
        "grafica_tickets.php?actualizar=1",
        {
            method: "GET",
            cache: "no-store"
        }
    )

    .then(response => {

        if (!response.ok) {

            throw new Error(
                "Error al obtener los datos."
            );

        }

        return response.json();

    })


    .then(datos => {


        /* =========================================
           TARJETAS
        ========================================== */

        document.getElementById(
            "ticketsAbiertos"
        ).textContent =
            datos.abiertos;


        document.getElementById(
            "ticketsCerrados"
        ).textContent =
            datos.cerrados;


        document.getElementById(
            "totalTickets"
        ).textContent =
            datos.total;


        /* =========================================
           VALORES DE LAS BARRAS
        ========================================== */

        document.getElementById(
            "valorAbiertos"
        ).textContent =
            datos.abiertos;


        document.getElementById(
            "valorCerrados"
        ).textContent =
            datos.cerrados;


        /* =========================================
           PORCENTAJES
        ========================================== */

        document.getElementById(
            "porcentajeAbiertos"
        ).textContent =
            datos.porcentajeAbiertos + "%";


        document.getElementById(
            "porcentajeCerrados"
        ).textContent =
            datos.porcentajeCerrados + "%";


        /* =========================================
           ALTURA DE BARRAS
        ========================================== */

        let alturaAbiertos = 5;

        let alturaCerrados = 5;


        if (datos.total > 0) {

            alturaAbiertos =
                (datos.abiertos / datos.total) * 300;

            alturaCerrados =
                (datos.cerrados / datos.total) * 300;
        }


        document.getElementById(
            "barraAbiertos"
        ).style.height =
            alturaAbiertos + "px";


        document.getElementById(
            "barraCerrados"
        ).style.height =
            alturaCerrados + "px";

    })


    .catch(error => {

        console.error(
            "No se pudieron actualizar las gráficas:",
            error
        );

    });

}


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
