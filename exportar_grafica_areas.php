<?php

session_start();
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

ob_start();

require_once __DIR__ . "/conexion.php";

ob_end_clean();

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
   OBTENER TICKETS POR ÁREA
========================================================= */

try {

    $sql = "
        SELECT
            u.Area,
            COUNT(t.IdTicket) AS TotalTickets
        FROM tickets t
        INNER JOIN usuarios u
            ON t.IdUsuario = u.IdUsuario
        WHERE u.Area IS NOT NULL
          AND TRIM(u.Area) <> ''
        GROUP BY u.Area
        ORDER BY TotalTickets DESC
    ";

    $stmt = $conexion->query($sql);

    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    http_response_code(500);

    exit(
        "Error al consultar los datos: " .
        htmlspecialchars($e->getMessage())
    );
}


/* =========================================================
   COMPROBAR SI EXISTEN DATOS
========================================================= */

if (empty($areas)) {

    http_response_code(404);

    exit("No existen tickets con área registrada.");
}


/* =========================================================
   CALCULAR TOTALES
========================================================= */

$totalTicketsArea = 0;

$areaMayor = "Sin datos";
$ticketsMayor = 0;

foreach ($areas as $indice => $area) {

    $cantidad = (int)$area["TotalTickets"];

    $totalTicketsArea += $cantidad;

    if ($indice === 0) {

        $areaMayor = trim($area["Area"]);
        $ticketsMayor = $cantidad;
    }
}


/* =========================================================
   CREAR ARCHIVO EXCEL
========================================================= */

$spreadsheet = new Spreadsheet();

$hoja = $spreadsheet->getActiveSheet();

$hoja->setTitle("Tickets por Área");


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
    "Tickets por Área"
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
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);

$hoja->getRowDimension(1)->setRowHeight(28);


/* =========================================================
   SUBTÍTULO / PERIODO
========================================================= */

$hoja->mergeCells("A2:E2");

$hoja->setCellValue(
    "A2",
    "Distribución de tickets registrados según el área del solicitante"
);

$hoja->getStyle("A2:E2")->getFont()
    ->setBold(true)
    ->setSize(11)
    ->getColor()
    ->setARGB($azulOscuro);

$hoja->getStyle("A2:E2")->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);

$hoja->getRowDimension(2)->setRowHeight(22);


/* =========================================================
   ENCABEZADOS DE LA TABLA
========================================================= */

$hoja->setCellValue("A4", "Área");
$hoja->setCellValue("B4", "Cantidad de Tickets");
$hoja->setCellValue("C4", "Porcentaje");

$hoja->getStyle("A4:C4")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulClaro);

$hoja->getStyle("A4:C4")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($azulOscuro);

$hoja->getStyle("A4:C4")->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);

$hoja->getRowDimension(4)->setRowHeight(24);


/* =========================================================
   INSERTAR DATOS
========================================================= */

$fila = 5;

foreach ($areas as $area) {

    $nombreArea = trim($area["Area"]);

    $cantidad = (int)$area["TotalTickets"];

    $porcentaje = $totalTicketsArea > 0
        ? $cantidad / $totalTicketsArea
        : 0;

    $hoja->setCellValue(
        "A" . $fila,
        $nombreArea
    );

    $hoja->setCellValue(
        "B" . $fila,
        $cantidad
    );

    $hoja->setCellValue(
        "C" . $fila,
        $porcentaje
    );

    $fila++;
}


/* =========================================================
   ÚLTIMA FILA
========================================================= */

$ultimaFila = $fila - 1;


/* =========================================================
   FORMATO DE PORCENTAJES
========================================================= */

$hoja->getStyle("C5:C" . $ultimaFila)
    ->getNumberFormat()
    ->setFormatCode("0.00%");


/* =========================================================
   BORDES DE LA TABLA
========================================================= */

$hoja->getStyle("A4:C" . $ultimaFila)
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN)
    ->getColor()
    ->setARGB($grisBorde);


/* =========================================================
   RESUMEN
========================================================= */

$hoja->setCellValue("E4", "Resumen");

$hoja->getStyle("E4")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulPrincipal);

$hoja->getStyle("E4")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($blanco);

$hoja->getStyle("E4")->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);


/* =========================================================
   DATOS DEL RESUMEN
========================================================= */

$hoja->setCellValue(
    "D5",
    "Área con mayor recurrencia"
);

$hoja->setCellValue(
    "E5",
    $areaMayor
);

$hoja->setCellValue(
    "D6",
    "Tickets del área principal"
);

$hoja->setCellValue(
    "E6",
    $ticketsMayor
);

$hoja->setCellValue(
    "D7",
    "Total de tickets con área"
);

$hoja->setCellValue(
    "E7",
    $totalTicketsArea
);


/* =========================================================
   FORMATO DEL RESUMEN
========================================================= */

$hoja->getStyle("D5:E7")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN)
    ->getColor()
    ->setARGB($grisBorde);

$hoja->getStyle("D5:D7")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()
    ->setARGB($azulClaro);

$hoja->getStyle("D5:D7")->getFont()
    ->setBold(true)
    ->getColor()
    ->setARGB($azulOscuro);

$hoja->getStyle("E5:E7")->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
    ->setVertical(Alignment::VERTICAL_CENTER);


/* =========================================================
   ALINEACIÓN GENERAL
========================================================= */

$hoja->getStyle("A4:E" . $ultimaFila)
    ->getAlignment()
    ->setVertical(Alignment::VERTICAL_CENTER);

$hoja->getStyle("B5:C" . $ultimaFila)
    ->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER);


/* =========================================================
   CONFIGURAR DATOS PARA LA GRÁFICA
========================================================= */

/*
   IMPORTANTE:
   Las referencias de Excel se construyen mediante
   concatenación para evitar que PHP interprete
   $A, $B, etc. como variables.
*/

$rangoCategorias =
    "'Tickets por Área'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por Área'!" .
    '$B$5:$B$' .
    $ultimaFila;

$referenciaTitulo =
    "'Tickets por Área'!" .
    '$B$4';


/* =========================================================
   CATEGORÍAS
========================================================= */

$categorias = [

    new DataSeriesValues(
        DataSeriesValues::DATASERIES_TYPE_STRING,
        $rangoCategorias,
        null,
        count($areas)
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
        count($areas)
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
    "Tickets por Área"
);


/* =========================================================
   CREAR GRÁFICA
========================================================= */

$chart = new Chart(
    "graficaTicketsArea",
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
   AGREGAR GRÁFICA
========================================================= */

$hoja->addChart($chart);


/* =========================================================
   ANCHO DE COLUMNAS
========================================================= */

$hoja->getColumnDimension("A")->setWidth(32);
$hoja->getColumnDimension("B")->setWidth(22);
$hoja->getColumnDimension("C")->setWidth(16);

$hoja->getColumnDimension("D")->setWidth(30);
$hoja->getColumnDimension("E")->setWidth(25);

$hoja->getColumnDimension("F")->setWidth(4);

$hoja->getColumnDimension("G")->setWidth(14);
$hoja->getColumnDimension("H")->setWidth(14);
$hoja->getColumnDimension("I")->setWidth(14);
$hoja->getColumnDimension("J")->setWidth(14);
$hoja->getColumnDimension("K")->setWidth(14);
$hoja->getColumnDimension("L")->setWidth(14);
$hoja->getColumnDimension("M")->setWidth(14);
$hoja->getColumnDimension("N")->setWidth(14);
$hoja->getColumnDimension("O")->setWidth(14);
$hoja->getColumnDimension("P")->setWidth(14);
$hoja->getColumnDimension("Q")->setWidth(14);


/* =========================================================
   CONGELAR ENCABEZADOS
========================================================= */

$hoja->freezePane("A5");


/* =========================================================
   CONFIGURACIÓN DE LA HOJA
========================================================= */

$hoja->setShowGridlines(false);


/* =========================================================
   CELDA SELECCIONADA AL ABRIR
========================================================= */

$hoja->setSelectedCell("A1");


/* =========================================================
   NOMBRE DEL ARCHIVO
========================================================= */

$nombreArchivo =
    "Grafica_Tickets_por_Area_" .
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
   GENERAR EXCEL
========================================================= */

$writer = new Xlsx($spreadsheet);


/*
   IMPORTANTE:
   Permite que la gráfica se incluya
   dentro del archivo XLSX.
*/

$writer->setIncludeCharts(true);

$writer->save("php://output");

exit;