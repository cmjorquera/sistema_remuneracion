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
    if (!$db) {
        throw new Exception("No fue posible conectar a la base de datos.");
    }

    // ===== Entradas =====
    $id_funcionario = isset($_POST['id_funcionario']) ? (int)$_POST['id_funcionario'] : 0;
    $id_colegio     = isset($_POST['id_colegio'])     ? (int)$_POST['id_colegio']     : 0;
    $ano            = isset($_POST['ano'])            ? (int)$_POST['ano']            : 0;

    // Normalizador numérico: coma -> punto y float seguro
    $num = function ($k) {
        if (!isset($_POST[$k])) return 0.0;
        $v = str_replace(',', '.', trim((string)$_POST[$k]));
        return is_numeric($v) ? (float)$v : 0.0;
    };

    // String helper mínimo
    $str = function ($k) {
        return isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
    };

    // Escapar string para SQL
    $esc = function ($s) use ($db) {
        if (method_exists($db, 'escape')) return $db->escape($s);
        return addslashes($s); // fallback
    };

    $coordinacion      = $num('coordinacion');
    $jefe_departamento = $num('jefe_departamento');
    $encargado_utp     = $num('encargado_utp');
    $otras_horas       = $num('otras_horas');
    $total             = $num('total');             // usamos el total que viene del form
    $comentario_raw    = $str('comentario');        // texto
    $comentario_sql    = ($comentario_raw !== '') ? ("'".$esc($comentario_raw)."'") : "NULL";

    if ($id_funcionario === 0) {
        throw new Exception("Falta id_funcionario.");
    }

    // ===== ¿Existe fila para ese id_funcionario? =====
    $existe = false;
    $rs = $db->consulta("
        SELECT id
        FROM horas_tecnico_pedagogicas_docente
        WHERE id_funcionario = {$id_funcionario}
          AND id_colegio = {$id_colegio}
          AND ano = {$ano}
        LIMIT 1
    ");
    if ($rs && $db->num_rows($rs) > 0) {
        $existe = true;
    }
    if (method_exists($db,'LimpiarConsulta')) { $db->LimpiarConsulta(); }

    // ===== UPDATE / INSERT por id_funcionario =====
    if ($existe) {
        $sql = "
            UPDATE horas_tecnico_pedagogicas_docente
            SET id_colegio         = {$id_colegio},
                ano                = {$ano},
                coordinacion       = {$coordinacion},
                jefe_departamento  = {$jefe_departamento},
                encargado_utp      = {$encargado_utp},
                otras_horas        = {$otras_horas},
                total              = {$total},
                descripcion_otras  = {$comentario_sql},
                updated_at         = NOW()
            WHERE id_funcionario = {$id_funcionario}
              AND id_colegio = {$id_colegio}
              AND ano = {$ano}
            LIMIT 1
        ";
    } else {
        $sql = "
            INSERT INTO horas_tecnico_pedagogicas_docente
                (id_funcionario, id_colegio, ano,
                 coordinacion, jefe_departamento, encargado_utp, otras_horas,
                 total, descripcion_otras, created_at, updated_at)
            VALUES
                ({$id_funcionario}, {$id_colegio}, {$ano},
                 {$coordinacion}, {$jefe_departamento}, {$encargado_utp}, {$otras_horas},
                 {$total}, {$comentario_sql}, NOW(), NOW())
        ";
    }

    $ok = $db->consulta($sql);
    if (!$ok) {
        $err = method_exists($db,'error') ? $db->error() : 'Error SQL';
        throw new Exception($err);
    }

    echo "OK";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
