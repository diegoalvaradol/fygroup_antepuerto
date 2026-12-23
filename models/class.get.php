<?php

declare(strict_types=1);
class get
{
    /**
     * Method arrayItemTracking //Item de tracking
     *
     * @return array
     */
    public static function arrayItemTracking()
    {
        $items = [
          1 => 'Despacho Vacio',
          2 => 'Frontera Ida',
          3 => 'Planta Cliente',
          4 => 'Despacho Planta Cliente',
          5 => 'Frontera Vuelta',
          6 => 'Antepuerto (Ingreso)',
          7 => 'Antepuerto (Salida)',
          8 => 'Stacking',
          9 => 'Zarpe',
          10 => 'Destino',
        ];

        return $items;
    }

    /**
     * Method arrayTypeOuterPort //Tipo de carga en antepuerto (Contenedor o Termo)
     *
     * @return array
     */
    public static function arrayTypeOuterPort()
    {
        $typeCharge = [
          1 => 'Contenedor',
          2 => 'Termo',
        ];

        return $typeCharge;
    }

    /**
     * Method getDivisionName //Devuelve el nombre de la División
     *
     * @return String
     */
    public static function getDivisionName()
    {
        $typesDivision = [
          'fy' => 'Personal FYGroup',
          'terminal' => 'Terminal',
          'shipper' => 'Naviera',
        ];

        return $typesDivision;
    }

    /**
     * Method arrayYesNo //Array Si/No
     *
     * @return String
     */
    public static function arrayYesNo()
    {
        $arrayYesNo = [
          1 => 'Si',
          0 => 'No',
        ];

        return $arrayYesNo;
    }

    /**
     * Method arrayShifts //Array de turnos portuarios
     *
     * @return String
     */
    public static function arrayShifts()
    {
        $arrayShifts = [
          '08:00 - 15:30' => '1° Turno',
          '15:30 - 23:00' => '2° Turno',
          '23:00 - 08:00' => '3° Turno',
        ];

        return $arrayShifts;
    }

    /**
     * Method arrayShifts //Array de turnos portuarios
     *
     * @return void
     */
    public static function arrayShiftsFamesa()
    {
        $arrayShiftsFamesa = [
          '08:00 - 20:00' => '1° Turno',
          '20:00 - 08:00' => '2° Turno',
        ];

        return $arrayShiftsFamesa;
    }

    /**
     * Method arraySeasons //Array de temporadas
     *
     * @return Object
     */
    public static function arraySeasons()
    {
        $arraySeasons = [
            [
                'start' => '2025-01-01',
                'end' => '2025-03-31',
                'label' => 'Temporada 24/25',
                'season' => 'summer',
            ],
            [
                'start' => '2025-05-01',
                'end' => '2025-08-15',
                'label' => 'Cítricos 2025',
                'season' => 'citrus',
            ],
            [
                'start' => '2026-01-01',
                'end' => '2026-02-28',
                'label' => 'Temporada 25/26',
                'season' => 'summer',
            ],
            [
                'start' => '2026-05-08',
                'end' => '2026-07-15',
                'label' => 'Cítricos 2026',
                'season' => 'citrus',
            ],
        ];

        return $arraySeasons;
    }

    /**
     * Method arraySeasonsContract //Array de temporadas para contratos
     *
     * @return Object
     */
    public static function arraySeasonsContract()
    {

        $arraySeasonsContract = [
            [
                'label' => 'Temporada 26-27',
                'season' => 'summer 26-27',
            ],
        ];

        return $arraySeasonsContract;
    }

    /**
     * Method arrayTypeSchedule //Array de turnos portuarios
     *
     * @return void
     */
    public static function arrayTypeSchedule()
    {
        $arrayTypeSchedule = [
          'ARR' => 'Arrivados',
          'DEP' => 'Despachados',
        ];

        return $arrayTypeSchedule;
    }

    /**
     * Method regionesComunas //Array de regiones y comunas
     *
     * @return array
     */
    public static function regionesComunas()
    {
        $arrayRegionesComunas = [
            'Arica y Parinacota' => [
                'Arica',
                'Camarones',
                'General Lagos',
                'Putre',
            ],
            'Tarapacá' => [
                'Alto Hospicio',
                'Camiña',
                'Colchane',
                'Huara',
                'Iquique',
                'Pica',
                'Pozo Almonte',
            ],
            'Antofagasta' => [
                'Antofagasta',
                'Calama',
                'María Elena',
                'Mejillones',
                'Ollagüe',
                'San Pedro de Atacama',
                'Sierra Gorda',
                'Taltal',
                'Tocopilla',
            ],
            'Atacama' => [
                'Alto del Carmen',
                'Caldera',
                'Chañaral',
                'Copiapó',
                'Diego de Almagro',
                'Freirina',
                'Huasco',
                'Tierra Amarilla',
                'Vallenar',
            ],
            'Coquimbo' => [
                'Andacollo',
                'Canela',
                'Combarbalá',
                'Coquimbo',
                'Illapel',
                'La Higuera',
                'La Serena',
                'Los Vilos',
                'Monte Patria',
                'Ovalle',
                'Paihuano',
                'Punitaqui',
                'Río Hurtado',
                'Salamanca',
                'Vicuña',
            ],
            'Valparaíso' => [
                'Algarrobo',
                'Cabildo',
                'Calle Larga',
                'Cartagena',
                'Casablanca',
                'Catemu',
                'Concón',
                'El Quisco',
                'El Tabo',
                'Hijuelas',
                'Isla de Pascua',
                'Juan Fernández',
                'La Calera',
                'La Cruz',
                'La Ligua',
                'Limache',
                'Llaillay',
                'Los Andes',
                'Nogales',
                'Olmué',
                'Panquehue',
                'Papudo',
                'Petorca',
                'Puchuncaví',
                'Putaendo',
                'Quillota',
                'Quilpué',
                'Quintero',
                'Rinconada',
                'San Antonio',
                'San Esteban',
                'San Felipe',
                'Santa María',
                'Santo Domingo',
                'Valparaíso',
                'Villa Alemana',
                'Viña del Mar',
                'Zapallar',
            ],
            'Metropolitana de Santiago' => [
                'Alhué',
                'Buin',
                'Calera de Tango',
                'Cerrillos',
                'Cerro Navia',
                'Colina',
                'Conchalí',
                'Curacaví',
                'El Bosque',
                'El Monte',
                'Estación Central',
                'Huechuraba',
                'Independencia',
                'Isla de Maipo',
                'La Cisterna',
                'La Florida',
                'La Granja',
                'La Pintana',
                'La Reina',
                'Lampa',
                'Las Condes',
                'Lo Barnechea',
                'Lo Espejo',
                'Lo Prado',
                'Macul',
                'Maipú',
                'María Pinto',
                'Melipilla',
                'Ñuñoa',
                'Padre Hurtado',
                'Paine',
                'Pedro Aguirre Cerda',
                'Peñaflor',
                'Peñalolén',
                'Pirque',
                'Providencia',
                'Pudahuel',
                'Puente Alto',
                'Quilicura',
                'Quinta Normal',
                'Recoleta',
                'Renca',
                'San Bernardo',
                'San Joaquín',
                'San José de Maipo',
                'San Miguel',
                'San Pedro',
                'San Ramón',
                'Talagante',
                'Tiltil',
                'Vitacura',
                'Santiago',
            ],
            'Libertador General Bernardo O’Higgins' => [
                'Chépica',
                'Chimbarongo',
                'Codegua',
                'Coinco',
                'Coltauco',
                'Doñihue',
                'Graneros',
                'La Estrella',
                'Las Cabras',
                'Litueche',
                'Lolol',
                'Machalí',
                'Malloa',
                'Marchihue',
                'Mostazal',
                'Nancagua',
                'Navidad',
                'Olivar',
                'Palmilla',
                'Paredones',
                'Peralillo',
                'Peumo',
                'Pichidegua',
                'Pichilemu',
                'Placilla',
                'Pumanque',
                'Quinta de Tilcoco',
                'Rancagua',
                'Rengo',
                'Requínoa',
                'San Fernando',
                'San Vicente',
                'Santa Cruz',
            ],
            'Maule' => [
                'Cauquenes',
                'Chanco',
                'Colbún',
                'Constitución',
                'Curepto',
                'Curicó',
                'Empedrado',
                'Hualañé',
                'Licantén',
                'Linares',
                'Longaví',
                'Maule',
                'Molina',
                'Parral',
                'Pelarco',
                'Pelluhue',
                'Pencahue',
                'Rauco',
                'Retiro',
                'Río Claro',
                'Romeral',
                'Sagrada Familia',
                'San Clemente',
                'San Javier',
                'San Rafael',
                'Talca',
                'Teno',
                'Vichuquén',
                'Villa Alegre',
                'Yerbas Buenas',
            ],
            'Ñuble' => [
                'Bulnes',
                'Chillán',
                'Chillán Viejo',
                'Cobquecura',
                'Coelemu',
                'Coihueco',
                'El Carmen',
                'Ninhue',
                'Ñiquén',
                'Pemuco',
                'Pinto',
                'Portezuelo',
                'Quillón',
                'Quirihue',
                'Ránquil',
                'San Carlos',
                'San Fabián',
                'San Ignacio',
                'San Nicolás',
                'Treguaco',
                'Yungay',
            ],
            'Biobío' => [
                'Alto Biobío',
                'Antuco',
                'Arauco',
                'Cabrero',
                'Cañete',
                'Chiguayante',
                'Concepción',
                'Contulmo',
                'Coronel',
                'Curanilahue',
                'Florida',
                'Hualpén',
                'Hualqui',
                'Laja',
                'Lebu',
                'Los Álamos',
                'Los Ángeles',
                'Lota',
                'Mulchén',
                'Nacimiento',
                'Negrete',
                'Penco',
                'Quilaco',
                'Quilleco',
                'San Pedro de la Paz',
                'San Rosendo',
                'Santa Bárbara',
                'Santa Juana',
                'Talcahuano',
                'Tirúa',
                'Tomé',
                'Tucapel',
                'Yumbel',
            ],
            'La Araucanía' => [
                'Angol',
                'Carahue',
                'Cholchol',
                'Collipulli',
                'Cunco',
                'Curacautín',
                'Curarrehue',
                'Ercilla',
                'Freire',
                'Galvarino',
                'Gorbea',
                'Lautaro',
                'Loncoche',
                'Lonquimay',
                'Los Sauces',
                'Lumaco',
                'Melipeuco',
                'Nueva Imperial',
                'Padre Las Casas',
                'Perquenco',
                'Pitrufquén',
                'Pucón',
                'Purén',
                'Renaico',
                'Saavedra',
                'Temuco',
                'Teodoro Schmidt',
                'Toltén',
                'Traiguén',
                'Victoria',
                'Vilcún',
                'Villarrica',
            ],
            'Los Ríos' => [
                'Corral',
                'Futrono',
                'Lago Ranco',
                'Lanco',
                'La Unión',
                'Los Lagos',
                'Máfil',
                'Mariquina',
                'Paillaco',
                'Panguipulli',
                'Río Bueno',
                'Valdivia',
            ],
            'Los Lagos' => [
                'Ancud',
                'Calbuco',
                'Castro',
                'Chaitén',
                'Chonchi',
                'Cochamó',
                'Curaco de Vélez',
                'Dalcahue',
                'Fresia',
                'Frutillar',
                'Futaleufú',
                'Hualaihué',
                'Llanquihue',
                'Los Muermos',
                'Maullín',
                'Osorno',
                'Palena',
                'Puerto Montt',
                'Puerto Octay',
                'Puerto Varas',
                'Puqueldón',
                'Purranque',
                'Puyehue',
                'Queilén',
                'Quellón',
                'Quemchi',
                'Quinchao',
                'Río Negro',
                'San Juan de la Costa',
                'San Pablo',
            ],
            'Aysén del General Carlos Ibáñez del Campo' => [
                'Aysén',
                'Chile Chico',
                'Cisnes',
                'Cochrane',
                'Coyhaique',
                'Guaitecas',
                'Lago Verde',
                'O’Higgins',
                'Río Ibáñez',
                'Tortel',
            ],
            'Magallanes y de la Antártica Chilena' => [
                'Antártica',
                'Cabo de Hornos',
                'Laguna Blanca',
                'Natales',
                'Porvenir',
                'Primavera',
                'Punta Arenas',
                'Río Verde',
                'San Gregorio',
                'Timaukel',
                'Torres del Paine',
            ],
        ];

        return $arrayRegionesComunas;
    }

    /**
     * Method arrayAFP //Array de AFP de Chile
     *
     * @return array
     */
    public static function arrayAFP()
    {
        $arrayAFP = [
          'Capital' => 'Capital',
          'Cuprum' => 'Cuprum',
          'Habitat' => 'Habitat',
          'Modelo' => 'Modelo',
          'Planvital' => 'Planvital',
          'Provida' => 'Provida',
          'Uno' => 'Uno',
        ];

        return $arrayAFP;
    }

    /**
     * Method arrayPrevision //Array de previsión de Chile
     *
     * @return array
     */
    public static function arrayPrevision()
    {
        $arrayPrevision = [
          'Fonasa' => 'Fonasa',
          'Isapre' => 'Isapre',
        ];

        return $arrayPrevision;
    }

    /**
     * Method arrayCivilStatus //Array de estado civil
     *
     * @return array
     */
    public static function arrayCivilStatus()
    {
        $arrayCivilStatus = [
          'Soltero/a' => 'Soltero/a',
          'Casado/a' => 'Casado/a',
          'Divorciado/a' => 'Divorciado/a',
          'Viudo/a' => 'Viudo/a',
        ];

        return $arrayCivilStatus;
    }

    /**
     * Method arrayNacionalities //Array de nacionalidades
     *
     * @return array
     */
    public static function arrayNacionalities()
    {
        $arrayNacionalities = [
          'Chilena' => 'Chilena',
          'Extranjera' => 'Extranjera',
        ];

        return $arrayNacionalities;
    }

    /**
     * Method arrayPositions //Array de cargos
     *
     * @return array
     */
    public static function arrayPositions()
    {
        $arrayPositions = [
          'Operador' => 'Operador',
          'Operador Terminal Extraportuario' => 'Operador Terminal Extraportuario',
        ];

        return $arrayPositions;
    }

    /**
     * Method getTradeLabel // Array de servicios según costa de Cool Carriers
     *
     * @return array
     */
    public static function getTradeLabel($tradeId)
    {
        $trades = [
            1 => 'NEUR',
            48 => 'PERUEC',
            35 => 'SBUSA',
            46 => 'MBRA',
            3 => 'USEC',
            4 => 'USWC',
        ];

        return $trades[(int) $tradeId] ?? 'N/A';
    }

}
