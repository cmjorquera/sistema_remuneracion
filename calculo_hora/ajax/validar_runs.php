<?php
require_once __DIR__ . '/../config.php';

try {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    $runs = isset($data['runs']) && is_array($data['runs']) ? $data['runs'] : [];

    if (empty($runs)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Sin RUNs para validar.']);
    }

    $pdo = calculoHoraPdo();

    // Normalizar RUNs y buscar en un solo query
    $runsNorm     = array_map(fn($r) => strtoupper(trim((string)$r)), $runs);
    $placeholders = implode(',', array_fill(0, count($runsNorm), '?'));

    $stmt = $pdo->prepare("
        SELECT id_funcionario, run, nombre, ape_paterno, ape_materno
        FROM funcionario
        WHERE run IN ($placeholders)
    ");
    $stmt->execute($runsNorm);

    $found = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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
