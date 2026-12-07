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

$infoCfg = json_decode($cfg->getInfo(1), true);
$admin = $user->isAdmin($_SESSION['user']['run']);
$releasedTime = new DateTime($infoCfg['released_date']);
$updateTime = new DateTime($infoCfg['update_date']);
$arrayDivision = get::getDivisionName();
$sideBarSSL = menu::sideBarSSL();
$mainTapBarSSL = menu::mainTapBarSSL();
$footer = menu::footerSSL();
$top = UIComponents::scrollToTopButton();
$regiones = get::regionesComunas();
$seasons = get::arraySeasons(1);
$afp = get::arrayAFP();
$civilStatus = get::arrayCivilStatus();
$nacionalities = get::arrayNacionalities();
$positions = get::arrayPositions();
$prevision = get::arrayPrevision();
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
    <title>FYGroup | Contratos</title>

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
                    <h1 class="h3 mb-1 text-gray-800">Generación de Contratos</h1>
                    <p class="mb-4">Acá puedes administrar los contratos disponibles.</p>

                    <!-- Content Row -->
                    <div class="row">
                        <!-- First Column -->
                        <div class="col-lg">
                            <!-- Custom Text Color Utilities -->
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Búsqueda de trabajador</h6>
                                </div>

                                <div class="card-body">
                                    <form class="form-container" id="searchUserForm">
                                        <div class="form-group row">
                                            <div class="col-sm-3">
                                                <label for="run" class="text-gray-800 font-weight-bold">R.U.N</label>
                                                <select class="form-control select2 form-control-user" id="run" name="run">
                                                    <option value="-">Seleccione un R.U.N, Nombre o Apellido...</option>
                                                </select>
                                                <small class="text-danger" id="error-run"></small>
                                            </div>

                                            <div class="col-sm-2 d-flex align-items-end">
                                                <button type="button" class="btn btn-primary btn-user" onclick="searchUser()">
                                                    <i class="fas fa-search"></i> Consultar
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <div id="loader" style="display:none; text-align:center; padding:20px;">
                                <i class="fas fa-spinner fa-spin fa-3x" style="color: #4e73df;"></i>
                                <div class="mt-2">Consultando información...</div>
                            </div>

                            <div id="userDetails" class="mt-4" style="display:none;">
                                <div class="card shadow-sm mb-4">
                                    <!-- Header -->
                                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                                        <div>
                                            <h6 class="m-0 font-weight-bold text-primary">
                                                <i class="fas fa-user-tie mr-2"></i>
                                                Información del trabajador
                                            </h6>
                                            <small class="text-muted">
                                                Antecedentes personales del trabajador seleccionado
                                            </small>
                                        </div>

                                        <span class="badge badge-success">
                                            Trabajador seleccionado
                                        </span>
                                    </div>

                                    <!-- Body 2 -->
                                    <div class="card-body">
                                        <form class="form-container" id="newContractForm">
                                            <div class="form-group row">
                                                <!-- RUN -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">R.U.N</label>
                                                    <input type="hidden" name="run" id="run">
                                                    <div class="form-control bg-light" id="detail-run">-</div>
                                                </div>

                                                <!-- Nombre -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Nombres</label>
                                                    <input type="hidden" name="name" id="name">
                                                    <div class="form-control bg-light" id="detail-name">-</div>
                                                </div>

                                                <!-- Apellido -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Apellidos</label>
                                                    <input type="hidden" name="lastname" id="lastname">
                                                    <div class="form-control bg-light" id="detail-lastname">-</div>
                                                </div>

                                                <!-- Email -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Correo Electrónico</label>
                                                    <input type="hidden" name="email" id="email">
                                                    <div class="form-control bg-light" id="detail-email">-</div>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <!-- Teléfono -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Teléfono</label>
                                                    <input type="tel" class="form-control form-control-user" id="cellphone" name="cellphone" maxlength="9" pattern="\d{9}" oninput="limitarTelefono(this)" placeholder="9 XXXX XXXX">
                                                    <small class="text-danger" id="error-cellphone"></small>
                                                </div>

                                                <!-- Dirección -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Dirección</label>
                                                    <input type="text" class="form-control form-control-user" id="address" name="address" placeholder="Psj. Los Pinos 1234">
                                                    <small class="text-danger" id="error-address"></small>
                                                </div>

                                                <!-- Región -->
                                                <div class="col-sm-3">
                                                    <label for="region" class="text-gray-600 font-weight-bold small">Región</label>
                                                    <select class="form-control select2 form-control-user" id="region" name="region">
                                                        <option value="-">Seleccione una región...</option>
                                                        <?php foreach ($regiones as $region => $comunas): ?>
                                                            <option value="<?= htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?>">
                                                                <?= htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-region"></small>
                                                </div>

                                                <!-- Comuna -->
                                                <div class="col-sm-3">
                                                    <label for="commune" class="text-gray-600 font-weight-bold small">Comuna</label>
                                                    <select class="form-control select2 form-control-user" id="commune" name="commune" disabled>
                                                        <option value="-">Seleccione una comuna...</option>
                                                    </select>
                                                    <small class="text-danger" id="error-commune"></small>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <!-- Fecha de Inicio -->
                                                <div class="col-sm-3">
                                                    <label for="start" class="text-gray-600 font-weight-bold small">Fecha de Inicio</label>
                                                    <input type="date" class="form-control form-control-user" id="start" name="start">
                                                    <small class="text-danger" id="error-start"></small>
                                                </div>

                                                <!-- Fecha de Termino -->
                                                <div class="col-sm-3">
                                                    <label for="end" class="text-gray-600 font-weight-bold small">Fecha de Termino</label>
                                                    <input type="date" class="form-control form-control-user" id="end" name="end">
                                                    <small class="text-danger" id="error-end"></small>
                                                </div>

                                                <!-- Temporada -->
                                                <div class="col-sm-3">
                                                    <label for="seasons" class="text-gray-600 font-weight-bold small">Temporada</label>
                                                    <select class="form-control select2 form-control-user" id="seasons" name="seasons">
                                                        <option value="">Seleccione una temporada...</option>
                                                        <?php foreach ($seasons as $index => $period): ?>
                                                            <option value="<?= htmlspecialchars($period['season']) ?>">
                                                                <?= htmlspecialchars($period['label']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-seasons"></small>
                                                </div>

                                                <!-- Cargo -->
                                                <div class="col-sm-3">
                                                    <label for="position" class="text-gray-600 font-weight-bold small">Cargo</label>
                                                    <select class="form-control select2 form-control-user" id="position" name="position">
                                                        <option value="">Seleccione un cargo...</option>
                                                        <?php foreach ($positions as $key => $value): ?>
                                                            <option value="<?= htmlspecialchars($key) ?>">
                                                                <?= htmlspecialchars($value) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-position"></small>
                                                </div>

                                            </div>

                                            <div class="form-group row">
                                                <!-- Nacionalidad -->
                                                <div class="col-sm-3">
                                                    <label for="nationality" class="text-gray-600 font-weight-bold small">Nacionalidad</label>
                                                    <select class="form-control select2 form-control-user" id="nationality" name="nationality">
                                                        <option value="">Seleccione una nacionalidad...</option>
                                                        <?php foreach ($nacionalities as $key => $value): ?>
                                                            <option value="<?= htmlspecialchars($key) ?>">
                                                                <?= htmlspecialchars($value) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-nationality"></small>
                                                </div>

                                                <!-- Estado Civíl -->
                                                <div class="col-sm-3">
                                                    <label for="civil_status" class="text-gray-600 font-weight-bold small">Estado Civíl</label>
                                                    <select class="form-control select2 form-control-user" id="civil_status" name="civil_status">
                                                        <option value="">Seleccione un estado...</option>
                                                        <?php foreach ($civilStatus as $key => $value): ?>
                                                            <option value="<?= htmlspecialchars($key) ?>">
                                                                <?= htmlspecialchars($value) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-civil_status"></small>
                                                </div>

                                                <!-- Sueldo -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Sueldo</label>
                                                    <input type="text" class="form-control form-control-user" id="salary" name="salary" placeholder="100.000" inputmode="numeric" autocomplete="off">
                                                    <small class="text-danger" id="error-salary"></small>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <!-- AFP -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">AFP</label>
                                                    <select class="form-control select2 form-control-user" id="afp" name="afp">
                                                        <option value="">Seleccione una AFP...</option>
                                                        <?php foreach ($afp as $key => $value): ?>
                                                            <option value="<?= htmlspecialchars($key) ?>">
                                                                <?= htmlspecialchars($value) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-afp"></small>
                                                </div>

                                                <!-- Previsión -->
                                                <div class="col-sm-3">
                                                    <label class="text-gray-600 font-weight-bold small">Previsión</label>
                                                    <select class="form-control select2 form-control-user" id="prevision" name="prevision">
                                                        <option value="">Seleccione una Previsión...</option>
                                                        <?php foreach ($prevision as $key => $value): ?>
                                                            <option value="<?= htmlspecialchars($key) ?>">
                                                                <?= htmlspecialchars($value) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-danger" id="error-prevision"></small>
                                                </div>
                                            </div>

                                            <button id="loadBtn" type="button" class="btn btn-primary btn-sm btn-user" onclick="saveNewContract()">
                                                <span id="loadBtnText"><i class="fas fa-check-circle mr-2"></i>Generar</span>
                                                <span id="loadBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                            </button>
                                            <button type="reset" class='btn btn-warning btn-sm btn-user' onclick='location.href=window.location.href'><i class='fas fa-eraser'></i>Limpiar</button>
                                        </form>
                                    </div>
                                </div>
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
var regiones = <?= json_encode($regiones, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

var searchUser = function () {
  const user = $('#run').select2('data')[0];

  if (!user || user.id === '-') {
    Swal.fire('Atención', 'Debe seleccionar un trabajador.', 'warning');
    return;
  }

  $('#userDetails').hide();
  $('#loader').show();

  // Simulación de procesamiento
  setTimeout(function() {
    $('#detail-run').text(user.run || user.id);
    $('#detail-name').text(user.name || '-');
    $('#detail-lastname').text(user.last_name || '-');
    $('#detail-email').text(user.email || '-');

    $('#loader').hide();
    $('#userDetails').slideDown();

  }, 500);
}

/* Restringe el numero de telefono a 9 numeros */
function limitarTelefono(input) {
  // Elimina cualquier caracter no numérico
  input.value = input.value.replace(/\D/g, '');

  // Limita a 9 caracteres
  if (input.value.length > 9) {
    input.value = input.value.slice(0, 9);
  }
}

const regionesComunas = <?= json_encode(
    $regiones,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
); ?>;

const salaryInput = document.getElementById('salary');

salaryInput.addEventListener('input', function () {
  // Eliminar todo excepto números
  let value = this.value.replace(/\D/g, '');

  // Agregar separador de miles
  if (value !== '') {
    value = Number(value).toLocaleString('es-CL');
  }

  this.value = value;
});


$(document).ready(function () {
  $('#run').select2({
    allowClear: true,
    tags: false,
    width: '100%',
    ajax: {
      url: '../controllers/userJsonController.php',
      method: 'POST',
      dataType: 'json',
      delay: 250,
      data: function (params) {
        return {
          search: params.term /* Lo que escribe el usuario */
        };
      },
      processResults: function (data) {
        return {
          results: data
        };
      },
      cache: true
    }
  });

  $('#region, #commune').select2({
    width: '100%'
  });

  $('#region').on('change', function () {
    const region = $(this).val();
    const commune = $('#commune');

    commune.empty();

    if (region === '-' || !region) {
      commune.append(new Option('Seleccione una comuna...', '-'));
      commune.prop('disabled', true);
    } else {
      commune.append(new Option('Seleccione una comuna...', '-'));
      regionesComunas[region].forEach(function (comuna) {
        commune.append(new Option(comuna, comuna));
      });

      commune.prop('disabled', false);
    }

    commune.val('-').trigger('change.select2');

    $('#error-region, #error-commune').text('');
  });
});
</script>

