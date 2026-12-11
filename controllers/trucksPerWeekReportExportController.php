
<?php
// Mostrar errores PHP (desarrollo)
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/includes.php';

$outerPort = new outerPort();
$periods = get::arraySeasons();

$selectedIndex = $_GET['seasons'] ?? '';

/* Exportar todas las temporadas */
if ($selectedIndex === 'all') {
    $outerPort->trucksPerWeekExcelAll();
    exit;
}

/* Validar temporada */
if (!ctype_digit((string) $selectedIndex) || !isset($periods[(int) $selectedIndex])) {
    http_response_code(422);
    exit('Temporada inválida.');
}

/* Obtener información de temporada */
$selectedPeriod = $periods[(int) $selectedIndex];

$season = $selectedPeriod['season'];
$start = $selectedPeriod['start'];
$end = $selectedPeriod['end'];
$label = $selectedPeriod['label'];

/* Exportar camiones por semana */
$outerPort->trucksPerWeekExcel($start, $end, $season);

exit;
