<?php

session_start();
require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

ob_start();
require_once __DIR__ . "/../../includes/conexion.php";
ob_end_clean();

date_default_timezone_set("America/Mexico_City");


/* =========================================================
   OBTENER DATOS MENSUALES
   ========================================================= */

function obtenerDatosMensuales($conexion)
{
    $inicio = new DateTime("first day of this month");
    $inicio->modify("-11 months");

    $fin = new DateTime("first day of next month");

    $fechaInicio = $inicio->format("Y-m-d");
    $fechaFin = $fin->format("Y-m-d");

    $sql = "
        SELECT
            DATE_FORMAT(FechaCreacion, '%Y-%m') AS Mes,
            COUNT(*) AS Total
        FROM tickets
        WHERE FechaCreacion >= :inicio
          AND FechaCreacion < :fin
        GROUP BY DATE_FORMAT(FechaCreacion, '%Y-%m')
        ORDER BY Mes ASC
    ";

    $consulta = $conexion->prepare($sql);

    $consulta->execute([
        ":inicio" => $fechaInicio,
        ":fin" => $fechaFin
    ]);

    $resultados = $consulta->fetchAll(PDO::FETCH_ASSOC);

    $datosBD = [];

    foreach ($resultados as $fila) {

        $datosBD[$fila["Mes"]] = (int)$fila["Total"];

    }


    $meses = [
        "01" => "Enero",
        "02" => "Febrero",
        "03" => "Marzo",
        "04" => "Abril",
        "05" => "Mayo",
        "06" => "Junio",
        "07" => "Julio",
        "08" => "Agosto",
        "09" => "Septiembre",
        "10" => "Octubre",
        "11" => "Noviembre",
        "12" => "Diciembre"
    ];


    $datos = [];

    $actual = clone $inicio;


    while ($actual < $fin) {

        $clave = $actual->format("Y-m");

        $numeroMes = $actual->format("m");

        $datos[] = [
            "mes" => $meses[$numeroMes] . " " . $actual->format("Y"),
            "total" => $datosBD[$clave] ?? 0
        ];

        $actual->modify("+1 month");
    }


    return $datos;
}


/* =========================================================
   ACTUALIZACIÓN AJAX
   ========================================================= */

if (isset($_GET["actualizar"])) {

    header("Content-Type: application/json; charset=UTF-8");

    try {

        echo json_encode(
            obtenerDatosMensuales($conexion),
            JSON_UNESCAPED_UNICODE
        );

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            "error" => "No fue posible actualizar la gráfica."
        ]);
    }

    exit;
}


/* =========================================================
   CONSULTA INICIAL
   ========================================================= */

try {

    $datosMensuales = obtenerDatosMensuales($conexion);

} catch (Throwable $e) {

    die(
        "No fue posible consultar los tickets: " .
        htmlspecialchars($e->getMessage())
    );
}


$datosJSON = json_encode(
    $datosMensuales,
    JSON_UNESCAPED_UNICODE
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Tickets recibidos por mes</title>


<style>

:root {
    --azul: #369DF7;
    --azul-oscuro: #075DA6;
    --azul-suave: #BADDFC;
    --azul-profundo: #032645;
    --fondo: #E7F3FE;
    --blanco: #FFFFFF;
    --texto: #253B50;
    --gris: #6B7280;
    --borde: #E1EEF8;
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


/* =========================================================
   ENCABEZADO PRINCIPAL
   ========================================================= */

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


/* =========================================================
   TITULO DEL ENCABEZADO
   ========================================================= */

.titulo-header {

    display: flex;

    align-items: center;

    gap: 15px;

    min-width: 0;
}


/* =========================================================
   ICONO DEL ENCABEZADO
   ========================================================= */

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
        2px solid rgba(255, 255, 255, .35);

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


/* =========================================================
   TEXTO DEL ENCABEZADO
   ========================================================= */

.texto-header {

    min-width: 0;
}


.titulo-header h1 {

    margin: 0;

    font-size: 25px;

    font-weight: 700;
}


.titulo-header p {

    margin: 5px 0 0;

    font-size: 14px;

    opacity: .95;
}


/* =========================================================
   USUARIO
   ========================================================= */

.usuario-header {

    text-align: right;

    font-size: 14px;

    line-height: 1.5;

    flex-shrink: 0;
}


.usuario-header strong {

    display: block;

    font-size: 16px;

    font-weight: 700;
}


/* =========================================================
   CONTENEDOR
   ========================================================= */

.contenedor {

    width: 92%;

    max-width: 1200px;

    margin: 35px auto 50px;
}


/* =========================================================
   TARJETA PRINCIPAL
   ========================================================= */

.tarjeta {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-radius: 15px;

    padding: 28px;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);
}


/* =========================================================
   TITULO + ICONO
   ========================================================= */

.titulo-grafica {

    display: flex;

    align-items: center;

    gap: 18px;

    padding: 0 0 24px;

    margin-bottom: 24px;

    border-bottom: 1px solid var(--borde);
}


/* =========================================================
   ICONO DE LA GRÁFICA
   ========================================================= */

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


/* =========================================================
   TEXTO DE LA GRÁFICA
   ========================================================= */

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


.descripcion {

    margin: 0;

    color: var(--gris);

    font-size: 14px;

    line-height: 1.6;
}


/* =========================================================
   RESUMEN
   ========================================================= */

.resumen {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 20px;

    margin-bottom: 25px;
}


.indicador {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-top: 4px solid var(--azul);

    border-radius: 14px;

    padding: 21px;

    min-height: 120px;

    display: flex;

    flex-direction: column;

    justify-content: center;

    text-align: center;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .06);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}


.indicador:hover {

    transform: translateY(-3px);

    box-shadow:
        0 8px 20px rgba(3, 38, 69, .12);
}


.indicador span {

    display: block;

    color: var(--gris);

    font-size: 14px;

    line-height: 1.4;
}


.indicador strong {

    display: block;

    margin-top: 9px;

    color: var(--azul-oscuro);

    font-size: 28px;

    font-weight: 700;

    line-height: 1.2;
}


/* =========================================================
   GRÁFICA
   ========================================================= */

.grafica {

    display: flex;

    align-items: flex-end;

    justify-content: space-around;

    gap: 12px;

    min-height: 320px;

    padding: 25px 10px 0;

    border-bottom: 2px solid var(--azul-suave);

    overflow-x: auto;
}


/* =========================================================
   COLUMNA
   ========================================================= */

.columna {

    min-width: 55px;

    flex: 1;

    max-width: 100px;

    height: 280px;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: flex-end;
}


/* =========================================================
   VALOR
   ========================================================= */

.valor {

    font-size: 13px;

    font-weight: 700;

    margin-bottom: 7px;

    color: var(--azul-profundo);
}


/* =========================================================
   BARRA
   ========================================================= */

.barra {

    width: 70%;

    min-height: 3px;

    background:
        linear-gradient(
            180deg,
            #369DF7,
            #075DA6
        );

    border-radius: 7px 7px 0 0;

    transition:
        height .4s ease;
}


/* =========================================================
   ETIQUETA
   ========================================================= */

.etiqueta {

    font-size: 11px;

    text-align: center;

    margin-top: 9px;

    color: var(--gris);

    min-height: 30px;

    line-height: 1.3;
}


/* =========================================================
   BOTÓN EXPORTAR
   ========================================================= */

.boton-exportar {

    display: flex;

    justify-content: center;

    align-items: center;

    width: 270px;

    height: 48px;

    margin: 25px auto 5px;

    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );

    color: #FFFFFF;

    border: none;

    border-radius: 9px;

    text-decoration: none;

    font-weight: 700;

    font-size: 14px;

    box-shadow:
        0 4px 10px rgba(7, 93, 166, .20);

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}


.boton-exportar:hover {

    background:
        linear-gradient(
            135deg,
            #075DA6,
            #369DF7
        );

    transform: translateY(-2px);

    box-shadow:
        0 7px 16px rgba(7, 93, 166, .25);
}


/* =========================================================
   ACTUALIZACIÓN
   ========================================================= */

.actualizacion {

    text-align: center;

    color: var(--gris);

    font-size: 12px;

    margin-top: 18px;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media(max-width: 700px) {

    .encabezado-principal {

        flex-direction: column;

        align-items: flex-start;

        padding: 20px 25px;
    }


    .usuario-header {

        text-align: left;
    }


    .contenedor {

        width: 94%;

        margin-top: 25px;
    }


    .resumen {

        grid-template-columns: 1fr;
    }


    .tarjeta {

        padding: 22px;
    }

}


@media(max-width: 600px) {

    .titulo-grafica {

        align-items: flex-start;

        gap: 13px;
    }


    .icono-titulo {

        width: 46px;

        height: 46px;

        min-width: 46px;

        border-radius: 10px;
    }


    .icono-titulo img {

        width: 25px;

        height: 25px;
    }


    .texto-titulo h2 {

        font-size: 20px;
    }


    .descripcion {

        font-size: 13px;
    }


    .grafica {

        justify-content: flex-start;

        padding-left: 5px;

        padding-right: 5px;
    }


    .columna {

        min-width: 65px;
    }


    .boton-exportar {

        width: 100%;
    }

}


@media(max-width: 450px) {

    body {

        font-size: 14px;
    }


    .tarjeta {

        padding: 18px;
    }


    .titulo-grafica {

        padding-bottom: 20px;

        margin-bottom: 20px;
    }


    .texto-titulo h2 {

        font-size: 19px;
    }


    .indicador strong {

        font-size: 25px;
    }


    /* ÍCONO DEL ENCABEZADO EN CELULAR */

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


<!-- =========================================================
     ENCABEZADO PRINCIPAL
     ========================================================= -->

<header class="encabezado-principal">

    <div class="titulo-header">


        <div class="icono-encabezado">

            <img
                src="../../assets/img/calendario.png"
                alt="Empresario"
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
            <?= htmlspecialchars($_SESSION["rol"]) ?>
        </strong>

        <?= htmlspecialchars($_SESSION["usuario"]) ?>

    </div>


</header>


<div class="contenedor">


    <div class="tarjeta">


        <!-- =================================================
             TITULO DE LA GRÁFICA
             ================================================= -->

        <div class="titulo-grafica">


            <div class="icono-titulo">

                <img
                    src="../../assets/img/calendario.png"
                    alt="Tickets recibidos por mes"
                >

            </div>


            <div class="texto-titulo">

                <h2>
                    Tickets recibidos por mes
                </h2>

                <p class="descripcion">
                    Cantidad de tickets registrados durante los
                    últimos 12 meses.
                </p>

            </div>


        </div>


        <!-- =================================================
             RESUMEN
             ================================================= -->

        <div class="resumen">


            <div class="indicador">

                <span>
                    Total de tickets del periodo
                </span>

                <strong id="totalPeriodo">
                    0
                </strong>

            </div>


            <div class="indicador">

                <span>
                    Mes con más solicitudes
                </span>

                <strong
                    id="mesMayor"
                    style="font-size:19px"
                >
                    Sin datos
                </strong>

            </div>


        </div>


        <!-- =================================================
             GRÁFICA
             ================================================= -->

        <div
            class="grafica"
            id="graficaMensual"
        ></div>


        <!-- =================================================
             EXPORTAR
             ================================================= -->

        <a
            href="../exports/exportar_grafica_mensual.php"
            class="boton-exportar"
        >
            Descargar Grafica en Excel
        </a>

        <a href="graficas.php" class="boton-exportar">
   Regresar a Graficas
</a>


        <!-- =================================================
             ACTUALIZACIÓN
             ================================================= -->

        <div
            class="actualizacion"
            id="actualizacion"
        >
            Grafica actualizada
        </div>


    </div>


</div>


<script>

let datos =
    <?php echo $datosJSON ?: "[]"; ?>;


/* =========================================================
   DIBUJAR GRÁFICA
   ========================================================= */

function dibujarGrafica(datos) {

    const contenedor =
        document.getElementById(
            "graficaMensual"
        );


    contenedor.innerHTML = "";


    /* =====================================================
       TOTAL DEL PERIODO
       ===================================================== */

    const total =
        datos.reduce(
            (suma, dato) =>
                suma + Number(dato.total),
            0
        );


    document.getElementById(
        "totalPeriodo"
    ).textContent = total;


    /* =====================================================
       MES CON MAYOR CANTIDAD
       ===================================================== */

    const mayor =
        datos.reduce(
            (a, b) =>
                Number(b.total) >
                Number(a.total)
                    ? b
                    : a,
            {
                mes: "Sin datos",
                total: 0
            }
        );


    document.getElementById(
        "mesMayor"
    ).textContent =
        mayor.total > 0
            ? mayor.mes
            : "Sin datos";


    /* =====================================================
       VALOR MÁXIMO
       ===================================================== */

    const maximo =
        Math.max(
            1,
            ...datos.map(
                dato =>
                    Number(dato.total)
            )
        );


    /* =====================================================
       CREAR COLUMNAS
       ===================================================== */

    datos.forEach(dato => {


        const columna =
            document.createElement(
                "div"
            );


        columna.className =
            "columna";


        /* ================================================
           VALOR
           ================================================ */

        const valor =
            document.createElement(
                "div"
            );


        valor.className =
            "valor";


        valor.textContent =
            dato.total;


        /* ================================================
           BARRA
           ================================================ */

        const barra =
            document.createElement(
                "div"
            );


        barra.className =
            "barra";


        const altura =
            dato.total > 0
                ? (
                    Number(dato.total) /
                    maximo
                ) * 220
                : 3;


        barra.style.height =
            altura + "px";


        barra.title =
            dato.mes +
            ": " +
            dato.total +
            " tickets";


        /* ================================================
           ETIQUETA
           ================================================ */

        const etiqueta =
            document.createElement(
                "div"
            );


        etiqueta.className =
            "etiqueta";


        etiqueta.textContent =
            dato.mes;


        /* ================================================
           AGREGAR ELEMENTOS
           ================================================ */

        columna.appendChild(
            valor
        );


        columna.appendChild(
            barra
        );


        columna.appendChild(
            etiqueta
        );


        contenedor.appendChild(
            columna
        );

    });


    /* =====================================================
       HORA DE ACTUALIZACIÓN
       ===================================================== */

    document.getElementById(
        "actualizacion"
    ).textContent =
        "Ultima Actualizacion: " +
        new Date().toLocaleTimeString(
            "es-MX"
        );

}


/* =========================================================
   DIBUJAR AL CARGAR
   ========================================================= */

dibujarGrafica(datos);


/* =========================================================
   ACTUALIZACIÓN AUTOMÁTICA
   ========================================================= */

setInterval(async function() {

    try {

        const respuesta =
            await fetch(
                "grafica_mensual.php?actualizar=1",
                {
                    cache: "no-store"
                }
            );


        if (!respuesta.ok) {

            throw new Error(
                "Error al consultar los datos"
            );

        }


        const nuevosDatos =
            await respuesta.json();


        if (
            Array.isArray(nuevosDatos)
        ) {

            datos =
                nuevosDatos;


            dibujarGrafica(
                datos
            );

        }


    } catch (error) {

        console.error(
            "No se pudo actualizar la gráfica:",
            error
        );

    }

}, 5000);

</script>


</body>

</html>
