<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/includes.php';

/* Validación de URL */
$module = $_GET['pag'] ?? '';
$time = $_GET['t'] ?? '';
$ttl = $_GET['ttl'] ?? '';
$sig = $_GET['sig'] ?? '';

if (!validateSecureLink($module, $time, $ttl, $sig)) {
    die('Acceso inválido o expirado');
}

$cfg = new cfg();
$user = new user();
$contract = new contract();

$infoCfg = json_decode($cfg->getInfo(1), true);
$admin = $user->isAdmin($_SESSION['user']['run']);
$releasedTime = new DateTime($infoCfg['released_date']);
$updateTime = new DateTime($infoCfg['update_date']);
$arrayDivision = get::getDivisionName();
$sideBarSSL = menu::sideBarSSL();
$mainTapBarSSL = menu::mainTapBarSSL();
$footer = menu::footerSSL();
$top = UIComponents::scrollToTopButton();
$paginaActual = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$modals = new Modals($infoCfg, $arrayDivision, $releasedTime, $updateTime);

/* Validar superadmin */
if (!$admin) {
    $usuario = $_SESSION['user']['name'] . ' ' . $_SESSION['user']['last_name'] . ' (' . $_SESSION['user']['run'] . ')';
    $pag = basename(__FILE__);
    $url = "https://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";
    mostrarAccesoDenegado($usuario, $pag, $url);
}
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
    <title>FYGroup | Lista de Contratos</title>

    <link href="../assets/css/all.css" rel="stylesheet" type="text/css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="../assets/css/fygroup.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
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
                    <h1 class="h3 mb-1 text-gray-800">Lista de Contratos</h1>
                    <p class="mb-4">
                        Acá puedes revisar todos los contratos de cada uno de los trabjadores.
                    </p>

                    <!-- Tabla de Contratos -->
                    <?php echo $contract->getTableContract(); ?>
                </div>
                <!-- container-fluid -->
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

    <!-- MODAL VISUALIZAR CONTRATO -->
    <div class="modal fade" id="modalViewContract" tabindex="-1" role="dialog" aria-labelledby="modalViewContractLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document" style="max-width: 90%;">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalViewContractLabel">
                        <i class="fas fa-file-pdf"></i>Visualizar contrato
                    </h5>

                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body p-0" style="height: 80vh;">
                    <iframe
                        id="contractPdfViewer"
                        src="about:blank"
                        width="100%"
                        height="100%"
                        style="border:0;"
                        title="Visualizador de contrato PDF">
                    </iframe>
                </div>
            </div>
        </div>
    </div>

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
/**
 * Descargar contrato en Word
 */
function downloadContract(id) {
  if (!id) {
    Swal.fire('Atención', 'ID de contrato no válido.', 'warning');
    return;
  }

  const url = `../controllers/contractFile.php?id=${encodeURIComponent(id)}&type=docx`;

  window.location.href = url;
}

/**
 * Visualizar contrato PDF en modal
 */
function viewContract(id) {
  if (!id) {
    Swal.fire('Atención', 'ID de contrato no válido.', 'warning');
    return;
  }

  const url = `../controllers/contractFile.php?id=${encodeURIComponent(id)}&type=pdf&inline=1`;

  // Cargar PDF
  $('#contractPdfViewer').attr('src', url);

  // Mostrar modal
  $('#modalViewContract').modal('show');
}

var addNewUser = function(run) {
  $('#userRun').val(run);
  $('#modalOverlay').fadeIn(200);
  $('#newUserModal').fadeIn(200);
}

var closeModalNewUser = function() {
  $('#newUserModal').fadeOut(200);
  $('#modalOverlay').fadeOut(200);
}

var resetPassword = function(run) {
  $('#userRun').val(run);
  $('#modalOverlay').fadeIn(200);
  $('#resetPasswordModal').fadeIn(200);
}

var closeModal = function() {
  $('#resetPasswordModal').fadeOut(200);
  $('#modalOverlay').fadeOut(200);
}

// Limpiar iframe al cerrar modal
$('#modalViewContract').on('hidden.bs.modal', function () {
    $('#contractPdfViewer').attr('src', 'about:blank');
});

</script>
