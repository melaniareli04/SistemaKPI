<?php

session_start();

/*
|--------------------------------------------------------------------------
| VALIDACIÃƒâ€œN DE ACCESO
|--------------------------------------------------------------------------
*/
require_once __DIR__ . "/../../includes/auth.php";

requerirAdministrador();

/*
|--------------------------------------------------------------------------
| EVITAR QUE CUALQUIER SALIDA ROMPA EL ARCHIVO EXCEL
|--------------------------------------------------------------------------
*/

ob_start();

require_once __DIR__ . "/../../includes/conexion.php";

ob_end_clean();

/*
|--------------------------------------------------------------------------
| PHPSPREADSHEET
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../../vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;

date_default_timezone_set("America/Mexico_City");


/*
|--------------------------------------------------------------------------
| COLORES DEL SISTEMA
|--------------------------------------------------------------------------
*/

$azulOscuro = "075DA6";
$azul = "369DF7";
$azulClaro = "BADDFC";
$azulTexto = "032645";
$gris = "9DA0A3";
$verde = "36A879";
$naranja = "F2A541";
$blanco = "FFFFFF";


/*
|--------------------------------------------------------------------------
| FUNCIONES AUXILIARES
|--------------------------------------------------------------------------
*/

/**
 * Aplica el estilo general de una hoja.
 */
function configurarHoja($hoja)
{
    global $azulTexto;

    $hoja->freezePane("A5");

    $hoja->setShowGridlines(false);

    $hoja->setSelectedCell("A1");

    $hoja->getDefaultRowDimension()->setRowHeight(20);

    $hoja->getColumnDimension("A")->setWidth(30);
    $hoja->getColumnDimension("B")->setWidth(22);
    $hoja->getColumnDimension("C")->setWidth(18);
    $hoja->getColumnDimension("D")->setWidth(25);
    $hoja->getColumnDimension("E")->setWidth(22);
    $hoja->getColumnDimension("F")->setWidth(4);

    for ($col = "G"; $col <= "Q"; $col++) {
        $hoja->getColumnDimension($col)->setWidth(12);
    }

    $hoja->getStyle("A1:Q100")
        ->getFont()
        ->setName("Calibri")
        ->setSize(11)
        ->setColor(
            new Color($azulTexto)
        );
}


/**
 * TÃƒÂ­tulo principal.
 */
function colocarTitulo($hoja, $rango, $texto)
{
    global $azulOscuro, $blanco;

    $hoja->mergeCells($rango);

    $hoja->setCellValue(
        explode(":", $rango)[0],
        $texto
    );

    $hoja->getStyle($rango)->applyFromArray([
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

    $hoja->getRowDimension(1)->setRowHeight(30);
}


/**
 * SubtÃƒÂ­tulo.
 */
function colocarSubtitulo($hoja, $rango, $texto)
{
    global $azulTexto;

    $hoja->mergeCells($rango);

    $hoja->setCellValue(
        explode(":", $rango)[0],
        $texto
    );

    $hoja->getStyle($rango)->applyFromArray([
        "font" => [
            "bold" => false,
            "italic" => true,
            "size" => 10,
            "color" => [
                "rgb" => $azulTexto
            ]
        ],
        "alignment" => [
            "horizontal" => Alignment::HORIZONTAL_LEFT,
            "vertical" => Alignment::VERTICAL_CENTER
        ]
    ]);

    $hoja->getRowDimension(2)->setRowHeight(25);
}


/**
 * Encabezado de tabla.
 */
function estiloEncabezado($hoja, $rango)
{
    global $azulClaro, $azulTexto, $gris;

    $hoja->getStyle($rango)->applyFromArray([
        "font" => [
            "bold" => true,
            "color" => [
                "rgb" => $azulTexto
            ]
        ],
        "fill" => [
            "fillType" => Fill::FILL_SOLID,
            "startColor" => [
                "rgb" => $azulClaro
            ]
        ],
        "alignment" => [
            "horizontal" => Alignment::HORIZONTAL_CENTER,
            "vertical" => Alignment::VERTICAL_CENTER,
            "wrapText" => true
        ],
        "borders" => [
            "allBorders" => [
                "borderStyle" => Border::BORDER_THIN,
                "color" => [
                    "rgb" => $gris
                ]
            ]
        ]
    ]);
}


/**
 * Bordes y formato de una tabla.
 */
function estiloTabla($hoja, $rango)
{
    global $gris;

    $hoja->getStyle($rango)->applyFromArray([
        "borders" => [
            "allBorders" => [
                "borderStyle" => Border::BORDER_THIN,
                "color" => [
                    "rgb" => $gris
                ]
            ]
        ],
        "alignment" => [
            "vertical" => Alignment::VERTICAL_CENTER,
            "wrapText" => true
        ]
    ]);
}


/**
 * Encabezado del resumen.
 */
function estiloResumenEncabezado($hoja, $rango)
{
    global $azul, $blanco;

    $hoja->getStyle($rango)->applyFromArray([
        "font" => [
            "bold" => true,
            "color" => [
                "rgb" => $blanco
            ]
        ],
        "fill" => [
            "fillType" => Fill::FILL_SOLID,
            "startColor" => [
                "rgb" => $azul
            ]
        ],
        "alignment" => [
            "horizontal" => Alignment::HORIZONTAL_CENTER,
            "vertical" => Alignment::VERTICAL_CENTER,
            "wrapText" => true
        ]
    ]);
}


/**
 * Estilo del bloque de resumen.
 */
function estiloResumen($hoja, $rango)
{
    global $gris;

    $hoja->getStyle($rango)->applyFromArray([
        "borders" => [
            "allBorders" => [
                "borderStyle" => Border::BORDER_THIN,
                "color" => [
                    "rgb" => $gris
                ]
            ]
        ],
        "alignment" => [
            "vertical" => Alignment::VERTICAL_CENTER,
            "wrapText" => true
        ]
    ]);
}


/**
 * Convierte segundos a texto.
 */
function convertirTiempo($segundos)
{
    if ($segundos === null || $segundos === "") {
        return "Sin datos";
    }

    $segundos = (int) round($segundos);

    $dias = intdiv($segundos, 86400);
    $horas = intdiv($segundos % 86400, 3600);
    $minutos = intdiv($segundos % 3600, 60);
    $segundosRestantes = $segundos % 60;

    if ($dias > 0) {
        return $dias . " d " .
            $horas . " h " .
            $minutos . " min";
    }

    if ($horas > 0) {
        return $horas . " h " .
            $minutos . " min";
    }

    if ($minutos > 0) {
        return $minutos . " min " .
            $segundosRestantes . " s";
    }

    return $segundosRestantes . " segundos";
}


/**
 * Agrega una grÃƒÂ¡fica de barras.
 */
function agregarGraficaBarras(
    $hoja,
    $titulo,
    $rangoCategorias,
    $rangoValores,
    $referenciaTitulo,
    $posicion = "G4"
) {
    $categorias = [
        new DataSeriesValues(
            "String",
            $rangoCategorias,
            null,
            0
        )
    ];

    $valores = [
        new DataSeriesValues(
            "Number",
            $rangoValores,
            null,
            0
        )
    ];

    $series = new DataSeries(
        DataSeries::TYPE_BARCHART,
        DataSeries::GROUPING_CLUSTERED,
        range(0, count($valores) - 1),
        [],
        $categorias,
        $valores
    );

    $series->setPlotDirection(
        DataSeries::DIRECTION_BAR
    );

    $plotArea = new PlotArea(
        null,
        [$series]
    );

    $legend = new Legend(
        Legend::POSITION_RIGHT,
        null,
        false
    );

    $chart = new Chart(
        "grafica",
        new Title($titulo),
        $legend,
        $plotArea
    );

    $chart->setTopLeftPosition($posicion);
    $chart->setBottomRightPosition("Q25");

    $hoja->addChart($chart);
}


/**
 * Agrega grÃƒÂ¡fica de columnas.
 */
function agregarGraficaColumnas(
    $hoja,
    $titulo,
    $rangoCategorias,
    $rangoValores,
    $posicion = "G4"
) {
    $categorias = [
        new DataSeriesValues(
            "String",
            $rangoCategorias,
            null,
            0
        )
    ];

    $valores = [
        new DataSeriesValues(
            "Number",
            $rangoValores,
            null,
            0
        )
    ];

    $series = new DataSeries(
        DataSeries::TYPE_BARCHART,
        DataSeries::GROUPING_CLUSTERED,
        range(0, count($valores) - 1),
        [],
        $categorias,
        $valores
    );

    $series->setPlotDirection(
        DataSeries::DIRECTION_COL
    );

    $plotArea = new PlotArea(
        null,
        [$series]
    );

    $legend = new Legend(
        Legend::POSITION_RIGHT,
        null,
        false
    );

    $chart = new Chart(
        "grafica",
        new Title($titulo),
        $legend,
        $plotArea
    );

    $chart->setTopLeftPosition($posicion);
    $chart->setBottomRightPosition("Q25");

    $hoja->addChart($chart);
}


/*
|--------------------------------------------------------------------------
| CREAR LIBRO
|--------------------------------------------------------------------------
*/

$spreadsheet = new Spreadsheet();

$hojaInicial = $spreadsheet->getActiveSheet();

$spreadsheet->removeSheetByIndex(
    $spreadsheet->getIndex($hojaInicial)
);


/*
|--------------------------------------------------------------------------
| 1. TICKETS POR ESTADO
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets por estado");

configurarHoja($hoja);

$abiertos = (int) $conexion->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado IN (1, 3)
")->fetchColumn();

$cerrados = (int) $conexion->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE IdEstado = 2
")->fetchColumn();

$total = $abiertos + $cerrados;

$porcentajeCerrados = $total > 0
    ? $cerrados / $total
    : 0;

$porcentajeAbiertos = $total > 0
    ? $abiertos / $total
    : 0;

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tickets por Estado"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "DistribuciÃƒÂ³n actual de tickets segÃƒÂºn su estado"
);

$hoja->fromArray(
    [
        ["Estado", "Cantidad de Tickets", "Porcentaje"]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:C4"
);

$hoja->fromArray(
    [
        ["Abiertos", $abiertos, $porcentajeAbiertos],
        ["Cerrados", $cerrados, $porcentajeCerrados]
    ],
    null,
    "A5"
);

estiloTabla(
    $hoja,
    "A5:C6"
);

$hoja->getStyle("C5:C6")
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        ["Total de tickets", $total],
        ["Tickets abiertos", $abiertos],
        ["Tickets cerrados", $cerrados],
        ["% cerrados", $porcentajeCerrados]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E8"
);

$hoja->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");

agregarGraficaColumnas(
    $hoja,
    "Tickets por Estado",
    "'Tickets por estado'!" . '$A$5:$A$6',
    "'Tickets por estado'!" . '$B$5:$B$6'
);


/*
|--------------------------------------------------------------------------
| 2. TICKETS POR ÃƒÂREA
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets por ÃƒÂrea");

configurarHoja($hoja);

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

$datos = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$totalArea = 0;
$areaMayor = "Sin datos";
$areaMayorCantidad = 0;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TotalTickets"];

    $totalArea += $cantidad;

    if ($cantidad > $areaMayorCantidad) {
        $areaMayorCantidad = $cantidad;
        $areaMayor = $fila["Area"];
    }
}

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tickets por ÃƒÂrea"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "DistribuciÃƒÂ³n de tickets segÃƒÂºn el ÃƒÂ¡rea solicitante"
);

$hoja->fromArray(
    [
        ["ÃƒÂrea", "Cantidad de Tickets", "Porcentaje"]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:C4"
);

$filaExcel = 5;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TotalTickets"];

    $porcentaje = $totalArea > 0
        ? $cantidad / $totalArea
        : 0;

    $hoja->setCellValue(
        "A" . $filaExcel,
        $fila["Area"]
    );

    $hoja->setCellValue(
        "B" . $filaExcel,
        $cantidad
    );

    $hoja->setCellValue(
        "C" . $filaExcel,
        $porcentaje
    );

    $filaExcel++;
}

$ultimaFila = max(
    5,
    $filaExcel - 1
);

estiloTabla(
    $hoja,
    "A5:C" . $ultimaFila
);

$hoja->getStyle(
    "C5:C" . $ultimaFila
)
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$porcentajeMayor = $totalArea > 0
    ? $areaMayorCantidad / $totalArea
    : 0;

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        ["Total de tickets", $totalArea],
        ["ÃƒÂrea con mÃƒÂ¡s tickets", $areaMayor],
        ["Tickets del ÃƒÂ¡rea principal", $areaMayorCantidad],
        ["% del ÃƒÂ¡rea principal", $porcentajeMayor]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E8"
);

$hoja->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$rangoCategorias =
    "'Tickets por ÃƒÂrea'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por ÃƒÂrea'!" .
    '$B$5:$B$' .
    $ultimaFila;

agregarGraficaBarras(
    $hoja,
    "Tickets por ÃƒÂrea",
    $rangoCategorias,
    $rangoValores,
    "'Tickets por ÃƒÂrea'!" . '$B$4'
);


/*
|--------------------------------------------------------------------------
| 3. TICKETS POR PROBLEMA
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets por problema");

configurarHoja($hoja);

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

$datos = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$totalProblemas = 0;
$problemaMayor = "Sin datos";
$problemaMayorCantidad = 0;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TotalTickets"];

    $totalProblemas += $cantidad;

    if ($cantidad > $problemaMayorCantidad) {
        $problemaMayorCantidad = $cantidad;
        $problemaMayor = $fila["Problema"];
    }
}

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tickets por Problema"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "DistribuciÃƒÂ³n de tickets segÃƒÂºn el problema registrado"
);

$hoja->fromArray(
    [
        ["Problema", "Cantidad de Tickets", "Porcentaje"]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:C4"
);

$filaExcel = 5;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TotalTickets"];

    $porcentaje = $totalProblemas > 0
        ? $cantidad / $totalProblemas
        : 0;

    $hoja->setCellValue(
        "A" . $filaExcel,
        $fila["Problema"]
    );

    $hoja->setCellValue(
        "B" . $filaExcel,
        $cantidad
    );

    $hoja->setCellValue(
        "C" . $filaExcel,
        $porcentaje
    );

    $filaExcel++;
}

$ultimaFila = max(
    5,
    $filaExcel - 1
);

estiloTabla(
    $hoja,
    "A5:C" . $ultimaFila
);

$hoja->getStyle(
    "C5:C" . $ultimaFila
)
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$porcentajeMayor = $totalProblemas > 0
    ? $problemaMayorCantidad / $totalProblemas
    : 0;

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        ["Total de tickets", $totalProblemas],
        ["Problema mÃƒÂ¡s recurrente", $problemaMayor],
        ["Tickets del problema principal", $problemaMayorCantidad],
        ["% del problema principal", $porcentajeMayor]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E8"
);

$hoja->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$rangoCategorias =
    "'Tickets por problema'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por problema'!" .
    '$B$5:$B$' .
    $ultimaFila;

agregarGraficaBarras(
    $hoja,
    "Tickets por Problema",
    $rangoCategorias,
    $rangoValores,
    "'Tickets por problema'!" . '$B$4'
);


/*
|--------------------------------------------------------------------------
| 4. TICKETS CERRADOS POR INGENIERO
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets por ingeniero");

configurarHoja($hoja);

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

$datos = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$totalCerrados = 0;
$ingenieroMayor = "Sin datos";
$ingenieroMayorCantidad = 0;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TicketsCerrados"];

    $totalCerrados += $cantidad;

    if ($cantidad > $ingenieroMayorCantidad) {
        $ingenieroMayorCantidad = $cantidad;
        $ingenieroMayor = $fila["Ingeniero"];
    }
}

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tickets Cerrados por Ingeniero"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "Cantidad de tickets cerrados por cada ingeniero del sistema"
);

$hoja->fromArray(
    [
        ["Ingeniero", "Tickets Cerrados", "Porcentaje"]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:C4"
);

$filaExcel = 5;

foreach ($datos as $fila) {

    $cantidad = (int) $fila["TicketsCerrados"];

    $porcentaje = $totalCerrados > 0
        ? $cantidad / $totalCerrados
        : 0;

    $hoja->setCellValue(
        "A" . $filaExcel,
        $fila["Ingeniero"]
    );

    $hoja->setCellValue(
        "B" . $filaExcel,
        $cantidad
    );

    $hoja->setCellValue(
        "C" . $filaExcel,
        $porcentaje
    );

    $filaExcel++;
}

$ultimaFila = max(
    5,
    $filaExcel - 1
);

estiloTabla(
    $hoja,
    "A5:C" . $ultimaFila
);

$hoja->getStyle(
    "C5:C" . $ultimaFila
)
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$porcentajeMayor = $totalCerrados > 0
    ? $ingenieroMayorCantidad / $totalCerrados
    : 0;

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        ["Total de tickets cerrados", $totalCerrados],
        ["Ingeniero con mÃƒÂ¡s tickets", $ingenieroMayor],
        ["Tickets del ingeniero principal", $ingenieroMayorCantidad],
        ["% del ingeniero principal", $porcentajeMayor]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E8"
);

$hoja->getStyle("E8")
    ->getNumberFormat()
    ->setFormatCode("0.00%");

$rangoCategorias =
    "'Tickets por ingeniero'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por ingeniero'!" .
    '$B$5:$B$' .
    $ultimaFila;

agregarGraficaBarras(
    $hoja,
    "Tickets Cerrados por Ingeniero",
    $rangoCategorias,
    $rangoValores,
    "'Tickets por ingeniero'!" . '$B$4'
);


/*
|--------------------------------------------------------------------------
| 5. TICKETS RECIBIDOS POR MES
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets por mes");

configurarHoja($hoja);

$inicio = new DateTime("first day of this month");

$inicio->modify("-11 months");

$fin = new DateTime(
    "first day of next month"
);

$inicioSql = $inicio->format(
    "Y-m-d H:i:s"
);

$finSql = $fin->format(
    "Y-m-d H:i:s"
);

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

    ORDER BY Mes ASC
";

$stmt = $conexion->prepare($sql);

$stmt->execute([
    ":inicio" => $inicioSql,
    ":fin" => $finSql
]);

$datosMes = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);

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

$porMes = [];

foreach ($datosMes as $fila) {

    $porMes[$fila["Mes"]] =
        (int) $fila["Total"];
}

$datosFinales = [];

$totalPeriodo = 0;

$mesMayor = "Sin datos";

$mesMayorCantidad = 0;

$cursor = clone $inicio;

while ($cursor < $fin) {

    $clave = $cursor->format("Y-m");

    $cantidad =
        $porMes[$clave] ?? 0;

    $mesNumero =
        (int) $cursor->format("n");

    $anio =
        $cursor->format("Y");

    $etiqueta =
        $meses[$mesNumero] .
        " " .
        $anio;

    $datosFinales[] = [
        $etiqueta,
        $cantidad
    ];

    $totalPeriodo += $cantidad;

    if ($cantidad > $mesMayorCantidad) {

        $mesMayorCantidad =
            $cantidad;

        $mesMayor =
            $etiqueta;
    }

    $cursor->modify("+1 month");
}

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tickets Recibidos por Mes"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "Cantidad de tickets recibidos durante los ÃƒÂºltimos 12 meses"
);

$hoja->fromArray(
    [
        ["Mes", "Tickets Recibidos"]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:B4"
);

$filaExcel = 5;

foreach ($datosFinales as $fila) {

    $hoja->setCellValue(
        "A" . $filaExcel,
        $fila[0]
    );

    $hoja->setCellValue(
        "B" . $filaExcel,
        $fila[1]
    );

    $filaExcel++;
}

$ultimaFila = max(
    5,
    $filaExcel - 1
);

estiloTabla(
    $hoja,
    "A5:B" . $ultimaFila
);

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        ["Total de tickets", $totalPeriodo],
        ["Mes con mÃƒÂ¡s tickets", $mesMayor],
        ["Tickets del mes principal", $mesMayorCantidad]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E7"
);

$rangoCategorias =
    "'Tickets por mes'!" .
    '$A$5:$A$' .
    $ultimaFila;

$rangoValores =
    "'Tickets por mes'!" .
    '$B$5:$B$' .
    $ultimaFila;

agregarGraficaColumnas(
    $hoja,
    "Tickets Recibidos por Mes",
    $rangoCategorias,
    $rangoValores
);


/*
|--------------------------------------------------------------------------
| 6. TIEMPOS PROMEDIO
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tiempos promedio");

configurarHoja($hoja);

/*
|--------------------------------------------------------------------------
| CORRECCIÃƒâ€œN T-06
| Convertir los valores TIME a segundos antes de calcular AVG().
|--------------------------------------------------------------------------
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

$resultado =
    $conexion->query($sql)
    ->fetch(PDO::FETCH_ASSOC);

$promedioRespuesta =
    $resultado["PromedioRespuesta"] !== null
        ? (float) $resultado["PromedioRespuesta"]
        : 0;

$promedioSolucion =
    $resultado["PromedioSolucion"] !== null
        ? (float) $resultado["PromedioSolucion"]
        : 0;

$registrosRespuesta =
    (int) $resultado["RegistrosRespuesta"];

$registrosSolucion =
    (int) $resultado["RegistrosSolucion"];

colocarTitulo(
    $hoja,
    "A1:E1",
    "Tiempo Promedio de Respuesta y SoluciÃƒÂ³n"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "ComparaciÃƒÂ³n de los tiempos promedio registrados en la base de datos"
);

$hoja->fromArray(
    [
        [
            "Tipo de tiempo",
            "Promedio (segundos)",
            "Promedio formateado"
        ]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:C4"
);

$hoja->fromArray(
    [
        [
            "Respuesta",
            $promedioRespuesta,
            convertirTiempo(
                $promedioRespuesta
            )
        ],
        [
            "SoluciÃƒÂ³n",
            $promedioSolucion,
            convertirTiempo(
                $promedioSolucion
            )
        ]
    ],
    null,
    "A5"
);

estiloTabla(
    $hoja,
    "A5:C6"
);

$hoja->getStyle("B5:B6")
    ->getNumberFormat()
    ->setFormatCode("0.00");

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        [
            "Registros de respuesta",
            $registrosRespuesta
        ],
        [
            "Registros de soluciÃƒÂ³n",
            $registrosSolucion
        ],
        [
            "Promedio respuesta",
            convertirTiempo(
                $promedioRespuesta
            )
        ],
        [
            "Promedio soluciÃƒÂ³n",
            convertirTiempo(
                $promedioSolucion
            )
        ]
    ],
    null,
    "D4"
);

estiloResumenEncabezado(
    $hoja,
    "D4:E4"
);

estiloResumen(
    $hoja,
    "D5:E8"
);

agregarGraficaColumnas(
    $hoja,
    "Tiempo Promedio de Respuesta y SoluciÃƒÂ³n",
    "'Tiempos promedio'!" . '$A$5:$A$6',
    "'Tiempos promedio'!" . '$B$5:$B$6'
);


/*
|--------------------------------------------------------------------------
| 7. TICKETS POR ESTADO Y MES
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("Tickets estado mes");

configurarHoja($hoja);

$inicio = new DateTime(
    "first day of this month"
);

$inicio->modify("-11 months");

$fin = new DateTime(
    "first day of next month"
);

$inicioSql =
    $inicio->format(
        "Y-m-d H:i:s"
    );

$finSql =
    $fin->format(
        "Y-m-d H:i:s"
    );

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
    ":inicio" => $inicioSql,
    ":fin" => $finSql
]);

$datosEstadoMes =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

$datosPorMes = [];

foreach ($datosEstadoMes as $fila) {

    $clave =
        $fila["Anio"] .
        "-" .
        str_pad(
            $fila["Mes"],
            2,
            "0",
            STR_PAD_LEFT
        );

    $datosPorMes[$clave] = [
        "Abiertos" =>
            (int) $fila["Abiertos"],

        "EnAtencion" =>
            (int) $fila["EnAtencion"],

        "Cerrados" =>
            (int) $fila["Cerrados"]
    ];
}

$datosFinales = [];

$totalAbiertos = 0;
$totalAtencion = 0;
$totalCerrados = 0;

$cursor = clone $inicio;

while ($cursor < $fin) {

    $clave =
        $cursor->format("Y-m");

    $mesNumero =
        (int) $cursor->format("n");

    $anio =
        $cursor->format("Y");

    $abiertosMes =
        $datosPorMes[$clave]["Abiertos"]
        ?? 0;

    $atencionMes =
        $datosPorMes[$clave]["EnAtencion"]
        ?? 0;

    $cerradosMes =
        $datosPorMes[$clave]["Cerrados"]
        ?? 0;

    $etiqueta =
        $meses[$mesNumero] .
        " " .
        $anio;

    $datosFinales[] = [
        $etiqueta,
        $abiertosMes,
        $atencionMes,
        $cerradosMes
    ];

    $totalAbiertos +=
        $abiertosMes;

    $totalAtencion +=
        $atencionMes;

    $totalCerrados +=
        $cerradosMes;

    $cursor->modify("+1 month");
}

$totalEstadoMes =
    $totalAbiertos +
    $totalAtencion +
    $totalCerrados;

colocarTitulo(
    $hoja,
    "A1:D1",
    "Tickets por Estado y Mes"
);

colocarSubtitulo(
    $hoja,
    "A2:D2",
    "DistribuciÃƒÂ³n mensual de tickets segÃƒÂºn su estado durante los ÃƒÂºltimos 12 meses"
);

$hoja->fromArray(
    [
        [
            "Mes",
            "Abiertos",
            "En atenciÃƒÂ³n",
            "Cerrados"
        ]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:D4"
);

$filaExcel = 5;

foreach ($datosFinales as $fila) {

    $hoja->fromArray(
        [$fila],
        null,
        "A" . $filaExcel
    );

    $filaExcel++;
}

$ultimaFila = max(
    5,
    $filaExcel - 1
);

estiloTabla(
    $hoja,
    "A5:D" . $ultimaFila
);

$hoja->fromArray(
    [
        ["Resumen", "Valor"],
        [
            "Total de tickets",
            $totalEstadoMes
        ],
        [
            "Total abiertos",
            $totalAbiertos
        ],
        [
            "Total en atenciÃƒÂ³n",
            $totalAtencion
        ],
        [
            "Total cerrados",
            $totalCerrados
        ]
    ],
    null,
    "F4"
);

estiloResumenEncabezado(
    $hoja,
    "F4:G4"
);

estiloResumen(
    $hoja,
    "F5:G8"
);


/*
|--------------------------------------------------------------------------
| GRÃƒÂFICA APILADA ESTADO / MES
|--------------------------------------------------------------------------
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

$categorias = [
    new DataSeriesValues(
        "String",
        $rangoCategorias,
        null,
        count($datosFinales)
    )
];

$valoresAbiertos = [
    new DataSeriesValues(
        "Number",
        $rangoAbiertos,
        null,
        count($datosFinales)
    )
];

$valoresAtencion = [
    new DataSeriesValues(
        "Number",
        $rangoAtencion,
        null,
        count($datosFinales)
    )
];

$valoresCerrados = [
    new DataSeriesValues(
        "Number",
        $rangoCerrados,
        null,
        count($datosFinales)
    )
];

$series = new DataSeries(
    DataSeries::TYPE_BARCHART,
    DataSeries::GROUPING_STACKED,
    [0, 1, 2],
    [
        new DataSeriesValues(
            "String",
            "'Tickets estado mes'!" . '$B$4',
            null,
            1
        ),
        new DataSeriesValues(
            "String",
            "'Tickets estado mes'!" . '$C$4',
            null,
            1
        ),
        new DataSeriesValues(
            "String",
            "'Tickets estado mes'!" . '$D$4',
            null,
            1
        )
    ],
    $categorias,
    array_merge(
        $valoresAbiertos,
        $valoresAtencion,
        $valoresCerrados
    )
);

$series->setPlotDirection(
    DataSeries::DIRECTION_COL
);

$plotArea = new PlotArea(
    null,
    [$series]
);

$legend = new Legend(
    Legend::POSITION_BOTTOM,
    null,
    false
);

$chart = new Chart(
    "graficaEstadoMes",
    new Title(
        "Tickets por Estado y Mes"
    ),
    $legend,
    $plotArea
);

$chart->setTopLeftPosition("I4");

$chart->setBottomRightPosition(
    "Q25"
);

$hoja->addChart($chart);
/*
|--------------------------------------------------------------------------
| 8. SATISFACCIÃƒâ€œN POR ÃƒÂREA
|--------------------------------------------------------------------------
*/

$hoja = $spreadsheet->createSheet();

$hoja->setTitle("SatisfacciÃƒÂ³n por ÃƒÂrea");

configurarHoja($hoja);


/*
|--------------------------------------------------------------------------
| OBTENER DATOS DE SATISFACCIÃƒâ€œN
|--------------------------------------------------------------------------
| Se utiliza la misma consulta de
| exportar_grafica_satisfaccion.php
|--------------------------------------------------------------------------
*/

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

$datosSatisfaccion =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| TOTALES GENERALES
|--------------------------------------------------------------------------
*/

$totalSolicitudes = 0;
$totalCerrados = 0;

foreach ($datosSatisfaccion as $dato) {

    $totalSolicitudes +=
        (int) $dato["TotalTickets"];

    $totalCerrados +=
        (int) $dato["TicketsCerrados"];
}


/*
|--------------------------------------------------------------------------
| TÃƒÂTULO
|--------------------------------------------------------------------------
*/

colocarTitulo(
    $hoja,
    "A1:E1",
    "SatisfacciÃƒÂ³n por ÃƒÂrea"
);

colocarSubtitulo(
    $hoja,
    "A2:E2",
    "Porcentaje de tickets cerrados respecto al total de solicitudes realizadas por cada ÃƒÂ¡rea."
);


/*
|--------------------------------------------------------------------------
| ENCABEZADOS
|--------------------------------------------------------------------------
*/

$hoja->fromArray(
    [
        [
            "ÃƒÂrea",
            "Cantidad de Tickets",
            "Tickets Cerrados",
            "Porcentaje",
            "Resultado"
        ]
    ],
    null,
    "A4"
);

estiloEncabezado(
    $hoja,
    "A4:E4"
);


/*
|--------------------------------------------------------------------------
| INSERTAR DATOS
|--------------------------------------------------------------------------
*/

$filaExcel = 5;

foreach ($datosSatisfaccion as $dato) {

    $total =
        (int) $dato["TotalTickets"];

    $cerrados =
        (int) $dato["TicketsCerrados"];


    /*
    |--------------------------------------------------------------------------
    | PORCENTAJE
    |--------------------------------------------------------------------------
    */

    if ($total > 0) {

        $porcentaje =
            ($cerrados / $total) * 100;

    } else {

        $porcentaje = 0;
    }

    $porcentaje =
        round($porcentaje, 1);


    /*
    |--------------------------------------------------------------------------
    | CLASIFICACIÃƒâ€œN
    |--------------------------------------------------------------------------
    */

    if ($porcentaje > 80) {

        $resultado = "Excelente";

    } elseif ($porcentaje > 60) {

        $resultado = "Bueno";

    } else {

        $resultado = "Malo";
    }


    /*
    |--------------------------------------------------------------------------
    | DATOS
    |--------------------------------------------------------------------------
    */

    $hoja->setCellValue(
        "A" . $filaExcel,
        $dato["Area"]
    );

    $hoja->setCellValue(
        "B" . $filaExcel,
        $total
    );

    $hoja->setCellValue(
        "C" . $filaExcel,
        $cerrados
    );

    $hoja->setCellValue(
        "D" . $filaExcel,
        $porcentaje / 100
    );

    $hoja->setCellValue(
        "E" . $filaExcel,
        $resultado
    );


    /*
    |--------------------------------------------------------------------------
    | ESTILO DE FILA
    |--------------------------------------------------------------------------
    */

    estiloTabla(
        $hoja,
        "A{$filaExcel}:E{$filaExcel}"
    );


    /*
    |--------------------------------------------------------------------------
    | CENTRAR DATOS
    |--------------------------------------------------------------------------
    */

    $hoja
        ->getStyle("B{$filaExcel}:E{$filaExcel}")
        ->getAlignment()
        ->setHorizontal(
            Alignment::HORIZONTAL_CENTER
        );


    /*
    |--------------------------------------------------------------------------
    | FORMATO DE PORCENTAJE
    |--------------------------------------------------------------------------
    */

    $hoja
        ->getStyle("D{$filaExcel}")
        ->getNumberFormat()
        ->setFormatCode("0.0%");


    /*
    |--------------------------------------------------------------------------
    | COLOR DEL RESULTADO
    |--------------------------------------------------------------------------
    */

    if ($resultado === "Excelente") {

        $hoja
            ->getStyle("E{$filaExcel}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => "16743B"
                    ]
                ],
                "fill" => [
                    "fillType" =>
                        Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => "DDF6E8"
                    ]
                ]
            ]);

    } elseif ($resultado === "Bueno") {

        $hoja
            ->getStyle("E{$filaExcel}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => $azulOscuro
                    ]
                ],
                "fill" => [
                    "fillType" =>
                        Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => $azulClaro
                    ]
                ]
            ]);

    } else {

        $hoja
            ->getStyle("E{$filaExcel}")
            ->applyFromArray([
                "font" => [
                    "bold" => true,
                    "color" => [
                        "rgb" => "B42318"
                    ]
                ],
                "fill" => [
                    "fillType" =>
                        Fill::FILL_SOLID,
                    "startColor" => [
                        "rgb" => "FDE8E8"
                    ]
                ]
            ]);
    }

    $filaExcel++;
}


/*
|--------------------------------------------------------------------------
| ÃƒÅ¡LTIMA FILA
|--------------------------------------------------------------------------
*/

$ultimaFilaSatisfaccion =
    max(5, $filaExcel - 1);


/*
|--------------------------------------------------------------------------
| SATISFACCIÃƒâ€œN GENERAL
|--------------------------------------------------------------------------
*/

if ($totalSolicitudes > 0) {

    $porcentajeGeneral =
        ($totalCerrados / $totalSolicitudes);

} else {

    $porcentajeGeneral = 0;
}


/*
|--------------------------------------------------------------------------
| RESULTADO GENERAL
|--------------------------------------------------------------------------
*/

if ($porcentajeGeneral > 0.80) {

    $resultadoGeneral = "Excelente";

} elseif ($porcentajeGeneral > 0.60) {

    $resultadoGeneral = "Bueno";

} else {

    $resultadoGeneral = "Malo";
}


/*
|--------------------------------------------------------------------------
| RESUMEN
|--------------------------------------------------------------------------
*/

$hoja->fromArray(
    [
        ["Resumen", "Valor"],

        [
            "Total de solicitudes",
            $totalSolicitudes
        ],

        [
            "Tickets cerrados",
            $totalCerrados
        ],

        [
            "SatisfacciÃƒÂ³n general",
            $porcentajeGeneral
        ],

        [
            "Resultado",
            $resultadoGeneral
        ]
    ],
    null,
    "G4"
);

estiloResumenEncabezado(
    $hoja,
    "G4:H4"
);

estiloResumen(
    $hoja,
    "G5:H8"
);

$hoja
    ->getStyle("H7")
    ->getNumberFormat()
    ->setFormatCode("0.0%");

$hoja
    ->getStyle("H5:H8")
    ->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    );


/*
|--------------------------------------------------------------------------
| COLOR DEL RESULTADO GENERAL
|--------------------------------------------------------------------------
*/

if ($resultadoGeneral === "Excelente") {

    $hoja
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => "16743B"
                ]
            ],
            "fill" => [
                "fillType" =>
                    Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => "DDF6E8"
                ]
            ]
        ]);

} elseif ($resultadoGeneral === "Bueno") {

    $hoja
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => $azulOscuro
                ]
            ],
            "fill" => [
                "fillType" =>
                    Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => $azulClaro
                ]
            ]
        ]);

} else {

    $hoja
        ->getStyle("H8")
        ->applyFromArray([
            "font" => [
                "bold" => true,
                "color" => [
                    "rgb" => "B42318"
                ]
            ],
            "fill" => [
                "fillType" =>
                    Fill::FILL_SOLID,
                "startColor" => [
                    "rgb" => "FDE8E8"
                ]
            ]
        ]);
}


/*
|--------------------------------------------------------------------------
| ANCHOS DE COLUMNAS
|--------------------------------------------------------------------------
*/

$hoja
    ->getColumnDimension("A")
    ->setWidth(25);

$hoja
    ->getColumnDimension("B")
    ->setWidth(20);

$hoja
    ->getColumnDimension("C")
    ->setWidth(18);

$hoja
    ->getColumnDimension("D")
    ->setWidth(15);

$hoja
    ->getColumnDimension("E")
    ->setWidth(16);

$hoja
    ->getColumnDimension("F")
    ->setWidth(4);

$hoja
    ->getColumnDimension("G")
    ->setWidth(23);

$hoja
    ->getColumnDimension("H")
    ->setWidth(18);


/*
|--------------------------------------------------------------------------
| GRÃƒÂFICA DE SATISFACCIÃƒâ€œN POR ÃƒÂREA
|--------------------------------------------------------------------------
*/

$categoriasSatisfaccion = [
    new DataSeriesValues(
        "String",
        "'SatisfacciÃƒÂ³n por ÃƒÂrea'!" .
        '$A$5:$A$' .
        $ultimaFilaSatisfaccion,
        null,
        count($datosSatisfaccion)
    )
];

$valoresSatisfaccion = [
    new DataSeriesValues(
        "Number",
        "'SatisfacciÃƒÂ³n por ÃƒÂrea'!" .
        '$D$5:$D$' .
        $ultimaFilaSatisfaccion,
        null,
        count($datosSatisfaccion)
    )
];


$dataSeriesSatisfaccion = new DataSeries(

    DataSeries::TYPE_BARCHART,

    DataSeries::GROUPING_CLUSTERED,

    [0],

    [],

    $categoriasSatisfaccion,

    $valoresSatisfaccion

);

$dataSeriesSatisfaccion
    ->setPlotDirection(
        DataSeries::DIRECTION_COL
    );


$plotAreaSatisfaccion =
    new PlotArea(
        null,
        [
            $dataSeriesSatisfaccion
        ]
    );


$legendSatisfaccion =
    new Legend(
        Legend::POSITION_BOTTOM,
        null,
        false
    );


$chartSatisfaccion =
    new Chart(
        "graficaSatisfaccion",
        new Title(
            "SatisfacciÃƒÂ³n por ÃƒÂrea"
        ),
        $legendSatisfaccion,
        $plotAreaSatisfaccion
    );


$chartSatisfaccion
    ->setTopLeftPosition("J3");

$chartSatisfaccion
    ->setBottomRightPosition("Q20");


$hoja->addChart(
    $chartSatisfaccion
);


/*
|--------------------------------------------------------------------------
| FORMATO FINAL DE TODAS LAS HOJAS
|--------------------------------------------------------------------------
*/

foreach (
    $spreadsheet->getWorksheetIterator()
    as $hoja
) {

    $hoja->setSelectedCell("A1");

    $hoja->getStyle("B4:E100")
        ->getAlignment()
        ->setHorizontal(
            Alignment::HORIZONTAL_CENTER
        );

    $hoja->getStyle("A1:Q100")
        ->getAlignment()
        ->setVertical(
            Alignment::VERTICAL_CENTER
        );

    $hoja->getStyle("A4:G100")
        ->getAlignment()
        ->setWrapText(true);
}


/*
|--------------------------------------------------------------------------
| SELECCIONAR PRIMERA HOJA
|--------------------------------------------------------------------------
*/

$spreadsheet->setActiveSheetIndex(0);

$spreadsheet
    ->getActiveSheet()
    ->setSelectedCell("A1");


/*
|--------------------------------------------------------------------------
| LIMPIAR CUALQUIER SALIDA ANTES DEL EXCEL
|--------------------------------------------------------------------------
*/

while (ob_get_level() > 0) {
    ob_end_clean();
}


/*
|--------------------------------------------------------------------------
| ENCABEZADOS DE DESCARGA
|--------------------------------------------------------------------------
*/

$nombreArchivo =
    "Todas_las_Graficas_KPI_" .
    date("Y-m-d_H-i-s") .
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

header(
    "Expires: 0"
);

header(
    "Pragma: public"
);


/*
|--------------------------------------------------------------------------
| GENERAR EXCEL
|--------------------------------------------------------------------------
*/

$writer = new Xlsx(
    $spreadsheet
);

$writer->setIncludeCharts(true);

$writer->save(
    "php://output"
);

exit;
?>
