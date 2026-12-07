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


/* =========================================
   VALIDACIÓN DE ACCESO
   SOLO ADMINISTRADOR
========================================= */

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


if (!$esAdministrador) {
    header("Location: index.php");
    exit;
}


require_once "conexion.php";


$mensaje = "";
$tipoMensaje = "";


/* =========================================
   REGISTRAR INGENIERO
========================================= */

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


    $nombre = trim(
        $_POST["nombre"] ?? ""
    );

    $correo = trim(
        $_POST["correo"] ?? ""
    );


    /* =========================================
       VALIDAR CAMPOS
    ========================================= */

    if (
        $nombre === "" ||
        $correo === ""
    ) {

        $mensaje =
            "Todos los campos son obligatorios.";

        $tipoMensaje = "error";


    } elseif (
        !filter_var(
            $correo,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $mensaje =
            "Ingresa un correo electrónico válido.";

        $tipoMensaje = "error";


    } else {

        try {


            /* =====================================
               VERIFICAR CORREO EXISTENTE
            ===================================== */

            $sqlExiste = "
                SELECT
                    IdIngeniero
                FROM ingenieros
                WHERE Correo = :correo
                LIMIT 1
            ";


            $stmtExiste =
                $conexion->prepare($sqlExiste);


            $stmtExiste->execute([
                ":correo" => $correo
            ]);


            if ($stmtExiste->fetch()) {

                $mensaje =
                    "Ya existe un ingeniero con ese correo.";

                $tipoMensaje = "error";


            } else {


                /* =================================
                   INSERTAR INGENIERO
                ================================= */

                $sql = "
                    INSERT INTO ingenieros
                    (
                        Nombre,
                        Correo
                    )
                    VALUES
                    (
                        :nombre,
                        :correo
                    )
                ";


                $stmt =
                    $conexion->prepare($sql);


                $stmt->execute([
                    ":nombre" => $nombre,
                    ":correo" => $correo
                ]);


                header(
                    "Location: gestion_ingenieros.php?agregado=1"
                );

                exit;
            }


        } catch (PDOException $e) {

            $mensaje =
                "Ocurrió un error al registrar el ingeniero.";

            $tipoMensaje = "error";
        }
    }
}


/* =========================================
   CONFIGURACIÓN DE SESIÓN
========================================= */

$tipoUsuario = "Administrador";

$paginaRegresar = "admin.php";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Agregar Ingeniero | Sistema KPI</title>


    <style>

        :root {

            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;
            --fondo: #E7F3FE;
            --blanco: #FFFFFF;
            --texto: #253B50;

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

            background: var(--fondo);

        }


        header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            padding: 22px 5%;

            color: var(--blanco);

            background: var(--azul-oscuro);

        }


        header h1 {

            margin: 0;

            font-size: 25px;

        }


        header p {

            margin: 6px 0 0;

        }


        .sesion {

            text-align: right;

        }


        .salir {

            display: inline-block;

            margin-top: 10px;

            color: var(--blanco);

        }


        main {

            max-width: 700px;

            margin: 45px auto;

            padding: 0 22px;

        }


        .panel {

            padding: 35px;

            border-radius: 16px;

            background: var(--blanco);

            box-shadow:
                0 12px 35px
                #03264512;

        }


        h2 {

            margin-top: 0;

            color: var(--azul-profundo);

        }


        .campo {

            margin-top: 20px;

        }


        label {

            display: block;

            margin-bottom: 7px;

            font-weight: 600;

        }


        input {

            width: 100%;

            padding: 13px;

            border:
                1px solid
                var(--azul-suave);

            border-radius: 8px;

            font-size: 15px;

        }


        input:focus {

            outline: none;

            border-color: var(--azul);

        }


        .botones {

            display: flex;

            gap: 12px;

            margin-top: 25px;

        }


        .boton {

            padding: 13px 22px;

            border: none;

            border-radius: 9px;

            color: var(--blanco);

            background:
                linear-gradient(
                    100deg,
                    var(--azul),
                    var(--azul-oscuro)
                );

            font-size: 15px;

            font-weight: 600;

            cursor: pointer;

            text-decoration: none;

        }


        .boton:hover {

            background: var(--azul-profundo);

        }


        .cancelar {

            padding: 13px 22px;

            border-radius: 9px;

            color: var(--azul-oscuro);

            background: var(--azul-suave);

            font-weight: 600;

            text-decoration: none;

        }


        .mensaje {

            margin-top: 20px;

            padding: 13px;

            border-radius: 8px;

        }


        .error {

            color: #8B1E1E;

            background: #FDECEC;

        }


        @media (max-width: 600px) {

            header {

                align-items: flex-start;

                flex-direction: column;

            }


            .sesion {

                text-align: left;

            }


            .panel {

                padding: 24px;

            }


            .botones {

                flex-direction: column;

            }

        }

    </style>

</head>


<body>


<header>


    <div>

        <h1>
            Sistema KPI
        </h1>


        <p>
            Gestión de Solicitudes de Atención y Obtención de KPI's
        </p>

    </div>


    <div class="sesion">

        <span>

            <?= htmlspecialchars(
                $tipoUsuario,
                ENT_QUOTES,
                "UTF-8"
            ) ?>:

            <?= htmlspecialchars(
                $_SESSION["usuario"],
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </span>


        <br>


        <a
            class="salir"
            href="logout.php"
        >
            Cerrar sesión
        </a>

    </div>

</header>


<main>


    <section class="panel">


        <h2>
            Agregar ingeniero
        </h2>


        <p>
            Registra los datos del nuevo ingeniero.
        </p>


        <?php if ($mensaje !== ""): ?>

            <div
                class="mensaje <?= htmlspecialchars(
                    $tipoMensaje,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
            >

                <?= htmlspecialchars(
                    $mensaje,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </div>

        <?php endif; ?>


        <form method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken) ?>"
    >


            <div class="campo">

                <label for="nombre">
                    Nombre completo
                </label>


                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="50"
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
                    maxlength="50"
                    required
                >

            </div>


            <div class="botones">


                <button
                    type="submit"
                    class="boton"
                >
                    Guardar ingeniero
                </button>


                <a
                    href="<?= htmlspecialchars(
                        $paginaRegresar,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    class="cancelar"
                >
                    Cancelar
                </a>


            </div>


        </form>


    </section>


</main>


</body>

</html>