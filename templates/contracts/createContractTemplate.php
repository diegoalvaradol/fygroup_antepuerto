
<?php

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Language;

class ContractTemplate
{
    /**
     * Construir el contrato laboral diario.
     *
     * @param array $data
     * @return PhpWord
     */
    public static function build($data)
    {
        $phpWord = new PhpWord();

        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $phpWord->getSettings()->setThemeFontLang(
            new Language('es-CL')
        );

        $section = $phpWord->addSection([
            'marginTop' => 750,
            'marginBottom' => 800,
            'marginLeft' => 1700,
            'marginRight' => 1700,
        ]);

        // --------------------------------------------------
        // ESTILOS
        // --------------------------------------------------
        $normal = [
            'name' => 'Arial',
            'size' => 10,
        ];

        $bold = [
            'name' => 'Arial',
            'size' => 10,
            'bold' => true,
        ];

        $title = [
            'name' => 'Arial',
            'size' => 12,
            'bold' => true,
        ];

        $paragraph = [
            'alignment' => Jc::BOTH,
            'spaceAfter' => 100,
            'lineHeight' => 1.15,
        ];

        $center = [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 120,
        ];

        // --------------------------------------------------
        // DATOS
        // --------------------------------------------------
        $get = function ($key, $default = '') use ($data) {
            return isset($data[$key]) ? trim((string) $data[$key]) : $default;
        };

        $employer = defined('CONTRACT_EMPLOYER') ? CONTRACT_EMPLOYER : [];
        $employerName = isset($employer['name']) ? $employer['name'] : 'FY GROUP SPA';
        $employerRut = isset($employer['rut']) ? $employer['rut'] : '';
        $representative = isset($employer['representative']) ? $employer['representative'] : '';
        $representativeRut = isset($employer['representative_rut']) ? $employer['representative_rut'] : '';
        $employerAddress = isset($employer['address']) ? $employer['address'] : '';
        $employerCommune = isset($employer['commune']) ? $employer['commune'] : '';
        $contractCity = isset($employer['city']) ? $employer['city'] : 'Coquimbo';

        $name = $get('name');
        $lastname = $get('lastname');
        $run = $get('run');
        $birthday = $get('birthday');

        $nationality = $get('nationality');
        $address = $get('address');
        $commune = $get('commune');
        $region = $get('region');

        $position = $get('position');
        $start = $get('start');
        $end = $get('end');

        $salary = $get('salary');

        $afp = $get('afp');
        $prevision = $get('prevision');

        $contractDate = $get('contract_date', date('d/m/Y'));

        $date = DateTime::createFromFormat('d/m/Y', $contractDate);

        if ($date !== false) {
            $months = [
                1 => 'enero',
                2 => 'febrero',
                3 => 'marzo',
                4 => 'abril',
                5 => 'mayo',
                6 => 'junio',
                7 => 'julio',
                8 => 'agosto',
                9 => 'septiembre',
                10 => 'octubre',
                11 => 'noviembre',
                12 => 'diciembre',
            ];

            $contractDate = $date->format('d') . ' de ' . $months[(int) $date->format('n')] . ' del ' . $date->format('Y');
        }

        $contractNumber = $get('contract_number');

        // Los importes de la tabla son independientes.
        // Si el formulario no los envía, se dejan vacíos.
        $turnValue = $get('turn_value');
        $mobilization = $get('mobilization');
        $taxable = $get('taxable');
        $healthAmount = $get('health_amount');
        $afpAmount = $get('afp_amount');

        // --------------------------------------------------
        // FORMATO DE DINERO
        // --------------------------------------------------
        $money = function ($value) {
            if ($value === '') {
                return '';
            }

            $number = preg_replace('/[^0-9]/', '', $value);

            if ($number === '') {
                return '';
            }

            return '$ ' . number_format((int) $number, 0, ',', '.');
        };

        // --------------------------------------------------
        // ENCABEZADO
        // --------------------------------------------------
        $logo = ROOT_PATH . '/logos/new-logo-fygroup-bg-removed.png';

        if (is_file($logo) && is_readable($logo)) {
            $section->addImage($logo, [
                'width' => 130,
                'height' => 75,
                'alignment' => Jc::LEFT,
                'wrappingStyle' => 'inline',
                'ratio' => true,
                'marginTop' => 0,
                'marginBottom' => 0,
            ]);
        } else {
            error_log('[FYGROUP] No se pudo cargar el logo: ' . $logo);
        }

        $section->addText(
            'Nro. ' . $contractNumber,
            $normal,
            ['alignment' => Jc::END]
        );

        $section->addText(
            'CONTRATO DE TRABAJADOR DIARIO',
            $title,
            $center
        );

        $section->addTextBreak(1);

        // --------------------------------------------------
        // INTRODUCCIÓN
        // --------------------------------------------------
        $intro = $section->addTextRun($paragraph);

        $intro->addText('En ' . $contractCity . ', a ' . $contractDate . ', entre ', $normal);
        $intro->addText($employerName, $bold);
        $intro->addText(' RUT ', $normal);
        $intro->addText($employerRut, $bold);
        $intro->addText(' representada por don ', $normal);
        $intro->addText($representative, $bold);
        $intro->addText(' en su calidad de representante legal, cédula de identidad N.º ', $normal);
        $intro->addText($representativeRut, $bold);
        $intro->addText(', ambos domiciliados en ' . $employerAddress, $normal);

        if (!empty($employerCommune)) {
            $intro->addText(', Comuna ', $normal);
            $intro->addText($employerCommune, $bold);
        }

        $intro->addText(', Ciudad de ' . $contractCity, $normal);
        $intro->addText(', que en adelante se denominará “el empleador”, y don/doña ', $bold);
        $intro->addText($name . ' ' . $lastname, $normal);
        $intro->addText(', de nacionalidad ', $normal);
        $intro->addText($nationality, $bold);
        $intro->addText(', nacido/a el ', $normal);
        $intro->addText($birthday, $bold);
        $intro->addText(', cédula de identidad N.º ', $normal);
        $intro->addText($run, $bold);
        $intro->addText(', domiciliado en calle ', $normal);
        $intro->addText($address, $bold);

        if (!empty($commune)) {
            $intro->addText(', comuna de ', $normal);
            $intro->addText($commune, $bold);
        }

        if (!empty($region)) {
            $intro->addText(', región de ', $normal);
            $intro->addText($region, $bold);
        }

        $intro->addText(
            ', que en adelante se denominará “el trabajador”, se celebra el presente Contrato de Trabajo.',
            $normal
        );

        $section->addTextBreak(1);

        // --------------------------------------------------
        // PRIMERO
        // --------------------------------------------------
        $primero = $section->addTextRun($paragraph);

        $primero->addText('PRIMERO: ', $bold);

        $primero->addText(
            'El trabajador deberá confeccionar o elaborar las/los siguientes: ',
            $normal
        );

        $primero->addText($position, $bold);

        $primero->addText(
            '. En las faenas del ',
            $normal
        );

        $primero->addText(
            'Terminal Extraportuario del Panul de Coquimbo ubicada en Panul, Coquimbo.',
            $bold
        );

        $primero->addText(
            ' Sin perjuicio de lo anterior, otras labores similares que sean necesarias para el buen funcionamiento de la empresa, ello de conformidad al artículo 12 del Código del Trabajo.',
            $normal
        );

        // --------------------------------------------------
        // SEGUNDO
        // --------------------------------------------------
        $second = $section->addTextRun($paragraph);
        $second->addText('SEGUNDO: ', $bold);

        $second->addText(
            'La jornada ordinaria de trabajo se realizará en el siguiente horario, ' .
            'ello con media hora de colación, no imputable a la jornada de trabajo.',
            $normal
        );

        // --------------------------------------------------
        // HORARIO DE TRABAJO
        // --------------------------------------------------
        $section->addTextBreak(1);

        $tableStyle = [
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'alignment' => Jc::CENTER,
            'layout' => 'fixed',
            'width' => 6200,
            'unit' => 'dxa',
            'cellMargin' => 0,
        ];

        $table = $section->addTable($tableStyle);

        $cellBase = [
            'valign' => 'center',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
        ];

        $lineCell = [
            'valign' => 'center',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
        ];

        $centerText = [
            'alignment' => Jc::CENTER,
            'spaceBefore' => 0,
            'spaceAfter' => 0,
        ];

        // PRIMERA LÍNEA
        $table->addRow(300);
        $table->addCell(350, $cellBase)->addText('De:', $bold, $centerText);
        $table->addCell(2100, $lineCell)->addText('________________', $normal, $centerText);
        $table->addCell(850, $cellBase)->addText('Hrs a', $bold, $centerText);
        $table->addCell(2100, $lineCell)->addText('________________', $normal, $centerText);
        $table->addCell(800, $cellBase)->addText('Hrs y', $bold, $centerText);

        // SEGUNDA LÍNEA
        $table->addRow(300);
        $table->addCell(350, $cellBase)->addText('De:', $bold, $centerText);
        $table->addCell(2100, $lineCell)->addText('________________', $normal, $centerText);
        $table->addCell(850, $cellBase)->addText('Hrs a', $bold, $centerText);
        $table->addCell(2100, $lineCell)->addText('________________', $normal, $centerText);
        $table->addCell(800, $cellBase)->addText('Hrs', $bold, $centerText);

        $section->addTextBreak(2);

        // --------------------------------------------------
        // TERCERO
        // --------------------------------------------------
        $third = $section->addTextRun($paragraph);
        $third->addText('TERCERO: ', $bold);

        $third->addText(
            'Se deja expresa constancia que el trabajo se desempeña en una jornada ' .
            'exceptuada de descanso semanal, ello de conformidad a lo establecido por los números 3 y 4 ' .
            'del artículo 38 del código del trabajo.',
            $normal
        );

        // --------------------------------------------------
        // CUARTO
        // --------------------------------------------------
        $fourth = $section->addTextRun($paragraph);
        $fourth->addText('CUARTO: ', $bold);

        $fourth->addText(
            'El trabajador tendrá una remuneración bruta de ' .
            $money($salary) .
            '.- pesos chilenos por turno o jornada respecto del cual se acuerda del presente contrato.',
            $normal
        );

        // --------------------------------------------------
        // QUINTO
        // --------------------------------------------------
        $fifth = $section->addTextRun($paragraph);
        $fifth->addText('QUINTO: ', $bold);

        $fifth->addText(
            'En atención a la duración del presente trabajo, se entenderá incluida en la remuneración ' .
            'que se ha convenido con el trabajador todo lo que a éste debe pagarse por feriado y demás derechos ' .
            'que devenguen en proporción al tiempo servicio., ello de conformidad con lo establecido por el inciso 4° ' .
            'del artículo 44 del código del trabajo.',
            $normal
        );

        // --------------------------------------------------
        // SEXTO
        // --------------------------------------------------
        $sixth = $section->addTextRun($paragraph);
        $sixth->addText('SEXTO: ', $bold);

        $sixth->addText(
            'Todas las sumas que corresponden percibir al trabajador quedaran sujetas a las deducciones ' .
            'pertinentes que correspondan por concepto de imposiciones previsionales, impuesto que por cualquier ' .
            'otro concepto disponga o autoricen las leyes.',
            $normal
        );

        // --------------------------------------------------
        // SÉPTIMO
        // --------------------------------------------------
        $contractDuration = $get('contract_duration', 'fijo');

        $seventh = $section->addTextRun($paragraph);
        $seventh->addText('SÉPTIMO: ', $bold);

        $seventh->addText(
            'Las partes contratantes acuerdan que la duración del presente contrato de trabajo será por plazo ' .
            $contractDuration .
            ' y perdurará el turno o jornada para la cual se contrata el trabajador.',
            $normal
        );

        // --------------------------------------------------
        // OCTAVO
        // --------------------------------------------------
        $eighth = $section->addTextRun($paragraph);
        $eighth->addText('OCTAVO: ', $bold);

        $eighth->addText(
            'Se deja expresa constancia que el presente contrato de trabajo se ha firmado en tres ejemplares, ' .
            'declarando expresamente el trabajador recibir uno de ellos en este acto.',
            $normal
        );

        // --------------------------------------------------
        // NOVENO
        // --------------------------------------------------
        $ninth = $section->addTextRun($paragraph);
        $ninth->addText('NOVENO: ', $bold);

        $ninth->addText(
            'Se deja constancia que el trabajador ha sido informado por parte del empleador acerca de los ' .
            'riesgos que conlleva o pueden implicar los servicios acordados y las faenas para las cuales ha sido contratado.',
            $normal
        );

        // --------------------------------------------------
        // DÉCIMO
        // --------------------------------------------------
        $tenth = $section->addTextRun($paragraph);
        $tenth->addText('DÉCIMO: ', $bold);

        $tenth->addText(
            'Se deja constancia que el trabajador comenzó a prestar servicios para el empleador con fecha ',
            $normal,
        );

        $tenth->addText(
            $start,
            $bold,
        );

        $tenth->addText(
            ' hasta ',
            $normal
        );

        $tenth->addText(
            $end,
            $bold,
        );

        $tenth->addText(
            ', los cuales duraran por la jornada o turno para el cual ha sido contratado el trabajador.',
            $normal,
        );

        $section->addTextBreak(1);

        // --------------------------------------------------
        // CIERRE
        // --------------------------------------------------
        $section->addText(
            'Para constancia y señal de conformidad firman las partes, quedando el original en poder del EMPLEADOR ' .
            'y la copia para el TRABAJADOR.',
            $normal,
            $paragraph
        );

        $section->addTextBreak(1);

        // --------------------------------------------------
        // PREVISIÓN
        // --------------------------------------------------
        $section->addText(
            'PREVISION: ' . $prevision . '                         AFP: ' . $afp,
            $bold,
            ['spaceAfter' => 250]
        );

        // --------------------------------------------------
        // TABLA DE REMUNERACIONES
        // --------------------------------------------------
        $table = $section->addTable([
            'borderSize' => 0,
            'cellMargin' => 80,
            'alignment' => Jc::START,
        ]);

        $rows = [
            ['VALOR TURNO BRUTO', $money($turnValue)],
            ['MOVILIZACIÓN', $money($mobilization)],
            ['IMPONIBLE', $money($taxable)],
            ['PREVISION', $money($healthAmount)],
            ['AFP', $money($afpAmount)],
        ];

        foreach ($rows as $row) {
            $table->addRow();

            $table->addCell(4500)->addText($row[0], $bold);
            $table->addCell(2500)->addText($row[1], $normal);
        }

        $section->addTextBreak(2);

        // --------------------------------------------------
        // FIRMAS
        // --------------------------------------------------
        $section->addTextBreak(3);

        $section->addText(
            '________________________________',
            $normal,
            $center
        );

        $section->addText(
            'FIRMA DEL TRABAJADOR CONTRATO',
            $bold,
            $center
        );

        $section->addTextBreak(3);

        $section->addText(
            '________________________________',
            $normal,
            $center
        );

        $section->addText(
            'FIRMA DEL TRABAJADOR FINIQUITO',
            $bold,
            $center
        );

        $section->addTextBreak(3);

        $section->addText(
            '________________________________',
            $normal,
            $center
        );

        $section->addText(
            'FIRMA EMPLEADOR',
            $bold,
            $center
        );

        return $phpWord;
    }
}
