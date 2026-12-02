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
   OBTENER PROBLEMAS Y TICKETS
========================================================= */

try {

    $sql = "
        SELECT
            p.IdProblema,
            p.Descripcion AS Problema,
            COUNT(t.IdTicket) AS TotalTickets
        FROM problema p
        LEFT JOIN tickets t
            ON t.IdProblema = p.IdProblema
        GROUP BY
            p.IdProblema,
            p.Descripcion
        ORDER BY
            TotalTickets DESC
    ";

    $stmt = $conexion->query($sql);

    $problemas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    http_response_code(500);

    exit(
        "Error al consultar los problemas: " .
        htmlspecialchars($e->getMessage())
    );
}


/* =========================================================
   TOTAL DE TICKETS
========================================================= */

$totalTickets = 0;

foreach ($problemas as $problema) {

    $totalTickets +=
        (int)$problema["TotalTickets"];
}


/* =========================================================
   PORCENTAJES
========================================================= */

foreach ($problemas as &$problema) {

    $cantidad =
        (int)$problema["TotalTickets"];

    $problema["Porcentaje"] =
        $totalTickets > 0
            ? $cantidad / $totalTickets
            : 0;
}

unset($problema);


/* =========================================================
   PROBLEMA MÁS RECURRENTE
========================================================= */

$problemaMayor = "Sin datos";

$ticketsProblemaMayor = 0;

if (!empty($problemas)) {

    $problemaMayor =
        trim($problemas[0]["Problema"]);

    $ticketsProblemaMayor =
        (int)$problemas[0]["TotalTickets"];
}


/* =========================================================
   CREAR ARCHIVO EXCEL
========================================================= */

$spreadsheet = new Spreadsheet();

$hoja = $spreadsheet->getActiveSheet();

$hoja->setTitle("Tickets por problema");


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
    "Tickets por Problema"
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
    "Distribución de tickets según el problema registrado"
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
    "Problema"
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
   INSERTAR DATOS
========================================================= */

$fila = 5;

foreach ($problemas as $problema) {

    $nombreProblema =
        trim($problema["Problema"]);

    $cantidad =
        (int)$problema["TotalTickets"];

    $porcentaje =
        (float)$problema["Porcentaje"];


    $hoja->setCellValue(
        "A" . $fila,
        $nombreProblema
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

if ($ultimaFila >= 5) {

    $hoja->getStyle(
        "C5:C" . $ultimaFila
    )
    ->getNumberFormat()
    ->setFormatCode("0.00%");
}


/* =========================================================
   BORDES DE LA TABLA
========================================================= */

if ($ultimaFila >= 5) {

    $hoja->getStyle(
        "A4:C" . $ultimaFila
    )
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(
        Border::BORDER_THIN
    )
    ->getColor()
    ->setARGB($grisBorde);
}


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
    "Problema más recurrente"
);

$hoja->setCellValue(
    "E6",
    $problemaMayor
);


$hoja->setCellValue(
    "D7",
    "Tickets del problema principal"
);

$hoja->setCellValue(
    "E7",
    $ticketsProblemaMayor
);


/* =========================================================
   PORCENTAJE DEL PROBLEMA PRINCIPAL
========================================================= */

$porcentajeMayor =
    $totalTickets > 0
        ? $ticketsProblemaMayor / $totalTickets
        : 0;


$hoja->setCellValue(
    "D8",
    "% del problema principal"
);

$hoja->setCellValue(
    "E8",
    $porcentajeMayor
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


if ($ultimaFila >= 5) {

    $hoja->getStyle(
        "B5:C" . $ultimaFila
    )
    ->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    );
}


/* =========================================================
   RANGOS PARA LA GRÁFICA
========================================================= */

if (!empty($problemas)) {

    /*
       Las referencias se construyen por concatenación
       para evitar que PHP interprete $A, $B, etc.
       como variables.
    */

    $rangoCategorias =
        "'Tickets por problema'!" .
        '$A$5:$A$' .
        $ultimaFila;


    $rangoValores =
        "'Tickets por problema'!" .
        '$B$5:$B$' .
        $ultimaFila;


    $referenciaTitulo =
        "'Tickets por problema'!" .
        '$B$4';


    /* =====================================================
       CATEGORÍAS
    ===================================================== */

    $categorias = [

        new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_STRING,
            $rangoCategorias,
            null,
            count($problemas)
        )

    ];


    /* =====================================================
       VALORES
    ===================================================== */

    $valores = [

        new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_NUMBER,
            $rangoValores,
            null,
            count($problemas)
        )

    ];


    /* =====================================================
       NOMBRE DE LA SERIE
    ===================================================== */

    $etiqueta = [

        new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_STRING,
            $referenciaTitulo,
            null,
            1
        )

    ];


    /* =====================================================
       CREAR SERIE
    ===================================================== */

    $series = new DataSeries(
        DataSeries::TYPE_BARCHART,
        DataSeries::GROUPING_CLUSTERED,
        range(
            0,
            count($valores) - 1
        ),
        $etiqueta,
        $categorias,
        $valores
    );


    /* =====================================================
       DIRECCIÓN HORIZONTAL
    ===================================================== */

    $series->setPlotDirection(
        DataSeries::DIRECTION_BAR
    );


    /* =====================================================
       ÁREA DE GRÁFICA
    ===================================================== */

    $plotArea = new PlotArea(
        null,
        [$series]
    );


    /* =====================================================
       LEYENDA
    ===================================================== */

    $legend = new Legend(
        Legend::POSITION_BOTTOM,
        null,
        false
    );


    /* =====================================================
       TÍTULO
    ===================================================== */

    $titulo = new Title(
        "Tickets por Problema"
    );


    /* =====================================================
       CREAR GRÁFICA
    ===================================================== */

    $chart = new Chart(
        "graficaTicketsProblema",
        $titulo,
        $legend,
        $plotArea,
        true,
        0,
        null,
        null
    );


    /* =====================================================
       POSICIÓN DE LA GRÁFICA
    ===================================================== */

    $chart->setTopLeftPosition("G4");

    $chart->setBottomRightPosition("Q25");


    /* =====================================================
       AGREGAR GRÁFICA
    ===================================================== */

    $hoja->addChart($chart);
}


/* =========================================================
   ANCHO DE COLUMNAS
========================================================= */

$hoja->getColumnDimension("A")
    ->setWidth(42);

$hoja->getColumnDimension("B")
    ->setWidth(22);

$hoja->getColumnDimension("C")
    ->setWidth(16);

$hoja->getColumnDimension("D")
    ->setWidth(32);

$hoja->getColumnDimension("E")
    ->setWidth(28);

$hoja->getColumnDimension("F")
    ->setWidth(4);


/* =========================================================
   COLUMNAS DE LA GRÁFICA
========================================================= */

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
    "Grafica_Tickets_por_Problema_" .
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
   Permite incluir la gráfica nativa
   dentro del archivo XLSX.
*/

$writer->setIncludeCharts(true);

$writer->save("php://output");

exit;