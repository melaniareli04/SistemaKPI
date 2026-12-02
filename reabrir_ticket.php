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

require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$idTicket = filter_input(INPUT_POST, "idTicket", FILTER_VALIDATE_INT);

if (!$idTicket) {
    header("Location: ingeniero.php");
    exit;
}

try {

    $conexion->beginTransaction();

    $sqlTicket = "SELECT
                        IdTicket,
                        IdUsuario,
                        IdIngeniero,
                        IdEstado
                  FROM tickets
                  WHERE IdTicket = :idTicket
                  LIMIT 1";

    $stmtTicket = $conexion->prepare($sqlTicket);

    $stmtTicket->execute([
        ":idTicket" => $idTicket
    ]);

    $ticket = $stmtTicket->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id=" .
            $idTicket .
            "&error=ticket"
        );

        exit;
    }

    if ((int)$ticket["IdEstado"] !== 2) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id=" .
            $idTicket .
            "&error=estado"
        );

        exit;
    }
    $sqlActualizar = "UPDATE tickets
                      SET
                          IdEstado = 3,
                          IdIngeniero = NULL,
                          FechaCierre = NULL
                      WHERE IdTicket = :idTicket
                      AND IdEstado = 2";

    $stmtActualizar = $conexion->prepare($sqlActualizar);

    $stmtActualizar->execute([
        ":idTicket" => $idTicket
    ]);

    if ($stmtActualizar->rowCount() !== 1) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id=" .
            $idTicket .
            "&error=actualizacion"
        );

        exit;
    }
    $sqlSeguimiento = "INSERT INTO seguimientoticket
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
                           :idTicket,
                           3,
                           :idUsuario,
                           NOW(),
                           NULL,
                           'Ticket reabierto'
                       )";

    $stmtSeguimiento = $conexion->prepare($sqlSeguimiento);

    $stmtSeguimiento->execute([
        ":idTicket" => $idTicket,
        ":idUsuario" => $ticket["IdUsuario"]
    ]);

    $conexion->commit();

    header(
        "Location: detalle_ticket.php?id=" .
        $idTicket .
        "&reabierto=1"
    );

    exit;

} catch (PDOException $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    http_response_code(500);

    exit("Ocurrió un error al reabrir el ticket.");

}
?>