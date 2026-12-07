<?php

session_start();

/* =========================================
   TOKEN CSRF
========================================= */

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] =
        bin2hex(
            random_bytes(32)
        );
}

$csrfToken =
    $_SESSION["csrf_token"];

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
   VALIDAR ID
========================================= */

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: gestion_ingenieros.php");
    exit;
}

$idIngeniero = (int) $_GET["id"];


/* =========================================
   OBTENER INGENIERO
========================================= */

try {

    $sql = "
        SELECT
            IdIngeniero,
            Nombre,
            Correo
        FROM ingenieros
        WHERE IdIngeniero = ?
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        $idIngeniero
    ]);

    $ingeniero = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ingeniero) {
        header("Location: gestion_ingenieros.php");
        exit;
    }

} catch (PDOException $e) {

    die("Error al consultar el ingeniero.");

}


/* =========================================
   ACTUALIZAR
========================================= */

$error = "";
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenEnviado =
        $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_token"],
            $tokenEnviado
        )
    ) {

        http_response_code(403);

        exit(
            "La solicitud no es válida o ha expirado."
        );
    }

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");


    if ($nombre === "") {

        $error = "El nombre del ingeniero es obligatorio.";

    } elseif ($correo !== "" && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $error = "El correo electrónico no tiene un formato válido.";

    } else {

        try {

            $sql = "
                UPDATE ingenieros
                SET
                    Nombre = ?,
                    Correo = ?
                WHERE IdIngeniero = ?
            ";

            $stmt = $conexion->prepare($sql);

            $stmt->execute([
                $nombre,
                $correo !== "" ? $correo : null,
                $idIngeniero
            ]);


            $exito = "Los datos del ingeniero se actualizaron correctamente.";


            /*
             * Actualizamos los datos mostrados
             * en el formulario.
             */

            $ingeniero["Nombre"] = $nombre;

            $ingeniero["Correo"] = $correo;

        } catch (PDOException $e) {

            $error = "No fue posible actualizar los datos del ingeniero.";

        }

    }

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

    <title>Editar Ingeniero | Sistema KPI</title>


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


        /* ENCABEZADO */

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


        /* SESIÓN */

        .sesion {

            text-align: right;

            font-size: 14px;

        }


        .etiqueta {

            font-size: 13px;

            color: #DCEEFF;

        }


        .usuario {

            font-size: 15px;

            font-weight: 700;

            color: var(--blanco);

        }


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

            transition: .2s ease;

        }


        .salir:hover {

            background: #F4FAFF;

            transform: translateY(-1px);

        }


        .salir img {

            width: 18px;
            height: 18px;

        }


        /* CONTENEDOR */

        main {

            width: 92%;

            max-width: 800px;

            margin: 35px auto 45px;

        }


        .panel {

            background: var(--blanco);

            border-radius: 14px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            overflow: hidden;

        }


        .encabezado-panel {

            background: var(--azul-oscuro);

            color: var(--blanco);

            padding: 22px 28px;

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .encabezado-panel img {

            width: 38px;
            height: 38px;

        }


        .encabezado-panel h2 {

            margin: 0;

            font-size: 21px;

        }


        .encabezado-panel p {

            margin: 5px 0 0;

            font-size: 13px;

            color: #DCEEFF;

        }


        .contenido {

            padding: 30px;

        }


        /* FORMULARIO */

        .campo {

            margin-bottom: 20px;

        }


        .campo label {

            display: block;

            margin-bottom: 7px;

            font-size: 14px;

            font-weight: 700;

            color: var(--azul-profundo);

        }


        .campo input {

            width: 100%;

            padding: 12px 14px;

            border:
                1px solid
                var(--borde);

            border-radius: 8px;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 14px;

            color: #34495E;

            outline: none;

            transition:
                border .2s ease,
                box-shadow .2s ease;

        }


        .campo input:focus {

            border-color: var(--azul);

            box-shadow:
                0 0 0 3px
                rgba(54,157,247,.12);

        }


        .campo input[readonly] {

            background: #F4FAFF;

            color: #6B7C8C;

        }


        /* MENSAJES */

        .mensaje {

            padding: 13px 15px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        .error {

            background: #FFF1F1;

            border: 1px solid #F5C2C0;

            color: #B42318;

        }


        .exito {

            background: #E8F7ED;

            border: 1px solid #B7DFC1;

            color: #23733B;

        }


        /* BOTONES */

        .botones {

            display: flex;

            justify-content: flex-end;

            gap: 10px;

            margin-top: 25px;

            padding-top: 20px;

            border-top:
                1px solid
                var(--borde);

        }


        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 10px 17px;

            border-radius: 8px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-family: Arial, Helvetica, sans-serif;

            font-size: 14px;

            font-weight: 700;

            transition: .2s ease;

        }


        .guardar {

            background: var(--azul);

            color: var(--blanco);

        }


        .guardar:hover {

            background: var(--azul-oscuro);

            transform: translateY(-1px);

        }


        .regresar {

            background: #F4FAFF;

            color: var(--azul-oscuro);

            border:
                1px solid
                var(--azul-suave);

        }


        .regresar:hover {

            background: var(--azul-suave);

        }


        @media (max-width: 650px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                text-align: left;

            }


            .contenido {

                padding: 20px;

            }


            .botones {

                flex-direction: column;

            }


            .boton {

                width: 100%;

            }

        }

    </style>

</head>


<body>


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


    <div class="sesion">

        <div class="etiqueta">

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
            href="logout.php"
            class="salir"
        >

            <img
                src="img/apagar.png"
                alt="Cerrar sesión"
            >

            Cerrar sesión

        </a>

    </div>

</header>


<main>


    <section class="panel">


        <div class="encabezado-panel">

            <img
                src="img/discusion.png"
                alt=""
            >

            <div>

                <h2>
                    Editar Ingeniero
                </h2>

                <p>
                    Modifica la información del ingeniero seleccionado.
                </p>

            </div>

        </div>


        <div class="contenido">


            <?php if ($error !== ""): ?>

                <div class="mensaje error">

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <?php if ($exito !== ""): ?>

                <div class="mensaje exito">

                    <?= htmlspecialchars($exito) ?>

                </div>

            <?php endif; ?>


            <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken) ?>"
        >


                <div class="campo">

                    <label>
                        ID del ingeniero
                    </label>

                    <input
                        type="text"
                        value="<?= htmlspecialchars(
                            $ingeniero["IdIngeniero"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        readonly
                    >

                </div>


                <div class="campo">

                    <label for="nombre">
                        Nombre del ingeniero
                    </label>

                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        value="<?= htmlspecialchars(
                            $ingeniero["Nombre"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="campo">

                    <label for="correo">
                        Correo electrónico
                    </label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        value="<?= htmlspecialchars(
                            $ingeniero["Correo"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        maxlength="150"
                    >

                </div>


                <div class="botones">


                    <a
                        href="gestion_ingenieros.php"
                        class="boton regresar"
                    >

                        ← Regresar

                    </a>


                    <button
                        type="submit"
                        class="boton guardar"
                    >

                        ✓ Guardar cambios

                    </button>


                </div>


            </form>


        </div>


    </section>


</main>


</body>

</html>
