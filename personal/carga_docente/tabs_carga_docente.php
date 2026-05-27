<?php
if (!isset($gruposCargaDocente) || !is_array($gruposCargaDocente)) {
    $gruposCargaDocente = [];
}
?>

<aside class="carga-docente-sidebar" aria-label="Secciones de carga docente">
    <ul class="nav nav-pills carga-docente-tabs" id="tabsAsig1" role="tablist">

        <?php foreach ($gruposCargaDocente as $index => $grupoCargaDocente): ?>

            <?php
                $grupo = is_array($grupoCargaDocente) ? trim($grupoCargaDocente['grupo']) : trim($grupoCargaDocente);
                $tabTarget = is_array($grupoCargaDocente) ? trim(isset($grupoCargaDocente['tab_target']) ? $grupoCargaDocente['tab_target'] : '') : '';

                if ($tabTarget === '') {
                    $fallbackTabs = [
                        'CLASIFICACION_PROFESOR' => 'clasificacionProfesor',
                        'HORAS_LECTIVAS' => 'electivas',
                        'HORAS_NO_LECTIVAS' => 'noLectivas',
                        'HORAS_TECNICO_PEDAGOGICAS' => 'tecnicoPedagogicas',
                        'OTRAS_NO_DOCENTES' => 'otrasNoDocentes',
                        'TOTAL_HORAS' => 'totalHoras'
                    ];
                    $tabTarget = isset($fallbackTabs[$grupo]) ? $fallbackTabs[$grupo] : strtolower($grupo);
                    debugLog("TAB_TARGET VACIO PARA GRUPO {$grupo}; FALLBACK USADO: {$tabTarget}");
                }

                $active = ($index == 0) ? 'active' : '';
                $selected = ($index == 0) ? 'true' : 'false';
                $nombre = nombreGrupoCargaDocente($grupo);
                $icono = iconoGrupoCargaDocente($grupo);

                debugLog("RENDER TAB: " . $grupo . " -> " . $tabTarget);
            ?>

            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $active ?>"
                    id="tab-<?= htmlspecialchars($tabTarget, ENT_QUOTES, 'UTF-8') ?>"
                    data-bs-toggle="tab"
                    data-bs-target="#<?= htmlspecialchars($tabTarget, ENT_QUOTES, 'UTF-8') ?>"
                    type="button"
                    role="tab"
                    aria-controls="<?= htmlspecialchars($tabTarget, ENT_QUOTES, 'UTF-8') ?>"
                    aria-selected="<?= $selected ?>"
                >
                    <i class="bi <?= htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </li>

        <?php endforeach; ?>

    </ul>
</aside>
