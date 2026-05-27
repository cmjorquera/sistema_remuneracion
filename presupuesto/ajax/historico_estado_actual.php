<?php
session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../../class/mysql.php';

try {
    $db = new MySQL('personal', '', '');
    $db->consulta("SET NAMES 'utf8mb4'");

    $idColegio    = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
    $esSuperadmin = ($idColegio === 15);

    $whereColegio = $esSuperadmin ? '' : "AND fc.id_colegio = {$idColegio}";

    $sql = "
        SELECT
            fc.id_colegio,
            COALESCE(c.nom_colegio, CONCAT('Colegio ', fc.id_colegio)) AS colegio,
            COUNT(DISTINCT fc.id_funcionario) AS total_funcionarios,

            COALESCE(SUM(cd.horas_total), 0)                          AS total_clasificacion,
            COALESCE(SUM(hld.hl_total), 0)                            AS total_lectivas,
            COALESCE(SUM(hnld.total), 0)                              AS total_no_lectivas,
            COALESCE(SUM(htpd.total), 0)                              AS total_tecnico_pedagogicas,
            COALESCE(SUM(hndd.total_horas_no_docentes), 0)            AS total_no_docentes,

            COALESCE(SUM(hld.hl_total), 0)
            + COALESCE(SUM(hnld.total), 0)
            + COALESCE(SUM(htpd.total), 0)
            + COALESCE(SUM(hndd.total_horas_no_docentes), 0)          AS total_distribuido,

            COALESCE(SUM(cd.horas_total), 0)
            - (
                COALESCE(SUM(hld.hl_total), 0)
                + COALESCE(SUM(hnld.total), 0)
                + COALESCE(SUM(htpd.total), 0)
                + COALESCE(SUM(hndd.total_horas_no_docentes), 0)
            )                                                          AS diferencia

        FROM funcionario_colegio fc

        LEFT JOIN colegio c
            ON c.id_colegio = fc.id_colegio

        INNER JOIN clasificacion_docente cd
            ON cd.id_funcionario = fc.id_funcionario
            AND cd.id_colegio    = fc.id_colegio

        LEFT JOIN horas_lectivas_docente hld
            ON hld.id_funcionario = fc.id_funcionario
            AND hld.id_colegio    = fc.id_colegio

        LEFT JOIN horas_no_lectivas_docente hnld
            ON hnld.id_funcionario = fc.id_funcionario
            AND hnld.id_colegio    = fc.id_colegio

        LEFT JOIN horas_tecnico_pedagogicas_docente htpd
            ON htpd.id_funcionario = fc.id_funcionario
            AND htpd.id_colegio    = fc.id_colegio

        LEFT JOIN horas_no_docentes_docente hndd
            ON hndd.id_funcionario = fc.id_funcionario
            AND hndd.id_colegio    = fc.id_colegio

        WHERE fc.vigente = 'si'
        {$whereColegio}

        GROUP BY fc.id_colegio, c.nom_colegio
        ORDER BY colegio ASC
    ";

    $rows = array();
    $rs   = $db->consulta($sql);
    while ($rs && ($row = $db->fetch_array($rs))) {
        $rows[] = $row;
    }

    echo json_encode(array(
        'ok'           => true,
        'datos'        => $rows,
        'es_superadmin'=> $esSuperadmin,
    ));

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
}
