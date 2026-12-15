<?php

session_start();

require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

require_once __DIR__ . "/../../includes/conexion.php";

/* =========================================================
   OBTENER INGENIEROS
   ========================================================= */
function obtenerIngenieros($conexion)
{
    $sql = "
        SELECT 
            IdIngeniero,
            Nombre
        FROM ingenieros
        ORDER BY Nombre ASC
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$ingenieros = obtenerIngenieros($conexion);


/* =========================================================
   PETICIÓN AJAX
   ========================================================= */
if (isset($_GET["actualizar"]) && $_GET["actualizar"] == "1") {

    header("Content-Type: application/json; charset=utf-8");

    try {

        $sql = "
            SELECT 
                i.IdIngeniero,
                i.Nombre,
                COUNT(t.IdTicket) AS TotalTickets
            FROM ingenieros i
            LEFT JOIN tickets t 
                ON t.IdIngeniero = i.IdIngeniero
                AND t.IdEstado = 2
            GROUP BY 
                i.IdIngeniero,
                i.Nombre
            ORDER BY TotalTickets DESC
        ";

        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalCerrados = 0;
        $ingenieroMax = "";
        $maxTickets = 0;

        foreach ($datos as &$fila) {

            $fila["TotalTickets"] = (int)$fila["TotalTickets"];

            $totalCerrados += $fila["TotalTickets"];

            if ($fila["TotalTickets"] > $maxTickets) {
                $maxTickets = $fila["TotalTickets"];
                $ingenieroMax = $fila["Nombre"];
            }
        }

        echo json_encode([
            "success" => true,
            "datos" => $datos,
            "totalCerrados" => $totalCerrados,
            "ingenieroMax" => $ingenieroMax,
            "maxTickets" => $maxTickets
        ]);

    } catch (Exception $e) {

        echo json_encode([
            "success" => false,
            "mensaje" => $e->getMessage()
        ]);
    }

    exit;
}


/* =========================================================
   CONSULTA INICIAL
   ========================================================= */
$sql = "
    SELECT 
        i.IdIngeniero,
        i.Nombre,
        COUNT(t.IdTicket) AS TotalTickets
    FROM ingenieros i
    LEFT JOIN tickets t 
        ON t.IdIngeniero = i.IdIngeniero
        AND t.IdEstado = 2
    GROUP BY 
        i.IdIngeniero,
        i.Nombre
    ORDER BY TotalTickets DESC
";

$stmt = $conexion->prepare($sql);
$stmt->execute();

$datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCerrados = 0;
$ingenieroMax = "";
$maxTickets = 0;

foreach ($datos as &$fila) {

    $fila["TotalTickets"] = (int)$fila["TotalTickets"];

    $totalCerrados += $fila["TotalTickets"];

    if ($fila["TotalTickets"] > $maxTickets) {
        $maxTickets = $fila["TotalTickets"];
        $ingenieroMax = $fila["Nombre"];
    }
}


/* =========================================================
   BOTÓN REGRESAR
   ========================================================= */
$regresar = "../admin.php";

if (
    $_SESSION["rol"] === "Ingeniero" &&
    $_SESSION["tipoAcceso"] === "KPI"
) {
    $regresar = "graficas.php";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tickets cerrados por ingeniero</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #E7F3FE;
            color: #032645;
            min-height: 100vh;
        }

        /* =====================================================
           ENCABEZADO
           ===================================================== */

        header {
            background: linear-gradient(
                135deg,
                #075DA6,
                #369DF7
            );

            color: white;

            padding: 22px 40px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            box-shadow: 0 4px 12px rgba(3, 38, 69, 0.20);

            gap: 25px;
        }

        .titulo-header {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
        }

        .texto-header {
            min-width: 0;
        }

        .titulo-header h1 {
            font-size: 27px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .titulo-header p {
            font-size: 15px;
            opacity: 0.95;
        }

        /* =====================================================
           ICONO DEL ENCABEZADO
           ===================================================== */

        .icono-encabezado {
            width: 58px;
            height: 58px;

            min-width: 58px;
            min-height: 58px;

            flex-shrink: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(255, 255, 255, 0.16);

            border: 2px solid rgba(255, 255, 255, 0.35);

            border-radius: 14px;

            box-shadow: 0 5px 13px rgba(3, 38, 69, 0.16);

            overflow: hidden;
        }

        .icono-encabezado img {
            width: 36px;
            height: 36px;

            max-width: 36px;
            max-height: 36px;

            object-fit: contain;

            display: block;

            margin: 0;
            padding: 0;
        }

        /* =====================================================
           USUARIO
           ===================================================== */

        .usuario-header {
            text-align: right;
            flex-shrink: 0;
        }

        .usuario-header strong {
            display: block;
            font-size: 15px;
            margin-bottom: 4px;
        }

        .usuario-header span {
            font-size: 13px;
            opacity: 0.9;
        }

        /* =====================================================
           CONTENEDOR
           ===================================================== */

        .contenedor {
            width: 92%;
            max-width: 1200px;

            margin: 35px auto;
        }

        /* =====================================================
           BOTONES
           ===================================================== */

        .acciones {
            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 15px;

            margin-bottom: 25px;

            flex-wrap: wrap;
        }

        .boton-regresar,
        .boton-exportar {
            text-decoration: none;

            border: none;

            border-radius: 10px;

            padding: 12px 20px;

            font-size: 14px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.25s;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .boton-regresar {
            background: #075DA6;
            color: white;
        }

        .boton-regresar:hover {
            background: #032645;
            transform: translateY(-2px);
        }

        .boton-exportar {
            background: #369DF7;
            color: white;
        }

        .boton-exportar:hover {
            background: #075DA6;
            transform: translateY(-2px);
        }

        /* =====================================================
           TARJETAS DE INFORMACIÓN
           ===================================================== */

        .tarjetas {
            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 20px;

            margin-bottom: 30px;
        }

        .tarjeta {
            background: white;

            border-radius: 15px;

            padding: 22px;

            box-shadow:
                0 5px 18px rgba(3, 38, 69, 0.10);

            border-left: 5px solid #369DF7;
        }

        .tarjeta h3 {
            font-size: 14px;

            color: #075DA6;

            margin-bottom: 10px;
        }

        .tarjeta .valor {
            font-size: 29px;

            font-weight: bold;

            color: #032645;
        }

        .tarjeta .descripcion {
            margin-top: 5px;

            font-size: 12px;

            color: #9DA0A3;
        }

        /* =====================================================
           CONTENEDOR DE GRÁFICA
           ===================================================== */

        .grafica-card {
            background: white;

            border-radius: 16px;

            padding: 30px;

            box-shadow:
                0 5px 18px rgba(3, 38, 69, 0.10);
        }

        .grafica-card h2 {
            color: #075DA6;

            font-size: 21px;

            margin-bottom: 25px;
        }

        .grafica {
            width: 100%;

            display: flex;

            flex-direction: column;

            gap: 18px;
        }

        /* =====================================================
           BARRAS
           ===================================================== */

        .barra-item {
            width: 100%;
        }

        .barra-info {
            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 7px;

            gap: 10px;
        }

        .nombre-ingeniero {
            font-size: 14px;

            font-weight: bold;

            color: #032645;
        }

        .cantidad {
            font-size: 13px;

            font-weight: bold;

            color: #075DA6;
        }

        .barra-fondo {
            width: 100%;

            height: 27px;

            background: #E7F3FE;

            border-radius: 20px;

            overflow: hidden;
        }

        .barra {
            height: 100%;

            min-width: 3px;

            background: linear-gradient(
                90deg,
                #075DA6,
                #369DF7
            );

            border-radius: 20px;

            transition: width 0.7s ease;
        }

        /* =====================================================
           MENSAJE
           ===================================================== */

        .sin-datos {
            text-align: center;

            padding: 45px 20px;

            color: #9DA0A3;

            font-size: 15px;
        }

        /* =====================================================
           PIE
           ===================================================== */

        .actualizacion {
            margin-top: 20px;

            text-align: right;

            color: #9DA0A3;

            font-size: 12px;
        }

        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 900px) {

            .tarjetas {
                grid-template-columns: 1fr;
            }

            header {
                padding: 20px 25px;
            }

            .titulo-header h1 {
                font-size: 23px;
            }

        }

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
            }

            .acciones {
                flex-direction: column;

                align-items: stretch;
            }

            .boton-regresar,
            .boton-exportar {
                width: 100%;
            }

            .grafica-card {
                padding: 22px 18px;
            }

        }

        @media (max-width: 450px) {

            .icono-encabezado {
                width: 50px;
                height: 50px;

                min-width: 50px;
                min-height: 50px;

                border-radius: 12px;
            }

            .icono-encabezado img {
                width: 31px;
                height: 31px;

                max-width: 31px;
                max-height: 31px;
            }

            .titulo-header h1 {
                font-size: 21px;
            }

            .titulo-header p {
                font-size: 13px;
            }

            .tarjeta .valor {
                font-size: 25px;
            }

        }

    /* ENCABEZADO UNIFICADO */
header{
    position:sticky;
    top:0;
    z-index:1000;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
    padding:22px 4%;
    color:#fff;
    background:linear-gradient(120deg,#032645 0%,#075DA6 48%,#369DF7 100%);
    box-shadow:0 6px 24px rgba(3,38,69,.20);
    overflow:hidden;
}
header:before{
    content:"";
    position:absolute;
    width:420px;
    height:420px;
    right:-170px;
    top:-250px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.12);
    box-shadow:0 0 0 35px rgba(255,255,255,.035),0 0 0 70px rgba(255,255,255,.025);
}
header:after{
    content:"";
    position:absolute;
    width:180px;
    height:180px;
    right:170px;
    bottom:-150px;
    border-radius:50%;
    background:rgba(255,255,255,.06);
}
.titulo-header{
    position:relative;
    z-index:2;
    display:flex;
    align-items:center;
    min-width:0;
}
.icono-encabezado{
    width:58px;
    height:58px;
    margin-right:16px;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
    border:1px solid rgba(255,255,255,.18);
    border-radius:15px;
    background:rgba(255,255,255,.12);
    box-shadow:0 8px 18px rgba(3,38,69,.20),inset 0 1px 0 rgba(255,255,255,.15);
    backdrop-filter:blur(5px);
}
.icono-encabezado img{
    width:38px;
    height:38px;
    object-fit:contain;
}
.texto-header{
    min-width:0;
}
header h1{
    margin:0;
    font-size:26px;
    line-height:1.2;
    letter-spacing:.15px;
}
header p{
    margin:7px 0 0;
    font-size:13px;
    line-height:1.4;
    color:rgba(255,255,255,.88);
}
.usuario-header{
    position:relative;
    z-index:3;
    text-align:right;
    font-size:13px;
    line-height:1.4;
    color:#FFFFFF;
    flex-shrink:0;
}
.usuario-header strong{
    display:block;
    font-size:14px;
    margin-bottom:3px;
}
@media (max-width:700px){
    header{
        align-items:flex-start;
        flex-direction:column;
    }
    .usuario-header{
        text-align:left;
    }
}
</style>

</head>

<body>

<!-- =========================================================
     ENCABEZADO
     ========================================================= -->

<header>

    <div class="titulo-header">

        <div class="icono-encabezado">

            <img
                src="../../assets/img/empresario.png"
                alt="Empresario"
            >

        </div>

        <div class="texto-header">

            <h1>
                Sistema de Gestión
            </h1>

            <p>
                Solicitudes de Atención y Obtención de KPI’s
            </p>

        </div>

    </div>


    <div class="usuario-header">

        <strong>
            <?php
            echo htmlspecialchars(
                $_SESSION["usuario"] ?? "Usuario"
            );
            ?>
        </strong>

        <span>
            <?php
            echo htmlspecialchars(
                $_SESSION["rol"] ?? ""
            );
            ?>
        </span>

    </div>

</header>


<!-- =========================================================
     CONTENIDO
     ========================================================= -->

<div class="contenedor">


    <div class="acciones">

        <a
            href="<?php echo htmlspecialchars($regresar); ?>"
            class="boton-regresar"
        >
            ← Regresar
        </a>


        <a
            href="../exports/exportar_grafica_ingenieros.php"
            class="boton-exportar"
        >
            📊 Exportar gráfica
        </a>

    </div>


    <!-- =====================================================
         TARJETAS
         ===================================================== -->

    <div class="tarjetas">


        <div class="tarjeta">

            <h3>
                TOTAL DE TICKETS CERRADOS
            </h3>

            <div
                class="valor"
                id="totalCerrados"
            >
                <?php
                echo number_format(
                    $totalCerrados
                );
                ?>
            </div>

            <div class="descripcion">
                Tickets con estado resuelto
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                INGENIERO CON MÁS TICKETS
            </h3>

            <div
                class="valor"
                id="ingenieroMax"
            >
                <?php
                echo htmlspecialchars(
                    $ingenieroMax ?: "Sin datos"
                );
                ?>
            </div>

            <div class="descripcion">
                Mayor cantidad de tickets cerrados
            </div>

        </div>


        <div class="tarjeta">

            <h3>
                TICKETS DEL PRIMER LUGAR
            </h3>

            <div
                class="valor"
                id="maxTickets"
            >
                <?php
                echo number_format(
                    $maxTickets
                );
                ?>
            </div>

            <div class="descripcion">
                Tickets cerrados por el ingeniero con mayor cantidad
            </div>

        </div>

    </div>


    <!-- =====================================================
         GRÁFICA
         ===================================================== -->

    <div class="grafica-card">

        <h2>
            Tickets cerrados por ingeniero
        </h2>


        <div
            class="grafica"
            id="grafica"
        >

            <?php if (empty($datos)): ?>

                <div class="sin-datos">
                    No hay información disponible.
                </div>

            <?php else: ?>

                <?php

                $maxGrafica = 0;

                foreach ($datos as $fila) {

                    if ($fila["TotalTickets"] > $maxGrafica) {
                        $maxGrafica = $fila["TotalTickets"];
                    }

                }

                foreach ($datos as $fila):

                    $porcentaje = 0;

                    if ($maxGrafica > 0) {
                        $porcentaje =
                            ($fila["TotalTickets"] / $maxGrafica) * 100;
                    }

                ?>

                    <div class="barra-item">

                        <div class="barra-info">

                            <span class="nombre-ingeniero">
                                <?php
                                echo htmlspecialchars(
                                    $fila["Nombre"]
                                );
                                ?>
                            </span>

                            <span class="cantidad">
                                <?php
                                echo number_format(
                                    $fila["TotalTickets"]
                                );
                                ?>
                                tickets
                            </span>

                        </div>


                        <div class="barra-fondo">

                            <div
                                class="barra"
                                style="width: <?php echo $porcentaje; ?>%;"
                            ></div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>


        <div class="actualizacion">
            Actualización automática cada 5 segundos.
        </div>

    </div>

</div>


<script>

/* =========================================================
   ESCAPAR HTML
   ========================================================= */

function escapeHTML(texto) {

    return String(texto)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}


/* =========================================================
   ACTUALIZAR INFORMACIÓN
   ========================================================= */

function actualizarGrafica() {

    fetch("?actualizar=1")

        .then(response => response.json())

        .then(data => {

            if (!data.success) {
                return;
            }


            /* =============================================
               ACTUALIZAR TARJETAS
               ============================================= */

            document.getElementById("totalCerrados").textContent =
                Number(data.totalCerrados).toLocaleString("es-MX");


            document.getElementById("ingenieroMax").textContent =
                data.ingenieroMax || "Sin datos";


            document.getElementById("maxTickets").textContent =
                Number(data.maxTickets).toLocaleString("es-MX");


            /* =============================================
               ACTUALIZAR GRÁFICA
               ============================================= */

            const grafica =
                document.getElementById("grafica");


            grafica.innerHTML = "";


            if (
                !data.datos ||
                data.datos.length === 0
            ) {

                grafica.innerHTML = `
                    <div class="sin-datos">
                        No hay información disponible.
                    </div>
                `;

                return;
            }


            let maxGrafica = 0;


            data.datos.forEach(fila => {

                if (
                    Number(fila.TotalTickets) >
                    maxGrafica
                ) {

                    maxGrafica =
                        Number(fila.TotalTickets);

                }

            });


            data.datos.forEach(fila => {

                const total =
                    Number(fila.TotalTickets);


                let porcentaje = 0;


                if (maxGrafica > 0) {

                    porcentaje =
                        (total / maxGrafica) * 100;

                }


                const elemento =
                    document.createElement("div");

                elemento.className =
                    "barra-item";


                elemento.innerHTML = `

                    <div class="barra-info">

                        <span class="nombre-ingeniero">
                            ${escapeHTML(fila.Nombre)}
                        </span>

                        <span class="cantidad">
                            ${total.toLocaleString("es-MX")}
                            tickets
                        </span>

                    </div>


                    <div class="barra-fondo">

                        <div
                            class="barra"
                            style="width: ${porcentaje}%;"
                        ></div>

                    </div>

                `;


                grafica.appendChild(elemento);

            });

        })

        .catch(error => {

            console.error(
                "Error al actualizar la gráfica:",
                error
            );

        });

}


/* =========================================================
   ACTUALIZACIÓN AUTOMÁTICA
   ========================================================= */

setInterval(
    actualizarGrafica,
    5000
);

</script>

</body>

</html>
