<?php
session_start();

require("../class/mysql.php");
require("../class/funciones.php");
require("../class/persona.php");

header('Content-Type: text/plain; charset=utf-8');

try {
    if (empty($_SESSION['bd'])) {
        throw new Exception("Sesión inválida: BD no definida.");
    }

    $db = new MySQL("personal", "", "");

    /* ====== 1) Entradas obligatorias ====== */
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    $id_colegio     = isset($_POST['id_colegio'])     ? (int)$_POST['id_colegio']     : 0;
    $ano            = isset($_POST['ano'])            ? (int)$_POST['ano']            : 0;

    if ($id_funcionario === 0 || $id_colegio === 0 || $ano === 0) {
        throw new Exception("Faltan datos obligatorios (id_funcionario, id_colegio, ano).");
    }

    // Acepta "11,00" o "11.00"
    $toFloat = function($v) {
        $v = (string)$v;
        $v = str_replace(',', '.', $v);
        $n = (float)$v;
        return is_nan($n) ? 0.0 : $n;
    };

    // total_horas1: si no viene, 0.00
    $horas = isset($_POST['total_horas1']) ? $toFloat($_POST['total_horas1']) : 0.0;
    // Normaliza a 2 decimales para DECIMAL(X,2)
    $horas = number_format($horas, 2, '.', '');

    // descripcion1 (escapada)
    $descripcion = isset($_POST['descripcion1']) ? trim((string)$_POST['descripcion1']) : '';
    $descripcion = method_exists($db, 'escape')
        ? $db->escape($descripcion)
        : addslashes($descripcion);

    /* ====== 2) ¿Existe ya un registro para (funcionario, colegio, año)? ====== */
    $sqlCheck = "
        SELECT id
          FROM horas_no_docentes_docente
         WHERE id_funcionario = {$id_funcionario}
           AND id_colegio     = {$id_colegio}
           AND ano            = {$ano}
         LIMIT 1
    ";
    $rs = $db->consulta($sqlCheck);
    $existe = false;
    if ($rs) {
        $row = $db->fetch_array($rs);
        if ($row) { $existe = true; }
        if (method_exists($db, 'LimpiarConsulta')) { $db->LimpiarConsulta(); }
    }

    /* ====== 3) Guardar (UPDATE o INSERT) ====== */
    if ($existe) {
        $sql = "
            UPDATE horas_no_docentes_docente
               SET horas = {$horas},
                   total_horas_no_docentes = {$horas},
                   descripcion = '{$descripcion}',
                   updated_at = NOW()
             WHERE id_funcionario = {$id_funcionario}
               AND id_colegio     = {$id_colegio}
               AND ano            = {$ano}
        ";
    } else {
        $sql = "
            INSERT INTO horas_no_docentes_docente
                (id_funcionario, id_colegio, ano, horas, descripcion, total_horas_no_docentes, created_at, updated_at)
            VALUES
                ({$id_funcionario}, {$id_colegio}, {$ano}, {$horas}, '{$descripcion}', {$horas}, NOW(), NOW())
        ";
    }

    $ok = $db->consulta($sql);
    if (!$ok) {
        throw new Exception("Error SQL al guardar: " . $db->error());
    }

    echo "OK";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
