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
   CONSULTAR CUENTAS
========================================= */

try {

    $sql = "SELECT
                c.IdCuenta,
                c.Usuario,
                c.Rol,
                c.TipoAcceso,
                i.Nombre AS Ingeniero
            FROM cuentas_acceso c
            LEFT JOIN ingenieros i
                ON c.IdIngeniero = i.IdIngeniero
            ORDER BY c.IdCuenta ASC";

    $stmt = $conexion->query($sql);

    $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $cuentas = [];

    $error = "No fue posible obtener las cuentas de acceso.";

}


/* =========================================
   CONFIGURACIÓN DE SESIÓN
========================================= */

if ($esAdministrador) {

    $paginaRegresar = "admin.php";

    $textoRegresar = "← Regresar al panel de administrador";

    $tipoUsuario = "Administrador";

} else {

    $paginaRegresar = "ingeniero.php";

    $textoRegresar = "← Regresar al panel de ingeniero";

    $tipoUsuario = "Ingeniero";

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

    <title>Gestión de Cuentas | Sistema KPI</title>


    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-claro: #8EC8FA;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;

            --fondo: #E7F3FE;

            --blanco: #FFFFFF;

            --texto: #253B50;

            --gris: #536879;

            --borde: #D7EAF8;

            --rojo: #B42318;

        }


        * {

            box-sizing: border-box;

        }


        body {

            margin: 0;

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            color: var(--texto);

            background:
                radial-gradient(
                    circle at top left,
                    #FFFFFF 0%,
                    #E7F3FE 45%,
                    #D9EEFC 100%
                );

            min-height: 100vh;

        }


        /* =========================================
           ENCABEZADO
        ========================================= */

        header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 25px;

            padding: 20px 5%;

            color: var(--blanco);

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            box-shadow:
                0 4px 15px
                rgba(
                    3,
                    38,
                    69,
                    .12
                );

        }


        .encabezado-izquierdo {

            display: flex;

            align-items: center;

            gap: 14px;

        }


        /* =========================================
           ICONO DEL ENCABEZADO
        ========================================= */

        .logo {

            width: 48px;

            height: 48px;

            object-fit: contain;

            flex-shrink: 0;

        }


        .titulo-header h1 {

            margin: 0;

            font-size: 24px;

            font-weight: 700;

        }


        .titulo-header p {

            margin: 5px 0 0;

            font-size: 13px;

            opacity: .92;

        }


        /* =========================================
           SESIÓN
        ========================================= */

        .sesion {

            display: flex;

            align-items: center;

            gap: 15px;

        }


        .usuario-info {

            text-align: right;

            font-size: 13px;

            line-height: 1.4;

        }


        .usuario-info strong {

            display: block;

            font-size: 14px;

        }


        /* =========================================
           BOTÓN CERRAR SESIÓN
        ========================================= */

        .salir {

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            min-height: 40px;

            padding: 9px 15px;

            border-radius: 9px;

            color: var(--azul-oscuro);

            background: var(--blanco);

            font-size: 13px;

            font-weight: 700;

            text-decoration: none;

            transition:
                transform .2s ease,
                background .2s ease,
                box-shadow .2s ease;

        }


        .salir:hover {

            background: #E7F3FE;

            transform: translateY(-2px);

            box-shadow:
                0 5px 12px
                rgba(
                    3,
                    38,
                    69,
                    .15
                );

        }


        .salir img {

            width: 18px !important;

            height: 18px !important;

            max-width: 18px !important;

            max-height: 18px !important;

            object-fit: contain;

        }


        /* =========================================
           CONTENEDOR PRINCIPAL
        ========================================= */

        main {

            width: 92%;

            max-width: 1200px;

            margin: 35px auto;

        }


        .panel {

            background: var(--blanco);

            border-radius: 14px;

            box-shadow:
                0 4px 14px
                rgba(
                    3,
                    38,
                    69,
                    .08
                );

            overflow: hidden;

        }


        /* =========================================
           ENCABEZADO DEL PANEL
        ========================================= */

        .encabezado-panel {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            padding: 22px 28px;

            color: var(--blanco);

            background: var(--azul-oscuro);

        }


        .titulo-panel {

            display: flex;

            align-items: center;

            gap: 13px;

        }


        .titulo-panel img {

            width: 38px !important;

            height: 38px !important;

            max-width: 38px !important;

            max-height: 38px !important;

            object-fit: contain;

        }


        .titulo-panel h2 {

            margin: 0;

            font-size: 21px;

            font-weight: 700;

        }


        .titulo-panel p {

            margin: 4px 0 0;

            font-size: 13px;

            opacity: .9;

        }


        /* =========================================
           CONTENIDO
        ========================================= */

        .contenido-panel {

            padding: 28px;

        }


        /* =========================================
           BARRA DE ACCIONES
        ========================================= */

        .barra-acciones {

            display: flex;

            justify-content: flex-end;

            align-items: center;

            margin-bottom: 20px;

        }


        /* =========================================
           BOTÓN AGREGAR
        ========================================= */

        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            padding: 11px 18px;

            border: none;

            border-radius: 9px;

            color: var(--blanco);

            background:
                linear-gradient(
                    100deg,
                    var(--azul),
                    var(--azul-oscuro)
                );

            font-size: 14px;

            font-weight: 700;

            text-decoration: none;

            cursor: pointer;

            box-shadow:
                0 4px 10px
                rgba(
                    54,
                    157,
                    247,
                    .18
                );

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;

        }


        .boton:hover {

            background:
                linear-gradient(
                    100deg,
                    var(--azul-oscuro),
                    var(--azul)
                );

            transform: translateY(-2px);

            box-shadow:
                0 7px 16px
                rgba(
                    3,
                    38,
                    69,
                    .16
                );

        }


        /* =========================================
           TABLA
        ========================================= */

        .tabla-contenedor {

            width: 100%;

            overflow-x: auto;

            border:
                1px solid var(--azul-suave);

            border-radius: 10px;

        }


        table {

            width: 100%;

            min-width: 850px;

            border-collapse: collapse;

            background: var(--blanco);

        }


        th {

            padding: 14px 16px;

            text-align: left;

            color: var(--blanco);

            background: var(--azul-oscuro);

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

        }


        td {

            padding: 14px 16px;

            text-align: left;

            color: var(--texto);

            background: var(--blanco);

            border-bottom:
                1px solid var(--azul-suave);

            font-size: 14px;

        }


        tbody tr {

            transition:
                background .2s ease;

        }


        tbody tr:hover td {

            background: #F3F9FE;

        }


        tbody tr:last-child td {

            border-bottom: none;

        }


        /* =========================================
           ID
        ========================================= */

        td:first-child {

            color: var(--azul-oscuro);

            font-weight: 700;

        }


        /* =========================================
           USUARIO
        ========================================= */

        td:nth-child(2) {

            color: var(--azul-profundo);

            font-weight: 600;

        }


        /* =========================================
           ROL
        ========================================= */

        .rol {

            color: var(--azul-oscuro);

            font-weight: 700;

        }


        /* =========================================
           NOMBRE DEL INGENIERO
        ========================================= */

        .ingeniero {

            color: var(--azul-oscuro);

            font-weight: 700;

        }


        .sin-ingeniero {

            color: #8A9AAA;

            font-style: italic;

        }


        /* =========================================
           ACCIONES DE TABLA
        ========================================= */

        .acciones {

            display: flex;

            align-items: center;

            gap: 7px;

            white-space: nowrap;

        }


        .boton-accion {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 5px;

            padding: 7px 10px;

            border-radius: 7px;

            text-decoration: none;

            font-size: 12px;

            font-weight: 700;

            transition:
                background .2s ease,
                transform .2s ease,
                box-shadow .2s ease;

        }


        /* =========================================
           ACTUALIZAR
        ========================================= */

        .boton-actualizar {

            color: var(--azul-oscuro);

            background: #E7F3FE;

            border: 1px solid var(--azul-suave);

        }


        .boton-actualizar:hover {

            background: #D8EDFC;

            transform: translateY(-1px);

            box-shadow:
                0 4px 9px
                rgba(
                    7,
                    93,
                    166,
                    .12
                );

        }


        /* =========================================
           BORRAR
        ========================================= */

        .boton-eliminar {

            color: #B42318;

            background: #FFF1F1;

            border: 1px solid #F5C2C0;

        }


        .boton-eliminar:hover {

            background: #FFE1E1;

            transform: translateY(-1px);

            box-shadow:
                0 4px 9px
                rgba(
                    180,
                    35,
                    24,
                    .12
                );

        }


        /* =========================================
           MENSAJES
        ========================================= */

        .mensaje {

            padding: 16px;

            border:
                1px solid var(--azul-suave);

            border-radius: 10px;

            color: var(--azul-profundo);

            background: #F7FBFF;

            font-size: 14px;

        }


        /* =========================================
           REGRESAR
        ========================================= */

        .regresar-contenedor {

            margin-top: 22px;

        }


        .regresar {

            display: inline-flex;

            align-items: center;

            padding: 10px 15px;

            border-radius: 8px;

            color: var(--azul-oscuro);

            background: #E7F3FE;

            font-size: 13px;

            font-weight: 700;

            text-decoration: none;

            transition:
                background .2s ease,
                transform .2s ease;

        }


        .regresar:hover {

            background: var(--azul-suave);

            transform: translateX(-3px);

        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 900px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                width: 100%;

                justify-content: space-between;

            }


            .usuario-info {

                text-align: left;

            }


            .encabezado-panel {

                align-items: flex-start;

                flex-direction: column;

            }


            .barra-acciones {

                justify-content: flex-start;

            }

        }


        @media (max-width: 600px) {

            main {

                width: 94%;

                margin: 22px auto;

            }


            .contenido-panel {

                padding: 20px;

            }


            .titulo-panel h2 {

                font-size: 18px;

            }


            .titulo-panel img {

                width: 32px !important;

                height: 32px !important;

            }


            .sesion {

                align-items: flex-start;

                flex-direction: column;

            }


            .boton {

                width: 100%;

            }


            .barra-acciones {

                width: 100%;

            }


            .acciones {

                flex-direction: column;

                align-items: flex-start;

            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     ENCABEZADO PRINCIPAL
====================================================== -->

<header>


    <div class="encabezado-izquierdo">

        <img
            src="img/agregar-usuario.png"
            alt="Gestión de cuentas"
            class="logo"
        >


        <div class="titulo-header">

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

        <div class="usuario-info">

            <strong>

                <?= htmlspecialchars(
                    $tipoUsuario,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </strong>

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
                    src="img/agregar-usuario.png"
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


                                            <!-- ACTUALIZAR -->

                                            <a
                                                href="editar_cuenta.php?id=<?= urlencode(
                                                    $cuenta["IdCuenta"]
                                                ) ?>"
                                                class="boton-accion boton-actualizar"
                                            >

                                                ✏️ Actualizar

                                            </a>


                                            <!-- BORRAR -->

                                            <a
                                                href="eliminar_cuenta.php?id=<?= urlencode(
                                                    $cuenta["IdCuenta"]
                                                ) ?>"
                                                class="boton-accion boton-eliminar"
                                                onclick="return confirmarEliminar();"
                                            >

                                                🗑️ Borrar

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


<script>

/* =========================================
   CONFIRMAR ELIMINACIÓN
========================================= */

function confirmarEliminar() {

    return confirm(
        "¿Estás segura de que deseas eliminar esta cuenta de acceso?"
    );

}

</script>


</body>

</html>