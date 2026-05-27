<?php

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

$id_colegio = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
$anoActual  = (int)date('Y');

if ($id_colegio <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Sin sesión activa.']);
    exit;
}

$db  = calculoHoraDb();
$cid = $id_colegio;

// ── 1. Total funcionarios activos en el colegio ───────────────────────────
$res = $db->consulta("
    SELECT COUNT(DISTINCT id_funcionario) AS total
    FROM funcionario_colegio
    WHERE id_colegio = $cid AND vigente = 'si'
");
$totalFuncionarios = (int)$db->fetch_array($res)['total'];

// ── 2. Funcionarios CON horario válido año actual ─────────────────────────
$res = $db->consulta("
    SELECT COUNT(DISTINCT id_funcionario) AS total
    FROM funcionario_horario
    WHERE id_colegio = $cid
      AND ano = $anoActual
      AND dia BETWEEN 1 AND 5
      AND (COALESCE(m_inicio,'00:00:00') <> '00:00:00'
        OR COALESCE(m_fin,'00:00:00')   <> '00:00:00'
        OR COALESCE(t_inicio,'00:00:00')<> '00:00:00'
        OR COALESCE(t_fin,'00:00:00')   <> '00:00:00')
");
$conHorarioActual = (int)$db->fetch_array($res)['total'];

// ── 3. Solo horario histórico (no tienen año actual) ──────────────────────
$res = $db->consulta("
    SELECT COUNT(DISTINCT id_funcionario) AS total
    FROM funcionario_horario
    WHERE id_colegio = $cid
      AND ano < $anoActual
      AND dia BETWEEN 1 AND 5
      AND (COALESCE(m_inicio,'00:00:00') <> '00:00:00'
        OR COALESCE(m_fin,'00:00:00')   <> '00:00:00'
        OR COALESCE(t_inicio,'00:00:00')<> '00:00:00'
        OR COALESCE(t_fin,'00:00:00')   <> '00:00:00')
      AND id_funcionario NOT IN (
          SELECT DISTINCT id_funcionario
          FROM funcionario_horario
          WHERE id_colegio = $cid AND ano = $anoActual
      )
");
$soloHistorico = (int)$db->fetch_array($res)['total'];

// ── 4. Sin horario ────────────────────────────────────────────────────────
$sinHorario = max(0, $totalFuncionarios - $conHorarioActual - $soloHistorico);

// ── 5. Sobre 40 horas cronológicas ────────────────────────────────────────
$res = $db->consulta("
    SELECT COUNT(*) AS total
    FROM funcionario_anexo
    WHERE id_colegio = $cid
      AND ano = $anoActual
      AND htotal IS NOT NULL
      AND htotal <> '00:00:00'
      AND TIME_TO_SEC(htotal) > 144000
");
$sobre40h = (int)$db->fetch_array($res)['total'];

// ── 6. Sobre 54 horas pedagógicas ─────────────────────────────────────────
$res = $db->consulta("
    SELECT COUNT(*) AS total
    FROM funcionario_anexo
    WHERE id_colegio = $cid
      AND ano = $anoActual
      AND (COALESCE(hpl_num, 0) + COALESCE(hpnl_num, 0)) > 54
");
$sobre54ped = (int)$db->fetch_array($res)['total'];

// ── Top 10 más horas ──────────────────────────────────────────────────────
$resTop = $db->consulta("
    SELECT
        f.nombre,
        f.ape_paterno,
        ROUND(TIME_TO_SEC(fa.htotal) / 3600, 2) AS horas_total,
        COALESCE(fa.hpl_num,  0) AS hpl_num,
        COALESCE(fa.hpnl_num, 0) AS hpnl_num
    FROM funcionario_anexo fa
    INNER JOIN funcionario f ON f.id_funcionario = fa.id_funcionario
    WHERE fa.id_colegio = $cid
      AND fa.ano = $anoActual
      AND fa.htotal IS NOT NULL
      AND fa.htotal <> '00:00:00'
    ORDER BY fa.htotal DESC
    LIMIT 10
");
$topFuncionarios = [];
while ($row = $db->fetch_array($resTop)) { $topFuncionarios[] = $row; }

// ── Tabla alertas ─────────────────────────────────────────────────────────
$resAlertas = $db->consulta("
    SELECT
        f.run,
        f.nombre,
        f.ape_paterno,
        fa.htotal,
        COALESCE(fa.hpl_num,  0) AS hpl_num,
        COALESCE(fa.hpnl_num, 0) AS hpnl_num,
        COALESCE(fa.colacion, 0) AS colacion,
        ROUND(TIME_TO_SEC(COALESCE(fa.htotal,'00:00:00')) / 3600, 2) AS horas_cron
    FROM funcionario_colegio fco
    INNER JOIN funcionario f ON f.id_funcionario = fco.id_funcionario
    LEFT JOIN funcionario_anexo fa
           ON fa.id_funcionario = fco.id_funcionario
          AND fa.id_colegio = $cid
          AND fa.ano = $anoActual
    WHERE fco.id_colegio = $cid
      AND fco.vigente = 'si'
      AND (
          fa.id_funcionario IS NULL
          OR (fa.htotal IS NOT NULL AND TIME_TO_SEC(fa.htotal) > 144000)
          OR (COALESCE(fa.hpl_num, 0) + COALESCE(fa.hpnl_num, 0)) > 54
      )
    ORDER BY f.ape_paterno, f.nombre
    LIMIT 50
");

$alertas = [];
while ($row = $db->fetch_array($resAlertas)) {
    $hCron = (float)$row['horas_cron'];
    $hPed  = (float)$row['hpl_num'] + (float)$row['hpnl_num'];
    if (!$row['htotal'] || $row['htotal'] === '00:00:00') {
        $estado = 'sin_horario';
    } elseif ($hPed > 54) {
        $estado = 'sobre54';
    } elseif ($hCron > 40) {
        $estado = 'sobre40';
    } else {
        $estado = 'ok';
    }
    $alertas[] = [
        'run'      => $row['run'],
        'nombre'   => $row['nombre'] . ' ' . $row['ape_paterno'],
        'htotal'   => $row['htotal'] ?: '—',
        'hpl_num'  => $row['hpl_num'],
        'hpnl_num' => $row['hpnl_num'],
        'colacion' => $row['colacion'],
        'estado'   => $estado,
    ];
}

echo json_encode([
    'ok'              => true,
    'ano'             => $anoActual,
    'totales'         => [
        'total'          => $totalFuncionarios,
        'con_horario'    => $conHorarioActual,
        'solo_historico' => $soloHistorico,
        'sin_horario'    => $sinHorario,
        'sobre_40h'      => $sobre40h,
        'sobre_54ped'    => $sobre54ped,
    ],
    'estados'         => [
        'vigente'   => $conHorarioActual,
        'historico' => $soloHistorico,
        'sin'       => $sinHorario,
    ],
    'topFuncionarios' => $topFuncionarios,
    'alertas'         => $alertas,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
