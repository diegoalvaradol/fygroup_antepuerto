<?php

http_response_code(500);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$max_inactivity = 30 * 60;

/* =====================================================
   DIAGNÓSTICO DE ERRORES
   ===================================================== */
$debug = ($GLOBALS['FY_ENVIRONMENT'] ?? 'production') === 'development';

$logDir = dirname(__DIR__, 3) . '/logs';
$errorLog = $logDir . '/php_error.log';

$lastError = null;
$fyError = $GLOBALS['FY_ERROR'] ?? null;

if ($debug) {
    if (is_file($errorLog) && is_readable($errorLog)) {
        $lines = file($errorLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines !== false) {
            $lastError = implode("\n", array_slice($lines, -15));
        }
    }
}

/* =====================================================
   DETECTAR BASE DEL SISTEMA
   ===================================================== */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$parts = array_values(array_filter(explode('/', $path)));

$allowed = ['fygroup-antepuerto', 'dev', 'myFY', 'myPortal'];

$base = '/';

foreach ($parts as $i => $p) {
    if (in_array($p, $allowed, true)) {
        $base = '/' . $p . '/';

        if (isset($parts[$i + 1]) && in_array($parts[$i + 1], $allowed, true)) {
            $base = '/' . $p . '/' . $parts[$i + 1] . '/';
        }

        break;
    }
}

/* =====================================================
   RUTAS
   ===================================================== */
$login = $base . 'login.php';
$dashboard = $base . 'dashboard.php';

/* =====================================================
   SESIÓN
   ===================================================== */
$redirect_url = $login;

if (!isset($_SESSION['user_id'])) {
    $redirect_url = $login;
} else {
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = time();
    }

    if (time() - $_SESSION['last_activity'] > $max_inactivity) {
        session_unset();
        session_destroy();

        $redirect_url = $login;
    } else {
        $_SESSION['last_activity'] = time();
        $redirect_url = $dashboard;
    }
}

/* =====================================================
   IDENTIFICADOR DEL INCIDENTE
   ===================================================== */
$incident_id = strtoupper(bin2hex(random_bytes(5)));

?>
<!DOCTYPE html>
<html lang="es-CL">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>FYGroup | Error 500</title>
    <link href="../favicon/fygroup.ico" rel="icon">
    <link href="../favicon/fygroup-256x256.png" rel="apple-touch-icon">
    <link rel="manifest" href="../favicon/site.webmanifest">

    <!-- Fonts -->
    <link href="../assets/css/all.min.css" rel="stylesheet">

    <!-- Estilos del sistema -->
    <link href="../assets/css/fygroup.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>

<body>
    <div class="container error-panel">
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10 error-panel">
                <div class="card error-card">
                    <!-- Banner -->
                    <div class="error-banner text-center">
                        <img src="../logos/new-logo-fygroup-bg-removed.png" alt="FYGroup" class="error-logo">
                        <h1>Error 500</h1>

                        <p class="mb-0">
                            Error Interno del Sistema
                        </p>
                    </div>

                    <!-- Contenido -->
                    <div class="error-body text-center">
                        <i class="fas fa-exclamation-circle fa-4x mb-4" style="color:#293c74;"></i>

                        <h3 class="text-gray-800">
                            Algo no salió como esperábamos
                        </h3>

                        <p class="text-muted mt-3">
                            No hemos podido completar tu solicitud
                            debido a un problema interno del sistema.
                            Nuestro equipo ha registrado el incidente
                            para su revisión.
                        </p>

                        <!-- Información -->
                        <div class="row mt-5">
                            <div class="col-lg-4 col-md-4 col-sm-12 mb-3">
                                <div class="status-item">
                                    <div class="status-icon">
                                        <i class="fas fa-server"></i>
                                    </div>

                                    <strong>Sistema</strong>

                                    <div class="text-muted mt-2">
                                        FYGroup
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-4 col-sm-12 mb-3">
                                <div class="status-item">
                                    <div class="status-icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>

                                    <strong>Estado</strong>

                                    <div class="text-danger mt-2">
                                        Error 500
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-4 col-sm-12 mb-3">
                                <div class="status-item">
                                    <div class="status-icon">
                                        <i class="fas fa-home"></i>
                                    </div>

                                    <strong>Destino</strong>

                                    <div class="text-success mt-2">
                                        <?= strpos($redirect_url, 'dashboard') !== false ? 'Dashboard' : 'Login'?>
                                    </div>
                                </div>
                            </div>
                        </div>



                        <!-- Diagnóstico temporal -->
                        <?php if ($debug): ?>
                            <div class="alert alert-danger text-left mt-4">
                                <h5>
                                    <i class="fas fa-triangle-exclamation"></i>
                                    Diagnóstico del error
                                </h5>

                                <?php if ($fyError): ?>
                                    <p>
                                        <strong>Tipo:</strong>
                                        <?= htmlspecialchars($fyError['type'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>

                                    <p>
                                        <strong>Mensaje:</strong>
                                        <?= htmlspecialchars($fyError['message'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>

                                    <p>
                                        <strong>Archivo:</strong>
                                        <?= htmlspecialchars($fyError['file'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>

                                    <p>
                                        <strong>Línea:</strong>
                                        <?= (int) $fyError['line'] ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Identificador -->
                        <div class="mt-3">
                            <small class="text-muted">
                                <em>Identificador del incidente:</em>
                            </small>

                            <div>
                                <strong class="text-gray-700">
                                    <?= htmlspecialchars($incident_id, ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </div>
                        </div>

                        <!-- Acciones -->
                        <div class="mt-3">
                            <a href="<?= htmlspecialchars($redirect_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-fy btn-lg">
                                <i class="fas fa-home"></i>
                                Ir Ahora
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../assets/vendor/jquery/jquery.min.js"></script>
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="../assets/js/fygroup.js"></script>
</body>
</html>
