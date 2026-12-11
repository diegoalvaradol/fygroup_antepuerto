<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/includes.php';

$outerPort = new outerPort();
$periods = get::arraySeasons();

$selectedIndex = $_POST['seasons'] ?? '';

/* Mostrar todas las temporadas */
if ($selectedIndex === 'all') {

    echo $outerPort->seasonsReportAll();

    // Reporte semanal de todas las temporadas
    echo $outerPort->trucksPerWeekAll();

    exit;
}

/* Validar temporada */
if (
    !ctype_digit((string) $selectedIndex) ||
    !isset($periods[(int) $selectedIndex])
) {
    http_response_code(422);
    exit('Temporada inválida.');
}

$selectedPeriod = $periods[(int) $selectedIndex];

$season = $selectedPeriod['season'];
$start = $selectedPeriod['start'];
$end = $selectedPeriod['end'];
$label = $selectedPeriod['label'];

/* Reporte de temporada */
echo $outerPort->seasonsReport(
    $start,
    $end,
    $season,
    $label
);

/* Reporte semanal de temporada */
echo $outerPort->trucksPerWeek(
    $start,
    $end,
    $season
);
