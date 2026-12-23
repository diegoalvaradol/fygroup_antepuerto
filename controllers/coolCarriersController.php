<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/includes.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);

        throw new RuntimeException('Método no permitido.');
    }

    /*
     * Validar enlace seguro
     */
    $module = $_POST['pag'] ?? '';
    $time = filter_var($_POST['t'] ?? null, FILTER_VALIDATE_INT);
    $ttl = filter_var($_POST['ttl'] ?? null, FILTER_VALIDATE_INT);
    $sig = $_POST['sig'] ?? '';

    if ($time === false || $time === null || $ttl === false || $ttl === null || !validateSecureLink($module, $time, $ttl, $sig)) {
        http_response_code(403);

        echo json_encode([
            'success' => false,
            'message' => 'Acceso inválido o expirado.',
        ]);

        exit;
    }

    /*
     * Recibir filtros
     */
    $dateFrom = trim($_POST['DateFrom'] ?? '');
    $dateTo = trim($_POST['DateTo'] ?? '');

    if ($dateFrom === '' || $dateTo === '') {
        http_response_code(422);

        throw new RuntimeException('Debes seleccionar ambas fechas.');
    }

    /*
     * Validar fechas
     */
    $from = DateTime::createFromFormat('!d-m-Y', $dateFrom);
    $to = DateTime::createFromFormat('!d-m-Y', $dateTo);

    if (!$from || !$to || $from->format('d-m-Y') !== $dateFrom || $to->format('d-m-Y') !== $dateTo) {
        http_response_code(422);

        throw new RuntimeException('El rango de fechas no es válido.');
    }

    if ($from > $to) {
        http_response_code(422);

        throw new RuntimeException(
            'La fecha inicial no puede ser posterior a la fecha final.'
        );
    }

    /*
     * Parámetros de Cool Carriers
     */
    $filters = [
        'DateFrom' => $dateFrom,
        'DateTo' => $dateTo,
        'PortOfLoadingCode' => $_POST['PortOfLoadingCode'] ?? 'CLCQQ',
        'PortOfLoadingId' => $_POST['PortOfLoadingId'] ?? '1641',
        'PortOfDischargeCode' => '',
        'PortOfDischargeId' => '',
        'VesselId' => '',
        'PrincipalShortName' => '',
        'PrincipalId' => '',
        'page' => '',
        'pdfFileName' => '',
        'pdfVirtualPath' => '',
    ];

    /*
     * Consultar modelo
     */
    $coolCarriers = new CoolCarriers();

    $response = $coolCarriers->getSchedules($filters);

    if (empty($response['success'])) {
        http_response_code(502);

        throw new RuntimeException(
            $response['message'] ?? 'Error al consultar Cool Carriers.'
        );
    }

    /*
     * Preparar datos para componente PHP
     */
    $voyages = $response['voyages'] ?? [];

    $parameters = [
        'DateFrom' => $dateFrom,
        'DateTo' => $dateTo,
        'PortOfLoadingCode' => $filters['PortOfLoadingCode'],
        'PortOfLoadingId' => $filters['PortOfLoadingId'],
    ];

    /*
     * Renderizar componente
     */
    ob_start();

    require __DIR__ . '/../components/coolCarriersResults.php';

    $html = ob_get_clean();

    if ($html === false) {
        throw new RuntimeException('No fue posible generar la vista.');
    }

    /*
     * Respuesta
     */
    echo json_encode([
        'success' => true,
        'http_code' => $response['http_code'],
        'voyages_count' => count($voyages),
        'html' => $html,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    error_log(
        '[CoolCarriersController] ' . $e->getMessage()
    );

    if (http_response_code() < 400) {
        http_response_code(500);
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
