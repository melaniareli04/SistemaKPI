    <?php

session_start();

ob_start();
require_once "conexion.php";
ob_end_clean();

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "Ingeniero" ||
    !isset($_SESSION["tipoAcceso"]) ||
    $_SESSION["tipoAcceso"] !== "Gestion"
) {
    header("Location: index.php");
    exit;
}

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

// ============================================================
// TIEMPO PROMEDIO DE SOLUCIÓN
// ============================================================
// Se calcula directamente desde los seguimientos de estado 1.
// NO se utiliza tiemposticket.TiempoSolucion porque existen
// registros históricos que fueron calculados incorrectamente.
// ============================================================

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

// ============================================================
// FORMATO DE TIEMPO
// ============================================================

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

// ============================================================
// CALCULAR TIEMPO DEL TICKET
// ============================================================
// Para tickets cerrados se calcula exclusivamente con los
// seguimientos de estado 1.
// ============================================================

function calcularTiempoTicket($ticket)
{
    $estado = (int)$ticket["IdEstado"];

    // ========================================================
    // TICKET CERRADO
    // ========================================================

    if ($estado === 2) {

        /*
         * El valor de TiempoSolucion de tiemposticket NO se
         * utiliza aquí porque contiene registros históricos
         * incorrectos.
         *
         * El valor correcto se obtiene en la consulta principal
         * mediante seguimientos de estado 1.
         */

        if (
            isset($ticket["TiempoAtencionReal"]) &&
            $ticket["TiempoAtencionReal"] !== null
        ) {

            return (int)$ticket["TiempoAtencionReal"];
        }

        return 0;
    }

    // ========================================================
    // TICKET ATENDIÉNDOSE
    // ========================================================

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

    // ========================================================
    // TICKET ABIERTO
    // ========================================================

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

// ============================================================
// CONSULTA DE TODOS LOS TICKETS
// ============================================================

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

// ============================================================
// MOSTRAR ESTADO
// ============================================================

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

// ============================================================
// CLASE DEL ESTADO
// ============================================================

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
    --blanco:#fff;
    --gris:#667085;
}

body{
    margin:0;
    font-family:Arial,sans-serif;
    background:linear-gradient(
        135deg,
        #E7F3FE 0%,
        #f8fbff 55%,
        #E7F3FE 100%
    );
    color:var(--oscuro);
    min-height:100vh;
}

/* ENCABEZADO */

header{
    background:linear-gradient(
        135deg,
        #075DA6,
        #369DF7
    );
    color:#fff;
    padding:18px 4%;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    box-shadow:0 4px 18px rgba(3,38,69,.18);
    position:relative;
    overflow:hidden;
}

header:after{
    content:"";
    position:absolute;
    width:260px;
    height:260px;
    border-radius:50%;
    right:-90px;
    top:-150px;
    background:rgba(255,255,255,.10);
}

/* ENCABEZADO IZQUIERDO */

.encabezado-izquierdo{
    display:flex;
    align-items:center;
    position:relative;
    z-index:1;
}

.icono-administracion{
    width:52px;
    height:52px;
    margin-right:15px;
    border-radius:12px;
    background:rgba(255,255,255,.14);
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    box-shadow:0 4px 10px rgba(3,38,69,.12);
}

.icono-administracion img{
    width:35px;
    height:35px;
    object-fit:contain;
}

.encabezado-info{
    position:relative;
    z-index:1;
}

header h1{
    margin:0;
    font-size:25px;
    letter-spacing:.2px;
}

header p{
    margin:6px 0 0;
    font-size:14px;
    opacity:.94;
}

.nombre-ingeniero{
    color:#7ED9F2;
    font-weight:700;
}

/* BOTON SALIR */

.boton-salir{
    position:relative;
    z-index:2;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 16px;
    border-radius:10px;
    background:#fff;
    color:var(--azul);
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    transition:.2s;
    box-shadow:0 3px 10px rgba(0,0,0,.12);
}

.boton-salir img{
    width:18px;
    height:18px;
    object-fit:contain;
}

.boton-salir:hover{
    transform:translateY(-2px);
    background:#f4faff;
}

/* CONTENEDOR */

.contenedor{
    width:92%;
    max-width:1380px;
    margin:28px auto 45px;
}

/* SINCRONIZACION */

#estadoSincronizacion{
    display:flex;
    align-items:center;
    gap:10px;
    margin-bottom:18px;
    padding:12px 16px;
    background:rgba(255,255,255,.92);
    border:1px solid var(--azul4);
    border-left:5px solid var(--azul2);
    border-radius:12px;
    font-size:13px;
    color:var(--azul);
    box-shadow:0 5px 18px rgba(3,38,69,.07);
}

#estadoSincronizacion:before{
    content:"↻";
    font-size:17px;
    font-weight:bold;
}

/* TARJETAS */

.tarjetas{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:18px;
    margin-bottom:24px;
}

.tarjeta{
    position:relative;
    background:#fff;
    border:1px solid #dceeff;
    border-radius:16px;
    padding:21px 20px 19px;
    min-width:0;
    overflow:hidden;
    box-shadow:0 7px 22px rgba(3,38,69,.08);
    transition:transform .2s,box-shadow .2s;
}

.tarjeta:before{
    content:"";
    position:absolute;
    left:0;
    top:0;
    bottom:0;
    width:5px;
    background:var(--azul2);
}

.tarjeta:hover{
    transform:translateY(-4px);
    box-shadow:0 12px 28px rgba(3,38,69,.13);
}

.tarjeta h3{
    margin:0 0 12px;
    font-size:14px;
    color:var(--azul);
    font-weight:700;
    line-height:1.35;
}

.tarjeta .numero{
    font-size:27px;
    font-weight:800;
    color:var(--oscuro);
    line-height:1.2;
    overflow-wrap:anywhere;
}

/* MODULOS */

.modulos{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:18px;
    margin-bottom:24px;
}

.modulo{
    background:#fff;
    border:1px solid #dceeff;
    border-radius:16px;
    padding:22px;
    min-width:0;
    box-shadow:0 7px 22px rgba(3,38,69,.07);
    transition:transform .2s,box-shadow .2s;
    border-top:4px solid var(--azul2);
}

.modulo:hover{
    transform:translateY(-4px);
    box-shadow:0 12px 28px rgba(3,38,69,.12);
}

.modulo h3{
    margin:0 0 8px;
    color:var(--azul);
    font-size:17px;
}

.modulo p{
    margin:0 0 18px;
    color:var(--gris);
    font-size:13px;
    line-height:1.55;
    min-height:40px;
}

.boton-modulo{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    padding:10px 15px;
    border-radius:10px;
    background:linear-gradient(
        135deg,
        var(--azul2),
        var(--azul)
    );
    color:#fff;
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    transition:.2s;
    box-shadow:0 4px 10px rgba(54,157,247,.22);
}

.boton-modulo:hover{
    transform:translateY(-2px);
    box-shadow:0 7px 15px rgba(54,157,247,.3);
}

.boton-modulo img{
    width:32px;
    height:32px;
    object-fit:contain;
}

/* FILTROS */

.filtros{
    background:#fff;
    border:1px solid #dceeff;
    padding:17px;
    border-radius:16px;
    margin-bottom:18px;
    display:flex;
    align-items:center;
    gap:15px;
    width:100%;
    box-shadow:0 7px 22px rgba(3,38,69,.07);
}

.busqueda{
    flex:1;
    position:relative;
    min-width:0;
}

.busqueda input{
    width:100%;
    height:44px;
    padding:10px 14px 10px 40px;
    border:1px solid var(--azul4);
    border-radius:10px;
    font-size:14px;
    color:var(--oscuro);
    outline:none;
    transition:.2s;
    background:#fbfdff;
}

.busqueda input:focus{
    border-color:var(--azul2);
    box-shadow:0 0 0 4px rgba(54,157,247,.12);
    background:#fff;
}

.icono-busqueda{
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:var(--azul);
    font-size:17px;
    pointer-events:none;
}

.icono-busqueda:before{
    content:"⌕";
}

.selector-estado{
    display:flex;
    align-items:center;
    gap:9px;
    white-space:nowrap;
}

.selector-estado label{
    font-size:13px;
    font-weight:700;
    color:var(--oscuro);
}

.selector-estado select{
    height:44px;
    min-width:160px;
    padding:0 12px;
    border:1px solid var(--azul4);
    border-radius:10px;
    background:#fbfdff;
    color:var(--oscuro);
    font-size:13px;
    font-weight:700;
    outline:none;
    cursor:pointer;
}

.selector-estado select:focus{
    border-color:var(--azul2);
    box-shadow:0 0 0 4px rgba(54,157,247,.12);
}

/* TABLA */

.tabla-contenedor{
    background:#fff;
    border:1px solid #dceeff;
    border-radius:16px;
    padding:8px;
    overflow-x:auto;
    box-shadow:0 7px 22px rgba(3,38,69,.08);
}

table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:1100px;
    overflow:hidden;
}

th{
    background:var(--azul);
    color:#fff;
    padding:13px 12px;
    text-align:left;
    font-size:12px;
    letter-spacing:.2px;
}

th:first-child{
    border-radius:10px 0 0 0;
}

th:last-child{
    border-radius:0 10px 0 0;
}

td{
    padding:13px 12px;
    border-bottom:1px solid #e7eef5;
    font-size:13px;
    vertical-align:middle;
}

tbody tr{
    transition:background .15s,transform .15s;
}

tbody tr:hover{
    background:#f4faff;
}

.fila-ticket td:first-child strong{
    color:var(--azul);
    font-size:13px;
}

.fila-ticket small{
    color:#7b8794;
    font-size:11px;
}

/* ESTADOS */

.estado{
    display:inline-flex;
    align-items:center;
    padding:6px 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
    white-space:nowrap;
}

.estado-abierto{
    background:#E7F3FE;
    color:#075DA6;
    border:1px solid #8EC8FA;
}

.estado-atendiendose{
    background:#FFF5DF;
    color:#946000;
    border:1px solid #F0D08A;
}

.estado-cerrado{
    background:#E8F7EC;
    color:#247A3B;
    border:1px solid #9BD4A7;
}

.estado-sin-definir{
    background:#eee;
    color:#666;
    border:1px solid #ccc;
}

.ingeniero-atendiendo{
    color:#946000;
    font-weight:700;
}

.sin-asignar{
    color:#8b95a1;
    font-style:italic;
}

.tiempo{
    font-weight:700;
    color:var(--oscuro);
    white-space:nowrap;
}

/* BOTON */

.boton{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:8px 13px;
    border-radius:9px;
    background:linear-gradient(
        135deg,
        var(--azul2),
        var(--azul)
    );
    color:#fff;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
    transition:.2s;
    box-shadow:0 3px 8px rgba(54,157,247,.2);
    white-space:nowrap;
}

.boton:hover{
    transform:translateY(-2px);
    box-shadow:0 6px 12px rgba(54,157,247,.28);
}

.sin-resultados{
    text-align:center;
    padding:35px!important;
    color:#667085;
    font-size:14px;
}

/* RESPONSIVA */

@media(max-width:1100px){

    .tarjetas{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    .modulos{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:800px){

    header{
        padding:17px 5%;
        align-items:flex-start;
    }

    .contenedor{
        width:94%;
    }

    .tarjetas,
    .modulos{
        grid-template-columns:1fr;
    }

    .filtros{
        flex-direction:column;
        align-items:stretch;
    }

    .selector-estado{
        justify-content:space-between;
    }

    .selector-estado select{
        flex:1;
    }

    .boton-salir{
        align-self:flex-end;
    }
}

@media(max-width:520px){

    header{
        flex-direction:column;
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
        font-size:21px;
    }

    .tarjeta .numero{
        font-size:24px;
    }

    .selector-estado{
        flex-direction:column;
        align-items:stretch;
    }

    .selector-estado select{
        width:100%;
    }

    .boton-salir{
        width:100%;
        justify-content:center;
    }
}

</style>

</head>

<body>

<header>

    <div class="encabezado-izquierdo">

        <div class="icono-administracion">

            <img
                src="img/administracion.png"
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
            src="img/apagar.png"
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


    <!-- MODULOS -->

    <div class="modulos">

        <div class="modulo">

            <h3>
                Consultar tickets
            </h3>

            <p>
                Consulta y revisa las solicitudes registradas
                en el sistema.
            </p>

            <a
                href="consulta_tickets.php"
                class="boton-modulo"
            >

                <img
                    src="img/boleto.png"
                    alt="Consultar Ticket"
                >

                <span>
                    Consultar Tickets
                </span>

            </a>

        </div>


        <div class="modulo">

            <h3>
                Agregar ingeniero
            </h3>

            <p>
                Registra nuevos ingenieros que formarán parte
                del sistema.
            </p>

            <a
                href="gestion_ingenieros.php"
                class="boton-modulo"
            >

                <img
                    src="img/agregar-usuario.png"
                    alt="Agregar Ingeniero"
                >

                <span>
                    Agregar Ingeniero
                </span>

            </a>

        </div>


        <div class="modulo">

            <h3>
                Consultar ingenieros
            </h3>

            <p>
                Consulta los ingenieros registrados actualmente
                en el sistema.
            </p>

            <a
                href="gestion_cuentas.php"
                class="boton-modulo"
            >

                <img
                    src="img/discusion.png"
                    alt="Consultar Ingeniero"
                >

                <span>
                    Consultar Ingenieros
                </span>

            </a>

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
                                    ?? "Sin área"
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

                                    href="detalle_ticket.php?ticket=<?= urlencode(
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


<script>

// FILTROS DE TICKET

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const buscador =
            document.getElementById(
                "buscarUsuario"
            );

        const selectorEstado =
            document.getElementById(
                "selectorEstado"
            );

        const filas =
            document.querySelectorAll(
                ".fila-ticket"
            );

        const filaSinResultados =
            document.getElementById(
                "filaSinResultados"
            );


        function filtrarTickets() {

            const textoBusqueda =
                buscador.value
                    .trim()
                    .toLowerCase();

            const estadoSeleccionado =
                selectorEstado.value;

            let encontrados = 0;


            filas.forEach(
                function (fila) {

                    const nombre =
                        fila.dataset.nombre ||
                        "";

                    const estado =
                        parseInt(
                            fila.dataset.estado,
                            10
                        );


                    const coincideNombre =
                        textoBusqueda === "" ||
                        nombre.startsWith(
                            textoBusqueda
                        );


                    let coincideEstado =
                        false;


                    if (
                        estadoSeleccionado ===
                        "todos"
                    ) {

                        coincideEstado =
                            estado === 1 ||
                            estado === 2 ||
                            estado === 3;

                    }
                    else if (
                        estadoSeleccionado ===
                        "abiertos"
                    ) {

                        coincideEstado =
                            estado === 1 ||
                            estado === 3;

                    }
                    else if (
                        estadoSeleccionado ===
                        "cerrados"
                    ) {

                        coincideEstado =
                            estado === 2;

                    }


                    if (
                        coincideNombre &&
                        coincideEstado
                    ) {

                        fila.style.display = "";

                        encontrados++;

                    }
                    else {

                        fila.style.display =
                            "none";

                    }

                }
            );


            if (encontrados === 0) {

                filaSinResultados.style.display =
                    "";

            }
            else {

                filaSinResultados.style.display =
                    "none";

            }

        }


        buscador.addEventListener(
            "input",
            filtrarTickets
        );

        selectorEstado.addEventListener(
            "change",
            filtrarTickets
        );

        filtrarTickets();

    }
);


// SINCRONIZACION AUTOMATICA

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const estado =
            document.getElementById(
                "estadoSincronizacion"
            );

        const clave =
            "sincronizacionIngeniero";

        if (
            sessionStorage.getItem(
                clave
            ) === "1"
        ) {

            sessionStorage.removeItem(
                clave
            );

            estado.textContent =
                "Información sincronizada correctamente.";

            estado.style.color =
                "#247A3B";

            return;
        }


        sessionStorage.setItem(
            clave,
            "1"
        );

        fetch(
            "importar.php?automatico=1",
            {
                method: "GET",
                cache: "no-store"
            }
        )

        .then(
            function (respuesta) {

                if (!respuesta.ok) {

                    throw new Error(
                        "Error HTTP: " +
                        respuesta.status
                    );

                }

                return respuesta.json();

            }
        )

        .then(
            function (datos) {

                if (datos.ok) {

                    estado.textContent =
                        "Información sincronizada. Actualizando tickets...";

                    estado.style.color =
                        "#075DA6";


                    setTimeout(
                        function () {

                            location.reload();

                        },
                        500
                    );

                }
                else {

                    sessionStorage.removeItem(
                        clave
                    );

                    estado.textContent =
                        datos.mensaje ||
                        "No se pudo realizar la sincronización automática.";

                    estado.style.color =
                        "#D32F2F";

                }

            }
        )

        .catch(
            function (error) {

                console.error(
                    "Error en la sincronización automática:",
                    error
                );

                sessionStorage.removeItem(
                    clave
                );

                estado.textContent =
                    "No fue posible realizar la sincronización automática.";

                estado.style.color =
                    "#D32F2F";

            }
        );

    }
);

</script>

</body>

</html>