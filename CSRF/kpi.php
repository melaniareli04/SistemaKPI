<?php

session_start();
require_once __DIR__ . "/../includes/auth.php";

requerirKPI();

ob_start();
require_once __DIR__ . "/../includes/conexion.php";
ob_end_clean();


// FUNCIONES

function formatoTiempo($segundos)
{
    if ($segundos === null || $segundos === '') {
        return "Sin datos";
    }

    $segundos = (int)$segundos;

    $dias = floor($segundos / 86400);
    $segundos = $segundos % 86400;

    $horas = floor($segundos / 3600);
    $segundos = $segundos % 3600;

    $minutos = floor($segundos / 60);
    $segundos = $segundos % 60;

    $resultado = "";

    if ($dias > 0) {
        $resultado .= $dias . " día";

        if ($dias != 1) {
            $resultado .= "s";
        }

        $resultado .= " ";
    }

    if ($horas > 0) {
        $resultado .= $horas . " h ";
    }

    if ($minutos > 0) {
        $resultado .= $minutos . " min ";
    }

    if ($segundos > 0) {
        $resultado .= $segundos . " s";
    }

    if ($resultado === "") {
        $resultado = "0 s";
    }

    return trim($resultado);
}


function formatoTiempoSolucion($segundos)
{
    if ($segundos === null || $segundos === '') {
        return "Sin datos";
    }

    $segundos = (int)$segundos;

    $dias = floor($segundos / 86400);
    $segundos = $segundos % 86400;

    $horas = floor($segundos / 3600);
    $segundos = $segundos % 3600;

    $minutos = floor($segundos / 60);

    $resultado = "";

    if ($dias > 0) {
        $resultado .= $dias . " día";

        if ($dias != 1) {
            $resultado .= "s";
        }

        $resultado .= " ";
    }

    if ($horas > 0) {
        $resultado .= $horas . " h ";
    }

    if ($minutos > 0) {
        $resultado .= $minutos . " min";
    }

    if ($resultado === "") {
        $resultado = "0 min";
    }

    return trim($resultado);
}


function calcularDuracionHistorial($inicio, $fin)
{
    if (!$inicio) {
        return 0;
    }

    if (!$fin) {
        $fin = date("Y-m-d H:i:s");
    }

    $inicio = strtotime($inicio);
    $fin = strtotime($fin);

    if (!$inicio || !$fin) {
        return 0;
    }

    return max(0, $fin - $inicio);
}

// RESUMEN GENERAL 

$stmt = $conexion->query("
    SELECT COUNT(*) AS total
    FROM tickets
");

$totalTickets = (int)$stmt->fetch(PDO::FETCH_ASSOC)["total"];


$stmt = $conexion->query("
    SELECT COUNT(*) AS total
    FROM tickets
    WHERE IdEstado IN (1,3)
");

$ticketsAbiertos = (int)$stmt->fetch(PDO::FETCH_ASSOC)["total"];


$stmt = $conexion->query("
    SELECT COUNT(*) AS total
    FROM tickets
    WHERE IdEstado = 2
");

$ticketsCerrados = (int)$stmt->fetch(PDO::FETCH_ASSOC)["total"];


// TIEMPO PROMEDIO DE RESPUETA 

$stmt = $conexion->query("
    SELECT AVG(
        TIME_TO_SEC(TiempoRespuesta)
    ) AS promedio
    FROM tiemposticket
    WHERE TiempoRespuesta IS NOT NULL
    AND TRIM(TiempoRespuesta) <> ''
");

$promedioRespuesta =
    $stmt->fetch(PDO::FETCH_ASSOC)["promedio"];


// TIEMPO PORMEDIO DE SOLUCION 

$stmt = $conexion->query("
    SELECT AVG(
        TIME_TO_SEC(TiempoSolucion)
    ) AS promedio
    FROM tiemposticket
    WHERE TiempoSolucion IS NOT NULL
    AND TRIM(TiempoSolucion) <> ''
");

$promedioSolucion =
    $stmt->fetch(PDO::FETCH_ASSOC)["promedio"];


// TIEMPO PROMEDIO DE ESPERA 

$stmt = $conexion->query("
    SELECT AVG(
        TIME_TO_SEC(TiempoEspera)
    ) AS promedio
    FROM tiemposticket
    WHERE TiempoEspera IS NOT NULL
    AND TRIM(TiempoEspera) <> ''
");

$promedioEspera =
    $stmt->fetch(PDO::FETCH_ASSOC)["promedio"];


// OBTENER AL INGENIERO ENCARGADO DE KPI

$stmt = $conexion->query("
    SELECT DISTINCT
        ca.IdIngeniero
    FROM cuentas_acceso ca
    WHERE ca.Rol = 'Ingeniero'
      AND ca.TipoAcceso = 'KPI'
      AND ca.IdIngeniero IS NOT NULL
    LIMIT 1
");

$ingenieroKPI = $stmt->fetch(PDO::FETCH_ASSOC);

$idIngenieroKPI = null;

if ($ingenieroKPI) {
    $idIngenieroKPI = (int)$ingenieroKPI["IdIngeniero"];
}

// KPI POR INGENIERO 

$stmt = $conexion->prepare("
    SELECT
        i.IdIngeniero,
        i.Nombre,

        AVG(
            CASE
                WHEN t.IdIngeniero = i.IdIngeniero
                     AND t.IdEstado = 2
                THEN TIME_TO_SEC(tt.TiempoSolucion)

                ELSE NULL
            END
        ) AS promedio

    FROM ingenieros i

    LEFT JOIN tickets t
        ON t.IdIngeniero = i.IdIngeniero

    LEFT JOIN tiemposticket tt
        ON tt.IdTicket = t.IdTicket

    WHERE
        (
            ? IS NULL
            OR i.IdIngeniero <> ?
        )

    GROUP BY
        i.IdIngeniero,
        i.Nombre

    ORDER BY
        i.IdIngeniero ASC
");

$stmt->execute([
    $idIngenieroKPI,
    $idIngenieroKPI
]);

$kpisIngenieros =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


// CONSULTA DE TICKETS

$stmt = $conexion->query("
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        t.IdEstado,

        u.Nombre AS Solicitante,
        u.Area,

        p.Descripcion AS Problema,

        e.Estado,
        e.Descripcion AS DescripcionEstado,

        i.IdIngeniero,
        i.Nombre AS Ingeniero,

        t.FechaCreacion,
        t.FechaCierre

    FROM tickets t

    LEFT JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario

    LEFT JOIN problema p
        ON p.IdProblema = t.IdProblema

    LEFT JOIN estadoticket e
        ON e.IdEstado = t.IdEstado

    LEFT JOIN ingenieros i
        ON i.IdIngeniero = t.IdIngeniero

    ORDER BY
        t.IdTicket DESC
");

$tickets =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


// HISTORIAL 

$stmt = $conexion->query("
    SELECT
        s.IdSeguimiento,
        s.IdTicket,
        s.IdEstado,
        s.IdUsuario,
        s.FInicio,
        s.FFin,
        s.Comentario,

        t.NumeroTicket,
        t.IdIngeniero,

        u.Nombre AS Usuario,

        e.Estado,
        e.Descripcion AS DescripcionEstado

    FROM seguimientoticket s

    INNER JOIN tickets t
        ON t.IdTicket = s.IdTicket

    LEFT JOIN usuarios u
        ON u.IdUsuario = s.IdUsuario

    LEFT JOIN estadoticket e
        ON e.IdEstado = s.IdEstado

    WHERE t.IdIngeniero IS NOT NULL

    ORDER BY
        t.IdIngeniero ASC,
        t.IdTicket DESC,
        s.FInicio ASC
");

$historial =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


// AGRUPAR HISTORIAL 

$historialIngenieros = [];

foreach ($historial as $registro) {

    $idIngeniero = $registro["IdIngeniero"];
    $idTicket = $registro["IdTicket"];

    if (!isset($historialIngenieros[$idIngeniero])) {
        $historialIngenieros[$idIngeniero] = [];
    }

    if (!isset(
        $historialIngenieros[$idIngeniero][$idTicket]
    )) {

        $historialIngenieros[$idIngeniero][$idTicket] = [
            "numero" => $registro["NumeroTicket"],
            "movimientos" => []
        ];
    }

    $historialIngenieros
        [$idIngeniero]
        [$idTicket]
        ["movimientos"][]
        = $registro;
}


// INGENIEROS

$stmt = $conexion->query("
    SELECT
        IdIngeniero,
        Nombre
    FROM ingenieros
    ORDER BY IdIngeniero ASC
");

$ingenieros =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

$ingenierosHistorial = [];

foreach ($ingenieros as $ingeniero) {

    $id = (int)$ingeniero["IdIngeniero"];

    if (
        $idIngenieroKPI !== null &&
        $id === $idIngenieroKPI
    ) {
        continue;
    }

    $ingenierosHistorial[] = $id;
}


// USUARIO DE LA SESION 

$nombreUsuario =
    $_SESSION["usuario"] ?? "Usuario";

?>

<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Sistema KPI</title>


<style>

/* GENERAL  */
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #E7F3FE;
    color: #032645;
}


/* ENCABEZADO  */

.header-kpi {

    width: 100%;

    min-height: 82px;

    padding: 15px 34px;

    background: linear-gradient(
        120deg,
        #032645 0%,
        #075DA6 48%,
        #369DF7 100%
    );

    color: white;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    box-shadow:
        0 6px 24px rgba(3,38,69,.20);
}


/* PARTE IZQUIERDA  */

.header-contenido {

    display: flex;

    align-items: center;

    gap: 14px;

    min-width: 0;
}


/* CONTENEDOR DE ICONO  */

.logo-contenedor {

    width: 56px;

    height: 56px;

    min-width: 56px;

    background: rgba(255,255,255,.16);

    border:
        1px solid rgba(255,255,255,.35);

    border-radius: 12px;

    display: flex;

    align-items: center;

    justify-content: center;

    box-shadow:
        0 3px 8px rgba(0,0,0,.12);
}


.logo-kpi {

    width: 39px;

    height: 39px;

    object-fit: contain;

    display: block;
}


/* INFORMACION DE HEADER */

.informacion-header {

    display: flex;

    flex-direction: column;

    justify-content: center;

    min-width: 0;
}


.titulo-header {

    margin: 0;

    padding: 0;

    color: white;

    font-size: 25px;

    line-height: 1.1;

    font-weight: 700;
}


.subtitulo-header {

    margin: 5px 0 0;

    padding: 0;

    color: #E7F3FE;

    font-size: 14px;

    line-height: 1.2;

    font-weight: 600;
}


.texto-rol {

    color: #E7F3FE;

    font-weight: 600;
}


.nombre-ingeniero {

    color: #8EC8FA;

    font-weight: 700;
}

/* PARTE DERECHA */

.acciones-header {

    display: flex;

    align-items: center;

    justify-content: flex-end;

    gap: 18px;

    flex-shrink: 0;
}


/* BOTON CERRAR SESION  */

.btn-salir {

    height: 38px;

    min-width: 145px;

    padding: 8px 15px;

    background: white;

    color: #075DA6;

    border: none;

    border-radius: 9px;

    text-decoration: none;

    font-size: 13px;

    font-weight: 700;

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 8px;

    box-shadow:
        0 3px 8px rgba(0,0,0,.12);

    transition: .2s ease;
}


.btn-salir:hover {

    background: #E7F3FE;

    color: #032645;

    transform: translateY(-1px);
}


.icono-salir {

    width: 19px;

    height: 19px;

    object-fit: contain;

    display: block;

    flex-shrink: 0;
}


/* CONTENEDOR */

.container-kpi {

    width: 92%;

    max-width: 1200px;

    margin: 34px auto 52px;
}


/* PRESENTACION */
.presentacion {

    background: #FFFFFF;

    padding: 24px;

    border-radius: 14px;

    border: 1px solid #DCEEFF;

    box-shadow:
        0 6px 20px rgba(3,38,69,.08);

    margin-bottom: 24px;
}


.presentacion h2 {

    margin: 0 0 8px;

    color: #075DA6;

    font-size: 24px;
}


.presentacion p {

    margin: 0;

    color: #536879;

    line-height: 1.6;
}

/* TITULOS */

.titulo-seccion {

    margin: 25px 0 15px;

    color: #075DA6;

    font-size: 20px;
}

/* RESUMEN  */

.resumen-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

    margin-bottom: 30px;
}


.card-resumen { position:relative; min-width:0; padding:21px 21px 20px; border:1px solid #DCEEFF; border-radius:14px; background:#FFFFFF; box-shadow:0 6px 20px rgba(3,38,69,.08); overflow:hidden; transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease; } .card-resumen:before { content:""; position:absolute; left:0; top:0; width:100%; height:4px; background:linear-gradient(90deg,#075DA6,#369DF7); } .card-resumen:after { content:""; position:absolute; width:80px; height:80px; right:-38px; bottom:-42px; border-radius:50%; background:rgba(54,157,247,.07); } .card-resumen:hover { transform:translateY(-3px); border-color:#8EC8FA; box-shadow:0 12px 28px rgba(3,38,69,.11); } .card-resumen h3 { position:relative; z-index:1; margin:0 0 11px; color:#667085; font-size:12px; font-weight:700; line-height:1.4; text-transform:uppercase; letter-spacing:.45px; } .numero-resumen { position:relative; z-index:1; color:#032645; font-size:29px; font-weight:800; line-height:1.2; overflow-wrap:anywhere; }

/* MENU KPIK */

.menu-kpi {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

    margin-bottom: 25px;
}


.boton-seccion {
    position:relative;
    width:100%;
    min-width:0;
    min-height:190px;
    padding:24px 20px;
    border:1px solid #DCEEFF;
    border-top:4px solid #369DF7;
    border-radius:14px;
    background:#FFFFFF;
    color:#075DA6;
    cursor:pointer;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    box-shadow:0 6px 20px rgba(3,38,69,.08);
    overflow:hidden;
    transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease,background .2s ease;
}

.boton-seccion::before {
    content:"";
    position:absolute;
    width:125px;
    height:125px;
    right:-48px;
    bottom:-62px;
    border-radius:50%;
    background:rgba(54,157,247,.07);
    transition:transform .25s ease;
}

.boton-seccion:hover {
    transform:translateY(-3px);
    background:#FFFFFF;
    border-color:#8EC8FA;
    box-shadow:0 12px 28px rgba(3,38,69,.11);
}

.boton-seccion:hover::before {
    transform:scale(1.25);
}


.icono-menu-kpi {

    width: 52px;

    height: 52px;

    object-fit: contain;

    margin-bottom: 13px;

    flex-shrink: 0;
}


.titulo-boton-kpi {

    display: block;

    width: 100%;

    margin-bottom: 7px;

    color: #075DA6;

    font-size: 16px;

    font-weight: bold;

    line-height: 1.3;
}


.descripcion-boton-kpi {

    width: 100%;

    margin: 0;

    color: #536879;

    font-size: 13px;

    font-weight: normal;

    line-height: 1.5;
}


.boton-seccion.activo {

    background: #075DA6;

    border-color: #075DA6;

    box-shadow:
        0 6px 18px rgba(7,93,166,.25);

    transform:
        translateY(-2px);
}


.boton-seccion.activo
.titulo-boton-kpi {

    color: white;
}


.boton-seccion.activo
.descripcion-boton-kpi {

    color: #E7F3FE;
}

/* PANELES */

.seccion-panel {

    display: none;

    background: #FFFFFF;

    padding: 25px;

    border:
        1px solid #DCEEFF;

    border-radius: 14px;

    box-shadow:
        0 6px 20px rgba(3,38,69,.08);

    margin-bottom: 30px;
}


.seccion-panel.mostrar {

    display: block;
}


/* ENCABEZADO DE LOS PANELES */

.encabezado-panel {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 22px;

    padding-bottom: 15px;

    border-bottom:
        1px solid #E7F3FE;
}


.encabezado-panel h2 {

    margin: 0;

    color: #075DA6;

    font-size: 21px;

    line-height: 1.3;

    font-weight: 700;
}


.btn-cerrar-seccion {

    border:
        1px solid #BADDFC;

    background: #E7F3FE;

    color: #075DA6;

    padding: 8px 14px;

    border-radius: 8px;

    font-size: 12px;

    font-weight: 700;

    cursor: pointer;

    transition:
        background .2s ease,
        border-color .2s ease,
        color .2s ease,
        transform .2s ease;
}


.btn-cerrar-seccion:hover {

    background: #BADDFC;

    border-color: #8EC8FA;

    color: #032645;

    transform: translateY(-1px);
}


/* TARJETAS DE TIEMPO */

.grid-tiempos {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;
}


.card-tiempo {

    position: relative;

    min-width: 0;

    padding: 21px;

    background: #F8FBFF;

    border:
        1px solid #DCEEFF;

    border-radius: 14px;

    box-shadow:
        0 6px 20px rgba(3,38,69,.07);

    overflow: hidden;

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}


.card-tiempo::before {

    content: "";

    position: absolute;

    left: 0;

    top: 0;

    width: 100%;

    height: 3px;

    background:
        linear-gradient(
            90deg,
            #075DA6,
            #369DF7
        );
}


.card-tiempo:hover {

    transform:
        translateY(-3px);

    border-color: #8EC8FA;

    box-shadow:
        0 12px 28px rgba(3,38,69,.10);
}


.icono-kpi {

    width: 42px;

    height: 42px;

    object-fit: contain;

    margin-bottom: 12px;

    display: block;
}


.card-tiempo h3 {

    margin: 0 0 10px;

    color: #075DA6;

    font-size: 15px;

    line-height: 1.35;

}


.valor-tiempo {

    color: #032645;

    font-size: 24px;

    font-weight: 800;

    line-height: 1.2;

    overflow-wrap: anywhere;
}


/* KPI POR INGENIERO */

.grid-ingenieros {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 20px;
}


.card-ingeniero {

    position: relative;

    min-width: 0;

    padding: 21px;

    background: #F8FBFF;

    border:
        1px solid #DCEEFF;

    border-radius: 14px;

    box-shadow:
        0 6px 20px rgba(3,38,69,.07);

    overflow: hidden;

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}


.card-ingeniero::before {

    content: "";

    position: absolute;

    left: 0;

    top: 0;

    width: 100%;

    height: 3px;

    background:
        linear-gradient(
            90deg,
            #075DA6,
            #369DF7
        );
}


.card-ingeniero:hover {

    transform:
        translateY(-3px);

    border-color: #8EC8FA;

    box-shadow:
        0 12px 28px rgba(3,38,69,.10);
}


.card-ingeniero h3 {

    margin: 0 0 12px;

    color: #075DA6;

    font-size: 16px;

    line-height: 1.35;
}


.kpi-ingeniero {

    color: #032645;

    font-size: 24px;

    font-weight: 800;

    line-height: 1.2;
}


.card-ingeniero p {

    margin:
        8px 0 0;

    color: #536879;

    font-size: 13px;

    line-height: 1.5;
}


/* HISTORIAL */

.bloque-ingeniero {

    margin-bottom: 15px;

    border:
        1px solid #DCEEFF;

    border-radius: 11px;

    background: #FFFFFF;

    overflow: hidden;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}


.bloque-ingeniero:hover {

    border-color: #BADDFC;

    box-shadow:
        0 5px 16px rgba(3,38,69,.06);
}


.boton-historial {

    width: 100%;

    padding: 15px 18px;

    border: none;

    background: #F8FBFF;

    color: #075DA6;

    font-weight: 700;

    font-size: 14px;

    line-height: 1.3;

    text-align: left;

    cursor: pointer;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    transition:
        background .2s ease,
        color .2s ease;
}


.boton-historial:hover {

    background: #E7F3FE;

    color: #032645;
}


.contenido-historial {

    display: none;

    padding: 12px 15px 15px;

    background: #FFFFFF;

    border-top:
        1px solid #E7F3FE;
}


.contenido-historial.mostrar {

    display: block;
}


.boton-ticket {

    width: 100%;

    padding: 13px 16px;

    margin-bottom: 8px;

    border:
        1px solid #BADDFC;

    border-radius: 9px;

    background: #FFFFFF;

    color: #032645;

    font-weight: 700;

    font-size: 13px;

    line-height: 1.35;

    text-align: left;

    cursor: pointer;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    transition:
        background .2s ease,
        border-color .2s ease,
        transform .2s ease;
}


.boton-ticket:hover {

    background: #F8FBFF;

    border-color: #8EC8FA;

    transform: translateX(2px);
}


.contenido-ticket {

    display: none;

    padding: 10px 15px 20px;
}


.contenido-ticket.mostrar {

    display: block;
}


/* TIMELINE */

.timeline {

    margin-left: 8px;

    padding-left: 22px;

    border-left:
        3px solid #8EC8FA;
}


.movimiento {

    position: relative;

    padding: 15px 16px;

    margin-bottom: 12px;

    background: #F8FBFF;

    border:
        1px solid #DCEEFF;

    border-radius: 10px;

    box-shadow:
        0 3px 10px rgba(3,38,69,.04);
}


.movimiento::before {

    content: "";

    position: absolute;

    left: -29px;

    top: 19px;

    width: 10px;

    height: 10px;

    border:
        3px solid #FFFFFF;

    border-radius: 50%;

    background: #369DF7;

    box-shadow:
        0 0 0 1px #8EC8FA;
}


.movimiento:last-child {

    margin-bottom: 0;
}


.movimiento-fecha {

    margin-bottom: 7px;

    color: #075DA6;

    font-size: 13px;

    font-weight: 700;

    line-height: 1.35;
}


.movimiento-estado {

    margin-bottom: 7px;
}


.movimiento-usuario {

    color: #536879;

    font-size: 13px;

    line-height: 1.4;
}


.movimiento-comentario {

    margin-top: 8px;

    color: #253B50;

    font-size: 13px;

    line-height: 1.5;
}


/* BARRA DE BUSQUEDA DE TICKETS */

.filtros-tickets {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-bottom: 18px;

    padding: 12px;

    border:
        1px solid #DCEEFF;

    border-radius: 11px;

    background: #F8FBFF;

    flex-wrap: wrap;
}


.contenedor-busqueda {

    position: relative;

    flex: 1;

    min-width: 280px;
}


.icono-busqueda {

    position: absolute;

    left: 13px;

    top: 50%;

    transform:
        translateY(-50%);

    color: #075DA6;

    font-size: 17px;

    pointer-events: none;
}


.input-busqueda {

    width: 100%;

    height: 42px;

    padding:
        9px 14px 9px 40px;

    border:
        1px solid #BADDFC;

    border-radius: 9px;

    outline: none;

    color: #032645;

    font-size: 14px;

    background: #FFFFFF;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}


.input-busqueda:focus {

    border-color: #369DF7;

    box-shadow:
        0 0 0 3px rgba(54,157,247,.12);
}


.filtro-estado {

    height: 42px;

    min-width: 175px;

    padding:
        8px 35px 8px 12px;

    border:
        1px solid #BADDFC;

    border-radius: 9px;

    outline: none;

    color: #032645;

    background: #FFFFFF;

    font-size: 14px;

    cursor: pointer;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}


.filtro-estado:focus {

    border-color: #369DF7;

    box-shadow:
        0 0 0 3px rgba(54,157,247,.12);
}


.resultado-filtros {

    margin:
        0 0 15px;

    color: #536879;

    font-size: 13px;

    font-weight: 600;
}


/* TABLA */

.tabla-contenedor {

    width: 100%;

    padding: 7px;

    border:
        1px solid #DCEEFF;

    border-radius: 15px;

    background: #FFFFFF;

    overflow-x: auto;

    box-shadow:
        0 7px 22px rgba(3,38,69,.07);
}


.tabla-tickets {

    width: 100%;

    min-width: 1100px;

    border-collapse: separate;

    border-spacing: 0;

    overflow: hidden;
}


.tabla-tickets th {

    padding: 14px 13px;

    border-bottom:
        2px solid #064D88;

    background:
        linear-gradient(
            135deg,
            #075DA6,
            #0B6EBE
        );

    color: #FFFFFF;

    text-align: left;

    font-size: 11px;

    font-weight: 700;

    letter-spacing: .45px;

    text-transform: uppercase;
}


.tabla-tickets th:first-child {

    border-radius: 9px 0 0 0;
}


.tabla-tickets th:last-child {

    border-radius: 0 9px 0 0;
}


.tabla-tickets td {

    padding: 13px;

    border-bottom:
        1px solid #E8EFF5;

    background: #FFFFFF;

    color: #334155;

    font-size: 13px;

    vertical-align: middle;
}


.tabla-tickets tbody tr {

    background: #FFFFFF;

    transition:
        background .15s ease;
}


.tabla-tickets tbody tr:nth-child(even),
.tabla-tickets tbody tr:nth-child(even) td {

    background: #FBFDFF;
}


.tabla-tickets tbody tr:hover,
.tabla-tickets tbody tr:hover td {

    background: #F1F8FE;
}


.tabla-tickets tbody tr:last-child td {

    border-bottom: none;
}


.tabla-tickets td:first-child {

    color: #075DA6;

    font-weight: 700;
}


.tabla-tickets td small {

    color: #7B8794;

    font-size: 11px;
}


/* NOMBRE DEL INGENIERO */

.icono-ingeniero-tabla,
.icono-ticket-tabla,
.icono-ingeniero-historial {

    width: 18px;

    height: 18px;

    object-fit: contain;

    flex-shrink: 0;
}


.nombre-ingeniero-tabla {

    display: inline-flex;

    align-items: center;

    max-width: 190px;

    padding: 5px 9px;

    background: #E7F3FE;

    border:
        1px solid #BADDFC;

    border-radius: 7px;

    color: #075DA6;

    font-size: 12px;

    font-weight: 700;

    white-space: nowrap;
}


.sin-ingeniero {

    color: #8A94A0;

    font-size: 12px;

    font-style: italic;
}


/* FILA SIN RESULTADOS */

.fila-sin-resultados td {

    padding: 35px 20px !important;

    text-align: center;

    color: #7A8794;

    font-style: italic;

    background: #FAFCFE;
}


/* BOTON VER */

.btn-ver {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 72px;

    padding: 8px 13px;

    border:
        1px solid transparent;

    border-radius: 8px;

    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );

    color: #FFFFFF;

    text-decoration: none;

    font-size: 12.5px;

    font-weight: 700;

    line-height: 1;

    box-shadow:
        0 4px 10px rgba(7,93,166,.16);

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}


.btn-ver:hover {

    background:
        linear-gradient(
            135deg,
            #075DA6,
            #032645
        );

    transform:
        translateY(-2px);

    box-shadow:
        0 7px 15px rgba(7,93,166,.24);
}

/* ESTADOS */

.estado {

    display: inline-block;

    padding: 5px 11px;

    border-radius: 20px;

    font-size: 13px;

    font-weight: bold;

    white-space: nowrap;
}


.estado-3 {

    color: #075DA6;

    background: #E7F3FE;

    border:
        1px solid #8EC8FA;
}


.estado-1 {

    color: #1565C0;

    background: #EAF4FF;

    border:
        1px solid #8EC8FA;
}


.estado-2 {

    color: #2E7D32;

    background: #EAF7EC;

    border:
        1px solid #9AD0A0;
}


.estado-desconocido {

    color: #6B7280;

    background: #F1F3F5;

    border:
        1px solid #D5D9DE;
}


/* BARRA DE BUSQUEDA DE TICKETS  */

.filtros-tickets {

    display: flex;

    align-items: center;

    gap: 12px;

    margin-bottom: 18px;

    flex-wrap: wrap;
}


.contenedor-busqueda {

    position: relative;

    flex: 1;

    min-width: 280px;
}


.icono-busqueda {

    position: absolute;

    left: 13px;

    top: 50%;

    transform:
        translateY(-50%);

    color: #075DA6;

    font-size: 17px;

    pointer-events: none;
}


.input-busqueda {

    width: 100%;

    height: 42px;

    padding:
        9px 14px 9px 40px;

    border:
        1px solid #BADDFC;

    border-radius: 9px;

    outline: none;

    color: #032645;

    font-size: 14px;

    background: #FFFFFF;

    transition: .2s;
}


.input-busqueda:focus {

    border-color: #369DF7;

    box-shadow:
        0 0 0 3px rgba(
            54,
            157,
            247,
            .12
        );
}


.filtro-estado {

    height: 42px;

    min-width: 175px;

    padding:
        8px 35px 8px 12px;

    border:
        1px solid #BADDFC;

    border-radius: 9px;

    outline: none;

    color: #032645;

    background: white;

    font-size: 14px;

    cursor: pointer;
}


.filtro-estado:focus {

    border-color: #369DF7;

    box-shadow:
        0 0 0 3px rgba(
            54,
            157,
            247,
            .12
        );
}


.resultado-filtros {

    margin:
        0 0 15px;

    color: #536879;

    font-size: 13px;
}


/* TABLA  */

.tabla-contenedor {
    width:100%;
    padding:7px;
    border:1px solid #DCEEFF;
    border-radius:15px;
    background:#FFFFFF;
    overflow-x:auto;
    box-shadow:0 7px 22px rgba(3,38,69,.07);
}

.tabla-tickets {
    width:100%;
    min-width:1100px;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
}

.tabla-tickets th {
    padding:14px 13px;
    border-bottom:2px solid #064D88;
    background:linear-gradient(
        135deg,
        #075DA6,
        #0B6EBE
    );
    color:#FFFFFF;
    text-align:left;
    font-size:11px;
    font-weight:700;
    letter-spacing:.45px;
    text-transform:uppercase;
}

.tabla-tickets th:first-child {
    border-radius:9px 0 0 0;
}

.tabla-tickets th:last-child {
    border-radius:0 9px 0 0;
}

.tabla-tickets td {
    padding:13px;
    border-bottom:1px solid #E8EFF5;
    background:#FFFFFF;
    color:#334155;
    font-size:13px;
    vertical-align:middle;
}

.tabla-tickets tbody tr {
    background:#FFFFFF;
    transition:
        background .15s ease,
        box-shadow .15s ease;
}

.tabla-tickets tbody tr:nth-child(even) {
    background:#FBFDFF;
}

.tabla-tickets tbody tr:nth-child(even) td {
    background:#FBFDFF;
}

.tabla-tickets tbody tr:hover,
.tabla-tickets tbody tr:hover td {
    background:#F1F8FE;
}

.tabla-tickets tbody tr:last-child td {
    border-bottom:none;
}

.tabla-tickets td:first-child {
    color:#075DA6;
    font-weight:700;
}

.tabla-tickets td small {
    color:#7B8794;
    font-size:11px;
}

/* =========================================================
   ESTADOS
========================================================= */

.estado-3,
.estado-1,
.estado-2,
.estado-desconocido {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:6px 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
    line-height:1;
    white-space:nowrap;
}

.estado-3 {
    border:1px solid #8EC8FA;
    background:#E7F3FE;
    color:#075DA6;
}

.estado-1 {
    border:1px solid #F0D08A;
    background:#FFF5DF;
    color:#946000;
}

.estado-2 {
    border:1px solid #9BD4A7;
    background:#E8F7EC;
    color:#247A3B;
}

.estado-desconocido {
    border:1px solid #D4D8DC;
    background:#F1F3F5;
    color:#666;
}

.ingeniero-atendiendo {
    color:#946000;
    font-weight:700;
}

.sin-ingeniero {
    color:#8B95A1;
    font-style:italic;
}

.tiempo {
    color:#032645;
    font-weight:700;
    white-space:nowrap;
}

/* NOMBRE DEL INGENIERO */

/* ICONOS DEL HISTORIAL */

.icono-ingeniero-tabla,
.icono-ticket-tabla,
.icono-ingeniero-historial {
    width: 18px;
    height: 18px;
    object-fit: contain;
    flex-shrink: 0;
}

.nombre-ingeniero-tabla {

    display: inline-flex;

    align-items: center;

    max-width: 190px;

    padding: 5px 9px;

    background: #E7F3FE;

    border: 1px solid #BADDFC;

    border-radius: 7px;

    color: #075DA6;

    font-size: 12px;

    font-weight: 700;

    white-space: nowrap;

}


.sin-ingeniero {

    color: #8A94A0;

    font-size: 12px;

    font-style: italic;

}


/* FILA SIN RESULTADOS */

.fila-sin-resultados td {

    padding: 35px 20px !important;

    text-align: center;

    color: #7A8794;

    font-style: italic;

    background: #FAFCFE;

}


/* BOTON VER */

.btn-ver {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 72px;

    padding: 8px 13px;

    border: 1px solid transparent;

    border-radius: 8px;

    background: linear-gradient(
        135deg,
        #369DF7,
        #075DA6
    );

    color: #FFFFFF;

    text-decoration: none;

    font-size: 12.5px;

    font-weight: 700;

    line-height: 1;

    box-shadow: 0 4px 10px rgba(7,93,166,.16);

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;

}


.btn-ver:hover {

    background: linear-gradient(
        135deg,
        #075DA6,
        #032645
    );

    transform: translateY(-2px);

    box-shadow: 0 7px 15px rgba(7,93,166,.24);

}

/* REPONSIVE  */

@media (max-width: 850px) {

    .header-kpi {

        padding: 15px 22px;
    }


    .resumen-grid,
    .menu-kpi,
    .grid-tiempos,
    .grid-ingenieros {

        grid-template-columns: 1fr;
    }

}


@media (max-width: 700px) {

    .header-kpi {

        flex-direction: column;

        align-items: stretch;
    }


    .header-contenido {

        justify-content: center;
    }


    .acciones-header {

        justify-content: center;
    }


    .filtros-tickets {

        flex-direction: column;

        align-items: stretch;
    }


    .contenedor-busqueda {

        min-width: 100%;
    }


    .filtro-estado {

        width: 100%;
    }

}


@media (max-width: 480px) {

    .container-kpi {
        width: 94%;
    }


    .header-kpi {
        padding: 14px 15px;
    }


    .logo-contenedor {

        width: 50px;

        height: 50px;

        min-width: 50px;
    }


    .logo-kpi {

        width: 35px;

        height: 35px;
    }


    .titulo-header {
        font-size: 20px;
    }


    .subtitulo-header {

        font-size: 13px;
    }


    .btn-salir {

        min-width: 135px;

        font-size: 12px;
    }


    .presentacion,
    .seccion-panel,
    .tabla-contenedor {

        padding: 18px;
    }

}

/* =========================================================
   ENCABEZADO UNIFICADO CON ENTORNO DE INGENIERO
   ========================================================= */

.header-kpi{
    position: sticky;

    top: 0;

    z-index: 1000;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
    width:100%;
    min-height:82px;
    padding:22px 4%;
    box-sizing:border-box;
    color:#fff;
    background:linear-gradient(120deg,#032645 0%,#075DA6 48%,#369DF7 100%);
    box-shadow:0 6px 24px rgba(3,38,69,.20);
    overflow:hidden;
}

.header-kpi:before{
    content:"";
    position:absolute;
    width:420px;
    height:420px;
    right:-170px;
    top:-250px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.12);
    box-shadow:
        0 0 0 35px rgba(255,255,255,.035),
        0 0 0 70px rgba(255,255,255,.025);
}

.header-kpi:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:170px;
    bottom:-150px;
    border-radius:50%;
    background:rgba(255,255,255,.06);
}

.header-contenido{
    position:relative;
    z-index:2;
    display:flex;
    align-items:center;
    min-width:0;
    gap:0;
}

.logo-contenedor{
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
    box-shadow:
        0 8px 18px rgba(3,38,69,.20),
        inset 0 1px 0 rgba(255,255,255,.15);
    backdrop-filter:blur(5px);
}

.logo-kpi{
    width:38px;
    height:38px;
    object-fit:contain;
}

.informacion-header{
    min-width:0;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.titulo-header{
    margin:0;
    padding:0;
    color:#fff;
    font-size:26px;
    line-height:1.2;
    font-weight:700;
    letter-spacing:.15px;
}

.subtitulo-header{
    margin:7px 0 0;
    padding:0;
    color:rgba(255,255,255,.88);
    font-size:13px;
    line-height:1.4;
    font-weight:400;
}

.nombre-ingeniero{
    color:#8EDFFF;
    font-weight:700;
}

.acciones-header{
    position:relative;
    z-index:3;
    display:flex;
    align-items:center;
    justify-content:flex-end;
    gap:18px;
    flex-shrink:0;
}

.btn-salir{
    position:relative;
    z-index:3;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    min-width:auto;
    padding:11px 17px;
    border:1px solid rgba(255,255,255,.65);
    border-radius:11px;
    background:rgba(255,255,255,.96);
    color:#075DA6;
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    box-shadow:0 5px 14px rgba(3,38,69,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.icono-salir{
    width:18px;
    height:18px;
    object-fit:contain;
}

.btn-salir:hover{
    transform:translateY(-2px);
    background:#fff;
    box-shadow:0 8px 18px rgba(3,38,69,.22);
}

@media (max-width:700px){

    .header-kpi{
        flex-direction:column;
        align-items:stretch;
        padding:18px 22px;
    }

    .header-contenido{
        justify-content:center;
    }

    .acciones-header{
        justify-content:center;
    }
}

@media (max-width:480px){

    .header-kpi{
        padding:16px 15px;
    }

    .logo-contenedor{
        width:50px;
        height:50px;
        margin-right:12px;
    }

    .logo-kpi{
        width:32px;
        height:32px;
    }

    .titulo-header{
        font-size:21px;
    }

    .subtitulo-header{
        font-size:12px;
    }

    .btn-salir{
        font-size:12px;
        padding:10px 14px;
    }
}</style>

</head>


<body>


<!-- ENCABEZADO  -->

<header class="header-kpi">


    <div class="header-contenido">


        <!-- CONTENEDOR DEL ICONO -->

        <div class="logo-contenedor">

            <img
                src="../assets/img/administracion.png"
                alt="Sistema KPI"
                class="logo-kpi"
            >

        </div>


        <div class="informacion-header">

            <h1 class="titulo-header">
                Sistema de Gestion 
            </h1>


            <p class="subtitulo-header">

                <span class="texto-rol">
                    Solicitudes de Atencion y Obtencion de KPI's |
                </span>

                <span class="nombre-ingeniero">
                    <?= htmlspecialchars(
                        $nombreUsuario,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </span>

            </p>

        </div>

    </div>


    <div class="acciones-header">

        <a
            href="logout.php"
            class="btn-salir"
        >

            <img
                src="../assets/img/apagar.png"
                alt="Cerrar sesión"
                class="icono-salir"
            >

            <span>
                Cerrar Sesión
            </span>

        </a>

    </div>

</header>


<main class="container-kpi">


<!-- PRESENTACION  -->

<section class="presentacion">

    <h2>
        Panel de KPI
    </h2>

    <p>
        Consulta los principales indicadores de atención,
        tiempos de respuesta, tiempos de solución e historial
        de los tickets gestionados por el área de Sistemas.
    </p>

</section>


<!-- RESUMEN  -->

<h2 class="titulo-seccion">
    Resumen general
</h2>


<section class="resumen-grid">


    <div class="card-resumen">

        <h3>
            Total de tickets
        </h3>

        <div class="numero-resumen">
            <?= $totalTickets ?>
        </div>

    </div>


    <div class="card-resumen">

        <h3>
            Tickets abiertos
        </h3>

        <div class="numero-resumen">
            <?= $ticketsAbiertos ?>
        </div>

    </div>


    <div class="card-resumen">

        <h3>
            Tickets cerrados
        </h3>

        <div class="numero-resumen">
            <?= $ticketsCerrados ?>
        </div>

    </div>


</section>


<!-- INFORMACION KPI -->

<h2 class="titulo-seccion">
    Información de KPI
</h2>


<div class="menu-kpi">


    <button
        type="button"
        class="boton-seccion"
        onclick="mostrarSeccion('tiempos', this)"
    >

        <img
            src="../assets/img/cronografo.png"
            alt="Tiempos generados"
            class="icono-menu-kpi"
        >


        <span class="titulo-boton-kpi">
            Tiempos generados
        </span>


        <p class="descripcion-boton-kpi">
            Consulta los tiempos promedio
            de atención de los tickets.
        </p>


    </button>


    <button
        type="button"
        class="boton-seccion"
        onclick="mostrarSeccion('kpi', this)"
    >

        <img
            src="../assets/img/kpi.png"
            alt="KPI por ingeniero"
            class="icono-menu-kpi"
        >


        <span class="titulo-boton-kpi">
            KPI por Ingeniero
        </span>


        <p class="descripcion-boton-kpi">
            Consulta los indicadores
            de desempeño por ingeniero.
        </p>


    </button>


    <button
        type="button"
        class="boton-seccion"
        onclick="mostrarSeccion('historial', this)"
    >

        <img
            src="../assets/img/historial-de-pedidos.png"
            alt="Historial de tickets"
            class="icono-menu-kpi"
        >


        <span class="titulo-boton-kpi">
            Historial de Tickets por Ingeniero
        </span>


        <p class="descripcion-boton-kpi">
            Consulta los movimientos
            registrados de los tickets.
        </p>


    </button>


</div>


<!-- TIEMPOS -->
<section
    id="seccionTiempos"
    class="seccion-panel"
>


    <div class="encabezado-panel">

        <h2>
            Tiempos generados
        </h2>


        <button
            type="button"
            class="btn-cerrar-seccion"
            onclick="cerrarSeccion()"
        >
            Cerrar
        </button>

    </div>


    <div class="grid-tiempos">


        <div class="card-tiempo">

            <img
                src="../assets/img/hora.png"
                class="icono-kpi"
                alt="Tiempo de respuesta"
            >

            <h3>
                Tiempo promedio de respuesta
            </h3>


            <div class="valor-tiempo">

                <?= formatoTiempo(
                    $promedioRespuesta
                ) ?>

            </div>

        </div>


        <div class="card-tiempo">

            <img
                src="../assets/img/hora.png"
                class="icono-kpi"
                alt="Tiempo de solución"
            >

            <h3>
                Tiempo promedio de solución
            </h3>


            <div class="valor-tiempo">

                <?= formatoTiempoSolucion(
                    $promedioSolucion
                ) ?>

            </div>

        </div>


        <div class="card-tiempo">

            <img
                src="../assets/img/hora.png"
                class="icono-kpi"
                alt="Tiempo de espera"
            >

            <h3>
                Tiempo promedio de espera
            </h3>


            <div class="valor-tiempo">

                <?= formatoTiempo(
                    $promedioEspera
                ) ?>

            </div>

        </div>


    </div>

</section>


<!-- KPI POR INGENIERO  -->

<section
    id="seccionKPI"
    class="seccion-panel"
>


    <div class="encabezado-panel">

        <h2>
            KPI por ingeniero
        </h2>


        <button
            type="button"
            class="btn-cerrar-seccion"
            onclick="cerrarSeccion()"
        >
            Cerrar
        </button>

    </div>


    <div class="grid-ingenieros">


        <?php if (empty($kpisIngenieros)): ?>


            <div class="movimiento">

                No existen ingenieros de Gestión
                registrados para mostrar KPI.

            </div>


        <?php else: ?>


            <?php foreach (
                $kpisIngenieros
                as $ingeniero
            ): ?>


                <div class="card-ingeniero">


                    <img
                        src="../assets/img/operador.png"
                        class="icono-kpi"
                        alt="Ingeniero"
                    >


                    <h3>

                        <?= htmlspecialchars(
                            $ingeniero["Nombre"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </h3>


                    <div class="kpi-ingeniero">

                        <?= formatoTiempoSolucion(
                            $ingeniero["promedio"]
                        ) ?>

                    </div>


                    <p>
                        Tiempo promedio de solución
                    </p>


                </div>


            <?php endforeach; ?>


        <?php endif; ?>


    </div>

</section>


<!-- HISTORIAL -->

<section
    id="seccionHistorial"
    class="seccion-panel"
>


    <div class="encabezado-panel">


        <h2>
            Historial de tickets por ingeniero
        </h2>


        <button
            type="button"
            class="btn-cerrar-seccion"
            onclick="cerrarSeccion()"
        >
            Cerrar
        </button>


    </div>


    <?php foreach (
        $ingenieros
        as $ingeniero
    ): ?>


        <?php

        $idIng =
            (int)$ingeniero["IdIngeniero"];


        if (
            !in_array(
                $idIng,
                $ingenierosHistorial,
                true
            )
        ) {
            continue;
        }


        $ticketsIngeniero =
            $historialIngenieros[$idIng]
            ?? [];

        ?>


        <div class="bloque-ingeniero">


            <button
                type="button"
                class="boton-historial"
                onclick="
                    mostrarHistorial(
                        'historialIngeniero<?= $idIng ?>',
                        this
                    )
                "
            >

                <span>

                                        <img
                        src="../assets/img/operador.png"
                        alt="Ingeniero"
                        class="icono-ingeniero-historial"
                    >
<?= htmlspecialchars(
                        $ingeniero["Nombre"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </span>


                <span class="flecha">
                    +
                </span>

            </button>


            <div
                id="historialIngeniero<?= $idIng ?>"
                class="contenido-historial"
            >


                <?php if (
                    empty($ticketsIngeniero)
                ): ?>


                    <div class="movimiento">

                        No existen tickets registrados
                        para este ingeniero.

                    </div>


                <?php else: ?>


                    <?php foreach (
                        $ticketsIngeniero
                        as $idTicket => $ticket
                    ): ?>


                        <button
                            type="button"
                            class="boton-ticket"
                            onclick="
                                mostrarTicketHistorial(
                                    'ticketHistorial<?= $idIng ?>_<?= $idTicket ?>',
                                    this
                                )
                            "
                        >


                            <span>

                                                                <img
                                    src="../assets/img/ticket-estado.png"
                                    alt="Ticket"
                                    class="icono-ticket-tabla"
                                >
Ticket #

                                <?= htmlspecialchars(
                                    $ticket["numero"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>


                            <span class="flecha-ticket">
                                +
                            </span>


                        </button>


                        <div
                            id="ticketHistorial<?= $idIng ?>_<?= $idTicket ?>"
                            class="contenido-ticket"
                        >


                            <div class="timeline">


                                <?php foreach (
                                    $ticket["movimientos"]
                                    as $movimiento
                                ): ?>


                                    <?php

                                    $idEstado =
                                        (int)$movimiento["IdEstado"];

                                    $estado =
                                        trim(
                                            $movimiento["Estado"]
                                            ?? ""
                                        );


                                    if (
                                        $idEstado === 1
                                    ) {

                                        $estadoClase =
                                            "estado-1";

                                        if (
                                            $estado === ""
                                        ) {
                                            $estado =
                                                "En atención";
                                        }

                                    } elseif (
                                        $idEstado === 2
                                    ) {

                                        $estadoClase =
                                            "estado-2";

                                        if (
                                            $estado === ""
                                        ) {
                                            $estado =
                                                "Resuelto";
                                        }

                                    } elseif (
                                        $idEstado === 3
                                    ) {

                                        $estadoClase =
                                            "estado-3";

                                        if (
                                            $estado === ""
                                        ) {
                                            $estado =
                                                "Abierto";
                                        }

                                    } else {

                                        $estadoClase =
                                            "estado-desconocido";

                                        if (
                                            $estado === ""
                                        ) {
                                            $estado =
                                                "Sin estado";
                                        }
                                    }

                                    ?>


                                    <div class="movimiento">


                                        <div class="movimiento-fecha">

                                            <?= htmlspecialchars(
                                                $movimiento["FInicio"]
                                                ?? "",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </div>


                                        <div
                                            class="
                                                movimiento-estado
                                                estado
                                                <?= $estadoClase ?>
                                            "
                                        >

                                            <?= htmlspecialchars(
                                                $estado,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </div>


                                        <div class="movimiento-usuario">

                                            Usuario:

                                            <?= htmlspecialchars(
                                                $movimiento["Usuario"]
                                                ?? "Sin usuario",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </div>


                                        <?php if (
                                            !empty(
                                                $movimiento["Comentario"]
                                            )
                                        ): ?>


                                            <div
                                                class="
                                                    movimiento-comentario
                                                "
                                            >

                                                <?= htmlspecialchars(
                                                    $movimiento["Comentario"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>

                                            </div>


                                        <?php endif; ?>


                                    </div>


                                <?php endforeach; ?>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php endif; ?>


            </div>


        </div>


    <?php endforeach; ?>


</section>


<!-- CONSULTA DE TICKETS -->

<h2 class="titulo-seccion">
    Consulta de tickets
</h2>


<section class="tabla-contenedor">

<!-- BUSQUEDA Y FILTRO  -->

    <div class="filtros-tickets">


        <div class="contenedor-busqueda">

            <span class="icono-busqueda">
                🔍
            </span>


            <input
                type="text"
                id="busquedaTickets"
                class="input-busqueda"
                placeholder="Buscar ticket, solicitante, área, problema o ingeniero..."
                autocomplete="off"
            >

        </div>


        <select
            id="filtroEstadoTickets"
            class="filtro-estado"
        >

            <option value="todos">
                Todos los tickets
            </option>

            <option value="abiertos">
                Tickets abiertos
            </option>

            <option value="cerrados">
                Tickets cerrados
            </option>

        </select>


    </div>


    <div
        id="resultadoFiltros"
        class="resultado-filtros"
    >
        Mostrando
        <strong id="cantidadTickets">
            <?= count($tickets) ?>
        </strong>
        tickets.
    </div>


    <table class="tabla-tickets">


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
                    Acción
                </th>

            </tr>

        </thead>


        <tbody id="tablaTicketsBody">


            <?php foreach (
                $tickets
                as $ticket
            ): ?>


                <?php

                $idEstado =
                    (int)$ticket["IdEstado"];


                $estado =
                    trim(
                        $ticket["Estado"]
                        ?? ""
                    );


                $estadoDescripcion =
                    trim(
                        $ticket["DescripcionEstado"]
                        ?? ""
                    );


                if (
                    $estado === ""
                    &&
                    $estadoDescripcion !== ""
                ) {

                    $estado =
                        $estadoDescripcion;
                }


                if ($estado === "") {

                    if ($idEstado === 1) {

                        $estado =
                            "En atención";

                    } elseif (
                        $idEstado === 2
                    ) {

                        $estado =
                            "Resuelto";

                    } elseif (
                        $idEstado === 3
                    ) {

                        $estado =
                            "Abierto";

                    } else {

                        $estado =
                            "Sin estado";
                    }
                }


                if (
                    $idEstado === 1
                ) {

                    $estadoClase =
                        "estado-1";

                } elseif (
                    $idEstado === 2
                ) {

                    $estadoClase =
                        "estado-2";

                } elseif (
                    $idEstado === 3
                ) {

                    $estadoClase =
                        "estado-3";

                } else {

                    $estadoClase =
                        "estado-desconocido";
                }


                /* Texto que usará la búsqueda */

                $textoBusqueda = strtolower(
                    ($ticket["NumeroTicket"] ?? "") . " " .
                    ($ticket["Solicitante"] ?? "") . " " .
                    ($ticket["Area"] ?? "") . " " .
                    ($ticket["Problema"] ?? "") . " " .
                    ($ticket["Ingeniero"] ?? "") . " " .
                    $estado
                );


                /* Categoría del filtro */

                if (
                    $idEstado === 2
                ) {

                    $categoriaFiltro =
                        "cerrado";

                } else {

                    $categoriaFiltro =
                        "abierto";
                }

                ?>


                <tr
                    class="fila-ticket"
                    data-busqueda="<?= htmlspecialchars(
                        $textoBusqueda,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    data-estado="<?= $categoriaFiltro ?>"
                >


                    <td>

                        <strong>

                            <?= htmlspecialchars(
                                $ticket["NumeroTicket"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </strong>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $ticket["Solicitante"]
                            ??
                            "Sin información",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $ticket["Area"]
                            ??
                            "Sin información",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $ticket["Problema"]
                            ??
                            "Sin información",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </td>


                    <td>

                        <span
                            class="
                                estado
                                <?= $estadoClase ?>
                            "
                        >

                            <?= htmlspecialchars(
                                $estado,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </span>

                    </td>


                    <td>


                        <?php if (
                            !empty(
                                $ticket["Ingeniero"]
                            )
                        ): ?>


                            <span
                                class="nombre-ingeniero-tabla"
                            >

                                                                <img
                                    src="../assets/img/operador.png"
                                    alt="Ingeniero"
                                    class="icono-ingeniero-tabla"
                                >
<?= htmlspecialchars(
                                    $ticket["Ingeniero"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>


                        <?php else: ?>


                            <span
                                class="sin-ingeniero"
                            >

                                Sin asignar

                            </span>


                        <?php endif; ?>


                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $ticket["FechaCreacion"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </td>


                    <td>

                        <a
                            href="../admin/detalle_ticket.php?ticket=<?= urlencode(
                                $ticket["NumeroTicket"]
                            ) ?>"
                            class="btn-ver"
                        >

                            Ver

                        </a>

                    </td>


                </tr>


            <?php endforeach; ?>


            <tr
                id="filaSinResultados"
                class="fila-sin-resultados"
                style="display:none;"
            >

                <td colspan="8">

                    No se encontraron tickets
                    con los criterios seleccionados.

                </td>

            </tr>


        </tbody>


    </table>


</section>


</main>


<script>

// MOSTRAR SECCION 

function mostrarSeccion(seccion, boton)
{
    const tiempos =
        document.getElementById(
            "seccionTiempos"
        );

    const kpi =
        document.getElementById(
            "seccionKPI"
        );

    const historial =
        document.getElementById(
            "seccionHistorial"
        );

    const botones =
        document.querySelectorAll(
            ".boton-seccion"
        );


    tiempos.classList.remove(
        "mostrar"
    );

    kpi.classList.remove(
        "mostrar"
    );

    historial.classList.remove(
        "mostrar"
    );


    botones.forEach(function(item) {

        item.classList.remove(
            "activo"
        );

    });


    if (seccion === "tiempos") {

        tiempos.classList.add(
            "mostrar"
        );

    }


    if (seccion === "kpi") {

        kpi.classList.add(
            "mostrar"
        );

    }


    if (seccion === "historial") {

        historial.classList.add(
            "mostrar"
        );

    }


    boton.classList.add(
        "activo"
    );


    setTimeout(function() {

        const panel =
            seccion === "tiempos"
                ? tiempos
                : seccion === "kpi"
                    ? kpi
                    : historial;


        panel.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

    }, 50);
}


// CERRA SECCION 

function cerrarSeccion()
{
    const paneles =
        document.querySelectorAll(
            ".seccion-panel"
        );


    paneles.forEach(function(panel) {

        panel.classList.remove(
            "mostrar"
        );

    });


    const botones =
        document.querySelectorAll(
            ".boton-seccion"
        );


    botones.forEach(function(boton) {

        boton.classList.remove(
            "activo"
        );

    });
}

// HISTORIAL POR INGENIERO 

function mostrarHistorial(id, boton)
{
    const contenido =
        document.getElementById(id);

    const flecha =
        boton.querySelector(
            ".flecha"
        );


    if (
        contenido.classList.contains(
            "mostrar"
        )
    ) {

        contenido.classList.remove(
            "mostrar"
        );

        flecha.textContent = "+";

    } else {

        contenido.classList.add(
            "mostrar"
        );

        flecha.textContent = "−";
    }
}


// TICKET DEL HISTORIAL

function mostrarTicketHistorial(id, boton)
{
    const contenido =
        document.getElementById(id);

    const flecha =
        boton.querySelector(
            ".flecha-ticket"
        );


    if (
        contenido.classList.contains(
            "mostrar"
        )
    ) {

        contenido.classList.remove(
            "mostrar"
        );

        flecha.textContent = "+";

    } else {

        contenido.classList.add(
            "mostrar"
        );

        flecha.textContent = "−";
    }
}


// BUSQUEDA Y FILTRO

const inputBusqueda =
    document.getElementById(
        "busquedaTickets"
    );


const filtroEstado =
    document.getElementById(
        "filtroEstadoTickets"
    );


const filasTickets =
    document.querySelectorAll(
        ".fila-ticket"
    );


const cantidadTickets =
    document.getElementById(
        "cantidadTickets"
    );


const filaSinResultados =
    document.getElementById(
        "filaSinResultados"
    );


function normalizarTexto(texto)
{
    return String(texto)
        .toLowerCase()
        .normalize("NFD")
        .replace(
            /[\u0300-\u036f]/g,
            ""
        )
        .trim();
}


function filtrarTickets()
{
    const texto =
        normalizarTexto(
            inputBusqueda.value
        );


    const filtro =
        filtroEstado.value;


    let encontrados = 0;


    filasTickets.forEach(function(fila) {

        const contenido =
            normalizarTexto(
                fila.dataset.busqueda
            );


        const estado =
            fila.dataset.estado;

// BUQUEDA POR SIMILITUD 

        const coincideBusqueda =
            texto === ""
            ||
            contenido.includes(texto);


        let coincideEstado = true;


        if (
            filtro === "abiertos"
        ) {

            coincideEstado =
                estado === "abierto";

        }


        if (
            filtro === "cerrados"
        ) {

            coincideEstado =
                estado === "cerrado";

        }


        const mostrar =
            coincideBusqueda &&
            coincideEstado;


        if (mostrar) {

            fila.style.display = "";

            encontrados++;

        } else {

            fila.style.display = "none";

        }

    });


    cantidadTickets.textContent =
        encontrados;


    if (encontrados === 0) {

        filaSinResultados.style.display =
            "";

    } else {

        filaSinResultados.style.display =
            "none";

    }


    if (encontrados === 1) {

        document.getElementById(
            "resultadoFiltros"
        ).innerHTML =
            "Mostrando <strong>1</strong> ticket.";

    } else {

        document.getElementById(
            "resultadoFiltros"
        ).innerHTML =
            "Mostrando <strong>"
            +
            encontrados
            +
            "</strong> tickets.";

    }
}


// EVENTOS DEL FILTRO

inputBusqueda.addEventListener(
    "input",
    filtrarTickets
);


filtroEstado.addEventListener(
    "change",
    filtrarTickets
);


// ENTER EN LA BUSQUEDA 

inputBusqueda.addEventListener(
    "keydown",
    function(event) {

        if (
            event.key === "Enter"
        ) {

            filtrarTickets();

        }

    }
);

</script>


</body>

</html>
