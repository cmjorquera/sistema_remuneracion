<?php
// tablaResumen.php

if (!function_exists('fmt_num_presupuesto')) {
    function fmt_num_presupuesto($v) {
        $v = $v !== null ? (float)$v : 0;
        return number_format($v, 2, ',', '.');
    }
}

$metricasResumen = array(
    array('id' => 'tot-horas', 'label' => 'Horas Totales', 'valor' => isset($totalHorasTotales) ? $totalHorasTotales : 0),
    array('id' => 'tot-hl', 'label' => 'Total Horas Lectivas', 'valor' => isset($totalHorasLectivas) ? $totalHorasLectivas : 0),
    array('id' => 'tot-hnl', 'label' => 'Total Horas No Lectivas', 'valor' => isset($totalHorasNoLectivas) ? $totalHorasNoLectivas : 0),
    array('id' => 'tot-htp', 'label' => 'Total horas Técnico Pedagógicas', 'valor' => isset($totalHorasTecnicoPedagogicas) ? $totalHorasTecnicoPedagogicas : 0),
    array('id' => 'tot-ond', 'label' => 'Total Horas No Docentes', 'valor' => isset($totalHorasNoDocentes) ? $totalHorasNoDocentes : 0),
    array('id' => 'tot-distribuidas-resumen', 'label' => 'Total Horas Distribuidas', 'valor' => isset($totalHorasDistribuidas) ? $totalHorasDistribuidas : 0),
);
?>

<div class="resumen-totales mt-3" aria-label="Resumen de horas">
    <div class="row g-2 flex-nowrap resumen-totales__grid">
        <?php foreach ($metricasResumen as $metrica): ?>
            <div class="col-12 col-md-2 resumen-card-col">
                <div class="metric resumen-card">
                    <div class="metric-title resumen-card__label"><?php echo htmlspecialchars($metrica['label'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div id="<?php echo htmlspecialchars($metrica['id'], ENT_QUOTES, 'UTF-8'); ?>" class="metric-value resumen-card__value">
                        <?php echo fmt_num_presupuesto($metrica['valor']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function() {
    'use strict';

    const resumenCampos = {
        'tot-horas': ['clasificacion_docente', 'horas_total'],
        'tot-hl': ['horas_lectivas_docente', 'hl_total'],
        'tot-hnl': ['horas_no_lectivas_docente', 'total'],
        'tot-htp': ['horas_tecnico_pedagogicas_docente', 'total'],
        'tot-ond': ['horas_no_docentes_docente', 'total_horas_no_docentes'],
        'tot-distribuidas-resumen': ['funcionario_contrato', 'total_distribuidas']
    };

    function parseNumeroPresupuesto(value) {
        const raw = String(value || '').trim();
        if (!raw || raw === '--') return 0;

        let limpio = raw.replace(/\s/g, '').replace(/[^\d,.-]/g, '');
        const tieneComa = limpio.includes(',');
        const tienePunto = limpio.includes('.');

        if (tieneComa) {
            limpio = limpio.replace(/\./g, '').replace(',', '.');
        } else if (tienePunto) {
            const partes = limpio.split('.');
            const ultimo = partes[partes.length - 1] || '';
            limpio = partes.length > 2 || ultimo.length === 3
                ? limpio.replace(/\./g, '')
                : limpio;
        }

        const numero = Number(limpio);
        return Number.isFinite(numero) ? numero : 0;
    }

    function valorCelda(td) {
        if (!td) return 0;
        if (td.dataset && td.dataset.value !== undefined && td.dataset.value !== '') {
            return parseNumeroPresupuesto(td.dataset.value);
        }
        const input = td.querySelector('input, select, textarea');
        if (input) return parseNumeroPresupuesto(input.value);
        return parseNumeroPresupuesto(td.textContent);
    }

    function filasResumen() {
        if (window.jQuery && jQuery.fn && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('#tablaDistribucion')) {
            return Array.from(jQuery('#tablaDistribucion').DataTable().rows({ search: 'applied' }).nodes());
        }
        return Array.from(document.querySelectorAll('#tablaDistribucion tbody tr'));
    }

    function sumaCampo(table, field) {
        return filasResumen().reduce(function(total, row) {
            if (!row || row.classList.contains('child')) return total;
            const td = row.querySelector('[data-table="' + table + '"][data-field="' + field + '"]');
            return total + valorCelda(td);
        }, 0);
    }

    function pintarResumen(id, valor) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = Number(valor || 0).toLocaleString('es-CL', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function recalcularResumenTotalesPresupuesto() {
        Object.keys(resumenCampos).forEach(function(id) {
            const campo = resumenCampos[id];
            pintarResumen(id, sumaCampo(campo[0], campo[1]));
        });
    }

    window.recalcularResumenTotalesPresupuesto = recalcularResumenTotalesPresupuesto;

    document.addEventListener('DOMContentLoaded', function() {
        recalcularResumenTotalesPresupuesto();
        if (window.jQuery) {
            jQuery('#tablaDistribucion').on('draw.dt search.dt order.dt page.dt', recalcularResumenTotalesPresupuesto);
        }
    });

    document.addEventListener('input', function(e) {
        if (!e.target.closest('#tablaDistribucion')) return;
        window.setTimeout(recalcularResumenTotalesPresupuesto, 0);
    }, true);

    document.addEventListener('change', function(e) {
        if (!e.target.closest('#tablaDistribucion')) return;
        window.setTimeout(recalcularResumenTotalesPresupuesto, 0);
    }, true);

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#tablaDistribucion [data-table]')) return;
        window.setTimeout(recalcularResumenTotalesPresupuesto, 250);
    }, true);
})();
</script>
