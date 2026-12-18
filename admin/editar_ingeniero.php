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

require_once __DIR__ . "/../includes/auth.php";

requerirAdministrador();

$esAdministrador = true;

require_once __DIR__ . "/../includes/conexion.php";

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

            position: relative;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;

            padding: 22px 4%;

            color: #FFFFFF;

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

            overflow: hidden;

        }


        header:before {

            content: "";

            position: absolute;

            width: 420px;

            height: 420px;

            right: -170px;

            top: -250px;

            border-radius: 50%;

            border:
                1px solid
                rgba(255,255,255,.12);

            box-shadow:
                0 0 0 35px rgba(255,255,255,.035),
                0 0 0 70px rgba(255,255,255,.025);

        }


        header:after {

            content: "";

            position: absolute;

            width: 180px;

            height: 180px;

            right: 170px;

            bottom: -150px;

            border-radius: 50%;

            background:
                rgba(255,255,255,.06);

        }


        .encabezado-principal {

            position: relative;

            z-index: 2;

            display: flex;

            align-items: center;

            min-width: 0;

        }


        .logo {

            width: 58px;

            height: 58px;

            margin-right: 16px;

            padding: 9px;

            flex-shrink: 0;

            object-fit: contain;

            border:
                1px solid
                rgba(255,255,255,.18);

            border-radius: 15px;

            background:
                rgba(255,255,255,.12);

            box-shadow:
                0 8px 18px rgba(3,38,69,.20),
                inset 0 1px 0 rgba(255,255,255,.15);

        }


        header h1 {

            margin: 0;

            font-size: 26px;

            line-height: 1.2;

            letter-spacing: .15px;

        }


        header p {

            margin: 7px 0 0;

            font-size: 13px;

            line-height: 1.4;

            color:
                rgba(255,255,255,.88);

        }


        /* SESI&Oacute;N */

        .sesion {

            position: relative;

            z-index: 3;

            text-align: right;

            font-size: 13px;

        }


        .etiqueta {

            margin-bottom: 4px;

            color:
                rgba(255,255,255,.76);

            font-size: 12px;

        }


        .usuario {

            color: #FFFFFF;

            font-size: 14px;

            font-weight: 700;

        }


        .salir {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            margin-top: 10px;

            padding: 10px 16px;

            border:
                1px solid
                rgba(255,255,255,.65);

            border-radius: 10px;

            color: var(--azul-oscuro);

            background:
                rgba(255,255,255,.96);

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;

            box-shadow:
                0 5px 14px
                rgba(3,38,69,.16);

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;

        }


        .salir:hover {

            background: #FFFFFF;

            transform: translateY(-2px);

            box-shadow:
                0 8px 18px
                rgba(3,38,69,.22);

        }


        .salir img {

            width: 18px;

            height: 18px;

            object-fit: contain;

        }


        /* CONTENEDOR */

        main {

            width: 92%;

            max-width: 860px;

            margin: 34px auto 52px;

        }


        .panel {

            background: #FFFFFF;

            border:
                1px solid
                #DCEEFF;

            border-radius: 14px;

            box-shadow:
                0 6px 20px
                rgba(3,38,69,.08);

            overflow: hidden;

        }


        .encabezado-panel {

            position: relative;

            display: flex;

            align-items: center;

            gap: 14px;

            padding: 22px 28px;

            color: #FFFFFF;

            background:
                linear-gradient(
                    135deg,
                    #032645 0%,
                    #075DA6 55%,
                    #369DF7 100%
                );

            overflow: hidden;

        }


        .encabezado-panel:after {

            content: "";

            position: absolute;

            width: 180px;

            height: 180px;

            right: -65px;

            top: -95px;

            border-radius: 50%;

            border:
                1px solid
                rgba(255,255,255,.10);

            box-shadow:
                0 0 0 25px rgba(255,255,255,.025),
                0 0 0 50px rgba(255,255,255,.018);

        }


        .encabezado-panel img {

            position: relative;

            z-index: 1;

            width: 42px;

            height: 42px;

            padding: 7px;

            object-fit: contain;

            border:
                1px solid
                rgba(255,255,255,.18);

            border-radius: 11px;

            background:
                rgba(255,255,255,.10);

        }


        .encabezado-panel h2 {

            position: relative;

            z-index: 1;

            margin: 0;

            font-size: 21px;

            line-height: 1.25;

            font-weight: 700;

        }


        .encabezado-panel p {

            position: relative;

            z-index: 1;

            margin: 5px 0 0;

            font-size: 13px;

            line-height: 1.4;

            color:
                rgba(255,255,255,.84);

        }


        .contenido {

            padding: 24px 28px;

        }


        /* FORMULARIO */

        .campo {

            margin-bottom: 16px;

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

            padding: 10px 13px;

            border:
                1px solid
                var(--borde);

            border-radius: 9px;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            font-size: 14px;

            color: #34495E;

            background: #FFFFFF;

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

            padding: 11px 14px;

            border-radius: 9px;

            margin-bottom: 16px;

            font-size: 14px;

        }


        .error {

            background: #FFF1F1;

            border:
                1px solid
                #F5C2C0;

            color: #B42318;

        }


        .exito {

            background: #E8F7ED;

            border:
                1px solid
                #B7DFC1;

            color: #23733B;

        }


        /* BOTONES */

        .botones {

            display: flex;

            justify-content: flex-end;

            gap: 9px;

            margin-top: 20px;

            padding-top: 16px;

            border-top:
                1px solid
                var(--borde);

        }


        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 9px 16px;

            border-radius: 9px;

            text-decoration: none;

            border: none;

            cursor: pointer;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            font-size: 14px;

            font-weight: 700;

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;

        }


        .guardar {

            background: var(--azul);

            color: var(--blanco);

            box-shadow:
                0 5px 14px
                rgba(54,157,247,.18);

        }


        .guardar:hover {

            background: var(--azul-oscuro);

            transform: translateY(-2px);

            box-shadow:
                0 8px 18px
                rgba(3,38,69,.18);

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

            transform: translateY(-2px);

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
            href="../CSRF/logout.php"
            class="salir"
        >

            <img
                src="../assets/img/apagar.png"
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
                src="../assets/img/discusion.png"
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
