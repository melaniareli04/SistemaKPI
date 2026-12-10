<?php

session_start();

require_once __DIR__ . "/../../includes/auth.php";
requerirAdministrador();

require_once __DIR__ . "/../../includes/conexion.php";

if (ob_get_length()) {
    ob_end_clean();
}


/* =========================================================
   OBTENER PROBLEMAS
========================================================= */

function obtenerProblemas($conexion)
{
    $sql = "
        SELECT
            p.IdProblema,
            p.Descripcion AS Problema,
            COUNT(t.IdTicket) AS TotalTickets
        FROM problema p
        LEFT JOIN tickets t
            ON t.IdProblema = p.IdProblema
        GROUP BY
            p.IdProblema,
            p.Descripcion
        ORDER BY
            TotalTickets DESC
    ";

    $stmt = $conexion->query($sql);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/* =========================================================
   ACTUALIZACIÃƒâ€œN AJAX
========================================================= */

if (
    isset($_GET["actualizar"]) &&
    $_GET["actualizar"] === "1"
) {

    $problemas = obtenerProblemas($conexion);

    $totalTickets = 0;

    foreach ($problemas as $problema) {

        $totalTickets +=
            (int)$problema["TotalTickets"];
    }


    foreach ($problemas as &$problema) {

        $cantidad =
            (int)$problema["TotalTickets"];

        $problema["Porcentaje"] =
            $totalTickets > 0
                ? round(
                    ($cantidad / $totalTickets) * 100,
                    1
                )
                : 0;
    }

    unset($problema);


    header(
        "Content-Type: application/json; charset=utf-8"
    );

    echo json_encode([
        "problemas" => $problemas,
        "total" => $totalTickets
    ]);

    exit;
}


/* =========================================================
   DATOS INICIALES
========================================================= */

$problemas = obtenerProblemas($conexion);

$totalTickets = 0;

foreach ($problemas as $problema) {

    $totalTickets +=
        (int)$problema["TotalTickets"];
}


foreach ($problemas as &$problema) {

    $cantidad =
        (int)$problema["TotalTickets"];

    $problema["Porcentaje"] =
        $totalTickets > 0
            ? round(
                ($cantidad / $totalTickets) * 100,
                1
            )
            : 0;
}

unset($problema);


$problemaMayor = null;

if (count($problemas) > 0) {

    $problemaMayor =
        $problemas[0];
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
        Tickets por problema
    </title>


    <style>

        /* =====================================================
           CONFIGURACIÃƒâ€œN GENERAL
        ===================================================== */

        * {
            box-sizing: border-box;
        }


        html,
        body {

            margin: 0;
            padding: 0;

            width: 100%;
            min-height: 100%;
        }


        body {

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #E7F3FE;

            color: #032645;
        }


        /* =====================================================
           ENCABEZADO PRINCIPAL
        ===================================================== */

        .encabezado {

            width: 100%;

            background:
                linear-gradient(
                    110deg,
                    #075DA6 0%,
                    #369DF7 100%
                );

            color: #FFFFFF;

            padding: 22px 40px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .16);
        }


        .encabezado-texto {

            display: flex;

            align-items: center;

            gap: 15px;
        }


        /* =====================================================
           ICONO DEL ENCABEZADO
        ===================================================== */

        .icono-encabezado {

            width: 56px;

            height: 56px;

            min-width: 56px;

            display: flex;

            align-items: center;

            justify-content: center;

            background:
                rgba(255, 255, 255, .16);

            border:
                2px solid
                rgba(255, 255, 255, .35);

            border-radius: 13px;

            box-shadow:
                0 5px 12px
                rgba(3, 38, 69, .14);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .icono-encabezado:hover {

            transform: translateY(-2px);

            box-shadow:
                0 8px 17px
                rgba(3, 38, 69, .22);
        }


        .icono-encabezado img {

            width: 35px;

            height: 35px;

            object-fit: contain;

            display: block;
        }


        .texto-encabezado {

            display: block;
        }


        .encabezado h1 {

            margin: 0 0 6px 0;

            font-size: 27px;

            line-height: 1.2;

            font-weight: 700;
        }


        .encabezado p {

            margin: 0;

            font-size: 14px;

            line-height: 1.4;

            opacity: .95;
        }


        .usuario-header {

            text-align: right;

            font-size: 13px;

            line-height: 1.4;
        }


        .usuario-header strong {

            display: block;

            font-size: 14px;

            margin-bottom: 3px;
        }


        /* =====================================================
           CONTENEDOR
        ===================================================== */

        .contenedor {

            width: 92%;

            max-width: 1200px;

            margin: 35px auto 50px;
        }


        /* =====================================================
           TÃƒÂTULO DE LA SECCIÃƒâ€œN
        ===================================================== */

        .titulo-seccion {

            background: #FFFFFF;

            padding: 22px 28px;

            border-radius: 14px;

            margin-bottom: 22px;

            border: 1px solid #BADDFC;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .07);

            display: flex;

            align-items: center;

            gap: 16px;
        }


        .icono-titulo {

            width: 52px;

            height: 52px;

            min-width: 52px;

            background: #E7F3FE;

            border:
                1px solid
                #BADDFC;

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            box-shadow:
                0 3px 8px
                rgba(3, 38, 69, .06);
        }


        .icono-titulo img {

            width: 32px !important;

            height: 32px !important;

            object-fit: contain;

            display: block;
        }


        .contenido-titulo {

            display: flex;

            flex-direction: column;

            align-items: flex-start;

            gap: 5px;
        }


        .contenido-titulo h2 {

            margin: 0;

            color: #032645;

            font-size: 23px;

            font-weight: 700;

            line-height: 1.2;
        }


        .contenido-titulo p {

            margin: 0;

            color: #6B7280;

            font-size: 14px;

            line-height: 1.5;
        }


        /* =====================================================
           RESUMEN
        ===================================================== */

        .resumen {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 18px;

            margin-bottom: 25px;
        }


        .tarjeta {

            position: relative;

            min-height: 135px;

            background: #FFFFFF;

            border:
                1px solid
                #BADDFC;

            border-top:
                4px solid
                #369DF7;

            border-radius: 14px;

            padding: 21px;

            display: flex;

            flex-direction: column;

            justify-content: center;

            overflow: hidden;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }


        .tarjeta:hover {

            transform: translateY(-3px);

            box-shadow:
                0 8px 20px
                rgba(3, 38, 69, .13);
        }


        .tarjeta::after {

            content: "";

            position: absolute;

            width: 75px;

            height: 75px;

            right: -25px;

            bottom: -25px;

            background: #E7F3FE;

            border-radius: 50%;
        }


        .tarjeta h3 {

            position: relative;

            z-index: 1;

            margin: 0 0 10px 0;

            color: #6B7280;

            font-size: 13px;

            font-weight: 700;
        }


        .tarjeta .numero {

            position: relative;

            z-index: 1;

            font-size: 27px;

            font-weight: 700;

            color: #075DA6;

            line-height: 1.3;

            max-width: 90%;

            word-wrap: break-word;
        }


        /* =====================================================
           CONTENEDOR DE GRÃƒÂFICA
        ===================================================== */

        .grafica-contenedor {

            background: #FFFFFF;

            border:
                1px solid
                #BADDFC;

            border-radius: 15px;

            padding: 28px;

            box-shadow:
                0 4px 14px
                rgba(3, 38, 69, .08);
        }


        .encabezado-grafica {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 25px;

            padding-bottom: 17px;

            border-bottom:
                1px solid
                #E1EEF8;
        }


        .encabezado-grafica h2 {

            margin: 0;

            color: #032645;

            font-size: 21px;

            font-weight: 700;
        }


        .etiqueta-grafica {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 7px 13px;

            background: #E7F3FE;

            color: #075DA6;

            border:
                1px solid
                #BADDFC;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;

            white-space: nowrap;
        }


        /* =====================================================
           LISTA DE PROBLEMAS
        ===================================================== */

        .lista-problemas {

            display: flex;

            flex-direction: column;

            gap: 18px;

            padding: 5px 0;
        }


        .problema-item {

            width: 100%;

            padding: 14px 16px;

            background: #F8FCFF;

            border:
                1px solid
                #E1EEF8;

            border-radius: 10px;

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                border-color .2s ease;
        }


        .problema-item:hover {

            transform: translateY(-2px);

            border-color: #BADDFC;

            box-shadow:
                0 4px 12px
                rgba(3, 38, 69, .07);
        }


        .problema-superior {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            margin-bottom: 8px;
        }


        .nombre-problema {

            font-weight: 700;

            color: #253B50;

            max-width: 75%;

            line-height: 1.4;
        }


        .cantidad-problema {

            font-weight: 700;

            color: #075DA6;

            white-space: nowrap;

            font-size: 14px;
        }


        .barra-fondo {

            width: 100%;

            height: 25px;

            background: #E7F3FE;

            border-radius: 7px;

            overflow: hidden;
        }


        .barra-problema {

            height: 100%;

            background:
                linear-gradient(
                    90deg,
                    #369DF7,
                    #075DA6
                );

            border-radius: 7px;

            transition:
                width .5s ease;
        }


        .datos-problema {

            display: flex;

            justify-content: flex-end;

            margin-top: 5px;

            font-size: 12px;

            font-weight: 600;

            color: #6B7280;
        }


        .sin-datos {

            text-align: center;

            padding: 40px;

            color: #6B7280;

            background: #F8FCFF;

            border:
                1px solid
                #E1EEF8;

            border-radius: 10px;
        }


        /* =====================================================
           ACTUALIZACIÃƒâ€œN
        ===================================================== */

        .actualizacion {

            text-align: center;

            margin-top: 20px;

            color: #6B7280;

            font-size: 12px;
        }


        .indicador-actualizacion {

            display: inline-block;

            width: 8px;

            height: 8px;

            border-radius: 50%;

            background: #369DF7;

            margin-right: 6px;

            box-shadow:
                0 0 0 3px #E7F3FE;
        }


        /* =====================================================
           BOTÃƒâ€œN EXPORTAR
        ===================================================== */

        .boton-exportar {

            display: flex;

            align-items: center;

            justify-content: center;

            width: 270px;

            min-height: 48px;

            padding: 12px 20px;

            margin: 25px auto 5px;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            color: #FFFFFF;

            border:
                1px solid
                #075DA6;

            border-radius: 9px;

            text-decoration: none;

            font-size: 14px;

            font-weight: 700;

            box-shadow:
                0 4px 10px
                rgba(7, 93, 166, .18);

            transition:
                transform .2s ease,
                box-shadow .2s ease,
                background .2s ease;
        }


        .boton-exportar:hover {

            background:
                linear-gradient(
                    135deg,
                    #075DA6,
                    #369DF7
                );

            transform: translateY(-2px);

            box-shadow:
                0 8px 18px
                rgba(7, 93, 166, .22);
        }


        /* =====================================================
           REGRESAR
        ===================================================== */

        .regresar {

            text-align: center;

            margin-top: 25px;
        }


        .regresar a {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 210px;

            padding: 11px 20px;

            background: #FFFFFF;

            color: #075DA6;

            border:
                1px solid
                #BADDFC;

            text-decoration: none;

            border-radius: 8px;

            font-size: 14px;

            font-weight: 700;

            box-shadow:
                0 3px 10px
                rgba(3, 38, 69, .06);

            transition:
                background .2s ease,
                transform .2s ease,
                border-color .2s ease;
        }


        .regresar a:hover {

            background: #E7F3FE;

            border-color: #369DF7;

            transform: translateY(-1px);
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 850px) {

            .problema-superior {

                gap: 10px;
            }


            .nombre-problema {

                max-width: 70%;
            }
        }


        @media (max-width: 700px) {

            .encabezado {

                padding: 20px;

                flex-direction: column;

                align-items: flex-start;
            }


            .encabezado-texto {

                width: 100%;
            }


            .usuario-header {

                text-align: left;
            }


            .contenedor {

                width: 94%;

                margin-top: 25px;
            }


            .titulo-seccion {

                padding: 21px;

                align-items: flex-start;
            }


            .icono-titulo {

                width: 45px;

                height: 45px;

                min-width: 45px;
            }


            .icono-titulo img {

                width: 27px !important;

                height: 27px !important;
            }


            .contenido-titulo h2 {

                font-size: 21px;
            }


            .contenido-titulo p {

                font-size: 13px;
            }


            .resumen {

                grid-template-columns: 1fr;
            }


            .grafica-contenedor {

                padding: 20px;
            }


            .encabezado-grafica {

                flex-direction: column;

                align-items: flex-start;
            }


            .problema-item {

                padding: 13px;
            }


            .problema-superior {

                align-items: flex-start;

                flex-direction: column;

                gap: 5px;
            }


            .nombre-problema {

                max-width: 100%;
            }


            .cantidad-problema {

                font-size: 13px;
            }


            .boton-exportar {

                width: 100%;
            }
        }


        @media (max-width: 450px) {

            .encabezado {

                padding: 18px;
            }


            .icono-encabezado {

                width: 50px;

                height: 50px;

                min-width: 50px;
            }


            .icono-encabezado img {

                width: 31px;

                height: 31px;
            }


            .encabezado h1 {

                font-size: 23px;
            }


            .tarjeta .numero {

                font-size: 23px;
            }


            .barra-fondo {

                height: 22px;
            }


            .regresar a {

                width: 100%;
            }
        }

    </style>

</head>


<body>


<!-- =====================================================
     ENCABEZADO PRINCIPAL
====================================================== -->

<header class="encabezado">

    <div class="encabezado-texto">

        <!-- MISMO ICONO: problema.png -->

        <div class="icono-encabezado">

            <img
                src="../assets/img/problema.png"
                alt="Tickets por problema"
            >

        </div>


        <div class="texto-encabezado">

            <h1>
                Sistema de GestiÃƒÂ³n
            </h1>

            <p>
                Solicitudes de AtenciÃƒÂ³n y ObtenciÃƒÂ³n de KPIÃ¢â‚¬â„¢s
            </p>

        </div>

    </div>


    <div class="usuario-header">

        <strong>
            <?= htmlspecialchars($_SESSION["rol"]) ?>
        </strong>

        <?= htmlspecialchars($_SESSION["usuario"]) ?>

    </div>

</header>


<!-- =====================================================
     CONTENIDO
====================================================== -->

<div class="contenedor">


    <!-- =================================================
         TÃƒÂTULO
    ================================================== -->

    <div class="titulo-seccion">

        <!-- MISMO ICONO: problema.png -->

        <div class="icono-titulo">

            <img
                src="../assets/img/problema.png"
                alt="Tickets por problema"
            >

        </div>


        <div class="contenido-titulo">

            <h2>
                Tickets por problema
            </h2>

            <p>
                Indicador de recurrencia de los problemas registrados
                en el sistema.
            </p>

        </div>

    </div>


    <!-- =================================================
         RESUMEN
    ================================================== -->

    <div class="resumen">


        <!-- TOTAL DE TICKETS -->

        <div class="tarjeta">

            <h3>
                Total de tickets analizados
            </h3>

            <div
                class="numero"
                id="totalTickets"
            >
                <?= $totalTickets ?>
            </div>

        </div>


        <!-- PROBLEMA MAYOR -->

        <div class="tarjeta">

            <h3>
                Problema mÃƒÂ¡s recurrente
            </h3>

            <div
                class="numero"
                id="problemaMayor"
            >

                <?= $problemaMayor
                    ? htmlspecialchars(
                        $problemaMayor["Problema"]
                    )
                    : "Sin datos"
                ?>

            </div>

        </div>


    </div>


    <!-- =================================================
         GRÃƒÂFICA
    ================================================== -->

    <div class="grafica-contenedor">


        <div class="encabezado-grafica">

            <h2>
                Problemas registrados
            </h2>

            <div class="etiqueta-grafica">
                ActualizaciÃƒÂ³n automÃƒÂ¡tica
            </div>

        </div>


        <div
            class="lista-problemas"
            id="listaProblemas"
        >


            <?php if (count($problemas) > 0): ?>


                <?php foreach ($problemas as $problema): ?>

                    <?php

                    $cantidad =
                        (int)$problema["TotalTickets"];

                    $porcentaje =
                        (float)$problema["Porcentaje"];

                    $ancho =
                        $totalTickets > 0
                            ? ($cantidad / $totalTickets) * 100
                            : 0;

                    ?>


                    <div
                        class="problema-item"
                        data-id="<?= $problema["IdProblema"] ?>"
                    >


                        <div class="problema-superior">

                            <span class="nombre-problema">

                                <?= htmlspecialchars(
                                    $problema["Problema"]
                                ) ?>

                            </span>


                            <span class="cantidad-problema">

                                <?= $cantidad ?> tickets

                            </span>

                        </div>


                        <div class="barra-fondo">

                            <div
                                class="barra-problema"
                                style="
                                    width: <?= $ancho ?>%;
                                "
                            ></div>

                        </div>


                        <div class="datos-problema">

                            <?= $porcentaje ?>%

                        </div>


                    </div>


                <?php endforeach; ?>


            <?php else: ?>


                <div class="sin-datos">

                    No existen problemas registrados.

                </div>


            <?php endif; ?>


        </div>


        <!-- ACTUALIZACIÃƒâ€œN -->

        <div class="actualizacion">

            <span class="indicador-actualizacion"></span>

            ActualizaciÃƒÂ³n automÃƒÂ¡tica cada 5 segundos

        </div>


        <!-- EXPORTAR -->

        <a
            href="../reportes/exports/exportar_grafica_problemas.php"
            class="boton-exportar"
        >
            Descargar grÃƒÂ¡fica en Excel
        </a>


    </div>


    <!-- =================================================
         REGRESAR
    ================================================== -->

    <div class="regresar">

        <a href="../../reportes/graficas.php">
            Ã¢â€ Â Regresar a grÃƒÂ¡ficas
        </a>

    </div>


</div>


<!-- =====================================================
     ACTUALIZACIÃƒâ€œN AUTOMÃƒÂTICA
====================================================== -->

<script>

function actualizarGrafica() {

    fetch("grafica_problemas.php?actualizar=1")

        .then(response => {

            if (!response.ok) {

                throw new Error(
                    "No se pudieron obtener los datos."
                );

            }

            return response.json();

        })


        .then(datos => {

            document.getElementById(
                "totalTickets"
            ).textContent =
                datos.total;


            const problemaMayor =
                document.getElementById(
                    "problemaMayor"
                );


            if (
                datos.problemas &&
                datos.problemas.length > 0
            ) {

                problemaMayor.textContent =
                    datos.problemas[0].Problema;

            } else {

                problemaMayor.textContent =
                    "Sin datos";

            }


            const lista =
                document.getElementById(
                    "listaProblemas"
                );


            lista.innerHTML = "";


            if (
                !datos.problemas ||
                datos.problemas.length === 0
            ) {

                lista.innerHTML = `
                    <div class="sin-datos">
                        No existen problemas registrados.
                    </div>
                `;

                return;

            }


            datos.problemas.forEach(
                problema => {

                    const cantidad =
                        parseInt(
                            problema.TotalTickets
                        );


                    const porcentaje =
                        parseFloat(
                            problema.Porcentaje
                        );


                    let ancho = 0;


                    if (datos.total > 0) {

                        ancho =
                            (cantidad / datos.total) *
                            100;

                    }


                    const elemento =
                        document.createElement(
                            "div"
                        );


                    elemento.className =
                        "problema-item";


                    elemento.setAttribute(
                        "data-id",
                        problema.IdProblema
                    );


                    elemento.innerHTML = `

                        <div class="problema-superior">

                            <span class="nombre-problema">

                                ${escapeHTML(
                                    problema.Problema
                                )}

                            </span>

                            <span class="cantidad-problema">

                                ${cantidad} tickets

                            </span>

                        </div>


                        <div class="barra-fondo">

                            <div
                                class="barra-problema"
                                style="width: ${ancho}%"
                            ></div>

                        </div>


                        <div class="datos-problema">

                            ${porcentaje}%

                        </div>

                    `;


                    lista.appendChild(
                        elemento
                    );

                }
            );

        })


        .catch(error => {

            console.error(
                "Error al actualizar la grÃƒÂ¡fica:",
                error
            );

        });

}


function escapeHTML(texto) {

    const div =
        document.createElement("div");

    div.textContent = texto;

    return div.innerHTML;

}


setInterval(
    actualizarGrafica,
    5000
);

</script>


</body>

</html>
