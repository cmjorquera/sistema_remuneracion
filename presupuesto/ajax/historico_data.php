<?php
session_start();

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../class/HistoricoHorasDocentes.php';

try {
    $historico = new HistoricoHorasDocentes();
    $filters = $historico->sanitizeFilters($_GET);

    $resumen          = $historico->getResumen($filters);
    $kpis             = $historico->getKpisResumen($filters);
    $resumenMensual   = $historico->getResumenMensual($filters);
    $detalleFuncionario = $historico->getDetalleFuncionario($filters);
    $cambiosDetectados  = $historico->getCambiosDetectados($filters);
    $desglose         = $historico->getDesgloseFuncionarioMes($filters);
    $funcionarios     = $historico->getFuncionariosDisponibles($filters);

    $funcionarioOptions = '<option value="0">Todos</option>';
    foreach ($funcionarios as $funcionario) {
        $selected = ((int)$filters['id_funcionario'] === (int)$funcionario['id_funcionario']) ? ' selected' : '';
        $funcionarioOptions .= '<option value="' . (int)$funcionario['id_funcionario'] . '"' . $selected . '>' .
            htmlspecialchars((string)$funcionario['funcionario'], ENT_QUOTES, 'UTF-8') .
            '</option>';
    }

    echo json_encode(array(
        'ok'                    => true,
        'resumen_texto'         => $historico->renderResumenTexto($filters, $resumen),
        'mes_options_html'      => $historico->renderMesOptions($filters),
        'funcionario_options_html' => $funcionarioOptions,
        'kpis_raw'              => $kpis,
        'detalle_raw'           => $detalleFuncionario,
        'tablas' => array(
            'resumen'       => $historico->renderTablaResumenMensual($resumenMensual),
            'cambios'       => $historico->renderTablaCambiosDetectados($cambiosDetectados),
            'desglose'      => $historico->renderDesgloseFuncionarioMes($desglose, $filters),
            'horas_totales' => $historico->renderTabHorasTotales($resumen, $resumenMensual),
        ),
        'charts' => array(
            'resumen_lineas'      => $historico->getChartResumenLineas($filters),
            'detalle_funcionario' => $historico->getChartDetalleFuncionario($filters),
        ),
    ));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array(
        'ok'    => false,
        'error' => $e->getMessage(),
    ));
}
