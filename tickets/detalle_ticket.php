<?php
session_start();

require_once __DIR__ . "/../includes/auth.php";

verificarSesion();

if (!isset($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));
}

$csrfToken =
    $_SESSION["csrf_token"];


ob_start();
require_once __DIR__ . "/../includes/conexion.php";
ob_end_clean();

$idCuenta = $_SESSION["idCuenta"];
$rol = $_SESSION["rol"];
$tipoAcceso = $_SESSION["tipoAcceso"];

$idIngeniero = $_SESSION["idIngeniero"] ?? null;

$puedeGestionarTicket = (
    $rol === "Ingeniero" &&
    $tipoAcceso === "Gestion"
);


/* =========================================================
   CERRAR SEGUIMIENTO ANTERIOR
========================================================= */

function cerrarSeguimientoAnterior($conexion, $idTicket)
{
    $sql = "
        UPDATE seguimientoticket
        SET FFin = NOW()
        WHERE IdTicket = ?
          AND FFin IS NULL
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([$idTicket]);
}


/* =========================================================
   REGISTRAR SEGUIMIENTO
========================================================= */

function registrarSeguimiento(
    $conexion,
    $idTicket,
    $idEstado,
    $idUsuario,
    $comentario = null
) {
    $sql = "
        INSERT INTO seguimientoticket
        (
            IdTicket,
            IdEstado,
            IdUsuario,
            FInicio,
            FFin,
            Comentario
        )
        VALUES
        (
            ?,
            ?,
            ?,
            NOW(),
            NULL,
            ?
        )
    ";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        $idTicket,
        $idEstado,
        $idUsuario,
        $comentario
    ]);
}


/* =========================================================
   CONVERTIR SEGUNDOS A HH:MM:SS
========================================================= */

function segundosATime($segundos)
{
    if ($segundos === null || $segundos === "") {
        return null;
    }

    $segundos = max(0, (int)$segundos);

    $horas = floor($segundos / 3600);

    $minutos = floor(
        ($segundos % 3600) / 60
    );

    $segundosRestantes =
        $segundos % 60;

    return sprintf(
        "%02d:%02d:%02d",
        $horas,
        $minutos,
        $segundosRestantes
    );
}


/* =========================================================
   CALCULAR DURACIÃƒâ€œN DE UN SEGUIMIENTO
========================================================= */

function calcularDuracion($inicio, $fin)
{
    if (!$inicio || !$fin) {
        return null;
    }

    $inicioTimestamp =
        strtotime($inicio);

    $finTimestamp =
        strtotime($fin);

    if (
        $inicioTimestamp === false ||
        $finTimestamp === false ||
        $finTimestamp < $inicioTimestamp
    ) {
        return null;
    }

    return segundosATime(
        $finTimestamp - $inicioTimestamp
    );
}


/* =========================================================
   OBTENER DATOS DEL INGENIERO
========================================================= */

function obtenerIngenieroSesion(
    $conexion,
    $idIngeniero
) {
    if (!$idIngeniero) {
        return null;
    }

    $sql = "
        SELECT
            IdIngeniero,
            Nombre,
            Correo
        FROM ingenieros
        WHERE IdIngeniero = ?
        LIMIT 1
    ";

    $stmt =
        $conexion->prepare($sql);

    $stmt->execute([
        $idIngeniero
    ]);

    return $stmt->fetch(
        PDO::FETCH_ASSOC
    );
}


/* =========================================================
   RELACIONAR INGENIERO CON USUARIO
========================================================= */

function obtenerUsuarioIngeniero(
    $conexion,
    $idIngeniero
) {
    if (!$idIngeniero) {
        return null;
    }

    $sql = "
        SELECT
            u.IdUsuario
        FROM ingenieros i
        LEFT JOIN usuarios u
            ON LOWER(TRIM(i.Nombre)) =
               LOWER(TRIM(u.Nombre))
            AND u.Rol = 'Support Team'
        WHERE i.IdIngeniero = ?
        LIMIT 1
    ";

    $stmt =
        $conexion->prepare($sql);

    $stmt->execute([
        $idIngeniero
    ]);

    $resultado =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );

    return $resultado["IdUsuario"] ?? null;
}


/* =========================================================
   OBTENER INFORMACIÃƒâ€œN DEL INGENIERO
========================================================= */

$ingenieroSesion =
    obtenerIngenieroSesion(
        $conexion,
        $idIngeniero
    );

$nombreIngenieroSesion =
    $ingenieroSesion["Nombre"] ?? "";


/* =========================================================
   OBTENER NÃƒÅ¡MERO DEL TICKET
========================================================= */

$numeroTicket =
    trim($_GET["ticket"] ?? "");

if ($numeroTicket === "") {

    header(
        "Location: consulta_tickets.php"
    );

    exit;
}


/* =========================================================
   CONSULTAR INFORMACIÃƒâ€œN DEL TICKET
========================================================= */

$sqlTicket = "
    SELECT
        t.IdTicket,
        t.NumeroTicket,
        t.IdUsuario,
        t.IdProblema,
        t.IdIngeniero,
        t.Descripcion,
        t.IdEstado,
        t.FechaCreacion,
        t.FechaCierre,

        u.Nombre AS Solicitante,
        u.Correo AS CorreoSolicitante,
        u.Area AS AreaSolicitante,

        p.Descripcion AS Problema,

        i.Nombre AS Ingeniero,
        i.Correo AS CorreoIngeniero,

        e.Descripcion AS DescripcionEstado,
        e.Estado AS NombreEstado

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN problema p
        ON t.IdProblema = p.IdProblema

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    LEFT JOIN estadoticket e
        ON t.IdEstado = e.IdEstado

    WHERE t.NumeroTicket = ?

    LIMIT 1
";

$stmtTicket =
    $conexion->prepare($sqlTicket);

$stmtTicket->execute([
    $numeroTicket
]);

$ticket =
    $stmtTicket->fetch(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   VERIFICAR TICKET
========================================================= */

if (!$ticket) {

    header(
        "Location: consulta_tickets.php"
    );

    exit;
}

$idTicket =
    (int)$ticket["IdTicket"];


/* =========================================================
   MENSAJES
========================================================= */

$mensaje = "";
$error = "";


/* =========================================================
   DETECTAR POST Y VALIDAR CSRF
========================================================= */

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

        $error =
            "La solicitud no es vÃƒÂ¡lida o ha expirado.";

        $accion = "";

    } else {

        $accion =
            $_POST["accion"] ?? "";
    }


    /* =====================================================
       TOMAR TICKET
    ===================================================== */

    if ($accion === "tomar") {

        if (!$puedeGestionarTicket) {

            $error =
                "No tienes permisos para gestionar este ticket.";

        } elseif (!$idIngeniero) {

            $error =
                "No se encontrÃƒÂ³ el ingeniero de la sesiÃƒÂ³n.";

        } elseif (
            !in_array(
                (int)$ticket["IdEstado"],
                [1, 3],
                true
            )
        ) {

            $error =
                "Este ticket ya no se encuentra disponible para atenderse.";

        } else {

            try {

                $conexion->beginTransaction();

                $idUsuarioIngeniero =
                    obtenerUsuarioIngeniero(
                        $conexion,
                        $idIngeniero
                    );

                cerrarSeguimientoAnterior(
                    $conexion,
                    $idTicket
                );

                $sqlActualizar = "
                    UPDATE tickets
                    SET
                        IdIngeniero = ?,
                        IdEstado = 1
                    WHERE IdTicket = ?
                ";

                $stmtActualizar =
                    $conexion->prepare(
                        $sqlActualizar
                    );

                $stmtActualizar->execute([
                    $idIngeniero,
                    $idTicket
                ]);


                registrarSeguimiento(
                    $conexion,
                    $idTicket,
                    1,
                    $idUsuarioIngeniero,
                    null
                );


                /* =================================================
                   CALCULAR TIEMPO DE RESPUESTA
                ================================================= */

                $sqlRespuesta = "
                    SELECT
                        TIMESTAMPDIFF(
                            SECOND,
                            FechaCreacion,
                            NOW()
                        )
                    FROM tickets
                    WHERE IdTicket = ?
                ";

                $stmtRespuesta =
                    $conexion->prepare(
                        $sqlRespuesta
                    );

                $stmtRespuesta->execute([
                    $idTicket
                ]);

                $tiempoRespuesta =
                    $stmtRespuesta->fetchColumn();


                if (
                    $tiempoRespuesta !== false &&
                    $tiempoRespuesta !== null
                ) {

                    $tiempoRespuestaTime =
                        segundosATime(
                            $tiempoRespuesta
                        );

                    $sqlTiempo = "
                        INSERT INTO tiemposticket
                        (
                            IdTicket,
                            TiempoRespuesta
                        )
                        VALUES
                        (
                            ?,
                            ?
                        )
                        ON DUPLICATE KEY UPDATE
                            TiempoRespuesta =
                            VALUES(TiempoRespuesta)
                    ";

                    $stmtTiempo =
                        $conexion->prepare(
                            $sqlTiempo
                        );

                    $stmtTiempo->execute([
                        $idTicket,
                        $tiempoRespuestaTime
                    ]);
                }


                $conexion->commit();

                $mensaje =
                    "El ticket fue tomado correctamente.";


                $stmtTicket->execute([
                    $numeroTicket
                ]);

                $ticket =
                    $stmtTicket->fetch(
                        PDO::FETCH_ASSOC
                    );


            } catch (PDOException $e) {

                if (
                    $conexion->inTransaction()
                ) {
                    $conexion->rollBack();
                }

                $error =
                    "No fue posible tomar el ticket.";
            }
        }
    }


    /* =====================================================
       CERRAR TICKET
    ===================================================== */

    if ($accion === "cerrar") {

        $comentarioCierre =
            trim(
                $_POST["comentario_cierre"] ?? ""
            );


        if (!$puedeGestionarTicket) {

            $error =
                "No tienes permisos para gestionar este ticket.";

        } elseif (!$idIngeniero) {

            $error =
                "No se encontrÃƒÂ³ el ingeniero de la sesiÃƒÂ³n.";

        } elseif ($comentarioCierre === "") {

            $error =
                "Debes escribir un comentario de cierre.";

        } elseif (
            (int)$ticket["IdIngeniero"] !==
            (int)$idIngeniero
        ) {

            $error =
                "Este ticket no estÃƒÂ¡ asignado a tu usuario.";

        } elseif (
            !in_array(
                (int)$ticket["IdEstado"],
                [1, 3],
                true
            )
        ) {

            $error =
                "Este ticket no se puede cerrar en su estado actual.";

        } else {

            try {

                $conexion->beginTransaction();


                $idUsuarioIngeniero =
                    obtenerUsuarioIngeniero(
                        $conexion,
                        $idIngeniero
                    );


                /* =================================================
                   VALIDAR TICKET CON BLOQUEO
                ================================================= */

                $sqlValidarCierre = "
                    SELECT
                        IdIngeniero,
                        IdEstado
                    FROM tickets
                    WHERE IdTicket = ?
                    LIMIT 1
                    FOR UPDATE
                ";

                $stmtValidarCierre =
                    $conexion->prepare(
                        $sqlValidarCierre
                    );

                $stmtValidarCierre->execute([
                    $idTicket
                ]);

                $ticketCierre =
                    $stmtValidarCierre->fetch(
                        PDO::FETCH_ASSOC
                    );


                if (!$ticketCierre) {

                    throw new RuntimeException(
                        "El ticket ya no existe."
                    );
                }


                if (
                    (int)$ticketCierre["IdIngeniero"] !==
                    (int)$idIngeniero
                ) {

                    throw new RuntimeException(
                        "El ticket ya no estÃƒÂ¡ asignado al ingeniero actual."
                    );
                }


                if (
                    (int)$ticketCierre["IdEstado"] !== 1
                ) {

                    throw new RuntimeException(
                        "El ticket ya no estÃƒÂ¡ en estado de atenciÃƒÂ³n."
                    );
                }


                /* =================================================
                   CERRAR SEGUIMIENTO DE ATENCIÃƒâ€œN
                ================================================= */

                cerrarSeguimientoAnterior(
                    $conexion,
                    $idTicket
                );


                /* =================================================
                   FECHA DE CIERRE
                ================================================= */

                $fechaCierre =
                    date("Y-m-d H:i:s");


                /* =================================================
                   ACTUALIZAR TICKET
                ================================================= */

                $sqlCerrar = "
                    UPDATE tickets
                    SET
                        IdEstado = 2,
                        FechaCierre = ?
                    WHERE
                        IdTicket = ?
                        AND IdIngeniero = ?
                        AND IdEstado = 1
                ";

                $stmtCerrar =
                    $conexion->prepare(
                        $sqlCerrar
                    );

                $stmtCerrar->execute([
                    $fechaCierre,
                    $idTicket,
                    $idIngeniero
                ]);


                if (
                    $stmtCerrar->rowCount() !== 1
                ) {

                    throw new RuntimeException(
                        "No se pudo actualizar el estado del ticket."
                    );
                }


                /* =================================================
                   REGISTRAR SEGUIMIENTO DE CIERRE
                ================================================= */

                registrarSeguimiento(
                    $conexion,
                    $idTicket,
                    2,
                    $idUsuarioIngeniero,
                    $comentarioCierre
                );


                /* =================================================
                   CALCULAR TIEMPO REAL DE SOLUCIÃƒâ€œN
                ================================================= */

                $sqlTiempoSolucion = "
                    SELECT
                        COALESCE(
                            SUM(
                                TIMESTAMPDIFF(
                                    SECOND,
                                    FInicio,
                                    FFin
                                )
                            ),
                            0
                        ) AS SegundosSolucion

                    FROM seguimientoticket

                    WHERE IdTicket = ?
                      AND IdEstado = 1
                      AND FInicio IS NOT NULL
                      AND FFin IS NOT NULL
                ";

                $stmtTiempoSolucion =
                    $conexion->prepare(
                        $sqlTiempoSolucion
                    );

                $stmtTiempoSolucion->execute([
                    $idTicket
                ]);

                $segundosSolucion =
                    $stmtTiempoSolucion->fetchColumn();


                $segundosSolucion =
                    (int)$segundosSolucion;


                /* =================================================
                   CONVERTIR A HH:MM:SS
                ================================================= */

                $tiempoSolucionTime =
                    segundosATime(
                        $segundosSolucion
                    );


                /* =================================================
                   GUARDAR TIEMPO DE SOLUCIÃƒâ€œN
                ================================================= */

                $sqlTiempo = "
                    INSERT INTO tiemposticket
                    (
                        IdTicket,
                        TiempoSolucion
                    )
                    VALUES
                    (
                        ?,
                        ?
                    )
                    ON DUPLICATE KEY UPDATE
                        TiempoSolucion =
                        VALUES(TiempoSolucion)
                ";

                $stmtTiempo =
                    $conexion->prepare(
                        $sqlTiempo
                    );

                $stmtTiempo->execute([
                    $idTicket,
                    $tiempoSolucionTime
                ]);


                /* =================================================
                   CONFIRMAR TRANSACCIÃƒâ€œN
                ================================================= */

                $conexion->commit();


                $mensaje =
                    "El ticket fue cerrado correctamente.";


                /* =================================================
                   ACTUALIZAR INFORMACIÃƒâ€œN DEL TICKET
                ================================================= */

                $stmtTicket->execute([
                    $numeroTicket
                ]);

                $ticket =
                    $stmtTicket->fetch(
                        PDO::FETCH_ASSOC
                    );


            } catch (Throwable $e) {

                if (
                    $conexion->inTransaction()
                ) {

                    $conexion->rollBack();
                }

                $error =
                    "No fue posible cerrar el ticket: " .
                    $e->getMessage();
            }
        }
    }


    /* =====================================================
       REABRIR TICKET
    ===================================================== */

    if ($accion === "reabrir") {

        if (!$puedeGestionarTicket) {

            $error =
                "No tienes permisos para gestionar este ticket.";

        } elseif (!$idIngeniero) {

            $error =
                "No se encontrÃƒÂ³ el ingeniero de la sesiÃƒÂ³n.";

        } elseif (
            (int)$ticket["IdIngeniero"] !==
            (int)$idIngeniero
        ) {

            $error =
                "Este ticket no estÃƒÂ¡ asignado a tu usuario.";

        } elseif (
            (int)$ticket["IdEstado"] !== 2
        ) {

            $error =
                "Este ticket no estÃƒÂ¡ cerrado.";

        } else {

            try {

                $conexion->beginTransaction();


                $idUsuarioIngeniero =
                    obtenerUsuarioIngeniero(
                        $conexion,
                        $idIngeniero
                    );


                /* =================================================
                   CERRAR SEGUIMIENTO ANTERIOR
                ================================================= */

                cerrarSeguimientoAnterior(
                    $conexion,
                    $idTicket
                );


                /* =================================================
                   OBTENER INICIO DEL ESTADO CERRADO
                ================================================= */

                $sqlInicioCierre = "
                    SELECT
                        FInicio
                    FROM seguimientoticket
                    WHERE IdTicket = ?
                      AND IdEstado = 2
                    ORDER BY IdSeguimiento DESC
                    LIMIT 1
                ";

                $stmtInicioCierre =
                    $conexion->prepare(
                        $sqlInicioCierre
                    );

                $stmtInicioCierre->execute([
                    $idTicket
                ]);

                $inicioCierre =
                    $stmtInicioCierre->fetchColumn();


                /* =================================================
                   ACTUALIZAR TICKET
                ================================================= */

                $sqlReabrir = "
                    UPDATE tickets
                    SET
                        IdEstado = 3,
                        IdIngeniero = NULL,
                        FechaCierre = NULL
                    WHERE IdTicket = ?
                ";

                $stmtReabrir =
                    $conexion->prepare(
                        $sqlReabrir
                    );

                $stmtReabrir->execute([
                    $idTicket
                ]);


                /* =================================================
                   REGISTRAR REAPERTURA
                ================================================= */

                registrarSeguimiento(
                    $conexion,
                    $idTicket,
                    3,
                    $idUsuarioIngeniero,
                    "Ticket reabierto."
                );


                /* =================================================
                   CALCULAR TIEMPO DE REAPERTURA
                ================================================= */

                if ($inicioCierre) {

                    $sqlReapertura = "
                        SELECT
                            TIMESTAMPDIFF(
                                SECOND,
                                ?,
                                NOW()
                            )
                    ";

                    $stmtReapertura =
                        $conexion->prepare(
                            $sqlReapertura
                        );

                    $stmtReapertura->execute([
                        $inicioCierre
                    ]);

                    $tiempoReapertura =
                        $stmtReapertura->fetchColumn();


                    if (
                        $tiempoReapertura !== false &&
                        $tiempoReapertura !== null
                    ) {

                        $tiempoReaperturaTime =
                            segundosATime(
                                $tiempoReapertura
                            );


                        $sqlTiempo = "
                            INSERT INTO tiemposticket
                            (
                                IdTicket,
                                TiempoReapertura
                            )
                            VALUES
                            (
                                ?,
                                ?
                            )
                            ON DUPLICATE KEY UPDATE
                                TiempoReapertura =
                                VALUES(TiempoReapertura)
                        ";

                        $stmtTiempo =
                            $conexion->prepare(
                                $sqlTiempo
                            );

                        $stmtTiempo->execute([
                            $idTicket,
                            $tiempoReaperturaTime
                        ]);
                    }
                }


                $conexion->commit();


                $mensaje =
                    "El ticket fue reabierto correctamente.";


                $stmtTicket->execute([
                    $numeroTicket
                ]);

                $ticket =
                    $stmtTicket->fetch(
                        PDO::FETCH_ASSOC
                    );


            } catch (Throwable $e) {

                if (
                    $conexion->inTransaction()
                ) {

                    $conexion->rollBack();
                }

                $error =
                    "No fue posible reabrir el ticket.";
            }
        }
    }
}


/* =========================================================
   CONSULTAR HISTORIAL
========================================================= */

$sqlHistorial = "
    SELECT
        s.IdSeguimiento,
        s.IdEstado,
        s.FInicio,
        s.FFin,

        e.Descripcion AS Estado,
        e.Estado AS NombreEstado,

        u.Nombre AS Usuario,

        i.Nombre AS Ingeniero

    FROM seguimientoticket s

    LEFT JOIN estadoticket e
        ON s.IdEstado = e.IdEstado

    LEFT JOIN usuarios u
        ON s.IdUsuario = u.IdUsuario

    LEFT JOIN ingenieros i
        ON u.Rol = 'Support Team'
        AND LOWER(TRIM(u.Nombre)) =
            LOWER(TRIM(i.Nombre))

    WHERE s.IdTicket = ?

    ORDER BY s.IdSeguimiento ASC
";

$stmtHistorial =
    $conexion->prepare(
        $sqlHistorial
    );

$stmtHistorial->execute([
    $idTicket
]);

$historial =
    $stmtHistorial->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   ESTADO ACTUAL
========================================================= */

$idEstadoActual =
    (int)($ticket["IdEstado"] ?? 0);


if ($idEstadoActual === 1) {

    $estadoActualTexto =
        "Ticket atendiÃƒÂ©ndose";

    $estadoActualClase =
        "atendiendo";

} elseif ($idEstadoActual === 2) {

    $estadoActualTexto =
        "Ticket cerrado";

    $estadoActualClase =
        "cerrado";

} elseif ($idEstadoActual === 3) {

    $estadoActualTexto =
        "Ticket abierto";

    $estadoActualClase =
        "abierto";

} else {

    $estadoActualTexto =
        "Sin estado definido";

    $estadoActualClase =
        "neutral";
}


/* =========================================================
   URL DE REGRESO
========================================================= */

if ($tipoAcceso === "KPI") {

    $urlRegreso =
        "../CSRF/kpi.php";

} elseif ($tipoAcceso === "Gestion") {

    $urlRegreso =
        "../CSRF/ingeniero.php";

} elseif ($tipoAcceso === "Administrador") {

    $urlRegreso =
        "../CSRF/admin.php";

} else {

    $urlRegreso =
        "consulta_tickets.php";
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Detalle del Ticket
    <?php
        echo htmlspecialchars(
            $ticket["NumeroTicket"]
        );
    ?>
</title>

<style>

:root {

    --azul-principal: #369DF7;
    --azul-oscuro: #075DA6;
    --azul-claro: #8EC8FA;
    --azul-suave: #BADDFC;

    --gris: #9DA0A3;

    --azul-texto: #032645;

    --fondo: #E7F3FE;

    --blanco: #FFFFFF;

    --verde: #28A745;
    --verde-suave: #E9F8EE;

    --naranja: #F59E0B;
    --naranja-suave: #FFF4DD;

    --rojo: #DC3545;
    --rojo-suave: #FDEBED;

    --sombra:
        0 8px 25px rgba(3, 38, 69, 0.08);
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

    color: var(--azul-texto);

    min-height: 100vh;

    overflow-x: hidden;

    background:
        radial-gradient(
            circle at 10% 10%,
            rgba(142, 200, 250, 0.32),
            transparent 28%
        ),
        radial-gradient(
            circle at 90% 15%,
            rgba(186, 221, 252, 0.45),
            transparent 30%
        ),
        linear-gradient(
            135deg,
            #E7F3FE 0%,
            #F8FCFF 52%,
            #E7F3FE 100%
        );
}

html {
    scroll-behavior: smooth;
}

.contenedor {

    width: min(1180px, 94%);

    margin: 35px auto 50px;

    animation:
        aparecerPagina .55s ease both;
}

@keyframes aparecerPagina {

    from {
        opacity: 0;
        transform: translateY(12px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/* =========================================================
   ENCABEZADO
========================================================= */

.encabezado {

    position: relative;

    overflow: hidden;

    background: var(--blanco);

    border-radius: 18px;

    padding: 24px 28px;

    box-shadow: var(--sombra);

    border-left:
        6px solid var(--azul-principal);

    margin-bottom: 22px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;
}

.encabezado::after {

    content: "";

    position: absolute;

    width: 240px;

    height: 240px;

    right: -80px;

    top: -120px;

    border-radius: 50%;

    background:
        rgba(255, 255, 255, 0.08);

    pointer-events: none;
}

.encabezado h1 {

    margin: 0;

    font-size: 26px;

    color: var(--azul-texto);
}

.subtitulo {

    margin-top: 6px;

    color: #6C7780;

    font-size: 14px;
}


/* =========================================================
   ESTADOS
========================================================= */

.estado {

    display: inline-flex;

    gap: 7px;

    align-items: center;

    justify-content: center;

    padding: 9px 16px;

    border-radius: 30px;

    font-size: 13px;

    font-weight: 700;

    white-space: nowrap;

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.estado::before {

    content: "";

    width: 8px;

    height: 8px;

    border-radius: 50%;

    background: currentColor;

    box-shadow:
        0 0 0 4px
        rgba(255,255,255,.55);
}

.estado:hover {

    transform: scale(1.03);
}

.estado.abierto {

    background: var(--azul-suave);

    color: var(--azul-oscuro);
}

.estado.atendiendo {

    background: var(--naranja-suave);

    color: #A86400;
}

.estado.cerrado {

    background: var(--verde-suave);

    color: #197A36;
}

.estado.neutral {

    background: #F0F1F2;

    color: #60656A;
}


/* =========================================================
   ALERTAS
========================================================= */

.alerta {

    border-radius: 12px;

    padding: 14px 18px;

    margin-bottom: 20px;

    font-size: 14px;

    font-weight: 600;

    animation:
        aparecerMensaje .35s ease both;
}

@keyframes aparecerMensaje {

    from {
        opacity: 0;
        transform: translateY(-8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alerta.exito {

    background: var(--verde-suave);

    color: #197A36;

    border:
        1px solid #BFE8CB;
}

.alerta.error {

    background: var(--rojo-suave);

    color: #A51E2B;

    border:
        1px solid #F2BEC4;
}


/* =========================================================
   SECCIONES
========================================================= */

.seccion {

    background: var(--blanco);

    border-radius: 18px;

    padding: 25px;

    box-shadow: var(--sombra);

    margin-bottom: 22px;

    transition:
        box-shadow .22s ease;
}

.seccion:hover {

    box-shadow:
        0 12px 32px
        rgba(3, 38, 69, 0.10);
}

.titulo-seccion {

    margin: 0 0 20px;

    font-size: 19px;

    color: var(--azul-texto);

    display: flex;

    align-items: center;

    gap: 10px;
}

.titulo-seccion::before {

    content: "";

    width: 5px;

    height: 22px;

    background: var(--azul-principal);

    border-radius: 5px;
}


/* =========================================================
   INFORMACIÃƒâ€œN
========================================================= */

.info-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 15px;
}

.info-card {

    background:
        linear-gradient(
            135deg,
            #F8FCFF,
            #EFF8FE
        );

    border:
        1px solid #DCECF9;

    border-radius: 14px;

    padding: 17px;

    min-height: 82px;

    transition:
        transform .22s ease,
        box-shadow .22s ease,
        border-color .22s ease;
}

.info-card:hover {

    transform: translateY(-4px);

    box-shadow:
        0 14px 30px
        rgba(3, 38, 69, 0.12);

    border-color:
        rgba(54, 157, 247, 0.45);
}

.info-card.ancho {

    grid-column: span 2;
}

.info-card.completo {

    grid-column: 1 / -1;
}

.info-label {

    display: flex;

    align-items: center;

    gap: 8px;

    color: #71808D;

    font-size: 12px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: .5px;

    margin-bottom: 7px;
}

.icono-info {

    width: 20px;

    height: 20px;

    object-fit: contain;

    flex-shrink: 0;
}

.info-label span {

    display: inline-flex;

    align-items: center;
}

.info-value {

    display: block;

    color: var(--azul-texto);

    font-size: 15px;

    font-weight: 600;

    line-height: 1.4;

    word-break: break-word;
}

.info-card:nth-child(2) .info-value {

    color: var(--azul-oscuro);
}

.info-card:nth-child(8) .info-value {

    color: var(--azul-principal);

    font-weight: 700;
}


/* =========================================================
   DESCRIPCIÃƒâ€œN
========================================================= */

.descripcion-ticket {

    width: min(100%, 900px);

    margin: 16px auto 0;

    padding: 16px 18px;

    line-height: 1.5;

    white-space: pre-wrap;

    overflow-wrap: anywhere;

    font-size: 14px;

    color: #334A5C;

    background:
        linear-gradient(
            135deg,
            #F8FCFF,
            #F2F9FE
        );

    border:
        1px solid #DCECF9;

    border-radius: 14px;

    box-shadow:
        0 4px 12px
        rgba(3,38,69,.04);

    transition:
        border-color .2s ease,
        box-shadow .2s ease,
        transform .2s ease;
}

.descripcion-ticket:hover {

    border-color:
        rgba(54,157,247,.45);

    box-shadow:
        0 8px 20px
        rgba(3,38,69,.08);

    transform: translateY(-1px);
}

.descripcion-ticket strong {

    display: flex;

    align-items: center;

    gap: 8px;

    margin-bottom: 8px;

    font-size: 15px;

    color: var(--azul-texto);
}

.descripcion-ticket strong::before {

    content: "";

    width: 8px;

    height: 8px;

    border-radius: 50%;

    background:
        var(--azul-principal);

    box-shadow:
        0 0 0 5px
        var(--azul-suave);
}


/* =========================================================
   BOTONES
========================================================= */

.acciones {

    display: flex;

    flex-wrap: wrap;

    gap: 10px;

    margin-top: 22px;
}

.btn {

    border: none;

    border-radius: 10px;

    padding: 11px 18px;

    font-size: 14px;

    font-weight: 700;

    cursor: pointer;

    text-decoration: none;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    transition:
        transform .18s ease,
        box-shadow .18s ease,
        background-color .18s ease,
        opacity .18s ease;

    min-height: 42px;
}

.btn:hover {

    transform: translateY(-2px);

    box-shadow:
        0 8px 18px
        rgba(3, 38, 69, 0.15);
}

.btn:active {

    transform: translateY(0);

    box-shadow:
        0 3px 8px
        rgba(3, 38, 69, 0.12);
}

.btn:focus-visible {

    outline:
        3px solid
        rgba(54, 157, 247, 0.28);

    outline-offset: 3px;
}

.btn-principal {

    background: var(--azul-principal);

    color: white;
}

.btn-principal:hover {

    background: var(--azul-oscuro);
}

.btn-cerrar {

    background: var(--verde);

    color: white;
}

.btn-reabrir {

    background: var(--azul-oscuro);

    color: white;
}

.btn-regresar {

    background: #EEF2F5;

    color: var(--azul-texto);
}

.btn-regresar:hover {

    transform: translateX(-3px);
}

.icono-boton {

    width: 20px !important;

    height: 20px !important;

    object-fit: contain;

    flex-shrink: 0;

    margin-right: 7px;
}

.acciones form {

    margin: 0;
}


/* =========================================================
   FORMULARIO DE CIERRE
========================================================= */

.form-cierre {

    margin-top: 20px;

    padding: 20px;

    background: #F8FCFF;

    border:
        1px solid #DCECF9;

    border-radius: 14px;

    animation:
        aparecerFormulario .3s ease both;
}

@keyframes aparecerFormulario {

    from {
        opacity: 0;
        transform: translateY(-8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-cierre label {

    display: block;

    font-size: 14px;

    font-weight: 700;

    margin-bottom: 8px;
}

.form-cierre textarea {

    width: 100%;

    min-height: 100px;

    resize: vertical;

    border:
        1px solid #CBDDEB;

    border-radius: 10px;

    padding: 12px;

    font-family: inherit;

    font-size: 14px;

    outline: none;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

.form-cierre textarea:focus {

    border-color:
        var(--azul-principal);

    box-shadow:
        0 0 0 4px
        rgba(54, 157, 247, 0.14);
}


/* =========================================================
   HISTORIAL
========================================================= */

.timeline {

    position: relative;

    margin-top: 10px;

    padding-left: 34px;
}

.timeline::before {

    content: "";

    position: absolute;

    left: 9px;

    top: 8px;

    bottom: 8px;

    width: 3px;

    background:
        linear-gradient(
            to bottom,
            var(--azul-principal),
            var(--azul-claro),
            var(--verde)
        );

    border-radius: 5px;
}

.timeline-item {

    position: relative;

    margin-bottom: 22px;

    animation:
        aparecerMovimiento .45s ease both;
}

.timeline-item:last-child {

    margin-bottom: 0;
}

.timeline-item:nth-child(2) {
    animation-delay: .04s;
}

.timeline-item:nth-child(3) {
    animation-delay: .08s;
}

.timeline-item:nth-child(4) {
    animation-delay: .12s;
}

.timeline-item:nth-child(5) {
    animation-delay: .16s;
}

.timeline-marker {

    position: absolute;

    left: -34px;

    top: 18px;

    width: 20px;

    height: 20px;

    border-radius: 50%;

    border: 4px solid white;

    box-shadow:
        0 0 0 2px
        rgba(3, 38, 69, .08);

    z-index: 2;

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.timeline-item:hover .timeline-marker {

    transform: scale(1.12);

    box-shadow:
        0 0 0 6px
        rgba(54, 157, 247, 0.10);
}

.timeline-marker.abierto {

    background: var(--azul-principal);
}

.timeline-marker.atendiendo {

    background: var(--naranja);
}

.timeline-marker.cerrado {

    background: var(--verde);
}

.timeline-marker.neutral {

    background: var(--gris);
}

.timeline-content {

    background: white;

    border:
        1px solid #DDEBF5;

    border-radius: 15px;

    padding: 18px 20px;

    box-shadow:
        0 5px 16px
        rgba(3,38,69,.06);

    transition:
        transform .2s ease,
        box-shadow .2s ease;
}

.timeline-content:hover {

    transform: translateX(4px);

    box-shadow:
        0 10px 24px
        rgba(3, 38, 69, 0.10);

    border-color:
        var(--azul-claro);
}

.timeline-top {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 15px;
}

.timeline-status {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 7px 13px;

    border-radius: 20px;

    font-size: 13px;

    font-weight: 700;
}

.timeline-status::before {

    content: "";

    width: 7px;

    height: 7px;

    border-radius: 50%;

    background: currentColor;
}

.timeline-status.abierto {

    background: var(--azul-suave);

    color: var(--azul-oscuro);
}

.timeline-status.atendiendo {

    background: var(--naranja-suave);

    color: #A86400;
}

.timeline-status.cerrado {

    background: var(--verde-suave);

    color: #197A36;
}

.timeline-status.neutral {

    background: #F0F1F2;

    color: #60656A;
}

.timeline-info {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 15px;
}

.timeline-data {

    display: flex;

    flex-direction: column;

    gap: 4px;
}

.timeline-label {

    color: #7A8791;

    font-size: 11px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: .4px;
}

.timeline-data strong {

    color: var(--azul-texto);

    font-size: 14px;
}

.sin-historial {

    text-align: center;

    padding: 35px 20px;

    color: #7A8791;

    background: #F8FCFF;

    border-radius: 14px;

    border:
        1px dashed #C9DFEF;
}

@keyframes aparecerMovimiento {

    from {
        opacity: 0;
        transform: translateX(-10px);
    }

    to {
        opacity: 1;
        transform: translateX(0);
    }
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 900px) {

    .info-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .info-card.ancho {

        grid-column: span 2;
    }

    .timeline-info {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


@media (max-width: 700px) {

    .contenedor {

        width: calc(100% - 24px);

        margin: 12px auto;
    }

    .encabezado {

        padding: 20px 18px;

        flex-direction: column;

        align-items: flex-start;
    }

    .info-grid {

        grid-template-columns: 1fr;
    }

    .info-card.ancho,
    .info-card.completo {

        grid-column: span 1;
    }

    .timeline-info {

        grid-template-columns: 1fr;
    }

    .seccion {

        padding: 18px;
    }

    .timeline {

        padding-left: 28px;
    }

    .timeline-marker {

        left: -28px;
    }

    .timeline::before {

        left: 8px;
    }

    .timeline-content:hover {

        transform: none;
    }

    .btn:hover {

        transform: none;
    }
}


@media (max-width: 650px) {

    .encabezado h1 {

        font-size: 22px;
    }

    .estado {

        align-self: flex-start;
    }

    .acciones {

        flex-direction: column;
    }

    .acciones .btn,
    .acciones form {

        width: 100%;
    }

    .acciones form .btn {

        width: 100%;
    }
}


@media (prefers-reduced-motion: reduce) {

    html {
        scroll-behavior: auto;
    }

    *,
    *::before,
    *::after {

        animation-duration: 0.01ms !important;

        animation-iteration-count: 1 !important;

        transition-duration: 0.01ms !important;
    }
}

</style>

</head>


<body>

<div class="contenedor">


    <!-- =====================================================
         ENCABEZADO
    ====================================================== -->

    <div class="encabezado">

        <div>

            <h1>

                Ticket #<?php

                    echo htmlspecialchars(
                        $ticket["NumeroTicket"]
                    );

                ?>

            </h1>

            <div class="subtitulo">

                Detalle y seguimiento de la solicitud

            </div>

        </div>


        <span
            class="estado <?php
                echo $estadoActualClase;
            ?>"
        >

            <?php

                echo htmlspecialchars(
                    $estadoActualTexto
                );

            ?>

        </span>

    </div>


    <!-- =====================================================
         MENSAJES
    ====================================================== -->

    <?php if ($mensaje !== ""): ?>

        <div class="alerta exito">

            <?php

                echo htmlspecialchars(
                    $mensaje
                );

            ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alerta error">

            <?php

                echo htmlspecialchars(
                    $error
                );

            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         INFORMACIÃƒâ€œN DEL TICKET
    ====================================================== -->

    <div class="seccion">

        <h2 class="titulo-seccion">

            InformaciÃƒÂ³n del ticket

        </h2>


        <div class="info-grid">


            <!-- NÃƒÅ¡MERO -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/boleto.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        NÃƒÂºmero de ticket
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["NumeroTicket"]
                        );

                    ?>

                </span>

            </div>


            <!-- ESTADO -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/semaforos.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Estado
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $estadoActualTexto
                        );

                    ?>

                </span>

            </div>


            <!-- FECHA CREACIÃƒâ€œN -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/calendario.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Fecha de creaciÃƒÂ³n
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["FechaCreacion"]
                            ?: "Sin fecha"
                        );

                    ?>

                </span>

            </div>


            <!-- SOLICITANTE -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/usuario.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Solicitante
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["Solicitante"]
                            ?: "Sin informaciÃƒÂ³n"
                        );

                    ?>

                </span>

            </div>


            <!-- ÃƒÂREA -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/alfiler.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        ÃƒÂrea
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["AreaSolicitante"]
                            ?: "Sin ÃƒÂ¡rea"
                        );

                    ?>

                </span>

            </div>


            <!-- CORREO -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/correo.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Correo
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["CorreoSolicitante"]
                            ?: "Sin correo"
                        );

                    ?>

                </span>

            </div>


            <!-- PROBLEMA -->

            <div class="info-card ancho">

                <span class="info-label">

                    <img
                        src="../assets/img/problema.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Problema
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["Problema"]
                            ?: "Sin informaciÃƒÂ³n"
                        );

                    ?>

                </span>

            </div>


            <!-- INGENIERO -->

            <div class="info-card">

                <span class="info-label">

                    <img
                        src="../assets/img/empresario.png"
                        alt=""
                        class="icono-info"
                    >

                    <span>
                        Ingeniero asignado
                    </span>

                </span>

                <span class="info-value">

                    <?php

                        echo htmlspecialchars(
                            $ticket["Ingeniero"]
                            ?: "Sin asignar"
                        );

                    ?>

                </span>

            </div>


            <!-- FECHA CIERRE -->

            <?php if (
                !empty($ticket["FechaCierre"])
            ): ?>

                <div class="info-card">

                    <span class="info-label">

                        <img
                            src="../assets/img/bloquear.png"
                            alt=""
                            class="icono-info"
                        >

                        <span>
                            Fecha de cierre
                        </span>

                    </span>

                    <span class="info-value">

                        <?php

                            echo htmlspecialchars(
                                $ticket["FechaCierre"]
                            );

                        ?>

                    </span>

                </div>

            <?php endif; ?>


        </div>


        <!-- =================================================
             DESCRIPCIÃƒâ€œN
        ================================================== -->

        <div class="descripcion-ticket">

            <strong>
                DescripciÃƒÂ³n de la solicitud
            </strong>

            <?php

                echo nl2br(
                    htmlspecialchars(
                        $ticket["Descripcion"]
                        ?: "Sin descripciÃƒÂ³n."
                    )
                );

            ?>

        </div>


        <!-- =================================================
             BOTONES
        ================================================== -->

        <?php if ($puedeGestionarTicket): ?>

            <div class="acciones">


                <!-- TOMAR -->

                <?php if (
                    in_array(
                        $idEstadoActual,
                        [1, 3],
                        true
                    )
                    &&
                    (
                        empty(
                            $ticket["IdIngeniero"]
                        )
                        ||
                        (int)$ticket["IdIngeniero"] ===
                        (int)$idIngeniero
                    )
                ): ?>


                    <?php if (
                        empty(
                            $ticket["IdIngeniero"]
                        )
                    ): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?=
                                    htmlspecialchars(
                                        $csrfToken
                                    )
                                ?>"
                            >

                            <input
                                type="hidden"
                                name="accion"
                                value="tomar"
                            >

                            <button
                                type="submit"
                                class="btn btn-principal"
                            >

                                <img
                                    src="../assets/img/destacar.png"
                                    alt=""
                                    class="icono-boton"
                                >

                                <span>
                                    Tomar ticket
                                </span>

                            </button>

                        </form>

                    <?php endif; ?>


                    <!-- CERRAR -->

                    <?php if (
                        !empty(
                            $ticket["IdIngeniero"]
                        )
                        &&
                        (int)$ticket["IdIngeniero"] ===
                        (int)$idIngeniero
                    ): ?>

                        <button
                            type="button"
                            class="btn btn-cerrar"
                            onclick="mostrarCierre()"
                        >

                            <img
                                src="../assets/img/bloquear.png"
                                alt=""
                                class="icono-boton"
                            >

                            <span>
                                Cerrar Ticket
                            </span>

                        </button>

                    <?php endif; ?>

                <?php endif; ?>


                <!-- REABRIR -->

                <?php if (
                    $idEstadoActual === 2
                    &&
                    (int)$ticket["IdIngeniero"] ===
                    (int)$idIngeniero
                ): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?=
                                htmlspecialchars(
                                    $csrfToken
                                )
                            ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="reabrir"
                        >

                        <button
                            type="submit"
                            class="btn btn-reabrir"
                        >

                            <img
                                src="../assets/img/abierto.png"
                                alt=""
                                class="icono-boton"
                            >

                            <span>
                                Reabrir ticket
                            </span>

                        </button>

                    </form>

                <?php endif; ?>


                <!-- REGRESAR -->

                <a
                    href="<?php

                        echo htmlspecialchars(
                            $urlRegreso
                        );

                    ?>"
                    class="btn btn-regresar"
                >

                    <img
                        src="../assets/img/atras.png"
                        alt=""
                        class="icono-boton"
                    >

                    <span>
                        Regresar
                    </span>

                </a>

            </div>


            <!-- =================================================
                 FORMULARIO CIERRE
            ================================================== -->

            <?php if (
                !empty(
                    $ticket["IdIngeniero"]
                )
                &&
                (int)$ticket["IdIngeniero"] ===
                (int)$idIngeniero
                &&
                in_array(
                    $idEstadoActual,
                    [1, 3],
                    true
                )
            ): ?>

                <div
                    class="form-cierre"
                    id="formCierre"
                    style="display:none;"
                >

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?=
                                htmlspecialchars(
                                    $csrfToken
                                )
                            ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="cerrar"
                        >

                        <label
                            for="comentario_cierre"
                        >
                            Comentario de cierre
                        </label>

                        <textarea
                            id="comentario_cierre"
                            name="comentario_cierre"
                            placeholder="Escribe brevemente cÃƒÂ³mo se solucionÃƒÂ³ el problema..."
                            required
                        ></textarea>


                        <div class="acciones">

                            <button
                                type="submit"
                                class="btn btn-cerrar"
                            >

                                <span>
                                    Confirmar cierre
                                </span>

                            </button>


                            <button
                                type="button"
                                class="btn btn-regresar"
                                onclick="ocultarCierre()"
                            >

                                <span>
                                    Cancelar
                                </span>

                            </button>

                        </div>

                    </form>

                </div>

            <?php endif; ?>


        <?php else: ?>


            <!-- SIN PERMISOS -->

            <div class="acciones">

                <a
                    href="<?php

                        echo htmlspecialchars(
                            $urlRegreso
                        );

                    ?>"
                    class="btn btn-regresar"
                >

                    <img
                        src="../assets/img/atras.png"
                        alt=""
                        class="icono-boton"
                    >

                    <span>
                        Regresar
                    </span>

                </a>

            </div>

        <?php endif; ?>

    </div>


    <!-- =====================================================
         HISTORIAL
    ====================================================== -->

    <div class="seccion">

        <h2 class="titulo-seccion">

            Historial del ticket

        </h2>


        <?php if (!empty($historial)): ?>

            <div class="timeline">


                <?php foreach (
                    $historial
                    as $movimiento
                ): ?>


                    <?php

                    $idEstadoHistorial =
                        (int)$movimiento["IdEstado"];


                    if (
                        $idEstadoHistorial === 1
                    ) {

                        $estadoHistorial =
                            "Ticket atendiÃƒÂ©ndose";

                        $claseHistorial =
                            "atendiendo";

                    } elseif (
                        $idEstadoHistorial === 2
                    ) {

                        $estadoHistorial =
                            "Ticket cerrado";

                        $claseHistorial =
                            "cerrado";

                    } elseif (
                        $idEstadoHistorial === 3
                    ) {

                        $estadoHistorial =
                            "Ticket abierto";

                        $claseHistorial =
                            "abierto";

                    } else {

                        $estadoHistorial =
                            "Movimiento registrado";

                        $claseHistorial =
                            "neutral";
                    }


                    $inicio =
                        $movimiento["FInicio"]
                        ?? null;


                    $fin =
                        $movimiento["FFin"]
                        ?? null;


                    $duracion =
                        calcularDuracion(
                            $inicio,
                            $fin
                        );


                    $ingenieroMovimiento =
                        trim(
                            $movimiento["Ingeniero"]
                            ?? ""
                        );


                    $usuarioMovimiento =
                        trim(
                            $movimiento["Usuario"]
                            ?? ""
                        );

                    ?>


                    <div class="timeline-item">


                        <div
                            class="timeline-marker <?php
                                echo $claseHistorial;
                            ?>"
                        ></div>


                        <div class="timeline-content">


                            <div class="timeline-top">

                                <span
                                    class="timeline-status <?php
                                        echo $claseHistorial;
                                    ?>"
                                >

                                    <?php

                                        echo htmlspecialchars(
                                            $estadoHistorial
                                        );

                                    ?>

                                </span>

                            </div>


                            <div class="timeline-info">


                                <!-- INICIO -->

                                <div class="timeline-data">

                                    <span class="timeline-label">
                                        Fecha y hora
                                    </span>

                                    <strong>

                                        <?php

                                            echo htmlspecialchars(
                                                $inicio
                                                ?: "Sin fecha"
                                            );

                                        ?>

                                    </strong>

                                </div>


                                <!-- FIN -->

                                <div class="timeline-data">

                                    <span class="timeline-label">
                                        FinalizÃƒÂ³
                                    </span>

                                    <strong>

                                        <?php

                                        if ($fin) {

                                            echo htmlspecialchars(
                                                $fin
                                            );

                                        } else {

                                            echo "En curso";

                                        }

                                        ?>

                                    </strong>

                                </div>


                                <!-- DURACIÃƒâ€œN -->

                                <div class="timeline-data">

                                    <span class="timeline-label">
                                        DuraciÃƒÂ³n
                                    </span>

                                    <strong>

                                        <?php

                                        if ($duracion) {

                                            echo htmlspecialchars(
                                                $duracion
                                            );

                                        } else {

                                            echo "En curso";

                                        }

                                        ?>

                                    </strong>

                                </div>


                                <?php if (
                                    $idEstadoHistorial === 3
                                ): ?>


                                    <div class="timeline-data">

                                        <span class="timeline-label">
                                            Solicitado por
                                        </span>

                                        <strong>

                                            <?php

                                            echo htmlspecialchars(
                                                $usuarioMovimiento
                                                ?: $ticket["Solicitante"]
                                                ?: "Sin informaciÃƒÂ³n"
                                            );

                                            ?>

                                        </strong>

                                    </div>


                                <?php elseif (
                                    $ingenieroMovimiento !== ""
                                ): ?>


                                    <div class="timeline-data">

                                        <span class="timeline-label">
                                            Atendido por
                                        </span>

                                        <strong>

                                            <?php

                                                echo htmlspecialchars(
                                                    $ingenieroMovimiento
                                                );

                                            ?>

                                        </strong>

                                    </div>


                                <?php endif; ?>


                            </div>

                        </div>

                    </div>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <div class="sin-historial">

                No hay movimientos registrados
                para este ticket.

            </div>

        <?php endif; ?>


    </div>

</div>


<script>

function mostrarCierre()
{
    const formulario =
        document.getElementById(
            "formCierre"
        );

    if (formulario) {

        formulario.style.display =
            "block";

        formulario.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

        const textarea =
            document.getElementById(
                "comentario_cierre"
            );

        if (textarea) {
            textarea.focus();
        }
    }
}


function ocultarCierre()
{
    const formulario =
        document.getElementById(
            "formCierre"
        );

    if (formulario) {

        formulario.style.display =
            "none";
    }
}

</script>


</body>
</html>
