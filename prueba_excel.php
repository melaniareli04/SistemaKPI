<?php

require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();

$hoja = $spreadsheet->getActiveSheet();

$hoja->setCellValue('A1', 'Prueba de PhpSpreadsheet');
$hoja->setCellValue('A2', 'Sistema KPI');
$hoja->setCellValue('A3', 'La exportación funciona correctamente');

$writer = new Xlsx($spreadsheet);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="prueba.xlsx"');
header('Cache-Control: max-age=0');

$writer->save('php://output');

exit;