<?php

session_start();

require_once __DIR__ . "/../includes/auth.php";

requerirGestion();

ob_start();
require_once __DIR__ . "/../includes/conexion.php";
ob_end_clean();

// DATOS DEL INGENIERO

$idCuenta = $_SESSION["idCuenta"];
$idIngeniero = $_SESSION["idIngeniero"] ?? null;

$nombreIngeniero = "Ingeniero";

if ($idIngeniero) {

    $sqlIngeniero = "
        SELECT Nombre
        FROM ingenieros
        WHERE IdIngeniero = ?
        LIMIT 1
    ";

    $stmtIngeniero = $conexion->prepare($sqlIngeniero);
    $stmtIngeniero->execute([$idIngeniero]);

    $datosIngeniero = $stmtIngeniero->fetch(PDO::FETCH_ASSOC);

    if ($datosIngeniero) {
        $nombreIngeniero = $datosIngeniero["Nombre"];
    }
}

// FILTRO INICIAL

$filtro = $_GET["filtro"] ?? "abiertos";

// TOTAL DE TICKETS ABIERTOS

$sqlAbiertos = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado IN (1, 3)
";

$stmtAbiertos = $conexion->query($sqlAbiertos);

$totalAbiertos = (int)$stmtAbiertos->fetchColumn();

// TOTAL DE TICKETS CERRADOS

$sqlCerrados = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado = 2
";

$stmtCerrados = $conexion->query($sqlCerrados);

$totalCerrados = (int)$stmtCerrados->fetchColumn();

// TICKETS ATENDIDOS POR EL INGENIERO

$totalAtendidos = 0;

if ($idIngeniero) {

    $sqlAtendidos = "
        SELECT COUNT(*)
        FROM tickets
        WHERE IdIngeniero = ?
    ";

    $stmtAtendidos = $conexion->prepare($sqlAtendidos);

    $stmtAtendidos->execute([
        $idIngeniero
    ]);

    $totalAtendidos = (int)$stmtAtendidos->fetchColumn();
}

// TIEMPO PORMEDIO DE SOLUCION 

$tiempoPromedio = null;

if ($idIngeniero) {

    $sqlPromedio = "
        SELECT
            st.IdTicket,
            SUM(
                TIMESTAMPDIFF(
                    SECOND,
                    st.FInicio,
                    st.FFin
                )
            ) AS TiempoSegundos

        FROM seguimientoticket st

        INNER JOIN tickets t
            ON t.IdTicket = st.IdTicket

        WHERE t.IdIngeniero = ?
          AND t.IdEstado = 2
          AND st.IdEstado = 1
          AND st.FInicio IS NOT NULL
          AND st.FFin IS NOT NULL

        GROUP BY st.IdTicket
    ";

    $stmtPromedio = $conexion->prepare($sqlPromedio);

    $stmtPromedio->execute([
        $idIngeniero
    ]);

    $tiemposSolucion =
        $stmtPromedio->fetchAll(
            PDO::FETCH_ASSOC
        );

    $sumaSegundos = 0;
    $cantidadTiempos = 0;

    foreach ($tiemposSolucion as $tiempo) {

        $segundos = isset($tiempo["TiempoSegundos"])
            ? (int)$tiempo["TiempoSegundos"]
            : 0;

        if ($segundos > 0) {

            $sumaSegundos += $segundos;

            $cantidadTiempos++;
        }
    }

    if ($cantidadTiempos > 0) {

        $tiempoPromedio =
            round(
                $sumaSegundos /
                $cantidadTiempos
            );
    }
}

// FORMATO DE TIEMPO

function formatoTiempo($segundos)
{
    if (
        $segundos === null ||
        $segundos === false ||
        $segundos === ""
    ) {
        return "Sin datos";
    }

    $segundos = (int)$segundos;

    if ($segundos < 0) {
        return "0 h 0 min 0 s";
    }

    $horas = floor(
        $segundos / 3600
    );

    $minutos = floor(
        ($segundos % 3600) / 60
    );

    $segundosRestantes =
        $segundos % 60;

    return
        $horas . " h " .
        $minutos . " min " .
        $segundosRestantes . " s";
}

// TEXTO DEL TIEMPO PROMEDIO

$tiempoPromedioTexto =
    formatoTiempo(
        $tiempoPromedio
    );

// CALCULAR TIEMPO DEL TICKET 

function calcularTiempoTicket($ticket)
{
    $estado = (int)$ticket["IdEstado"];

    // TICKET CERRADO 

    if ($estado === 2) {


        if (
            isset($ticket["TiempoAtencionReal"]) &&
            $ticket["TiempoAtencionReal"] !== null
        ) {

            return (int)$ticket["TiempoAtencionReal"];
        }

        return 0;
    }

    // TICKET ATENDIENDOSE 
    if (
        $estado === 1 &&
        !empty($ticket["IdIngeniero"])
    ) {

        if (!empty($ticket["FechaCreacion"])) {

            $inicio = strtotime(
                $ticket["FechaCreacion"]
            );

            $ahora = time();

            if (
                $inicio !== false &&
                $ahora >= $inicio
            ) {

                $segundosTotales =
                    $ahora - $inicio;

                if (
                    !empty($ticket["TiempoRespuesta"])
                ) {

                    $partes = explode(
                        ":",
                        $ticket["TiempoRespuesta"]
                    );

                    if (count($partes) === 3) {

                        $horas = (int)$partes[0];
                        $minutos = (int)$partes[1];
                        $segundos = (int)$partes[2];

                        $tiempoRespuesta =
                            ($horas * 3600) +
                            ($minutos * 60) +
                            $segundos;

                        $segundosTotales -=
                            $tiempoRespuesta;
                    }
                }

                return max(
                    0,
                    $segundosTotales
                );
            }
        }
    }

    // TICKET ABIERTO 
    if ($estado === 3) {

        if (!empty($ticket["FechaCreacion"])) {

            $inicio = strtotime(
                $ticket["FechaCreacion"]
            );

            $ahora = time();

            if (
                $inicio !== false &&
                $ahora >= $inicio
            ) {

                return
                    $ahora - $inicio;
            }
        }
    }

    return 0;
}

// CONSULTAR TODOS LOS TICKETS 

$sql = "
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        t.IdEstado,
        t.IdIngeniero,
        t.Descripcion,
        t.FechaCreacion,
        t.FechaCierre,

        u.Nombre AS Solicitante,
        u.Area AS Area,
        u.Correo AS Correo,

        p.Descripcion AS Problema,

        i.Nombre AS NombreIngeniero,

        tt.TiempoRespuesta,
        tt.TiempoSolucion,
        tt.TiempoEspera,
        tt.TiempoReapertura,

        COALESCE(
            (
                SELECT
                    SUM(
                        TIMESTAMPDIFF(
                            SECOND,
                            st2.FInicio,
                            st2.FFin
                        )
                    )
                FROM seguimientoticket st2
                WHERE st2.IdTicket = t.IdTicket
                  AND st2.IdEstado = 1
                  AND st2.FInicio IS NOT NULL
                  AND st2.FFin IS NOT NULL
            ),
            0
        ) AS TiempoAtencionReal

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN problema p
        ON t.IdProblema = p.IdProblema

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    LEFT JOIN tiemposticket tt
        ON t.IdTicket = tt.IdTicket

    WHERE t.IdEstado IN (1, 2, 3)

    ORDER BY
        CAST(
            t.NumeroTicket AS UNSIGNED
        ) ASC
";

$stmt = $conexion->prepare($sql);

$stmt->execute();

$tickets = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);

// MOSTRAR ESTADO 

function mostrarEstado($ticket)
{
    $estado = (int)$ticket["IdEstado"];

    if ($estado === 3) {
        return "Ticket abierto";
    }

    if ($estado === 1) {
        return "Ticket atendiéndose";
    }

    if ($estado === 2) {
        return "Ticket cerrado";
    }

    return "Sin estado definido";
}

// CLASE DEL ESTADO 

function claseEstado($ticket)
{
    $estado = (int)$ticket["IdEstado"];

    if ($estado === 3) {
        return "estado-abierto";
    }

    if ($estado === 1) {
        return "estado-atendiendose";
    }

    if ($estado === 2) {
        return "estado-cerrado";
    }

    return "estado-sin-definir";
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
        Gestión de Tickets | Sistema KPI
    </title>

    <style>

*{
    box-sizing:border-box;
}

:root{
    --azul:#075DA6;
    --azul2:#369DF7;
    --azul3:#8EC8FA;
    --azul4:#BADDFC;
    --oscuro:#032645;
    --fondo:#E7F3FE;
    --blanco:#FFFFFF;
    --gris:#667085;
    --gris-claro:#F4F8FC;
    --borde:#DCEEFF;
    --verde:#247A3B;
    --amarillo:#946000;
}

/* =========================================================
   BASE
========================================================= */

html{
    scroll-behavior:smooth;
}

body{
    margin:0;
    min-height:100vh;
    font-family:Arial,sans-serif;
    color:var(--oscuro);
    background:
        radial-gradient(
            circle at top right,
            rgba(54,157,247,.10),
            transparent 28%
        ),
        linear-gradient(
            135deg,
            #E7F3FE 0%,
            #F8FBFF 52%,
            #E7F3FE 100%
        );
}

/* =========================================================
   ENCABEZADO
========================================================= */

header{
    position:sticky;
    top:0;
    z-index:1000;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
    padding:22px 4%;
    color:#fff;
    background:
        linear-gradient(
            120deg,
            #032645 0%,
            #075DA6 48%,
            #369DF7 100%
        );
    box-shadow:0 6px 24px rgba(3,38,69,.20);
    overflow:hidden;
}

header:before{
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

header:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:170px;
    bottom:-150px;
    border-radius:50%;
    background:rgba(255,255,255,.06);
}

.encabezado-izquierdo{
    position:relative;
    z-index:2;
    display:flex;
    align-items:center;
    min-width:0;
}

.icono-administracion{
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

.icono-administracion img{
    width:38px;
    height:38px;
    object-fit:contain;
}

.encabezado-info{
    min-width:0;
}

header h1{
    margin:0;
    font-size:26px;
    line-height:1.2;
    letter-spacing:.15px;
}

header p{
    margin:7px 0 0;
    font-size:13px;
    line-height:1.4;
    color:rgba(255,255,255,.88);
}

.nombre-ingeniero{
    color:#8EDFFF;
    font-weight:700;
}

/* =========================================================
   BOTON SALIR
========================================================= */

.boton-salir{
    position:relative;
    z-index:3;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:11px 17px;
    border:1px solid rgba(255,255,255,.65);
    border-radius:11px;
    background:rgba(255,255,255,.96);
    color:var(--azul);
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    box-shadow:0 5px 14px rgba(3,38,69,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton-salir img{
    width:18px;
    height:18px;
    object-fit:contain;
}

.boton-salir:hover{
    transform:translateY(-2px);
    background:#fff;
    box-shadow:0 8px 18px rgba(3,38,69,.22);
}

/* =========================================================
   CONTENEDOR
========================================================= */

.contenedor{
    width:92%;
    max-width:1380px;
    margin:30px auto 48px;
}

/* =========================================================
   SINCRONIZACION
========================================================= */

#estadoSincronizacion{
    position:relative;
    display:flex;
    align-items:center;
    gap:11px;
    margin-bottom:22px;
    padding:12px 16px;
    border:1px solid #DCEEFF;
    border-left:4px solid #369DF7;
    border-radius:13px;
    background:linear-gradient(90deg,#F8FBFF,#FFFFFF);
    color:#075DA6;
    font-size:13px;
    font-weight:600;
    box-shadow:0 4px 15px rgba(3,38,69,.05);
}

#estadoSincronizacion:before{
    content:"\21BB";
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:27px;
    height:27px;
    flex-shrink:0;
    border:1px solid #BADDFC;
    border-radius:50%;
    background:#E7F3FE;
    color:#075DA6;
    font-size:16px;
    font-weight:bold;
}


/* =========================================================
   TARJETAS KPI
========================================================= */

.tarjetas{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:17px;
    margin-bottom:26px;
}

.tarjeta{
    position:relative;
    min-width:0;
    min-height:126px;
    padding:20px;
    border:1px solid #DCEEFF;
    border-radius:15px;
    background:#FFFFFF;
    box-shadow:0 6px 20px rgba(3,38,69,.07);
    overflow:hidden;
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.tarjeta:before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    width:100%;
    height:4px;
    background:linear-gradient(90deg,#075DA6,#369DF7);
}

.tarjeta:after{
    content:"";
    position:absolute;
    width:86px;
    height:86px;
    right:-43px;
    bottom:-43px;
    border-radius:50%;
    background:rgba(54,157,247,.055);
}

.tarjeta:hover{
    transform:translateY(-3px);
    border-color:#8EC8FA;
    box-shadow:0 12px 27px rgba(3,38,69,.11);
}

.tarjeta h3{
    position:relative;
    z-index:1;
    margin:0 0 9px;
    color:#667085;
    font-size:11px;
    font-weight:700;
    line-height:1.35;
    text-transform:uppercase;
    letter-spacing:.55px;
}

.tarjeta .numero{
    position:relative;
    z-index:1;
    color:var(--oscuro);
    font-size:29px;
    font-weight:800;
    line-height:1.15;
    overflow-wrap:anywhere;
}


/* =========================================================
   MODULOS
========================================================= */

.modulos{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:17px;
    margin-bottom:24px;
}

.modulo{
    position:relative;
    min-width:0;
    padding:20px;
    border:1px solid #DCEEFF;
    border-radius:15px;
    background:#FFFFFF;
    box-shadow:0 6px 20px rgba(3,38,69,.07);
    overflow:hidden;
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.modulo:before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    bottom:0;
    width:4px;
    background:linear-gradient(180deg,#369DF7,#075DA6);
}

.modulo:hover{
    transform:translateY(-3px);
    border-color:#8EC8FA;
    box-shadow:0 12px 28px rgba(3,38,69,.11);
}

.modulo h3{
    margin:0 0 8px;
    color:var(--oscuro);
    font-size:17px;
    line-height:1.3;
}

.modulo p{
    min-height:40px;
    margin:0 0 15px;
    color:#667085;
    font-size:13px;
    line-height:1.55;
}

.boton-modulo{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    padding:9px 13px;
    border:1px solid rgba(54,157,247,.25);
    border-radius:10px;
    background:linear-gradient(135deg,#369DF7,#075DA6);
    color:#FFFFFF;
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    box-shadow:0 4px 10px rgba(54,157,247,.18);
    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.boton-modulo:hover{
    transform:translateY(-1px);
    box-shadow:0 7px 16px rgba(54,157,247,.28);
}

.boton-modulo img{
    width:28px;
    height:28px;
    object-fit:contain;
}


/* =========================================================
   FILTROS
========================================================= */

.filtros{
    display:flex;
    align-items:center;
    gap:11px;
    width:100%;
    margin-bottom:15px;
    padding:12px;
    border:1px solid #DCEEFF;
    border-radius:14px;
    background:#F8FBFF;
    box-shadow:0 4px 16px rgba(3,38,69,.05);
    flex-wrap:wrap;
}

.busqueda{
    position:relative;
    flex:1;
    min-width:280px;
}

.busqueda input{
    width:100%;
    height:42px;
    padding:10px 14px 10px 41px;
    border:1px solid #BADDFC;
    border-radius:10px;
    outline:none;
    background:#FFFFFF;
    color:var(--oscuro);
    font-size:14px;
    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

.busqueda input::placeholder{
    color:#98A6B5;
}

.busqueda input:focus{
    border-color:#369DF7;
    box-shadow:0 0 0 3px rgba(54,157,247,.12);
}

.icono-busqueda{
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:var(--azul);
    font-size:16px;
    pointer-events:none;
}

.icono-busqueda:before{
    content:"\1F50D";
}

.selector-estado{
    display:flex;
    align-items:center;
    gap:9px;
    white-space:nowrap;
}

.selector-estado label{
    color:var(--oscuro);
    font-size:13px;
    font-weight:700;
}

.selector-estado select{
    min-width:160px;
    height:42px;
    padding:0 12px;
    border:1px solid #BADDFC;
    border-radius:10px;
    outline:none;
    background:#FFFFFF;
    color:var(--oscuro);
    font-size:13px;
    font-weight:700;
    cursor:pointer;
    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

.selector-estado select:focus{
    border-color:#369DF7;
    box-shadow:0 0 0 3px rgba(54,157,247,.12);
}


/* =========================================================
   TABLA
========================================================= */

.tabla-contenedor{
    width:100%;
    padding:7px;
    border:1px solid #DCEEFF;
    border-radius:15px;
    background:#FFFFFF;
    overflow-x:auto;
    box-shadow:0 5px 18px rgba(3,38,69,.06);
}

table{
    width:100%;
    min-width:1100px;
    border-collapse:separate;
    border-spacing:0;
    overflow:hidden;
}

th{
    padding:13px 13px;
    border-bottom:2px solid #064D88;
    background:linear-gradient(135deg,#075DA6,#0B6EBE);
    color:#FFFFFF;
    text-align:left;
    font-size:10.5px;
    font-weight:700;
    letter-spacing:.4px;
    text-transform:uppercase;
}

th:first-child{
    border-radius:9px 0 0 0;
}

th:last-child{
    border-radius:0 9px 0 0;
}

td{
    padding:11px 13px;
    border-bottom:1px solid #E8EFF5;
    color:#334155;
    font-size:13px;
    vertical-align:middle;
}

tbody tr{
    background:#FFFFFF;
    transition:background .15s ease;
}

tbody tr:nth-child(even){
    background:#FBFDFF;
}

tbody tr:hover{
    background:#F1F8FE;
}

tbody tr:last-child td{
    border-bottom:none;
}

.fila-ticket td:first-child strong{
    color:var(--azul);
    font-size:12.5px;
}

.fila-ticket small{
    color:#7B8794;
    font-size:10.5px;
}


/* =========================================================
   ESTADOS
========================================================= */

.estado{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-height:26px;
    padding:5px 10px;
    border:1px solid transparent;
    border-radius:999px;
    font-size:10.5px;
    font-weight:700;
    line-height:1;
    letter-spacing:.1px;
    white-space:nowrap;
}

.estado-abierto{
    border-color:#8EC8FA;
    background:#E7F3FE;
    color:#075DA6;
}

.estado-atendiendose{
    border-color:#F0D08A;
    background:#FFF5DF;
    color:#946000;
}

.estado-cerrado{
    border-color:#9BD4A7;
    background:#E8F7EC;
    color:#247A3B;
}

.estado-sin-definir{
    border-color:#D4D8DC;
    background:#F1F3F5;
    color:#666;
}

.ingeniero-atendiendo{
    color:#946000;
    font-weight:700;
}

.sin-asignar{
    color:#8B95A1;
    font-style:italic;
}

.tiempo{
    color:var(--oscuro);
    font-weight:700;
    white-space:nowrap;
}

/* =========================================================
   BOTON DE TABLA
========================================================= */

.boton{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:78px;
    padding:8px 13px;
    border:1px solid rgba(54,157,247,.28);
    border-radius:9px;
    background:linear-gradient(135deg,#369DF7,#075DA6);
    color:#FFFFFF;
    text-decoration:none;
    font-size:11.5px;
    font-weight:700;
    line-height:1.2;
    white-space:nowrap;
    box-shadow:0 3px 9px rgba(54,157,247,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.boton:hover{
    transform:translateY(-2px);
    border-color:#075DA6;
    box-shadow:0 7px 15px rgba(54,157,247,.27);
}

.sin-resultados{
    padding:42px 24px!important;
    border-bottom:none!important;
    color:#667085;
    text-align:center;
    font-size:14px;
    font-weight:600;
    background:#FBFDFF!important;
}

/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width:1100px){

    .tarjetas{
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:15px;
    }

    .modulos{
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:15px;
    }

    .contenedor{
        width:92%;
    }

    .tabla-contenedor{
        padding:6px;
    }
}

@media(max-width:800px){

    header{
        align-items:flex-start;
        padding:18px 5%;
    }

    .contenedor{
        width:94%;
        margin-top:22px;
    }

    .tarjetas,
    .modulos{
        grid-template-columns:1fr;
    }

    .tarjeta{
        min-height:112px;
        padding:18px;
    }

    .modulo{
        padding:18px;
    }

    .filtros{
        flex-direction:column;
        align-items:stretch;
        gap:10px;
        padding:11px;
    }

    .busqueda{
        min-width:0;
    }

    .selector-estado{
        justify-content:space-between;
        gap:10px;
    }

    .selector-estado select{
        flex:1;
    }

    .boton-salir{
        align-self:flex-end;
    }

    .tabla-contenedor{
        border-radius:13px;
    }
}

@media(max-width:520px){

    header{
        flex-direction:column;
        gap:14px;
        padding:16px 5%;
    }

    .encabezado-izquierdo{
        width:100%;
    }

    .icono-administracion{
        width:46px;
        height:46px;
        margin-right:11px;
    }

    .icono-administracion img{
        width:30px;
        height:30px;
    }

    header h1{
        font-size:20px;
        line-height:1.25;
    }

    header p{
        font-size:11.5px;
        line-height:1.4;
    }

    .boton-salir{
        width:100%;
    }

    .tarjeta{
        min-height:108px;
        padding:17px;
    }

    .tarjeta .numero{
        font-size:25px;
    }

    .modulo{
        padding:17px;
    }

    .modulo h3{
        font-size:16px;
    }

    .selector-estado{
        flex-direction:column;
        align-items:stretch;
    }

    .selector-estado select{
        width:100%;
    }

    .boton-modulo{
        padding:9px 12px;
    }
}

</style>

</head>

<body>

<header>

    <div class="encabezado-izquierdo">

        <div class="icono-administracion">

            <img
                src="../assets/img/administracion.png"
                alt="Administración"
            >

        </div>

        <div class="encabezado-info">

            <h1>
                Sistema de Gestión
            </h1>

            <p>
                Solicitudes de Atención y Obtención de KPI's
                |
                <span class="nombre-ingeniero">
                    <?= htmlspecialchars(
                        $nombreIngeniero
                    ) ?>
                </span>
            </p>

        </div>

    </div>

    <a
        href="logout.php"
        class="boton-salir"
    >

        <img
            src="../assets/img/apagar.png"
            alt="Salir"
        >

        Cerrar sesión

    </a>

</header>

<div class="contenedor">

    <div id="estadoSincronizacion">
        Información del sistema lista.
    </div>

    <!-- TARJETAS -->

    <div class="tarjetas">

        <div class="tarjeta">

            <h3>
                Tickets abiertos
            </h3>

            <div class="numero">
                <?= $totalAbiertos ?>
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                Tickets cerrados
            </h3>

            <div class="numero">
                <?= $totalCerrados ?>
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                Tiempo promedio de solución
            </h3>

            <div class="numero">
                <?= htmlspecialchars(
                    $tiempoPromedioTexto
                ) ?>
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                Tickets atendidos
            </h3>

            <div class="numero">
                <?= $totalAtendidos ?>
            </div>

        </div>

    </div> 

    <!-- FILTROS -->

    <div class="filtros">

        <div class="busqueda">

            <span class="icono-busqueda"></span>

            <input
                type="text"
                id="buscarUsuario"
                placeholder="Buscar por nombre de usuario..."
                autocomplete="off"
            >

        </div>


        <div class="selector-estado">

            <label for="selectorEstado">
                Mostrar:
            </label>

            <select id="selectorEstado">

                <option
                    value="abiertos"
                    <?= $filtro === "abiertos"
                        ? "selected"
                        : "" ?>
                >
                    Tickets abiertos
                </option>

                <option
                    value="cerrados"
                    <?= $filtro === "cerrados"
                        ? "selected"
                        : "" ?>
                >
                    Tickets cerrados
                </option>

                <option
                    value="todos"
                    <?= $filtro === "todos"
                        ? "selected"
                        : "" ?>
                >
                    Todos los tickets
                </option>

            </select>

        </div>

    </div>


    <!-- TABLA -->

    <div class="tabla-contenedor">

        <table>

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
                        Ingeniero
                    </th>

                    <th>
                        Estado
                    </th>

                    <th>
                        Tiempo
                    </th>

                    <th>
                        Fecha de creación
                    </th>

                    <th>
                        Acción
                    </th>

                </tr>

            </thead>

            <tbody>

                <?php if (empty($tickets)): ?>

                    <tr>

                        <td
                            colspan="9"
                            class="sin-resultados"
                        >
                            No hay tickets registrados.
                        </td>

                    </tr>

                <?php else: ?>

                    <?php foreach ($tickets as $ticket): ?>

                        <?php

                        $estado =
                            (int)$ticket["IdEstado"];

                        $estadoTexto =
                            mostrarEstado(
                                $ticket
                            );

                        $claseEstado =
                            claseEstado(
                                $ticket
                            );

                        $tiempoTicket =
                            calcularTiempoTicket(
                                $ticket
                            );

                        ?>

                        <tr
                            class="fila-ticket"

                            data-nombre="<?= htmlspecialchars(
                                strtolower(
                                    $ticket["Solicitante"]
                                    ?? ""
                                )
                            ) ?>"

                            data-estado="<?= $estado ?>"
                        >

                            <td>

                                <strong>
                                    #<?= htmlspecialchars(
                                        $ticket["NumeroTicket"]
                                    ) ?>
                                </strong>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $ticket["Solicitante"]
                                    ?? "Sin nombre"
                                ) ?>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $ticket["Area"]
                                    ?? "Sin Área"
                                ) ?>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $ticket["Problema"]
                                    ?? "Sin problema"
                                ) ?>

                            </td>


                            <td>

                                <?php if (
                                    !empty(
                                        $ticket["NombreIngeniero"]
                                    )
                                ): ?>

                                    <span
                                        class="ingeniero-atendiendo"
                                    >
                                        <?= htmlspecialchars(
                                            $ticket[
                                                "NombreIngeniero"
                                            ]
                                        ) ?>
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="sin-asignar"
                                    >
                                        Sin asignar
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <span
                                    class="estado <?= $claseEstado ?>"
                                >

                                    <?= htmlspecialchars(
                                        $estadoTexto
                                    ) ?>

                                </span>

                            </td>


                            <td>

                                <span class="tiempo">

                                    <?= htmlspecialchars(
                                        formatoTiempo(
                                            $tiempoTicket
                                        )
                                    ) ?>

                                </span>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $ticket["FechaCreacion"]
                                    ?? ""
                                ) ?>

                            </td>


                            <td>

                                <a
                                    class="boton"

                                    href="../admin/detalle_ticket.php?ticket=<?= urlencode(
                                        $ticket["NumeroTicket"]
                                    ) ?>"
                                >
                                    Gestionar&nbsp; →
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>


                <tr
                    id="filaSinResultados"
                    style="display:none;"
                >

                    <td
                        colspan="9"
                        class="sin-resultados"
                    >
                        No se encontraron tickets que
                        coincidan con la búsqueda.
                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</div>


<script src="../assets/js/sincronizacion.js"></script>
<script src="../assets/js/tickets.js"></script>



</body>

</html>
