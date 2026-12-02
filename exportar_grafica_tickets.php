<?php

session_start();

/* =========================================================
   VALIDACIÓN DE ACCESO
========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"]) ||
    $_SESSION["rol"] !== "Administrador" ||
    $_SESSION["tipoAcceso"] !== "Administrador"
) {
    http_response_code(403);
    exit("Acceso no autorizado.");
}


/* =========================================================
   BÚFER DE SALIDA
========================================================= */

ob_start();


/* =========================================================
   CONEXIÓN
========================================================= */

require_once __DIR__ . "/conexion.php";


/* =========================================================
   LIMPIAR SALIDA DE conexion.php
========================================================= */

ob_end_clean();


/* =========================================================
   PHPSPREADSHEET
========================================================= */

require_once __DIR__ . "/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;


/* =========================================================
   OBTENER TICKETS ABIERTOS
   Estados 1 y 3
========================================================= */

$sqlAbiertos = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado IN (1,3)
";

$stmtAbiertos = $conexion->query($sqlAbiertos);

$ticketsAbiertos = (int) $stmtAbiertos->fetchColumn();


/* =========================================================
   OBTENER TICKETS CERRADOS
   Estado 2
========================================================= */

$sqlCerrados = "
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado = 2
";

$stmtCerrados = $conexion->query($sqlCerrados);

$ticketsCerrados = (int) $stmtCerrados->fetchColumn();


/* =========================================================
   TOTAL
========================================================= */

$totalTickets =
    $ticketsAbiertos +
    $ticketsCerrados;


/* =========================================================
   PORCENTAJES
========================================================= */

$porcentajeAbiertos = 0;
$porcentajeCerrados = 0;

if ($totalTickets > 0) {

    $porcentajeAbiertos =
        $ticketsAbiertos / $totalTickets;

    $porcentajeCerrados =
        $ticketsCerrados / $totalTickets;
}


/* =========================================================
   CREAR ARCHIVO EXCEL
========================================================= */

$spreadsheet = new Spreadsheet();

$hoja = $spreadsheet->getActiveSheet();

$hoja->setTitle("Tickets por estado");


/* =========================================================
   COLORES DEL SISTEMA
========================================================= */

$azulPrincipal = "075DA6";
$azulSecundario = "369DF7";
$azulClaro = "BADDFC";
$azulOscuro = "032645";
$blanco = "FFFFFF";
$grisBorde = "9DA0A3";


/* =========================================================
   TÍTULO PRINCIPAL
========================================================= */

$hoja->mergeCells("A1:E1");

$hoja->setCellValue(
    "A1",
    "Tickets por Estado"
);

$hoja->getStyle("A1:E1")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulPrincipal);

$hoja->getStyle("A1:E1")->getFont()
    ->setBold(true)
    ->setSize(16)
    ->getColor()
    ->setARGB($blanco);

$hoja->getStyle("A1:E1")->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    )
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hoja->getRowDimension(1)->setRowHeight(28);


/* =========================================================
   SUBTÍTULO
========================================================= */

$hoja->mergeCells("A2:E2");

$hoja->setCellValue(
    "A2",
    "Distribución actual de tickets según su estado"
);

$hoja->getStyle("A2:E2")->getFont()
    ->setBold(true)
    ->setSize(11)
    ->getColor()
    ->setARGB($azulOscuro);

$hoja->getStyle("A2:E2")->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    )
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hoja->getRowDimension(2)->setRowHeight(22);


/* =========================================================
   ENCABEZADOS DE LA TABLA
========================================================= */

$hoja->setCellValue(
    "A4",
    "Estado"
);

$hoja->setCellValue(
    "B4",
    "Cantidad de Tickets"
);

$hoja->setCellValue(
    "C4",
    "Porcentaje"
);


$hoja->getStyle("A4:C4")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulClaro);

$hoja->getStyle("A4:C4")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($azulOscuro);

$hoja->getStyle("A4:C4")->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    )
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hoja->getRowDimension(4)->setRowHeight(24);


/* =========================================================
   DATOS
========================================================= */

$hoja->setCellValue(
    "A5",
    "Abiertos"
);

$hoja->setCellValue(
    "B5",
    $ticketsAbiertos
);

$hoja->setCellValue(
    "C5",
    $porcentajeAbiertos
);


$hoja->setCellValue(
    "A6",
    "Cerrados"
);

$hoja->setCellValue(
    "B6",
    $ticketsCerrados
);

$hoja->setCellValue(
    "C6",
    $porcentajeCerrados
);


/* =========================================================
   FORMATO DE PORCENTAJES
========================================================= */

$hoja->getStyle("C5:C6")
    ->getNumberFormat()
    ->setFormatCode("0.00%");


/* =========================================================
   BORDES DE LA TABLA
========================================================= */

$hoja->getStyle("A4:C6")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(
        Border::BORDER_THIN
    )
    ->getColor()
    ->setARGB($grisBorde);


/* =========================================================
   RESUMEN
========================================================= */

$hoja->setCellValue(
    "D4",
    "Resumen"
);

$hoja->getStyle("D4")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulPrincipal);

$hoja->getStyle("D4")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($blanco);

$hoja->getStyle("D4")->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    )
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );


/* =========================================================
   DATOS DEL RESUMEN
========================================================= */

$hoja->setCellValue(
    "D5",
    "Total de tickets"
);

$hoja->setCellValue(
    "E5",
    $totalTickets
);


$hoja->setCellValue(
    "D6",
    "Tickets abiertos"
);

$hoja->setCellValue(
    "E6",
    $ticketsAbiertos
);


$hoja->setCellValue(
    "D7",
    "Tickets cerrados"
);

$hoja->setCellValue(
    "E7",
    $ticketsCerrados
);


$hoja->setCellValue(
    "D8",
    "% de tickets cerrados"
);

$hoja->setCellValue(
    "E8",
    $porcentajeCerrados
);


/* =========================================================
   FORMATO DEL RESUMEN
========================================================= */

$hoja->getStyle("D5:E8")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(
        Border::BORDER_THIN
    )
    ->getColor()
    ->setARGB($grisBorde);


$hoja->getStyle("D5:D8")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulClaro);


$hoja->getStyle("D5:D8")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($azulOscuro);


$hoja->getStyle("E5:E8")->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    )
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );


$hoja->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");


/* =========================================================
   ALINEACIÓN GENERAL
========================================================= */

$hoja->getStyle("A4:E8")
    ->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );


$hoja->getStyle("B5:C6")
    ->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    );


/* =========================================================
   RANGOS PARA LA GRÁFICA
========================================================= */

/*
   Se construyen mediante concatenación para evitar
   que PHP interprete $A, $B, etc. como variables.
*/

$rangoCategorias =
    "'Tickets por estado'!" .
    '$A$5:$A$6';

$rangoValores =
    "'Tickets por estado'!" .
    '$B$5:$B$6';

$referenciaTitulo =
    "'Tickets por estado'!" .
    '$B$4';


/* =========================================================
   CATEGORÍAS
========================================================= */

$categorias = [

    new DataSeriesValues(
        DataSeriesValues::DATASERIES_TYPE_STRING,
        $rangoCategorias,
        null,
        2
    )

];


/* =========================================================
   VALORES
========================================================= */

$valores = [

    new DataSeriesValues(
        DataSeriesValues::DATASERIES_TYPE_NUMBER,
        $rangoValores,
        null,
        2
    )

];


/* =========================================================
   NOMBRE DE LA SERIE
========================================================= */

$etiqueta = [

    new DataSeriesValues(
        DataSeriesValues::DATASERIES_TYPE_STRING,
        $referenciaTitulo,
        null,
        1
    )

];


/* =========================================================
   CREAR SERIE
========================================================= */

$series = new DataSeries(
    DataSeries::TYPE_BARCHART,
    DataSeries::GROUPING_CLUSTERED,
    range(0, count($valores) - 1),
    $etiqueta,
    $categorias,
    $valores
);


/* =========================================================
   DIRECCIÓN DE LA GRÁFICA
========================================================= */

$series->setPlotDirection(
    DataSeries::DIRECTION_COL
);


/* =========================================================
   ÁREA DE GRÁFICA
========================================================= */

$plotArea = new PlotArea(
    null,
    [$series]
);


/* =========================================================
   LEYENDA
========================================================= */

$legend = new Legend(
    Legend::POSITION_BOTTOM,
    null,
    false
);


/* =========================================================
   TÍTULO DE LA GRÁFICA
========================================================= */

$titulo = new Title(
    "Distribución de Tickets por Estado"
);


/* =========================================================
   CREAR GRÁFICA
========================================================= */

$chart = new Chart(
    "graficaTicketsEstado",
    $titulo,
    $legend,
    $plotArea,
    true,
    0,
    null,
    null
);


/* =========================================================
   POSICIÓN DE LA GRÁFICA
========================================================= */

$chart->setTopLeftPosition("G4");

$chart->setBottomRightPosition("Q25");


/* =========================================================
   AGREGAR GRÁFICA A LA HOJA
========================================================= */

$hoja->addChart($chart);


/* =========================================================
   ANCHO DE COLUMNAS
========================================================= */

$hoja->getColumnDimension("A")
    ->setWidth(25);

$hoja->getColumnDimension("B")
    ->setWidth(22);

$hoja->getColumnDimension("C")
    ->setWidth(16);

$hoja->getColumnDimension("D")
    ->setWidth(28);

$hoja->getColumnDimension("E")
    ->setWidth(20);

$hoja->getColumnDimension("F")
    ->setWidth(4);

$hoja->getColumnDimension("G")
    ->setWidth(14);

$hoja->getColumnDimension("H")
    ->setWidth(14);

$hoja->getColumnDimension("I")
    ->setWidth(14);

$hoja->getColumnDimension("J")
    ->setWidth(14);

$hoja->getColumnDimension("K")
    ->setWidth(14);

$hoja->getColumnDimension("L")
    ->setWidth(14);

$hoja->getColumnDimension("M")
    ->setWidth(14);

$hoja->getColumnDimension("N")
    ->setWidth(14);

$hoja->getColumnDimension("O")
    ->setWidth(14);

$hoja->getColumnDimension("P")
    ->setWidth(14);

$hoja->getColumnDimension("Q")
    ->setWidth(14);


/* =========================================================
   CONGELAR ENCABEZADOS
========================================================= */

$hoja->freezePane("A5");


/* =========================================================
   OCULTAR CUADRÍCULA
========================================================= */

$hoja->setShowGridlines(false);


/* =========================================================
   CELDA SELECCIONADA
========================================================= */

$hoja->setSelectedCell("A1");


/* =========================================================
   NOMBRE DEL ARCHIVO
========================================================= */

$nombreArchivo =
    "Grafica_Tickets_por_Estado_" .
    date("Y-m-d_H-i-s") .
    ".xlsx";


/* =========================================================
   LIMPIAR CUALQUIER SALIDA ANTERIOR
========================================================= */

while (ob_get_level() > 0) {
    ob_end_clean();
}


/* =========================================================
   ENCABEZADOS DE DESCARGA
========================================================= */

header(
    "Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
);

header(
    'Content-Disposition: attachment; filename="' .
    $nombreArchivo .
    '"'
);

header("Cache-Control: max-age=0");

header("Expires: 0");

header("Pragma: public");


/* =========================================================
   GENERAR ARCHIVO XLSX
========================================================= */

$writer = new Xlsx($spreadsheet);


/*
   Permite incluir la gráfica nativa
   dentro del archivo Excel.
*/

$writer->setIncludeCharts(true);

$writer->save("php://output");

exit;