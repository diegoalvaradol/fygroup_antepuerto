
<?php
/**
 * ==========================================================
 * FYGROUP - CONFIGURACIÓN DEL MÓDULO DE CONTRATOS
 * ==========================================================
 */
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// ----------------------------------------------------------
// DIRECTORIOS DE ALMACENAMIENTO
// ----------------------------------------------------------
if (!defined('CONTRACT_STORAGE')) {
    define('CONTRACT_STORAGE', ROOT_PATH . '/storage/contracts/');
}

if (!defined('CONTRACT_DOCX_PATH')) {
    define('CONTRACT_DOCX_PATH', CONTRACT_STORAGE . 'docx/');
}

if (!defined('CONTRACT_PDF_PATH')) {
    define('CONTRACT_PDF_PATH', CONTRACT_STORAGE . 'pdf/');
}

if (!defined('CONTRACT_TEMP_PATH')) {
    define('CONTRACT_TEMP_PATH', CONTRACT_STORAGE . 'temp/');
}

// ----------------------------------------------------------
// LIBREOFFICE
// ----------------------------------------------------------
if (!defined('LIBREOFFICE_BIN')) {
    if (PHP_OS_FAMILY === 'Darwin') {
        define('LIBREOFFICE_BIN', '/Applications/LibreOffice.app/Contents/MacOS/soffice');
    } else {
        define('LIBREOFFICE_BIN', '/usr/bin/soffice');
    }
}

// ----------------------------------------------------------
// DATOS DEL EMPLEADOR
// ----------------------------------------------------------
if (!defined('CONTRACT_EMPLOYER')) {
    define('CONTRACT_EMPLOYER', [
        'name' => 'FY GROUP SPA',
        'rut' => '78.200.046-2',
        'address' => 'AV. G. Ulriksen 2821 Serena Oriente IV-XI',
        'representative' => 'Sebastián Alejandro Flores Becerra',
        'representative_rut' => '15.798.016-5',
        'city' => 'Coquimbo',
        'commune' => 'La Serena',
    ]);
}

// ----------------------------------------------------------
// CREAR DIRECTORIOS
// ----------------------------------------------------------
$contractDirectories = [
    CONTRACT_STORAGE,
    CONTRACT_DOCX_PATH,
    CONTRACT_PDF_PATH,
    CONTRACT_TEMP_PATH,
];

foreach ($contractDirectories as $directory) {
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException(
                'No se pudo crear el directorio: ' . $directory
            );
        }
    }
}

// ----------------------------------------------------------
// CONFIGURAR TEMPORALES
// ----------------------------------------------------------
putenv('TMPDIR=' . CONTRACT_TEMP_PATH);
putenv('TMP=' . CONTRACT_TEMP_PATH);
putenv('TEMP=' . CONTRACT_TEMP_PATH);
