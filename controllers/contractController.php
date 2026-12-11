
<?php
// ======================================================
// CONFIGURACIÓN INICIAL
// ======================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/includes.php';
require_once __DIR__ . '/../config/contract_config.php';

// ======================================================
// FUNCIONES AUXILIARES
// ======================================================
/**
 * Respuesta JSON estandarizada.
 */
function contractResponse($success, $message, $data = [], $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}

/**
 * Obtiene un valor POST de tipo texto.
 */
function contractPostValue($key, $default = '')
{
    if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) {
        return $default;
    }

    return trim((string) $_POST[$key]);
}

/**
 * Valida una fecha en formato Y-m-d.
 */
function contractValidDate($date)
{
    if (!is_string($date) || $date === '') {
        return false;
    }

    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
}

// ======================================================
// 1. VALIDAR MÉTODO HTTP
// ======================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    contractResponse(
        false,
        'Método no permitido.',
        [],
        405
    );
}

// ======================================================
// 2. VALIDAR SESIÓN
// ======================================================
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || empty($_SESSION['user']['run']) || !isset($_SESSION['user']['is_active']) || (int) $_SESSION['user']['is_active'] !== 1) {
    contractResponse(
        false,
        'Sesión no válida.',
        [],
        401
    );
}

// Validar expiración de sesión: 30 minutos.
if (!isset($_SESSION['last_session']) || !is_numeric($_SESSION['last_session']) || (time() - (int) $_SESSION['last_session']) > 1800) {
    session_unset();
    session_destroy();

    contractResponse(
        false,
        'Tu sesión ha expirado. Inicia sesión nuevamente.',
        [],
        401
    );
}

// Actualizar actividad.
$_SESSION['last_session'] = time();

// Usuario autenticado.
$user = $_SESSION['user'];

$createdBy = trim((string) $user['run']);
$division = isset($user['division']) ? $user['division'] : '';

// Validar división.
if ($division !== 'fy') {
    contractResponse(
        false,
        'No tienes permisos para gestionar contratos.',
        [],
        403
    );
}

// ======================================================
// 3. OBTENER DATOS DEL FORMULARIO
// ======================================================
$data = $_POST;

// Compatibilidad con ambos nombres del campo RUN.
$employeeRun = contractPostValue('run_employee');

if ($employeeRun === '') {
    $employeeRun = contractPostValue('run');
}

if ($employeeRun === '') {
    contractResponse(
        false,
        'Debe seleccionar un trabajador.',
        ['field' => 'run_employee'],
        422
    );
}

// ======================================================
// 4. VALIDAR CAMPOS OBLIGATORIOS
// ======================================================
$requiredFields = [
    'cellphone',
    'address',
    'region',
    'commune',
    'start',
    'birthday',
    'position',
    'nationality',
    'civil_status',
    'salary',
    'afp',
    'prevision',
];

foreach ($requiredFields as $field) {
    $value = contractPostValue($field);

    if ($value === '' || $value === '-') {
        contractResponse(
            false,
            'Debe completar el campo: ' . $field,
            ['field' => $field],
            422
        );
    }
}

// ======================================================
// 5. VALIDAR TELÉFONO
// ======================================================
$cellphone = preg_replace(
    '/[^0-9]/',
    '',
    contractPostValue('cellphone')
);

if (strlen($cellphone) !== 9) {
    contractResponse(
        false,
        'El teléfono debe contener 9 dígitos.',
        ['field' => 'cellphone'],
        422
    );
}

// ======================================================
// 6. VALIDAR SUELDO CLP
// ======================================================
$salary = preg_replace(
    '/[^0-9]/',
    '',
    contractPostValue('salary')
);

if ($salary === '' || (int) $salary <= 0) {
    contractResponse(
        false,
        'El sueldo ingresado no es válido.',
        ['field' => 'salary'],
        422
    );
}

// ======================================================
// 7. VALIDAR FECHAS
// ======================================================
$start = contractPostValue('start');
$end = contractPostValue('end');
$birthday = contractPostValue('birthday');

if (!contractValidDate($start)) {
    contractResponse(
        false,
        'La fecha de inicio no es válida.',
        ['field' => 'start'],
        422
    );
}

if (!contractValidDate($birthday)) {
    contractResponse(
        false,
        'La fecha de nacimiento no es válida.',
        ['field' => 'birthday'],
        422
    );
}

if ($end !== '') {
    if (!contractValidDate($end)) {
        contractResponse(
            false,
            'La fecha de término no es válida.',
            ['field' => 'end'],
            422
        );
    }

    if ($end < $start) {
        contractResponse(
            false,
            'La fecha de término no puede ser anterior al inicio.',
            ['field' => 'end'],
            422
        );
    }
}

// ======================================================
// 8. PROCESAR CONTRATO
// ======================================================
try {
    // ----------------------------------------------
    // PREPARAR DATOS PARA EL MODELO
    // ----------------------------------------------
    $contractData = [
        // Trabajador
        'run' => contractPostValue('run_employee'),
        'name' => contractPostValue('name_employee'),
        'lastname' => contractPostValue('lastname_employee'),
        'email' => contractPostValue('email_employee'),
        'birthday' => $birthday,

        // Datos personales
        'cellphone' => $cellphone,
        'address' => contractPostValue('address'),
        'region' => contractPostValue('region'),
        'commune' => contractPostValue('commune'),

        // Datos del contrato
        'start' => $start,
        'end' => $end,
        'seasons' => contractPostValue('seasons'),

        'position' => contractPostValue('position'),
        'nationality' => contractPostValue('nationality'),
        'civil_status' => contractPostValue('civil_status'),

        // Remuneración
        'salary' => (int) $salary,

        // Previsión
        'afp' => contractPostValue('afp'),
        'prevision' => contractPostValue('prevision'),
    ];

    // ----------------------------------------------
    // GENERAR CONTRATO
    // ----------------------------------------------
    $contract = new contract();
    $result = $contract->createContract($contractData, $createdBy);

    // ----------------------------------------------
    // VALIDAR RESULTADO
    // ----------------------------------------------
    if (!is_array($result) || empty($result['id']) || empty($result['download_word']) || empty($result['preview_pdf'])) {
        throw new RuntimeException(
            'El modelo no devolvió los datos esperados.'
        );
    }

    // ----------------------------------------------
    // RESPUESTA EXITOSA
    // ----------------------------------------------
    contractResponse(
        true,
        'Contrato generado correctamente.',
        [
            'id' => $result['id'],
            'download_word' => $result['download_word'],
            'preview_pdf' => $result['preview_pdf'],
        ]
    );
} catch (Throwable $e) {
    error_log(
        '[FYGROUP CONTRACT] ' .
        $e->getMessage() .
        ' | Archivo: ' . $e->getFile() .
        ' | Línea: ' . $e->getLine() .
        ' | Código: ' . $e->getCode()
    );

    contractResponse(
        false,
        'Error: ' . $e->getMessage(),
        [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'code' => $e->getCode(),
        ],
        500
    );
}
