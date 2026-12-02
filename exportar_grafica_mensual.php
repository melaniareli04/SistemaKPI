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
    !isset($_SESSION["tipoAcceso"]) ||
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

date_default_timezone_set("America/Mexico_City");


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
OBTENER DATOS MENSUALES
=========================================================
*/

function obtenerDatosMensuales($conexion)
{
    /*
    -----------------------------------------------------
    PERIODO DE LOS ÚLTIMOS 12 MESES
    -----------------------------------------------------
    */

    $inicio = new DateTime("first day of this month");

    $inicio->modify("-11 months");

    $fin = new DateTime("first day of next month");


    $fechaInicio =
        $inicio->format("Y-m-d");

    $fechaFin =
        $fin->format("Y-m-d");


    /*
    -----------------------------------------------------
    CONSULTA
    -----------------------------------------------------
    */

    $sql = "
        SELECT
            DATE_FORMAT(
                FechaCreacion,
                '%Y-%m'
            ) AS Mes,

            COUNT(*) AS Total

        FROM tickets

        WHERE FechaCreacion >= :inicio
          AND FechaCreacion < :fin

        GROUP BY
            DATE_FORMAT(
                FechaCreacion,
                '%Y-%m'
            )

        ORDER BY
            Mes ASC
    ";


    $consulta =
        $conexion->prepare($sql);


    $consulta->execute([
        ":inicio" => $fechaInicio,
        ":fin" => $fechaFin
    ]);


    $resultados =
        $consulta->fetchAll(
            PDO::FETCH_ASSOC
        );


    /*
    -----------------------------------------------------
    GUARDAR RESULTADOS DE LA BASE DE DATOS
    -----------------------------------------------------
    */

    $datosBD = [];


    foreach ($resultados as $fila) {

        $datosBD[
            $fila["Mes"]
        ] = (int)$fila["Total"];

    }


    /*
    -----------------------------------------------------
    NOMBRES DE LOS MESES
    -----------------------------------------------------
    */

    $meses = [

        "01" => "Enero",
        "02" => "Febrero",
        "03" => "Marzo",
        "04" => "Abril",
        "05" => "Mayo",
        "06" => "Junio",

        "07" => "Julio",
        "08" => "Agosto",
        "09" => "Septiembre",
        "10" => "Octubre",
        "11" => "Noviembre",
        "12" => "Diciembre"

    ];


    /*
    -----------------------------------------------------
    COMPLETAR LOS 12 MESES
    -----------------------------------------------------
    */

    $datos = [];

    $actual =
        clone $inicio;


    while ($actual < $fin) {

        $clave =
            $actual->format("Y-m");

        $numeroMes =
            $actual->format("m");


        $datos[] = [

            "mes" =>
                $meses[$numeroMes] .
                " " .
                $actual->format("Y"),

            "total" =>
                $datosBD[$clave] ?? 0

        ];


        $actual->modify("+1 month");

    }


    return $datos;
}


/*
=========================================================
CONSULTAR DATOS
=========================================================
*/

try {

    $datosMensuales =
        obtenerDatosMensuales($conexion);

} catch (Throwable $e) {

    die(
        "No fue posible consultar los tickets: " .
        htmlspecialchars(
            $e->getMessage()
        )
    );

}


/*
=========================================================
CÁLCULOS DEL RESUMEN
=========================================================
*/

$totalPeriodo = 0;

$mesMayor = "Sin datos";

$mayorCantidad = 0;


foreach ($datosMensuales as $dato) {

    $cantidad =
        (int)$dato["total"];


    $totalPeriodo +=
        $cantidad;


    if ($cantidad > $mayorCantidad) {

        $mayorCantidad =
            $cantidad;

        $mesMayor =
            $dato["mes"];

    }

}


$porcentajeMayor =
    $totalPeriodo > 0
        ? round(
            ($mayorCantidad / $totalPeriodo) * 100,
            2
        )
        : 0;


/*
=========================================================
CREAR LIBRO DE EXCEL
=========================================================
*/

$spreadsheet =
    new Spreadsheet();


$sheet =
    $spreadsheet->getActiveSheet();


$sheet->setTitle(
    "Tickets por mes"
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
    "Tickets Recibidos por Mes"
);


$sheet->getStyle(
    "A1:E1"
)->applyFromArray([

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


$sheet->getRowDimension(1)
    ->setRowHeight(30);


/*
=========================================================
SUBTÍTULO
=========================================================
*/

$sheet->mergeCells("A2:E2");

$sheet->setCellValue(
    "A2",
    "Cantidad de tickets registrados durante los últimos 12 meses"
);


$sheet->getStyle(
    "A2:E2"
)->applyFromArray([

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


$sheet->getRowDimension(2)
    ->setRowHeight(22);


/*
=========================================================
ENCABEZADOS DE LA TABLA
=========================================================
*/

$sheet->setCellValue(
    "A4",
    "Mes"
);

$sheet->setCellValue(
    "B4",
    "Tickets Recibidos"
);

$sheet->setCellValue(
    "C4",
    "Porcentaje"
);


$sheet->getStyle(
    "A4:C4"
)->applyFromArray([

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
LLENAR TABLA
=========================================================
*/

$fila = 5;


foreach ($datosMensuales as $dato) {

    $cantidad =
        (int)$dato["total"];


    $porcentaje =
        $totalPeriodo > 0
            ? round(
                ($cantidad / $totalPeriodo) * 100,
                2
            )
            : 0;


    $sheet->setCellValue(
        "A" . $fila,
        $dato["mes"]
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
    )->getAlignment()
        ->setHorizontal("center");


    $sheet->getStyle(
        "C" . $fila
    )->getNumberFormat()
        ->setFormatCode("0.00%");


    $fila++;

}


$ultimaFila =
    $fila - 1;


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
    "Total de tickets del periodo"
);

$sheet->setCellValue(
    "E5",
    $totalPeriodo
);


$sheet->setCellValue(
    "D6",
    "Mes con más solicitudes"
);

$sheet->setCellValue(
    "E6",
    $mesMayor
);


$sheet->setCellValue(
    "D7",
    "Tickets del mes principal"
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


/*
=========================================================
ESTILO DEL RESUMEN
=========================================================
*/

$sheet->getStyle(
    "D4:E4"
)->applyFromArray([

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


$sheet->getStyle(
    "D5:E8"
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
    "E8"
)->getNumberFormat()
    ->setFormatCode("0.00%");


/*
=========================================================
FUENTE
=========================================================
*/

$sheet->getStyle(
    "A4:E" . $ultimaFila
)->getFont()
    ->setName("Arial");


$sheet->getStyle(
    "A4:E" . $ultimaFila
)->getFont()
    ->setSize(10);


/*
=========================================================
ANCHO DE COLUMNAS
=========================================================
*/

$sheet->getColumnDimension("A")
    ->setWidth(25);

$sheet->getColumnDimension("B")
    ->setWidth(20);

$sheet->getColumnDimension("C")
    ->setWidth(15);

$sheet->getColumnDimension("D")
    ->setWidth(30);

$sheet->getColumnDimension("E")
    ->setWidth(25);


/*
=========================================================
REFERENCIAS DE LA GRÁFICA
=========================================================

IMPORTANTE:

No se utilizan rangos como:

"$A$5:$A$16"

dentro de cadenas con comillas dobles.

Se utiliza concatenación para evitar que PHP
interprete $A, $B, etc. como variables.
=========================================================
*/

$rangoCategorias =
    "'Tickets por mes'!" .
    '$A$5:$A$' .
    $ultimaFila;


$rangoValores =
    "'Tickets por mes'!" .
    '$B$5:$B$' .
    $ultimaFila;


$referenciaTitulo =
    "'Tickets por mes'!" .
    '$B$4';


/*
=========================================================
DATOS DE LA GRÁFICA
=========================================================
*/

$categorias = [

    new DataSeriesValues(

        "String",

        $rangoCategorias,

        null,

        count($datosMensuales)

    )

];


$valores = [

    new DataSeriesValues(

        "Number",

        $rangoValores,

        null,

        count($datosMensuales)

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
SERIE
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
DIRECCIÓN DE LA GRÁFICA
=========================================================
*/

$series->setPlotDirection(
    DataSeries::DIRECTION_COL
);


/*
=========================================================
ÁREA DE LA GRÁFICA
=========================================================
*/

$layout =
    new Layout();


$plotArea =
    new PlotArea(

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

$legend =
    new Legend(

        Legend::POSITION_BOTTOM,

        null,

        false

    );


/*
=========================================================
TÍTULO DE LA GRÁFICA
=========================================================
*/

$tituloGrafica =
    new Title(
        "Tickets Recibidos por Mes"
    );


/*
=========================================================
CREAR GRÁFICA
=========================================================
*/

$chart = new Chart(

    "ticketsMensuales",

    $tituloGrafica,

    $legend,

    $plotArea,

    true

);


/*
=========================================================
POSICIÓN DE LA GRÁFICA
=========================================================
*/

$chart->setTopLeftPosition(
    "G4"
);

$chart->setBottomRightPosition(
    "Q25"
);


/*
=========================================================
AGREGAR GRÁFICA A LA HOJA
=========================================================
*/

$sheet->addChart(
    $chart
);


/*
=========================================================
CONFIGURACIÓN FINAL
=========================================================
*/

$sheet->freezePane(
    "A5"
);

$sheet->setShowGridlines(
    false
);

$sheet->setSelectedCell(
    "A1"
);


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
NOMBRE DEL ARCHIVO
=========================================================
*/

$fecha =
    date("Y-m-d_H-i-s");


$nombreArchivo =
    "Grafica_Tickets_por_Mes_" .
    $fecha .
    ".xlsx";


/*
=========================================================
HEADERS DE DESCARGA
=========================================================
*/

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
GENERAR EXCEL
=========================================================
*/

$writer =
    new Xlsx(
        $spreadsheet
    );


/*
IMPORTANTE:
Incluir la gráfica nativa dentro del XLSX.
*/

$writer->setIncludeCharts(
    true
);


$writer->save(
    "php://output"
);

exit;