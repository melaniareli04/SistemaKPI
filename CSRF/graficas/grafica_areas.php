<?php

session_start();

ob_start();
require_once __DIR__ . "/../../includes/conexion.php";
ob_end_clean();


/* =====================================================
   VALIDACIÓN DE SESIÓN
===================================================== */

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();


/* =====================================================
   CONSULTA DE TICKETS POR ÁREA
===================================================== */

$sql = "
    SELECT
        u.Area,
        COUNT(t.IdTicket) AS TotalTickets
    FROM tickets t
    INNER JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario
    WHERE u.Area IS NOT NULL
      AND TRIM(u.Area) <> ''
    GROUP BY u.Area
    ORDER BY TotalTickets DESC
";

$stmt = $conexion->query($sql);

$areas = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================================
   TOTAL DE TICKETS POR ÁREA
===================================================== */

$totalTicketsArea = 0;

foreach ($areas as $area) {

    $totalTicketsArea +=
        (int)$area["TotalTickets"];
}


/* =====================================================
   ÁREA CON MAYOR CANTIDAD
===================================================== */

$areaMayor = "Sin datos";

$ticketsMayor = 0;


if (!empty($areas)) {

    $areaMayor =
        $areas[0]["Area"];

    $ticketsMayor =
        (int)$areas[0]["TotalTickets"];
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
        Tickets por área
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


        /* =====================================================
           INFORMACIÓN DEL TÍTULO
        ===================================================== */

        .titulo-informacion {

            display: flex;

            align-items: center;

            gap: 15px;

            min-width: 0;
        }


        /* =====================================================
           ICONO DEL TÍTULO
        ===================================================== */

        .icono-titulo {

            width: 52px;

            height: 52px;

            min-width: 52px;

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

            width: 31px !important;

            height: 31px !important;

            object-fit: contain;

            display: block;
        }


        .contenido-titulo {

            display: flex;

            flex-direction: column;

            align-items: flex-start;

            gap: 5px;
        }


        .contenido-titulo h2 {

            margin: 0;

            color: #032645;

            font-size: 23px;

            font-weight: 700;

            line-height: 1.2;
        }


        .contenido-titulo p {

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


        .boton-superior img {

            width: 21px;

            height: 21px;

            object-fit: contain;

            flex-shrink: 0;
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
                repeat(2, minmax(0, 1fr));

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

            justify-content: center;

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


        /* =====================================================
           ENCABEZADO DE GRÁFICA
        ===================================================== */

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

            min-height: 430px;

            display: flex;

            align-items: flex-end;

            justify-content: center;

            gap: 35px;

            overflow-x: auto;

            border-bottom:
                2px solid
                #BADDFC;

            padding:
                20px 30px 0;

            position: relative;
        }


        .barra-contenedor {

            min-width: 110px;

            height: 400px;

            display: flex;

            flex-direction: column;

            justify-content: flex-end;

            align-items: center;
        }


        .valor-barra {

            font-size: 16px;

            font-weight: 700;

            color: #032645;

            margin-bottom: 8px;
        }


        .barra {

            width: 70px;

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
                height .5s ease,
                transform .2s ease;

            box-shadow:
                0 3px 10px
                rgba(54, 157, 247, .20);
        }


        .barra:hover {

            transform:
                scaleX(1.05);
        }


        .nombre-barra {

            margin-top: 12px;

            font-size: 14px;

            font-weight: 700;

            text-align: center;

            color: #032645;

            max-width: 110px;

            word-wrap: break-word;

            overflow-wrap: break-word;
        }


        .porcentaje {

            margin-top: 5px;

            font-size: 12px;

            color: #6B7280;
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


            .grafica {

                gap: 28px;

                padding-left: 20px;

                padding-right: 20px;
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

                width: 100%;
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

                min-height: 380px;

                gap: 25px;

                justify-content: flex-start;

                padding:
                    20px 10px 0;
            }


            .barra-contenedor {

                min-width: 100px;
            }


            .barra {

                width: 65px;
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

                width: 20px;

                height: 31px;
            }


            .icono-titulo {

                width: 46px;

                height: 46px;

                min-width: 46px;
            }


            .icono-titulo img {

                width: 27px !important;

                height: 27px !important;
            }


            .contenido-titulo h2 {

                font-size: 20px;
            }


            .grafica {

                gap: 18px;
            }


            .barra-contenedor {

                min-width: 85px;
            }


            .barra {

                width: 55px;
            }


            .valor-barra {

                font-size: 15px;
            }


            .nombre-barra {

                font-size: 12px;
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
.texto-header{
    min-width:0;
}
.encabezado h1{
    margin:0;
    font-size:26px;
    line-height:1.2;
    letter-spacing:.15px;
}
.encabezado p{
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


        <!-- ICONO -->

        <div class="icono-encabezado">

            <img
                src="../../assets/img/alfiler.png"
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


            <!-- ICONO BOLETO -->

            <div class="icono-titulo">

                <img
                    src="../../assets/img/alfiler.png"
                    alt="Tickets por área"
                >

            </div>


            <!-- TEXTO -->

            <div class="contenido-titulo">

                <h2>
                    Tickets por área
                </h2>

                <p>
                    Visualiza la cantidad de tickets registrados
                    en cada área y permite identificar cuál presenta
                    mayor recurrencia.
                </p>

            </div>

        </div>


        <!-- =================================================
             BOTONES SUPERIORES
        ================================================== -->

        <div class="acciones-superiores">


            <!-- DESCARGAR -->

            <a
                href="../exports/exportar_grafica_areas.php"
                class="boton-superior boton-descargar"
            >

                <img
                    src="../../assets/img/sobresalir (1).png"
                    alt=""
                >

                Descargar gráfica

            </a>


            <!-- REGRESAR -->

            <a
                href="graficas.php"
                class="boton-superior boton-regresar"
            >

                ← Regresar

            </a>


        </div>

    </div>


    <!-- =================================================
         RESUMEN
    ================================================== -->

    <div class="resumen">


        <!-- ÁREA CON MAYOR RECURRENCIA -->

        <div class="tarjeta">

            <div>

                <h3>
                    Área con mayor recurrencia
                </h3>

                <div class="numero">

                    <?= htmlspecialchars(
                        $areaMayor,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            </div>

        </div>


        <!-- TICKETS DEL ÁREA -->

        <div class="tarjeta">

            <div>

                <h3>
                    Tickets del área con mayor recurrencia
                </h3>

                <div class="numero">

                    <?= $ticketsMayor ?>

                </div>

            </div>

        </div>


    </div>


    <!-- =================================================
         CONTENEDOR DE GRÁFICA
    ================================================== -->

    <div class="grafica-contenedor">


        <!-- ENCABEZADO DE GRÁFICA -->

        <div class="encabezado-grafica">

            <h2>
                Distribución de tickets por área
            </h2>

            <div class="etiqueta-grafica">

                Información actual

            </div>

        </div>


        <!-- =================================================
             GRÁFICA
        ================================================== -->

        <div class="grafica">


            <?php if (!empty($areas)): ?>


                <?php foreach ($areas as $area): ?>


                    <?php

                    $cantidad =
                        (int)$area["TotalTickets"];


                    $altura = 0;


                    if ($ticketsMayor > 0) {

                        $altura =
                            ($cantidad / $ticketsMayor) * 300;

                    }


                    $porcentaje = 0;


                    if ($totalTicketsArea > 0) {

                        $porcentaje =
                            round(
                                ($cantidad / $totalTicketsArea) * 100,
                                1
                            );
                    }

                    ?>


                    <div class="barra-contenedor">


                        <!-- VALOR -->

                        <div class="valor-barra">

                            <?= $cantidad ?>

                        </div>


                        <!-- BARRA -->

                        <div
                            class="barra"
                            style="
                                height:
                                <?= max($altura, 5) ?>px;
                            "
                        ></div>


                        <!-- NOMBRE -->

                        <div class="nombre-barra">

                            <?= htmlspecialchars(
                                $area["Area"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </div>


                        <!-- PORCENTAJE -->

                        <div class="porcentaje">

                            <?= $porcentaje ?>%

                        </div>


                    </div>


                <?php endforeach; ?>


            <?php else: ?>


                <div
                    style="
                        width:100%;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        color:#6B7280;
                        font-size:14px;
                    "
                >

                    No hay información de áreas disponible.

                </div>


            <?php endif; ?>


        </div>


    </div>


</div>


</body>

</html>
