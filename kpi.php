 <?php

session_start();

ob_start();
require_once "conexion.php";
ob_end_clean();


/* =========================================================
   VALIDACIÓN DE SESIÓN
========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

if (
    $_SESSION["rol"] !== "Ingeniero" ||
    $_SESSION["tipoAcceso"] !== "KPI"
) {
    header("Location: index.php");
    exit;
}


/* =========================================================
   FUNCIONES
========================================================= */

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


/* =========================================================
   RESUMEN GENERAL
========================================================= */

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


/* =========================================================
   TIEMPO PROMEDIO DE RESPUESTA
========================================================= */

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


/* =========================================================
   TIEMPO PROMEDIO DE SOLUCIÓN
========================================================= */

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


/* =========================================================
   TIEMPO PROMEDIO DE ESPERA
========================================================= */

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


/* =========================================================
   OBTENER AL INGENIERO ENCARGADO DE KPI
   SEGÚN SUS CREDENCIALES
========================================================= */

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


/* =========================================================
   KPI POR INGENIERO
   SE EXCLUYE AUTOMÁTICAMENTE AL ENCARGADO DE KPI
========================================================= */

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


/* =========================================================
   CONSULTA DE TICKETS
========================================================= */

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


/* =========================================================
   HISTORIAL
========================================================= */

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


/* =========================================================
   AGRUPAR HISTORIAL
========================================================= */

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


/* =========================================================
   INGENIEROS
========================================================= */

$stmt = $conexion->query("
    SELECT
        IdIngeniero,
        Nombre
    FROM ingenieros
    ORDER BY IdIngeniero ASC
");

$ingenieros =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
   Los ingenieros que aparecen en el historial
   son los de Gestión.
   El encargado de KPI no se muestra.
*/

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


/* =========================================================
   USUARIO DE LA SESIÓN
========================================================= */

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

/* =========================================================
   GENERAL
========================================================= */

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #E7F3FE;
    color: #032645;
}


/* =========================================================
   ENCABEZADO
========================================================= */

.header-kpi {

    width: 100%;

    min-height: 82px;

    padding: 15px 34px;

    background: linear-gradient(
        110deg,
        #075DA6 0%,
        #167BC4 55%,
        #369DF7 100%
    );

    color: white;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    box-shadow:
        0 4px 12px rgba(3,38,69,.15);
}


/* =========================================================
   PARTE IZQUIERDA
========================================================= */

.header-contenido {

    display: flex;

    align-items: center;

    gap: 14px;

    min-width: 0;
}


/* =========================================================
   CONTENEDOR DEL ICONO
========================================================= */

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


/* =========================================================
   INFORMACIÓN DEL HEADER
========================================================= */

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


/* =========================================================
   PARTE DERECHA
========================================================= */

.acciones-header {

    display: flex;

    align-items: center;

    justify-content: flex-end;

    gap: 18px;

    flex-shrink: 0;
}


/* =========================================================
   BOTÓN CERRAR SESIÓN
========================================================= */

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


/* =========================================================
   CONTENEDOR
========================================================= */

.container-kpi {

    width: 92%;

    max-width: 1200px;

    margin: 35px auto 50px;
}


/* =========================================================
   PRESENTACIÓN
========================================================= */

.presentacion {

    background: white;

    padding: 25px;

    border-radius: 14px;

    box-shadow:
        0 4px 14px rgba(0,0,0,.08);

    margin-bottom: 25px;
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


/* =========================================================
   TÍTULOS
========================================================= */

.titulo-seccion {

    margin: 25px 0 15px;

    color: #075DA6;

    font-size: 20px;
}


/* =========================================================
   RESUMEN
========================================================= */

.resumen-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

    margin-bottom: 30px;
}


.card-resumen {

    background: white;

    padding: 25px;

    border-radius: 14px;

    box-shadow:
        0 4px 14px rgba(0,0,0,.08);

    border-left:
        6px solid #369DF7;
}


.card-resumen:nth-child(2) {
    border-left-color: #8EC8FA;
}


.card-resumen:nth-child(3) {
    border-left-color: #075DA6;
}


.card-resumen h3 {

    margin: 0 0 12px;

    color: #075DA6;

    font-size: 15px;
}


.numero-resumen {

    color: #032645;

    font-size: 32px;

    font-weight: bold;
}


/* =========================================================
   MENÚ KPI
========================================================= */

.menu-kpi {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

    margin-bottom: 25px;
}


.boton-seccion {

    width: 100%;

    min-height: 190px;

    padding: 24px 20px;

    border:
        1px solid #BADDFC;

    border-radius: 12px;

    background: white;

    color: #075DA6;

    cursor: pointer;

    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    text-align: center;

    box-shadow:
        0 4px 14px rgba(0,0,0,.08);

    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease,
        border-color .2s ease;
}


.boton-seccion:hover {

    transform:
        translateY(-4px);

    background: #F7FBFF;

    border-color: #8EC8FA;

    box-shadow:
        0 8px 20px rgba(3,38,69,.12);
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


/* =========================================================
   PANELES
========================================================= */

.seccion-panel {

    display: none;

    background: white;

    padding: 25px;

    border-radius: 14px;

    box-shadow:
        0 4px 14px rgba(0,0,0,.08);

    margin-bottom: 30px;
}


.seccion-panel.mostrar {
    display: block;
}


/* =========================================================
   ENCABEZADO DE LOS PANELES
========================================================= */

.encabezado-panel {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 20px;
}


.encabezado-panel h2 {

    margin: 0;

    color: #075DA6;

    font-size: 21px;
}


.btn-cerrar-seccion {

    border: none;

    background: #E7F3FE;

    color: #075DA6;

    padding: 8px 14px;

    border-radius: 7px;

    font-weight: bold;

    cursor: pointer;

    transition: .2s;
}


.btn-cerrar-seccion:hover {
    background: #BADDFC;
}


/* =========================================================
   TARJETAS DE TIEMPO
========================================================= */

.grid-tiempos {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;
}


.card-tiempo {

    background: #F7FBFF;

    border:
        1px solid #BADDFC;

    border-radius: 12px;

    padding: 22px;

    transition: .2s;
}


.card-tiempo:hover {

    transform:
        translateY(-3px);

    box-shadow:
        0 6px 18px rgba(3,38,69,.10);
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
}


.valor-tiempo {

    color: #032645;

    font-size: 24px;

    font-weight: bold;
}


/* =========================================================
   KPI POR INGENIERO
========================================================= */

.grid-ingenieros {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 20px;
}


.card-ingeniero {

    background: #F7FBFF;

    border:
        1px solid #BADDFC;

    border-radius: 12px;

    padding: 22px;

    transition: .2s;
}


.card-ingeniero:hover {

    transform:
        translateY(-3px);

    box-shadow:
        0 6px 18px rgba(3,38,69,.10);
}


.card-ingeniero h3 {

    margin: 0 0 12px;

    color: #075DA6;
}


.kpi-ingeniero {

    color: #032645;

    font-size: 24px;

    font-weight: bold;
}


.card-ingeniero p {

    margin-bottom: 0;

    color: #536879;

    font-size: 13px;
}


/* =========================================================
   HISTORIAL
========================================================= */

.bloque-ingeniero {
    margin-bottom: 15px;
}


.boton-historial {

    width: 100%;

    padding: 15px 18px;

    border: none;

    border-radius: 9px;

    background: #E7F3FE;

    color: #075DA6;

    font-weight: bold;

    text-align: left;

    cursor: pointer;

    display: flex;

    align-items: center;

    justify-content: space-between;
}


.boton-historial:hover {
    background: #BADDFC;
}


.contenido-historial {
    display: none;
    padding: 12px 0 0;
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

    border-radius: 8px;

    background: white;

    color: #032645;

    font-weight: bold;

    text-align: left;

    cursor: pointer;

    display: flex;

    align-items: center;

    justify-content: space-between;
}


.boton-ticket:hover {
    background: #F7FBFF;
}


.contenido-ticket {
    display: none;
    padding: 10px 15px 20px;
}


.contenido-ticket.mostrar {
    display: block;
}


/* =========================================================
   TIMELINE
========================================================= */

.timeline {

    margin-left: 8px;

    padding-left: 20px;

    border-left:
        3px solid #8EC8FA;
}


.movimiento {

    padding: 15px;

    margin-bottom: 12px;

    background: #F7FBFF;

    border:
        1px solid #BADDFC;

    border-radius: 9px;
}


.movimiento-fecha {

    margin-bottom: 7px;

    color: #075DA6;

    font-size: 13px;

    font-weight: bold;
}


.movimiento-estado {
    margin-bottom: 7px;
}


.movimiento-usuario {

    color: #536879;

    font-size: 13px;
}


.movimiento-comentario {

    margin-top: 8px;

    color: #253B50;

    line-height: 1.5;
}


/* =========================================================
   ESTADOS
========================================================= */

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


/* =========================================================
   BARRA DE BÚSQUEDA DE TICKETS
========================================================= */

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


/* =========================================================
   TABLA
========================================================= */

.tabla-contenedor {

    background: white;

    padding: 25px;

    border-radius: 14px;

    box-shadow:
        0 4px 14px rgba(0,0,0,.08);

    overflow-x: auto;
}


.tabla-tickets {

    width: 100%;

    min-width: 900px;

    border-collapse: collapse;
}


.tabla-tickets th {

    padding: 13px;

    background: #075DA6;

    color: white;

    text-align: left;

    font-size: 14px;
}


.tabla-tickets td {

    padding: 13px;

    border-bottom:
        1px solid #BADDFC;

    color: #253B50;

    font-size: 14px;
}


.tabla-tickets tr:hover td {
    background: #F7FBFF;
}


/* =========================================================
   NOMBRE DEL INGENIERO
========================================================= */

.nombre-ingeniero-tabla {

    color: #075DA6;

    font-weight: 700;

    background: #E7F3FE;

    border-radius: 6px;

    padding: 5px 8px;

    display: inline-block;

    white-space: nowrap;
}


.sin-ingeniero {

    color: #8A94A0;

    font-style: italic;

    font-size: 13px;
}


/* =========================================================
   MENSAJE SIN RESULTADOS
========================================================= */

.fila-sin-resultados td {

    text-align: center;

    padding: 30px !important;

    color: #7A8794;

    font-style: italic;

    background: #FAFCFE;
}


/* =========================================================
   BOTÓN VER
========================================================= */

.btn-ver {

    display: inline-block;

    padding: 7px 12px;

    background: #369DF7;

    color: white;

    border-radius: 7px;

    text-decoration: none;

    font-size: 13px;

    font-weight: bold;

    transition: .2s;
}


.btn-ver:hover {
    background: #075DA6;
}


/* =========================================================
   RESPONSIVE
========================================================= */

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

</style>

</head>


<body>


<!-- =========================================================
     ENCABEZADO
========================================================= -->

<header class="header-kpi">


    <div class="header-contenido">


        <!-- CONTENEDOR DEL ICONO -->

        <div class="logo-contenedor">

            <img
                src="img/administracion.png"
                alt="Sistema KPI"
                class="logo-kpi"
            >

        </div>


        <div class="informacion-header">

            <h1 class="titulo-header">
                Sistema KPI
            </h1>


            <p class="subtitulo-header">

                <span class="texto-rol">
                    Ingeniero:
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
                src="img/apagar.png"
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


<!-- =========================================================
     PRESENTACIÓN
========================================================= -->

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


<!-- =========================================================
     RESUMEN
========================================================= -->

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


<!-- =========================================================
     INFORMACIÓN KPI
========================================================= -->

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
            src="img/cronografo.png"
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
            src="img/kpi.png"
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
            src="img/historial-de-pedidos.png"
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


<!-- =========================================================
     TIEMPOS
========================================================= -->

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
                src="img/hora.png"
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
                src="img/hora.png"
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
                src="img/hora.png"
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


<!-- =========================================================
     KPI POR INGENIERO
========================================================= -->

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
                        src="img/empresario.png"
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


<!-- =========================================================
     HISTORIAL
========================================================= -->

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


<!-- =========================================================
     CONSULTA DE TICKETS
========================================================= -->

<h2 class="titulo-seccion">
    Consulta de tickets
</h2>


<section class="tabla-contenedor">


    <!-- =====================================================
         BÚSQUEDA Y FILTRO
    ====================================================== -->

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
                            href="detalle_ticket.php?ticket=<?= urlencode(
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

/* =========================================================
   MOSTRAR SECCIÓN
========================================================= */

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


/* =========================================================
   CERRAR SECCIÓN
========================================================= */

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


/* =========================================================
   HISTORIAL POR INGENIERO
========================================================= */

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


/* =========================================================
   TICKET DEL HISTORIAL
========================================================= */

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


/* =========================================================
   BÚSQUEDA Y FILTRO DE TICKETS
========================================================= */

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


        /*
         * Búsqueda por similitud:
         * si el texto escrito aparece
         * dentro de cualquiera de los
         * datos de la fila, se muestra.
         */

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


/* =========================================================
   EVENTOS DEL FILTRO
========================================================= */

inputBusqueda.addEventListener(
    "input",
    filtrarTickets
);


filtroEstado.addEventListener(
    "change",
    filtrarTickets
);


/* =========================================================
   ENTER EN LA BÚSQUEDA
========================================================= */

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