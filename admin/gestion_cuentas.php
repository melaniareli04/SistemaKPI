<?php

session_start();

require_once __DIR__ . "/../includes/auth.php";

requerirAdministrador();

$esAdministrador = true;

require_once __DIR__ . "/../includes/conexion.php";


/* =========================================
   CONSULTAR CUENTAS
========================================= */

try {

    $sql = "
        SELECT
            c.IdCuenta,
            c.Usuario,
            c.Rol,
            c.TipoAcceso,
            i.Nombre AS Ingeniero
        FROM cuentas_acceso c
        LEFT JOIN ingenieros i
            ON c.IdIngeniero = i.IdIngeniero
        ORDER BY c.IdCuenta ASC
    ";

    $stmt = $conexion->query($sql);

    $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $cuentas = [];

    $error = "No fue posible obtener las cuentas de acceso.";

}


/* =========================================
   CONFIGURACIÓN DE SESIÓN
========================================= */

$paginaRegresar = "../CSRF/admin.php";

$textoRegresar = "← Regresar al panel de administrador";

$tipoUsuario = "Administrador";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Gestión de Cuentas | Sistema KPI</title>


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
}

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

header::before{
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

header::after{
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
    backdrop-filter:blur(5px);
}

.titulo-header{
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
    min-width:100px;
    padding:10px 15px;
    border:1px solid rgba(255,255,255,.65);
    border-radius:10px;
    background:rgba(255,255,255,.96);
    color:var(--azul);
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    box-shadow:
        0 5px 14px rgba(3,38,69,.16);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.salir img{
    width:18px;
    height:18px;
    object-fit:contain;
}

.salir:hover{
    transform:translateY(-2px);
    background:#FFFFFF;
    box-shadow:
        0 8px 18px rgba(3,38,69,.22);
}


/* =========================================================
   CONTENEDOR PRINCIPAL
========================================================= */

main{
    position:relative;
    width:92%;
    max-width:1250px;
    margin:28px auto 44px;
}

.panel{
    position:relative;
    overflow:hidden;
    background:
        linear-gradient(
            145deg,
            #FFFFFF 0%,
            #F8FBFF 100%
        );
    border:1px solid var(--borde);
    border-radius:16px;
    box-shadow:
        0 8px 28px rgba(3,38,69,.09);
}

.panel::before{
    content:"";
    position:absolute;
    width:240px;
    height:240px;
    right:-120px;
    top:-120px;
    border-radius:50%;
    background:rgba(54,157,247,.055);
    pointer-events:none;
}


/* =========================================================
   ENCABEZADO DEL PANEL
========================================================= */

.encabezado-panel{
    position:relative;
    z-index:1;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    padding:20px 26px;
    background:
        linear-gradient(
            145deg,
            #F8FBFF 0%,
            #FFFFFF 100%
        );
    border-bottom:1px solid var(--borde);
}

.titulo-panel{
    display:flex;
    align-items:center;
    gap:13px;
    min-width:0;
}

.titulo-panel img{
    width:44px;
    height:44px;
    padding:7px;
    object-fit:contain;
    border-radius:11px;
    background:
        linear-gradient(
            135deg,
            #369DF7,
            #075DA6
        );
    box-shadow:
        0 6px 14px rgba(7,93,166,.18);
}

.titulo-panel h2{
    margin:0;
    color:var(--oscuro);
    font-size:21px;
    line-height:1.25;
}

.boton-regresar{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    padding:10px 15px;
    border:1px solid var(--borde);
    border-radius:9px;
    background:#FFFFFF;
    color:var(--azul);
    text-decoration:none;
    font-size:12.5px;
    font-weight:700;
    box-shadow:
        0 4px 11px rgba(3,38,69,.06);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton-regresar:hover{
    transform:translateX(-2px);
    background:var(--fondo);
    box-shadow:
        0 7px 15px rgba(3,38,69,.10);
}


/* =========================================================
   CONTENIDO
========================================================= */

.contenido-panel{
    position:relative;
    z-index:1;
    padding:22px 24px;
}

.barra-acciones{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:18px;
    margin-bottom:18px;
}

.descripcion{
    margin:0;
    color:var(--gris);
    font-size:13px;
    line-height:1.55;
}

.boton{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    padding:10px 16px;
    border:1px solid transparent;
    border-radius:9px;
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
    box-shadow:
        0 5px 13px rgba(7,93,166,.18);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        background .2s ease;
}

.boton:hover{
    background:
        linear-gradient(
            135deg,
            #075DA6,
            #032645
        );
    transform:translateY(-2px);
    box-shadow:
        0 8px 17px rgba(7,93,166,.24);
}


/* =========================================================
   TABLA
========================================================= */

.tabla-contenedor{
    width:100%;
    overflow-x:auto;
    padding:0;
    border:1px solid var(--borde);
    border-radius:13px;
    background:#FFFFFF;
    box-shadow:
        0 5px 17px rgba(3,38,69,.06);
}

table{
    width:100%;
    min-width:850px;
    border-collapse:separate;
    border-spacing:0;
    background:#FFFFFF;
    overflow:hidden;
    border-radius:12px;
}

th{
    padding:12px 13px;
    color:#FFFFFF;
    background:
        linear-gradient(
            135deg,
            #032645 0%,
            #075DA6 55%,
            #369DF7 100%
        );
    text-align:left;
    font-size:12.5px;
    font-weight:700;
    line-height:1.3;
    white-space:nowrap;
}

th:first-child{
    border-top-left-radius:11px;
}

th:last-child{
    border-top-right-radius:11px;
}

td{
    padding:11px 13px;
    color:#253B50;
    background:#FFFFFF;
    border-bottom:1px solid #E7F3FE;
    text-align:left;
    font-size:13px;
    line-height:1.4;
    vertical-align:middle;
}

tbody tr{
    transition:
        background .18s ease;
}

tbody tr:hover td{
    background:#F8FBFF;
}

tbody tr:last-child td{
    border-bottom:none;
}

td:first-child{
    color:var(--azul);
    font-weight:700;
}

td:nth-child(2){
    color:var(--oscuro);
    font-weight:700;
}

.rol{
    display:inline-flex;
    align-items:center;
    padding:5px 9px;
    border:1px solid var(--azul4);
    border-radius:7px;
    background:var(--fondo);
    color:var(--azul);
    font-size:12px;
    font-weight:700;
}

.ingeniero{
    color:var(--azul);
    font-weight:700;
}

.sin-ingeniero{
    color:#8A94A0;
    font-size:12px;
    font-style:italic;
}


/* =========================================================
   ACCIONES
========================================================= */

.acciones{
    display:flex;
    align-items:center;
    gap:7px;
    white-space:nowrap;
}

.boton-accion{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:5px;
    padding:7px 10px;
    border-radius:7px;
    text-decoration:none;
    font-size:12px;
    font-weight:700;
    transition:
        background .2s ease,
        transform .2s ease,
        box-shadow .2s ease;
}

.boton-actualizar{
    color:var(--azul);
    background:#E7F3FE;
    border:1px solid var(--azul4);
}

.boton-actualizar:hover{
    background:#D8EDFC;
    transform:translateY(-1px);
    box-shadow:
        0 4px 9px rgba(7,93,166,.12);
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
    background:
        linear-gradient(
            135deg,
            #032645,
            #075DA6
        );
    transform:translateY(-1px);
    box-shadow:
        0 6px 13px rgba(7,93,166,.20);
}


/* =========================================================
   MENSAJES
========================================================= */

.mensaje{
    padding:16px 18px;
    border:1px solid var(--borde);
    border-radius:11px;
    color:var(--azul);
    background:#F7FBFF;
    font-size:13px;
    line-height:1.5;
}


/* =========================================================
   REGRESAR
========================================================= */

.regresar-contenedor{
    margin-top:18px;
}

.regresar{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:10px 15px;
    border:1px solid var(--borde);
    border-radius:9px;
    color:var(--azul);
    background:#FFFFFF;
    font-size:12.5px;
    font-weight:700;
    text-decoration:none;
    box-shadow:
        0 4px 11px rgba(3,38,69,.06);
    transition:
        background .2s ease,
        transform .2s ease,
        box-shadow .2s ease;
}

.regresar:hover{
    background:var(--fondo);
    transform:translateX(-2px);
    box-shadow:
        0 6px 14px rgba(3,38,69,.10);
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width:900px){

    header{
        align-items:flex-start;
        flex-direction:column;
        padding:18px 5%;
    }

    .sesion{
        width:100%;
        justify-content:space-between;
    }

    .encabezado-panel{
        align-items:flex-start;
        flex-direction:column;
    }

    .barra-acciones{
        align-items:flex-start;
        flex-direction:column;
    }

}

@media (max-width:600px){

    main{
        width:94%;
        margin:22px auto 35px;
    }

    .contenido-panel{
        padding:20px;
    }

    .encabezado-panel{
        padding:19px 20px;
    }

    .titulo-panel h2{
        font-size:19px;
    }

    .titulo-panel img{
        width:38px !important;
        height:38px !important;
    }

    .sesion{
        align-items:flex-start;
        flex-direction:column;
    }

    .salir{
        width:100%;
    }

    .boton{
        width:100%;
    }

    .barra-acciones{
        width:100%;
    }

    .acciones{
        align-items:flex-start;
        flex-direction:column;
    }

    .boton-accion{
        width:100%;
    }

}

@media (max-width:480px){

    header h1{
        font-size:21px;
    }

    header p{
        font-size:12px;
    }

    .logo{
        width:50px;
        height:50px;
    }

    .contenido-panel{
        padding:17px;
    }

    .encabezado-panel{
        padding:17px;
    }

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
            src="../assets/img/agregar-usuario.png"
            alt="Gestión de cuentas"
            class="logo"
        >


        <div>

            <h1>
                Gestión de Cuentas
            </h1>

            <p>
                Sistema de Gestión de Solicitudes y KPI's
            </p>

        </div>

    </div>


    <!-- SESIÓN -->

    <div class="sesion">

                <div class="etiqueta-usuario">
            <?= htmlspecialchars($tipoUsuario, ENT_QUOTES, "UTF-8") ?>:
        </div>

        <div class="usuario">
            <?= htmlspecialchars($_SESSION["usuario"], ENT_QUOTES, "UTF-8") ?>
        </div>


        <a
            class="salir"
            href="../CSRF/logout.php"
        >

            <img
                src="../assets/img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar Sesion

        </a>

    </div>


</header>


<!-- =====================================================
     CONTENIDO PRINCIPAL
====================================================== -->

<main>


    <section class="panel">


        <!-- =================================================
             ENCABEZADO DEL PANEL
        ================================================== -->

        <div class="encabezado-panel">


            <div class="titulo-panel">

                <img
                    src="../assets/img/agregar-usuario.png"
                    alt="Gestión de cuentas"
                >


                <div>

                    <h2>
                        Gestión de Cuentas de Acceso
                    </h2>

                    <p>
                        Administra las cuentas y permisos
                        de acceso al sistema.
                    </p>

                </div>

            </div>


        </div>


        <!-- =================================================
             CONTENIDO
        ================================================== -->

        <div class="contenido-panel">


            <!-- BOTÓN AGREGAR -->

            <div class="barra-acciones">

                <a
                    href="agregar_cuenta.php"
                    class="boton"
                >

                    + Agregar cuenta

                </a>

            </div>


            <!-- =================================================
                 MENSAJES
            ================================================== -->

            <?php if (isset($error)): ?>


                <div class="mensaje">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>


            <?php elseif (count($cuentas) === 0): ?>


                <div class="mensaje">

                    No hay cuentas de acceso registradas.

                </div>


            <?php else: ?>


                <!-- =================================================
                     TABLA
                ================================================== -->

                <div class="tabla-contenedor">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    ID
                                </th>

                                <th>
                                    Usuario
                                </th>

                                <th>
                                    Rol
                                </th>

                                <th>
                                    Tipo de acceso
                                </th>

                                <th>
                                    Ingeniero
                                </th>

                                <th>
                                    Acciones
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php foreach ($cuentas as $cuenta): ?>


                                <tr>


                                    <!-- ID -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $cuenta["IdCuenta"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- USUARIO -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $cuenta["Usuario"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- ROL -->

                                    <td class="rol">

                                        <?= htmlspecialchars(
                                            $cuenta["Rol"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- TIPO DE ACCESO -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $cuenta["TipoAcceso"] ?? "—",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </td>


                                    <!-- INGENIERO -->

                                    <td>

                                        <?php if (!empty($cuenta["Ingeniero"])): ?>

                                            <span class="ingeniero">

                                                <?= htmlspecialchars(
                                                    $cuenta["Ingeniero"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="sin-ingeniero">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ACCIONES -->

                                    <td>

                                        <div class="acciones">

                                            <a
                                                href="editar_cuenta.php?id=<?= urlencode($cuenta["IdCuenta"]) ?>"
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
                                                href="eliminar_cuenta.php?id=<?= urlencode($cuenta["IdCuenta"]) ?>"
                                                class="boton-accion boton-eliminar"
                                                onclick="return confirm('¿Deseas eliminar esta cuenta?');"
                                            >
                                                <img
                                                    src="../assets/img/apagar.png"
                                                    alt=""
                                                    class="icono-accion"
                                                >
                                                Eliminar
                                            </a>

                                        </div>

                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        </tbody>

                    </table>

                </div>


            <?php endif; ?>


            <!-- =================================================
                 REGRESAR
            ================================================== -->

            <div class="regresar-contenedor">

                <a
                    href="<?= htmlspecialchars(
                        $paginaRegresar,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    class="regresar"
                >

                    <?= htmlspecialchars(
                        $textoRegresar,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </a>

            </div>


        </div>

    </section>


</main>





</body>

</html>
