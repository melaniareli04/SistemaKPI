<?php

session_start();

require_once __DIR__ . "/../includes/auth.php";

requerirAdministrador();

$esAdministrador = true;


require_once __DIR__ . "/../includes/conexion.php";


/* =========================================
   PÁGINA DE REGRESO
========================================= */

$paginaRegresar = "../CSRF/admin.php";


/* =========================================
   CONSULTAR INGENIEROS
========================================= */

try {

    $sql = "
        SELECT
            IdIngeniero,
            Nombre,
            Correo
        FROM ingenieros
        ORDER BY IdIngeniero ASC
    ";

    $stmt = $conexion->query($sql);

    $ingenieros =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $ingenieros = [];

    $error =
        "No fue posible obtener los ingenieros.";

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
        Gestión de Ingenieros | Sistema KPI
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
   ENCABEZADO PRINCIPAL
========================================================= */

header{
    position:relative;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
    padding:22px 4%;
    color:#FFFFFF;
    background:
        linear-gradient(
            120deg,
            #032645 0%,
            #075DA6 48%,
            #369DF7 100%
        );
    box-shadow:
        0 6px 24px
        rgba(3,38,69,.20);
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
}

.logo{
    width:58px;
    height:58px;
    margin-right:16px;
    padding:9px;
    flex-shrink:0;
    object-fit:contain;
    border:1px solid rgba(255,255,255,.18);
    border-radius:15px;
    background:rgba(255,255,255,.12);
    box-shadow:
        0 8px 18px rgba(3,38,69,.20),
        inset 0 1px 0 rgba(255,255,255,.15);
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


/* =========================================================
   SESIÓN
========================================================= */

.sesion{
    position:relative;
    z-index:3;
    text-align:right;
    font-size:13px;
}

.etiqueta-usuario{
    margin-bottom:4px;
    color:rgba(255,255,255,.76);
    font-size:12px;
}

.usuario{
    color:#FFFFFF;
    font-size:14px;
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
   CONTENEDOR PRINCIPAL
========================================================= */

main{
    width:92%;
    max-width:1200px;
    margin:34px auto 52px;
}


/* =========================================================
   PANEL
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
    padding:22px 28px;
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
   BOTÓN REGRESAR
========================================================= */

.boton-regresar{
    position:relative;
    z-index:2;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 16px;
    border:1px solid rgba(255,255,255,.65);
    border-radius:10px;
    background:rgba(255,255,255,.96);
    color:var(--azul-oscuro);
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    white-space:nowrap;
    box-shadow:
        0 5px 14px
        rgba(3,38,69,.14);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton-regresar:hover{
    background:#FFFFFF;
    transform:translateY(-2px);
    box-shadow:
        0 8px 18px
        rgba(3,38,69,.20);
}


/* =========================================================
   CONTENIDO
========================================================= */

.contenido-panel{
    padding:22px 24px;
}


/* =========================================================
   BARRA SUPERIOR
========================================================= */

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
   BOTÓN AGREGAR
========================================================= */

.boton-agregar{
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

.boton-agregar:hover{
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

.boton-agregar img{
    width:18px;
    height:18px;
    object-fit:contain;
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
    min-width:600px;
    border-collapse:separate;
    border-spacing:0;
    background:#FFFFFF;
}

thead th{
    padding:12px 14px;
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
    padding:11px 14px;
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
    width:80px;
    color:#075DA6;
    font-weight:700;
}


/* =========================================================
   MENSAJE
========================================================= */

.mensaje{
    padding:18px 20px;
    border:1px solid #DCEEFF;
    border-radius:10px;
    background:#FAFCFE;
    color:var(--gris);
    font-size:14px;
    line-height:1.5;
    text-align:center;
}


/* =========================================================
   CORREO SIN REGISTRO
========================================================= */

.tabla-contenedor span[style*="8B95A1"]{
    display:inline-flex;
    align-items:center;
    padding:5px 9px;
    border:1px solid #E1E6EB;
    border-radius:7px;
    background:#F5F7F9;
    color:#7A8794 !important;
    font-size:12px !important;
    font-style:italic;
}


/* =========================================================
   PIE
========================================================= */

.pie-panel{
    display:flex;
    justify-content:flex-end;
    margin-top:22px;
    padding-top:18px;
    border-top:1px solid #E7F3FE;
}

.pie-panel span{
    color:var(--gris) !important;
    font-size:13px !important;
}

.pie-panel strong{
    color:#075DA6;
    font-weight:700;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width:850px){

    header{
        align-items:flex-start;
        flex-direction:column;
        padding:18px 5%;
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

    .encabezado-panel{
        align-items:flex-start;
        flex-direction:column;
    }

    .boton-regresar{
        align-self:flex-start;
    }

    .contenido-panel{
        padding:22px;
    }

    .barra-superior{
        align-items:flex-start;
        flex-direction:column;
    }

    .boton-agregar{
        width:100%;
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

    main{
        width:94%;
        margin:24px auto 40px;
    }

    .panel{
        border-radius:12px;
    }

    .encabezado-panel{
        padding:18px;
    }

    .titulo-panel{
        align-items:flex-start;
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

    .boton-regresar,
    .boton-agregar{
        width:100%;
    }

    .tabla-contenedor{
        border-radius:10px;
    }

}


/* =========================================================
   ACCIONES DE INGENIEROS
========================================================= */

.boton-accion{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:78px;
    padding:8px 12px;
    margin-right:6px;
    border-radius:8px;
    font-size:12px;
    font-weight:600;
    text-decoration:none;
    transition:
        background .2s ease,
        transform .2s ease,
        box-shadow .2s ease;
    box-sizing:border-box;
}

.boton-editar{
    color:#075DA6;
    background:#E7F3FE;
    border:1px solid #BADDFC;
}

.boton-editar:hover{
    color:#FFFFFF;
    background:#075DA6;
    border-color:#075DA6;
    transform:translateY(-1px);
    box-shadow:0 4px 10px rgba(7,93,166,.20);
}

.boton-eliminar{
    color:#FFFFFF;
    background:
        linear-gradient(
            135deg,
            #075DA6,
            #032645
        );
    border:1px solid #075DA6;
    box-shadow:
        0 4px 10px rgba(7,93,166,.14);
}

.boton-eliminar:hover{
    color:#FFFFFF;
    background:
        linear-gradient(
            135deg,
            #032645,
            #075DA6
        );
    border-color:#032645;
    transform:translateY(-1px);
    box-shadow:
        0 6px 13px rgba(7,93,166,.20);
}

.icono-accion{
    width:16px;
    height:16px;
    object-fit:contain;
    flex-shrink:0;
}
</style>

</head>


<body>


<!-- =====================================================
     ENCABEZADO PRINCIPAL
====================================================== -->

<header>


    <div class="encabezado-principal">

        <img
            src="../assets/img/discusion.png"
            alt="Gestión"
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


    <!-- SESIÓN -->

    <div class="sesion">

        <div class="etiqueta-usuario">

            Administrador:

        </div>


        <div class="usuario">

            <?= htmlspecialchars(
                $_SESSION["usuario"] ?? "Administrador",
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>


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


<!-- =====================================================
     CONTENIDO PRINCIPAL
====================================================== -->

<main>


    <section class="panel">


        <!-- ENCABEZADO DEL PANEL -->

        <div class="encabezado-panel">


            <div class="titulo-panel">

                <img
                    src="../assets/img/discusion.png"
                    alt="Gestión de ingenieros"
                >


                <div>

                    <h2>
                        Gestión de Ingenieros
                    </h2>

                    <p>
                        Consulta y administra los ingenieros registrados en el sistema.
                    </p>

                </div>

            </div>


            <a
                href="<?= htmlspecialchars(
                    $paginaRegresar,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                class="boton-regresar"
            >

                ← Regresar

            </a>


        </div>


        <!-- CONTENIDO DEL PANEL -->

        <div class="contenido-panel">


            <!-- BARRA SUPERIOR -->

            <div class="barra-superior">


                <p class="descripcion">

                    En esta sección puedes consultar los ingenieros
                    registrados y agregar nuevos integrantes al sistema.

                </p>


                <a
                    href="agregar_ingeniero.php"
                    class="boton-agregar"
                >

                    <img
                        src="../assets/img/agregar-usuario.png"
                        alt=""
                    >

                    Agregar ingeniero

                </a>


            </div>


            <!-- MENSAJE DE ERROR -->

            <?php if (isset($error)): ?>


                <div class="mensaje">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>


            <?php elseif (count($ingenieros) === 0): ?>


                <div class="mensaje">

                    No hay ingenieros registrados.

                </div>


            <?php else: ?>


                <!-- TABLA -->

                <div class="tabla-contenedor">


                    <table>


                        <thead>

                            <tr>

                                <th>
                                    ID
                                </th>

                                <th>
                                    Nombre
                                </th>

                                <th>
                                    Correo electrónico
                                </th>
                                <th>
                                    Acciones
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach (
                            $ingenieros
                            as $ingeniero
                        ): ?>


                            <tr>


                                <td>

                                    <?= htmlspecialchars(
                                        $ingeniero["IdIngeniero"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $ingeniero["Nombre"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>


                                <td>

                                    <?php if (
                                        !empty(
                                            $ingeniero["Correo"]
                                        )
                                    ): ?>

                                        <?= htmlspecialchars(
                                            $ingeniero["Correo"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    <?php else: ?>

                                        <span
                                            style="
                                                color:#8B95A1;
                                                font-style:italic;
                                            "
                                        >
                                            Sin correo registrado
                                        </span>

                                    <?php endif; ?>

                                </td>



                                <td>
                                    <a
                                        href="editar_ingeniero.php?id=<?= urlencode($ingeniero["IdIngeniero"]) ?>"
                                        class="boton-accion boton-editar"
                                    >
                                        <img
                                            src="../assets/img/editar.png"
                                            alt=""
                                            class="icono-accion"
                                        >
                                        Editar
                                    </a>

                                    <a
                                        href="eliminar_ingeniero.php?id=<?= urlencode($ingeniero["IdIngeniero"]) ?>"
                                        class="boton-accion boton-eliminar"
                                        onclick="return confirm('¿Deseas eliminar este ingeniero?');"
                                    >
                                        <img
                                            src="../assets/img/apagar.png"
                                            alt=""
                                            class="icono-accion"
                                        >
                                        Eliminar
                                    </a>
                                </td>

</tr>


                        <?php endforeach; ?>


                        </tbody>


                    </table>


                </div>


            <?php endif; ?>


            <!-- PIE -->

            <div class="pie-panel">

                <span style="
                    color: var(--gris);
                    font-size: 13px;
                ">

                    Total de ingenieros:
                    <strong>
                        <?= count($ingenieros) ?>
                    </strong>

                </span>

            </div>


        </div>


    </section>


</main>


</body>

</html>
