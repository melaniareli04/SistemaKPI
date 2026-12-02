<?php

session_start();

/* =========================================================
   VALIDACIÓN DE ACCESO
   ========================================================= */

if (
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "Administrador" ||
    !isset($_SESSION["tipoAcceso"]) ||
    $_SESSION["tipoAcceso"] !== "Administrador"
) {
    header("Location: index.php");
    exit;
}


/* =========================================================
   CONEXIÓN
   ========================================================= */

ob_start();

require_once __DIR__ . "/conexion.php";

ob_end_clean();


/* =========================================================
   PHPSPREADSHEET
   ========================================================= */

require_once __DIR__ . "/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;


/* =========================================================
   CONFIGURACIÓN
   ========================================================= */

date_default_timezone_set("America/Mexico_City");


/* =========================================================
   COLORES DEL SISTEMA
   ========================================================= */

$azulOscuro = "075DA6";
$azul = "369DF7";
$azulClaro = "BADDFC";
$azulTexto = "032645";
$gris = "9DA0A3";
$verde = "36A879";
$naranja = "F2A541";
$blanco = "FFFFFF";


/* =========================================================
   CONFIGURAR HOJA
   ========================================================= */

function configurarHoja($hoja)
{
    $hoja->setShowGridlines(false);

    $hoja->getSheetView()
        ->setZoomScale(90);

    $hoja->freezePane("A5");

    $hoja->setSelectedCell("A1");

    $hoja->getDefaultRowDimension()
        ->setRowHeight(20);

    $hoja->getStyle("A1:Z200")
        ->getFont()
        ->setName("Calibri")
        ->setSize(11);
}


/* =========================================================
   COLOCAR TÍTULO
   ========================================================= */

function colocarTitulo(
    $hoja,
    $rango,
    $texto,
    $azulOscuro,
    $blanco
) {
    $hoja->mergeCells($rango);

    $celda =
        explode(":", $rango)[0];

    $hoja->setCellValue(
        $celda,
        $texto
    );

    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 16,

                "bold" => true,

                "color" => [
                    "rgb" => $blanco
                ]
            ],

            "fill" => [

                "fillType" =>
                    Fill::FILL_SOLID,

                "startColor" => [
                    "rgb" => $azulOscuro
                ]
            ],

            "alignment" => [

                "horizontal" =>
                    Alignment::HORIZONTAL_CENTER,

                "vertical" =>
                    Alignment::VERTICAL_CENTER
            ]
        ]);

    $hoja->getRowDimension(1)
        ->setRowHeight(32);
}


/* =========================================================
   COLOCAR SUBTÍTULO
   ========================================================= */

function colocarSubtitulo(
    $hoja,
    $rango,
    $texto,
    $azulTexto
) {
    $hoja->mergeCells($rango);

    $celda =
        explode(":", $rango)[0];

    $hoja->setCellValue(
        $celda,
        $texto
    );

    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 10,

                "italic" => true,

                "color" => [
                    "rgb" => $azulTexto
                ]
            ],

            "alignment" => [

                "horizontal" =>
                    Alignment::HORIZONTAL_CENTER,

                "vertical" =>
                    Alignment::VERTICAL_CENTER
            ]
        ]);

    $hoja->getRowDimension(2)
        ->setRowHeight(25);
}


/* =========================================================
   ESTILO DE ENCABEZADOS
   ========================================================= */

function estiloEncabezado(
    $hoja,
    $rango,
    $azulClaro,
    $azulTexto
) {
    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 11,

                "bold" => true,

                "color" => [
                    "rgb" => $azulTexto
                ]
            ],

            "fill" => [

                "fillType" =>
                    Fill::FILL_SOLID,

                "startColor" => [
                    "rgb" => $azulClaro
                ]
            ],

            "alignment" => [

                "horizontal" =>
                    Alignment::HORIZONTAL_CENTER,

                "vertical" =>
                    Alignment::VERTICAL_CENTER,

                "wrapText" => true
            ],

            "borders" => [

                "allBorders" => [

                    "borderStyle" =>
                        Border::BORDER_THIN,

                    "color" => [
                        "rgb" => "9DA0A3"
                    ]
                ]
            ]
        ]);
}


/* =========================================================
   ESTILO DE TABLA
   ========================================================= */

function estiloTabla(
    $hoja,
    $rango,
    $azulTexto
) {
    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 10,

                "color" => [
                    "rgb" => $azulTexto
                ]
            ],

            "alignment" => [

                "vertical" =>
                    Alignment::VERTICAL_CENTER,

                "wrapText" => true
            ],

            "borders" => [

                "allBorders" => [

                    "borderStyle" =>
                        Border::BORDER_THIN,

                    "color" => [
                        "rgb" => "D7EAF8"
                    ]
                ]
            ]
        ]);
}


/* =========================================================
   ENCABEZADO DE RESUMEN
   ========================================================= */

function estiloResumenEncabezado(
    $hoja,
    $rango,
    $azulOscuro,
    $blanco
) {
    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 11,

                "bold" => true,

                "color" => [
                    "rgb" => $blanco
                ]
            ],

            "fill" => [

                "fillType" =>
                    Fill::FILL_SOLID,

                "startColor" => [
                    "rgb" => $azulOscuro
                ]
            ],

            "alignment" => [

                "horizontal" =>
                    Alignment::HORIZONTAL_CENTER,

                "vertical" =>
                    Alignment::VERTICAL_CENTER
            ],

            "borders" => [

                "allBorders" => [

                    "borderStyle" =>
                        Border::BORDER_THIN,

                    "color" => [
                        "rgb" => "9DA0A3"
                    ]
                ]
            ]
        ]);
}


/* =========================================================
   ESTILO DE RESUMEN
   ========================================================= */

function estiloResumen(
    $hoja,
    $rango,
    $azulTexto
) {
    $hoja->getStyle($rango)
        ->applyFromArray([

            "font" => [

                "name" => "Calibri",

                "size" => 11,

                "color" => [
                    "rgb" => $azulTexto
                ]
            ],

            "alignment" => [

                "horizontal" =>
                    Alignment::HORIZONTAL_CENTER,

                "vertical" =>
                    Alignment::VERTICAL_CENTER
            ],

            "borders" => [

                "allBorders" => [

                    "borderStyle" =>
                        Border::BORDER_THIN,

                    "color" => [
                        "rgb" => "D7EAF8"
                    ]
                ]
            ]
        ]);
}


/* =========================================================
   FORMATO DE TIEMPO
   ========================================================= */

function formatoTiempoExcel($segundos)
{
    if (
        $segundos === null ||
        $segundos === ""
    ) {
        return "Sin datos";
    }

    $segundos =
        (int)round($segundos);

    $horas =
        floor($segundos / 3600);

    $minutos =
        floor(
            ($segundos % 3600) / 60
        );

    $segundosRestantes =
        $segundos % 60;

    return
        $horas . " h, " .
        $minutos . " min, " .
        $segundosRestantes . " s";
}


/* =========================================================
   FILTROS RECIBIDOS
   ========================================================= */

$filtroEstado =
    $_GET["estado"] ?? "";

$filtroIngeniero =
    $_GET["ingeniero"] ?? "";

$filtroArea =
    $_GET["area"] ?? "";


/* =========================================================
   CONDICIONES
   ========================================================= */

$where = [];

$parametros = [];


/* =========================================================
   FILTRO ESTADO
   ========================================================= */

if ($filtroEstado !== "") {

    if ($filtroEstado === "abierto") {

        $where[] =
            "t.IdEstado IN (1,3)";

    } elseif ($filtroEstado === "cerrado") {

        $where[] =
            "t.IdEstado = 2";
    }
}


/* =========================================================
   FILTRO INGENIERO
   ========================================================= */

if ($filtroIngeniero !== "") {

    if ($filtroIngeniero === "sin") {

        $where[] =
            "t.IdIngeniero IS NULL";

    } else {

        $where[] =
            "t.IdIngeniero = :ingeniero";

        $parametros["ingeniero"] =
            $filtroIngeniero;
    }
}


/* =========================================================
   FILTRO ÁREA
   ========================================================= */

if ($filtroArea !== "") {

    $where[] =
        "u.Area = :area";

    $parametros["area"] =
        $filtroArea;
}


/* =========================================================
   WHERE FINAL
   ========================================================= */

$whereSQL = "";

if (!empty($where)) {

    $whereSQL =
        " WHERE " .
        implode(
            " AND ",
            $where
        );
}


/* =========================================================
   OBTENER NOMBRE DEL INGENIERO
   ========================================================= */

$nombreIngenieroFiltro = "";

if ($filtroIngeniero !== "") {

    if ($filtroIngeniero === "sin") {

        $nombreIngenieroFiltro =
            "Sin ingeniero";

    } else {

        $sqlNombreIngeniero = "
            SELECT Nombre
            FROM ingenieros
            WHERE IdIngeniero = :idIngeniero
            LIMIT 1
        ";

        $stmtNombreIngeniero =
            $conexion->prepare(
                $sqlNombreIngeniero
            );

        $stmtNombreIngeniero->execute([
            "idIngeniero" =>
                $filtroIngeniero
        ]);

        $nombreIngenieroFiltro =
            $stmtNombreIngeniero->fetchColumn();

        if (
            !$nombreIngenieroFiltro
        ) {

            $nombreIngenieroFiltro =
                "Sin ingeniero";
        }
    }

} else {

    $nombreIngenieroFiltro =
        "Todos";
}


/* =========================================================
   TEXTO DE FILTROS PARA EL EXCEL
   ========================================================= */

$filtrosTexto = [];


/* Estado */

if ($filtroEstado === "abierto") {

    $filtrosTexto[] =
        "Estado: Abiertos";

} elseif ($filtroEstado === "cerrado") {

    $filtrosTexto[] =
        "Estado: Cerrados";

} else {

    $filtrosTexto[] =
        "Estado: Todos";
}


/* Ingeniero */

$filtrosTexto[] =
    "Ingeniero: " .
    $nombreIngenieroFiltro;


/* Área */

if ($filtroArea !== "") {

    $filtrosTexto[] =
        "Área: " .
        $filtroArea;

} else {

    $filtrosTexto[] =
        "Área: Todas";
}


$textoFiltros =
    implode(
        " | ",
        $filtrosTexto
    );


/* =========================================================
   TOTAL DE TICKETS
   ========================================================= */

$sqlTotal = "
    SELECT COUNT(*)

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    $whereSQL
";

$stmtTotal =
    $conexion->prepare(
        $sqlTotal
    );

$stmtTotal->execute(
    $parametros
);

$totalTickets =
    (int)$stmtTotal->fetchColumn();


/* =========================================================
   TICKETS ABIERTOS
   ========================================================= */

$whereAbiertos =
    $where;

$parametrosAbiertos =
    $parametros;

$whereAbiertos[] =
    "t.IdEstado IN (1,3)";

$whereAbiertosSQL =
    " WHERE " .
    implode(
        " AND ",
        $whereAbiertos
    );


$sqlAbiertos = "
    SELECT COUNT(*)

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    $whereAbiertosSQL
";

$stmtAbiertos =
    $conexion->prepare(
        $sqlAbiertos
    );

$stmtAbiertos->execute(
    $parametrosAbiertos
);

$ticketsAbiertos =
    (int)$stmtAbiertos->fetchColumn();


/* =========================================================
   TICKETS CERRADOS
   ========================================================= */

$whereCerrados =
    $where;

$parametrosCerrados =
    $parametros;

$whereCerrados[] =
    "t.IdEstado = 2";

$whereCerradosSQL =
    " WHERE " .
    implode(
        " AND ",
        $whereCerrados
    );


$sqlCerrados = "
    SELECT COUNT(*)

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    $whereCerradosSQL
";

$stmtCerrados =
    $conexion->prepare(
        $sqlCerrados
    );

$stmtCerrados->execute(
    $parametrosCerrados
);

$ticketsCerrados =
    (int)$stmtCerrados->fetchColumn();


/* =========================================================
   REPORTE DE TICKETS
   ========================================================= */

$sqlTickets = "
    SELECT

        t.IdTicket,

        t.NumeroTicket,

        u.Nombre AS Solicitante,

        u.Area AS Area,

        p.Descripcion AS Problema,

        e.Estado AS Estado,

        e.Descripcion AS DescripcionEstado,

        t.FechaCreacion,

        t.FechaCierre,

        t.IdIngeniero,

        i.Nombre AS Ingeniero

    FROM tickets t

    LEFT JOIN usuarios u
        ON t.IdUsuario = u.IdUsuario

    LEFT JOIN problema p
        ON t.IdProblema = p.IdProblema

    LEFT JOIN estadoticket e
        ON t.IdEstado = e.IdEstado

    LEFT JOIN ingenieros i
        ON t.IdIngeniero = i.IdIngeniero

    $whereSQL

    ORDER BY
        t.FechaCreacion DESC
";

$stmtTickets =
    $conexion->prepare(
        $sqlTickets
    );

$stmtTickets->execute(
    $parametros
);

$tickets =
    $stmtTickets->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   RENDIMIENTO POR INGENIERO
   ========================================================= */

$sqlRendimiento = "
    SELECT

        i.IdIngeniero,

        i.Nombre AS Ingeniero,

        COUNT(
            CASE
                WHEN t.IdEstado = 2
                THEN t.IdTicket
            END
        ) AS TicketsCerrados,

        AVG(
            CASE
                WHEN t.IdEstado = 2
                     AND tt.TiempoSolucion IS NOT NULL
                     AND TRIM(tt.TiempoSolucion) <> ''
                THEN TIME_TO_SEC(tt.TiempoSolucion)
            END
        ) AS PromedioSolucion

    FROM ingenieros i

    LEFT JOIN tickets t
        ON t.IdIngeniero = i.IdIngeniero

    LEFT JOIN tiemposticket tt
        ON tt.IdTicket = t.IdTicket

    GROUP BY
        i.IdIngeniero,
        i.Nombre

    ORDER BY
        i.IdIngeniero
";

$stmtRendimiento =
    $conexion->query(
        $sqlRendimiento
    );

$rendimiento =
    $stmtRendimiento->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   CREAR LIBRO
   ========================================================= */

$spreadsheet =
    new Spreadsheet();


/* =========================================================
   ELIMINAR HOJA INICIAL
   ========================================================= */

$hojaInicial =
    $spreadsheet->getActiveSheet();

$spreadsheet->removeSheetByIndex(
    $spreadsheet->getIndex(
        $hojaInicial
    )
);


/* =========================================================
   HOJA 1 - RESUMEN
   ========================================================= */

$hoja =
    $spreadsheet->createSheet();

$hoja->setTitle(
    "Resumen"
);

configurarHoja(
    $hoja
);


/* Título */

colocarTitulo(
    $hoja,
    "A1:H1",
    "Reporte General de Tickets",
    $azulOscuro,
    $blanco
);


/* Subtítulo */

colocarSubtitulo(
    $hoja,
    "A2:H2",
    $textoFiltros,
    $azulTexto
);


/* Indicadores */

$hoja->setCellValue(
    "A4",
    "Indicador"
);

$hoja->setCellValue(
    "B4",
    "Cantidad"
);

estiloEncabezado(
    $hoja,
    "A4:B4",
    $azulClaro,
    $azulTexto
);


$hoja->setCellValue(
    "A5",
    "Total de tickets"
);

$hoja->setCellValue(
    "B5",
    $totalTickets
);


$hoja->setCellValue(
    "A6",
    "Tickets abiertos"
);

$hoja->setCellValue(
    "B6",
    $ticketsAbiertos
);


$hoja->setCellValue(
    "A7",
    "Tickets cerrados"
);

$hoja->setCellValue(
    "B7",
    $ticketsCerrados
);


estiloTabla(
    $hoja,
    "A5:B7",
    $azulTexto
);


/* Información */

$hoja->setCellValue(
    "D4",
    "Información del reporte"
);

$hoja->mergeCells(
    "D4:H4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:H4",
    $azulOscuro,
    $blanco
);


$hoja->setCellValue(
    "D5",
    "Fecha de generación"
);

$hoja->mergeCells(
    "E5:H5"
);

$hoja->setCellValue(
    "E5",
    date("d/m/Y H:i:s")
);


$hoja->setCellValue(
    "D6",
    "Estado"
);

$hoja->mergeCells(
    "E6:H6"
);

$hoja->setCellValue(
    "E6",
    $filtroEstado !== ""
        ? ucfirst($filtroEstado)
        : "Todos"
);


$hoja->setCellValue(
    "D7",
    "Ingeniero"
);

$hoja->mergeCells(
    "E7:H7"
);

$hoja->setCellValue(
    "E7",
    $nombreIngenieroFiltro
);


$hoja->setCellValue(
    "D8",
    "Área"
);

$hoja->mergeCells(
    "E8:H8"
);

$hoja->setCellValue(
    "E8",
    $filtroArea !== ""
        ? $filtroArea
        : "Todas"
);


estiloResumen(
    $hoja,
    "D5:H8",
    $azulTexto
);


/* Anchos */

$hoja->getColumnDimension("A")
    ->setWidth(25);

$hoja->getColumnDimension("B")
    ->setWidth(15);

$hoja->getColumnDimension("C")
    ->setWidth(3);

$hoja->getColumnDimension("D")
    ->setWidth(22);

$hoja->getColumnDimension("E")
    ->setWidth(18);

$hoja->getColumnDimension("F")
    ->setWidth(18);

$hoja->getColumnDimension("G")
    ->setWidth(18);

$hoja->getColumnDimension("H")
    ->setWidth(18);


/* =========================================================
   HOJA 2 - REPORTE DE TICKETS
   ========================================================= */

$hoja =
    $spreadsheet->createSheet();

$hoja->setTitle(
    "Reporte de tickets"
);

configurarHoja(
    $hoja
);


/* Título */

colocarTitulo(
    $hoja,
    "A1:H1",
    "REPORTE DE TICKETS",
    $azulOscuro,
    $blanco
);


/* Filtros */

colocarSubtitulo(
    $hoja,
    "A2:H2",
    $textoFiltros,
    $azulTexto
);


/* Encabezados */

$encabezados = [

    "Ticket",
    "Solicitante",
    "Área",
    "Problema",
    "Estado",
    "Ingeniero",
    "Fecha de creación",
    "Fecha de cierre"

];


foreach (
    $encabezados
    as $indice => $encabezado
) {

    $columna =
        chr(65 + $indice);

    $hoja->setCellValue(
        $columna . "4",
        $encabezado
    );
}


estiloEncabezado(
    $hoja,
    "A4:H4",
    $azulClaro,
    $azulTexto
);


/* Datos */

$fila = 5;


foreach (
    $tickets
    as $ticket
) {

    $hoja->setCellValue(
        "A" . $fila,
        $ticket["NumeroTicket"] ?? ""
    );

    $hoja->setCellValue(
        "B" . $fila,
        $ticket["Solicitante"] ?? ""
    );

    $hoja->setCellValue(
        "C" . $fila,
        $ticket["Area"] ?? ""
    );

    $hoja->setCellValue(
        "D" . $fila,
        $ticket["Problema"] ?? ""
    );

    $hoja->setCellValue(
        "E" . $fila,
        $ticket["Estado"] ??
        "Sin estado"
    );

    $hoja->setCellValue(
        "F" . $fila,
        $ticket["Ingeniero"] ??
        "Sin ingeniero"
    );

    $hoja->setCellValue(
        "G" . $fila,
        $ticket["FechaCreacion"] ?? ""
    );

    $hoja->setCellValue(
        "H" . $fila,
        $ticket["FechaCierre"] ?? ""
    );

    $fila++;
}


$ultimaFilaTickets =
    max(
        5,
        $fila - 1
    );


estiloTabla(
    $hoja,
    "A5:H" .
    $ultimaFilaTickets,
    $azulTexto
);


/* Sin datos */

if (empty($tickets)) {

    $hoja->mergeCells(
        "A5:H5"
    );

    $hoja->setCellValue(
        "A5",
        "No se encontraron tickets con los filtros seleccionados."
    );

    $hoja->getStyle(
        "A5:H5"
    )->applyFromArray([

        "font" => [

            "name" => "Calibri",

            "size" => 11,

            "italic" => true,

            "color" => [
                "rgb" => $gris
            ]
        ],

        "alignment" => [

            "horizontal" =>
                Alignment::HORIZONTAL_CENTER,

            "vertical" =>
                Alignment::VERTICAL_CENTER
        ]
    ]);
}


/* Anchos */

$anchosTickets = [

    "A" => 16,
    "B" => 28,
    "C" => 22,
    "D" => 34,
    "E" => 18,
    "F" => 28,
    "G" => 22,
    "H" => 22

];


foreach (
    $anchosTickets
    as $columna => $ancho
) {

    $hoja
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}


/* Filtro automático */

if (!empty($tickets)) {

    $hoja->setAutoFilter(
        "A4:H" .
        $ultimaFilaTickets
    );
}


/* =========================================================
   HOJA 3 - RENDIMIENTO
   ========================================================= */

$hoja =
    $spreadsheet->createSheet();

$hoja->setTitle(
    "Rendimiento ingenieros"
);

configurarHoja(
    $hoja
);


/* Título */

colocarTitulo(
    $hoja,
    "A1:C1",
    "Rendimiento por Ingeniero",
    $azulOscuro,
    $blanco
);


/* Subtítulo */

colocarSubtitulo(
    $hoja,
    "A2:C2",
    "Tickets cerrados y promedio de tiempo de solución",
    $azulTexto
);


/* Encabezados */

$hoja->setCellValue(
    "A4",
    "Ingeniero"
);

$hoja->setCellValue(
    "B4",
    "Tickets cerrados"
);

$hoja->setCellValue(
    "C4",
    "Promedio de solución"
);


estiloEncabezado(
    $hoja,
    "A4:C4",
    $azulClaro,
    $azulTexto
);


/* Datos */

$fila = 5;


foreach (
    $rendimiento
    as $dato
) {

    $hoja->setCellValue(
        "A" . $fila,
        $dato["Ingeniero"]
    );

    $hoja->setCellValue(
        "B" . $fila,
        (int)$dato["TicketsCerrados"]
    );

    $hoja->setCellValue(
        "C" . $fila,
        formatoTiempoExcel(
            $dato["PromedioSolucion"]
        )
    );

    $fila++;
}


$ultimaFilaRendimiento =
    max(
        5,
        $fila - 1
    );


estiloTabla(
    $hoja,
    "A5:C" .
    $ultimaFilaRendimiento,
    $azulTexto
);


/* Anchos */

$hoja->getColumnDimension("A")
    ->setWidth(30);

$hoja->getColumnDimension("B")
    ->setWidth(20);

$hoja->getColumnDimension("C")
    ->setWidth(28);


/* =========================================================
   FORMATO GENERAL
   ========================================================= */

foreach (
    $spreadsheet->getWorksheetIterator()
    as $hojaActual
) {

    $hojaActual
        ->getStyle("A1:Z200")
        ->getAlignment()
        ->setVertical(
            Alignment::VERTICAL_CENTER
        );

    $hojaActual
        ->getStyle("A1:Z200")
        ->getAlignment()
        ->setWrapText(true);

    $hojaActual->setSelectedCell(
        "A1"
    );
}


/* =========================================================
   HOJA ACTIVA
   ========================================================= */

$spreadsheet->setActiveSheetIndex(0);


/* =========================================================
   LIMPIAR BUFFER
   ========================================================= */

while (
    ob_get_level() > 0
) {
    ob_end_clean();
}


/* =========================================================
   NOMBRE DEL ARCHIVO
   ========================================================= */

$fechaArchivo =
    date("Y-m-d_H-i-s");

$nombreArchivo =
    "Reporte_Tickets_" .
    $fechaArchivo .
    ".xlsx";


/* =========================================================
   DESCARGA
   ========================================================= */

header(
    "Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
);

header(
    "Content-Disposition: attachment; filename=\"" .
    $nombreArchivo .
    "\""
);

header(
    "Cache-Control: max-age=0"
);

header(
    "Pragma: public"
);


/* =========================================================
   GENERAR EXCEL
   ========================================================= */

$writer =
    new Xlsx($spreadsheet);

$writer->save(
    "php://output"
);

exit;

?>