<?php

declare(strict_types=1);
require_once __DIR__ . '/../config/includes.php';

$users = new user();
$searchForm = isset($_POST['search']) ? $_POST['search'] : '';
$search = '%' . trim($searchForm) . '%';

$sql = "SELECT * FROM app_users WHERE division = 'fy' AND (run LIKE :search_run OR name LIKE :search_name OR last_name LIKE :search_last_name) LIMIT 10";
$list = $users->findAllStatic($sql, ['search_run' => $search, 'search_name' => $search, 'search_last_name' => $search]);

$data = [
  [
    'id' => '-',
    'text' => 'Seleccione un R.U.N, Nombre o Apellido...',
  ],
];

foreach ($list->getCollection() as $info) {
    $data[] = [
        'id' => $info['run'],
        'text' => $info['name'] . ' ' . $info['last_name'] . ' (' . $info['run'] . ')',

        // Datos adicionales
        'run' => $info['run'],
        'name' => $info['name'],
        'last_name' => $info['last_name'],
        'email' => $info['email'],
        'division' => $info['division']
    ];
}

header('Content-Type: application/json');
echo json_encode($data);
