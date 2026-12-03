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
FUNCIÓN PARA CONVERTIR SEGUNDOS
=========================================================
*/

function convertirTiempo($segundos)
{
    if ($segundos === null) {
        return "Sin datos";
    }

    $segundos = (int)round($segundos);

    $dias =
        intdiv($segundos, 86400);

    $horas =
        intdiv(
            $segundos % 86400,
            3600
        );

    $minutos =
        intdiv(
            $segundos % 3600,
            60
        );

    $segundosRestantes =
        $segundos % 60;


    if ($dias > 0) {

        return
            $dias . " d " .
            $horas . " h " .
            $minutos . " min";

    }


    if ($horas > 0) {

        return
            $horas . " h " .
            $minutos . " min";

    }


    if ($minutos > 0) {

        return
            $minutos . " min " .
            $segundosRestantes . " s";

    }


    return
        $segundosRestantes .
        " segundos";
}


/*
=========================================================
CONSULTAR TIEMPOS
=========================================================
*/

$sql = "

    SELECT

        AVG(
            CASE
                WHEN TiempoRespuesta IS NOT NULL
                     AND TIME_TO_SEC(TiempoRespuesta) > 0
                THEN TIME_TO_SEC(TiempoRespuesta)
            END
        ) AS PromedioRespuesta,

        AVG(
            CASE
                WHEN TiempoSolucion IS NOT NULL
                     AND TIME_TO_SEC(TiempoSolucion) > 0
                THEN TIME_TO_SEC(TiempoSolucion)
            END
        ) AS PromedioSolucion,

        COUNT(
            CASE
                WHEN TiempoRespuesta IS NOT NULL
                     AND TIME_TO_SEC(TiempoRespuesta) > 0
                THEN 1
            END
        ) AS RegistrosRespuesta,

        COUNT(
            CASE
                WHEN TiempoSolucion IS NOT NULL
                     AND TIME_TO_SEC(TiempoSolucion) > 0
                THEN 1
            END
        ) AS RegistrosSolucion

    FROM tiemposticket

";


$consulta =
    $conexion->query($sql);


$resultado =
    $consulta->fetch(
        PDO::FETCH_ASSOC
    );


$respuesta =
    $resultado["PromedioRespuesta"] !== null
        ? (float)$resultado["PromedioRespuesta"]
        : null;


$solucion =
    $resultado["PromedioSolucion"] !== null
        ? (float)$resultado["PromedioSolucion"]
        : null;


$registrosRespuesta =
    (int)$resultado["RegistrosRespuesta"];


$registrosSolucion =
    (int)$resultado["RegistrosSolucion"];


$respuestaFormato =
    convertirTiempo(
        $respuesta
    );


$solucionFormato =
    convertirTiempo(
        $solucion
    );


/*
=========================================================
CÁLCULOS DEL RESUMEN
=========================================================
*/

$mayorTiempo = null;

$nombreMayorTiempo = "Sin datos";

if ($respuesta !== null && $solucion !== null) {

    if ($respuesta >= $solucion) {

        $mayorTiempo =
            $respuesta;

        $nombreMayorTiempo =
            "Tiempo de respuesta";

    } else {

        $mayorTiempo =
            $solucion;

        $nombreMayorTiempo =
            "Tiempo de solución";

    }

} elseif ($respuesta !== null) {

    $mayorTiempo =
        $respuesta;

    $nombreMayorTiempo =
        "Tiempo de respuesta";

} elseif ($solucion !== null) {

    $mayorTiempo =
        $solucion;

    $nombreMayorTiempo =
        "Tiempo de solución";

}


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
    "Tiempos promedio"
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
    "Tiempo Promedio de Respuesta y Solución"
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
    "Comparación de los tiempos promedio registrados en la base de datos"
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
    "Tipo de Tiempo"
);

$sheet->setCellValue(
    "B4",
    "Promedio en Segundos"
);

$sheet->setCellValue(
    "C4",
    "Tiempo Promedio"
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
DATOS DE RESPUESTA
=========================================================
*/

$sheet->setCellValue(
    "A5",
    "Tiempo de respuesta"
);


$sheet->setCellValue(
    "B5",
    $respuesta !== null
        ? round($respuesta, 2)
        : 0
);


$sheet->setCellValue(
    "C5",
    $respuestaFormato
);


/*
=========================================================
DATOS DE SOLUCIÓN
=========================================================
*/

$sheet->setCellValue(
    "A6",
    "Tiempo de solución"
);


$sheet->setCellValue(
    "B6",
    $solucion !== null
        ? round($solucion, 2)
        : 0
);


$sheet->setCellValue(
    "C6",
    $solucionFormato
);


/*
=========================================================
ESTILO DE LOS DATOS
=========================================================
*/

$sheet->getStyle(
    "A5:C6"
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
    "B5:B6"
)->getAlignment()
    ->setHorizontal("center");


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
    "Registros de respuesta"
);

$sheet->setCellValue(
    "E5",
    $registrosRespuesta
);


$sheet->setCellValue(
    "D6",
    "Registros de solución"
);

$sheet->setCellValue(
    "E6",
    $registrosSolucion
);


$sheet->setCellValue(
    "D7",
    "Mayor tiempo promedio"
);

$sheet->setCellValue(
    "E7",
    $nombreMayorTiempo
);


$sheet->setCellValue(
    "D8",
    "Valor del mayor tiempo"
);

$sheet->setCellValue(
    "E8",
    $mayorTiempo !== null
        ? convertirTiempo($mayorTiempo)
        : "Sin datos"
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


/*
=========================================================
FUENTE
=========================================================
*/

$sheet->getStyle(
    "A4:E8"
)->getFont()
    ->setName("Arial");


$sheet->getStyle(
    "A4:E8"
)->getFont()
    ->setSize(10);


/*
=========================================================
ANCHO DE COLUMNAS
=========================================================
*/

$sheet->getColumnDimension("A")
    ->setWidth(27);

$sheet->getColumnDimension("B")
    ->setWidth(23);

$sheet->getColumnDimension("C")
    ->setWidth(27);

$sheet->getColumnDimension("D")
    ->setWidth(29);

$sheet->getColumnDimension("E")
    ->setWidth(25);


/*
=========================================================
REFERENCIAS DE LA GRÁFICA
=========================================================

Se utilizan concatenaciones para evitar que PHP
interprete $A, $B, etc. como variables.
=========================================================
*/

$rangoCategorias =
    "'Tiempos promedio'!" .
    '$A$5:$A$6';


$rangoValores =
    "'Tiempos promedio'!" .
    '$B$5:$B$6';


$referenciaTitulo =
    "'Tiempos promedio'!" .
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

        2

    )

];


$valores = [

    new DataSeriesValues(

        "Number",

        $rangoValores,

        null,

        2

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

    [0],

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
        "Tiempo Promedio de Respuesta y Solución"
    );


/*
=========================================================
CREAR GRÁFICA
=========================================================
*/

$chart = new Chart(

    "tiemposPromedio",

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

$chart->setTopLeftPosition(
    "G4"
);

$chart->setBottomRightPosition(
    "Q25"
);


/*
=========================================================
AGREGAR GRÁFICA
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
LIMPIAR SALIDA PREVIA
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
    "Grafica_Tiempos_Respuesta_y_Solucion_" .
    $fecha .
    ".xlsx";


/*
=========================================================
HEADERS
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
GENERAR ARCHIVO XLSX
=========================================================
*/

$writer =
    new Xlsx(
        $spreadsheet
    );


/*
IMPORTANTE:
Incluir la gráfica nativa de Excel.
*/

$writer->setIncludeCharts(
    true
);


$writer->save(
    "php://output"
);

exit;