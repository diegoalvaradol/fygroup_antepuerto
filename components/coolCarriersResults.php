<?php

declare(strict_types=1);

/**
 * Escape HTML.
 */
$h = static function ($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

/**
 * Datos principales.
 */
$voyages = $voyages ?? [];
$parameters = $parameters ?? [];
$dateFrom = $parameters['DateFrom'] ?? '';
$dateTo = $parameters['DateTo'] ?? '';
$portCode = $parameters['PortOfLoadingCode'] ?? 'CLCQQ';
$portNames = ['CLCQQ' => 'Coquimbo',];
$portName = $portNames[$portCode] ?? $portCode;

/**
 * Campos de información de los puertos.
 */
$portFields = [
    'terminal' => 'TERMINAL',
    'berth' => 'BERTH',
    'sail' => 'SAIL',
    'arrival' => 'ARRIVAL',
    'documentaryCutoff' => 'DOCUMENTAL CUTOFF',
    'stacking' => 'STACKING',
];

/**
 * Validar si un valor debe mostrarse.
 */
$hasValue = static function ($value): bool {
    $value = trim((string) ($value ?? ''));

    return $value !== '' && stripos($value, 'No data found') === false;
};
?>

<!-- =====================================================
     ENCABEZADO DE IMPRESIÓN
====================================================== -->
<div class="cc-print-header">
    <div class="cc-print-logo">
        <img src="../logos/logo-cool-carriers.png"alt="Cool Carriers">
    </div>

    <div class="cc-print-info">
        <h2>Itinerarios Marítimos</h2>

        <div class="cc-print-metadata">
            <p>
                <strong>Periodo consultado:</strong>
                <?= $h($dateFrom); ?>
                al
                <?= $h($dateTo); ?>
            </p>

            <p>
                <strong>Puerto seleccionado:</strong>
                <?= $h($portName); ?>
                (<?= $h($portCode); ?>)
            </p>

            <p>
                <strong>Proveedor:</strong>
                Cool Carriers
            </p>
        </div>
    </div>
</div>

<!-- =====================================================
     ENCABEZADO DE RESULTADOS
====================================================== -->
<div class="cc-results-header no-print">
    <h6 class="font-weight-bold text-primary mb-0">
        <i class="fas fa-ship mr-1"></i>
        Itinerarios Cool Carriers
    </h6>

    <div class="cc-results-actions">
        <span class="badge badge-primary">
            <?= count($voyages); ?> itinerarios
        </span>

        <button type="button" id="btnPrintCoolCarriers" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-print mr-1"></i>Imprimir
        </button>
    </div>
</div>

<!-- =====================================================
     RESULTADOS
====================================================== -->
<?php if (empty($voyages)): ?>
    <div class="alert alert-info mb-0">
        No se encontraron itinerarios para el rango seleccionado.
    </div>
<?php else: ?>
    <div class="cc-results-container">
        <?php foreach ($voyages as $voyage): ?>
            <section class="cc-itinerary">
                <!-- Trade -->
                <div class="cc-itinerary-heading">
                    <span class="cc-trade-label">
                        <?= $h($voyage['trade'] ?? ''); ?>
                    </span>
                </div>

                <!-- Contenedor de tarjetas -->
                <div class="cc-itinerary-container">
                    <!-- =================================
                         TARJETA DE NAVE
                    ================================== -->
                    <article class="cc-card cc-card-week">
                        <div class="cc-card-header">
                            <span>
                                WEEK:
                                <?= $h($voyage['week'] ?? ''); ?>
                            </span>

                            <span>
                                <i class="fas fa-book"></i>
                                <?= $h($voyage['bookings'] ?? ''); ?>
                                Bookings
                            </span>
                        </div>

                        <div class="cc-card-body">
                            <div class="cc-vessel">
                                <?= $h($voyage['vessel'] ?? ''); ?>
                            </div>

                            <div class="cc-carrier">
                                CARRIER:
                                <?= $h($voyage['carrier'] ?? ''); ?>
                            </div>

                            <div class="cc-cutoff">
                                <strong>BOOKING CUTOFF:</strong>

                                <span>
                                    <?= $h($voyage['cutoff'] ?? ''); ?>
                                </span>
                            </div>
                        </div>
                    </article>

                    <!-- =================================
                         TARJETAS DE PUERTOS
                    ================================== -->
                    <?php foreach (($voyage['ports'] ?? []) as $port): ?>
                        <article class="cc-card cc-card-port">
                            <div class="cc-card-header">
                                <span>
                                    <i class="fas fa-anchor"></i>
                                    <?= $h($port['name'] ?? ''); ?>
                                </span>
                            </div>

                            <div class="cc-card-body">
                                <?php foreach ($portFields as $field => $label): ?>
                                    <?php
                                    $value = $port[$field] ?? '';

                                    if (!$hasValue($value)) {
                                        continue;
                                    }
                                    ?>

                                    <div class="cc-port-detail">
                                        <strong>
                                            <?= $h($label); ?>:
                                        </strong>

                                        <span>
                                            <?= $h($value); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
