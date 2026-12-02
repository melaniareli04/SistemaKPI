<?php

session_start();

/* =========================================================
   VALIDAR SESIÓN
   ========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"]) ||
    !isset($_SESSION["idIngeniero"])
) {
    header("Location: index.php");
    exit;
}


/* =========================================================
   VALIDAR QUE SEA INGENIERO DE GESTIÓN
   ========================================================= */

if (
    $_SESSION["rol"] !== "Ingeniero" ||
    $_SESSION["tipoAcceso"] !== "Gestion"
) {
    header("Location: index.php");
    exit;
}


require_once "conexion.php";


/* =========================================================
   DATOS RECIBIDOS
   ========================================================= */

$idTicket = $_POST["idTicket"] ?? null;
$idIngeniero = $_SESSION["idIngeniero"];


/* =========================================================
   VALIDAR ID DEL TICKET
   ========================================================= */

if (!$idTicket || !is_numeric($idTicket)) {
    header("Location: ingeniero.php");
    exit;
}


try {

    /* =====================================================
       INICIAR TRANSACCIÓN
       ===================================================== */

    $conexion->beginTransaction();


    /* =====================================================
       BUSCAR TICKET
       ===================================================== */

    $sql = "SELECT
                IdTicket,
                IdIngeniero,
                IdUsuario,
                IdEstado
            FROM tickets
            WHERE IdTicket = :idTicket
            LIMIT 1";

    $stmt = $conexion->prepare($sql);

    $stmt->execute([
        ":idTicket" => $idTicket
    ]);

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);


    /* =====================================================
       VALIDAR QUE EXISTA
       ===================================================== */

    if (!$ticket) {

        $conexion->rollBack();

        header("Location: ingeniero.php");

        exit;
    }


    /* =====================================================
       VALIDAR ESTADO DEL TICKET
       
       1 = On Hold
       3 = Abierto
       ===================================================== */

    if (
        (int)$ticket["IdEstado"] !== 1 &&
        (int)$ticket["IdEstado"] !== 3
    ) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id="
            . $idTicket
            . "&error=cerrado"
        );

        exit;
    }


    /* =====================================================
       VALIDAR QUE NO TENGA INGENIERO
       ===================================================== */

    if (
        $ticket["IdIngeniero"] !== null &&
        $ticket["IdIngeniero"] !== ""
    ) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id="
            . $idTicket
            . "&error=tomado"
        );

        exit;
    }


    /* =====================================================
       ASIGNAR TICKET
       ===================================================== */

    $sqlActualizar = "UPDATE tickets
                      SET IdIngeniero = :idIngeniero
                      WHERE IdTicket = :idTicket
                      AND IdIngeniero IS NULL
                      AND IdEstado IN (1, 3)";

    $stmtActualizar = $conexion->prepare($sqlActualizar);

    $stmtActualizar->execute([
        ":idIngeniero" => $idIngeniero,
        ":idTicket" => $idTicket
    ]);


    /* =====================================================
       VERIFICAR QUE SE HAYA ASIGNADO
       ===================================================== */

    if ($stmtActualizar->rowCount() !== 1) {

        $conexion->rollBack();

        header(
            "Location: detalle_ticket.php?id="
            . $idTicket
            . "&error=tomado"
        );

        exit;
    }


    /* =====================================================
       REGISTRAR SEGUIMIENTO
       ===================================================== */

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
                           :comentario
                       )";

    $stmtSeguimiento = $conexion->prepare($sqlSeguimiento);

    $stmtSeguimiento->execute([
        ":idTicket" => $idTicket,
        ":idUsuario" => $ticket["IdUsuario"],
        ":comentario" => "Ticket tomado por un ingeniero"
    ]);


    /* =====================================================
       CONFIRMAR CAMBIOS
       ===================================================== */

    $conexion->commit();


    /* =====================================================
       REGRESAR AL DETALLE
       ===================================================== */

    header(
        "Location: detalle_ticket.php?id="
        . $idTicket
        . "&tomado=1"
    );

    exit;


} catch (PDOException $e) {

    /* =====================================================
       CANCELAR CAMBIOS SI OCURRE UN ERROR
       ===================================================== */

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    http_response_code(500);

    exit(
        "Ocurrió un error al tomar el ticket: "
        . htmlspecialchars($e->getMessage())
    );
}

?>
```