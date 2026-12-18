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
    header("Location: gestion_cuentas.php");
    exit;
}

$idCuenta = (int) $_GET["id"];


/* =========================================
   OBTENER CUENTA
========================================= */

try {

    $sql = "
        SELECT
            IdCuenta,
            Usuario,
            Rol,
            TipoAcceso,
            IdIngeniero
        FROM cuentas_acceso
        WHERE IdCuenta = ?
        LIMIT 1
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        $idCuenta
    ]);

    $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cuenta) {
        header("Location: gestion_cuentas.php");
        exit;
    }

} catch (PDOException $e) {

    die("Error al consultar la cuenta.");

}


/* =========================================
   OBTENER INGENIEROS
========================================= */

try {

    $sqlIngenieros = "
        SELECT
            IdIngeniero,
            Nombre,
            Correo
        FROM ingenieros
        ORDER BY Nombre ASC
    ";

    $stmtIngenieros =
        $conexion->query($sqlIngenieros);

    $ingenieros =
        $stmtIngenieros->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die("Error al consultar los ingenieros.");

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


    $usuario =
        trim($_POST["usuario"] ?? "");

    $contrasena =
        $_POST["contrasena"] ?? "";

    $rol =
        trim($_POST["rol"] ?? "");

    $tipoAcceso =
        trim($_POST["tipoAcceso"] ?? "");

    $idIngeniero =
        $_POST["idIngeniero"] ?? "";


    /* =====================================
       VALIDACIONES
    ===================================== */

    if ($usuario === "") {

        $error =
            "El usuario es obligatorio.";

    } elseif (
        !in_array(
            $rol,
            ["Ingeniero", "Administrador"],
            true
        )
    ) {

        $error =
            "El rol seleccionado no es válido.";

    } elseif (
        $rol === "Ingeniero" &&
        !in_array(
            $tipoAcceso,
            ["KPI", "Gestion"],
            true
        )
    ) {

        $error =
            "El tipo de acceso seleccionado no es válido.";

    } elseif (
        $rol === "Ingeniero" &&
        (
            $idIngeniero === "" ||
            !is_numeric($idIngeniero)
        )
    ) {

        $error =
            "Debes seleccionar un ingeniero.";

    } elseif (
        $contrasena !== "" &&
        strlen($contrasena) < 6
    ) {

        $error =
            "La contraseña debe tener al menos 6 caracteres.";

    } else {

        try {

            /* =============================
               VALIDAR USUARIO DUPLICADO
            ============================= */

            $sqlExiste = "
                SELECT
                    IdCuenta
                FROM cuentas_acceso
                WHERE Usuario = ?
                AND IdCuenta <> ?
                LIMIT 1
            ";

            $stmtExiste =
                $conexion->prepare($sqlExiste);

            $stmtExiste->execute([
                $usuario,
                $idCuenta
            ]);

            if ($stmtExiste->fetch()) {

                $error =
                    "El usuario ya está registrado.";

            } else {

                /* =========================
                   DATOS SEGÚN ROL
                ========================= */

                if ($rol === "Administrador") {

                    $tipoAcceso =
                        "Administrador";

                    $idIngeniero =
                        null;

                } else {

                    $idIngeniero =
                        (int) $idIngeniero;
                }


                /* =========================
                   ACTUALIZAR CUENTA
                ========================= */

                if ($contrasena !== "") {

                    $hash =
                        password_hash(
                            $contrasena,
                            PASSWORD_DEFAULT
                        );

                    $sql = "
                        UPDATE cuentas_acceso
                        SET
                            Usuario = ?,
                            Contrasena = ?,
                            Rol = ?,
                            TipoAcceso = ?,
                            IdIngeniero = ?
                        WHERE IdCuenta = ?
                    ";

                    $stmt =
                        $conexion->prepare($sql);

                    $stmt->execute([
                        $usuario,
                        $hash,
                        $rol,
                        $tipoAcceso,
                        $idIngeniero,
                        $idCuenta
                    ]);

                } else {

                    $sql = "
                        UPDATE cuentas_acceso
                        SET
                            Usuario = ?,
                            Rol = ?,
                            TipoAcceso = ?,
                            IdIngeniero = ?
                        WHERE IdCuenta = ?
                    ";

                    $stmt =
                        $conexion->prepare($sql);

                    $stmt->execute([
                        $usuario,
                        $rol,
                        $tipoAcceso,
                        $idIngeniero,
                        $idCuenta
                    ]);
                }


                $exito =
                    "La cuenta se actualizó correctamente.";


                /* =========================
                   ACTUALIZAR DATOS MOSTRADOS
                ========================= */

                $cuenta["Usuario"] =
                    $usuario;

                $cuenta["Rol"] =
                    $rol;

                $cuenta["TipoAcceso"] =
                    $tipoAcceso;

                $cuenta["IdIngeniero"] =
                    $idIngeniero;
            }

        } catch (PDOException $e) {

            $error =
                "No fue posible actualizar la cuenta.";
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

    <title>Editar Cuenta | Sistema KPI</title>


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

            --borde: #DCEEFF;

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

            overflow: hidden;

            background:
                linear-gradient(
                    110deg,
                    #032645 0%,
                    #075DA6 48%,
                    #369DF7 100%
                );

            color: var(--blanco);

            padding: 20px 5%;

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 20px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .12);

        }


        header::before {

            content: "";

            position: absolute;

            width: 180px;
            height: 180px;

            right: -55px;
            top: -95px;

            border-radius: 50%;

            background:
                rgba(255,255,255,.07);

        }


        header::after {

            content: "";

            position: absolute;

            width: 110px;
            height: 110px;

            left: 42%;
            bottom: -75px;

            border-radius: 50%;

            background:
                rgba(255,255,255,.07);

        }


        .encabezado-principal {

            position: relative;

            z-index: 1;

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .logo {

            width: 58px;
            height: 58px;

            object-fit: contain;

        }


        header h1 {

            margin: 0;

            font-size: 25px;

            font-weight: 700;

        }


        header p {

            margin: 5px 0 0;

            color: #DCEEFF;

            font-size: 14px;

            font-weight: 500;

            line-height: 1.2;

        }


        /* SESIÓN */

        .sesion {

            position: relative;

            z-index: 1;

            text-align: right;

            font-size: 14px;

        }


        .etiqueta {

            font-size: 13px;

            color: #DCEEFF;

        }


        .usuario-sesion {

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

            box-shadow:
                0 4px 10px
                rgba(3,38,69,.12);

        }


        .salir img {

            width: 18px;
            height: 18px;

        }


        /* CONTENEDOR */

        main {

            width: 92%;

            max-width: 800px;

            margin: 34px auto 52px;

        }


        .panel {

            background: var(--blanco);

            border:
                1px solid
                var(--borde);

            border-radius: 14px;

            box-shadow:
                0 6px 20px
                rgba(3,38,69,.08);

            overflow: hidden;

        }


        .encabezado-panel {

            position: relative;

            overflow: hidden;

            background:
                linear-gradient(
                    110deg,
                    #032645 0%,
                    #075DA6 48%,
                    #369DF7 100%
                );

            color: var(--blanco);

            padding: 22px 28px;

            display: flex;

            align-items: center;

            gap: 14px;

        }


        .encabezado-panel::after {

            content: "";

            position: absolute;

            width: 130px;
            height: 130px;

            right: -35px;
            top: -70px;

            border-radius: 50%;

            background:
                rgba(255,255,255,.08);

        }


        .encabezado-panel img {

            position: relative;

            z-index: 1;

            width: 42px;
            height: 42px;

            object-fit: contain;

        }


        .encabezado-panel > div {

            position: relative;

            z-index: 1;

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

            padding: 34px;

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


        .campo input,
        .campo select {

            width: 100%;

            padding: 12px 14px;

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

            background: var(--blanco);

            outline: none;

            transition:
                border .2s ease,
                box-shadow .2s ease,
                background .2s ease;

        }


        .campo input:hover,
        .campo select:hover {

            border-color: #BADDFC;

        }


        .campo input:focus,
        .campo select:focus {

            border-color: var(--azul);

            box-shadow:
                0 0 0 3px
                rgba(54,157,247,.12);

        }


        .campo input[readonly] {

            background: #F4FAFF;

            color: #6B7C8C;

        }


        .ayuda {

            display: block;

            margin-top: 6px;

            font-size: 12px;

            color: #6B7C8C;

        }


        /* MENSAJES */

        .mensaje {

            padding: 13px 15px;

            border-radius: 9px;

            margin-bottom: 20px;

            font-size: 14px;

            line-height: 1.5;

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

            gap: 12px;

            margin-top: 28px;

            padding-top: 22px;

            border-top:
                1px solid
                var(--borde);

        }


        .boton {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            min-width: 125px;

            padding: 10px 17px;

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
                .2s ease;

        }


        .guardar {

            background: var(--azul);

            color: var(--blanco);

        }


        .guardar:hover {

            background: var(--azul-oscuro);

            transform: translateY(-1px);

            box-shadow:
                0 4px 10px
                rgba(7,93,166,.20);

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

            transform: translateY(-1px);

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

                padding: 22px;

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

            Administrador:

        </div>

        <div class="usuario-sesion">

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
                alt="Salir"
            >

            Salir

        </a>

    </div>

</header>


<main>

    <section class="panel">

        <div class="encabezado-panel">

            <img
                src="../assets/img/editar.png"
                alt="Editar"
            >

            <div>

                <h2>
                    Editar cuenta
                </h2>

                <p>
                    Modifica los datos de acceso de la cuenta seleccionada.
                </p>

            </div>

        </div>


        <div class="contenido">


            <?php if ($error !== ""): ?>

                <div class="mensaje error">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php endif; ?>


            <?php if ($exito !== ""): ?>

                <div class="mensaje exito">

                    <?= htmlspecialchars(
                        $exito,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                action=""
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrfToken,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                >


                <div class="campo">

                    <label for="idCuenta">
                        ID de cuenta
                    </label>

                    <input
                        type="text"
                        id="idCuenta"
                        value="<?= htmlspecialchars(
                            $cuenta["IdCuenta"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        readonly
                    >

                </div>


                <div class="campo">

                    <label for="usuario">
                        Usuario
                    </label>

                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        value="<?= htmlspecialchars(
                            $cuenta["Usuario"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="campo">

                    <label for="contrasena">
                        Nueva contraseña
                    </label>

                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        minlength="6"
                        autocomplete="new-password"
                    >

                    <span class="ayuda">
                        Déjala vacía si no deseas cambiar la contraseña.
                    </span>

                </div>


                <div class="campo">

                    <label for="rol">
                        Rol
                    </label>

                    <select
                        id="rol"
                        name="rol"
                        required
                    >

                        <option
                            value="Ingeniero"
                            <?= $cuenta["Rol"] === "Ingeniero"
                                ? "selected"
                                : "" ?>
                        >
                            Ingeniero
                        </option>

                        <option
                            value="Administrador"
                            <?= $cuenta["Rol"] === "Administrador"
                                ? "selected"
                                : "" ?>
                        >
                            Administrador
                        </option>

                    </select>

                </div>


                <div class="campo">

                    <label for="tipoAcceso">
                        Tipo de acceso
                    </label>

                    <select
                        id="tipoAcceso"
                        name="tipoAcceso"
                        required
                    >

                        <option
                            value="Gestion"
                            <?= $cuenta["TipoAcceso"] === "Gestion"
                                ? "selected"
                                : "" ?>
                        >
                            Gestión
                        </option>

                        <option
                            value="KPI"
                            <?= $cuenta["TipoAcceso"] === "KPI"
                                ? "selected"
                                : "" ?>
                        >
                            KPI
                        </option>

                        <option
                            value="Administrador"
                            <?= $cuenta["TipoAcceso"] === "Administrador"
                                ? "selected"
                                : "" ?>
                        >
                            Administrador
                        </option>

                    </select>

                </div>


                <div class="campo">

                    <label for="idIngeniero">
                        Ingeniero asociado
                    </label>

                    <select
                        id="idIngeniero"
                        name="idIngeniero"
                    >

                        <option value="">
                            Sin ingeniero asociado
                        </option>

                        <?php foreach ($ingenieros as $ingeniero): ?>

                            <option
                                value="<?= htmlspecialchars(
                                    $ingeniero["IdIngeniero"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>"
                                <?= (
                                    (string) $cuenta["IdIngeniero"] ===
                                    (string) $ingeniero["IdIngeniero"]
                                )
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $ingeniero["Nombre"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                                <?php if (!empty($ingeniero["Correo"])): ?>

                                    -
                                    <?= htmlspecialchars(
                                        $ingeniero["Correo"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <span class="ayuda">
                        Solo las cuentas de Ingeniero deben tener un ingeniero asociado.
                    </span>

                </div>


                <div class="botones">

                    <a
                        href="gestion_cuentas.php"
                        class="boton regresar"
                    >
                        Regresar
                    </a>

                    <button
                        type="submit"
                        class="boton guardar"
                    >
                        Guardar cambios
                    </button>

                </div>

            </form>

        </div>

    </section>

</main>

</body>

</html>