
<?php

require_once __DIR__ . '/../config/contract_config.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/includes.php';
require_once ROOT_PATH . '/templates/contracts/createContractTemplate.php';

class contract extends iQuery
{
    protected string $table = 'app_contracts';
    protected string $primaryKey = 'id';

    public $id = 'id';
    public $parentid = 'parent_id';
    public $version = 'version';
    public $run = 'run';
    public $employeename = 'employee_name';
    public $employeelastname = 'employee_lastname';
    public $contracttype = 'contract_type';
    public $startdate = 'start_date';
    public $enddate = 'end_date';
    public $position = 'position';
    public $salary = 'salary';
    public $contractdata = 'contract_data';
    public $docxfile = 'docx_file';
    public $pdffile = 'pdf_file';
    public $status = 'status';
    public $createdby = 'created_by';
    public $createdat = 'created_at';

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    // ==========================================
    // GENERAR CONTRATO
    // ==========================================

    /**
     * Generar contrato Word + PDF y registrar en BD.
     *
     * @param array $contractData
     * @param int $createdBy
     * @return array
     */
    public function createContract($contractData, $createdBy)
    {
        $docxFile = null;
        $pdfFile = null;
        $transactionStarted = false;

        $db = $this->db;

        try {
            // ==========================================
            // 1. VALIDACIONES
            // ==========================================
            if (!is_array($contractData)) {
                throw new Exception(
                    'Los datos del contrato no son válidos.'
                );
            }

            if (!class_exists('\PhpOffice\PhpWord\PhpWord')) {
                throw new Exception(
                    'PHPWord no está instalado.'
                );
            }

            if (!class_exists('ContractTemplate')) {
                throw new Exception(
                    'No se pudo cargar el generador del contrato.'
                );
            }

            if (!isset(CONTRACT_EMPLOYER['name']) || !isset(CONTRACT_EMPLOYER['rut']) || empty(CONTRACT_EMPLOYER['name']) || empty(CONTRACT_EMPLOYER['rut'])) {
                throw new Exception(
                    'Faltan datos de configuración del empleador.'
                );
            }

            $requiredFields = [
                'run',
                'name',
                'lastname',
                'start',
                'position',
                'salary',
            ];

            foreach ($requiredFields as $field) {
                if (!isset($contractData[$field]) || trim((string) $contractData[$field]) === '') {
                    throw new Exception(
                        'Falta completar el campo: ' . $field
                    );
                }
            }

            // ==========================================
            // 2. VALIDAR SUELDO
            // ==========================================
            // Permite recibir 1000000 o 1.000.000
            $salaryRaw = preg_replace(
                '/[^0-9]/',
                '',
                (string) $contractData['salary']
            );

            if ($salaryRaw === '' || (int) $salaryRaw <= 0) {
                throw new Exception(
                    'El sueldo ingresado no es válido.'
                );
            }

            $salaryValue = (int) $salaryRaw;

            $salaryFormatted = number_format(
                $salaryValue,
                0,
                ',',
                '.'
            );

            // ==========================================
            // 3. FECHAS
            // ==========================================
            $startDate = $this->formatDate($contractData['start']);
            $endDate = !empty($contractData['end']) ? $this->formatDate($contractData['end']) : '';
            $birthday = $this->formatDate($contractData['birthday']);

            // ==========================================
            // 4. ALMACENAMIENTO
            // ==========================================
            $this->validateStorage();

            // ==========================================
            // 5. NOMBRES DE ARCHIVOS
            // ==========================================
            $token = bin2hex(random_bytes(12));

            $docxName = 'contrato_' . $this->getValue($contractData, 'name') . '_' . $this->getValue($contractData, 'lastname') . '_' . $this->getValue($contractData, 'seasons') . '_' . $token . '.docx';
            $pdfName = 'contrato_' . $this->getValue($contractData, 'name') . '_' . $this->getValue($contractData, 'lastname') . '_' . $this->getValue($contractData, 'seasons') . '_' . $token . '.pdf';

            $docxFile = CONTRACT_DOCX_PATH . $docxName;
            $pdfFile = CONTRACT_PDF_PATH . $pdfName;

            // ==========================================
            // 6. PREPARAR DATOS DEL DOCUMENTO
            // ==========================================
            $values = [
                // Trabajador
                'run' => $this->getValue($contractData, 'run'),
                'name' => $this->getValue($contractData, 'name'),
                'lastname' => $this->getValue($contractData, 'lastname'),
                'email' => $this->getValue($contractData, 'email'),
                'cellphone' => $this->getValue($contractData, 'cellphone'),
                'address' => $this->getValue($contractData, 'address'),
                'region' => $this->getValue($contractData, 'region'),
                'commune' => $this->getValue($contractData, 'commune'),
                'birthday' => $birthday,

                // Contrato
                'start' => $startDate,
                'end' => $endDate,
                'seasons' => $this->getValue($contractData, 'seasons'),
                'position' => $this->getValue($contractData, 'position'),
                'nationality' => $this->getValue($contractData, 'nationality'),
                'civil_status' => $this->getValue($contractData, 'civil_status'),
                'salary' => $salaryFormatted,

                // Datos adicionales
                'contract_number' => $this->getValue($contractData, 'contract_number'),
                'contract_duration' => $this->getValue($contractData, 'contract_duration', 'fijo'),

                // Valores independientes de la tabla
                'turn_value' => $this->getValue($contractData, 'turn_value'),
                'mobilization' => $this->getValue($contractData, 'mobilization'),
                'taxable' => $this->getValue($contractData, 'taxable'),
                'health_amount' => $this->getValue($contractData, 'health_amount'),
                'afp_amount' => $this->getValue($contractData, 'afp_amount'),

                // Previsión
                'afp' => $this->getValue($contractData, 'afp'),
                'prevision' => $this->getValue($contractData, 'prevision'),

                // Empleador
                'employer_name' => $this->getEmployerValue('name'),
                'employer_rut' => $this->getEmployerValue('rut'),
                'employer_address' => $this->getEmployerValue('address'),
                'employer_rep' => $this->getEmployerValue('representative'),
                'employer_rep_rut' => $this->getEmployerValue('representative_rut'),
                'contract_city' => $this->getEmployerValue('city'),

                // Fecha de celebración
                'contract_date' => date('d/m/Y'),
            ];

            // ==========================================
            // 7. GENERAR DOCUMENTO WORD
            // ==========================================
            $phpWord = ContractTemplate::build($values);

            if (!$phpWord instanceof \PhpOffice\PhpWord\PhpWord) {
                throw new Exception(
                    'No se pudo construir el documento Word.'
                );
            }

            $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');

            $writer->save($docxFile);

            unset($writer);
            unset($phpWord);

            if (!is_file($docxFile) || filesize($docxFile) <= 0) {
                throw new Exception(
                    'No se pudo generar el documento Word.'
                );
            }

            // ==========================================
            // 8. CONVERTIR WORD A PDF
            // ==========================================
            $this->convertToPdf($docxFile, $pdfFile);

            // ==========================================
            // 9. PREPARAR REGISTRO
            // ==========================================
            $contractType = $this->getValue($contractData, 'contract_type', 'laboral');
            $jsonData = json_encode($contractData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($jsonData === false) {
                throw new Exception(
                    'No se pudieron codificar los datos del contrato.'
                );
            }

            // ==========================================
            // 10. REGISTRAR EN BASE DE DATOS
            // ==========================================
            $db->beginTransaction();
            $transactionStarted = true;

            $sql = '
                INSERT INTO app_contracts (
                    parent_id,
                    version,
                    run,
                    employee_name,
                    employee_lastname,
                    contract_type,
                    start_date,
                    end_date,
                    position,
                    salary,
                    contract_data,
                    docx_file,
                    pdf_file,
                    created_by,
                    created_at
                ) VALUES (
                    NULL,
                    1,
                    :run,
                    :employee_name,
                    :employee_lastname,
                    :contract_type,
                    :start_date,
                    :end_date,
                    :position,
                    :salary,
                    :contract_data,
                    :docx_file,
                    :pdf_file,
                    :created_by,
                    NOW()
                )
            ';

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':run' => $contractData['run'],
                ':employee_name' => $contractData['name'],
                ':employee_lastname' => $contractData['lastname'],
                ':contract_type' => $contractType,

                // Guardar las fechas originales para MySQL
                ':start_date' => $contractData['start'],
                ':end_date' => !empty($contractData['end']) ? $contractData['end'] : null,
                ':position' => $contractData['position'],
                ':salary' => $salaryValue,
                ':contract_data' => $jsonData,
                ':docx_file' => $docxName,
                ':pdf_file' => $pdfName,
                ':created_by' => $createdBy,
            ]);

            $contractId = (int) $db->lastInsertId();

            if ($contractId <= 0) {
                throw new Exception(
                    'No se pudo registrar el contrato.'
                );
            }

            $db->commit();

            $transactionStarted = false;

            // ==========================================
            // 11. RESPUESTA
            // ==========================================
            return [
                'id' => $contractId,
                'version' => 1,
                'download_word' => '../controllers/contractFile.php?id=' . $contractId . '&type=docx',
                'preview_pdf' => '../controllers/contractFile.php?id=' . $contractId . '&type=pdf&inline=1',
            ];
        } catch (Throwable $e) {
            // ------------------------------------------
            // ROLLBACK
            // ------------------------------------------
            if ($transactionStarted && $db->inTransaction()) {
                $db->rollBack();
            }

            // ------------------------------------------
            // ELIMINAR WORD
            // ------------------------------------------
            if ($docxFile && is_file($docxFile)) {
                @unlink($docxFile);
            }

            // ------------------------------------------
            // ELIMINAR PDF
            // ------------------------------------------
            if ($pdfFile && is_file($pdfFile)) {
                @unlink($pdfFile);
            }

            // ------------------------------------------
            // REGISTRAR ERROR
            // ------------------------------------------
            error_log(
                '[CONTRACT MODEL] ' .
                $e->getMessage() .
                ' | Archivo: ' . $e->getFile() .
                ' | Línea: ' . $e->getLine()
            );

            throw $e;
        }
    }

    // ==========================================
    // ALMACENAMIENTO
    // ==========================================
    /**
     * Validar directorios de almacenamiento.
     */
    private function validateStorage()
    {
        $directories = [
            CONTRACT_DOCX_PATH,
            CONTRACT_PDF_PATH,
            CONTRACT_TEMP_PATH,
        ];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new Exception(
                        'No se pudo crear el directorio: ' . $directory
                    );
                }
            }

            if (!is_writable($directory)) {
                throw new Exception(
                    'Sin permisos de escritura: ' . $directory
                );
            }
        }
    }

    // ==========================================
    // CONVERSIÓN PDF
    // ==========================================

    /**
     * Convertir DOCX a PDF mediante LibreOffice.
     *
     * @param string $docxPath
     * @param string $pdfPath
     * @return bool
     */
    private function convertToPdf($docxPath, $pdfPath)
    {
        if (!function_exists('exec')) {
            throw new Exception(
                'La función exec no está disponible en PHP.'
            );
        }

        if (!defined('LIBREOFFICE_BIN') || !is_file(LIBREOFFICE_BIN) || !is_executable(LIBREOFFICE_BIN)) {
            throw new Exception(
                'LibreOffice no está disponible o no es ejecutable.'
            );
        }

        if (!is_file($docxPath)) {
            throw new Exception(
                'No se encuentra el documento Word para convertir.'
            );
        }

        $outputDir = dirname($pdfPath);

        $profile = CONTRACT_TEMP_PATH . 'lo_' . bin2hex(random_bytes(8));

        if (!mkdir($profile, 0700, true)) {
            throw new Exception(
                'No se pudo crear el perfil temporal de LibreOffice.'
            );
        }

        $generatedPdf = $outputDir . DIRECTORY_SEPARATOR .
            pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';

        if (is_file($generatedPdf)) {
            @unlink($generatedPdf);
        }

        $command =
            escapeshellarg(LIBREOFFICE_BIN) .
            ' --headless' .
            ' -env:UserInstallation=' .
            escapeshellarg('file://' . $profile) .
            ' --convert-to pdf' .
            ' --outdir ' .
            escapeshellarg($outputDir) .
            ' ' .
            escapeshellarg($docxPath) .
            ' 2>&1';

        $output = [];
        $exitCode = 0;

        exec($command, $output, $exitCode);

        // Eliminar perfil temporal y su contenido
        $this->removeDirectory($profile);

        if ($exitCode !== 0 || !is_file($generatedPdf) || filesize($generatedPdf) <= 0) {
            throw new Exception(
                'Error convirtiendo DOCX a PDF: ' .
                implode(' ', $output)
            );
        }

        if ($generatedPdf !== $pdfPath) {
            if (!rename($generatedPdf, $pdfPath)) {
                throw new Exception(
                    'No se pudo guardar el PDF generado.'
                );
            }
        }

        return true;
    }

    /**
     * Eliminar directorio temporal recursivamente.
     *
     * @param string $directory
     * @return void
     */
    private function removeDirectory($directory)
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }

    // ==========================================
    // CONSULTAS
    // ==========================================

    /**
     * Consultar contrato por ID.
     *
     * @param int $id
     * @return array|null
     */
    public function findContract($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return null;
        }

        $sql = 'SELECT * FROM app_contracts WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Listar contratos.
     *
     * @param string $search
     * @return array
     */
    public function getAll($search = '')
    {
        $sql = 'SELECT * FROM app_contracts WHERE run LIKE :search_run OR employee_name LIKE :search_name OR employee_lastname LIKE :search_lastnameORDER BY created_at DESC';
        $stmt = $this->db->prepare($sql);
        $search = '%' . $search . '%';

        $stmt->execute([
            ':search_run' => $search,
            ':search_name' => $search,
            ':search_lastname' => $search,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // UTILIDADES
    // ==========================================

    /**
     * Obtener valor seguro del formulario.
     *
     * @param array $data
     * @param string $key
     * @param string $default
     * @return string
     */
    private function getValue($data, $key, $default = '')
    {
        return isset($data[$key]) ? trim((string) $data[$key]) : $default;
    }

    /**
     * Obtener configuración del empleador.
     *
     * @param string $key
     * @return string
     */
    private function getEmployerValue($key)
    {
        return isset(CONTRACT_EMPLOYER[$key]) ? CONTRACT_EMPLOYER[$key] : '';
    }

    /**
     * Formatear fecha para el documento.
     *
     * @param string $date
     * @return string
     */
    private function formatDate($date)
    {
        if (empty($date)) {
            return '';
        }

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            throw new Exception(
                'Fecha no válida: ' . $date
            );
        }

        return date('d/m/Y', $timestamp);
    }

    public function findByUser($run)
    {
        $query = 'SELECT * FROM app_users WHERE run = :run';
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':run', $run, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $name = $result['name'] . ' ' . $result['last_name'];

        return $name;
    }

    public function getTableContract()
    {
        $count = 0;
        $tr = '';

        $query = "SELECT * FROM $this->table ORDER BY id ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $thead = "<thead style='color:white; top:0; z-index:1;'>";
        $thead .= '<tr>';
        $thead .= '<th>Id</th>';
        $thead .= '<th>R.U.N</th>';
        $thead .= '<th>Nombre</th>';
        $thead .= '<th>Apellido</th>';
        $thead .= '<th>Tipo Contrato</th>';
        $thead .= '<th>Desde</th>';
        $thead .= '<th>Hasta</th>';
        $thead .= '<th>Cargo</th>';
        $thead .= '<th>Creado por</th>';
        $thead .= '<th>Acciones</th>';
        $thead .= '</tr>';
        $thead .= '</thead><tbody>';

        foreach ($result as $data) {
            $startDate = formatDate($data[$this->startdate], 'd-m-Y');
            $endDate = formatDate($data[$this->enddate], 'd-m-Y');
            $btnDownload = "<button class='btn btn-success btn-sm' onclick=\"downloadContract('{$data[$this->id]}')\"><i class='fas fa-download'></i> Descargar</button>";
            $btnView = "<button class='btn btn-info btn-sm' onclick=\"viewContract('{$data[$this->id]}')\"><i class='fas fa-eye'></i> Ver</button>";

            $tr .= '<tr>';
            $tr .= "<td>{$data[$this->id]}</td>";
            $tr .= "<td>{$data[$this->run]}</td>";
            $tr .= "<td>{$data[$this->employeename]}</td>";
            $tr .= "<td>{$data[$this->employeelastname]}</td>";
            $tr .= "<td>{$data[$this->contracttype]}</td>";
            $tr .= "<td>{$startDate}</td>";
            $tr .= "<td>{$endDate}</td>";
            $tr .= "<td>{$data[$this->position]}</td>";
            $tr .= '<td>' . $this->findByUser($data[$this->createdby]) . '</td>';
            $tr .= "<td>{$btnView} {$btnDownload}</td>";
            $tr .= '</tr>';

            $count++;
        }

        $table = "
            <div class='row'>
                <div class='col-lg-12'>
                    <div class='d-flex justify-content-between align-items-center mb-3 flex-wrap'>
                        <div>
                            <h1 class='h3 mb-1 text-gray-800 d-inline'>
                                Listado
                            </h1>

                            <em>
                                (Total: <span id='totalContracts'>" . number_format($count, 0, ',', '.') . "</span>)
                            </em>
                        </div>

                        <div class='input-search'>
                            <i class='fas fa-search'></i>
                            <input type='text' id='searchTableContracts' placeholder='Buscar por nombre' class='form-control form-control-sm'>
                        </div>
                    </div>

                    <div class='card shadow mb-4'>
                        <div class='table-responsive' style='width:100%; max-height:500px; overflow:auto; border:1px solid #dee2e6; border-radius:12px;'>
                            <table id='contractTable' class='table' style='min-width:1200px; white-space:nowrap; border-collapse:separate; border-spacing:0;'>
                                $thead
                                $tr
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.getElementById('searchTableContracts').addEventListener('keyup', function() {
                    let filter = this.value.toLowerCase().trim();
                    let rows = document.querySelectorAll('#contractTable tbody tr');
                    let visibleCount = 0;

                    rows.forEach(row => {
                        const text = (
                        (row.cells[1]?.innerText || '') + ' ' +
                        (row.cells[2]?.innerText || '')
                        ).toLowerCase();

                        let match = text.includes(filter);

                        if (filter.includes(' ')) {
                        const words = filter.split(' ').filter(Boolean);
                        match = words.every(w => text.includes(w));
                        }

                        row.style.display = match ? '' : 'none';

                        if (match) visibleCount++;
                    });

                    document.getElementById('totalContracts').innerText = visibleCount;
                });
            </script>
        ";

        return $table;
    }
}
