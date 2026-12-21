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

require_once __DIR__ . "/../includes/auth.php";

requerirAdministrador();

$esAdministrador = true;

require_once __DIR__ . "/../includes/conexion.php";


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

    <title>Agregar Ingeniero | Sistema KPI</title>


    <style>

        :root{
            --azul:#369DF7;
            --azul-oscuro:#075DA6;
            --azul-suave:#BADDFC;
            --azul-profundo:#032645;
            --fondo:#E7F3FE;
            --blanco:#FFFFFF;
            --texto:#253B50;
            --gris:#667085;
            --borde:#DCEEFF;
        }

        *{
            box-sizing:border-box;
        }

        body{
            margin:0;
            min-height:100vh;
            font-family:"Segoe UI",Arial,Helvetica,sans-serif;
            color:var(--texto);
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

        header{
            position:relative;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:25px;
            padding:22px 5%;
            color:var(--blanco);
            background:
                linear-gradient(
                    120deg,
                    #032645 0%,
                    #075DA6 48%,
                    #369DF7 100%
                );
            box-shadow:0 6px 24px rgba(3,38,69,.20);
            overflow:hidden;
        }

        header::before,
        header::after{
            content:"";
            position:absolute;
            border-radius:50%;
            background:rgba(255,255,255,.07);
            pointer-events:none;
        }

        header::before{
            width:180px;
            height:180px;
            right:-55px;
            top:-95px;
        }

        header::after{
            width:110px;
            height:110px;
            left:42%;
            bottom:-75px;
        }

        header > *{
            position:relative;
            z-index:1;
        }

        .encabezado-izquierdo{
            display:flex;
            align-items:center;
            gap:14px;
        }

        .icono-administracion{
            width:52px;
            height:52px;
            display:flex;
            align-items:center;
            justify-content:center;
            flex-shrink:0;
            border-radius:12px;
            background:rgba(255,255,255,.14);
            border:1px solid rgba(255,255,255,.22);
            box-shadow:0 4px 12px rgba(3,38,69,.14);
        }

        .icono-administracion img{
            width:34px;
            height:34px;
            object-fit:contain;
        }

        header h1{
            margin:0;
            font-size:26px;
            line-height:1.2;
            letter-spacing:.15px;
        }

        header p{
            margin:7px 0 0;
            color:rgba(255,255,255,.88);
            font-size:13px;
            line-height:1.4;
        }

        .sesion{
            text-align:right;
            font-size:13px;
        }

        .sesion strong{
            font-size:14px;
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
            box-shadow:0 5px 14px rgba(3,38,69,.16);
            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }

        .salir:hover{
            background:#FFFFFF;
            transform:translateY(-2px);
            box-shadow:0 8px 18px rgba(3,38,69,.22);
        }

        main{
            width:92%;
            max-width:760px;
            margin:34px auto 52px;
        }

        .panel{
            padding:26px 28px;
            background:var(--blanco);
            border:1px solid var(--borde);
            border-radius:14px;
            box-shadow:0 6px 20px rgba(3,38,69,.08);
            overflow:hidden;
        }

        h2{
            display:flex;
            align-items:center;
            gap:10px;
            margin:0 0 8px;
            color:var(--azul-profundo);
            font-size:22px;
            line-height:1.3;
        }

        h2 img{
            width:25px;
            height:25px;
            object-fit:contain;
            flex-shrink:0;
        }

        .salir img{
            width:18px;
            height:18px;
            object-fit:contain;
        }

        .boton img,
        .cancelar img{
            width:18px;
            height:18px;
            object-fit:contain;
            flex-shrink:0;
        }

        .panel > p{
            margin:0;
            color:var(--gris);
            font-size:14px;
            line-height:1.5;
        }

        .campo{
            margin-top:19px;
        }

        label{
            display:block;
            margin-bottom:7px;
            color:var(--azul-profundo);
            font-size:13px;
            font-weight:700;
        }

        input{
            width:100%;
            min-height:43px;
            padding:11px 13px;
            border:1px solid var(--azul-suave);
            border-radius:9px;
            outline:none;
            color:var(--texto);
            background:#FFFFFF;
            font-family:inherit;
            font-size:14px;
            transition:
                border-color .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }

        input::placeholder{
            color:#98A6B3;
        }

        input:hover{
            border-color:#8EC8FA;
        }

        input:focus{
            border-color:var(--azul);
            background:#FBFDFF;
            box-shadow:0 0 0 3px rgba(54,157,247,.13);
        }

        .botones{
            display:flex;
            align-items:center;
            gap:10px;
            margin-top:24px;
        }

        .boton{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:145px;
            padding:10px 18px;
            border:1px solid transparent;
            border-radius:9px;
            color:var(--blanco);
            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );
            font-family:inherit;
            font-size:14px;
            font-weight:700;
            cursor:pointer;
            text-decoration:none;
            box-shadow:0 4px 10px rgba(7,93,166,.16);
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
            transform:translateY(-1px);
            box-shadow:0 6px 13px rgba(7,93,166,.22);
        }

        .cancelar{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-width:100px;
            padding:10px 18px;
            border:1px solid var(--azul-suave);
            border-radius:9px;
            color:var(--azul-oscuro);
            background:#F4FAFF;
            font-size:14px;
            font-weight:700;
            text-decoration:none;
            transition:
                transform .2s ease,
                background .2s ease,
                box-shadow .2s ease;
        }

        .cancelar:hover{
            background:#E7F3FE;
            transform:translateY(-1px);
            box-shadow:0 4px 10px rgba(7,93,166,.10);
        }

        .mensaje{
            margin-top:18px;
            padding:12px 14px;
            border-radius:9px;
            font-size:13px;
            line-height:1.5;
        }

        .error{
            color:#075DA6;
            background:#F4FAFF;
            border:1px solid var(--azul-suave);
        }

        @media(max-width:700px){

            header{
                align-items:flex-start;
                flex-direction:column;
                padding:18px 5%;
            }

            .sesion{
                width:100%;
                text-align:left;
            }

            .salir{
                width:100%;
                max-width:170px;
            }

            main{
                width:94%;
                margin:24px auto 40px;
            }

            .panel{
                border-radius:12px;
            }
        }

        @media(max-width:480px){

            header{
                padding:16px 5%;
            }

            header h1{
                font-size:21px;
            }

            header p{
                font-size:12px;
            }

            .panel{
                padding:22px 18px !important;
            }

            h2{
                font-size:20px;
            }

            .botones{
                flex-direction:column;
                align-items:stretch;
            }

            .boton,
            .cancelar{
                width:100%;
            }
        }

    </style>

</head>


<body>


<header>


    <div class="encabezado-izquierdo">

        <div class="icono-administracion">
            <img
                src="../assets/img/discusion.png"
                alt=""
            >
        </div>

        <div>

            <h1>
                Sistema KPI
            </h1>


        <p>
            Gestión de Solicitudes de Atención y Obtención de KPI's
        </p>

    </div>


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
            <img
                src="../assets/img/apagar.png"
                alt=""
            >
            Cerrar sesión
        </a>

    </div>

</header>


<main>


    <section class="panel">


        <h2>
            <img
                src="../assets/img/empresario.png"
                alt=""
            >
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
                    <img
                        src="../assets/img/agregar-usuario.png"
                        alt=""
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
                    <img
                        src="../assets/img/atras.png"
                        alt=""
                    >
                    Cancelar
                </a>


            </div>


        </form>


    </section>


</main>


</body>

</html>
