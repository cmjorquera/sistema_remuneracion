<?php

if (!function_exists('debugLog')) {
    function debugLog($texto) {
        $rutaDebug = __DIR__ . '/../debug.log';
        file_put_contents(
            $rutaDebug,
            date('Y-m-d H:i:s') . ' -> ' . $texto . "\n",
            FILE_APPEND
        );
    }
}

if (!function_exists('ddc_float')) {
    function ddc_float($v) {
        if ($v === null || $v === '') return 0.0;
        if (is_numeric($v)) return (float)$v;
        $v = str_replace(['.', ','], ['', '.'], (string)$v);
        return is_numeric($v) ? (float)$v : 0.0;
    }
}

if (!function_exists('ddc_fmt')) {
    function ddc_fmt($v) {
        return number_format(ddc_float($v), 2, '.', '');
    }
}

if (!function_exists('ddc_cabecera')) {
    function ddc_cabecera($cabeceras, $grupo, $orden, $fallback) {
        foreach ($cabeceras as $cabecera) {
            if ((string)$cabecera['grupo'] === $grupo && (int)$cabecera['orden'] === (int)$orden) {
                $titulo = trim(isset($cabecera['titulo']) ? (string)$cabecera['titulo'] : '');
                if ($titulo !== '') return $titulo;
                $nombre = trim(strip_tags(isset($cabecera['nombre']) ? (string)$cabecera['nombre'] : ''));
                return $nombre !== '' ? $nombre : $fallback;
            }
        }
        return $fallback;
    }
}

if (!function_exists('opciones_cargo_marcadas')) {
    function opciones_cargo_marcadas($opcionesCargo, $idCargoFuncionario) {
        if (!$opcionesCargo) return "<option value='0' selected>&nbsp;</option>";
        if ((int)$idCargoFuncionario <= 0) return $opcionesCargo;
        return preg_replace(
            '/value=[\'"]' . ((int)$idCargoFuncionario) . '[\'"](\s*)>/',
            'value="' . ((int)$idCargoFuncionario) . '" selected$1>',
            $opcionesCargo,
            1
        );
    }
}

if (!function_exists('tieneAsig')) {
    function tieneAsig(array $filas, int $idAsign) {
        foreach ($filas as $r) {
            if ((int)$r["id_asignacion"] === $idAsign) return true;
        }
        return false;
    }
}

if (!function_exists('buildOptionsDeptos')) {
    function buildOptionsDeptos($catalogo, $selected) {
        $html = "<option value='0'" . ((int)$selected === 0 ? " selected" : "") . ">---</option>";
        foreach ($catalogo as $idD => $dat) {
            $nom = isset($dat['nombre']) ? $dat['nombre'] : '';
            $short = isset($dat['corto']) ? $dat['corto'] : '';
            $label = $short !== '' ? $short : $nom;
            $safeLbl = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            $safeFull = htmlspecialchars($nom, ENT_QUOTES, 'UTF-8');
            $sel = ((int)$idD === (int)$selected) ? " selected" : "";
            $html .= "<option value='{$idD}'{$sel} title='{$safeFull}'>{$safeLbl}</option>";
        }
        return $html;
    }
}

if (!function_exists('nombreGrupoCargaDocente')) {
    function nombreGrupoCargaDocente($grupo) {
        $map = [
            'CLASIFICACION_PROFESOR' => 'Clasificación Docente',
            'HORAS_LECTIVAS' => 'Horas Lectivas',
            'HORAS_NO_LECTIVAS' => 'Horas No Lectivas',
            'HORAS_TECNICO_PEDAGOGICAS' => 'Horas Técnico Pedagógicas',
            'OTRAS_NO_DOCENTES' => 'Otras no Docentes',
            'TOTAL_HORAS' => 'Total Horas'
        ];

        return isset($map[$grupo]) ? $map[$grupo] : str_replace('_', ' ', $grupo);
    }
}

if (!function_exists('iconoGrupoCargaDocente')) {
    function iconoGrupoCargaDocente($grupo) {
        $map = [
            'CLASIFICACION_PROFESOR' => 'bi-person-lines-fill',
            'HORAS_LECTIVAS' => 'bi-journal-bookmark',
            'HORAS_NO_LECTIVAS' => 'bi-clock',
            'HORAS_TECNICO_PEDAGOGICAS' => 'bi-diagram-3',
            'OTRAS_NO_DOCENTES' => 'bi-briefcase',
            'TOTAL_HORAS' => 'bi-calculator'
        ];

        return isset($map[$grupo]) ? $map[$grupo] : 'bi-folder';
    }
}
