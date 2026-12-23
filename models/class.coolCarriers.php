<?php

declare(strict_types=1);

class CoolCarriers
{
    private $baseUrl = 'https://scsdoc.coolcarriers.cl/prod/ReportVesselSchedules';
    private $referer = 'https://www.coolcarriers.cl/es/schedules/';
    private $timeout = 45;

    /**
     * Consulta los itinerarios.
     */
    public function getSchedules(array $filters): array
    {
        $dateFrom = $filters['DateFrom'] ?? '';
        $dateTo = $filters['DateTo'] ?? '';

        if (!$this->validDate($dateFrom) || !$this->validDate($dateTo)) {
            return [
                'success' => false,
                'message' => 'El formato de las fechas no es válido.',
            ];
        }

        $params = [
            'DateFrom' => $dateFrom,
            'DateTo' => $dateTo,
            'PortOfLoadingCode' => $filters['PortOfLoadingCode'] ?? 'CLCQQ',
            'PortOfLoadingId' => $filters['PortOfLoadingId'] ?? '1641',
            'PortOfDischargeCode' => $filters['PortOfDischargeCode'] ?? '',
            'PortOfDischargeId' => $filters['PortOfDischargeId'] ?? '',
            'VesselId' => $filters['VesselId'] ?? '',
            'PrincipalShortName' => $filters['PrincipalShortName'] ?? '',
            'PrincipalId' => $filters['PrincipalId'] ?? '',
            'page' => $filters['page'] ?? '',
            'pdfFileName' => $filters['pdfFileName'] ?? '',
            'pdfVirtualPath' => $filters['pdfVirtualPath'] ?? '',
            'SerchOptionView' => '_SearchOptionForm',
        ];

        // Parámetros arrTradesId repetidos.
        $queryString = http_build_query($params);
        $queryString .= '&arrTradesId=3&arrTradesId=4';

        $requestUrl = $this->baseUrl . '/IndexList?' . $queryString;

        $ch = curl_init();

        if ($ch === false) {
            return [
                'success' => false,
                'message' => 'No fue posible iniciar la conexión cURL.',
            ];
        }

        try {
            // Mantener cookies entre solicitudes.
            curl_setopt($ch, CURLOPT_COOKIEFILE, '');

            curl_setopt_array($ch, [
                CURLOPT_URL => $this->baseUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language: es-CL,es;q=0.9,en;q=0.8',
                ],
            ]);

            // Primera solicitud: cargar formulario y obtener cookies.
            $initialResponse = curl_exec($ch);

            if ($initialResponse === false) {
                throw new RuntimeException(
                    'Error al cargar formulario: ' . curl_error($ch)
                );
            }

            // Segunda solicitud: consultar itinerarios.
            curl_setopt_array($ch, [
                CURLOPT_URL => $requestUrl,
                CURLOPT_HTTPGET => true,
                CURLOPT_REFERER => $this->referer,
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'X-Requested-With: XMLHttpRequest',
                ],
            ]);

            $html = curl_exec($ch);

            if ($html === false) {
                throw new RuntimeException(
                    'Error al consultar itinerarios: ' . curl_error($ch)
                );
            }

            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

            if ($httpCode < 200 || $httpCode >= 300) {
                throw new RuntimeException(
                    'Cool Carriers respondió con HTTP ' . $httpCode
                );
            }

            if (trim($html) === '') {
                throw new RuntimeException(
                    'Cool Carriers devolvió una respuesta vacía.'
                );
            }

            // Extraer tablas para conservar la respuesta original.
            $blocks = $this->extractTables($html);

            // Extraer encabezados y tablas respetando el orden HTML.
            $scheduleBlocks = $this->extractScheduleBlocks($html);

            // Normalizar itinerarios incluyendo su Trade.
            $voyages = $this->normalizeVoyages($scheduleBlocks);

            return [
                'success' => true,
                'http_code' => $httpCode,
                'content_type' => $contentType,
                'request_url' => $requestUrl,
                'parameters' => $params + [
                    'arrTradesId' => [3, 4],
                ],
                'data' => [
                    'type' => 'html',
                    'results' => $blocks,
                ],
                'voyages' => $voyages,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } finally {
            curl_close($ch);
        }
    }

    /**
     * Carga HTML en DOMDocument.
     */
    private function loadHtml(string $html): ?DOMDocument
    {
        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');

        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NOWARNING | LIBXML_NOERROR
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $dom : null;
    }

    /**
     * Extrae los bloques de tablas HTML.
     */
    private function extractTables(string $html): array
    {
        $results = [];

        $dom = $this->loadHtml($html);

        if (!$dom) {
            return $results;
        }

        $xpath = new DOMXPath($dom);
        $tables = $xpath->query('//table');

        if (!$tables) {
            return $results;
        }

        foreach ($tables as $table) {
            $block = $this->extractTableBlock($table, $xpath);

            if ($block !== null) {
                $results[] = $block;
            }
        }

        return $results;
    }

    /**
     * Extrae encabezados y filas de una tabla.
     */
    private function extractTableBlock(
        DOMElement $table,
        DOMXPath $xpath
    ): ?array {
        $headers = [];
        $rows = [];

        // Solamente filas pertenecientes a esta tabla.
        $trs = $xpath->query(
            './/tr[not(ancestor::table[2])]',
            $table
        );

        if (!$trs || $trs->length === 0) {
            return null;
        }

        foreach ($trs as $tr) {
            $cells = [];
            $hasHeader = false;

            foreach ($tr->childNodes as $cell) {
                if (
                    $cell->nodeType !== XML_ELEMENT_NODE ||
                    !in_array(
                        strtolower($cell->nodeName),
                        ['td', 'th'],
                        true
                    )
                ) {
                    continue;
                }

                if (strtolower($cell->nodeName) === 'th') {
                    $hasHeader = true;
                }

                $value = trim(
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $cell->textContent
                    )
                );

                $cells[] = $value;
            }

            if (!$cells) {
                continue;
            }

            if ($hasHeader && !$headers) {
                $headers = $cells;
            } else {
                $rows[] = $cells;
            }
        }

        // Algunas tablas no utilizan etiquetas TH.
        if (!$headers && $rows) {
            $headers = array_shift($rows);
        }

        if (!$headers && !$rows) {
            return null;
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * Extrae encabezados H3 y tablas respetando el orden HTML.
     *
     * Los encabezados H3 identifican el Trade:
     * USEC, USWC, etc.
     */
    private function extractScheduleBlocks(string $html): array
    {
        $results = [];

        $dom = $this->loadHtml($html);

        if (!$dom) {
            return $results;
        }

        $xpath = new DOMXPath($dom);

        // XPath devuelve los nodos en orden documental.
        $nodes = $xpath->query('//h3 | //table');

        if (!$nodes) {
            return $results;
        }

        foreach ($nodes as $node) {
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $nodeName = strtolower($node->nodeName);

            // Encabezado Trade.
            if ($nodeName === 'h3') {
                $trade = trim(
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        $node->textContent
                    )
                );

                if ($trade !== '') {
                    $results[] = [
                        'type' => 'trade',
                        'value' => $trade,
                    ];
                }

                continue;
            }

            // Tabla.
            if ($nodeName === 'table') {
                $block = $this->extractTableBlock($node, $xpath);

                if ($block !== null) {
                    $block['type'] = 'table';
                    $results[] = $block;
                }
            }
        }

        return $results;
    }

    /**
     * Convierte los bloques HTML en itinerarios estructurados.
     */
    private function normalizeVoyages(array $blocks): array
    {
        $voyages = [];

        $currentVoyageIndex = null;
        $currentPortIndex = null;
        $currentTrade = '';

        foreach ($blocks as $block) {

            // Actualizar Trade al encontrar un H3.
            if (($block['type'] ?? '') === 'trade') {
                $currentTrade = trim($block['value'] ?? '');
                continue;
            }

            $headers = $block['headers'] ?? [];
            $rows = $block['rows'] ?? [];

            $headerText = trim(implode(' ', $headers));

            // Nueva semana.
            if (preg_match('/Week:\s*(\d+)/i', $headerText, $match)) {
                $bookings = '';

                if (preg_match('/(\d+)\s+Bookings?/i', $headerText, $m)) {
                    $bookings = $m[1];
                }

                $voyages[] = [
                    'trade' => $currentTrade,
                    'week' => $match[1],
                    'bookings' => $bookings,
                    'vessel' => '',
                    'carrier' => '',
                    'cutoff' => '',
                    'ports' => [],
                ];

                $currentVoyageIndex = count($voyages) - 1;
                $currentPortIndex = null;

                foreach ($rows as $row) {
                    $value = trim(implode(' ', $row));

                    if (preg_match('/^Carrier:\s*(.*)$/i', $value, $m)) {
                        $voyages[$currentVoyageIndex]['carrier'] = trim($m[1]);
                        continue;
                    }

                    if (preg_match('/^Booking cutoff:\s*(.*)$/i', $value, $m)) {
                        if (trim($m[1]) !== '') {
                            $voyages[$currentVoyageIndex]['cutoff'] = trim($m[1]);
                        }

                        continue;
                    }

                    if (
                        $voyages[$currentVoyageIndex]['vessel'] === '' &&
                        $value !== ''
                    ) {
                        $voyages[$currentVoyageIndex]['vessel'] = $value;
                    }
                }

                continue;
            }

            if ($currentVoyageIndex === null) {
                continue;
            }

            // Nuevo puerto.
            if (stripos($headerText, 'ADDITIONAL DATES') !== false) {
                $parts = preg_split(
                    '/ADDITIONAL DATES/i',
                    $headerText
                );

                $portName = trim($parts[0] ?? '');

                $voyages[$currentVoyageIndex]['ports'][] = [
                    'name' => $portName,
                    'terminal' => '',
                    'berth' => '',
                    'sail' => '',
                    'arrival' => '',
                    'documentaryCutoff' => '',
                    'stacking' => '',
                ];

                $currentPortIndex = count(
                    $voyages[$currentVoyageIndex]['ports']
                ) - 1;

                continue;
            }

            if ($currentPortIndex === null) {
                continue;
            }

            // Campos del puerto.
            if (
                preg_match(
                    '/^(Terminal|Berth|Sail|Arrival):?\s*(.*)$/i',
                    $headerText,
                    $m
                )
            ) {
                $field = strtolower($m[1]);
                $value = trim($m[2]);

                if ($value === '' && isset($rows[0])) {
                    $value = trim(implode(' ', $rows[0]));
                }

                $voyages[$currentVoyageIndex]['ports'][$currentPortIndex][$field] = $value;

                continue;
            }

            // Cierre documental.
            if (stripos($headerText, 'Cntr documental cutoff') !== false) {
                $values = [];

                foreach ($rows as $row) {
                    $values[] = implode(' ', $row);
                }

                $value = trim(implode(' ', $values));

                $voyages[$currentVoyageIndex]['ports'][$currentPortIndex]['documentaryCutoff'] = $value;

                continue;
            }

            // Stacking.
            if (preg_match('/^STACKING/i', $headerText)) {
                $values = [];

                foreach ($rows as $row) {
                    $values[] = implode(' ', $row);
                }

                $value = trim(implode(' ', $values));

                $voyages[$currentVoyageIndex]['ports'][$currentPortIndex]['stacking'] = $value;
            }
        }

        return $voyages;
    }

    /**
     * Validar fecha DD-MM-YYYY.
     */
    private function validDate(string $date): bool
    {
        $dateObject = DateTime::createFromFormat('!d-m-Y', $date);

        return $dateObject &&
            $dateObject->format('d-m-Y') === $date;
    }
}
