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

ob_start();
require_once "conexion.php";
ob_end_clean();

function obtenerIngenieros($conexion)
{
    $sql = "
        SELECT
            i.IdIngeniero,
            i.Nombre AS Ingeniero,
            COUNT(
                CASE
                    WHEN t.IdEstado = 2
                    THEN t.IdTicket
                END
            ) AS TicketsCerrados
        FROM ingenieros i

        LEFT JOIN tickets t
            ON t.IdIngeniero = i.IdIngeniero

        GROUP BY
            i.IdIngeniero,
            i.Nombre

        ORDER BY
            TicketsCerrados DESC,
            i.Nombre ASC
    ";

    $stmt = $conexion->query($sql);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$ingenieros = obtenerIngenieros($conexion);

$totalCerrados = 0;

foreach ($ingenieros as $ingeniero) {
    $totalCerrados += (int)$ingeniero["TicketsCerrados"];
}


if (isset($_GET["actualizar"]) && $_GET["actualizar"] == "1") {

    $datos = [];

    foreach ($ingenieros as $ingeniero) {

        $cantidad = (int)$ingeniero["TicketsCerrados"];

        $porcentaje = $totalCerrados > 0
            ? round(($cantidad / $totalCerrados) * 100, 2)
            : 0;

        $datos[] = [
            "id" => (int)$ingeniero["IdIngeniero"],
            "ingeniero" => $ingeniero["Ingeniero"],
            "tickets" => $cantidad,
            "porcentaje" => $porcentaje
        ];
    }

    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "ingenieros" => $datos,
        "total" => $totalCerrados
    ]);

    exit;
}

$ingenieroMayor = "Sin datos";
$mayorCantidad = 0;

foreach ($ingenieros as $ingeniero) {

    $cantidad = (int)$ingeniero["TicketsCerrados"];

    if ($cantidad > $mayorCantidad) {
        $mayorCantidad = $cantidad;
        $ingenieroMayor = $ingeniero["Ingeniero"];
    }
}


if (
    $_SESSION["rol"] === "Ingeniero" &&
    $_SESSION["tipoAcceso"] === "KPI"
) {

    $regresar = "kpi.php";

} elseif (
    $_SESSION["rol"] === "Administrador" &&
    $_SESSION["tipoAcceso"] === "Administrador"
) {

    $regresar = "graficas.php";

} else {

    $regresar = "ingeniero.php";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tickets cerrados por ingeniero</title>

    <style>

        :root {
            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-suave: #BADDFC;
            --azul-profundo: #032645;
            --fondo: #E7F3FE;
            --blanco: #FFFFFF;
            --texto: #253B50;
            --gris: #6B7280;
            --borde: #E1EEF8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--fondo);
            color: var(--texto);
        }


        /* =========================
           ENCABEZADO PRINCIPAL
        ========================= */

        header {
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
                0 4px 14px rgba(3, 38, 69, .16);
        }

        .titulo-header h1 {
            margin: 0;

            font-size: 25px;
            font-weight: 700;
        }

        .titulo-header p {
            margin: 5px 0 0;

            font-size: 14px;

            opacity: .95;
        }

        .usuario-header {
            text-align: right;

            font-size: 14px;

            line-height: 1.5;
        }

        .usuario-header strong {
            display: block;

            font-size: 16px;
            font-weight: 700;
        }


        /* =========================
           CONTENEDOR
        ========================= */

        .contenedor {
            width: 92%;

            max-width: 1200px;

            margin: 35px auto 50px;
        }


        /* =========================
           TITULO DE LA GRÁFICA
        ========================= */

        .encabezado-grafica {

            background: var(--blanco);

            border: 1px solid var(--azul-suave);

            border-radius: 15px;

            padding: 22px 25px;

            margin-bottom: 22px;

            display: flex;

            align-items: center;

            gap: 18px;

            box-shadow:
                0 4px 14px rgba(3, 38, 69, .08);
        }


        /* ÍCONO */

        .icono-titulo {

            width: 52px;
            height: 52px;

            min-width: 52px;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            border-radius: 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            box-shadow:
                0 4px 10px rgba(7, 93, 166, .18);
        }

        .icono-titulo img {

            width: 29px;
            height: 29px;

            object-fit: contain;

            display: block;
        }


        /* TEXTO DEL TÍTULO */

        .texto-titulo {

            flex: 1;

            min-width: 0;
        }

        .texto-titulo h2 {

            margin: 0 0 7px;

            color: var(--azul-profundo);

            font-size: 23px;

            font-weight: 700;

            line-height: 1.3;
        }

        .texto-titulo p {

            margin: 0;

            color: var(--gris);

            font-size: 14px;

            line-height: 1.6;
        }


        /* =========================
           TARJETAS DE RESUMEN
        ========================= */

        .resumen {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 20px;

            margin-bottom: 22px;
        }

        .tarjeta {

            background: var(--blanco);

            border: 1px solid var(--azul-suave);

            border-top: 4px solid var(--azul);

            border-radius: 15px;

            padding: 23px;

            min-height: 135px;

            display: flex;

            flex-direction: column;

            justify-content: center;

            text-align: center;

            box-shadow:
                0 4px 14px rgba(3, 38, 69, .08);

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .tarjeta:hover {

            transform: translateY(-3px);

            box-shadow:
                0 8px 20px rgba(3, 38, 69, .14);
        }

        .tarjeta h3 {

            margin: 0 0 10px;

            color: var(--gris);

            font-size: 14px;

            font-weight: 600;
        }

        .tarjeta .valor {

            color: var(--azul-oscuro);

            font-size: 29px;

            font-weight: 700;

            line-height: 1.2;
        }


        /* =========================
           CONTENEDOR DE GRÁFICA
        ========================= */

        .grafica {

            background: var(--blanco);

            border: 1px solid var(--azul-suave);

            border-radius: 15px;

            padding: 28px;

            box-shadow:
                0 4px 14px rgba(3, 38, 69, .08);

            min-height: 180px;
        }


        /* =========================
           BARRAS
        ========================= */

        .barra-contenedor {

            padding: 15px;

            margin-bottom: 16px;

            background: #FBFDFF;

            border: 1px solid var(--borde);

            border-radius: 12px;

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .barra-contenedor:last-child {

            margin-bottom: 0;
        }

        .barra-contenedor:hover {

            transform: translateY(-2px);

            box-shadow:
                0 5px 14px rgba(3, 38, 69, .08);
        }

        .barra-info {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            margin-bottom: 9px;
        }

        .nombre-ingeniero {

            color: var(--azul-profundo);

            font-size: 14px;

            font-weight: 700;

            line-height: 1.4;
        }

        .cantidad {

            color: var(--azul-oscuro);

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;
        }

        .barra-fondo {

            width: 100%;

            height: 25px;

            background: var(--fondo);

            border-radius: 8px;

            overflow: hidden;
        }

        .barra {

            height: 100%;

            background:
                linear-gradient(
                    90deg,
                    #369DF7,
                    #075DA6
                );

            border-radius: 8px;

            transition:
                width .5s ease;
        }

        .porcentaje {

            margin-top: 7px;

            font-size: 12px;

            color: var(--gris);

            text-align: right;
        }


        /* =========================
           SIN DATOS
        ========================= */

        .sin-datos {

            text-align: center;

            padding: 45px 20px;

            color: var(--gris);

            font-size: 14px;
        }


        /* =========================
           BOTÓN EXPORTAR
        ========================= */

        .boton-exportar {

            display: block;

            width: 270px;

            margin: 25px auto 0;

            padding: 13px 20px;

            background:
                linear-gradient(
                    135deg,
                    #369DF7,
                    #075DA6
                );

            color: #FFFFFF;

            border: none;

            border-radius: 9px;

            text-align: center;

            text-decoration: none;

            font-weight: 700;

            font-size: 14px;

            box-shadow:
                0 4px 10px rgba(7, 93, 166, .20);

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
                0 7px 16px rgba(7, 93, 166, .25);
        }


        /* =========================
           BOTÓN REGRESAR
        ========================= */

        .regresar {

            display: block;

            width: fit-content;

            margin: 18px auto 0;

            padding: 10px 20px;

            background: #FFFFFF;

            color: var(--azul-oscuro);

            border: 1px solid var(--azul);

            border-radius: 9px;

            text-decoration: none;

            font-weight: 700;

            font-size: 14px;

            transition:
                background .2s ease,
                color .2s ease,
                transform .2s ease;
        }

        .regresar:hover {

            background: var(--fondo);

            color: var(--azul-profundo);

            transform: translateY(-2px);
        }


        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 700px) {

            header {

                flex-direction: column;

                align-items: flex-start;

                padding: 20px 25px;
            }

            .usuario-header {

                text-align: left;
            }

            .contenedor {

                width: 94%;

                margin-top: 25px;
            }

            .resumen {

                grid-template-columns: 1fr;
            }

            .encabezado-grafica {

                padding: 20px;
            }

            .grafica {

                padding: 20px;
            }

        }


        @media (max-width: 450px) {

            .titulo-header h1 {

                font-size: 21px;
            }

            .titulo-header p {

                font-size: 13px;
            }

            .encabezado-grafica {

                align-items: flex-start;

                gap: 13px;

                padding: 18px;
            }

            .icono-titulo {

                width: 44px;
                height: 44px;

                min-width: 44px;

                border-radius: 10px;
            }

            .icono-titulo img {

                width: 24px;
                height: 24px;
            }

            .texto-titulo h2 {

                font-size: 20px;

                margin-bottom: 6px;
            }

            .texto-titulo p {

                font-size: 13px;
            }

            .barra-info {

                flex-direction: column;

                align-items: flex-start;

                gap: 4px;
            }

            .cantidad {

                font-size: 12px;
            }

            .boton-exportar {

                width: 100%;
            }

        }

    </style>

</head>

<body>


<header>

    <div class="titulo-header">

        <h1>Sistema de Gestión</h1>

        <p>
            Solicitudes de Atención y Obtención de KPI’s
        </p>

    </div>


    <div class="usuario-header">

        <strong>
            <?= htmlspecialchars($_SESSION["rol"]) ?>
        </strong>

        <?= htmlspecialchars($_SESSION["usuario"]) ?>

    </div>

</header>


<div class="contenedor">


    <!-- TÍTULO + ÍCONO -->

    <div class="encabezado-grafica">

        <div class="icono-titulo">

            <img
                src="img/empresario.png"
                alt="Tickets cerrados por ingeniero"
            >

        </div>


        <div class="texto-titulo">

            <h2>
                Tickets cerrados por ingeniero
            </h2>

            <p>
                Representación de la cantidad de tickets cerrados
                por cada ingeniero del sistema.
            </p>

        </div>

    </div>


    <!-- RESUMEN -->

    <div class="resumen">


        <div class="tarjeta">

            <h3>
                Total de tickets cerrados
            </h3>

            <div
                class="valor"
                id="totalCerrados"
            >
                <?= $totalCerrados ?>
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                Ingeniero con más tickets cerrados
            </h3>

            <div
                class="valor"
                id="ingenieroMayor"
            >
                <?= htmlspecialchars($ingenieroMayor) ?>
            </div>

        </div>


    </div>


    <!-- GRÁFICA -->

    <div
        class="grafica"
        id="grafica"
    >


        <?php if (count($ingenieros) === 0): ?>

            <div class="sin-datos">

                No hay ingenieros registrados.

            </div>

        <?php else: ?>


            <?php foreach ($ingenieros as $ingeniero): ?>

                <?php

                $cantidad =
                    (int)$ingeniero["TicketsCerrados"];

                $porcentaje =
                    $totalCerrados > 0
                        ? round(
                            ($cantidad / $totalCerrados) * 100,
                            2
                        )
                        : 0;

                $ancho =
                    $mayorCantidad > 0
                        ? ($cantidad / $mayorCantidad) * 100
                        : 0;

                ?>


                <div class="barra-contenedor">


                    <div class="barra-info">


                        <span class="nombre-ingeniero">

                            <?= htmlspecialchars(
                                $ingeniero["Ingeniero"]
                            ) ?>

                        </span>


                        <span class="cantidad">

                            <?= $cantidad ?> tickets

                        </span>


                    </div>


                    <div class="barra-fondo">

                        <div
                            class="barra"
                            style="width: <?= $ancho ?>%;"
                        ></div>

                    </div>


                    <div class="porcentaje">

                        <?= $porcentaje ?>%
                        de los tickets cerrados

                    </div>


                </div>


            <?php endforeach; ?>


        <?php endif; ?>


    </div>


    <!-- EXPORTAR -->

    <a
        href="exportar_grafica_ingenieros.php"
        class="boton-exportar"
    >
        Descargar gráfica en Excel
    </a>


    <!-- REGRESAR -->

    <a
        href="<?= htmlspecialchars($regresar) ?>"
        class="regresar"
    >
        ← Regresar
    </a>


</div>


<script>

async function actualizarGrafica()
{

    try {

        const respuesta = await fetch(
            "grafica_ingenieros.php?actualizar=1"
        );

        if (!respuesta.ok) {

            throw new Error(
                "Error al consultar los datos."
            );

        }

        const datos =
            await respuesta.json();


        const ingenieros =
            datos.ingenieros;

        const total =
            datos.total;


        document.getElementById(
            "totalCerrados"
        ).textContent = total;


        let mayor = 0;

        let nombreMayor = "Sin datos";


        ingenieros.forEach(
            function(ingeniero) {

                if (
                    ingeniero.tickets > mayor
                ) {

                    mayor =
                        ingeniero.tickets;

                    nombreMayor =
                        ingeniero.ingeniero;

                }

            }
        );


        document.getElementById(
            "ingenieroMayor"
        ).textContent =
            nombreMayor;


        const contenedor =
            document.getElementById(
                "grafica"
            );


        if (ingenieros.length === 0) {

            contenedor.innerHTML = `

                <div class="sin-datos">

                    No hay ingenieros registrados.

                </div>

            `;

            return;
        }


        let maximo = 0;


        ingenieros.forEach(
            function(ingeniero) {

                if (
                    ingeniero.tickets > maximo
                ) {

                    maximo =
                        ingeniero.tickets;

                }

            }
        );


        let html = "";


        ingenieros.forEach(
            function(ingeniero) {


                const ancho =
                    maximo > 0
                        ? (
                            ingeniero.tickets /
                            maximo
                        ) * 100
                        : 0;


                html += `

                    <div class="barra-contenedor">

                        <div class="barra-info">

                            <span class="nombre-ingeniero">

                                ${escapeHTML(
                                    ingeniero.ingeniero
                                )}

                            </span>

                            <span class="cantidad">

                                ${ingeniero.tickets}
                                tickets

                            </span>

                        </div>


                        <div class="barra-fondo">

                            <div
                                class="barra"
                                style="width: ${ancho}%"
                            ></div>

                        </div>


                        <div class="porcentaje">

                            ${ingeniero.porcentaje}%
                            de los tickets cerrados

                        </div>

                    </div>

                `;

            }
        );


        contenedor.innerHTML =
            html;

    }

    catch (error) {

        console.error(
            "No se pudieron actualizar los datos:",
            error
        );

    }

}


function escapeHTML(texto)
{

    const div =
        document.createElement("div");

    div.textContent =
        texto;

    return div.innerHTML;

}


setInterval(
    actualizarGrafica,
    5000
);

</script>


</body>

</html>