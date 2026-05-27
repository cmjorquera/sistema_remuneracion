<?php

if (!function_exists('renderOffcanvasNoDocente')) {
    function renderOffcanvasNoDocente($idOffcanvas, $i, $descripcion, $id_funcionario, $ano, $id_colegio) {
        return "
    <div class='offcanvas offcanvas-end' tabindex='-1' id='{$idOffcanvas}'>
        <div class='offcanvas-header'>
            <h5 class='offcanvas-title text-primary'>
                <i class='bi bi-pencil-square me-2'></i>Descripción No Docente
            </h5>
            <button type='button' class='btn-close' data-bs-dismiss='offcanvas'></button>
        </div>
        <div class='offcanvas-body'>
            <textarea name='descripcion_offcanvas{$i}' class='form-control' rows='6'
                placeholder='Ej: Confección de horarios, apoyo en biblioteca, funciones administrativas, etc.'>{$descripcion}</textarea>
            <button type='button' class='btn btn-success mt-3 w-100'
                onclick='guardarDescripcionNoDocente({$id_funcionario}, {$ano}, {$id_colegio})'>
                <i class=\"bi bi-check2-circle me-1\"></i>Guardar Descripción NO Docentes
            </button>
        </div>
    </div>";
    }
}

if (!function_exists('renderOffcanvasTP')) {
    function renderOffcanvasTP($idOffcanvas, $titulo, $textareaId, $textareaName, $valor, $placeholder, $onClick) {
        return "
        <div class='offcanvas offcanvas-end' tabindex='-1' id='$idOffcanvas'>
            <div class='offcanvas-header border-bottom'>
                <h5 class='offcanvas-title text-primary'>
                    <i class='bi bi-pencil-square me-2'></i>$titulo
                </h5>
                <button type='button' class='btn-close' data-bs-dismiss='offcanvas'></button>
            </div>
            <div class='offcanvas-body'>
                <textarea id='$textareaId' 
                          name='$textareaName' 
                          class='form-control mb-3' 
                          rows='6'
                          placeholder='$placeholder'>" 
                          . htmlspecialchars($valor) . 
                "</textarea>
                <button type='button' class='btn btn-success w-100' onclick=\"$onClick\">
                    <i class=\"bi bi-check2-circle me-1\"></i> Guardar descripción
                </button>
            </div>
        </div>";
    }
}
