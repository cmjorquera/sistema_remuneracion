<?php
require_once __DIR__ . '/../config.php';

try {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    $runs = isset($data['runs']) && is_array($data['runs']) ? $data['runs'] : [];

    if (empty($runs)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Sin RUNs para validar.']);
    }

    $db = calculoHoraDb();

    // Normalizar RUNs y buscar en un solo query
    $runsNorm     = array_map(fn($r) => strtoupper(trim((string)$r)), $runs);
    $runsNorm = array_values(array_filter($runsNorm, fn($r) => $r !== ''));
    if (empty($runsNorm)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Sin RUNs para validar.']);
    }
    $runsSql = array_map(fn($r) => "'" . $db->escape($r) . "'", $runsNorm);

    $stmt = $db->consulta("
        SELECT id_funcionario, run, nombre, ape_paterno, ape_materno
        FROM funcionario
        WHERE run IN (" . implode(',', $runsSql) . ")
    ");

    $found = [];
    while ($row = $db->fetch_array($stmt)) {
        $found[strtoupper(trim($row['run']))] = $row;
    }

    $result = [];
    foreach ($runsNorm as $run) {
        if (isset($found[$run])) {
            $result[] = [
                'run'            => $run,
                'exists'         => true,
                'id_funcionario' => (int)$found[$run]['id_funcionario'],
                'nombre'         => $found[$run]['nombre'],
                'ape_paterno'    => $found[$run]['ape_paterno'],
                'ape_materno'    => $found[$run]['ape_materno'],
            ];
        } else {
            $result[] = ['run' => $run, 'exists' => false];
        }
    }

    calculoHoraJsonResponse(['ok' => true, 'data' => $result]);

} catch (Exception $e) {
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
