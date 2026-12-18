<?php

session_start();
require_once __DIR__ . "/../includes/auth.php";

requerirAccesoOperativo();

require_once __DIR__ . "/../includes/conexion.php";

$paginaRegreso =
    $_SESSION["rol"] === "Administrador"
        ? "../CSRF/admin.php"
        : "../CSRF/ingeniero.php";

$sql = "
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        u.Nombre AS Solicitante,
        u.Correo AS Correo,
        u.Area AS Area,
        p.Descripcion AS Problema,
        t.IdEstado,
        e.Descripcion AS Estado,
        t.IdIngeniero,
        i.Nombre AS Ingeniero

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN problema p
        ON t.IdProblema = p.IdProblema

    LEFT JOIN estadoticket e
        ON t.IdEstado = e.IdEstado

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    ORDER BY CAST(t.NumeroTicket AS UNSIGNED) ASC
";


try {

    $consulta = $conexion->prepare($sql);
    $consulta->execute();

    $tickets = $consulta->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die(
        "Error al consultar los tickets: " .
        htmlspecialchars($e->getMessage())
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

    <title>
        Consulta de Tickets | Sistema KPI
    </title>

    <style>

:root{
    --azul:#369DF7;
    --azul-oscuro:#075DA6;
    --azul-claro:#8EC8FA;
    --azul-suave:#BADDFC;
    --azul-profundo:#032645;
    --fondo:#E7F3FE;
    --blanco:#FFFFFF;
    --gris:#667085;
    --gris-claro:#F8FBFF;
    --borde:#DCEEFF;
}

*{
    box-sizing:border-box;
}

html{
    scroll-behavior:smooth;
}

body{
    margin:0;
    min-height:100vh;
    font-family:Arial,Helvetica,sans-serif;
    color:var(--azul-profundo);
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
    position:relative;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    padding:20px 5%;
    color:#FFFFFF;
    background:
        linear-gradient(
            120deg,
            #032645 0%,
            #075DA6 48%,
            #369DF7 100%
        );
    box-shadow:
        0 4px 14px
        rgba(3,38,69,.12);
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

.encabezado-principal{
    position:relative;
    z-index:2;
    display:flex;
    align-items:center;
    min-width:0;
    gap:0;
}

.logo{
    width:58px;
    height:58px;
    margin-right:16px;
    padding:10px;
    flex-shrink:0;
    object-fit:contain;
    border:1px solid rgba(255,255,255,.18);
    border-radius:15px;
    background:rgba(255,255,255,.12);
    box-shadow:
        0 8px 18px rgba(3,38,69,.20),
        inset 0 1px 0 rgba(255,255,255,.15);
}

.encabezado-info{
    min-width:0;
}

header h1{
    margin:0;
    font-size:25px;
    line-height:1.2;
    letter-spacing:.15px;
}

header p{
    margin:5px 0 0;
    color:#DCEEFF;
    font-size:14px;
    font-weight:500;
    line-height:1.2;
}

.sesion{
    position:relative;
    z-index:3;
    text-align:right;
    font-size:13px;
}

.usuario{
    color:rgba(255,255,255,.92);
    font-weight:700;
}

.salir{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    margin-top:10px;
    padding:10px 16px;
    border:1px solid rgba(255,255,255,.65);
    border-radius:10px;
    color:var(--azul-oscuro);
    background:rgba(255,255,255,.96);
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    box-shadow:
        0 5px 14px
        rgba(3,38,69,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.salir:hover{
    background:#FFFFFF;
    transform:translateY(-2px);
    box-shadow:
        0 8px 18px
        rgba(3,38,69,.22);
}

.salir img{
    width:18px;
    height:18px;
    object-fit:contain;
}


/* =========================================================
   CONTENEDOR
========================================================= */

.contenedor{
    width:92%;
    max-width:1500px;
    margin:34px auto 52px;
}


/* =========================================================
   PANEL PRINCIPAL
========================================================= */

.panel{
    background:#FFFFFF;
    border:1px solid #DCEEFF;
    border-radius:14px;
    box-shadow:
        0 6px 20px
        rgba(3,38,69,.08);
    overflow:hidden;
}


/* =========================================================
   ENCABEZADO DEL PANEL
========================================================= */

.encabezado-panel{
    position:relative;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    padding:20px 28px;
    color:#FFFFFF;
    background:
        linear-gradient(
            135deg,
            #032645 0%,
            #075DA6 55%,
            #369DF7 100%
        );
    overflow:hidden;
}

.encabezado-panel:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:-65px;
    top:-95px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.10);
    box-shadow:
        0 0 0 25px rgba(255,255,255,.025),
        0 0 0 50px rgba(255,255,255,.018);
}

.titulo-panel{
    position:relative;
    z-index:1;
    display:flex;
    align-items:center;
    gap:14px;
}

.titulo-panel img{
    width:42px;
    height:42px;
    padding:7px;
    object-fit:contain;
    border:1px solid rgba(255,255,255,.18);
    border-radius:11px;
    background:rgba(255,255,255,.10);
}

.titulo-panel h2{
    margin:0;
    font-size:21px;
    line-height:1.25;
    font-weight:700;
}

.titulo-panel p{
    margin:5px 0 0;
    font-size:13px;
    line-height:1.4;
    color:rgba(255,255,255,.84);
}


/* =========================================================
   CONTENIDO
========================================================= */

.contenido-panel{
    padding:22px 24px;
}

.barra-superior{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:18px;
    margin-bottom:18px;
}

.descripcion{
    margin:0;
    color:var(--gris);
    font-size:14px;
    line-height:1.5;
}


/* =========================================================
   BOTÓN REGRESAR
========================================================= */

.boton-regresar{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 16px;
    border:1px solid transparent;
    border-radius:10px;
    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );
    color:#FFFFFF;
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    white-space:nowrap;
    box-shadow:
        0 4px 10px
        rgba(7,93,166,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton-regresar:hover{
    background:
        linear-gradient(
            135deg,
            #075DA6,
            #032645
        );
    transform:translateY(-2px);
    box-shadow:
        0 7px 15px
        rgba(7,93,166,.24);
}


/* =========================================================
   TABLA
========================================================= */

.tabla-contenedor{
    width:100%;
    padding:0;
    overflow-x:auto;
    border:1px solid #DCEEFF;
    border-radius:12px;
    background:#FFFFFF;
}

table{
    width:100%;
    min-width:1100px;
    border-collapse:separate;
    border-spacing:0;
    background:#FFFFFF;
}

thead th{
    padding:12px 13px;
    background:
        linear-gradient(
            135deg,
            #032645 0%,
            #075DA6 55%,
            #369DF7 100%
        );
    color:#FFFFFF;
    text-align:left;
    font-size:13px;
    font-weight:700;
    line-height:1.3;
    border:none;
    white-space:nowrap;
}

thead th:first-child{
    border-top-left-radius:11px;
}

thead th:last-child{
    border-top-right-radius:11px;
}

tbody td{
    padding:11px 13px;
    background:#FFFFFF;
    color:#253B50;
    font-size:13px;
    line-height:1.4;
    border-bottom:1px solid #E7F3FE;
    vertical-align:middle;
}

tbody tr{
    transition:
        background .18s ease,
        box-shadow .18s ease;
}

tbody tr:hover td{
    background:#F8FBFF;
}

tbody tr:last-child td{
    border-bottom:none;
}

tbody td:first-child{
    color:#075DA6;
    font-weight:700;
    white-space:nowrap;
}


/* =========================================================
   ESTADOS
========================================================= */

.estado{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:5px 10px;
    border-radius:8px;
    font-size:12px;
    font-weight:700;
    white-space:nowrap;
}

.abierto{
    background:#E7F3FE;
    border:1px solid #BADDFC;
    color:#075DA6;
}

.atendiendo{
    background:#FFF4D6;
    border:1px solid #F2D58A;
    color:#946000;
}

.cerrado{
    background:#E4F5E9;
    border:1px solid #B9DFC2;
    color:#247A3B;
}

.sin-estado{
    background:#F1F3F5;
    border:1px solid #D9DEE3;
    color:#667085;
}


/* =========================================================
   INGENIERO
========================================================= */

.sin-asignar{
    color:#8A94A0;
    font-size:12px;
    font-style:italic;
}


/* =========================================================
   BOTÓN DETALLE
========================================================= */

.boton-detalle{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    min-width:76px;
    padding:8px 13px;
    border:1px solid transparent;
    border-radius:8px;
    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );
    color:#FFFFFF;
    text-decoration:none;
    font-size:12.5px;
    font-weight:700;
    line-height:1;
    white-space:nowrap;
    box-shadow:
        0 4px 10px
        rgba(7,93,166,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton-detalle:hover{
    background:
        linear-gradient(
            135deg,
            #075DA6,
            #032645
        );
    transform:translateY(-2px);
    box-shadow:
        0 7px 15px
        rgba(7,93,166,.24);
}

.boton-detalle img{
    width:17px;
    height:17px;
    object-fit:contain;
}


/* =========================================================
   SIN REGISTROS
========================================================= */

.sin-registros{
    padding:40px 20px;
    text-align:center;
    color:var(--gris);
    background:#FAFCFE;
    border:1px solid #DCEEFF;
    border-radius:10px;
    font-size:14px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width:900px){

    header{
        padding:18px 5%;
    }

    .encabezado-panel{
        padding:20px 22px;
    }

    .contenido-panel{
        padding:22px;
    }

    .barra-superior{
        align-items:flex-start;
        flex-direction:column;
    }

    .boton-regresar{
        width:100%;
    }
}

@media (max-width:700px){

    header{
        align-items:flex-start;
        flex-direction:column;
        gap:16px;
    }

    .encabezado-principal{
        width:100%;
    }

    .sesion{
        width:100%;
        text-align:left;
    }

    .salir{
        width:100%;
        max-width:170px;
    }

    .contenedor{
        width:94%;
        margin:24px auto 40px;
    }

    .encabezado-panel{
        align-items:flex-start;
        flex-direction:column;
    }

    .titulo-panel{
        align-items:flex-start;
    }
}

@media (max-width:480px){

    header{
        padding:14px 15px;
    }

    .logo{
        width:50px;
        height:50px;
        margin-right:12px;
    }

    header h1{
        font-size:20px;
    }

    header p{
        font-size:12.5px;
    }

    .contenedor{
        width:94%;
    }

    .panel{
        border-radius:12px;
    }

    .encabezado-panel{
        padding:18px;
    }

    .titulo-panel img{
        width:38px;
        height:38px;
    }

    .titulo-panel h2{
        font-size:18px;
    }

    .titulo-panel p{
        font-size:12px;
    }

    .contenido-panel{
        padding:18px;
    }

    .descripcion{
        font-size:13px;
    }

    .boton-regresar{
        width:100%;
    }

    .tabla-contenedor{
        border-radius:10px;
    }
}



.encabezado-ordenable{
    cursor:pointer;
    user-select:none;
    white-space:nowrap;
    transition:background-color .2s ease, color .2s ease;
}

.encabezado-ordenable:hover{
    background-color:#E7F3FE;
    color:#075DA6;
}

.indicador-orden{
    display:inline-block;
    width:16px;
    height:16px;
    margin-left:6px;
    vertical-align:middle;
    position:relative;
}

.indicador-orden::before{
    content:"↕";
    color:#9DA0A3;
    font-size:13px;
    font-weight:600;
}

.encabezado-ordenable.ascendente .indicador-orden::before{
    content:"↑";
    color:#075DA6;
}

.encabezado-ordenable.descendente .indicador-orden::before{
    content:"↓";
    color:#075DA6;
}
.buscador-tickets{
    display:flex;
    align-items:center;
    gap:14px;
    margin-bottom:22px;
    padding:16px 18px;
    background:#F8FBFF;
    border:1px solid #DCEEFF;
    border-radius:12px;
}

.buscador-icono{
    width:22px;
    height:22px;
    object-fit:contain;
    flex-shrink:0;
}

.buscador-contenido{
    flex:1;
    min-width:0;
}

.buscador-label{
    display:block;
    margin-bottom:6px;
    color:#032645;
    font-size:13px;
    font-weight:700;
}

.buscador-input{
    width:100%;
    height:42px;
    padding:0 14px;
    border:1px solid #BADDFC;
    border-radius:9px;
    background:#FFFFFF;
    color:#253B50;
    font-size:14px;
    outline:none;
    transition:border-color .18s ease, box-shadow .18s ease;
}

.buscador-input::placeholder{
    color:#9DA0A3;
}

.buscador-input:focus{
    border-color:#369DF7;
    box-shadow:0 0 0 3px rgba(54,157,247,.12);
}

.buscador-resultado{
    min-width:105px;
    color:#075DA6;
    font-size:12px;
    font-weight:700;
    text-align:right;
    white-space:nowrap;
}

.sin-resultados{
    display:none;
    padding:28px 18px;
    color:#667085;
    font-size:14px;
    text-align:center;
}

@media (max-width:700px){


.buscador-tickets{
        align-items:stretch;
        flex-direction:column;
        gap:10px;
    }

    .buscador-resultado{
        text-align:left;
    }

}

.filtros-tickets{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
    margin-bottom:22px;
}

.filtro-ticket{
    padding:9px 15px;
    border:1px solid #DCEEFF;
    border-radius:9px;
    background:#FFFFFF;
    color:#075DA6;
    font-size:13px;
    font-weight:700;
    cursor:pointer;
    transition:
        background .18s ease,
        border-color .18s ease,
        color .18s ease,
        box-shadow .18s ease;
}

.filtro-ticket:hover{
    border-color:#8EC8FA;
    background:#E7F3FE;
}

.filtro-ticket.activo{
    border-color:#075DA6;
    background:#075DA6;
    color:#FFFFFF;
    box-shadow:0 4px 10px rgba(7,93,166,.16);
}

@media (max-width:480px){

    .filtros-tickets{
        display:grid;
        grid-template-columns:repeat(2,1fr);
    }

    .filtro-ticket{
        width:100%;
    }

}

.sin-resultados{
    display:none;
}

.sin-resultados td{
    padding:0 !important;
    border-bottom:none !important;
}

.sin-resultados-contenido{
    display:flex;
    align-items:center;
    justify-content:center;
    flex-direction:column;
    gap:7px;
    min-height:180px;
    padding:30px 20px;
    color:#667085;
    text-align:center;
}

.sin-resultados-icono{
    width:32px;
    height:32px;
    object-fit:contain;
    opacity:.65;
    margin-bottom:4px;
}

.sin-resultados-contenido strong{
    color:#032645;
    font-size:15px;
}

.sin-resultados-contenido span{
    max-width:420px;
    font-size:13px;
}
</style>

</head>


<body>


<header>


    <div class="encabezado-principal">

        <img
            src="../assets/img/boleto.png"
            alt="Tickets"
            class="logo"
        >


        <div>

            <h1>
                Sistema de Gestión
            </h1>

            <p>
                Solicitudes de Atención y Obtención de KPI's
            </p>

        </div>

    </div>


    <div class="sesion">


        <a
            class="salir"
            href="../CSRF/logout.php"
        >

            <img
                src="../assets/img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar sesión

        </a>

    </div>


</header>


<main class="contenedor">


    <section class="panel">


        <div class="encabezado-panel">


            <div class="titulo-panel">

                <img
                    src="../assets/img/boleto.png"
                    alt="Consulta de tickets"
                >


                <div>

                    <h2>
                        Consulta de Tickets
                    </h2>

                    <p>
                        Consulta las solicitudes registradas y revisa su información detallada.
                    </p>

                </div>

            </div>


        </div>


        <div class="contenido-panel">


            <div class="barra-superior">


                <p class="descripcion">

                    Consulta el solicitante, área, problema, estado e ingeniero
                    asignado de cada solicitud registrada.

                </p>


                <a
                    href="<?= htmlspecialchars($paginaRegreso) ?>"
                    class="boton-regresar"
                >

                    ← Regresar

                </a>


            </div>



            <div class="buscador-tickets">

                <img
                    src="../assets/img/ticket-estado.png"
                    alt="Buscar"
                    class="buscador-icono"
                >

                <div class="buscador-contenido">

                    <label
                        for="buscarTickets"
                        class="buscador-label"
                    >
                        Buscar tickets
                    </label>

                    <input
                        type="search"
                        id="buscarTickets"
                        class="buscador-input"
                        placeholder="Busca por ticket, solicitante, correo, área, problema, estado o ingeniero..."
                        autocomplete="off"
                    >

                </div>

                <span
                    id="resultadoBusqueda"
                    class="buscador-resultado"
                >
                    <?= count($tickets) ?> tickets
                </span>

            </div>


            <div class="filtros-tickets">

                <button
                    type="button"
                    class="filtro-ticket activo"
                    data-estado="todos"
                >
                    Todos
                </button>

                <button
                    type="button"
                    class="filtro-ticket"
                    data-estado="abierto"
                >
                    Abiertos
                </button>

                <button
                    type="button"
                    class="filtro-ticket"
                    data-estado="atendiendo"
                >
                    Atendiéndose
                </button>

                <button
                    type="button"
                    class="filtro-ticket"
                    data-estado="cerrado"
                >
                    Cerrados
                </button>

            </div>

            <div class="tabla-contenedor">


                <?php if (count($tickets) > 0): ?>


                    <table>


                        <thead>

                            <tr>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="0"
                                >
                                    Ticket
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="1"
                                >
                                    Solicitante
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="2"
                                >
                                    Correo
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="3"
                                >
                                    Área
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="4"
                                >
                                    Problema
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="5"
                                >
                                    Estado
                                    <span class="indicador-orden"></span>
                                </th>

                                <th
                                    class="encabezado-ordenable"
                                    data-columna="6"
                                >
                                    Ingeniero
                                    <span class="indicador-orden"></span>
                                </th>

                                <th>
                                    Acción
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($tickets as $ticket): ?>


                            <?php

                            /*
                             * El estado actual se toma directamente
                             * de tickets.IdEstado.
                             *
                             * 3 = Abierto
                             * 1 = Atendiéndose
                             * 2 = Cerrado
                             */

                            $idEstado = (int)(
                                $ticket["IdEstado"] ?? 0
                            );


                            if ($idEstado === 3) {

                                $textoEstado = "Ticket abierto";

                                $claseEstado = "abierto";

                            } elseif ($idEstado === 1) {

                                $textoEstado = "Ticket atendiéndose";

                                $claseEstado = "atendiendo";

                            } elseif ($idEstado === 2) {

                                $textoEstado = "Ticket cerrado";

                                $claseEstado = "cerrado";

                            } else {

                                $textoEstado = "Sin estado";

                                $claseEstado = "sin-estado";

                            }

                            ?>


                            <tr class="fila-ticket">


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["NumeroTicket"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Solicitante"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Correo"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Area"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ticket["Problema"] ?? ""
                                    ) ?>

                                </td>


                                <td>

                                    <span
                                        class="estado <?= htmlspecialchars(
                                            $claseEstado
                                        ) ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $textoEstado
                                        ) ?>

                                    </span>

                                </td>


                                <td>

                                    <?php if (
                                        !empty($ticket["Ingeniero"])
                                    ): ?>

                                        <?= htmlspecialchars(
                                            $ticket["Ingeniero"]
                                        ) ?>

                                    <?php else: ?>

                                        <span class="sin-asignar">
                                            Sin asignar
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <a
                                        href="detalle_ticket.php?ticket=<?= urlencode($ticket["NumeroTicket"]) ?>"
                                        class="boton-detalle"
                                    >

                                        <img
                                            src="../assets/img/ojo.png"
                                            alt=""
                                        >

                                        Ver detalle

                                    </a>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        <tr id="sinResultados" class="sin-resultados">
                            <td colspan="8">
                                <div class="sin-resultados-contenido">
                                    <img
                                        src="../assets/img/ticket-estado.png"
                                        alt=""
                                        class="sin-resultados-icono"
                                    >
                                    <strong>No se encontraron tickets</strong>
                                    <span>
                                        Intenta cambiar el filtro o modificar el texto de búsqueda.
                                    </span>
                                </div>
                            </td>
                        </tr>

                        </tbody>


                    </table>


                <?php else: ?>


                    <div class="sin-registros">

                        No hay tickets registrados.

                    </div>


                <?php endif; ?>


            </div>


        </div>


    </section>


</main>



<script>

document.addEventListener("DOMContentLoaded", function(){

    const buscador =
        document.getElementById("buscarTickets");

    const resultado =
        document.getElementById("resultadoBusqueda");

    const filas =
        Array.from(
            document.querySelectorAll(".fila-ticket")
        );

    const filtros =
        document.querySelectorAll(".filtro-ticket");

    const encabezados =
        document.querySelectorAll(".encabezado-ordenable");

    const sinResultados =
        document.getElementById("sinResultados");

    if (
        !buscador ||
        !resultado ||
        filas.length === 0
    ) {
        return;
    }

    let estadoActual = "todos";

    let columnaOrden =
        null;

    let direccionOrden =
        "ascendente";


    function obtenerTextoCelda(
        fila,
        columna
    ){

        const celda =
            fila.cells[columna];

        if (!celda) {
            return "";
        }

        return celda.textContent
            .trim()
            .toLowerCase();

    }


    function ordenarFilas(){

        if (columnaOrden === null) {
            return;
        }

        filas.sort(function(a, b){

            let valorA =
                obtenerTextoCelda(
                    a,
                    columnaOrden
                );

            let valorB =
                obtenerTextoCelda(
                    b,
                    columnaOrden
                );


            if (columnaOrden === 0) {

                const numeroA =
                    parseInt(
                        valorA.replace(/\D/g, ""),
                        10
                    ) || 0;

                const numeroB =
                    parseInt(
                        valorB.replace(/\D/g, ""),
                        10
                    ) || 0;

                if (numeroA < numeroB) {
                    return direccionOrden === "ascendente"
                        ? -1
                        : 1;
                }

                if (numeroA > numeroB) {
                    return direccionOrden === "ascendente"
                        ? 1
                        : -1;
                }

                return 0;
            }


            const comparacion =
                valorA.localeCompare(
                    valorB,
                    "es",
                    {
                        numeric: true,
                        sensitivity: "base"
                    }
                );

            return direccionOrden === "ascendente"
                ? comparacion
                : -comparacion;

        });


        const tbody =
            document.querySelector(
                "table tbody"
            );

        if (!tbody) {
            return;
        }

        filas.forEach(function(fila){
            tbody.appendChild(fila);
        });

    }


    function actualizarIndicadores(){

        encabezados.forEach(function(encabezado){

            encabezado.classList.remove(
                "ascendente",
                "descendente"
            );

        });


        if (columnaOrden === null) {
            return;
        }


        encabezados.forEach(function(encabezado){

            const columna =
                parseInt(
                    encabezado.dataset.columna,
                    10
                );

            if (columna === columnaOrden) {

                encabezado.classList.add(
                    direccionOrden
                );

            }

        });

    }


    function actualizarTickets(){

        const texto =
            buscador.value
                .toLowerCase()
                .trim();

        let visibles = 0;


        filas.forEach(function(fila){

            const contenido =
                fila.textContent
                    .toLowerCase();

            const estado =
                fila.querySelector(".estado");

            let coincideEstado = true;


            if (estadoActual !== "todos") {

                coincideEstado =
                    estado &&
                    estado.classList.contains(
                        estadoActual
                    );

            }


            const coincideTexto =
                contenido.includes(texto);


            const mostrar =
                coincideEstado &&
                coincideTexto;


            fila.style.display =
                mostrar ? "" : "none";


            if (mostrar) {
                visibles++;
            }

        });


        resultado.textContent =
            visibles +
            (
                visibles === 1
                    ? " ticket"
                    : " tickets"
            );


        if (sinResultados) {

            sinResultados.style.display =
                visibles === 0
                    ? "table-row"
                    : "none";

        }

    }


    encabezados.forEach(function(encabezado){

        encabezado.addEventListener(
            "click",
            function(){

                const nuevaColumna =
                    parseInt(
                        this.dataset.columna,
                        10
                    );


                if (
                    columnaOrden ===
                    nuevaColumna
                ) {

                    direccionOrden =
                        direccionOrden ===
                        "ascendente"
                            ? "descendente"
                            : "ascendente";

                } else {

                    columnaOrden =
                        nuevaColumna;

                    direccionOrden =
                        "ascendente";

                }


                ordenarFilas();

                actualizarIndicadores();

            }
        );

    });


    buscador.addEventListener(
        "input",
        actualizarTickets
    );


    filtros.forEach(function(filtro){

        filtro.addEventListener(
            "click",
            function(){

                filtros.forEach(function(item){

                    item.classList.remove(
                        "activo"
                    );

                });


                this.classList.add(
                    "activo"
                );


                estadoActual =
                    this.dataset.estado;


                actualizarTickets();

            }
        );

    });


});

</script>

</body>

</html>
