
<?php
// ======================================================
// 1. INICIAR SESIÓN
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    http_response_code(500);
    exit('No fue posible iniciar la sesión.');
}

// ======================================================
// 2. CARGAR DEPENDENCIAS
// ======================================================

require_once __DIR__ . '/../config/includes.php';
require_once __DIR__ . '/../config/contract_config.php';
require_once __DIR__ . '/../models/class.contract.php';

// ======================================================
// 3. VALIDAR MÉTODO HTTP
// ======================================================

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}

// ======================================================
// 4. VALIDAR SESIÓN
// ======================================================

if (
    !isset($_SESSION['user']) ||
    !is_array($_SESSION['user']) ||
    empty($_SESSION['user']['run']) ||
    empty($_SESSION['user']['is_active']) ||
    (int) $_SESSION['user']['is_active'] !== 1
) {
    http_response_code(401);
    exit('Sesión no válida o inactiva.');
}

// Validar expiración de sesión: 30 minutos.
if (
    !isset($_SESSION['last_session']) ||
    !is_numeric($_SESSION['last_session']) ||
    (time() - (int) $_SESSION['last_session']) > 1800
) {
    session_unset();
    session_destroy();

    http_response_code(401);
    exit('Tu sesión ha expirado. Inicia sesión nuevamente.');
}

// Actualizar actividad.
$_SESSION['last_session'] = time();

// Usuario autenticado.
$user = $_SESSION['user'];

$createdBy = trim((string) $user['run']);
$division = isset($user['division'])
    ? $user['division']
    : '';

// Validar división autorizada.
if ($division !== 'fy') {
    http_response_code(403);
    exit('No tienes permisos para acceder a este documento.');
}

// ======================================================
// 5. VALIDAR PARÁMETROS
// ======================================================

$id = isset($_GET['id']) && is_scalar($_GET['id'])
    ? (string) $_GET['id']
    : '';

$type = isset($_GET['type']) && is_scalar($_GET['type'])
    ? (string) $_GET['type']
    : 'docx';

if (!ctype_digit($id) || (int) $id <= 0) {
    http_response_code(400);
    exit('Identificador inválido.');
}

if (!in_array($type, ['docx', 'pdf'], true)) {
    http_response_code(400);
    exit('Formato no permitido.');
}

// PDF inline solamente cuando se solicita explícitamente.
$inline = (
    $type === 'pdf' &&
    isset($_GET['inline']) &&
    is_scalar($_GET['inline']) &&
    (string) $_GET['inline'] === '1'
);

// ======================================================
// 6. CONSULTAR CONTRATO
// ======================================================

try {

    $model = new contract();

    $contract = $model->findContract((int) $id);

    if (!is_array($contract)) {
        http_response_code(404);
        exit('Contrato no encontrado.');
    }

    // ==================================================
    // 7. OBTENER ARCHIVO
    // ==================================================

    $filename = $type === 'pdf'
        ? ($contract['pdf_file'] ?? '')
        : ($contract['docx_file'] ?? '');

    if (!is_string($filename) || trim($filename) === '') {
        http_response_code(404);
        exit('Documento no disponible.');
    }

    $filename = trim($filename);

    // Evitar rutas o nombres manipulados.
    if (basename($filename) !== $filename) {
        http_response_code(400);
        exit('Nombre de archivo inválido.');
    }

    // Directorio según formato.
    $directory = $type === 'pdf'
        ? CONTRACT_PDF_PATH
        : CONTRACT_DOCX_PATH;

    $file = rtrim($directory, DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . $filename;

    // Validar existencia y lectura.
    if (!is_file($file) || !is_readable($file)) {
        http_response_code(404);
        exit('Documento no disponible.');
    }

    // Validar que el archivo no esté vacío.
    $fileSize = filesize($file);

    if ($fileSize === false || $fileSize <= 0) {
        http_response_code(404);
        exit('El documento está vacío o no está disponible.');
    }

    // ==================================================
    // 8. PREPARAR RESPUESTA
    // ==================================================

    // Evitar corrupción del documento por salida previa.
    while (ob_get_level() > 0) {
        if (!@ob_end_clean()) {
            break;
        }
    }

    // Tipo MIME.
    if ($type === 'pdf') {
        header('Content-Type: application/pdf');
    } else {
        header(
            'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
    }

    // Nombre del archivo.
    $disposition = $inline ? 'inline' : 'attachment';

    header(
        'Content-Disposition: ' . $disposition .
        '; filename="' . $filename . '"'
    );

    header('Content-Length: ' . $fileSize);
    header('X-Content-Type-Options: nosniff');

    // Evitar almacenamiento en caché.
    header('Cache-Control: private, no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // ==================================================
    // 9. ENTREGAR DOCUMENTO
    // ==================================================

    readfile($file);
    exit;

} catch (Throwable $e) {

    // Registrar información técnica solamente en el servidor.
    error_log(
        '[FYGROUP CONTRACT FILE] ' .
        $e->getMessage() .
        ' | Archivo: ' . $e->getFile() .
        ' | Línea: ' . $e->getLine()
    );

    http_response_code(500);
    exit('No fue posible entregar el documento.');
}
