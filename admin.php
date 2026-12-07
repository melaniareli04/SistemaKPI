<?php

session_start();

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(
        random_bytes(32)
    );
}

$csrfToken = $_SESSION["csrf_token"];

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
ob_end_clean();

/* =========================================================
   KPI TOTAL DE TICKETS
========================================================= */

$sqlTotal = "
    SELECT COUNT(*)
    FROM tickets
";

$stmtTotal = $conexion->query($sqlTotal);

$totalTickets = (int)$stmtTotal->fetchColumn();


/* =========================================================
   KPI TICKETS ABIERTOS
========================================================= */

$sqlAbiertos = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado IN (1,3)
";

$stmtAbiertos = $conexion->query($sqlAbiertos);

$ticketsAbiertos = (int)$stmtAbiertos->fetchColumn();


/* =========================================================
   KPI TICKETS CERRADOS
========================================================= */

$sqlCerrados = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado = 2
";

$stmtCerrados = $conexion->query($sqlCerrados);

$ticketsCerrados = (int)$stmtCerrados->fetchColumn();


/* =========================================================
   KPI PROMEDIO DE TIEMPO DE SOLUCIÓN
========================================================= */

$sqlPromedio = "
    SELECT AVG(TIME_TO_SEC(TiempoSolucion))
    FROM tiemposticket
    WHERE TiempoSolucion IS NOT NULL
      AND TRIM(TiempoSolucion) <> ''
";

$stmtPromedio = $conexion->query($sqlPromedio);

$promedioSegundos = $stmtPromedio->fetchColumn();


if ($promedioSegundos !== null) {

    $promedioSegundos = (int)$promedioSegundos;

    $horas = floor($promedioSegundos / 3600);

    $minutos = floor(
        ($promedioSegundos % 3600) / 60
    );

    $segundos = $promedioSegundos % 60;

    $promedioSolucion =
        $horas . " h, " .
        $minutos . " min, " .
        $segundos . " s";

} else {

    $promedioSolucion = "Sin datos";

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

    <title>Panel de Administrador</title>


    <style>

        /* =====================================================
           VARIABLES
        ===================================================== */

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-claro: #8EC8FA;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;

            --fondo: #E7F3FE;

            --blanco: #FFFFFF;

            --texto: #253B50;
            --gris: #667788;

            --borde: #D2DFEA;

            --verde: #159A68;
            --rojo: #D94B4B;

        }


        /* =====================================================
           RESET
        ===================================================== */

        * {

            box-sizing: border-box;

            margin: 0;

            padding: 0;

        }


        /* =====================================================
           BODY
        ===================================================== */

        body {

            min-height: 100vh;

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            color: var(--texto);

            background:
                radial-gradient(
                    circle at 8% 15%,
                    rgba(142, 200, 250, .32),
                    transparent 27%
                ),
                radial-gradient(
                    circle at 92% 75%,
                    rgba(54, 157, 247, .12),
                    transparent 28%
                ),
                linear-gradient(
                    135deg,
                    #F5FBFF 0%,
                    #E7F3FE 100%
                );

            overflow-x: hidden;

        }


        /* =====================================================
           ENCABEZADO
        ===================================================== */

        header {

            position: relative;

            width: 100%;

            min-height: 84px;

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            color: white;

            padding: 0 38px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            overflow: hidden;

            box-shadow:
                0 4px 18px
                rgba(3, 38, 69, .20);

        }


        header::before {

            content: "";

            position: absolute;

            width: 310px;

            height: 310px;

            right: 80px;

            top: -225px;

            border-radius: 50%;

            border:
                1px solid
                rgba(255,255,255,.10);

            pointer-events: none;

        }


        header::after {

            content: "";

            position: absolute;

            width: 180px;

            height: 180px;

            right: -55px;

            top: -72px;

            background:
                rgba(255,255,255,.08);

            border-radius: 50%;

            pointer-events: none;

        }


        /* =====================================================
           PARTE IZQUIERDA DEL ENCABEZADO
        ===================================================== */

        .encabezado-izquierdo {

            position: relative;

            z-index: 2;

            display: flex;

            align-items: center;

            min-width: 0;

        }


        /* =====================================================
           ICONO DE ADMINISTRACIÓN
        ===================================================== */

        .icono-administracion {

            width: 56px;

            height: 56px;

            margin-right: 16px;

            border-radius: 14px;

            background:
                linear-gradient(
                    145deg,
                    rgba(255,255,255,.98),
                    rgba(231,243,254,.96)
                );

            border:
                1px solid
                rgba(255,255,255,.55);

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

            box-shadow:
                0 5px 14px
                rgba(3,38,69,.17);

            transition:
                transform .2s ease,
                box-shadow .2s ease;

        }


        .icono-administracion:hover {

            transform: translateY(-2px);

            box-shadow:
                0 8px 18px
                rgba(3,38,69,.22);

        }


        .icono-administracion img {

            width: 37px;

            height: 37px;

            object-fit: contain;

        }


        /* =====================================================
           TÍTULO DEL ENCABEZADO
        ===================================================== */

        .titulo-header {

            min-width: 0;

        }


        .titulo-header h1 {

            margin: 0;

            color: white;

            font-size: 25px;

            font-weight: 700;

            line-height: 1.15;

            letter-spacing: -.2px;

        }


        .titulo-header p {

            margin: 5px 0 0;

            color: #DCEEFF;

            font-size: 14px;

            font-weight: 500;

            line-height: 1.2;

        }


        .titulo-header p strong {

            color: #FFFFFF;

            font-weight: 700;

        }


        /* =====================================================
           USUARIO
        ===================================================== */

        .usuario-header {

            position: relative;

            z-index: 2;

            display: flex;

            align-items: center;

            gap: 18px;

        }


        /* =====================================================
           BOTÓN CERRAR SESIÓN
        ===================================================== */

        .btn-salir {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            width: 144px;

            height: 40px;

            padding: 0 16px;

            background: white;

            color: #075DA6;

            border:
                1px solid
                rgba(255,255,255,.7);

            border-radius: 10px;

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            box-shadow:
                0 4px 11px
                rgba(3, 38, 69, .16);

            transition:
                transform .2s ease,
                background .2s ease,
                box-shadow .2s ease;

        }


        .btn-salir img {

            width: 18px;

            height: 18px;

            object-fit: contain;

            flex-shrink: 0;

        }


        .btn-salir:hover {

            background: #E7F3FE;

            color: #075DA6;

            transform: translateY(-2px);

            box-shadow:
                0 7px 16px
                rgba(3, 38, 69, .22);

        }


        /* =====================================================
           CONTENEDOR PRINCIPAL
        ===================================================== */

        .contenedor {

            position: relative;

            width: 92%;

            max-width: 1200px;

            margin: 38px auto 55px;

        }


        /* =====================================================
           BIENVENIDA
        ===================================================== */

        .bienvenida {

            position: relative;

            margin-bottom: 32px;

            padding-left: 18px;

        }


        .bienvenida::before {

            content: "";

            position: absolute;

            left: 0;

            top: 4px;

            width: 4px;

            height: 62px;

            border-radius: 4px;

            background:
                linear-gradient(
                    180deg,
                    var(--azul),
                    var(--azul-oscuro)
                );

        }


        .bienvenida h2 {

            color: var(--azul-profundo);

            font-size: 30px;

            font-weight: 700;

            line-height: 1.2;

            margin-bottom: 8px;

            letter-spacing: -.3px;

        }


        .bienvenida p {

            color: var(--gris);

            font-size: 15px;

            line-height: 1.6;

            max-width: 850px;

        }


        /* =====================================================
           TÍTULOS DE SECCIÓN
        ===================================================== */

        .titulo-seccion {

            display: flex;

            align-items: center;

            gap: 10px;

            color: var(--azul-profundo);

            font-size: 21px;

            font-weight: 700;

            line-height: 1.3;

            margin-bottom: 15px;

        }


        .titulo-seccion::before {

            content: "";

            display: inline-block;

            width: 7px;

            height: 22px;

            border-radius: 5px;

            background:
                linear-gradient(
                    180deg,
                    var(--azul),
                    var(--azul-oscuro)
                );

        }


        /* =====================================================
           TARJETAS KPI
        ===================================================== */

        .kpis {

            display: grid;

            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 18px;

            margin-bottom: 38px;

        }


        .kpi {

            position: relative;

            min-width: 0;

            background:
                linear-gradient(
                    145deg,
                    #FFFFFF 0%,
                    #F9FCFF 100%
                );

            border:
                1px solid
                var(--azul-suave);

            border-top: 4px solid var(--azul);

            border-radius: 14px;

            padding: 21px;

            min-height: 128px;

            overflow: hidden;

            box-shadow:
                0 5px 16px
                rgba(3, 38, 69, .08);

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                border-color .2s ease;

        }


        .kpi::after {

            content: "";

            position: absolute;

            width: 75px;

            height: 75px;

            right: -28px;

            bottom: -28px;

            border-radius: 50%;

            background:
                rgba(54,157,247,.07);

            pointer-events: none;

        }


        .kpi:hover {

            transform: translateY(-5px);

            box-shadow:
                0 10px 25px
                rgba(3, 38, 69, .13);

            border-color: var(--azul-claro);

        }


        .kpi h3 {

            position: relative;

            z-index: 1;

            color: var(--gris);

            font-size: 14px;

            font-weight: 600;

            line-height: 1.3;

            margin-bottom: 10px;

        }


        .kpi .valor {

            position: relative;

            z-index: 1;

            color: var(--azul-oscuro);

            font-size: 30px;

            font-weight: 700;

            line-height: 1.25;

            word-break: break-word;

        }


        .kpi-tiempo .valor {

            font-size: 19px;

            line-height: 1.35;

        }


        /* =====================================================
           SECCIONES
        ===================================================== */

        .seccion {

            position: relative;

            margin-bottom: 36px;

        }


        .seccion-descripcion {

            color: var(--gris);

            font-size: 14px;

            line-height: 1.5;

            margin-top: -7px;

            margin-bottom: 19px;

            max-width: 850px;

        }


        /* =====================================================
           BOTONES / MÓDULOS
        ===================================================== */

        .botones {

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 18px;

        }


        .boton-modulo {

            position: relative;

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: space-between;

            min-width: 0;

            min-height: 225px;

            padding: 24px 22px 21px;

            background:
                linear-gradient(
                    145deg,
                    #FFFFFF 0%,
                    #F9FCFF 100%
                );

            border:
                1px solid
                var(--azul-suave);

            border-top: 4px solid var(--azul);

            border-radius: 14px;

            text-decoration: none;

            color: var(--texto);

            text-align: center;

            box-shadow:
                0 5px 16px
                rgba(3, 38, 69, .07);

            overflow: hidden;

            transition:
                transform .22s ease,
                box-shadow .22s ease,
                border-color .22s ease,
                background .22s ease;

        }


        .boton-modulo::before {

            content: "";

            position: absolute;

            width: 120px;

            height: 120px;

            top: -75px;

            right: -60px;

            border-radius: 50%;

            background:
                rgba(54,157,247,.07);

            transition:
                transform .25s ease;

        }


        .boton-modulo:hover {

            background: #FFFFFF;

            border-color: var(--azul);

            transform: translateY(-5px);

            box-shadow:
                0 11px 27px
                rgba(54, 157, 247, .16);

        }


        .boton-modulo:hover::before {

            transform: scale(1.35);

        }


        /* =====================================================
           CONTENIDO DEL MÓDULO
        ===================================================== */

        .contenido-modulo {

            position: relative;

            z-index: 1;

            width: 100%;

        }


        .boton-modulo strong {

            display: block;

            color: var(--azul-profundo);

            font-size: 15px;

            font-weight: 700;

            line-height: 1.3;

            margin-bottom: 8px;

        }


        .boton-modulo span {

            display: block;

            color: var(--gris);

            font-size: 12.5px;

            line-height: 1.5;

        }


        /* =====================================================
           ICONOS DE LOS MÓDULOS
        ===================================================== */

        .icono-modulo {

            position: relative;

            z-index: 1;

            width: 70px;

            height: 70px;

            margin-top: 18px;

            border-radius: 16px;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            display: flex;

            align-items: center;

            justify-content: center;

            border:
                3px solid
                #E7F3FE;

            box-shadow:
                0 6px 14px
                rgba(7, 93, 166, .20);

            transition:
                transform .22s ease,
                box-shadow .22s ease;

        }


        .boton-modulo:hover .icono-modulo {

            transform:
                translateY(-4px)
                scale(1.04);

            box-shadow:
                0 9px 19px
                rgba(7, 93, 166, .27);

        }


        .icono-modulo img {

            width: 40px;

            height: 40px;

            object-fit: contain;

        }


        /* =====================================================
           REPORTES Y KPI
        ===================================================== */

        .reportes-kpi .botones {

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

        }


        /* =====================================================
           ACTUALIZACIÓN
        ===================================================== */

        .actualizar {

            position: relative;

            width: 100%;

            background:
                linear-gradient(
                    135deg,
                    #FFFFFF 0%,
                    #F5FBFF 100%
                );

            border:
                1px solid
                var(--azul-suave);

            border-top: 4px solid var(--azul);

            border-radius: 14px;

            padding: 30px;

            text-align: center;

            box-shadow:
                0 5px 17px
                rgba(3, 38, 69, .07);

            overflow: hidden;

        }


        .actualizar::before {

            content: "";

            position: absolute;

            width: 150px;

            height: 150px;

            left: -85px;

            bottom: -90px;

            border-radius: 50%;

            background:
                rgba(54,157,247,.08);

        }


        .actualizar::after {

            content: "";

            position: absolute;

            width: 100px;

            height: 100px;

            right: -50px;

            top: -50px;

            border-radius: 50%;

            background:
                rgba(142,200,250,.13);

        }


        .actualizar h2 {

            position: relative;

            z-index: 1;

            color: var(--azul-profundo);

            font-size: 20px;

            line-height: 1.3;

            margin-bottom: 7px;

        }


        .actualizar > p {

            position: relative;

            z-index: 1;

            color: var(--gris);

            font-size: 14px;

            line-height: 1.5;

            margin-bottom: 19px;

        }


        /* =====================================================
           BOTÓN ACTUALIZAR
        ===================================================== */

        .boton-actualizar {

            position: relative;

            z-index: 2;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            color: white;

            border: none;

            padding: 12px 24px;

            border-radius: 10px;

            font-size: 14px;

            font-weight: 700;

            cursor: pointer;

            box-shadow:
                0 5px 12px
                rgba(54, 157, 247, .24);

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .boton-actualizar:hover {

            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #032645
                );

            transform: translateY(-2px);

            box-shadow:
                0 8px 17px
                rgba(7, 93, 166, .27);

        }


        /* =====================================================
           ESTADO DE SINCRONIZACIÓN
        ===================================================== */

        #estadoSincronizacion {

            position: relative;

            z-index: 2;

            margin-top: 15px;

            min-height: 20px;

            font-size: 12px;

            line-height: 1.4;

            color: var(--gris);

        }


        /* =====================================================
           PEQUEÑO DETALLE VISUAL PARA EL KPI
        ===================================================== */

        .kpi:nth-child(1) {

            border-top-color: #369DF7;

        }


        .kpi:nth-child(2) {

            border-top-color: #8EC8FA;

        }


        .kpi:nth-child(3) {

            border-top-color: #075DA6;

        }


        .kpi:nth-child(4) {

            border-top-color: #032645;

        }


        /* =====================================================
           TABLET
        ===================================================== */

        @media (max-width: 1050px) {

            .contenedor {

                width: 92%;

            }


            .kpis {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }


            .botones {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

            }

        }


        /* =====================================================
           TABLET PEQUEÑA
        ===================================================== */

        @media (max-width: 800px) {

            header {

                padding: 17px 4%;

            }


            .icono-administracion {

                width: 48px;

                height: 48px;

            }


            .icono-administracion img {

                width: 32px;

                height: 32px;

            }


            .titulo-header h1 {

                font-size: 21px;

            }


            .titulo-header p {

                font-size: 12px;

            }


            .usuario-header {

                gap: 10px;

            }


            .contenedor {

                width: 92%;

                margin-top: 30px;

            }

        }


        /* =====================================================
           CELULAR
        ===================================================== */

        @media (max-width: 650px) {

            header {

                height: auto;

                min-height: 84px;

                padding: 18px 5%;

                flex-direction: column;

                align-items: center;

                text-align: center;

                gap: 15px;

            }


            .encabezado-izquierdo {

                justify-content: center;

                width: 100%;

                text-align: center;

            }


            .icono-administracion {

                margin-right: 11px;

                width: 46px;

                height: 46px;

            }


            .icono-administracion img {

                width: 30px;

                height: 30px;

            }


            .titulo-header {

                text-align: left;

            }


            .usuario-header {

                justify-content: center;

                width: 100%;

            }


            .contenedor {

                width: 92%;

                margin-top: 28px;

                margin-bottom: 35px;

            }


            .bienvenida {

                margin-bottom: 25px;

            }


            .bienvenida h2 {

                font-size: 25px;

            }


            .bienvenida p {

                font-size: 14px;

            }


            .titulo-seccion {

                font-size: 20px;

            }


            .kpis {

                grid-template-columns: 1fr;

                gap: 13px;

            }


            .botones,
            .reportes-kpi .botones {

                grid-template-columns: 1fr;

                gap: 13px;

            }


            .kpi {

                min-height: 110px;

            }


            .boton-modulo {

                min-height: 205px;

            }


            .icono-modulo {

                width: 62px;

                height: 62px;

            }


            .icono-modulo img {

                width: 37px;

                height: 37px;

            }

        }


        /* =====================================================
           CELULAR PEQUEÑO
        ===================================================== */

        @media (max-width: 480px) {

            header {

                padding: 18px 20px;

            }


            .encabezado-izquierdo {

                align-items: center;

            }


            .icono-administracion {

                width: 44px;

                height: 44px;

                margin-right: 9px;

            }


            .icono-administracion img {

                width: 29px;

                height: 29px;

            }


            .titulo-header h1 {

                font-size: 19px;

            }


            .titulo-header p {

                font-size: 12px;

            }


            .btn-salir {

                width: 140px;

                height: 36px;

            }


            .contenedor {

                width: 94%;

            }


            .bienvenida h2 {

                font-size: 23px;

            }


            .bienvenida p {

                font-size: 13px;

            }


            .kpi {

                padding: 19px;

            }


            .kpi .valor {

                font-size: 27px;

            }


            .kpi-tiempo .valor {

                font-size: 18px;

            }


            .boton-modulo {

                padding: 19px;

            }


            .icono-modulo {

                width: 58px;

                height: 58px;

            }


            .icono-modulo img {

                width: 35px;

                height: 35px;

            }


            .actualizar {

                padding: 21px 17px;

            }


            .boton-actualizar {

                width: 100%;

            }

        }

    </style>

</head>


<body>


<!-- =========================================================
     ENCABEZADO
========================================================= -->

<header>

    <div class="encabezado-izquierdo">


        <!-- ICONO DE ADMINISTRACIÓN -->

        <div class="icono-administracion">

            <img
                src="img/administracion.png"
                alt="Administración"
            >

        </div>


        <!-- TÍTULO -->

        <div class="titulo-header">

            <h1>
                Gestión de Solicitudes
            </h1>

            <p>
                Administrador:
                <strong>
                    <?= htmlspecialchars($_SESSION["usuario"]) ?>
                </strong>
            </p>

        </div>

    </div>


    <!-- BOTÓN DE SALIR -->

    <div class="usuario-header">

        <a
            href="logout.php"
            class="btn-salir"
        >

            <img
                src="img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar Sesión

        </a>

    </div>

</header>


<!-- =========================================================
     CONTENIDO
========================================================= -->

<div class="contenedor">


    <!-- =====================================================
         BIENVENIDA
    ====================================================== -->

    <div class="bienvenida">

        <h2>
            Panel de Administrador
        </h2>

        <p>
            Administra la información del sistema,
            consulta los tickets y visualiza los indicadores
            principales.
        </p>

    </div>


    <!-- =====================================================
         INDICADORES KPI
    ====================================================== -->

    <h2 class="titulo-seccion">
        Indicadores principales
    </h2>


    <div class="kpis">


        <div class="kpi">

            <h3>
                Total de tickets
            </h3>

            <div class="valor">
                <?= $totalTickets ?>
            </div>

        </div>


        <div class="kpi">

            <h3>
                Tickets abiertos
            </h3>

            <div class="valor">
                <?= $ticketsAbiertos ?>
            </div>

        </div>


        <div class="kpi">

            <h3>
                Tickets cerrados
            </h3>

            <div class="valor">
                <?= $ticketsCerrados ?>
            </div>

        </div>


        <div class="kpi kpi-tiempo">

            <h3>
                Promedio de solución
            </h3>

            <div class="valor">
                <?= htmlspecialchars($promedioSolucion) ?>
            </div>

        </div>


    </div>


    <!-- =====================================================
         GESTIÓN DEL SISTEMA
    ====================================================== -->

    <div class="seccion">

        <h2 class="titulo-seccion">
            Gestión del sistema
        </h2>

        <p class="seccion-descripcion">
            Accede a las diferentes funciones administrativas
            del sistema.
        </p>


        <div class="botones">


            <!-- GESTIÓN DE INGENIEROS -->

            <a
                href="gestion_ingenieros.php"
                class="boton-modulo"
            >

                <div class="contenido-modulo">

                    <strong>
                        Gestión de ingenieros
                    </strong>

                    <span>
                        Consulta y administra los ingenieros
                        registrados en el sistema.
                    </span>

                </div>


                <div class="icono-modulo">

                    <img
                        src="img/empresario.png"
                        alt="Gestión de ingenieros"
                    >

                </div>

            </a>


            <!-- GESTIÓN DE CUENTAS -->

            <a
                href="gestion_cuentas.php"
                class="boton-modulo"
            >

                <div class="contenido-modulo">

                    <strong>
                        Gestión de cuentas
                    </strong>

                    <span>
                        Administra las cuentas y accesos
                        de los usuarios del sistema.
                    </span>

                </div>


                <div class="icono-modulo">

                    <img
                        src="img/gestion-de-cuentas.png"
                        alt="Gestión de cuentas"
                    >

                </div>

            </a>


            <!-- CONSULTA DE TICKETS -->

            <a
                href="consulta_tickets.php"
                class="boton-modulo"
            >

                <div class="contenido-modulo">

                    <strong>
                        Consulta de tickets
                    </strong>

                    <span>
                        Consulta la información y estado
                        de las solicitudes registradas.
                    </span>

                </div>


                <div class="icono-modulo">

                    <img
                        src="img/boleto.png"
                        alt="Consulta de tickets"
                    >

                </div>

            </a>


        </div>

    </div>


    <!-- =====================================================
         REPORTES Y KPI
    ====================================================== -->

    <div class="seccion reportes-kpi">

        <h2 class="titulo-seccion">
            Reportes y KPI
        </h2>

        <p class="seccion-descripcion">
            Consulta los reportes y las representaciones
            gráficas de los indicadores del sistema.
        </p>


        <div class="botones">


            <!-- REPORTES -->

            <a
                href="reportes.php"
                class="boton-modulo"
            >

                <div class="contenido-modulo">

                    <strong>
                        Reportes
                    </strong>

                    <span>
                        Consulta información detallada de
                        los tickets y el rendimiento de los
                        ingenieros.
                    </span>

                </div>


                <div class="icono-modulo">

                    <img
                        src="img/reporte.png"
                        alt="Reportes"
                    >

                </div>

            </a>


            <!-- GRÁFICAS / KPI -->

            <a
                href="graficas.php"
                class="boton-modulo"
            >

                <div class="contenido-modulo">

                    <strong>
                        Gráficas y KPI
                    </strong>

                    <span>
                        Visualiza los indicadores del sistema
                        mediante gráficas y estadísticas.
                    </span>

                </div>


                <div class="icono-modulo">

                    <img
                        src="img/grafico.png"
                        alt="Gráficas y KPI"
                    >

                </div>

            </a>


        </div>

    </div>


    <!-- =====================================================
         ACTUALIZACIÓN DE INFORMACIÓN
    ====================================================== -->

    <div class="actualizar">

        <h2>
            Actualización de información
        </h2>

        <p>
            Actualiza los registros provenientes
            de Google Sheets.
        </p>


        <form
            action="importar.php"
            method="POST"
        >
        <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken)
        ?>"
>

            <button
                type="submit"
                class="boton-actualizar"
            >

                ↻ &nbsp; Actualizar registros

            </button>

        </form>


        <div id="estadoSincronizacion">

            Verificando actualización automática...

        </div>

    </div>


</div>

<!-- =========================================================
     SINCRONIZACIÓN AUTOMÁTICA
========================================================= -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    const estado =
        document.getElementById(
            "estadoSincronizacion"
        );


    /* ---------------------------------------------------------
       Mensaje inicial
    --------------------------------------------------------- */

    estado.textContent =
        "Verificando actualización automática...";


    estado.style.color =
        "#667788";


    /* ---------------------------------------------------------
       Solicitud a importar.php
    --------------------------------------------------------- */

    fetch("importar.php?automatico=1", {

        method: "GET",

        cache: "no-store",

        headers: {

            "Accept": "application/json"

        }

    })


    /* ---------------------------------------------------------
       Primero obtenemos la respuesta como texto
    --------------------------------------------------------- */

    .then(function (respuesta) {

        if (!respuesta.ok) {

            throw new Error(
                "Error HTTP " + respuesta.status
            );

        }

        return respuesta.text();

    })


    /* ---------------------------------------------------------
       Procesamos la respuesta
    --------------------------------------------------------- */

    .then(function (texto) {

        let datos;


        try {

            datos = JSON.parse(texto);

        } catch (error) {

            console.error(
                "Respuesta recibida de importar.php:",
                texto
            );


            throw new Error(
                "importar.php no devolvió una respuesta JSON válida."
            );

        }


        /* -----------------------------------------------------
           Actualización correcta
        ----------------------------------------------------- */

        if (datos.ok === true) {

            estado.textContent =
                datos.mensaje ||
                "Información sincronizada automáticamente.";

            estado.style.color =
                "#075DA6";

        }


        /* -----------------------------------------------------
           El archivo respondió pero indicó error
        ----------------------------------------------------- */

        else {

            estado.textContent =
                datos.mensaje ||
                "No se pudo realizar la actualización automática.";

            estado.style.color =
                "#D32F2F";

        }

    })


    /* ---------------------------------------------------------
       Error
    --------------------------------------------------------- */

    .catch(function (error) {

        console.error(
            "Error de sincronización:",
            error
        );


        estado.textContent =
            "No fue posible realizar la actualización automática.";

        estado.style.color =
            "#D32F2F";

    });

});

</script>


</body>

</html>
