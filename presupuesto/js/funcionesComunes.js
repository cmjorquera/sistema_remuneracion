    // <!-- marcar los tr con color verde  -->

document.addEventListener('DOMContentLoaded', function() {
  const tabla = document.querySelector('#tablaDistribucion');
  if (!tabla) return;

  tabla.addEventListener('click', function(e) {
    const fila = e.target.closest('tbody tr');
    if (!fila) return;

    const yaSeleccionada = fila.classList.contains('fila-seleccionada');

    // 1) Limpia TODAS las filas seleccionadas en todos los TBODY
    tabla.querySelectorAll('tbody tr.fila-seleccionada').forEach(tr => {
      tr.classList.remove('fila-seleccionada');
    });

    // 2) Si la que clicaste no estaba seleccionada, la marcas
    if (!yaSeleccionada) {
      fila.classList.add('fila-seleccionada');
    }
    // Si sí estaba seleccionada, simplemente se queda todo sin selección
  });
});

    
    
    // <!--POPPER -->
      function initPopovers() {
      document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
        if (!el._popoverInit) {               // para no duplicar
          new bootstrap.Popover(el, {
            html: true,
            container: 'body',
            trigger: 'click'
          });
          el._popoverInit = true;
        }
      });
    }

function parseNumeroTutoria(raw) {
  var text = String(raw == null ? '' : raw).trim();
  if (!text) return 0;
  text = text
    .replace(/\s/g, '')
    .replace(/\.(?=\d{3}(?:\D|$))/g, '')
    .replace(',', '.')
    .replace(/[^\d.-]/g, '');
  var n = parseFloat(text);
  return isNaN(n) ? 0 : n;
}

function formatoHorasTutoria(n) {
  return Number(n || 0).toLocaleString('es-CL', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

function getProfJefeTutoria(td) {
  var direct = String(td && td.dataset ? (td.dataset.profJefe || '') : '').trim().toLowerCase();
  if (direct !== '') return direct;

  var tr = td ? td.closest('tr') : null;
  var prof = tr ? tr.querySelector('[data-table="clasificacion_docente"][data-field="prof_jefe"]') : null;
  return String(prof && prof.dataset ? (prof.dataset.value || '') : '').trim().toLowerCase();
}

function esProfesorJefeActivo(raw) {
  return raw === '1' || raw === 'x' || raw === 'si' || raw === 'sí';
}

function limpiarAlertaTutoria(td) {
  if (!td) return;
  if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    var tooltip = bootstrap.Tooltip.getInstance(td);
    if (tooltip) tooltip.dispose();
  }

  td.classList.remove('alerta-tutoria');
  td.removeAttribute('data-bs-toggle');
  td.removeAttribute('data-bs-html');
  td.removeAttribute('data-bs-placement');
  td.removeAttribute('data-bs-title');
  td.removeAttribute('title');
  td.querySelectorAll('.alerta-tutoria-icon').forEach(function (icon) {
    icon.remove();
  });
}

function agregarIconoAlertaTutoria(td) {
  if (!td || td.querySelector('.alerta-tutoria-icon')) return;

  var icon = document.createElement('i');
  icon.className = 'bi bi-arrow-repeat text-warning alerta-tutoria-icon';
  icon.setAttribute('aria-hidden', 'true');

  var badge = td.querySelector('.badge-auto');
  if (badge) {
    badge.appendChild(icon);
    return;
  }

  td.appendChild(icon);
}

function aplicarAlertasTutoria(root) {
  var scope = root || document;
  var celdas = scope.querySelectorAll
    ? scope.querySelectorAll('td[data-table="horas_no_lectivas_docente"][data-field="tutoria"]')
    : [];

  celdas.forEach(function (td) {
    limpiarAlertaTutoria(td);
  });
}

window.aplicarAlertasTutoria = aplicarAlertasTutoria;

function aplicarAlertasJefaturaCurso(root) {
  if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;

  var scope = root || document;
  var celdas = scope.querySelectorAll
    ? scope.querySelectorAll('td[data-table="horas_no_lectivas_docente"][data-field="jefatura_curso"]')
    : [];

  celdas.forEach(function (td) {
    if (td.classList.contains('editing')) return;

    var actual = parseNumeroTutoria(td.dataset.value || td.textContent || '0');
    var institucional = parseNumeroTutoria(td.dataset.defaultJefaturaValue || td.dataset.valor_jefatura || '0');
    var debeAlertar = Math.abs(actual - institucional) > 0.0001;

    limpiarAlertaTutoria(td);
    if (!debeAlertar) return;

    td.classList.add('alerta-tutoria');
    agregarIconoAlertaTutoria(td);

    var mensaje = [
      '<div class="text-start">',
      '<div>Jefatura de Curso es distinta al valor institucional.</div>',
      '<div>Revise Profesor Jefe para sincronizar o mantener el valor.</div>',
      '</div>'
    ].join('');

    td.setAttribute('data-bs-toggle', 'tooltip');
    td.setAttribute('data-bs-html', 'true');
    td.setAttribute('data-bs-placement', 'top');
    td.setAttribute('data-bs-title', mensaje);

    new bootstrap.Tooltip(td, {
      html: true,
      container: 'body',
      trigger: 'hover focus',
      placement: 'top'
    });
  });
}

window.aplicarAlertasJefaturaCurso = aplicarAlertasJefaturaCurso;

function renderBadgeTutoria(td, label) {
  if (!td) return;
  td.innerHTML = [
    '<div class="badge bg-secondary-subtle text-dark w-100 py-2 badge-auto">',
    '<i class="bi bi-calculator me-1"></i>',
    String(label || '0,00'),
    '<span class="badge-auto-unit"></span>',
    '</div>'
  ].join('');
}

function invalidarCeldaDataTables(td) {
  if (!td || typeof jQuery === 'undefined' || !jQuery.fn || !jQuery.fn.DataTable) return;

  var table = td.closest('table');
  if (!table || !jQuery.fn.DataTable.isDataTable(table)) return;

  try {
    jQuery(table).DataTable().cell(td).invalidate('dom');
  } catch (e) {
    // La celda pudo salir del DOM por paginacion/draw; no bloquea el guardado.
  }
}

function refrescarTotalesDesdeTutoria(td) {
  var tr = td ? td.closest('tr') : null;
  if (!tr) return;
  if (typeof window.recalcularTotalHorasNoLectivas === 'function') {
    window.recalcularTotalHorasNoLectivas(tr);
  }
  if (typeof window.recalcularResumenHorasFila === 'function') {
    window.recalcularResumenHorasFila(tr);
  }
  if (typeof window.recalcularTotalesPieTabla === 'function') {
    window.recalcularTotalesPieTabla();
  }
}

function celdasTutoriaMismoDocente(td) {
  if (!td) return [];
  var id = String(td.dataset.id || '').trim();
  var colegio = String(td.dataset.colegio || '').trim();
  var ano = String(td.dataset.ano || '').trim();
  if (!id || !colegio || !ano) return [td];

  return Array.from(document.querySelectorAll(
    'td[data-table="horas_no_lectivas_docente"][data-field="tutoria"][data-id="' + id + '"][data-colegio="' + colegio + '"][data-ano="' + ano + '"]'
  ));
}

async function guardarTutoriaDesdeRevision(td, valor, textoGuardando, textoError) {
  if (!td) return false;

  var valorNum = parseNumeroTutoria(valor);
  if (valorNum < 0) return false;

  var valorFixed = valorNum.toFixed(2);
  var payload = new URLSearchParams({
    id: String(td.dataset.id || ''),
    table: 'horas_no_lectivas_docente',
    field: 'tutoria',
    value: valorFixed,
    dtype: 'number',
    colegio: String(td.dataset.colegio || ''),
    ano: String(td.dataset.ano || '')
  });

  var htmlOriginal = td.innerHTML;
  td.innerHTML = '<span class="saving-label">' + (textoGuardando || 'Guardando...') + '</span>';

  try {
    var resp = await fetch('ajax/horas_no_lectivas_docente.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
      },
      body: payload.toString()
    });
    var json = await resp.json().catch(function () { return null; });
    if (!(json && json.ok)) {
      td.innerHTML = htmlOriginal;
      if (typeof Swal !== 'undefined') {
        Swal.fire(textoError || 'No se pudo guardar', (json && json.error) ? json.error : 'Intenta nuevamente.', 'error');
      }
      return false;
    }

    celdasTutoriaMismoDocente(td).forEach(function (cell) {
      cell.dataset.value = valorFixed;
      cell.dataset.source = valorNum > 0 ? 'manual' : 'zero';
      renderBadgeTutoria(cell, json.label || formatoHorasTutoria(valorNum));
      limpiarAlertaTutoria(cell);
      invalidarCeldaDataTables(cell);
    });
    refrescarTotalesDesdeTutoria(td);
    aplicarAlertasTutoria(document);

    td.classList.add('tutoria-sync-ok');
    setTimeout(function () {
      td.classList.remove('tutoria-sync-ok');
    }, 1300);
    return true;
  } catch (e) {
    td.innerHTML = htmlOriginal;
    if (typeof Swal !== 'undefined') {
      Swal.fire('Error de red', textoError || 'No se pudo guardar Tutoría.', 'error');
    }
    return false;
  }
}

async function pedirNuevoValorTutoria(institucional) {
  var result = await Swal.fire({
    icon: 'question',
    title: 'Ingresar nuevo valor',
    html: [
      '<div class="text-start">',
      '<p class="mb-1">Valor institucional de referencia: <b>' + formatoHorasTutoria(institucional) + '</b></p>',
      '</div>'
    ].join(''),
    input: 'number',
    inputValue: Number(institucional || 0).toFixed(2),
    inputAttributes: {
      min: '0',
      step: '0.25'
    },
    showCancelButton: true,
    confirmButtonText: 'Guardar',
    cancelButtonText: 'Cancelar',
    reverseButtons: true,
    allowOutsideClick: false,
    allowEscapeKey: true,
    buttonsStyling: false,
    customClass: {
      popup: 'modal-nice',
      title: 'modal-nice-title',
      htmlContainer: 'modal-nice-body',
      actions: 'modal-nice-actions',
      confirmButton: 'btn-cc btn-ok',
      cancelButton: 'btn-cc btn-cancel'
    },
    inputValidator: function (value) {
      var text = String(value == null ? '' : value).trim();
      if (text === '') return 'Ingresa un valor.';
      var n = Number(text.replace(/\s/g, '').replace(',', '.'));
      if (isNaN(n) || n < 0) return 'El valor debe ser mayor o igual a 0.';
      return null;
    },
    preConfirm: function (value) {
      return Number(String(value).replace(/\s/g, '').replace(',', '.')).toFixed(2);
    }
  });

  if (!result.isConfirmed) return null;
  return result.value;
}

async function sincronizarTutoriaInstitucional(td) {
  if (!td) return;

  var tutoria = parseNumeroTutoria(td.dataset.value || td.textContent || '0');
  var institucional = parseNumeroTutoria(td.dataset.defaultTutoriaValue || '0');

  if (typeof Swal === 'undefined') return;

  var result = await Swal.fire({
    icon: 'warning',
    title: 'Revisión de Tutoría',
    html: [
      '<div class="text-start">',
      '<p>El valor actual de Tutoría es: <b>' + formatoHorasTutoria(tutoria) + '</b><br>',
      'El valor institucional recomendado es: <b>' + formatoHorasTutoria(institucional) + '</b></p>',
      '<p>¿Deseas mantener el valor actual, sincronizar con el valor institucional o ingresar un nuevo valor?</p>',
      '</div>'
    ].join(''),
    showCancelButton: true,
    showDenyButton: true,
    confirmButtonText: 'Sincronizar con Seduc',
    denyButtonText: 'Ingresar nuevo valor',
    cancelButtonText: 'Mantener valor actual',
    reverseButtons: true,
    allowOutsideClick: false,
    allowEscapeKey: true,
    buttonsStyling: false,
    customClass: {
      popup: 'modal-nice',
      title: 'modal-nice-title',
      htmlContainer: 'modal-nice-body',
      actions: 'modal-nice-actions',
      confirmButton: 'btn-cc btn-ok',
      denyButton: 'btn-cc btn-ok',
      cancelButton: 'btn-cc btn-cancel'
    }
  });

  if (result.isConfirmed) {
    if (Math.abs(tutoria - institucional) < 0.0001) return;
    await guardarTutoriaDesdeRevision(td, institucional, 'Sincronizando...', 'No se pudo sincronizar');
    return;
  }

  if (result.isDenied) {
    var nuevoValor = await pedirNuevoValorTutoria(institucional);
    if (nuevoValor === null) return;
    await guardarTutoriaDesdeRevision(td, nuevoValor, 'Guardando...', 'No se pudo guardar Tutoría');
  }
}

document.addEventListener('click', function (ev) {
  var td = ev.target.closest('td[data-table="horas_no_lectivas_docente"][data-field="tutoria"].alerta-tutoria');
  if (!td) return;

  ev.preventDefault();
  ev.stopPropagation();
  ev.stopImmediatePropagation();
}, true);
    
    $(document).ready(function () {
    
      var tabla = $('#miTabla').DataTable({
        // tus opciones...
        scrollX: true,
        // ...
        initComplete: function () {
          initPopovers();
        },
        drawCallback: function () {
          initPopovers();
        }
      });
    
    });
    
    
        function parseOptions(str) {
        if (!str) return [];
        return str.split('|').map(p => {
            const [v, ...rest] = p.split(':');
            return {
                v: (v || '').trim(),
                t: (rest.join(':') || '').trim()
            };
        });
    }

    
          function formatearHoras(valor) {
            return valor.toLocaleString('es-CL', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    
    
  function initTablaLista() {
    var $tbl = $('.tabla_lista');
    var emptyMsg = ($tbl.attr('data-empty-msg') || 'Sin datos disponibles.').trim();

    // Mostrar pantalla de carga
    $('#pantalla-cargando').show();

    // Si ya existe, destruir (por si recargas por AJAX)
    if ($.fn.DataTable.isDataTable($tbl)) {
      $tbl.DataTable().destroy();
    }

    var dt = $tbl.DataTable({
      stateSave: true,
      paging: true,
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      stateLoadParams: function (settings, data) {
        if (data) data.length = 10;
        if (data) data.order = [];
      },
      order: [],
      columnDefs: [
        { targets: [0,1,2], orderable: false }
      ],
      scrollX: true,
      autoWidth: false,
      language: {
        decimal:        ',',
        thousands:      '.',
        info:           'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty:      'Sin registros disponibles',
        infoFiltered:   '(filtrado de _MAX_ registros)',
        lengthMenu:     'Mostrar _MENU_ registros',
        loadingRecords: 'Cargando...',
        processing:     'Procesando...',
        search:         'Buscar:',
        zeroRecords:    'No se encontraron resultados',
        emptyTable:     emptyMsg,
        paginate: {
          first:    'Primero',
          last:     'Último',
          next:     'Siguiente',
          previous: 'Anterior'
        }
      },
      dom: 'lBfrtip',
      buttons: [
        {
          extend: 'excelHtml5',
          text: 'Exportar Excel',
          title: 'Distribucion_' + new Date().toISOString().slice(0,10),
          exportOptions: { columns: ':visible' }
        }
      ],

      // Cuando DataTables termina → mostramos la página
      initComplete: function () {
        if (window.__ocultarCargando) window.__ocultarCargando();
        $('#pantalla-cargando').fadeOut(250);
        renumerarFilasVisibles(this.api());
        aplicarAlertasTutoria(document);
        aplicarAlertasJefaturaCurso(document);
      },
      drawCallback: function () {
        aplicarAlertasTutoria(document);
        aplicarAlertasJefaturaCurso(document);
      }
    });

    function renumerarFilasVisibles() {
      var filas = document.querySelectorAll('#tablaDistribucion tbody tr');
      var n = 1;
      filas.forEach(function (tr) {
        var td = tr.querySelector('td.dt-row-number');
        if (!td) return;
        td.textContent = String(n++);
      });
    }

    dt.on('draw.dt order.dt search.dt page.dt', function () {
      renumerarFilasVisibles();
      aplicarAlertasTutoria(document);
      aplicarAlertasJefaturaCurso(document);
    });

    setTimeout(renumerarFilasVisibles, 0);
    setTimeout(function () { aplicarAlertasTutoria(document); }, 0);
    setTimeout(function () { aplicarAlertasJefaturaCurso(document); }, 0);

    return dt;
  }

  // Al cargar la página
  $(function(){
    initTablaLista();
  });
    
    
    
    
    
    
    
