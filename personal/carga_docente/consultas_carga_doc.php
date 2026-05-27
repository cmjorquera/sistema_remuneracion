<?php

if (!function_exists('obtenerCabecerasDistribucionCargaDocente')) {
    function obtenerCabecerasDistribucionCargaDocente($fnPresupuesto) {
        return $fnPresupuesto->get_cabeceras_distribucion();
    }
}

if (!function_exists('obtenerGruposCargaDocente')) {
    function obtenerGruposCargaDocente($db) {
        $gruposCargaDocente = [];
        $tieneTabTarget = method_exists($db, 'columnExists')
            ? $db->columnExists('cabeceras_distribucion', 'tab_target')
            : true;
        $campoTabTarget = $tieneTabTarget
            ? "MAX(tab_target) AS tab_target"
            : "CASE grupo
  WHEN 'CLASIFICACION_PROFESOR' THEN 'clasificacionProfesor'
  WHEN 'HORAS_LECTIVAS' THEN 'electivas'
  WHEN 'HORAS_NO_LECTIVAS' THEN 'noLectivas'
  WHEN 'HORAS_TECNICO_PEDAGOGICAS' THEN 'tecnicoPedagogicas'
  WHEN 'OTRAS_NO_DOCENTES' THEN 'otrasNoDocentes'
  WHEN 'TOTAL_HORAS' THEN 'totalHoras'
  ELSE LOWER(grupo)
END AS tab_target";

        if (!$tieneTabTarget) {
            debugLog("COLUMNA tab_target NO EXISTE EN cabeceras_distribucion; SE USA FALLBACK TEMPORAL");
        }

        $sqlGrupos = "
SELECT grupo, {$campoTabTarget}
FROM cabeceras_distribucion
WHERE grupo IS NOT NULL
AND grupo <> ''
AND grupo <> '.'
AND grupo IN (
  'CLASIFICACION_PROFESOR',
  'HORAS_LECTIVAS',
  'HORAS_NO_LECTIVAS',
  'HORAS_TECNICO_PEDAGOGICAS',
  'OTRAS_NO_DOCENTES',
  'TOTAL_HORAS'
)
GROUP BY grupo
ORDER BY
CASE
  WHEN grupo = 'CLASIFICACION_PROFESOR' THEN 1
  WHEN grupo = 'HORAS_LECTIVAS' THEN 2
  WHEN grupo = 'HORAS_NO_LECTIVAS' THEN 3
  WHEN grupo = 'HORAS_TECNICO_PEDAGOGICAS' THEN 4
  WHEN grupo = 'OTRAS_NO_DOCENTES' THEN 5
  WHEN grupo = 'TOTAL_HORAS' THEN 6
  ELSE 99
END
";

        debugLog("========== CARGA DOCENTE ==========");
        debugLog("SQL GRUPOS: " . $sqlGrupos);

        $resGrupos = $db->consulta($sqlGrupos);

        debugLog("CONSULTA EJECUTADA OK");

        while ($rowGrupo = $db->fetch_array($resGrupos)) {
            $grupo = trim($rowGrupo['grupo']);
            $tabTarget = trim(isset($rowGrupo['tab_target']) ? $rowGrupo['tab_target'] : '');
            debugLog("GRUPO ENCONTRADO: " . $grupo . " / TAB_TARGET: " . $tabTarget);
            $gruposCargaDocente[] = [
                'grupo' => $grupo,
                'tab_target' => $tabTarget
            ];
        }

        debugLog("TOTAL GRUPOS: " . count($gruposCargaDocente));

        return $gruposCargaDocente;
    }
}
