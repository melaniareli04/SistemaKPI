<?php

session_start();

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

$esAdministrador =
    $_SESSION["rol"] === "Administrador" &&
    $_SESSION["tipoAcceso"] === "Administrador";

$esIngenieroGestion =
    $_SESSION["rol"] === "Ingeniero" &&
    $_SESSION["tipoAcceso"] === "Gestion";

if (!$esAdministrador && !$esIngenieroGestion) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";


/* =========================================
   PÁGINA DE REGRESO
========================================= */

if ($esAdministrador) {

    $paginaRegresar = "admin.php";

} else {

    $paginaRegresar = "ingeniero.php";

}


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

    $ingenieros = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $ingenieros = [];

    $error = "No fue posible obtener los ingenieros.";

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

    <title>Gestión de Ingenieros | Sistema KPI</title>


    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-claro: #8EC8FA;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;

            --fondo: #E7F3FE;

            --blanco: #FFFFFF;

            --gris: #536879;

            --borde: #D7EAF8;

        }


        * {

            box-sizing: border-box;

        }


        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            color: var(--azul-profundo);

            background: var(--fondo);

        }


        /* =========================================
           ENCABEZADO
        ========================================= */

        header {

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            color: var(--blanco);

            padding: 22px 5%;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 25px;

            box-shadow:
                0 4px 12px
                rgba(3, 38, 69, .15);

        }


        .encabezado-principal {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .logo {

            width: 48px;

            height: 48px;

            object-fit: contain;

        }


        header h1 {

            margin: 0;

            font-size: 24px;

            font-weight: 700;

        }


        header p {

            margin: 5px 0 0;

            font-size: 14px;

            opacity: .95;

        }


        /* =========================================
           SESIÓN
        ========================================= */

        .sesion {

            text-align: right;

            font-size: 14px;

        }


        .etiqueta-usuario {

            font-size: 13px;

            color: #DCEEFF;

            margin-bottom: 3px;

        }


        .usuario {

            font-size: 15px;

            font-weight: 700;

            color: var(--blanco);

        }


        /* =========================================
           CERRAR SESIÓN
        ========================================= */

        .salir {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            margin-top: 10px;

            padding: 9px 16px;

            border-radius: 8px;

            color: var(--azul-oscuro);

            background: var(--blanco);

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            transition:
                background .2s ease,
                color .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .salir:hover {

            background: #F4FAFF;

            color: var(--azul-oscuro);

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(3, 38, 69, .15);

        }


        .salir img {

            width: 18px;

            height: 18px;

            object-fit: contain;

        }


        /* =========================================
           CONTENEDOR PRINCIPAL
        ========================================= */

        main {

            width: 92%;

            max-width: 1200px;

            margin: 35px auto 45px;

        }


        /* =========================================
           PANEL
        ========================================= */

        .panel {

            background: var(--blanco);

            border-radius: 14px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            overflow: hidden;

        }


        /* =========================================
           ENCABEZADO DEL PANEL
        ========================================= */

        .encabezado-panel {

            background: var(--azul-oscuro);

            color: var(--blanco);

            padding: 22px 28px;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

        }


        .titulo-panel {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .titulo-panel img {

            width: 38px;

            height: 38px;

            object-fit: contain;

        }


        .titulo-panel h2 {

            margin: 0;

            font-size: 21px;

            font-weight: 700;

        }


        .titulo-panel p {

            margin: 5px 0 0;

            font-size: 13px;

            color: #DCEEFF;

        }


        /* =========================================
           BOTÓN REGRESAR EN ENCABEZADO DEL PANEL
        ========================================= */

        .boton-regresar {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 9px 16px;

            border-radius: 8px;

            background: var(--blanco);

            color: var(--azul-oscuro);

            border: none;

            text-decoration: none;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .boton-regresar:hover {

            background: #F4FAFF;

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(3, 38, 69, .15);

        }


        /* =========================================
           CONTENIDO
        ========================================= */

        .contenido-panel {

            padding: 28px;

        }


        /* =========================================
           BARRA DE BOTONES
        ========================================= */

        .barra-superior {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            margin-bottom: 22px;

        }


        .descripcion {

            margin: 0;

            color: var(--gris);

            font-size: 14px;

            line-height: 1.5;

        }


        .grupo-botones {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 9px;

            flex-wrap: wrap;

        }


        /* =========================================
           BOTONES
        ========================================= */

        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 10px 15px;

            border-radius: 8px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        .boton img {

            width: 18px;

            height: 18px;

            object-fit: contain;

        }


        /* =========================================
           AGREGAR
        ========================================= */

        .boton-agregar {

            background: var(--azul);

            color: var(--blanco);

        }


        .boton-agregar:hover {

            background: var(--azul-oscuro);

            transform: translateY(-2px);

            box-shadow:
                0 5px 12px
                rgba(7, 93, 166, .20);

        }


        /* =========================================
           EDITAR
        ========================================= */

        .boton-editar {

            background: #E7F3FE;

            color: var(--azul-oscuro);

            border: 1px solid var(--azul-suave);

        }


        .boton-editar:hover {

            background: #D8EDFC;

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(7, 93, 166, .12);

        }


        /* =========================================
           BORRAR
        ========================================= */

        .boton-borrar {

            background: #FFF1F1;

            color: #B42318;

            border: 1px solid #F5C2C0;

        }


        .boton-borrar:hover {

            background: #FFE1E1;

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(180, 35, 24, .12);

        }


        /* =========================================
           TABLA
        ========================================= */

        .tabla-contenedor {

            overflow-x: auto;

            border:
                1px solid
                var(--borde);

            border-radius: 10px;

        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 700px;

        }


        thead th {

            padding: 14px 16px;

            background: var(--azul-oscuro);

            color: var(--blanco);

            text-align: left;

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

        }


        tbody td {

            padding: 15px 16px;

            border-bottom:
                1px solid
                var(--borde);

            color: #34495E;

            font-size: 14px;

        }


        tbody tr:last-child td {

            border-bottom: none;

        }


        tbody tr {

            transition:
                background .2s ease;

        }


        tbody tr:hover {

            background: #F4FAFF;

        }


        tbody td:first-child {

            color: var(--azul-oscuro);

            font-weight: 700;

            width: 80px;

        }


        tbody td:nth-child(3) {

            color: #34495E;

        }


        /* =========================================
           SELECCIÓN
        ========================================= */

        .seleccion {

            width: 55px;

            text-align: center;

        }


        .radio-ingeniero {

            width: 17px;

            height: 17px;

            cursor: pointer;

            accent-color: var(--azul);

        }


        /* =========================================
           MENSAJE
        ========================================= */

        .mensaje {

            padding: 16px 18px;

            border:
                1px solid
                var(--azul-suave);

            border-radius: 10px;

            background: #F7FBFF;

            color: var(--gris);

            font-size: 14px;

            text-align: center;

        }


        /* =========================================
           PIE
        ========================================= */

        .pie-panel {

            margin-top: 24px;

            padding-top: 20px;

            border-top:
                1px solid
                var(--borde);

            display: flex;

            justify-content: flex-end;

        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 850px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                text-align: left;

            }


            .encabezado-panel {

                align-items: flex-start;

                flex-direction: column;

            }


            .boton-regresar {

                align-self: flex-start;

            }


            .contenido-panel {

                padding: 20px;

            }


            .barra-superior {

                align-items: flex-start;

                flex-direction: column;

            }


            .grupo-botones {

                width: 100%;

                justify-content: flex-start;

            }


            .boton {

                flex: 1;

            }

        }


        @media (max-width: 550px) {

            .grupo-botones {

                display: grid;

                grid-template-columns: 1fr 1fr;

                width: 100%;

            }


            .boton {

                width: 100%;

            }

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
            src="img/discusion.png"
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

            <?php if ($esAdministrador): ?>

                Administrador:

            <?php else: ?>

                Ingeniero:

            <?php endif; ?>

        </div>


        <div class="usuario">

            <?= htmlspecialchars(
                $_SESSION["usuario"],
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>


        <a
            class="salir"
            href="logout.php"
        >

            <img
                src="img/apagar.png"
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


        <!-- =================================================
             ENCABEZADO DEL PANEL
        ================================================== -->

        <div class="encabezado-panel">


            <!-- TÍTULO Y DESCRIPCIÓN -->

            <div class="titulo-panel">

                <img
                    src="img/discusion.png"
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


            <!-- BOTÓN REGRESAR
                 AHORA ESTÁ AFUERA DE titulo-panel
                 Y SE VA A LA DERECHA -->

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


        <!-- =================================================
             CONTENIDO DEL PANEL
        ================================================== -->

        <div class="contenido-panel">


            <!-- BARRA SUPERIOR -->

            <div class="barra-superior">


                <p class="descripcion">

                    En esta sección puedes consultar los ingenieros registrados,
                    agregar nuevos integrantes o administrar los existentes.

                </p>


                <div class="grupo-botones">


                    <?php if ($esAdministrador || $esIngenieroGestion): ?>


                        <!-- AGREGAR -->

                        <a
                            href="agregar_ingeniero.php"
                            class="boton boton-agregar"
                        >

                            <img
                                src="img/agregar-usuario.png"
                                alt=""
                            >

                            Agregar ingeniero

                        </a>


                        <!-- EDITAR -->

                        <button
                            type="button"
                            class="boton boton-editar"
                            onclick="editarIngeniero()"
                        >

                            <span style="font-size:16px;">
                                ✏️
                            </span>

                            Editar

                        </button>


                        <!-- BORRAR -->

                        <button
                            type="button"
                            class="boton boton-borrar"
                            onclick="borrarIngeniero()"
                        >

                            <span style="font-size:16px;">
                                🗑️
                            </span>

                            Borrar

                        </button>


                    <?php endif; ?>


                </div>


            </div>


            <!-- =================================================
                 MENSAJE DE ERROR
            ================================================== -->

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


                <!-- =================================================
                     TABLA
                ================================================== -->

                <div class="tabla-contenedor">


                    <table>


                        <thead>

                            <tr>

                                <th class="seleccion">

                                    Seleccionar

                                </th>

                                <th>

                                    ID

                                </th>

                                <th>

                                    Nombre

                                </th>

                                <th>

                                    Correo electrónico

                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($ingenieros as $ingeniero): ?>


                            <tr>


                                <td class="seleccion">

                                    <input
                                        type="radio"
                                        name="ingenieroSeleccionado"
                                        class="radio-ingeniero"
                                        value="<?= htmlspecialchars(
                                            $ingeniero["IdIngeniero"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                    >

                                </td>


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

                                    <?= htmlspecialchars(
                                        $ingeniero["Correo"] ?? "",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>


                    </table>


                </div>


            <?php endif; ?>


            <!-- =================================================
                 PIE
            ================================================== -->

            <div class="pie-panel">

                <span style="
                    color: var(--gris);
                    font-size: 13px;
                ">

                    Selecciona un ingeniero para editarlo o eliminarlo.

                </span>

            </div>


        </div>


    </section>


</main>


<!-- =====================================================
     JAVASCRIPT
====================================================== -->

<script>


/* =========================================
   OBTENER INGENIERO SELECCIONADO
========================================= */

function obtenerIngenieroSeleccionado() {

    const seleccionado =
        document.querySelector(
            'input[name="ingenieroSeleccionado"]:checked'
        );

    if (!seleccionado) {

        alert(
            "Selecciona un ingeniero antes de realizar esta acción."
        );

        return null;

    }

    return seleccionado.value;

}


/* =========================================
   EDITAR INGENIERO
========================================= */

function editarIngeniero() {

    const id = obtenerIngenieroSeleccionado();

    if (!id) {

        return;

    }

    window.location.href =
        "editar_ingeniero.php?id=" +
        encodeURIComponent(id);

}


/* =========================================
   BORRAR INGENIERO
========================================= */

function borrarIngeniero() {

    const id = obtenerIngenieroSeleccionado();

    if (!id) {

        return;

    }


    const confirmar = confirm(
        "¿Estás segura de que deseas eliminar al ingeniero seleccionado?"
    );


    if (!confirmar) {

        return;

    }


    window.location.href =
        "eliminar_ingeniero.php?id=" +
        encodeURIComponent(id);

}


</script>


</body>

</html>