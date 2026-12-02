<?php

$url = "https://script.google.com/macros/s/AKfycbzJFPRUnWYzVq2UIrfyUfqrGBM1hRzhFa3O_dYJ48dvto-BicYijHa7sTuNvunafQdO/exec";

$respuesta = file_get_contents($url);


if ($respuesta === false) {
    die("Error: no se pudo obtener la información de Google Sheets.");
}


$datos = json_decode($respuesta, true);


if ($datos === null) {
    die("Error: la respuesta no tiene un formato JSON válido.");
}

echo "<h2>Información recibida desde Google Sheets</h2>";

echo "<pre>";
print_r($datos);
echo "</pre>";

?>