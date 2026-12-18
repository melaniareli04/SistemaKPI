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


$mensaje = "";
$tipoMensaje = "";


/* =========================================
   CONSULTAR INGENIEROS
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

    $stmtIngenieros = $conexion->query($sqlIngenieros);

    $ingenieros = $stmtIngenieros->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $ingenieros = [];

    $mensaje = "No fue posible obtener los ingenieros.";

    $tipoMensaje = "error";
}


/* =========================================
   REGISTRAR CUENTA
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


    $usuario = trim(
        $_POST["usuario"] ?? ""
    );

    $contrasena = $_POST["contrasena"] ?? "";

    $rol = $_POST["rol"] ?? "";

    $tipoAcceso = $_POST["tipoAcceso"] ?? "";

    $idIngeniero = $_POST["idIngeniero"] ?? null;


    /* =========================================
       VALIDAR CAMPOS
    ========================================= */

    if (
        $usuario === "" ||
        $contrasena === "" ||
        $rol === ""
    ) {

        $mensaje =
            "Todos los campos son obligatorios.";

        $tipoMensaje = "error";


    } elseif (
        !in_array(
            $rol,
            ["Ingeniero", "Administrador"],
            true
        )
    ) {

        $mensaje =
            "El rol seleccionado no es válido.";

        $tipoMensaje = "error";


    } elseif ($rol === "Ingeniero") {


        /* =========================================
           VALIDAR CUENTA DE INGENIERO
        ========================================= */

        if (
            !in_array(
                $tipoAcceso,
                ["KPI", "Gestion"],
                true
            )
        ) {

            $mensaje =
                "Selecciona un tipo de acceso válido.";

            $tipoMensaje = "error";


        } elseif (
            !$idIngeniero ||
            !is_numeric($idIngeniero)
        ) {

            $mensaje =
                "Debes seleccionar un ingeniero.";

            $tipoMensaje = "error";
        }


    } elseif ($rol === "Administrador") {


        /* =========================================
           CUENTA ADMINISTRADOR
        ========================================= */

        $tipoAcceso = "Administrador";

        $idIngeniero = null;
    }


    /* =========================================
       CREAR CUENTA
    ========================================= */

    if ($mensaje === "") {

        try {


            /* =====================================
               VERIFICAR USUARIO EXISTENTE
            ===================================== */

            $sqlExiste = "
                SELECT
                    IdCuenta
                FROM cuentas_acceso
                WHERE Usuario = :usuario
                LIMIT 1
            ";

            $stmtExiste =
                $conexion->prepare($sqlExiste);

            $stmtExiste->execute([
                ":usuario" => $usuario
            ]);


            if ($stmtExiste->fetch()) {

                $mensaje =
                    "Ese nombre de usuario ya existe.";

                $tipoMensaje = "error";


            } else {


                /* =================================
                   VALIDAR INGENIERO
                ================================= */

                if ($rol === "Ingeniero") {

                    $sqlIngeniero = "
                        SELECT
                            IdIngeniero
                        FROM ingenieros
                        WHERE IdIngeniero = :idIngeniero
                        LIMIT 1
                    ";

                    $stmtIngeniero =
                        $conexion->prepare(
                            $sqlIngeniero
                        );

                    $stmtIngeniero->execute([
                        ":idIngeniero" => $idIngeniero
                    ]);


                    if (!$stmtIngeniero->fetch()) {

                        $mensaje =
                            "El ingeniero seleccionado no existe.";

                        $tipoMensaje = "error";
                    }
                }


                /* =================================
                   INSERTAR CUENTA
                ================================= */

                if ($mensaje === "") {

                    $contrasenaHash =
                        password_hash(
                            $contrasena,
                            PASSWORD_DEFAULT
                        );


                    $sql = "
                        INSERT INTO cuentas_acceso
                        (
                            Usuario,
                            Contrasena,
                            Rol,
                            TipoAcceso,
                            IdIngeniero
                        )
                        VALUES
                        (
                            :usuario,
                            :contrasena,
                            :rol,
                            :tipoAcceso,
                            :idIngeniero
                        )
                    ";


                    $stmt =
                        $conexion->prepare($sql);


                    $stmt->execute([
                        ":usuario" => $usuario,
                        ":contrasena" => $contrasenaHash,
                        ":rol" => $rol,
                        ":tipoAcceso" => $tipoAcceso,
                        ":idIngeniero" => $idIngeniero
                    ]);


                    header(
                        "Location: gestion_cuentas.php?agregada=1"
                    );

                    exit;
                }
            }


        } catch (PDOException $e) {

            $mensaje =
                "Ocurrió un error al registrar la cuenta.";

            $tipoMensaje = "error";
        }
    }
}


/* =========================================
   CONFIGURACIÓN DE SESIÓN
========================================= */

$tipoUsuario = "Administrador";

$paginaRegresar = "../CSRF/admin.php";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Agregar Cuenta | Sistema KPI</title>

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
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--texto);
            background: var(--fondo);
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 20px 5%;
            color: var(--blanco);
            background:
                linear-gradient(
                    110deg,
                    #032645 0%,
                    #075DA6 48%,
                    #369DF7 100%
                );
            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .12);
        }

        .encabezado-principal {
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

        .sesion {
            text-align: right;
        }

        .salir {
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(3, 38, 69, .18);
        }

        main {
            max-width: 700px;
            margin: 34px auto;
            padding: 0 22px;
        }

        .panel {
            padding: 26px 28px;
            border-radius: 14px;
            background: var(--blanco);
            box-shadow: 0 8px 24px #03264512;
        }

        h2 {
            margin-top: 0;
            color: var(--azul-profundo);
        }

        .campo {
            margin-top: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        input,
        select {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid var(--azul-suave);
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: var(--azul);
        }

        .botones {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .boton {
            padding: 10px 18px;
            border: none;
            border-radius: 9px;
            color: var(--blanco);
            background: linear-gradient(
                100deg,
                var(--azul),
                var(--azul-oscuro)
            );
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .boton:hover {
            background: var(--azul-profundo);
        }

        .cancelar {
            padding: 10px 18px;
            border-radius: 9px;
            color: var(--azul-oscuro);
            background: var(--azul-suave);
            font-weight: 600;
            text-decoration: none;
        }

        .mensaje {
            margin-top: 16px;
            padding: 11px 13px;
            border-radius: 8px;
        }

        .error {
            color: #8B1E1E;
            background: #FDECEC;
        }

        .oculto {
            display: none;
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

        <h1>Sistema KPI</h1>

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
            href="../CSRF/logout.php"
        >
            Cerrar sesión
        </a>

    </div>

</header>


<main>

    <section class="panel">

        <h2>
            Agregar cuenta de acceso
        </h2>

        <p>
            Registra una nueva cuenta para ingresar al sistema.
        </p>


        <?php if ($mensaje !== ""): ?>

            <div class="mensaje <?= htmlspecialchars(
                $tipoMensaje,
                ENT_QUOTES,
                "UTF-8"
            ) ?>">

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

                <label for="usuario">
                    Nombre de usuario
                </label>

                <input
                    type="text"
                    id="usuario"
                    name="usuario"
                    maxlength="50"
                    required
                >

            </div>


            <div class="campo">

                <label for="contrasena">
                    Contraseña
                </label>

                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    maxlength="255"
                    required
                >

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

                    <option value="">
                        Selecciona un rol
                    </option>

                    <option value="Ingeniero">
                        Ingeniero
                    </option>

                    <option value="Administrador">
                        Administrador
                    </option>

                </select>

            </div>


            <div
                class="campo oculto"
                id="campoTipoAcceso"
            >

                <label for="tipoAcceso">
                    Tipo de acceso
                </label>

                <select
                    id="tipoAcceso"
                    name="tipoAcceso"
                >

                    <option value="">
                        Selecciona un tipo de acceso
                    </option>

                    <option value="Gestion">
                        Gestión
                    </option>

                    <option value="KPI">
                        KPI
                    </option>

                </select>

            </div>


            <div
                class="campo oculto"
                id="campoIngeniero"
            >

                <label for="idIngeniero">
                    Ingeniero
                </label>

                <select
                    id="idIngeniero"
                    name="idIngeniero"
                >

                    <option value="">
                        Selecciona un ingeniero
                    </option>

                    <?php foreach ($ingenieros as $ingeniero): ?>

                        <option
                            value="<?= htmlspecialchars(
                                $ingeniero["IdIngeniero"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                            <?= htmlspecialchars(
                                $ingeniero["Nombre"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="botones">

                <button
                    type="submit"
                    class="boton"
                >
                    Guardar cuenta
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


<script src="../assets/js/cuentas.js"></script>


</body>

</html>
