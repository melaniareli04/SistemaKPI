<?php

session_start();
if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "Ingeniero" ||
    !isset($_SESSION["idIngeniero"])
) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";

$idTicket = $_POST["idTicket"] ?? null;
$idIngeniero = $_SESSION["idIngeniero"];

if (!$idTicket || !is_numeric($idTicket)) {
    header("Location: ingeniero.php");
    exit;
}
try {

    $conexion->beginTransaction();

    $sql = "SELECT
                FechaCreacion,
                IdEstado,
                IdIngeniero
            FROM tickets
            WHERE IdTicket = :idTicket
            AND IdIngeniero = :idIngeniero
            AND IdEstado IN (1, 3)
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":idTicket" => $idTicket,
        ":idIngeniero" => $idIngeniero
    ]);

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id="
            . $idTicket
            . "&error=cerrar"
        );

        exit;
    }

    $fechaCierre = new DateTime();

    $fechaCreacion = new DateTime(
        $ticket["FechaCreacion"]
    );

    $diferencia = $fechaCreacion->diff(
        $fechaCierre
    );


    $horas = ($diferencia->days * 24)
           + $diferencia->h;

    $minutos = $diferencia->i;

    $segundos = $diferencia->s;


    $tiempoSolucion = sprintf(
        "%02d:%02d:%02d",
        $horas,
        $minutos,
        $segundos
    );

    $sqlActualizar = "UPDATE tickets
                      SET IdEstado = 2,
                          FechaCierre = :fechaCierre
                      WHERE IdTicket = :idTicket
                      AND IdIngeniero = :idIngeniero
                      AND IdEstado IN (1, 3)";

    $stmtActualizar = $conexion->prepare(
        $sqlActualizar
    );

    $stmtActualizar->execute([
        ":fechaCierre" => $fechaCierre->format(
            "Y-m-d H:i:s"
        ),
        ":idTicket" => $idTicket,
        ":idIngeniero" => $idIngeniero
    ]);

    if ($stmtActualizar->rowCount() !== 1) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id="
            . $idTicket
            . "&error=cerrar"
        );

        exit;
    }

    $sqlTiempo = "UPDATE tiemposticket
                  SET TiempoSolucion = :tiempoSolucion
                  WHERE IdTicket = :idTicket";

    $stmtTiempo = $conexion->prepare(
        $sqlTiempo
    );

    $stmtTiempo->execute([
        ":tiempoSolucion" => $tiempoSolucion,
        ":idTicket" => $idTicket
    ]);

    $sqlSeguimiento = "UPDATE seguimientoticket
                       SET FFin = :fechaCierre,
                           Comentario =
                           'Ticket cerrado por un ingeniero'
                       WHERE IdSeguimiento = (
                           SELECT IdSeguimiento
                           FROM (
                               SELECT IdSeguimiento
                               FROM seguimientoticket
                               WHERE IdTicket = :idTicket
                               AND IdEstado = 3
                               AND FFin IS NULL
                               ORDER BY IdSeguimiento DESC
                               LIMIT 1
                           ) AS seguimiento
                       )";

    $stmtSeguimiento = $conexion->prepare(
        $sqlSeguimiento
    );

    $stmtSeguimiento->execute([
        ":fechaCierre" => $fechaCierre->format(
            "Y-m-d H:i:s"
        ),
        ":idTicket" => $idTicket
    ]);

    $conexion->commit();

    header(
        "Location: detalle_ticket.php?id="
        . $idTicket
        . "&cerrado=1"
    );

    exit;


} catch (PDOException $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    http_response_code(500);

    exit(
        "Ocurrió un error al cerrar el ticket: "
        . htmlspecialchars(
            $e->getMessage()
        )
    );
}

?>