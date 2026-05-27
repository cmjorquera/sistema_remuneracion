<?php
header('Content-Type: application/json; charset=UTF-8');
session_start();

require_once __DIR__ . '/../../class/mysql.php';

function toFloat($v) {
    $v = trim((string)$v);
    $v = str_replace(array(' ', ','), array('', '.'), $v);
    if ($v === '' || $v === '.') {
        return 0.0;
    }
    return (float)$v;
}

function obtenerFactorPlanificacion($db, $idColegio, $ano, $idAsignatura) {
    $idColegio = (int)$idColegio;
    $ano = (int)$ano;
    $idAsignatura = (int)$idAsignatura;
    if ($idColegio <= 0 || $ano <= 0 || $idAsignatura <= 0) {
        return 0.0;
    }

    $sql = "
        SELECT h_planificacion
        FROM calculo_planificacion
        WHERE id_colegio = $idColegio
          AND ano = $ano
          AND id_asignatura = $idAsignatura
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        return is_numeric($row['h_planificacion']) ? (float)$row['h_planificacion'] : 0.0;
    }
    return 0.0;
}

function obtenerFactorFormacionAsambleaPlanificacion($db, $ano) {
    $ano = (int)$ano;
    if ($ano <= 0) {
        return 0.5;
    }

    $sql = "
        SELECT valor
        FROM calculo_factor_planificacion
        WHERE ano = $ano
        LIMIT 1
    ";
    $res = $db->consulta($sql);
    if ($res && $db->num_rows($res) > 0) {
        $row = $db->fetch_array($res);
        if (isset($row['valor']) && is_numeric($row['valor'])) {
            return (float)$row['valor'];
        }
    }

    return 0.5;
}

try {
    if (empty('personal')) {
        echo json_encode(array('ok' => false, 'error' => 'Sesión sin BD'));
        exit;
    }

    $idColegio = isset($_POST['idColegio']) ? (int)$_POST['idColegio'] : 0;
    $ano = isset($_POST['ano']) ? (int)$_POST['ano'] : 0;
    $profJefeRaw = isset($_POST['profJefeRaw']) ? (int)$_POST['profJefeRaw'] : 0;
    $idFuncionario = isset($_POST['idFuncionario']) ? (int)$_POST['idFuncionario'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);

    $idAsig1 = isset($_POST['idAsig1']) ? (int)$_POST['idAsig1'] : 0;
    $idAsig2 = isset($_POST['idAsig2']) ? (int)$_POST['idAsig2'] : 0;
    $idAsig3 = isset($_POST['idAsig3']) ? (int)$_POST['idAsig3'] : 0;

    $hl1 = toFloat(isset($_POST['hl1']) ? $_POST['hl1'] : 0);
    $hl2 = toFloat(isset($_POST['hl2']) ? $_POST['hl2'] : 0);
    $hl3 = toFloat(isset($_POST['hl3']) ? $_POST['hl3'] : 0);
    // Se recibe por compatibilidad de payload, pero la fuente de verdad se calcula en servidor.
    $hl_form_asamblea = toFloat(isset($_POST['hl_form_asamblea']) ? $_POST['hl_form_asamblea'] : 0);

    if ($idColegio <= 0 || $ano <= 0) {
        echo json_encode(array('ok' => false, 'error' => 'Parámetros incompletos'));
        exit;
    }

    $dbFactor = new MySQL('personal', "", "");
    $dbFactor->consulta("SET NAMES 'utf8mb4'");

    $hPlan1 = obtenerFactorPlanificacion($dbFactor, $idColegio, $ano, $idAsig1);
    $hPlan2 = obtenerFactorPlanificacion($dbFactor, $idColegio, $ano, $idAsig2);
    $hPlan3 = obtenerFactorPlanificacion($dbFactor, $idColegio, $ano, $idAsig3);
    $factorFormAsambleaPlan = obtenerFactorFormacionAsambleaPlanificacion($dbFactor, $ano);

    $plan = ($hl1 * $hPlan1) + ($hl2 * $hPlan2) + ($hl3 * $hPlan3) + ($hl_form_asamblea * $factorFormAsambleaPlan);
    $dbFactor->CerrarConexion();

    $plan = toFloat($plan);

    if ($idFuncionario <= 0) {
        echo json_encode(array(
            'ok' => false,
            'error' => 'idFuncionario inválido',
            'planificacion' => number_format($plan, 2, '.', '')
        ));
        exit;
    }

    if ($idFuncionario > 0) {
        $db = new MySQL('personal', "", "");
        $db->consulta("SET NAMES 'utf8mb4'");

        $planSql = number_format($plan, 2, '.', '');

        $sqlCheck = "
            SELECT id
            FROM horas_no_lectivas_docente
            WHERE id_funcionario = $idFuncionario
              AND id_colegio     = $idColegio
              AND ano            = $ano
            LIMIT 1
        ";
        $resCheck = $db->consulta($sqlCheck);
        if ($resCheck === false) {
            $db->CerrarConexion();
            echo json_encode(array('ok' => false, 'error' => 'No se pudo validar registro de planificación'));
            exit;
        }
        $exists = ($resCheck && $db->num_rows($resCheck) > 0);

        if ($exists) {
            $sqlSave = "
                UPDATE horas_no_lectivas_docente
                SET planificacion = $planSql
                WHERE id_funcionario = $idFuncionario
                  AND id_colegio     = $idColegio
                  AND ano            = $ano
                LIMIT 1
            ";
        } else {
            $sqlSave = "
                INSERT INTO horas_no_lectivas_docente (id_funcionario, id_colegio, ano, planificacion)
                VALUES ($idFuncionario, $idColegio, $ano, $planSql)
            ";
        }

        $saved = $db->consulta($sqlSave);
        if (!$saved) {
            $db->CerrarConexion();
            echo json_encode(array('ok' => false, 'error' => 'No se pudo guardar planificación'));
            exit;
        }
        $db->CerrarConexion();
    }

    echo json_encode(array(
        'ok' => true,
        'planificacion' => number_format($plan, 2, '.', ''),
        'label' => number_format($plan, 2, ',', '.')
    ));
    exit;

} catch (Exception $e) {
    error_log("recalcular_planificacion ERROR: " . $e->getMessage());
    echo json_encode(array('ok' => false, 'error' => 'Error interno'));
    exit;
}
