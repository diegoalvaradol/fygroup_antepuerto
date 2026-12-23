<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/includes.php';

/* Validación de URL */
$module = $_GET['pag'] ?? '';
$time = filter_var($_GET['t'] ?? null, FILTER_VALIDATE_INT);
$ttl = filter_var($_GET['ttl'] ?? null, FILTER_VALIDATE_INT);
$sig = $_GET['sig'] ?? '';

if (!validateSecureLink($module, $time, $ttl, $sig)) {
    die('Acceso inválido o expirado');
}

$cfg = new cfg();
$user = new user();

$infoCfg = json_decode($cfg->getInfo(1), true);
$admin = $user->isAdmin($_SESSION['user']['run']);
$releasedTime = new DateTime($infoCfg['released_date']);
$updateTime = new DateTime($infoCfg['update_date']);
$arrayDivision = get::getDivisionName();
$sideBarSSL = menu::sideBarSSL();
$mainTapBarSSL = menu::mainTapBarSSL();
$footer = menu::footerSSL();
$top = UIComponents::scrollToTopButton();
$modals = new Modals($infoCfg, $arrayDivision, $releasedTime, $updateTime);

$dateFrom = date('Y-m-d');
$dateTo = date('Y-m-d', strtotime('+30 days'));
?>

<!-- HTML -->
<!DOCTYPE html>
<html lang="es-CL">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="../favicon/fygroup.ico" rel="icon">
    <link href="../favicon/fygroup-256x256.png" rel="apple-touch-icon">
    <link rel="manifest" href="../favicon/site.webmanifest">
    <title>FYGroup | Itinerarios Cool Carriers</title>

    <link href="../assets/css/all.css" rel="stylesheet" type="text/css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="../assets/css/fygroup.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">

    <style>
        .select2-container {
    width: 100% !important;
}

.select2-container--open .select2-dropdown {
    top: 100%;
    bottom: auto;
}
    </style>
</head>

<body id="page-top">
    <!-- Page Wrapper -->
    <div id="wrapper">
        <!-- Sidebar -->
        <?php echo $sideBarSSL; ?>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">
            <!-- Main Content -->
            <div id="content">
                <!-- Topbar -->
                <?php echo $mainTapBarSSL; ?>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid-custom">
                    <!-- Breadcrumb -->
                    <?= menu::breadcrumb(); ?>

                    <!-- Page Heading -->
                    <h1 class="h3 mb-1 text-gray-800">Itinerarios Cool Carriers</h1>
                    <p class="mb-4">Acá puedes revisar los itinerarios de Cool Carriers.</p>

                    <!-- Content Row -->
                    <div class="row">
                        <!-- First Column -->
                        <div class="col-lg">
                            <!-- Custom Text Color Utilities -->
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Búsqueda de Itinerario</h6>
                                </div>

                                <div class="card-body">
                                    <!-- Formulario de búsqueda -->
                                    <form class="form-container" id="formCoolCarriers">
                                        <div class="form-group d-flex flex-wrap align-items-end justify-content-center">
                                            <div class="col-12 col-md-auto me-md-4 mb-3">
                                                <label for="dateFrom" class="text-gray-800 font-weight-bold">Desde</label>
                                                <input
                                                    type="date"
                                                    class="form-control form-control-user"
                                                    id="dateFrom"
                                                    name="dateFrom"
                                                    value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8'); ?>"
                                                    required>

                                                <small class="text-danger" id="error-dateFrom"></small>
                                            </div>

                                            <div class="col-12 col-md-auto me-md-4 mb-3">
                                                <label for="dateTo" class="text-gray-800 font-weight-bold">Hasta</label>
                                                <input
                                                    type="date"
                                                    class="form-control form-control-user"
                                                    id="dateTo"
                                                    name="dateTo"
                                                    value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8'); ?>"
                                                    required>
                                                <small class="text-danger" id="error-dateTo"></small>
                                            </div>

                                            <div class="col-12 col-md-auto me-md-4 mb-3">
                                                <button type="submit" class="btn btn-primary btn-user" id="btnSearch">
                                                    <i class="fas fa-search"></i>Buscar
                                                </button>
                                            </div>
                                        </div>
                                    </form>

                                    <hr>

                                    <!-- Resultados -->
                                    <div id="scheduleResults"></div>
                                </div>
                            </div>

                            <div class="text-center mb-4">
                                <img src="../logos/logo-cool-carriers.png" class="logo-responsive">
                                <h6 class="m-0 font-weight-bold text-center small text-primary">
                                    Powered by Cool Carriers.
                                </h6>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- /.container-fluid -->
            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <?php echo $footer; ?>
            <!-- End of Footer -->
        </div>
        <!-- End of Content Wrapper -->
    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button -->
    <?php echo $top; ?>

    <!-- Modales -->
    <?php echo $modals->render();?>

    <script src="../assets/vendor/jquery/jquery.min.js"></script>
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script src="../assets/js/fygroup.js"></script>
    <script src="../assets/js/sidebar.js"></script>
</body>
</html>

<!-- JAVASCRIPT -->
<script>
$(document).ready(function () {
  const endpoint = '../controllers/coolCarriersController.php';

  /*
  * Datos del enlace seguro actual.
  */
  const secureLink = {
    pag: <?= json_encode($module); ?>,
    t: <?= json_encode($time); ?>,
    ttl: <?= json_encode($ttl); ?>,
    sig: <?= json_encode($sig); ?>
  };


  /*
  * Consulta de itinerarios.
  */
  $('#formCoolCarriers').on('submit', function (e) {
    e.preventDefault();

    const dateFrom = $('#dateFrom').val();
    const dateTo = $('#dateTo').val();

    if (!dateFrom || !dateTo) {
      Swal.fire(
        'Atención',
        'Debes seleccionar ambas fechas.',
        'warning'
      );

      return;
    }

    if (dateFrom > dateTo) {
      Swal.fire(
        'Atención',
        'La fecha desde no puede ser mayor que la fecha hasta.',
        'warning'
      );

      return;
    }

    const $button = $('#btnSearch');

    $button.prop('disabled', true).html(
      '<i class="fas fa-spinner fa-spin"></i>Cargando...'
    );

    $('#scheduleResults').html(`
      <div class="text-center py-5">
        <div class="spinner-border text-primary mb-3"></div>
        <p class="text-muted mb-0">
            Consultando itinerarios de Cool Carriers...
        </p>
      </div>
    `);

    $.ajax({
      url: endpoint,
      type: 'POST',
      dataType: 'json',
      data: {
        DateFrom: dateFrom.split('-').reverse().join('-'),
        DateTo: dateTo.split('-').reverse().join('-'),
        PortOfLoadingCode: 'CLCQQ',
        PortOfLoadingId: '1641',
        pag: secureLink.pag,
        t: secureLink.t,
        ttl: secureLink.ttl,
        sig: secureLink.sig
      },
      success: function (response) {
        console.log('Respuesta Cool Carriers:', response);

        if (!response || response.success !== true) {
          Swal.fire(
            'Error',
            response.message || 'No fue posible obtener los itinerarios.',
            'error'
          );

          return;
        }

        /*
        * Insertar HTML generado por PHP.
        */
        $('#scheduleResults').html(response.html);
      },
      error: function (xhr) {
        console.error(
          'Error Cool Carriers:',
          xhr.responseText
        );

        let message = 'Ocurrió un error al consultar los itinerarios.';

        if (xhr.responseJSON && xhr.responseJSON.message) {
          message = xhr.responseJSON.message;
        }

        $('#scheduleResults').html(`
          <div class="alert alert-danger mb-0">
            <i class="fas fa-exclamation-circle mr-1"></i>
            ${$('<div>').text(message).html()}
          </div>
        `);
      },
      complete: function () {
        $button.prop('disabled', false).html('<i class="fas fa-search"></i>Buscar');
      }
    });
  });
});

/*
 * Evento de impresión
 * Se registra una sola vez.
 */
$(document).on('click', '#btnPrintCoolCarriers', function (e) {
  e.preventDefault();
  printSchedules();
});


/*
 * Impresión independiente de itinerarios Cool Carriers
 */
function printSchedules() {
  const $results = $('#scheduleResults');

  if (!$results.length || !$results.children().length) {
    Swal.fire(
      'Atención',
      'No existen itinerarios para imprimir.',
      'warning'
    );

    return;
  }

  const printWindow = window.open(
    '',
    '_blank',
    'width=1200,height=900'
  );

  if (!printWindow) {
    Swal.fire(
      'Atención',
      'El navegador bloqueó la ventana de impresión. Permite las ventanas emergentes.',
      'warning'
    );

    return;
  }

  // Clonar resultados completos
  const $content = $results.clone();

  // Eliminar controles
  $content.find('.no-print, button, .btn').remove();

  // Mostrar cabecera de impresión
  $content.find('.cc-print-header').css({
    display: 'flex',
    visibility: 'visible'
  });

  // Ruta absoluta del logo
  const logoUrl = new URL(
    '../logos/logo-cool-carriers.png',
    window.location.href
  ).href;

  $content.find('.cc-print-header img').attr('src', logoUrl);

  // Obtener estilos específicos
  const cssUrl = new URL(
    '../assets/css/coolcarriers.css',
    window.location.href
  ).href;


  // Construir documento
  const html = `
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Itinerarios Cool Carriers</title>
        <link rel="stylesheet" href="${cssUrl}">
    </head>
    <body>
        ${$content.prop('outerHTML')}
    </body>
    </html>
  `;

  printWindow.document.open();
  printWindow.document.write(html);
  printWindow.document.close();

  /*
  * Esperar carga de imágenes y documento
  */
  function waitForImages() {
    const images = Array.from(printWindow.document.images);

    return Promise.all(
      images.map(function (img) {
        if (img.complete && img.naturalWidth > 0) {
          return Promise.resolve();
        }

        return new Promise(function (resolve) {
          img.onload = resolve;
          img.onerror = resolve;

          // Evitar espera indefinida
          setTimeout(resolve, 8000);
        });
      })
    );
  }

  /*
  * Ejecutar impresión
  */
  printWindow.onload = function () {
    waitForImages().then(function () {
      setTimeout(function () {
        printWindow.focus();

        printWindow.onafterprint = function () {
          printWindow.close();
        };

        printWindow.print();
      }, 500);
    });
  };
}
</script>
