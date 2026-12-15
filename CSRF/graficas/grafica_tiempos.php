<?php

session_start();

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

ob_start();

require_once __DIR__ . "/../../includes/conexion.php";

ob_end_clean();

function convertirTiempo($segundos)
{
    if ($segundos === null) {
        return "Sin datos";
    }

    $segundos = (int)round($segundos);

    $dias = intdiv($segundos, 86400);

    $horas = intdiv($segundos % 86400, 3600);

    $minutos = intdiv($segundos % 3600, 60);

    $segundosRestantes = $segundos % 60;

    if ($dias > 0) {
        return $dias . " d " . $horas . " h " . $minutos . " min";
    }

    if ($horas > 0) {
        return $horas . " h " . $minutos . " min";
    }

    if ($minutos > 0) {
        return $minutos . " min " . $segundosRestantes . " s";
    }

    return $segundosRestantes . " segundos";
}


/* =========================================================
   OBTENER TIEMPOS
   ========================================================= */

$sql = "
    SELECT

        AVG(
            CASE
                WHEN TiempoRespuesta IS NOT NULL
                     AND TIME_TO_SEC(TiempoRespuesta) > 0
                THEN TIME_TO_SEC(TiempoRespuesta)
            END
        ) AS PromedioRespuesta,

        AVG(
            CASE
                WHEN TiempoSolucion IS NOT NULL
                     AND TIME_TO_SEC(TiempoSolucion) > 0
                THEN TIME_TO_SEC(TiempoSolucion)
            END
        ) AS PromedioSolucion,

        COUNT(
            CASE
                WHEN TiempoRespuesta IS NOT NULL
                     AND TIME_TO_SEC(TiempoRespuesta) > 0
                THEN 1
            END
        ) AS RegistrosRespuesta,

        COUNT(
            CASE
                WHEN TiempoSolucion IS NOT NULL
                     AND TIME_TO_SEC(TiempoSolucion) > 0
                THEN 1
            END
        ) AS RegistrosSolucion

    FROM tiemposticket
";

/* =========================================================
   ACTUALIZACIÓN AJAX
   ========================================================= */

function obtenerTiempos($conexion)
{
    global $sql;

    $stmt = $conexion->prepare($sql);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resultado) {
        return [
            "respuesta" => null,
            "solucion" => null,
            "respuestaFormato" => "Sin datos",
            "solucionFormato" => "Sin datos",
            "registrosRespuesta" => 0,
            "registrosSolucion" => 0
        ];
    }

    $respuesta = $resultado["PromedioRespuesta"] !== null
        ? (float)$resultado["PromedioRespuesta"]
        : null;

    $solucion = $resultado["PromedioSolucion"] !== null
        ? (float)$resultado["PromedioSolucion"]
        : null;

    return [
        "respuesta" => $respuesta,
        "solucion" => $solucion,
        "respuestaFormato" => convertirTiempo($respuesta),
        "solucionFormato" => convertirTiempo($solucion),
        "registrosRespuesta" => (int)$resultado["RegistrosRespuesta"],
        "registrosSolucion" => (int)$resultado["RegistrosSolucion"]
    ];
}


/* =========================================================
   ACTUALIZACIÓN AJAX
   ========================================================= */
if (
    isset($_GET["actualizar"]) &&
    $_GET["actualizar"] === "1"
) {

    header("Content-Type: application/json; charset=UTF-8");

    try {

        echo json_encode(
            obtenerTiempos($conexion),
            JSON_UNESCAPED_UNICODE
        );

    } catch (Throwable $e) {

        http_response_code(500);

        echo json_encode([
            "error" => "No fue posible actualizar los tiempos."
        ]);
    }

    exit;
}


/* =========================================================
   CONSULTA INICIAL
   ========================================================= */

try {

    $datos = obtenerTiempos($conexion);

} catch (Throwable $e) {

    die(
        "Error al consultar los tiempos: " .
        htmlspecialchars($e->getMessage())
    );
}


$datosJSON = json_encode(
    $datos,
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

<title>Tiempo de respuesta y solución</title>


<style>

:root {

    --azul: #369DF7;
    --azul-oscuro: #075DA6;
    --azul-suave: #BADDFC;
    --azul-profundo: #032645;
    --fondo: #E7F3FE;
    --blanco: #FFFFFF;
    --gris: #6B7280;
    --texto: #253B50;

}


* {
    box-sizing: border-box;
}


body {

    margin: 0;
    padding: 0;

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

    font-size: 24px;

    font-weight: 700;

}


.titulo-header p {

    margin: 6px 0 0;

    font-size: 14px;

    opacity: .95;

}


/* =========================================================
   USUARIO
   ========================================================= */

.usuario-header {

    text-align: right;

    font-size: 13px;

    line-height: 1.5;

    flex-shrink: 0;

}


.usuario-header strong {

    display: block;

    font-size: 14px;

    color: #FFFFFF;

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
   TITULO DE LA GRAFICA
   ========================================================= */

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


.descripcion {

    margin: 0;

    color: var(--gris);

    font-size: 14px;

    line-height: 1.6;

}


/* =========================================================
   TARJETA PRINCIPAL
   ========================================================= */

.tarjeta-principal {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-radius: 15px;

    padding: 28px;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);

}


/* =========================================================
   INDICADORES
   ========================================================= */

.indicadores {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 20px;

    margin-bottom: 25px;

}


.indicador {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-top: 4px solid var(--azul);

    border-radius: 15px;

    padding: 25px;

    text-align: center;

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

    font-size: 15px;

    font-weight: 600;

    color: var(--gris);

    margin: 0 0 15px;

}


.indicador .valor {

    font-size: 27px;

    font-weight: bold;

    color: var(--azul-oscuro);

    line-height: 1.4;

}


.indicador .detalle {

    margin-top: 10px;

    font-size: 13px;

    color: var(--gris);

}


.indicador .detalle strong {

    color: var(--azul-profundo);

}


/* =========================================================
   GRAFICA
   ========================================================= */

.tarjeta-grafica {

    background: var(--blanco);

    border: 1px solid var(--azul-suave);

    border-top: 4px solid var(--azul);

    border-radius: 15px;

    padding: 28px;

    margin-bottom: 25px;

    box-shadow:
        0 4px 14px rgba(3, 38, 69, .08);

}


.tarjeta-grafica h2 {

    color: var(--azul-profundo);

    font-size: 20px;

    margin: 0 0 8px;

}


.tarjeta-grafica > .descripcion {

    margin-bottom: 30px;

}


/* =========================================================
   FILAS
   ========================================================= */

.fila-grafica {

    margin-bottom: 35px;

}


.fila-grafica:last-of-type {

    margin-bottom: 15px;

}


.fila-encabezado {

    display: flex;

    justify-content: space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 10px;

    margin-bottom: 12px;

}


.nombre-tiempo {

    font-size: 16px;

    font-weight: bold;

    color: var(--azul-profundo);

}


.valor-tiempo {

    font-size: 15px;

    font-weight: bold;

    color: var(--azul-oscuro);

}


/* =========================================================
   BARRAS
   ========================================================= */

.barra-fondo {

    width: 100%;

    height: 28px;

    background: #EAF3FC;

    border-radius: 20px;

    overflow: hidden;

}


.barra {

    width: 0%;

    height: 100%;

    background:
        linear-gradient(
            90deg,
            #8EC8FA,
            #369DF7
        );

    border-radius: 20px;

    transition: width .5s ease;

}


.barra-solucion {

    background:
        linear-gradient(
            90deg,
            #369DF7,
            #075DA6
        );

}


/* =========================================================
   REGISTROS
   ========================================================= */

.registros {

    font-size: 12px;

    color: var(--gris);

    margin-top: 9px;

}


.registros span {

    color: var(--azul-profundo);

    font-weight: 600;

}


/* =========================================================
   ACTUALIZACION
   ========================================================= */

.actualizacion {

    text-align: center;

    color: var(--gris);

    font-size: 12px;

    margin-top: 20px;

    padding-top: 15px;

    border-top: 1px solid #E1EEF8;

}


/* =========================================================
   BOTONES
   ========================================================= */

.botones {

    display: flex;

    justify-content: flex-end;

    gap: 12px;

    flex-wrap: wrap;

    margin-top: 10px;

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

    border: none;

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


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media(max-width: 700px) {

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


    .tarjeta-principal,
    .tarjeta-grafica {

        padding: 20px;

    }


    .indicador .valor {

        font-size: 23px;

    }


    .botones {

        justify-content: stretch;

    }


    .regresar {

        width: 100%;

    }

}


@media(max-width: 450px) {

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
                src="../../assets/img/cronografo.png"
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


    <!-- =====================================================
         TARJETA PRINCIPAL
         ===================================================== -->

    <div class="tarjeta-principal">


        <!-- =================================================
             TITULO
             ================================================= -->

        <div class="titulo-grafica">


            <div class="icono-titulo">

                <img
                    src="../../assets/img/cronografo.png"
                    alt="Tiempo de respuesta y solución"
                >

            </div>


            <div class="texto-titulo">

                <h2>
                    Tiempo promedio de respuesta y solución
                </h2>

                <p class="descripcion">

                    Consulta el tiempo promedio que transcurre
                    desde la creación de una solicitud hasta su
                    primera atención y su resolución.

                </p>

            </div>


        </div>


        <!-- =================================================
             INDICADORES
             ================================================= -->

        <div class="indicadores">


            <!-- TIEMPO DE RESPUESTA -->

            <div class="indicador">

                <h3>
                    Tiempo promedio de respuesta
                </h3>

                <div
                    class="valor"
                    id="promedioRespuesta"
                >

                    <?= htmlspecialchars(
                        $datos["respuestaFormato"]
                    ) ?>

                </div>


                <div class="detalle">

                    Registros considerados:

                    <strong id="registrosRespuesta">

                        <?= $datos["registrosRespuesta"] ?>

                    </strong>

                </div>

            </div>


            <!-- TIEMPO DE SOLUCIÓN -->

            <div class="indicador">

                <h3>
                    Tiempo promedio de solución
                </h3>

                <div
                    class="valor"
                    id="promedioSolucion"
                >

                    <?= htmlspecialchars(
                        $datos["solucionFormato"]
                    ) ?>

                </div>


                <div class="detalle">

                    Registros considerados:

                    <strong id="registrosSolucion">

                        <?= $datos["registrosSolucion"] ?>

                    </strong>

                </div>

            </div>


        </div>


        <!-- =================================================
             TARJETA DE GRÁFICA
             ================================================= -->

        <div class="tarjeta-grafica">


            <h2>
                Comparación de tiempos
            </h2>


            <p class="descripcion">

                Comparación de los promedios registrados
                en la base de datos.

            </p>


            <!-- =============================================
                 TIEMPO DE RESPUESTA
                 ============================================= -->

            <div class="fila-grafica">


                <div class="fila-encabezado">

                    <span class="nombre-tiempo">

                        Tiempo de respuesta

                    </span>


                    <span
                        class="valor-tiempo"
                        id="etiquetaRespuesta"
                    >

                        <?= htmlspecialchars(
                            $datos["respuestaFormato"]
                        ) ?>

                    </span>

                </div>


                <div class="barra-fondo">

                    <div
                        class="barra"
                        id="barraRespuesta"
                    ></div>

                </div>


                <div class="registros">

                    Registros:

                    <span id="cantidadRespuesta">

                        <?= $datos["registrosRespuesta"] ?>

                    </span>

                </div>


            </div>


            <!-- =============================================
                 TIEMPO DE SOLUCIÓN
                 ============================================= -->

            <div class="fila-grafica">


                <div class="fila-encabezado">

                    <span class="nombre-tiempo">

                        Tiempo de solución

                    </span>


                    <span
                        class="valor-tiempo"
                        id="etiquetaSolucion"
                    >

                        <?= htmlspecialchars(
                            $datos["solucionFormato"]
                        ) ?>

                    </span>

                </div>


                <div class="barra-fondo">

                    <div
                        class="barra barra-solucion"
                        id="barraSolucion"
                    ></div>

                </div>


                <div class="registros">

                    Registros:

                    <span id="cantidadSolucion">

                        <?= $datos["registrosSolucion"] ?>

                    </span>

                </div>


            </div>


            <div
                class="actualizacion"
                id="actualizacion"
            >

                Información consultada desde la base de datos.

            </div>


        </div>


        <!-- =================================================
             BOTONES
             ================================================= -->

        <div class="botones">


            <a
                href="graficas.php"
                class="regresar"
            >

                ← Regresar a gráficas

            </a>


            <a
                href="../exports/exportar_grafica_tiempos.php"
                class="regresar"
            >

                Descargar gráfica en Excel

            </a>


        </div>


    </div>


</div>


<script>

let datosIniciales =
    <?= $datosJSON ?: "{}" ?>;


/* =========================================================
   DIBUJAR GRÁFICA
   ========================================================= */

function dibujarGrafica(datos)
{

    const respuesta =
        datos.respuesta;

    const solucion =
        datos.solucion;


    /* =====================================================
       ACTUALIZAR INDICADORES
       ===================================================== */

    document.getElementById(
        "promedioRespuesta"
    ).textContent =
        datos.respuestaFormato;


    document.getElementById(
        "promedioSolucion"
    ).textContent =
        datos.solucionFormato;


    document.getElementById(
        "registrosRespuesta"
    ).textContent =
        datos.registrosRespuesta;


    document.getElementById(
        "registrosSolucion"
    ).textContent =
        datos.registrosSolucion;


    /* =====================================================
       ACTUALIZAR ETIQUETAS
       ===================================================== */

    document.getElementById(
        "etiquetaRespuesta"
    ).textContent =
        datos.respuestaFormato;


    document.getElementById(
        "etiquetaSolucion"
    ).textContent =
        datos.solucionFormato;


    document.getElementById(
        "cantidadRespuesta"
    ).textContent =
        datos.registrosRespuesta;


    document.getElementById(
        "cantidadSolucion"
    ).textContent =
        datos.registrosSolucion;


    /* =====================================================
       CALCULAR ESCALA COMÚN
       ===================================================== */

    const valores = [

        respuesta || 0,

        solucion || 0

    ];


    const maximo =
        Math.max(
            ...valores,
            1
        );


    /* =====================================================
       CALCULAR PORCENTAJES
       ===================================================== */

    const porcentajeRespuesta =
        respuesta !== null
            ? (respuesta / maximo) * 100
            : 0;


    const porcentajeSolucion =
        solucion !== null
            ? (solucion / maximo) * 100
            : 0;


    /* =====================================================
       ACTUALIZAR BARRAS
       ===================================================== */

    document.getElementById(
        "barraRespuesta"
    ).style.width =
        porcentajeRespuesta + "%";


    document.getElementById(
        "barraSolucion"
    ).style.width =
        porcentajeSolucion + "%";


    /* =====================================================
       ACTUALIZACIÓN
       ===================================================== */

    document.getElementById(
        "actualizacion"
    ).textContent =
        "Última actualización: " +
        new Date().toLocaleTimeString(
            "es-MX"
        );

}


/* =========================================================
   DIBUJAR AL CARGAR
   ========================================================= */

dibujarGrafica(
    datosIniciales
);


/* =========================================================
   ACTUALIZACIÓN AUTOMÁTICA
   ========================================================= */

setInterval(async function()
{

    try {

        const respuesta =
            await fetch(
                "grafica_tiempos.php?actualizar=1",
                {
                    cache: "no-store"
                }
            );


        if (!respuesta.ok) {

            throw new Error(
                "No fue posible consultar los tiempos."
            );

        }


        const nuevosDatos =
            await respuesta.json();


        if (!nuevosDatos.error) {

            datosIniciales =
                nuevosDatos;


            dibujarGrafica(
                datosIniciales
            );

        }


    } catch (error) {

        console.error(
            "Error al actualizar la gráfica:",
            error
        );

    }

}, 5000);

</script>


</body>

</html>
