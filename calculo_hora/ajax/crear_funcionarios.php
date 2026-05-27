<?php
require_once __DIR__ . '/../config.php';

try {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    $lista = isset($data['funcionarios']) && is_array($data['funcionarios']) ? $data['funcionarios'] : [];

    if (empty($lista)) {
        calculoHoraJsonResponse(['ok' => false, 'msg' => 'Sin funcionarios para registrar.']);
    }

    $db = calculoHoraDb();

    $creados = 0;
    $omitidos = 0;
    $errores  = [];

    foreach ($lista as $f) {
        $run = strtoupper(trim((string)(isset($f['run']) ? $f['run'] : '')));
        if (!$run) { continue; }

        try {
            $runEsc = $db->escape($run);
            $resCheck = $db->consulta("SELECT id_funcionario FROM funcionario WHERE run = '$runEsc' LIMIT 1");
            if ($db->fetch_array($resCheck)) {
                $omitidos++; // ya existía, no se duplica
                continue;
            }

            $nombreEsc = $db->escape(trim((string)(isset($f['nombre']) ? $f['nombre'] : '')));
            $apePaternoEsc = $db->escape(trim((string)(isset($f['ape_paterno']) ? $f['ape_paterno'] : '')));
            $apeMaternoEsc = $db->escape(trim((string)(isset($f['ape_materno']) ? $f['ape_materno'] : '')));

            $db->consulta("
                INSERT INTO funcionario (run, nombre, ape_paterno, ape_materno, id_nacionalidad, id_sexo)
                VALUES ('$runEsc', '$nombreEsc', '$apePaternoEsc', '$apeMaternoEsc', 0, 0)
            ");
            $creados++;

        } catch (Exception $e) {
            $errores[] = ['run' => $run, 'msg' => $e->getMessage()];
        }
    }

    calculoHoraJsonResponse([
        'ok'      => true,
        'creados' => $creados,
        'omitidos' => $omitidos,
        'errores' => $errores,
    ]);

} catch (Exception $e) {
    calculoHoraJsonResponse(['ok' => false, 'msg' => $e->getMessage()]);
}
