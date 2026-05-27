<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_colegio'])) {
    echo json_encode(array('ok' => false, 'error' => 'Sesión no iniciada'));
    exit;
}

require_once __DIR__ . '/../class/HistoricoHorasDocentes.php';

try {
    $historico = new HistoricoHorasDocentes();
    $filters   = $historico->sanitizeFilters($_GET);

    $data = $historico->getDashboardHistorial($filters);

    // Rankings derivados del array de funcionarios (sin consulta extra)
    $faltantes = array();
    $exceso    = array();
    foreach ($data['funcionarios'] as $f) {
        $dif = (float)$f['diferencia'];
        if ($dif > 0) {
            $faltantes[] = $f;
        } elseif ($dif < 0) {
            $exceso[] = $f;
        }
    }

    usort($faltantes, function ($a, $b) {
        $difA = (float)$a['diferencia'];
        $difB = (float)$b['diferencia'];
        if ($difA == $difB) {
            return 0;
        }
        return ($difB < $difA) ? -1 : 1;
    });
    usort($exceso, function ($a, $b) {
        $difA = abs((float)$a['diferencia']);
        $difB = abs((float)$b['diferencia']);
        if ($difA == $difB) {
            return 0;
        }
        return ($difA < $difB) ? -1 : 1;
    });

    echo json_encode(array(
        'ok'               => true,
        'kpis'             => $data['kpis'],
        'bloques'          => $data['bloques'],
        'evolucion_mensual'=> $data['evolucion_mensual'],
        'evolucion_bloques'=> $data['evolucion_mensual'],
        'funcionarios'     => $data['funcionarios'],
        'ranking_faltantes'=> array_slice($faltantes, 0, 5),
        'ranking_exceso'   => array_slice($exceso, 0, 5),
        'departamentos'    => $data['departamentos'],
        'cambios'          => $data['cambios'],
        'es_mes_actual'    => !empty($data['es_mes_actual']),
    ), JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
}
