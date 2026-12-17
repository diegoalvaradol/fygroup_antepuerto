<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| 1. CONFIGURACIÓN GENERAL
|--------------------------------------------------------------------------
*/
date_default_timezone_set('America/Santiago');

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('html_errors', '0');

error_reporting(E_ALL);

/*
|--------------------------------------------------------------------------
| 2. DETECCIÓN DE ENTORNO
|--------------------------------------------------------------------------
*/
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$isLocal = in_array($host, ['localhost', '127.0.0.1', '::1',], true);
$GLOBALS['FY_ENVIRONMENT'] = $isLocal ? 'development' : 'production';

/*
|--------------------------------------------------------------------------
| 3. RUTAS DEL PROYECTO
|--------------------------------------------------------------------------
*/
$projectRoot = dirname(__DIR__);
$logDir = $projectRoot . '/storage/logs';
$errorLog = $logDir . '/php_error.log';
$GLOBALS['FY_PROJECT_ROOT'] = $projectRoot;
$GLOBALS['FY_LOG_FILE'] = $errorLog;

/*
|--------------------------------------------------------------------------
| 4. CREAR DIRECTORIO Y ARCHIVO DE LOGS
|--------------------------------------------------------------------------
*/
if (!is_dir($logDir)) {
    if (!mkdir($logDir, 0755, true) && !is_dir($logDir)) {
        error_log('[FYGROUP] No se pudo crear storage/logs.');
    }
}

if (is_dir($logDir) && !file_exists($errorLog)) {
    @file_put_contents(
        $errorLog,
        '[' . date('Y-m-d H:i:s') . '] [INFO] Log iniciado.' . PHP_EOL,
        FILE_APPEND
    );
}

if (is_file($errorLog) && is_writable($errorLog)) {
    ini_set('error_log', $errorLog);
    error_log('[FYGROUP] Handler iniciado correctamente.');
}

/*
|--------------------------------------------------------------------------
| 5. CONFIGURACIÓN SMTP
|--------------------------------------------------------------------------
|
| Permite enviar desde localhost y producción.
|
*/
$GLOBALS['FY_MAIL_CONFIG'] = [
    'enabled' => true,
    'host' => 'mail.fy-group.cl',
    'username' => 'soporte@fy-group.cl',
    'password' => 'SoporteFyGroup#2026',
    'port' => 465,
    'encryption' => 'ssl',
    'from_email' => 'soporte@fy-group.cl',
    'from_name' => 'Soporte FYGroup',
    'to_email' => 'diego.alvaraado@gmail.com',
    'debug' => true,
];

/*
|--------------------------------------------------------------------------
| 6. FUNCIÓN CENTRALIZADA DE LOGS
|--------------------------------------------------------------------------
*/
if (!function_exists('fyLogError')) {
    function fyLogError(string $type, string $message, string $file, int $line): void
    {
        $logMessage = sprintf(
            '[%s] [%s] %s | Archivo: %s | Línea: %d',
            date('Y-m-d H:i:s'),
            $type,
            $message,
            $file,
            $line
        );

        error_log($logMessage);
    }
}

/*
|--------------------------------------------------------------------------
| 7. ENVÍO DE CORREOS SMTP
|--------------------------------------------------------------------------
*/
if (!function_exists('fySendErrorEmail')) {
    function fySendErrorEmail(string $type, string $message, string $file, int $line): bool
    {
        $config = $GLOBALS['FY_MAIL_CONFIG'] ?? [];

        /*
        |--------------------------------------------------------------------------
        | Verificar configuración
        |--------------------------------------------------------------------------
        */
        if (empty($config['enabled'])) {
            error_log('[FYMAIL] Envío deshabilitado.');

            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Evitar duplicados dentro de una petición
        |--------------------------------------------------------------------------
        */
        static $sentErrors = [];

        $fingerprint = md5(
            $type . $message . $file . $line
        );

        if (isset($sentErrors[$fingerprint])) {
            return false;
        }

        $sentErrors[$fingerprint] = true;

        try {
            /*
            |--------------------------------------------------------------------------
            | Cargar PHPMailer
            |--------------------------------------------------------------------------
            */

            $autoload = $GLOBALS['FY_PROJECT_ROOT'] . '/vendor/autoload.php';

            if (!is_file($autoload)) {
                throw new RuntimeException(
                    'No se encontró vendor/autoload.php'
                );
            }

            require_once $autoload;

            /*
            |--------------------------------------------------------------------------
            | Configurar SMTP
            |--------------------------------------------------------------------------
            */
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->Port = (int) $config['port'];
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 20;

            /*
            |--------------------------------------------------------------------------
            | Seguridad SSL / TLS
            |--------------------------------------------------------------------------
            */
            if ($config['encryption'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($config['encryption'] === 'tls') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            }

            /*
            |--------------------------------------------------------------------------
            | Diagnóstico SMTP
            |--------------------------------------------------------------------------
            */
            $mail->SMTPDebug = !empty($config['debug']) ? 2 : 0;

            $mail->Debugoutput = function ($str, $level) {
                error_log('[FYMAIL SMTP ' . $level . '] ' . $str);
            };

            /*
            |--------------------------------------------------------------------------
            | Remitente
            |--------------------------------------------------------------------------
            */
            $mail->setFrom(
                $config['from_email'],
                $config['from_name']
            );

            $mail->addAddress(
                $config['to_email']
            );

            /*
            |--------------------------------------------------------------------------
            | Contenido
            |--------------------------------------------------------------------------
            */
            $mail->isHTML(true);
            $mail->Subject = '[FYGroup] ' . $type;

            // Ruta del logo
            $logoPath = $GLOBALS['FY_PROJECT_ROOT'] . '/logos/new-logo-fygroup-bg-removed.png';

            // URL pública del logo
            $logoUrl = 'https://fy-group.cl/logos/new-logo-fygroup-bg-removed.png';

            // Adjuntar logo para visualizarlo en clientes de correo
            if (is_file($logoPath)) {
                $mail->addEmbeddedImage(
                    $logoPath,
                    'fygroup_logo',
                    'fygroup-logo.png'
                );

                $logo = 'cid:fygroup_logo';
            } else {
                $logo = $logoUrl;
            }

            $mail->Body = '
                <div style="margin:0;padding:40px 0;background:#0f172a;font-family:Arial,sans-serif;color:#fff;">
                    <div style="max-width:700px;margin:auto;background:#1e293b;border-radius:16px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,.6);">

                        <!-- HEADER -->
                        <div style="text-align:center;padding:30px 20px;background:#020617;">
                            <img src="' . $logo . '" alt="FYGroup" style="width:180px;max-width:100%;height:auto;margin-bottom:15px;">

                            <h1 style="margin:0;font-size:28px;color:#ef4444;">
                                🚨 ALERTA DEL SISTEMA
                            </h1>

                            <p style="margin:8px 0 0;font-size:14px;color:#94a3b8;">
                                Monitoreo automático de errores FYGroup
                            </p>
                        </div>

                        <!-- CONTENIDO -->
                        <div style="padding:25px;">
                            <!-- ALERTA -->
                            <div style="background:#450a0a;padding:15px 20px;border-left:6px solid #ef4444;border-radius:8px;font-size:15px;margin-bottom:25px;color:#fecaca;">
                                Se ha detectado un error en el sistema FYGroup que requiere revisión.
                            </div>

                            <!-- DATOS DEL ERROR -->
                            <table style="width:100%;border-collapse:separate;border-spacing:0;font-size:14px;background:#020617;border-radius:10px;overflow:hidden;color:#fff;">
                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;width:35%;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        ⚠️ Tipo de error
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;">
                                        ' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        📝 Mensaje
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;word-break:break-word;">
                                        ' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        📄 Archivo
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;word-break:break-all;">
                                        ' . htmlspecialchars($file, ENT_QUOTES, 'UTF-8') . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        🔢 Línea
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;">
                                        ' . (int) $line . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        🕒 Fecha
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;">
                                        ' . date('d-m-Y H:i:s') . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;border-bottom:1px solid #1e293b;">
                                        🌐 Entorno
                                    </td>
                                    <td style="padding:12px 15px;border-bottom:1px solid #1e293b;">
                                        ' . htmlspecialchars($GLOBALS['FY_ENVIRONMENT'], ENT_QUOTES, 'UTF-8') . '
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:12px 15px;font-weight:bold;color:#94a3b8;">
                                        🔗 URL
                                    </td>
                                    <td style="padding:12px 15px;word-break:break-all;">
                                        ' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'Desconocida', ENT_QUOTES, 'UTF-8') . '
                                    </td>
                                </tr>
                            </table>

                            <!-- BLOQUE FINAL -->
                            <div style="margin-top:30px;padding:15px;background:#020617;border-radius:8px;font-size:14px;text-align:center;color:#94a3b8;">
                                Este evento fue registrado automáticamente por el sistema FYGroup.
                                <br><br>
                                Se recomienda revisar el archivo de logs para obtener más información.
                            </div>
                        </div>

                        <!-- FOOTER -->
                        <div style="text-align:center;padding:20px;font-size:12px;background:#020617;color:#64748b;">
                            © ' . date('Y') . ' FYGroup. Todos los derechos reservados.
                            <br>
                            Sistema Integral FYGroup
                        </div>
                    </div>
                </div>
            ';

            $mail->AltBody =
                "FYGroup - {$type}\n" .
                "Mensaje: {$message}\n" .
                "Archivo: {$file}\n" .
                "Línea: {$line}";

            /*
            |--------------------------------------------------------------------------
            | Enviar correo
            |--------------------------------------------------------------------------
            */
            $mail->send();

            error_log(
                '[FYMAIL] Correo enviado correctamente a '
                . $config['to_email']
            );

            return true;

        } catch (Throwable $e) {

            error_log(
                '[FYMAIL ERROR] ' . $e->getMessage()
            );

            return false;
        }
    }
}

/*
|--------------------------------------------------------------------------
| 8. PÁGINA PERSONALIZADA ERROR 500
|--------------------------------------------------------------------------
*/
if (!function_exists('fyShow500')) {
    function fyShow500(): void
    {
        if (!empty($GLOBALS['FY_500_RENDERED'])) {
            return;
        }

        $GLOBALS['FY_500_RENDERED'] = true;

        http_response_code(500);

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $errorPage = __DIR__ . '/500.php';

        if (is_file($errorPage)) {
            require $errorPage;
        } else {
            echo 'Error interno del servidor.';
        }

        exit;
    }
}

/*
|--------------------------------------------------------------------------
| 9. MANEJADOR DE ERRORES PHP
|--------------------------------------------------------------------------
*/
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    fyLogError(
        'PHP ERROR',
        (string) $message,
        (string) $file,
        (int) $line
    );

    return true;
});

/*
|--------------------------------------------------------------------------
| 10. EXCEPCIONES NO CONTROLADAS
|--------------------------------------------------------------------------
*/
set_exception_handler(function (Throwable $exception): void {
    fyLogError(
        'UNCAUGHT EXCEPTION',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );

    fySendErrorEmail(
        'UNCAUGHT EXCEPTION',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    );

    $GLOBALS['FY_ERROR'] = [
        'type' => 'EXCEPTION',
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ];

    fyShow500();
});

/*
|--------------------------------------------------------------------------
| 11. ERRORES FATALES
|--------------------------------------------------------------------------
*/
register_shutdown_function(function (): void {
    $error = error_get_last();

    if ($error === null) {
        return;
    }

    $fatalErrors = [
        E_ERROR,
        E_PARSE,
        E_CORE_ERROR,
        E_COMPILE_ERROR,
        E_USER_ERROR,
    ];

    if (!in_array($error['type'], $fatalErrors, true)) {
        return;
    }

    fyLogError(
        'FATAL ERROR',
        $error['message'],
        $error['file'],
        $error['line']
    );

    fySendErrorEmail(
        'FATAL ERROR',
        $error['message'],
        $error['file'],
        $error['line']
    );

    $GLOBALS['FY_ERROR'] = [
        'type' => 'FATAL ERROR',
        'message' => $error['message'],
        'file' => $error['file'],
        'line' => $error['line'],
    ];

    fyShow500();
});
