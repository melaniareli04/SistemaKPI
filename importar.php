<?php

session_start();

/* =========================================================
   PROTECCIÓN CSRF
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

        die(
            "La solicitud no es válida o ha expirado."
        );
    }
}


/* =========================================================
   SINCRONIZACIÓN AUTOMÁTICA
========================================================= */

$esAutomatico =
    isset($_GET["automatico"]) &&
    $_GET["automatico"] == "1";


/* =========================================================
   VALIDACIÓN DE ACCESO
========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

$accesoValido =
    (
        $_SESSION["rol"] === "Administrador" &&
        $_SESSION["tipoAcceso"] === "Administrador"
    )
    ||
    (
        $_SESSION["rol"] === "Ingeniero" &&
        in_array(
            $_SESSION["tipoAcceso"],
            ["Gestion", "KPI"],
            true
        )
    );

if (!$accesoValido) {
    header("Location: index.php");
    exit;
}


// =========================================================
// SINCRONIZACIÓN AUTOMÁTICA
// =========================================================

// =========================================================
// CAPTURAR CUALQUIER SALIDA DE conexion.php
// =========================================================

ob_start();

require_once "conexion.php";

ob_end_clean();


// =========================================================
// RESPONDER EN AUTOMÁTICO
// =========================================================

function responderAutomatico(
    $ok,
    $mensaje,
    $extra = []
) {

    $respuesta = array_merge(

        [
            "ok" => $ok,
            "mensaje" => $mensaje
        ],

        $extra

    );


    echo json_encode(

        $respuesta,

        JSON_UNESCAPED_UNICODE

    );


    exit;
}


// =========================================================
// URL DE GOOGLE SHEETS
// =========================================================

$url =
    "https://script.google.com/macros/s/AKfycbxVT4yvdu1Z3Ng8zmSIP_mQ6eqFu8jKE-MkYFgxPzqmedFlZWcC0McufWxZ5KWwxCGe/exec";


$ch =
    curl_init($url);


curl_setopt(
    $ch,
    CURLOPT_RETURNTRANSFER,
    true
);


curl_setopt(
    $ch,
    CURLOPT_FOLLOWLOCATION,
    true
);


curl_setopt(
    $ch,
    CURLOPT_TIMEOUT,
    60
);


curl_setopt(
    $ch,
    CURLOPT_CONNECTTIMEOUT,
    15
);


$respuesta =
    curl_exec($ch);


$codigoHTTP =
    curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );


$errorCurl =
    curl_error($ch);


curl_close($ch);


// =========================================================
// VALIDAR RESPUESTA DE GOOGLE SHEETS
// =========================================================

if ($respuesta === false) {

    $mensaje =
        "No fue posible consultar Google Sheets.";


    if ($errorCurl != "") {

        $mensaje .=
            " Detalle: "
            .
            $errorCurl;

    }


    if ($esAutomatico) {

        responderAutomatico(
            false,
            $mensaje
        );

    }


    die($mensaje);
}


// =========================================================
// VALIDAR CÓDIGO HTTP
// =========================================================

if ($codigoHTTP != 200) {

    $mensaje =
        "Error HTTP al consultar Google Sheets. Código: "
        .
        $codigoHTTP;


    if ($esAutomatico) {

        responderAutomatico(
            false,
            $mensaje
        );

    }


    die($mensaje);
}


// =========================================================
// CONVERTIR RESPUESTA A JSON
// =========================================================

$datos =
    json_decode(
        $respuesta,
        true
    );


// =========================================================
// VALIDAR JSON
// =========================================================

if (
    $datos === null &&
    json_last_error() !== JSON_ERROR_NONE
) {

    $mensaje =
        "Error: la respuesta de Google Sheets no tiene un formato JSON válido.";


    if ($esAutomatico) {

        responderAutomatico(
            false,
            $mensaje
        );

    }


    die($mensaje);
}


// =========================================================
// VALIDAR ARREGLO DE DATOS
// =========================================================

if (!isset($datos["datos"])) {

    $mensaje =
        "Error: no se encontró el arreglo datos en la respuesta de Google Sheets.";


    if ($esAutomatico) {

        responderAutomatico(
            false,
            $mensaje
        );

    }


    die($mensaje);
}


$registros =
    $datos["datos"];


// =========================================================
// CONTADORES
// =========================================================

$insertados = 0;

$actualizados = 0;

$omitidos = 0;

$errores = 0;


// =========================================================
// GUARDAR ERRORES
// =========================================================

$listaErrores = [];


// =========================================================
// CONVERTIR FECHA DEL SHEET
// =========================================================

function convertirFechaSheet($fecha)
{

    $fecha =
        trim($fecha);


    if ($fecha == "") {

        return null;

    }


    $formatos = [

        "d/m/Y H:i:s",

        "d/m/Y H:i"

    ];


    foreach ($formatos as $formato) {

        $fechaObjeto =
            DateTime::createFromFormat(
                $formato,
                $fecha
            );


        if ($fechaObjeto !== false) {

            return $fechaObjeto->format(
                "Y-m-d H:i:s"
            );

        }

    }


    return null;
}


// =========================================================
// OBTENER FECHAS DE CORREO
// =========================================================

function obtenerFechaCorreo($texto)
{

    $texto =
        trim($texto);


    if ($texto == "") {

        return null;

    }


    $patron =
        '/(\d{1,2}\/\d{1,2}\/\d{4})\s+(\d{1,2}:\d{2}:\d{2})/';


    if (
        preg_match(
            $patron,
            $texto,
            $coincidencia
        )
    ) {

        $fechaTexto =
            $coincidencia[1]
            .
            " "
            .
            $coincidencia[2];


        $fechaObjeto =
            DateTime::createFromFormat(
                "m/d/Y H:i:s",
                $fechaTexto
            );


        if ($fechaObjeto !== false) {

            return $fechaObjeto->format(
                "Y-m-d H:i:s"
            );

        }

    }


    return null;
}


// =========================================================
// CALCULAR TIEMPO
// =========================================================

function calcularTiempo(
    $fechaInicio,
    $fechaFin
)
{

    if (
        $fechaInicio === null ||
        $fechaFin === null
    ) {

        return null;
    }


    try {

        $inicio =
            new DateTime(
                $fechaInicio
            );


        $fin =
            new DateTime(
                $fechaFin
            );


        $segundos =
            $fin->getTimestamp()
            -
            $inicio->getTimestamp();


        if ($segundos < 0) {

            return null;

        }


        $horas =
            floor(
                $segundos / 3600
            );


        $minutos =
            floor(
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

    } catch (Exception $e) {

        return null;

    }

}


// =========================================================
// OBTENER ID DEL ESTADO
// =========================================================

function obtenerIdEstado($status)
{

    $status =
        trim($status);


    if ($status == "") {

        return null;

    }


    $status =
        strtolower($status);


    $status =
        preg_replace(
            '/\s+/',
            ' ',
            $status
        );


    $status =
        trim($status);


    // ON HOLD
    if ($status === "on hold") {

        return 1;

    }


    // CLOSED
    if ($status === "closed") {

        return 2;

    }


    // Cualquier otro estado
    return null;
}


// =========================================================
// RECORRER REGISTROS
// =========================================================

foreach ($registros as $fila) {

    $numeroTicket = "";


    try {

        // =================================================
        // OBTENER DATOS DEL SHEET
        // =================================================

        $nombre =
            trim(
                $fila["Nombre"] ?? ""
            );


        $correo =
            trim(
                $fila["Correo electrónico"] ?? ""
            );


        $area =
            trim(
                $fila["Area"] ?? ""
            );


        $rol =
            trim(
                $fila["Yo soy?"] ?? ""
            );


        $tipoProblema =
            trim(
                $fila["Tipo de Problema"] ?? ""
            );


        $descripcion =
            trim(
                $fila["Descripcion"]
                ??
                $fila["Descripción"]
                ??
                ""
            );


        $notas =
            trim(
                $fila["Notas"] ?? ""
            );


        $status =
            trim(
                $fila["Status"] ?? ""
            );


        $numeroTicket =
            trim(
                $fila["Case No"] ?? ""
            );


        $timestamp =
            trim(
                $fila["Timestamp"] ?? ""
            );


        $requesterStatus =
            trim(
                $fila["Requester - Send Status"] ?? ""
            );


        $supportStatus =
            trim(
                $fila["Support Team - Send Status"] ?? ""
            );


        $confirmationStatus =
            trim(
                $fila["Status Confirmation - Send Status"] ?? ""
            );


        // =================================================
        // VALIDAR CASE NO
        // =================================================

        if ($numeroTicket == "") {

            throw new Exception(
                "El registro no tiene Case No."
            );

        }


        // =================================================
        // FECHAS
        // =================================================

        $fechaTicket =
            convertirFechaSheet(
                $timestamp
            );


        $fechaRequester =
            obtenerFechaCorreo(
                $requesterStatus
            );


        $fechaSupport =
            obtenerFechaCorreo(
                $supportStatus
            );


        $fechaConfirmation =
            obtenerFechaCorreo(
                $confirmationStatus
            );


        // =================================================
        // TIEMPOS KPI
        // =================================================

        $tiempoRespuesta =
            calcularTiempo(
                $fechaRequester,
                $fechaSupport
            );


        $tiempoSolucion =
            calcularTiempo(
                $fechaSupport,
                $fechaConfirmation
            );


        $tiempoEspera =
            calcularTiempo(
                $fechaTicket,
                $fechaSupport
            );


        // =================================================
        // OBTENER ESTADO DESDE GOOGLE SHEETS
        // =================================================

        $idEstadoSheet =
            obtenerIdEstado(
                $status
            );


        // =================================================
        // CORRECCIÓN T-02
        //
        // Usar el estado obtenido de Google Sheets.
        // Si no existe o no es reconocido, usar estado 3.
        // =================================================

        $idEstado =
            $idEstadoSheet ?? 3;


        // =================================================
        // BUSCAR TICKET EXISTENTE
        // =================================================

        $sql = "
            SELECT
                IdTicket,
                IdEstado
            FROM tickets
            WHERE NumeroTicket = :numeroTicket
            LIMIT 1
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":numeroTicket" =>
                $numeroTicket

        ]);


        $ticketExistente =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        // =================================================
        // TICKET EXISTENTE
        // =================================================

        if ($ticketExistente) {

            $idTicket =
                $ticketExistente["IdTicket"];


            // ---------------------------------------------
            // ACTUALIZAR DESCRIPCIÓN
            // ---------------------------------------------

            $sql = "
                UPDATE tickets
                SET Descripcion = :descripcion
                WHERE IdTicket = :idTicket
            ";


            $stmt =
                $conexion->prepare(
                    $sql
                );


            $stmt->execute([

                ":descripcion" =>
                    $descripcion,

                ":idTicket" =>
                    $idTicket

            ]);


            // ---------------------------------------------
            // ACTUALIZAR TIEMPOS
            //
            // IMPORTANTE:
            // Solo se actualizan si el valor actual está
            // vacío o es NULL.
            //
            // Esto evita sobrescribir los tiempos calculados
            // por el sistema.
            // ---------------------------------------------

            $camposTiempo = [];

            $parametrosTiempo = [

                ":idTicket" =>
                    $idTicket

            ];


            // TIEMPO DE RESPUESTA

            if ($tiempoRespuesta !== null) {

                $camposTiempo[] =
                    "TiempoRespuesta =
                        CASE
                            WHEN TiempoRespuesta IS NULL
                                 OR TRIM(TiempoRespuesta) = ''
                            THEN :respuesta
                            ELSE TiempoRespuesta
                        END";


                $parametrosTiempo[":respuesta"] =
                    $tiempoRespuesta;

            }


            // TIEMPO DE SOLUCIÓN

            if ($tiempoSolucion !== null) {

                $camposTiempo[] =
                    "TiempoSolucion =
                        CASE
                            WHEN TiempoSolucion IS NULL
                                 OR TRIM(TiempoSolucion) = ''
                            THEN :solucion
                            ELSE TiempoSolucion
                        END";


                $parametrosTiempo[":solucion"] =
                    $tiempoSolucion;

            }


            // TIEMPO DE ESPERA

            if ($tiempoEspera !== null) {

                $camposTiempo[] =
                    "TiempoEspera =
                        CASE
                            WHEN TiempoEspera IS NULL
                                 OR TRIM(TiempoEspera) = ''
                            THEN :espera
                            ELSE TiempoEspera
                        END";


                $parametrosTiempo[":espera"] =
                    $tiempoEspera;

            }


            // ---------------------------------------------
            // EJECUTAR ACTUALIZACIÓN DE TIEMPOS
            // ---------------------------------------------

            if (!empty($camposTiempo)) {

                $sql =
                    "UPDATE tiemposticket SET "
                    .
                    implode(
                        ", ",
                        $camposTiempo
                    )
                    .
                    " WHERE IdTicket = :idTicket";


                $stmt =
                    $conexion->prepare(
                        $sql
                    );


                $stmt->execute(
                    $parametrosTiempo
                );

            }


            $actualizados++;

            $omitidos++;

            continue;

        }


        // =================================================
        // BUSCAR / CREAR USUARIO
        // =================================================

        $sql = "
            SELECT IdUsuario
            FROM usuarios
            WHERE Correo = :correo
            LIMIT 1
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":correo" =>
                $correo

        ]);


        $usuarioBD =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        if ($usuarioBD) {

            $idUsuario =
                $usuarioBD["IdUsuario"];


            if ($area != "") {

                $sql = "
                    UPDATE usuarios
                    SET
                        Nombre = :nombre,
                        Area = :area,
                        Rol = :rol
                    WHERE IdUsuario = :idUsuario
                ";


                $stmt =
                    $conexion->prepare(
                        $sql
                    );


                $stmt->execute([

                    ":nombre" =>
                        $nombre,

                    ":area" =>
                        $area,

                    ":rol" =>
                        $rol,

                    ":idUsuario" =>
                        $idUsuario

                ]);

            }

        } else {

            // ---------------------------------------------
            // CREAR USUARIO
            // ---------------------------------------------

            $sql = "
                INSERT INTO usuarios
                (
                    Nombre,
                    Correo,
                    Area,
                    Rol
                )
                VALUES
                (
                    :nombre,
                    :correo,
                    :area,
                    :rol
                )
            ";


            $stmt =
                $conexion->prepare(
                    $sql
                );


            $stmt->execute([

                ":nombre" =>
                    $nombre,

                ":correo" =>
                    $correo,

                ":area" =>
                    $area,

                ":rol" =>
                    $rol

            ]);


            $idUsuario =
                $conexion->lastInsertId();

        }


        // =================================================
        // CREAR / BUSCAR PROBLEMA
        // =================================================

        $sql = "
            SELECT IdProblema
            FROM problema
            WHERE Descripcion = :descripcion
            LIMIT 1
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":descripcion" =>
                $tipoProblema

        ]);


        $problemaBD =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        if ($problemaBD) {

            $idProblema =
                $problemaBD["IdProblema"];

        } else {

            $sql = "
                INSERT INTO problema
                (
                    Descripcion
                )
                VALUES
                (
                    :descripcion
                )
            ";


            $stmt =
                $conexion->prepare(
                    $sql
                );


            $stmt->execute([

                ":descripcion" =>
                    $tipoProblema

            ]);


            $idProblema =
                $conexion->lastInsertId();

        }


        // =================================================
        // INSERTAR TICKET NUEVO
        // =================================================

        $sql = "
            INSERT INTO tickets
            (
                NumeroTicket,
                IdUsuario,
                IdProblema,
                Descripcion,
                IdEstado,
                FechaCreacion
            )
            VALUES
            (
                :numeroTicket,
                :idUsuario,
                :idProblema,
                :descripcion,
                :idEstado,
                :fecha
            )
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":numeroTicket" =>
                $numeroTicket,

            ":idUsuario" =>
                $idUsuario,

            ":idProblema" =>
                $idProblema,

            ":descripcion" =>
                $descripcion,

            ":idEstado" =>
                $idEstado,

            ":fecha" =>
                $fechaTicket

        ]);


        $idTicket =
            $conexion->lastInsertId();


        // =================================================
        // CREAR COMENTARIO
        // =================================================

        $comentario = "";


        if ($descripcion != "") {

            $comentario .=
                "Descripción: "
                .
                $descripcion;

        }


        if ($notas != "") {

            if ($comentario != "") {

                $comentario .= "\n";

            }


            $comentario .=
                "Notas: "
                .
                $notas;

        }


        // =================================================
        // FECHAS DE SEGUIMIENTO
        // =================================================

        $fechaInicio =
            $fechaRequester;


        if ($fechaInicio === null) {

            $fechaInicio =
                $fechaTicket;

        }


        $fechaFin =
            $fechaConfirmation;


        // =================================================
        // INSERTAR SEGUIMIENTO
        // =================================================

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
                :idTicket,
                :idEstado,
                :idUsuario,
                :finicio,
                :ffin,
                :comentario
            )
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":idTicket" =>
                $idTicket,

            ":idEstado" =>
                $idEstado,

            ":idUsuario" =>
                $idUsuario,

            ":finicio" =>
                $fechaInicio,

            ":ffin" =>
                $fechaFin,

            ":comentario" =>
                $comentario

        ]);


        // =================================================
        // INSERTAR TIEMPOS DEL TICKET
        // =================================================

        $tiempoReapertura =
            null;


        $sql = "
            INSERT INTO tiemposticket
            (
                IdTicket,
                TiempoRespuesta,
                TiempoSolucion,
                TiempoEspera,
                TiempoReapertura
            )
            VALUES
            (
                :idTicket,
                :respuesta,
                :solucion,
                :espera,
                :reapertura
            )
        ";


        $stmt =
            $conexion->prepare(
                $sql
            );


        $stmt->execute([

            ":idTicket" =>
                $idTicket,

            ":respuesta" =>
                $tiempoRespuesta,

            ":solucion" =>
                $tiempoSolucion,

            ":espera" =>
                $tiempoEspera,

            ":reapertura" =>
                $tiempoReapertura

        ]);


        $insertados++;


    } catch (Exception $e) {

        $errores++;


        $mensajeError =
            "Case No "
            .
            (
                $numeroTicket !== ""
                    ? $numeroTicket
                    : "sin número"
            )
            .
            ": "
            .
            $e->getMessage();


        $listaErrores[] =
            $mensajeError;


        if (!$esAutomatico) {

            echo "<p style='color:red'>";


            echo htmlspecialchars(
                $mensajeError
            );


            echo "</p>";

        }

    }

}


// =========================================================
// MENSAJE FINAL
// =========================================================

$mensajeFinal =
    "Sincronización completada. "
    .
    "Nuevos: "
    .
    $insertados
    .
    ", actualizados: "
    .
    $actualizados
    .
    ", existentes: "
    .
    $omitidos
    .
    ", errores: "
    .
    $errores
    .
    ".";


// =========================================================
// RESPUESTA PARA SINCRONIZACIÓN AUTOMÁTICA
// =========================================================

if ($esAutomatico) {

    responderAutomatico(

        true,

        $mensajeFinal,

        [

            "registros_recibidos" =>
                count($registros),

            "insertados" =>
                $insertados,

            "actualizados" =>
                $actualizados,

            "existentes" =>
                $omitidos,

            "errores" =>
                $errores,

            "detalle_errores" =>
                $listaErrores

        ]

    );

}


// =========================================================
// RESPUESTA PARA ACTUALIZACIÓN MANUAL
// =========================================================

echo "<h2>Importación terminada</h2>";


echo "<p>";

echo "<strong>Registros recibidos:</strong> ";

echo count($registros);

echo "</p>";


echo "<p>";

echo "<strong>Registros nuevos:</strong> ";

echo $insertados;

echo "</p>";


echo "<p>";

echo "<strong>Registros actualizados:</strong> ";

echo $actualizados;

echo "</p>";


echo "<p>";

echo "<strong>Registros existentes:</strong> ";

echo $omitidos;

echo "</p>";


echo "<p>";

echo "<strong>Registros con error:</strong> ";

echo $errores;

echo "</p>";

?>