<?php
/**
 * CRON SNAPSHOT HISTÓRICO
 * Ruta: presupuesto/cron_snapshot_historico.php
 */

date_default_timezone_set('America/Santiago');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$basePath = __DIR__;

$logDir = $basePath . '/logs';
$logFile = $logDir . '/cron_snapshot_historico.log';

if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

function escribirLogSnapshot($mensaje)
{
    global $logFile;

    file_put_contents(
        $logFile,
        '[' . date('Y-m-d H:i:s') . '] ' . $mensaje . PHP_EOL,
        FILE_APPEND
    );
}

escribirLogSnapshot('========== INICIO CRON SNAPSHOT ==========');

require_once __DIR__ . '/../class/mysql.php';

try {

    $db = new MySQL('personal', '', '');
    escribirLogSnapshot('Conexión DB OK');

    $idCcosto = 2811;

    /**
     * El cron normalmente se ejecuta el día 01.
     * Guarda la foto del mes anterior.
     */
/**
 * MODO PRUEBA:
 * Usa el mes actual.
 * Ejemplo: si hoy es mayo 2026, guarda Año=2026, Mes=5.
 */
$fechaSnapshot = new DateTime();

$ano = (int) $fechaSnapshot->format('Y');
$mes = (int) $fechaSnapshot->format('n');

/**
 * MODO OFICIAL:
 * Cuando el cron quede programado para ejecutarse el día 01 de cada mes,
 * debe guardar el mes anterior.
 *
 * Para activar modo oficial:
 * 1. Comenta el bloque de arriba.
 * 2. Descomenta este bloque.
 */
/*
$fechaSnapshot = new DateTime();
$fechaSnapshot->modify('-1 month');

$ano = (int) $fechaSnapshot->format('Y');
$mes = (int) $fechaSnapshot->format('n');
*/




    escribirLogSnapshot("Periodo snapshot: Año={$ano}, Mes={$mes}");

    /**
     * Colegios que tienen docentes clasificados y vigentes.
     * La tabla base real es clasificacion_docente.
     */
    $sqlColegios = "
        SELECT DISTINCT cd.id_colegio
        FROM clasificacion_docente cd
        INNER JOIN funcionario_colegio fc
            ON fc.id_funcionario = cd.id_funcionario
            AND fc.id_colegio = cd.id_colegio
            AND fc.vigente = 'si'
        ORDER BY cd.id_colegio
    ";

    $resColegios = $db->consulta($sqlColegios);

    while ($colegio = $db->fetch_array($resColegios)) {

        $idColegio = (int) $colegio['id_colegio'];

        escribirLogSnapshot("Procesando colegio {$idColegio}");

        /**
         * Evitar duplicados.
         */
        $sqlExiste = "
            SELECT COUNT(*) AS total
            FROM historico_datos_funcionarios
            WHERE ano = {$ano}
            AND mes = {$mes}
            AND id_colegio = {$idColegio}
            AND id_ccosto = {$idCcosto}
        ";

        $resExiste = $db->consulta($sqlExiste);
        $rowExiste = $db->fetch_array($resExiste);
        $totalExiste = (int) $rowExiste['total'];

        if ($totalExiste > 0) {
            escribirLogSnapshot("Ya existe snapshot para colegio {$idColegio}. Registros existentes: {$totalExiste}. Se omite.");
            continue;
        }

        /**
         * INSERT correcto:
         * - Parte desde clasificacion_docente cd.
         * - funcionario_colegio solo valida vigencia.
         * - Los JOIN de horas se hacen contra cd.
         */
        $sqlInsert = "
            INSERT INTO historico_datos_funcionarios (
                ano,
                mes,
                id_funcionario,
                id_colegio,
                id_ccosto,

                cd_horas_total,
                cd_prof_jefe,
                cd_jefe_departamento,
                cd_coordinador,
                cd_id_tipo_coordinador,
                cd_id_nivel_educativo,
                cd_asignatura_1,
                cd_asignatura_2,
                cd_asignatura_3,
                cd_electivo_depto,
                cd_created_at,
                cd_updated_at,

                hld_hl_asig1,
                hld_hl_asig2,
                hld_hl_asig3,
                hld_hl_electiva,
                hld_hl_acomp_coach,
                hld_hl_form_asamblea,
                hld_hl_turno_lectura,
                hld_hl_total,
                hld_created_at,
                hld_updated_at,

                hnld_planificacion,
                hnld_jefatura_curso,
                hnld_tutoria,
                hnld_perfeccionamiento_martes,
                hnld_academia_contrato,
                hnld_extra_programaticas,
                hnld_laboratorio,
                hnld_encargado_epc,
                hnld_turno_almuerzo,
                hnld_turno_patio,
                hnld_turno_entrada_salida,
                hnld_otras_horas,
                hnld_descripcion_otras,
                hnld_total,
                hnld_created_at,
                hnld_updated_at,

                htpd_coordinacion,
                htpd_jefe_departamento,
                htpd_encargado_utp,
                htpd_otras_horas,
                htpd_descripcion_otras,
                htpd_total,
                htpd_created_at,
                htpd_updated_at,

                hndd_horas,
                hndd_descripcion,
                hndd_total_horas_no_docentes,
                hndd_created_at,
                hndd_updated_at,

                observacion,
                created_at,
                updated_at
            )
            SELECT
                {$ano},
                {$mes},
                cd.id_funcionario,
                cd.id_colegio,
                {$idCcosto},

                COALESCE(cd.horas_total, 0),
                COALESCE(cd.prof_jefe, 0),
                COALESCE(cd.jefe_departamento, 0),
                COALESCE(cd.coordinador, 0),
                cd.id_tipo_coordinador,
                cd.id_nivel_educativo,
                cd.asignatura_1,
                cd.asignatura_2,
                cd.asignatura_3,
                cd.electivo_depto,
                cd.created_at,
                cd.updated_at,

                COALESCE(hld.hl_asig1, 0),
                COALESCE(hld.hl_asig2, 0),
                COALESCE(hld.hl_asig3, 0),
                COALESCE(hld.hl_electiva, 0),
                COALESCE(hld.hl_acomp_coach, 0),
                COALESCE(hld.hl_form_asamblea, 0),
                COALESCE(hld.hl_turno_lectura, 0),
                COALESCE(hld.hl_total, 0),
                hld.created_at,
                hld.updated_at,

                COALESCE(hnld.planificacion, 0),
                COALESCE(hnld.jefatura_curso, 0),
                COALESCE(hnld.tutoria, 0),
                COALESCE(hnld.perfeccionamiento_martes, 0),
                COALESCE(hnld.academia_contrato, 0),
                COALESCE(hnld.extra_programaticas, 0),
                COALESCE(hnld.laboratorio, 0),
                COALESCE(hnld.encargado_epc, 0),
                COALESCE(hnld.turno_almuerzo, 0),
                COALESCE(hnld.turno_patio, 0),
                COALESCE(hnld.turno_entrada_salida, 0),
                COALESCE(hnld.otras_horas, 0),
                hnld.descripcion_otras,
                COALESCE(hnld.total, 0),
                hnld.created_at,
                hnld.updated_at,

                COALESCE(htpd.coordinacion, 0),
                COALESCE(htpd.jefe_departamento, 0),
                COALESCE(htpd.encargado_utp, 0),
                COALESCE(htpd.otras_horas, 0),
                htpd.descripcion_otras,
                COALESCE(htpd.total, 0),
                htpd.created_at,
                htpd.updated_at,

                COALESCE(hndd.horas, 0),
                hndd.descripcion,
                COALESCE(hndd.total_horas_no_docentes, 0),
                hndd.created_at,
                hndd.updated_at,

                'Snapshot automático generado por cron',
                NOW(),
                NOW()

            FROM clasificacion_docente cd

            INNER JOIN funcionario_colegio fc
                ON fc.id_funcionario = cd.id_funcionario
                AND fc.id_colegio = cd.id_colegio
                AND fc.vigente = 'si'

            LEFT JOIN horas_lectivas_docente hld
                ON hld.id_funcionario = cd.id_funcionario
                AND hld.id_colegio = cd.id_colegio

            LEFT JOIN horas_no_lectivas_docente hnld
                ON hnld.id_funcionario = cd.id_funcionario
                AND hnld.id_colegio = cd.id_colegio

            LEFT JOIN horas_tecnico_pedagogicas_docente htpd
                ON htpd.id_funcionario = cd.id_funcionario
                AND htpd.id_colegio = cd.id_colegio

            LEFT JOIN horas_no_docentes_docente hndd
                ON hndd.id_funcionario = cd.id_funcionario
                AND hndd.id_colegio = cd.id_colegio

            WHERE cd.id_colegio = {$idColegio}
        ";

        escribirLogSnapshot("Ejecutando INSERT colegio {$idColegio}");
        $db->consulta($sqlInsert);

        $sqlContar = "
            SELECT COUNT(*) AS total
            FROM historico_datos_funcionarios
            WHERE ano = {$ano}
            AND mes = {$mes}
            AND id_colegio = {$idColegio}
            AND id_ccosto = {$idCcosto}
        ";

        $resContar = $db->consulta($sqlContar);
        $rowContar = $db->fetch_array($resContar);

        escribirLogSnapshot("Colegio {$idColegio}: funcionarios insertados {$rowContar['total']}");
    }

    escribirLogSnapshot('========== FIN CRON SNAPSHOT ==========');

} catch (Throwable $e) {
    escribirLogSnapshot('ERROR GENERAL: ' . $e->getMessage());
    escribirLogSnapshot('Archivo: ' . $e->getFile());
    escribirLogSnapshot('Línea: ' . $e->getLine());
}