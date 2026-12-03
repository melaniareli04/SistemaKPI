<?php

session_start();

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
        $_SESSION["tipoAcceso"] === "KPI"
    );

if (!$accesoValido) {
    header("Location: index.php");
    exit;
}

require_once "conexion.php";
require_once "vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;


/* =========================================================
   OBTENER DATOS
========================================================= */

$sql = "
    SELECT
        u.Area AS Area,
        COUNT(t.IdTicket) AS TotalTickets,
        SUM(
            CASE
                WHEN t.IdEstado = 2 THEN 1
                ELSE 0
            END
        ) AS TicketsCerrados
    FROM tickets t

    INNER JOIN usuarios u
        ON u.IdUsuario = t.IdUsuario

    WHERE
        u.Area IS NOT NULL
        AND u.Area <> ''

    GROUP BY
        u.Area

    ORDER BY
        TotalTickets DESC
";

$stmt = $conexion->query($sql);

$datos = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   CREAR LIBRO
========================================================= */

$spreadsheet = new Spreadsheet();

$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle("Satisfacción por Área");


/* =========================================================
   COLORES
========================================================= */

$azulOscuro = "075DA6";
$azul = "369DF7";
$azulClaro = "E7F3FE";
$azulMuyClaro = "F4FAFE";
$blanco = "FFFFFF";
$gris = "6B7280";
$verdeClaro = "DDF6E8";
$verde = "16743B";
$rojoClaro = "FDE8E8";
$rojo = "B42318";


/* =========================================================
   TÍTULO PRINCIPAL
========================================================= */

$sheet->mergeCells("A1:E1");

$sheet->setCellValue(
    "A1",
    "Satisfacción por Área"
);

$sheet->getStyle("A1:E1")->applyFromArray([
    "font" => [
        "bold" => true,
        "size" => 16,
        "color" => [
            "rgb" => $blanco
        ]
    ],
    "fill" => [
        "fillType" => Fill::FILL_SOLID,
        "startColor" => [
            "rgb" => $azulOscuro
        ]
    ],
    "alignment" => [
        "horizontal" => Alignment::HORIZONTAL_CENTER,
        "vertical" => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(1)->setRowHeight(28);


/* =========================================================
   SUBTÍTULO
========================================================= */

$sheet->mergeCells("A2:E2");

$sheet->setCellValue(
    "A2",
    "Porcentaje de tickets cerrados respecto al total de solicitudes realizadas por cada área."
);

$sheet->getStyle("A2:E2")->applyFromArray([
    "font" => [
        "bold" => true,
        "size" => 11,
        "color" => [
            "rgb" => $azulOscuro
        ]
    ],
    "alignment" => [
        "horizontal" => Alignment::HORIZONTAL_LEFT,
        "vertical" => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(2)->setRowHeight(24);


/* =========================================================
   ENCABEZADOS DE TABLA
========================================================= */

$sheet->setCellValue("A4", "Área");
$sheet->setCellValue("B4", "Cantidad de Tickets");
$sheet->setCellValue("C4", "Tickets Cerrados");
$sheet->setCellValue("D4", "Porcentaje");
$sheet->setCellValue("E4", "Resultado");


$sheet->getStyle("A4:E4")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => [
            "rgb" => $blanco
        ]
    ],
    "fill" => [
        "fillType" => Fill::FILL_SOLID,
        "startColor" => [
            "rgb" => $azulOscuro
        ]
    ],
    "alignment" => [
        "horizontal" => Alignment::HORIZONTAL_CENTER,
        "vertical" => Alignment::VERTICAL_CENTER
    ],
    "borders" => [
        "allBorders" => [
            "borderStyle" => Border::BORDER_THIN,
            "color" => [
                "rgb" => "B8C7D9"
            ]
        ]
    ]
]);

$sheet->getRowDimension(4)->setRowHeight(23);


/* =========================================================
   INSERTAR DATOS
========================================================= */

$fila = 5;

$totalSolicitudes = 0;
$totalCerrados = 0;

foreach ($datos as $dato) {

    $total = (int)$dato["TotalTickets"];

    $cerrados = (int)$dato["TicketsCerrados"];

    $totalSolicitudes += $total;

    $totalCerrados += $cerrados;


    /* ---------------------------------------------
       CÁLCULO DEL PORCENTAJE
    --------------------------------------------- */

    if ($total > 0) {

        $porcentaje =
            ($cerrados / $total) * 100;

    } else {

        $porcentaje = 0;

    }

    $porcentaje = round($porcentaje, 1);


    /* ---------------------------------------------
       CLASIFICACIÓN
    --------------------------------------------- */

    if ($porcentaje > 80) {

        $resultado = "Excelente";

    } elseif ($porcentaje > 60) {

        $resultado = "Bueno";

    } else {

        $resultado = "Malo";
    }


    /* ---------------------------------------------
       DATOS
    --------------------------------------------- */

    $sheet->setCellValue(
        "A" . $fila,
        $dato["Area"]
    );

    $sheet->setCellValue(
        "B" . $fila,
        $total
    );

    $sheet->setCellValue(
        "C" . $fila,
        $cerrados
    );

    $sheet->setCellValue(
        "D" . $fila,
        $porcentaje
    );

    $sheet->setCellValue(
        "E" . $fila,
        $resultado
    );


    /* ---------------------------------------------
       ESTILO DE FILA
    --------------------------------------------- */

    $sheet
        ->getStyle("A{$fila}:E{$fila}")
        ->applyFromArray([
            "borders" => [
                "allBorders" => [
                    "borderStyle" => Border::BORDER_THIN,
                    "color" => [
                        "rgb" => "D6E2EF"
                    ]
                ]
            ],
            "alignment" => [
                "vertical" => Alignment::VERTICAL_CENTER
            ]
        ]);


    /* ---------------------------------------------
       CENTRAR DATOS NUMÉRICOS
    --------------------------------------------- */

    $sheet
        ->getStyle("B{$fila}:D{$fila}")
        ->getAlignment()
        ->setHorizontal(
            Alignment::HORIZONTAL_CENTER
        );


    $sheet
        ->getStyle("E{$fila}")
        ->getAlignment()
        ->setHorizontal(
            Alignment::HORIZONTAL_CENTER
        );


    /* ---------------------------------------------
       FORMATO DE RESULTADO
    --------------------------------------------- */

    if ($resultado === "Excelente") {

        $sheet
            ->getStyle("E{$fila}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => $verde
                    ]
                ],
                "fill" => [
                    "fillType" => Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => $verdeClaro
                    ]
                ]
            ]);

    } elseif ($resultado === "Bueno") {

        $sheet
            ->getStyle("E{$fila}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => $azulOscuro
                    ]
                ],
                "fill" => [
                    "fillType" => Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => $azulClaro
                    ]
                ]
            ]);

    } else {

        $sheet
            ->getStyle("E{$fila}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => $rojo
                    ]
                ],
                "fill" => [
                    "fillType" => Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => $rojoClaro
                    ]
                ]
            ]);
    }


    $fila++;
}


/* =========================================================
   ÚLTIMA FILA
========================================================= */

$ultimaFila = $fila - 1;


/* =========================================================
   SATISFACCIÓN GENERAL
========================================================= */

if ($totalSolicitudes > 0) {

    $porcentajeGeneral =
        ($totalCerrados / $totalSolicitudes) * 100;

} else {

    $porcentajeGeneral = 0;
}

$porcentajeGeneral =
    round($porcentajeGeneral, 1);


if ($porcentajeGeneral > 80) {

    $resultadoGeneral = "Excelente";

} elseif ($porcentajeGeneral > 60) {

    $resultadoGeneral = "Bueno";

} else {

    $resultadoGeneral = "Malo";
}


/* =========================================================
   RESUMEN
========================================================= */

$sheet->mergeCells("G4:H4");

$sheet->setCellValue(
    "G4",
    "Resumen"
);

$sheet->getStyle("G4:H4")->applyFromArray([
    "font" => [
        "bold" => true,
        "color" => [
            "rgb" => $blanco
        ]
    ],
    "fill" => [
        "fillType" => Fill::FILL_SOLID,
        "startColor" => [
            "rgb" => $azulOscuro
        ]
    ],
    "alignment" => [
        "horizontal" => Alignment::HORIZONTAL_CENTER,
        "vertical" => Alignment::VERTICAL_CENTER
    ]
]);


/* =========================================================
   DATOS DEL RESUMEN
========================================================= */

$sheet->setCellValue(
    "G5",
    "Total de solicitudes"
);

$sheet->setCellValue(
    "H5",
    $totalSolicitudes
);


$sheet->setCellValue(
    "G6",
    "Tickets cerrados"
);

$sheet->setCellValue(
    "H6",
    $totalCerrados
);


$sheet->setCellValue(
    "G7",
    "Satisfacción general"
);

$sheet->setCellValue(
    "H7",
    $porcentajeGeneral / 100
);


$sheet->setCellValue(
    "G8",
    "Resultado"
);

$sheet->setCellValue(
    "H8",
    $resultadoGeneral
);


/* =========================================================
   ESTILO DEL RESUMEN
========================================================= */

$sheet->getStyle("G5:H8")->applyFromArray([
    "borders" => [
        "allBorders" => [
            "borderStyle" => Border::BORDER_THIN,
            "color" => [
                "rgb" => "D6E2EF"
            ]
        ]
    ],
    "alignment" => [
        "vertical" => Alignment::VERTICAL_CENTER
    ]
]);


$sheet
    ->getStyle("G5:G8")
    ->getFont()
    ->setBold(true);


$sheet
    ->getStyle("H5:H8")
    ->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    );


/* =========================================================
   FORMATO PORCENTAJE DEL RESUMEN
========================================================= */

$sheet
    ->getStyle("H7")
    ->getNumberFormat()
    ->setFormatCode("0.0%");


/* =========================================================
   COLOR DEL RESULTADO GENERAL
========================================================= */

if ($resultadoGeneral === "Excelente") {

    $sheet
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => $verde
                ]
            ],
            "fill" => [
                "fillType" => Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => $verdeClaro
                ]
            ]
        ]);

} elseif ($resultadoGeneral === "Bueno") {

    $sheet
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => $azulOscuro
                ]
            ],
            "fill" => [
                "fillType" => Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => $azulClaro
                ]
            ]
        ]);

} else {

    $sheet
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => $rojo
                ]
            ],
            "fill" => [
                "fillType" => Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => $rojoClaro
                ]
            ]
        ]);
}


/* =========================================================
   ANCHO DE COLUMNAS
========================================================= */

$sheet
    ->getColumnDimension("A")
    ->setWidth(24);

$sheet
    ->getColumnDimension("B")
    ->setWidth(19);

$sheet
    ->getColumnDimension("C")
    ->setWidth(19);

$sheet
    ->getColumnDimension("D")
    ->setWidth(15);

$sheet
    ->getColumnDimension("E")
    ->setWidth(15);

$sheet
    ->getColumnDimension("F")
    ->setWidth(3);

$sheet
    ->getColumnDimension("G")
    ->setWidth(22);

$sheet
    ->getColumnDimension("H")
    ->setWidth(18);


/* =========================================================
   FORMATO DE PORCENTAJES
========================================================= */

$sheet
    ->getStyle("D5:D" . $ultimaFila)
    ->getNumberFormat()
    ->setFormatCode(
        '0.0"%"'
    );


/* =========================================================
   ALINEACIÓN DEL ÁREA
========================================================= */

$sheet
    ->getStyle("A5:A" . $ultimaFila)
    ->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_LEFT
    );


/* =========================================================
   FILAS CON ALTURA
========================================================= */

for ($i = 5; $i <= $ultimaFila; $i++) {

    $sheet
        ->getRowDimension($i)
        ->setRowHeight(20);
}


/* =========================================================
   CONGELAR ENCABEZADOS
========================================================= */

$sheet->freezePane("A5");


/* =========================================================
   CONFIGURACIÓN DE IMPRESIÓN
========================================================= */

$sheet
    ->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$sheet
    ->getPageSetup()
    ->setFitToWidth(1);

$sheet
    ->getPageSetup()
    ->setFitToHeight(0);


/* =========================================================
   DATOS PARA LA GRÁFICA
========================================================= */

$categorias = [
    new DataSeriesValues(
        "String",
        "'Satisfacción por Área'!\$A\$5:\$A\$" . $ultimaFila,
        null,
        count($datos)
    )
];


$valores = [
    new DataSeriesValues(
        "Number",
        "'Satisfacción por Área'!\$D\$5:\$D\$" . $ultimaFila,
        null,
        count($datos)
    )
];


/* =========================================================
   SERIE DE DATOS
========================================================= */

$dataSeries = new DataSeries(

    DataSeries::TYPE_BARCHART,

    DataSeries::GROUPING_CLUSTERED,

    [0],

    [],

    $categorias,

    $valores

);


$dataSeries->setPlotDirection(
    DataSeries::DIRECTION_COL
);


/* =========================================================
   ÁREA DE LA GRÁFICA
========================================================= */

$plotArea = new PlotArea(
    null,
    [
        $dataSeries
    ]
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

$tituloGrafica = new Title(
    "Satisfacción por Área"
);


/* =========================================================
   CREAR GRÁFICA
========================================================= */

$chart = new Chart(

    "graficaSatisfaccion",

    $tituloGrafica,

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

$chart->setTopLeftPosition("J3");

$chart->setBottomRightPosition("Q20");


/* =========================================================
   AGREGAR GRÁFICA
========================================================= */

$sheet->addChart($chart);


/* =========================================================
   DESCARGAR EXCEL
========================================================= */

$nombreArchivo =
    "satisfaccion_por_area.xlsx";


header(
    "Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
);

header(
    'Content-Disposition: attachment; filename="' .
    $nombreArchivo .
    '"'
);

header(
    "Cache-Control: max-age=0"
);


/* =========================================================
   GENERAR ARCHIVO
========================================================= */

$writer = new Xlsx($spreadsheet);

$writer->setIncludeCharts(true);

$writer->save("php://output");

exit;