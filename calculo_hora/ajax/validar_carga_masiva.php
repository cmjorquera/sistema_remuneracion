<?php
require_once __DIR__ . '/../config.php';

function chcmSessionColegioId()
{
    return isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
}

function chcmTime($value)
{
    $text = trim((string)$value);
    if ($text === '' || $text === '00:00' || $text === '00:00:00') {
        return '00:00:00';
    }
    if (preg_match('/^(\d{1,2}):(\d{2})(:\d{2})?$/', $text, $m)) {
        return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
    }
    return '00:00:00';
}

function chcmExcelSchedule($row)
{
    $map = array('lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5);
    $out = array();
    foreach ($map as $prefix => $dia) {
        $out[$dia] = array(
            'dia' => $dia,
            'm_inicio' => chcmTime(isset($row[$prefix . '_m_ini']) ? $row[$prefix . '_m_ini'] : ''),
            'm_fin' => chcmTime(isset($row[$prefix . '_m_fin']) ? $row[$prefix . '_m_fin'] : ''),
            't_inicio' => chcmTime(isset($row[$prefix . '_t_ini']) ? $row[$prefix . '_t_ini'] : ''),
            't_fin' => chcmTime(isset($row[$prefix . '_t_fin']) ? $row[$prefix . '_t_fin'] : ''),
        );
    }
    return $out;
}

function chcmDbSchedule(PDO $pdo, $idFuncionario, $idColegio, $ano)
{
    $stmt = $pdo->prepare("
        SELECT dia, m_inicio, m_fin, t_inicio, t_fin, COALESCE(observacion, '') AS observacion
        FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
          AND ano = :ano
          AND dia BETWEEN 1 AND 5
        ORDER BY dia
    ");
    $stmt->execute(array(
        'id_funcionario' => $idFuncionario,
        'id_colegio' => $idColegio,
        'ano' => $ano,
    ));

    $rows = array();
    while ($row = $stmt->fetch()) {
        $dia = (int)$row['dia'];
        $rows[$dia] = array(
            'dia' => $dia,
            'm_inicio' => chcmTime($row['m_inicio']),
            'm_fin' => chcmTime($row['m_fin']),
            't_inicio' => chcmTime($row['t_inicio']),
            't_fin' => chcmTime($row['t_fin']),
            'observacion' => $row['observacion'],
        );
    }

    for ($dia = 1; $dia <= 5; $dia++) {
        if (!isset($rows[$dia])) {
            $rows[$dia] = array(
                'dia' => $dia,
                'm_inicio' => '00:00:00',
                'm_fin' => '00:00:00',
                't_inicio' => '00:00:00',
                't_fin' => '00:00:00',
                'observacion' => '',
            );
        }
    }
    ksort($rows);
    return array_values($rows);
}

function chcmSameSchedule($excelSchedule, $dbSchedule)
{
    foreach ($dbSchedule as $row) {
        $dia = (int)$row['dia'];
        if (!isset($excelSchedule[$dia])) {
            return false;
        }
        foreach (array('m_inicio', 'm_fin', 't_inicio', 't_fin') as $field) {
            if (chcmTime($excelSchedule[$dia][$field]) !== chcmTime($row[$field])) {
                return false;
            }
        }
    }
    return true;
}

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '', true);
    if (!is_array($data)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'Payload inválido.'));
    }

    $idColegio = chcmSessionColegioId();
    $ano = (int)date('Y');
    $rows = isset($data['rows']) && is_array($data['rows']) ? $data['rows'] : array();

    if ($idColegio <= 0) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No existe colegio en sesión.'));
    }
    if (empty($rows)) {
        calculoHoraJsonResponse(array('ok' => false, 'msg' => 'No hay filas para validar.'));
    }

    $pdo = calculoHoraPdo();
    $stmtFuncionario = $pdo->prepare("
        SELECT id_funcionario, run, nombre, ape_paterno, ape_materno
        FROM funcionario
        WHERE run = :run
        LIMIT 1
    ");
    $stmtYears = $pdo->prepare("
        SELECT ano, COUNT(*) AS total
        FROM funcionario_horario
        WHERE id_funcionario = :id_funcionario
          AND id_colegio = :id_colegio
        GROUP BY ano
        ORDER BY ano DESC
    ");

    $preview = array();
    $summary = array('total' => 0, 'nuevos' => 0, 'conflictos' => 0, 'correctos' => 0, 'anteriores' => 0, 'sin_horario' => 0);

    foreach ($rows as $index => $row) {
        $summary['total']++;
        $run = strtoupper(trim((string)(isset($row['run']) ? $row['run'] : '')));
        $excelSchedule = chcmExcelSchedule($row);

        $item = array(
            'idx' => $index,
            'fila' => isset($row['_fila']) ? (int)$row['_fila'] : ($index + 2),
            'run' => $run,
            'nombre_excel' => trim((string)(isset($row['nombre']) ? $row['nombre'] : '')),
            'ape_paterno_excel' => trim((string)(isset($row['ape_paterno']) ? $row['ape_paterno'] : '')),
            'ape_materno_excel' => trim((string)(isset($row['ape_materno']) ? $row['ape_materno'] : '')),
            'estado' => '',
            'estado_key' => '',
            'id_funcionario' => 0,
            'ano_actual' => $ano,
            'ano_anterior' => 0,
            'horario_excel' => array_values($excelSchedule),
            'horario_actual' => array(),
            'horario_anterior' => array(),
        );

        $stmtFuncionario->execute(array('run' => $run));
        $funcionario = $stmtFuncionario->fetch();

        if (!$funcionario) {
            $item['estado'] = 'Funcionario no existe';
            $item['estado_key'] = 'no_existe';
            $summary['nuevos']++;
            $preview[] = $item;
            continue;
        }

        $item['id_funcionario'] = (int)$funcionario['id_funcionario'];
        $item['nombre'] = $funcionario['nombre'];
        $item['ape_paterno'] = $funcionario['ape_paterno'];
        $item['ape_materno'] = $funcionario['ape_materno'];

        $stmtYears->execute(array(
            'id_funcionario' => $item['id_funcionario'],
            'id_colegio' => $idColegio,
        ));
        $years = $stmtYears->fetchAll();

        if (empty($years)) {
            $item['estado'] = 'Funcionario existe sin horario';
            $item['estado_key'] = 'sin_horario';
            $summary['sin_horario']++;
            $preview[] = $item;
            continue;
        }

        $hasActual = false;
        $previousYear = 0;
        foreach ($years as $yr) {
            $yrAno = (int)$yr['ano'];
            if ($yrAno === $ano) {
                $hasActual = true;
            } elseif ($yrAno < $ano && $previousYear === 0) {
                $previousYear = $yrAno;
            }
        }

        if (!$hasActual) {
            $item['estado'] = 'Funcionario con horario anterior';
            $item['estado_key'] = 'anterior';
            $item['ano_anterior'] = $previousYear;
            if ($previousYear > 0) {
                $item['horario_anterior'] = chcmDbSchedule($pdo, $item['id_funcionario'], $idColegio, $previousYear);
            }
            $summary['anteriores']++;
            $preview[] = $item;
            continue;
        }

        $actual = chcmDbSchedule($pdo, $item['id_funcionario'], $idColegio, $ano);
        $item['horario_actual'] = $actual;

        if (chcmSameSchedule($excelSchedule, $actual)) {
            $item['estado'] = 'Ya tiene horario ' . $ano;
            $item['estado_key'] = 'correcto';
            $summary['correctos']++;
        } else {
            $item['estado'] = 'Conflicto de horario';
            $item['estado_key'] = 'conflicto';
            $summary['conflictos']++;
        }

        $preview[] = $item;
    }

    calculoHoraJsonResponse(array(
        'ok' => true,
        'ano' => $ano,
        'id_colegio' => $idColegio,
        'summary' => $summary,
        'rows' => $preview,
    ));
} catch (Exception $e) {
    calculoHoraJsonResponse(array('ok' => false, 'msg' => $e->getMessage()));
}
