<?php

session_start();

/* =========================================================
   VALIDAR ACCESO
========================================================= */

if (
    !isset($_SESSION["idCuenta"]) ||
    !isset($_SESSION["rol"]) ||
    !isset($_SESSION["tipoAcceso"]) ||
    $_SESSION["rol"] !== "Administrador" ||
    $_SESSION["tipoAcceso"] !== "Administrador"
) {
    header("Location: index.php");
    exit;
}


/* =========================================================
   EVITAR QUE conexion.php ENVÍE TEXTO AL EXCEL
========================================================= */

ob_start();

require_once __DIR__ . "/conexion.php";

ob_end_clean();


/* =========================================================
   CARGAR PHPSPREADSHEET
========================================================= */

require_once __DIR__ . "/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;


/* =========================================================
   CONFIGURACIÓN
========================================================= */

date_default_timezone_set("America/Mexico_City");


$meses = [
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
];


try {

    /* =====================================================
       OBTENER PERIODO DE LOS ÚLTIMOS 12 MESES
    ===================================================== */

    $fechaInicio = new DateTime("first day of this month");

    $fechaInicio->modify("-11 months");


    $fechaFin = new DateTime("first day of next month");


    $inicioSQL = $fechaInicio->format("Y-m-d");

    $finSQL = $fechaFin->format("Y-m-d");


    /* =====================================================
       CONSULTA DE TICKETS POR ESTADO Y MES
    ===================================================== */

    $sql = "

        SELECT

            YEAR(FechaCreacion) AS Anio,

            MONTH(FechaCreacion) AS Mes,


            SUM(

                CASE

                    WHEN IdEstado = 3

                    THEN 1

                    ELSE 0

                END

            ) AS Abiertos,


            SUM(

                CASE

                    WHEN IdEstado = 1

                    THEN 1

                    ELSE 0

                END

            ) AS EnAtencion,


            SUM(

                CASE

                    WHEN IdEstado = 2

                    THEN 1

                    ELSE 0

                END

            ) AS Cerrados


        FROM tickets


        WHERE FechaCreacion >= :inicio

          AND FechaCreacion < :fin


        GROUP BY

            YEAR(FechaCreacion),

            MONTH(FechaCreacion)


        ORDER BY

            Anio ASC,

            Mes ASC

    ";


    $stmt = $conexion->prepare($sql);


    $stmt->execute([

        ":inicio" => $inicioSQL,

        ":fin" => $finSQL

    ]);


    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /* =====================================================
       CREAR LOS 12 MESES
       INCLUYENDO MESES SIN TICKETS
    ===================================================== */

    $datosMensuales = [];


    $periodo = clone $fechaInicio;


    for ($i = 0; $i < 12; $i++) {

        $anio = (int)$periodo->format("Y");

        $mes = (int)$periodo->format("n");


        $clave =

            $anio .

            "-" .

            str_pad(

                $mes,

                2,

                "0",

                STR_PAD_LEFT

            );


        $datosMensuales[$clave] = [

            "mes" =>

                $meses[$mes] .

                " " .

                $anio,

            "abiertos" => 0,

            "atencion" => 0,

            "cerrados" => 0

        ];


        $periodo->modify("+1 month");

    }


    /* =====================================================
       INSERTAR LOS RESULTADOS DE LA CONSULTA
    ===================================================== */

    foreach ($resultados as $fila) {

        $clave =

            $fila["Anio"] .

            "-" .

            str_pad(

                $fila["Mes"],

                2,

                "0",

                STR_PAD_LEFT

            );


        if (isset($datosMensuales[$clave])) {

            $datosMensuales[$clave]["abiertos"] =

                (int)$fila["Abiertos"];


            $datosMensuales[$clave]["atencion"] =

                (int)$fila["EnAtencion"];


            $datosMensuales[$clave]["cerrados"] =

                (int)$fila["Cerrados"];

        }

    }


    /* =====================================================
       PREPARAR ARREGLOS
    ===================================================== */

    $etiquetas = [];

    $abiertos = [];

    $atencion = [];

    $cerrados = [];


    foreach ($datosMensuales as $dato) {

        $etiquetas[] = $dato["mes"];

        $abiertos[] = $dato["abiertos"];

        $atencion[] = $dato["atencion"];

        $cerrados[] = $dato["cerrados"];

    }


    /* =====================================================
       TOTALES
    ===================================================== */

    $totalAbiertos = array_sum($abiertos);

    $totalAtencion = array_sum($atencion);

    $totalCerrados = array_sum($cerrados);


    $totalTickets =

        $totalAbiertos +

        $totalAtencion +

        $totalCerrados;


    /* =====================================================
       CREAR ARCHIVO EXCEL
    ===================================================== */

    $spreadsheet = new Spreadsheet();


    $hoja = $spreadsheet->getActiveSheet();


    $hoja->setTitle("Tickets estado mes");


    /* =====================================================
       TÍTULO
    ===================================================== */

    $hoja->mergeCells("A1:D1");


    $hoja->setCellValue(

        "A1",

        "Tickets por Estado y Mes"

    );


    $hoja->getStyle("A1:D1")->applyFromArray([

        "font" => [

            "bold" => true,

            "color" => [

                "rgb" => "FFFFFF"

            ],

            "size" => 16

        ],

        "fill" => [

            "fillType" => Fill::FILL_SOLID,

            "startColor" => [

                "rgb" => "075DA6"

            ]

        ],

        "alignment" => [

            "horizontal" => Alignment::HORIZONTAL_CENTER,

            "vertical" => Alignment::VERTICAL_CENTER

        ]

    ]);


    $hoja->getRowDimension(1)->setRowHeight(30);


    /* =====================================================
       SUBTÍTULO
    ===================================================== */

    $hoja->mergeCells("A2:D2");


    $hoja->setCellValue(

        "A2",

        "Distribución mensual de tickets según su estado"

    );


    $hoja->getStyle("A2:D2")->applyFromArray([

        "font" => [

            "italic" => true,

            "color" => [

                "rgb" => "032645"

            ],

            "size" => 11

        ],

        "fill" => [

            "fillType" => Fill::FILL_SOLID,

            "startColor" => [

                "rgb" => "E7F3FE"

            ]

        ],

        "alignment" => [

            "horizontal" => Alignment::HORIZONTAL_CENTER,

            "vertical" => Alignment::VERTICAL_CENTER

        ]

    ]);


    $hoja->getRowDimension(2)->setRowHeight(23);


    /* =====================================================
       TABLA DE DATOS
    ===================================================== */

    $hoja->setCellValue("A4", "Mes");

    $hoja->setCellValue("B4", "Abiertos");

    $hoja->setCellValue("C4", "En atención");

    $hoja->setCellValue("D4", "Cerrados");


    $hoja->getStyle("A4:D4")->applyFromArray([

        "font" => [

            "bold" => true,

            "color" => [

                "rgb" => "032645"

            ]

        ],

        "fill" => [

            "fillType" => Fill::FILL_SOLID,

            "startColor" => [

                "rgb" => "BADDFC"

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

                    "rgb" => "9DA0A3"

                ]

            ]

        ]

    ]);


    /* =====================================================
       INSERTAR DATOS
    ===================================================== */

    $filaExcel = 5;


    foreach ($datosMensuales as $dato) {

        $hoja->setCellValue(

            "A" . $filaExcel,

            $dato["mes"]

        );


        $hoja->setCellValue(

            "B" . $filaExcel,

            $dato["abiertos"]

        );


        $hoja->setCellValue(

            "C" . $filaExcel,

            $dato["atencion"]

        );


        $hoja->setCellValue(

            "D" . $filaExcel,

            $dato["cerrados"]

        );


        $filaExcel++;

    }


    $ultimaFila = $filaExcel - 1;


    /* =====================================================
       FORMATO DE TABLA
    ===================================================== */

    $hoja->getStyle(

        "A5:D" . $ultimaFila

    )->applyFromArray([

        "font" => [

            "color" => [

                "rgb" => "032645"

            ]

        ],

        "borders" => [

            "allBorders" => [

                "borderStyle" => Border::BORDER_THIN,

                "color" => [

                    "rgb" => "9DA0A3"

                ]

            ]

        ],

        "alignment" => [

            "vertical" => Alignment::VERTICAL_CENTER

        ]

    ]);


    $hoja->getStyle(

        "B5:D" . $ultimaFila

    )->getAlignment()->setHorizontal(

        Alignment::HORIZONTAL_CENTER

    );


    /* =====================================================
       RESUMEN
    ===================================================== */

    $hoja->setCellValue(

        "F4",

        "Resumen"

    );


    $hoja->setCellValue(

        "G4",

        "Valor"

    );


    $hoja->setCellValue(

        "F5",

        "Total de tickets"

    );


    $hoja->setCellValue(

        "G5",

        $totalTickets

    );


    $hoja->setCellValue(

        "F6",

        "Tickets abiertos"

    );


    $hoja->setCellValue(

        "G6",

        $totalAbiertos

    );


    $hoja->setCellValue(

        "F7",

        "Tickets en atención"

    );


    $hoja->setCellValue(

        "G7",

        $totalAtencion

    );


    $hoja->setCellValue(

        "F8",

        "Tickets cerrados"

    );


    $hoja->setCellValue(

        "G8",

        $totalCerrados

    );


    $hoja->getStyle("F4:G4")->applyFromArray([

        "font" => [

            "bold" => true,

            "color" => [

                "rgb" => "032645"

            ]

        ],

        "fill" => [

            "fillType" => Fill::FILL_SOLID,

            "startColor" => [

                "rgb" => "BADDFC"

            ]

        ],

        "alignment" => [

            "horizontal" => Alignment::HORIZONTAL_CENTER

        ],

        "borders" => [

            "allBorders" => [

                "borderStyle" => Border::BORDER_THIN,

                "color" => [

                    "rgb" => "9DA0A3"

                ]

            ]

        ]

    ]);


    $hoja->getStyle("F5:G8")->applyFromArray([

        "font" => [

            "color" => [

                "rgb" => "032645"

            ]

        ],

        "borders" => [

            "allBorders" => [

                "borderStyle" => Border::BORDER_THIN,

                "color" => [

                    "rgb" => "9DA0A3"

                ]

            ]

        ]

    ]);


    $hoja->getStyle("G5:G8")

        ->getAlignment()

        ->setHorizontal(

            Alignment::HORIZONTAL_CENTER

        );


    /* =====================================================
       REFERENCIAS DEL GRÁFICO
    ===================================================== */

    /*
       IMPORTANTE:

       Se utilizan cadenas concatenadas para evitar que PHP
       interprete $A, $B, $C y $D como variables.
    */


    $rangoCategorias =

        "'Tickets estado mes'!" .

        '$A$5:$A$' .

        $ultimaFila;


    $rangoAbiertos =

        "'Tickets estado mes'!" .

        '$B$5:$B$' .

        $ultimaFila;


    $rangoAtencion =

        "'Tickets estado mes'!" .

        '$C$5:$C$' .

        $ultimaFila;


    $rangoCerrados =

        "'Tickets estado mes'!" .

        '$D$5:$D$' .

        $ultimaFila;


    $referenciaAbiertos =

        "'Tickets estado mes'!" .

        '$B$4';


    $referenciaAtencion =

        "'Tickets estado mes'!" .

        '$C$4';


    $referenciaCerrados =

        "'Tickets estado mes'!" .

        '$D$4';


    /* =====================================================
       CATEGORÍAS
    ===================================================== */

    $categorias = [

        new DataSeriesValues(

            "String",

            $rangoCategorias,

            null,

            count($etiquetas)

        )

    ];


    /* =====================================================
       SERIES
    ===================================================== */

    $seriesAbiertos = [

        new DataSeriesValues(

            "String",

            $referenciaAbiertos,

            null,

            1

        ),

        new DataSeriesValues(

            "Number",

            $rangoAbiertos,

            null,

            count($abiertos)

        )

    ];


    $seriesAtencion = [

        new DataSeriesValues(

            "String",

            $referenciaAtencion,

            null,

            1

        ),

        new DataSeriesValues(

            "Number",

            $rangoAtencion,

            null,

            count($atencion)

        )

    ];


    $seriesCerrados = [

        new DataSeriesValues(

            "String",

            $referenciaCerrados,

            null,

            1

        ),

        new DataSeriesValues(

            "Number",

            $rangoCerrados,

            null,

            count($cerrados)

        )

    ];


    /* =====================================================
       SERIE PRINCIPAL DEL GRÁFICO
    ===================================================== */

    $series = new DataSeries(

        DataSeries::TYPE_BARCHART,

        DataSeries::GROUPING_STACKED,

        range(0, 2),

        [

            $seriesAbiertos[0],

            $seriesAtencion[0],

            $seriesCerrados[0]

        ],

        $categorias,

        [

            $seriesAbiertos[1],

            $seriesAtencion[1],

            $seriesCerrados[1]

        ]

    );


    $series->setPlotDirection(

        DataSeries::DIRECTION_COL

    );


    /* =====================================================
       ÁREA DEL GRÁFICO
    ===================================================== */

    $plotArea = new PlotArea(

        null,

        [

            $series

        ]

    );


    /* =====================================================
       LEYENDA
    ===================================================== */

    $legend = new Legend(

        Legend::POSITION_TOP,

        null,

        false

    );


    /* =====================================================
       TÍTULO
    ===================================================== */

    $title = new Title(

        "Tickets por Estado y Mes"

    );


    /* =====================================================
       CREAR GRÁFICO
    ===================================================== */

    $chart = new Chart(

        "tickets_estado_mes",

        $title,

        $legend,

        $plotArea,

        true,

        0,

        null,

        null

    );


    /* =====================================================
       POSICIÓN DEL GRÁFICO
    ===================================================== */

    $chart->setTopLeftPosition("I4");

    $chart->setBottomRightPosition("Q25");


    $hoja->addChart($chart);


    /* =====================================================
       ANCHOS DE COLUMNAS
    ===================================================== */

    $hoja->getColumnDimension("A")->setWidth(23);

    $hoja->getColumnDimension("B")->setWidth(14);

    $hoja->getColumnDimension("C")->setWidth(15);

    $hoja->getColumnDimension("D")->setWidth(14);

    $hoja->getColumnDimension("E")->setWidth(3);

    $hoja->getColumnDimension("F")->setWidth(23);

    $hoja->getColumnDimension("G")->setWidth(15);


    /* =====================================================
       CONFIGURACIÓN FINAL
    ===================================================== */

    $hoja->freezePane("A5");

    $hoja->setShowGridlines(false);

    $hoja->setSelectedCell("A1");


    /* =====================================================
       NOMBRE DEL ARCHIVO
    ===================================================== */

    $fechaArchivo = date(

        "Y-m-d_H-i-s"

    );


    $nombreArchivo =

        "Grafica_Tickets_por_Estado_y_Mes_" .

        $fechaArchivo .

        ".xlsx";


    /* =====================================================
       LIMPIAR CUALQUIER SALIDA ANTES DEL EXCEL
    ===================================================== */

    while (ob_get_level() > 0) {

        ob_end_clean();

    }


    /* =====================================================
       ENCABEZADOS DE DESCARGA
    ===================================================== */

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


    /* =====================================================
       GENERAR EXCEL
    ===================================================== */

    $writer = new Xlsx($spreadsheet);


    /*
       IMPORTANTE:

       Esta línea permite que el gráfico nativo
       se incluya dentro del archivo .xlsx.
    */

    $writer->setIncludeCharts(true);


    $writer->save("php://output");


    exit;


} catch (Throwable $e) {

    while (ob_get_level() > 0) {

        ob_end_clean();

    }


    error_log(

        "Error en exportar_grafica_estado_mes.php: " .

        $e->getMessage()

    );


    die(

        "No fue posible generar el archivo de Excel. " .

        "Verifica la configuración de PhpSpreadsheet."

    );

}ahora ya solo falta el que es para exportar todas las graficas 

?>