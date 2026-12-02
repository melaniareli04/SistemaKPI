<?php

session_start();

/*
=========================================================
VALIDACIÓN DE ACCESO
=========================================================
*/

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"])
) {
    header("Location: index.php");
    exit;
}

if (
    $_SESSION["rol"] !== "Administrador" ||
    $_SESSION["tipoAcceso"] !== "Administrador"
) {
    header("Location: index.php");
    exit;
}


/*
=========================================================
CONEXIÓN A LA BASE DE DATOS
=========================================================
*/

ob_start();

require_once __DIR__ . "/conexion.php";

ob_end_clean();


/*
=========================================================
PHPSPREADSHEET
=========================================================
*/

require_once __DIR__ . "/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;


/*
=========================================================
CONSULTA DE INGENIEROS
=========================================================
*/

$sql = "
    SELECT
        i.IdIngeniero,
        i.Nombre AS Ingeniero,

        COUNT(
            CASE
                WHEN t.IdEstado = 2
                THEN t.IdTicket
            END
        ) AS TicketsCerrados

    FROM ingenieros i

    LEFT JOIN tickets t
        ON t.IdIngeniero = i.IdIngeniero

    GROUP BY
        i.IdIngeniero,
        i.Nombre

    ORDER BY
        TicketsCerrados DESC,
        i.Nombre ASC
";

$stmt = $conexion->query($sql);

$ingenieros = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
=========================================================
CÁLCULOS
=========================================================
*/

$totalCerrados = 0;

foreach ($ingenieros as $ingeniero) {

    $totalCerrados +=
        (int)$ingeniero["TicketsCerrados"];
}


$ingenieroMayor = "Sin datos";
$mayorCantidad = 0;

foreach ($ingenieros as $ingeniero) {

    $cantidad =
        (int)$ingeniero["TicketsCerrados"];

    if ($cantidad > $mayorCantidad) {

        $mayorCantidad =
            $cantidad;

        $ingenieroMayor =
            $ingeniero["Ingeniero"];
    }
}


$porcentajeMayor =
    $totalCerrados > 0
        ? round(
            ($mayorCantidad / $totalCerrados) * 100,
            2
        )
        : 0;


/*
=========================================================
CREAR LIBRO DE EXCEL
=========================================================
*/

$spreadsheet = new Spreadsheet();

$sheet =
    $spreadsheet->getActiveSheet();

$sheet->setTitle(
    "Tickets por ingeniero"
);


/*
=========================================================
COLORES DEL SISTEMA
=========================================================
*/

$azulOscuro = "075DA6";
$azul = "369DF7";
$azulSuave = "BADDFC";
$azulProfundo = "032645";
$blanco = "FFFFFF";
$gris = "9DA0A3";


/*
=========================================================
TÍTULO
=========================================================
*/

$sheet->mergeCells("A1:E1");

$sheet->setCellValue(
    "A1",
    "Tickets Cerrados por Ingeniero"
);

$sheet->getStyle("A1:E1")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => [
            "rgb" => $blanco
        ],
        "size" => 16
    ],

    "fill" => [
        "fillType" => "solid",
        "startColor" => [
            "rgb" => $azulOscuro
        ]
    ],

    "alignment" => [
        "horizontal" => "center",
        "vertical" => "center"
    ]
]);

$sheet->getRowDimension(1)->setRowHeight(30);


/*
=========================================================
SUBTÍTULO
=========================================================
*/

$sheet->mergeCells("A2:E2");

$sheet->setCellValue(
    "A2",
    "Cantidad de tickets cerrados por cada ingeniero del sistema"
);

$sheet->getStyle("A2:E2")->applyFromArray([
    "font" => [
        "italic" => true,
        "color" => [
            "rgb" => $azulProfundo
        ],
        "size" => 11
    ],

    "alignment" => [
        "horizontal" => "center",
        "vertical" => "center"
    ]
]);

$sheet->getRowDimension(2)->setRowHeight(22);


/*
=========================================================
ENCABEZADOS DE LA TABLA
=========================================================
*/

$sheet->setCellValue(
    "A4",
    "Ingeniero"
);

$sheet->setCellValue(
    "B4",
    "Tickets Cerrados"
);

$sheet->setCellValue(
    "C4",
    "Porcentaje"
);

$sheet->getStyle("A4:C4")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => [
            "rgb" => $azulProfundo
        ]
    ],

    "fill" => [
        "fillType" => "solid",
        "startColor" => [
            "rgb" => $azulSuave
        ]
    ],

    "alignment" => [
        "horizontal" => "center",
        "vertical" => "center"
    ],

    "borders" => [
        "allBorders" => [
            "borderStyle" => "thin",
            "color" => [
                "rgb" => $gris
            ]
        ]
    ]
]);


/*
=========================================================
DATOS
=========================================================
*/

$fila = 5;

foreach ($ingenieros as $ingeniero) {

    $cantidad =
        (int)$ingeniero["TicketsCerrados"];

    $porcentaje =
        $totalCerrados > 0
            ? round(
                ($cantidad / $totalCerrados) * 100,
                2
            )
            : 0;


    $sheet->setCellValue(
        "A" . $fila,
        $ingeniero["Ingeniero"]
    );

    $sheet->setCellValue(
        "B" . $fila,
        $cantidad
    );

    $sheet->setCellValue(
        "C" . $fila,
        $porcentaje / 100
    );


    $sheet->getStyle(
        "A" . $fila . ":C" . $fila
    )->applyFromArray([

        "borders" => [
            "allBorders" => [
                "borderStyle" => "thin",
                "color" => [
                    "rgb" => $gris
                ]
            ]
        ],

        "alignment" => [
            "vertical" => "center"
        ]
    ]);


    $sheet->getStyle(
        "B" . $fila
    )->getAlignment()->setHorizontal(
        "center"
    );


    $sheet->getStyle(
        "C" . $fila
    )->getNumberFormat()
        ->setFormatCode("0.00%");


    $fila++;
}


$ultimaFila =
    max(5, $fila - 1);


/*
=========================================================
BLOQUE DE RESUMEN
=========================================================
*/

$sheet->setCellValue(
    "D4",
    "Resumen"
);

$sheet->setCellValue(
    "E4",
    "Valor"
);

$sheet->setCellValue(
    "D5",
    "Total de tickets cerrados"
);

$sheet->setCellValue(
    "E5",
    $totalCerrados
);

$sheet->setCellValue(
    "D6",
    "Ingeniero con más cierres"
);

$sheet->setCellValue(
    "E6",
    $ingenieroMayor
);

$sheet->setCellValue(
    "D7",
    "Tickets del ingeniero principal"
);

$sheet->setCellValue(
    "E7",
    $mayorCantidad
);

$sheet->setCellValue(
    "D8",
    "% del total"
);

$sheet->setCellValue(
    "E8",
    $porcentajeMayor / 100
);


$sheet->getStyle("D4:E4")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => [
            "rgb" => $azulProfundo
        ]
    ],

    "fill" => [
        "fillType" => "solid",
        "startColor" => [
            "rgb" => $azulSuave
        ]
    ],

    "alignment" => [
        "horizontal" => "center",
        "vertical" => "center"
    ],

    "borders" => [
        "allBorders" => [
            "borderStyle" => "thin",
            "color" => [
                "rgb" => $gris
            ]
        ]
    ]
]);


$sheet->getStyle("D5:E8")->applyFromArray([
    "borders" => [
        "allBorders" => [
            "borderStyle" => "thin",
            "color" => [
                "rgb" => $gris
            ]
        ]
    ],

    "alignment" => [
        "vertical" => "center"
    ]
]);


$sheet->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");


/*
=========================================================
ESTILOS GENERALES
=========================================================
*/

$sheet->getStyle(
    "A4:E" . $ultimaFila
)->getFont()->setName("Arial");


$sheet->getStyle(
    "A4:E" . $ultimaFila
)->getFont()->setSize(10);


/*
=========================================================
ANCHO DE COLUMNAS
=========================================================
*/

$sheet->getColumnDimension("A")
    ->setWidth(28);

$sheet->getColumnDimension("B")
    ->setWidth(19);

$sheet->getColumnDimension("C")
    ->setWidth(15);

$sheet->getColumnDimension("D")
    ->setWidth(31);

$sheet->getColumnDimension("E")
    ->setWidth(25);


/*
=========================================================
REFERENCIAS PARA LA GRÁFICA
=========================================================

IMPORTANTE:
Se utilizan concatenaciones para evitar que PHP
interprete $A, $B, etc. como variables.
=========================================================
*/

$rangoCategorias =
    "'Tickets por ingeniero'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por ingeniero'!" .
    '$B$5:$B$' .
    $ultimaFila;

$referenciaTitulo =
    "'Tickets por ingeniero'!" .
    '$B$4';


/*
=========================================================
VALORES DE LA GRÁFICA
=========================================================
*/

$categorias = [
    new DataSeriesValues(
        "String",
        $rangoCategorias,
        null,
        count($ingenieros)
    )
];

$valores = [
    new DataSeriesValues(
        "Number",
        $rangoValores,
        null,
        count($ingenieros)
    )
];

$etiqueta = [
    new DataSeriesValues(
        "String",
        $referenciaTitulo,
        null,
        1
    )
];


/*
=========================================================
SERIE DE DATOS
=========================================================
*/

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


/*
=========================================================
DIRECCIÓN DE LAS BARRAS
=========================================================
*/

$series->setPlotDirection(
    DataSeries::DIRECTION_BAR
);


/*
=========================================================
ÁREA DE LA GRÁFICA
=========================================================
*/

$layout = new Layout();

$plotArea = new PlotArea(
    $layout,
    [
        $series
    ]
);


/*
=========================================================
LEYENDA
=========================================================
*/

$legend = new Legend(
    Legend::POSITION_BOTTOM,
    null,
    false
);


/*
=========================================================
TÍTULO DE LA GRÁFICA
=========================================================
*/

$tituloGrafica = new Title(
    "Tickets Cerrados por Ingeniero"
);


/*
=========================================================
CREAR GRÁFICA
=========================================================
*/

$chart = new Chart(
    "ticketsIngeniero",
    $tituloGrafica,
    $legend,
    $plotArea,
    true
);


/*
=========================================================
POSICIÓN Y TAMAÑO
=========================================================
*/

$chart->setTopLeftPosition("G4");

$chart->setBottomRightPosition("Q25");


/*
=========================================================
AGREGAR GRÁFICA A LA HOJA
=========================================================
*/

$sheet->addChart($chart);


/*
=========================================================
CONFIGURACIÓN FINAL
=========================================================
*/

$sheet->freezePane("A5");

$sheet->setShowGridlines(false);

$sheet->setSelectedCell("A1");


/*
=========================================================
LIMPIAR CUALQUIER SALIDA PREVIA
=========================================================
*/

while (ob_get_level() > 0) {
    ob_end_clean();
}


/*
=========================================================
DESCARGA DEL ARCHIVO
=========================================================
*/

$fecha =
    date("Y-m-d_H-i-s");

$nombreArchivo =
    "Grafica_Tickets_por_Ingeniero_" .
    $fecha .
    ".xlsx";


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


/*
=========================================================
GENERAR ARCHIVO XLSX
=========================================================
*/

$writer =
    new Xlsx($spreadsheet);


/*
IMPORTANTE:
Permite que la gráfica nativa se incluya
dentro del archivo Excel.
*/

$writer->setIncludeCharts(true);

$writer->save(
    "php://output"
);

exit;