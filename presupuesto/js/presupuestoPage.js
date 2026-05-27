                    function infoDatoAutomatico(ev, td) {
                        ev.preventDefault();
                        ev.stopPropagation();

                        const campo = td?.dataset?.field || 'este dato';

                        Swal.fire({
                            icon: 'info',
                            title: 'Validación de información',
                            html: `
                                <p>
                                    El valor correspondiente a <b>${escapeHtml(campo)}</b> se
                                    <b>calcula automáticamente</b> según la información registrada
                                    en el sistema.
                                </p>
                                <p>
                                    En caso de detectar inconsistencias o requerir una corrección,
                                    se debe <b>informar a la persona encargada del área de
                                    Remuneraciones</b> para su revisión y confirmación.
                                </p>
                                <p class="mt-2 text-muted" style="font-size:13px;">
                                    Este dato no puede ser modificado manualmente desde esta pantalla.
                                </p>
                                `,
                            confirmButtonText: 'Entendido',
                            buttonsStyling: false,
                            allowOutsideClick: false,
                            allowEscapeKey: false,

                            customClass: {
                                popup: 'modal-nice',
                                title: 'modal-nice-title',
                                htmlContainer: 'modal-nice-body',
                                actions: 'modal-nice-actions',
                                confirmButton: 'btn-cc btn-ok',
                                cancelButton: 'btn-cc btn-cancel'
                            }
                        });
                    }

                    function escapeHtml(str) {
                        return String(str)
                            .replaceAll('&', '&amp;')
                            .replaceAll('<', '&lt;')
                            .replaceAll('>', '&gt;')
                            .replaceAll('"', '&quot;')
                            .replaceAll("'", '&#039;');
                    }

    async function moDescripcion_horas_no_lectivas(td) {
        if (!td) return;
        const id = td.dataset.id || '';
        const colegio = td.dataset.colegio || '';
        const ano = td.dataset.ano || '';

        // Texto actual (mostrar '—' si está vacío)
        const currentText = (td.textContent || '').trim();
        const initial = (currentText === '—') ? '' : currentText;

        const {
            value: newText,
            isConfirmed
        } = await Swal.fire({
            title: 'Descripción de Otras HNL',
            input: 'textarea',
            inputValue: initial,
            inputAttributes: {
                'aria-label': 'Descripción de otras horas no lectivas',
                maxlength: 1000
            },
            inputLabel: 'Puedes detallar actividades, objetivos o contexto.',
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            heightAuto: false,
            allowOutsideClick: false,
            allowEscapeKey: false,
            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok',
                cancelButton: 'btn-cc btn-cancel'
            }
        });

        if (!isConfirmed) return;

        // Normaliza (trim y tope opcional de largo)
        const value = (newText || '').trim().slice(0, 1000);

        const payload = new URLSearchParams({
            id,
            table: 'horas_no_lectivas_docente',
            field: 'descripcion_otras',
            value,
            dtype: 'text',
            colegio,
            ano
        });

        const textoOriginal = currentText || '—';
        td.textContent = 'Guardando…';

        try {
            const resp = await fetch('ajax/horas_no_lectivas_docente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });

            let json = null;
            try {
                json = await resp.json();
            } catch (e) {}

            if (json && json.ok) {
                td.textContent = value || '—';
            } else {
                td.textContent = textoOriginal;
                alert((json && json.error) ? json.error : 'No se pudo guardar.');
            }
        } catch (e) {
            td.textContent = textoOriginal;
            alert('Error de red guardando el cambio.');
        }
    }

    async function moDescripcion_horas_tecnico_pedagogicas(td) {
        if (!td || !td.classList.contains('editable')) return;

        const table = td.dataset.table || '';
        const field = td.dataset.field || '';
        const id = td.dataset.id || '';
        const colegio = td.dataset.colegio || '';
        const ano = td.dataset.ano || '';

        // Solo actuamos si es la celda correcta
        if (table !== 'horas_tecnico_pedagogicas_docente' || field !== 'descripcion_otras') {
            return;
        }

        const currentText = td.textContent.trim() === '—' ? '' : td.textContent.trim();

        const {
            value: newText,
            isConfirmed
        } = await Swal.fire({
            title: 'Descripción otras Horas Tecnico Pedagogicas',
            input: 'textarea',
            inputLabel: '',
            inputValue: currentText,
            inputAttributes: {
                'aria-label': 'Descripción de otras horas técnico-pedagógicas'
            },
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            heightAuto: false,
            allowOutsideClick: false,
            allowEscapeKey: false,

            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok',
                cancelButton: 'btn-cc btn-cancel'
            }
        });

        if (!isConfirmed) return;

        const payload = new URLSearchParams({
            id,
            table,
            field,
            value: newText,
            dtype: 'text',
            colegio,
            ano
        });

        const textoOriginal = currentText || '—';
        td.textContent = 'Guardando…';

        try {
            const resp = await fetch('ajax/horas_tecnico_pedagogicas_docente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            });

            let json = null;
            try {
                json = await resp.json();
            } catch (e) {}

            if (json && json.ok) {
                td.textContent = newText || '—';
            } else {
                td.textContent = textoOriginal;
                alert((json && json.error) ? json.error : 'No se pudo guardar.');
            }
        } catch (e) {
            td.textContent = textoOriginal;
            alert('Error de red guardando el cambio.');
        }
    }

    async function moDescrip_horas_no_Docentes(td) {
        const table = td.dataset.table || '';
        const field = td.dataset.field || '';
        const id = td.dataset.id || '';
        const colegio = td.dataset.colegio || '';
        const ano = td.dataset.ano || '';

        const currentText = td.textContent.trim() === '—' ? '' : td.textContent.trim();

        const {
            value: newText,
            isConfirmed
        } = await Swal.fire({
            title: 'Descripción horas no docentes',
            input: 'textarea',
            inputLabel: 'Puedes detallar actividades, objetivos o contexto.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            inputValue: currentText,
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok',
                cancelButton: 'btn-cc btn-cancel'
            }
        });

        if (!isConfirmed) return;

        const payload = new URLSearchParams({
            id,
            table,
            field,
            value: newText,
            dtype: 'text',
            colegio,
            ano
        });

        const oldText = currentText;
        td.textContent = 'Guardando…';

        fetch('ajax/horas_no_docentes_docente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: payload.toString()
            })
            .then(r => r.json().catch(() => null))
            .then(json => {
                if (json && json.ok) {
                    td.textContent = newText || '—';
                } else {
                    td.textContent = oldText || '—';
                    alert((json && json.error) ? json.error : 'No se pudo guardar.');
                }
            })
            .catch(() => {
                td.textContent = oldText || '—';
                alert('Error de red guardando el cambio.');
            });
    }

    function mostrarInfoValorHora(btn) {
        const tr = btn.closest('tr');
        const table = tr?.closest('table');
        if (!tr || !table) return;

        // ====== Helpers mínimos ======
        const clean = (s) => String(s ?? '').replace(/\u00A0/g, ' ').replace(/\s+/g, ' ').trim();
        const esc = (s) => String(s ?? '')
            .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;').replaceAll("'", '&#039;');

        const ths = Array.from(table.querySelectorAll('thead tr:last-child th'));
        const tds = Array.from(tr.querySelectorAll('td'));
        const len = Math.min(ths.length, tds.length);

        const findByHeader = (needles) => {
            const arr = Array.isArray(needles) ? needles : [needles];
            for (let i = 0; i < len; i++) {
                const h = clean(ths[i]?.innerText).toLowerCase();
                if (!h) continue;
                if (arr.some(n => h.includes(String(n).toLowerCase()))) return clean(tds[i]?.innerText);
            }
            return '';
        };

        const toNumber = (v) => {
            const s = clean(v).replace(/\$/g, '').replace(/\./g, '').replace(/,/g, '.').replace(/[^\d.-]/g, '');
            const n = parseFloat(s);
            return isFinite(n) ? n : 0;
        };

        const fmtCL = (n, d = 2) => (isFinite(n) ? n : 0).toLocaleString('es-CL', {
            minimumFractionDigits: d,
            maximumFractionDigits: d
        });

        const funcionarioId = Number(tr.querySelector('td[data-id]')?.dataset?.id || 0);
        const colegioId = Number(tr.dataset.colegio || 0);
        const anoFila = Number(tr.dataset.ano || new Date().getFullYear());

        // ====== Título ======
        const rutTxt = findByHeader(['rut']);
        const nombreTxt = findByHeader(['nombre']); // cubre tu "Nombreaasasa"
        const modalTitle = nombreTxt ? esc(nombreTxt) : 'Resumen de Información';
        const modalSubtitle = rutTxt ? `RUT: ${esc(rutTxt)}` : '';
        const pdfUrl = `ajax/descargar_resumen_funcionario_pdf.php?id_funcionario=${encodeURIComponent(funcionarioId)}&id_colegio=${encodeURIComponent(colegioId)}&ano=${encodeURIComponent(anoFila)}`;

        // ====== Roles ======
        const pjTxt = findByHeader(['profesor jefe']);
        const jdTxt = findByHeader(['jefe depto']);
        const coTxt = findByHeader(['coordinador']);

        const esProfesorJefe = clean(pjTxt).toUpperCase() === 'X';
        const esJefeDepto = clean(jdTxt).toUpperCase() === 'X';
        const esCoordinador = clean(coTxt).toUpperCase() === 'X';

        const rolesDotsHtml = `
    <div class="role-dots role-dots-modal" aria-label="Roles del docente">
      <span class="role-dot ${esProfesorJefe ? 'on' : 'off'}" title="Profesor Jefe: ${esProfesorJefe ? 'Sí' : 'No'}">
        <i class="bi bi-person-badge"></i>
        ${esProfesorJefe ? '<span class="role-check"><i class="bi bi-check"></i></span>' : ''}
      </span>
      <span class="role-dot ${esJefeDepto ? 'on' : 'off'}" title="Jefe Depto.: ${esJefeDepto ? 'Sí' : 'No'}">
        <i class="bi bi-diagram-3"></i>
        ${esJefeDepto ? '<span class="role-check"><i class="bi bi-check">*********</i></span>' : ''}
      </span>
      <span class="role-dot ${esCoordinador ? 'on' : 'off'}" title="Coordinador: ${esCoordinador ? 'Sí' : 'No'}">
        <i class="bi bi-compass"></i>
        ${esCoordinador ? '<span class="role-check"><i class="bi bi-check">*********</i></span>' : ''}
      </span>
    </div>
  `;

        // ====== Tabla izquierda (excluye campos) ======
        const tdInfo = btn.closest('td');
        const idxInfo = tdInfo ? tds.indexOf(tdInfo) : -1;

        const exclude = [
            'n°', 'nº', 'numero', 'número',
            'rut', 'nombre',
            'descripción', 'descripcion',
            'profesor jefe', 'jefe depto', 'coordinador'
        ];

        let leftRowsHtml = '';
        for (let i = 0; i < len; i++) {
            if (i === idxInfo) continue;

            const label = clean(ths[i]?.innerText) || `Col ${i + 1}`;
            const labelLow = label.toLowerCase();
            if (exclude.some(x => labelLow.includes(x))) continue;

            const value = clean(tds[i]?.innerText) || '—';

            leftRowsHtml += `
      <tr>
        <td style="width:46%; padding:8px 10px; background:#F7FBFF; border:1px solid rgba(0,78,140,.12); font-weight:800; color:#004E8C;">
          ${esc(label)}
        </td>
        <td style="padding:8px 10px; border:1px solid rgba(0,0,0,.08);">
          ${esc(value)}
        </td>
      </tr>
    `;
        }

        // ====== Resumen de horas ======
        const HT = toNumber(findByHeader(['horas totales', 'horas total']));
        const totLect = toNumber(findByHeader(['total horas lectivas', 'total hrs lectivas', 'total hrs lect']));
        const totNoLect = toNumber(findByHeader(['total horas no lectivas', 'total hrs no lectivas',
            'total hrs no lect']));
        const totTP = toNumber(findByHeader(['total hrs téc', 'total hrs tec', 'total hrs técnico',
            'total hrs tecnico p', 'total hrs tec pedag'
        ]));
        const totNoDoc = toNumber(findByHeader(['total horas no docentes', 'total hrs no docentes',
            'total hrs no doc']));

        const txtDistrib = findByHeader(['total hrs distribuidas', 'total hrs. distribuidas', 'total hrs distrib']);
        const distrib = txtDistrib ? toNumber(txtDistrib) : (totLect + totNoLect + totTP + totNoDoc);

        const txtDiff = findByHeader(['diferencia con ht', 'diferencia ht', 'diferencia con horas totales']);
        const diff = txtDiff ? toNumber(txtDiff) : (HT - distrib);

        const diffBg = (Math.abs(diff) < 0.01) ? '#16a34a' : (diff > 0 ? '#b91c1c' : '#b45309');
        const diffLabel = (Math.abs(diff) < 0.01) ? 'Sin diferencia' : (diff > 0 ? 'Faltan horas' : 'Horas excedidas');

        const rowRight = (label, value, strong) => `
    <div style="display:flex; justify-content:space-between; gap:10px; padding:7px 10px; border:1px solid rgba(0,0,0,.08); border-radius:10px; background:#fff;">
      <div style="font-weight:800; color:#004E8C; font-size:12px;">${esc(label)}</div>
      <div style="font-weight:${strong ? 900 : 700}; color:#111; font-size:12px;">${esc(value)}</div>
    </div>
  `;

        const resumenHtml = `
    <div style="border:1px solid rgba(0,78,140,.18); border-radius:14px; background:#ffffff; padding:10px;">
      <div style="font-weight:900; color:#004E8C; margin-bottom:8px;">Resumen de Horas</div>
      <div style="display:grid; gap:8px;">
        ${rowRight('Horas Totales (HT)', fmtCL(HT, 2), true)}
        ${rowRight('Total Horas Lectivas', fmtCL(totLect, 2))}
        ${rowRight('Total Horas No Lectivas', fmtCL(totNoLect, 2))}
        ${rowRight('Total Hrs Téc. Pedagógicas', fmtCL(totTP, 2))}
        ${rowRight('Total Horas No Docentes', fmtCL(totNoDoc, 2))}
        ${rowRight('Total Hrs Distribuidas', fmtCL(distrib, 2), true)}

        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:8px 10px; border-radius:10px; border:1px solid rgba(0,0,0,.08); background:${diffBg}; color:#fff;">
          <div style="font-weight:900; font-size:12px;">Diferencia con HT</div>
          <div style="text-align:right;">
            <div style="font-weight:900; font-size:12px;">${esc(fmtCL(diff, 2))}</div>
            <div style="font-weight:700; font-size:11px; opacity:.95;">${esc(diffLabel)}</div>
          </div>
        </div>

        <div style="margin-top:2px; font-size:11px; color:#4b5563;">
          Distribuidas = Lectivas + No Lectivas + Téc. Pedagógicas + No Docentes
        </div>
      </div>
    </div>
  `;

        // ====== Cálculo Valor Hora ======
        const tdValorHora = tr.querySelector('td[data-field="valorHora"]');
        const sueldo = Number(tdValorHora?.dataset?.sueldo || 0);
        const totalHoras = Number(tdValorHora?.dataset?.totalhoras || 0);
        const valorHora = Number(tdValorHora?.dataset?.value || 0);

        const calcVHHtml = (sueldo && totalHoras && valorHora) ? `
    <div style="margin-top:10px; padding:10px; border:1px solid rgba(0,78,140,.18); border-radius:14px; background:#ffffff;">
      <div style="font-weight:900; color:#004E8C; margin-bottom:6px;">Cálculo Valor Hora</div>
      <div style="font-size:12px;"><strong>Sueldo:</strong> $ ${sueldo.toLocaleString('es-CL')}</div>
      <div style="font-size:12px;"><strong>Horas totales:</strong> ${fmtCL(totalHoras, 2)}</div>
      <div style="margin:8px 0; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size:11px; color:#475569;">
        ValorHora = Sueldo ÷ HorasTotales
      </div>
      <div style="font-weight:900; color:#004E8C; font-size:13px;">
        Resultado: $ ${valorHora.toLocaleString('es-CL')}
      </div>
    </div>
  ` : '';

        // ====== Modal ======
        Swal.fire({
            title: modalTitle,
            html: `
    <div class="text-start">

      <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:14px; margin-bottom:10px;">
        <div style="flex:1 1 auto;">
          ${modalSubtitle ? `
            <div style="margin-top:-6px; margin-bottom:6px; color:#64748b; font-weight:700; font-size:12px;">
              ${modalSubtitle}
            </div>
          ` : ''}
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex:0 0 auto;">
          <button type="button" class="vh-pdf-btn"
            data-pdf-url="${esc(pdfUrl)}"
            title="Descargar PDF"
            style="width:38px; height:38px; border-radius:999px; border:1px solid rgba(0,78,140,.18); background:#F7FBFF; color:#C62828; display:inline-flex; align-items:center; justify-content:center; box-shadow:0 6px 14px rgba(0,0,0,.06);">
            <i class="bi bi-file-earmark-pdf-fill" style="font-size:16px;"></i>
          </button>
          ${rolesDotsHtml}
        </div>
      </div>

      <!-- TABS -->
      <div style="display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:8px; margin:12px 0 12px;">

      
        <button type="button" class="vh-tab-btn active" data-tab="vh-tab-resumen"
          style="width:100%; border:1px solid rgba(0,78,140,.25); background:#004E8C; color:#fff; padding:9px 10px; border-radius:10px; font-weight:800; font-size:12px;">
          Resumen de Horas
        </button>

        <button type="button" class="vh-tab-btn" data-tab="vh-tab-vh"
          style="width:100%; border:1px solid rgba(0,78,140,.25); background:#F7FBFF; color:#004E8C; padding:9px 10px; border-radius:10px; font-weight:800; font-size:12px;">
          Cálculo Valor Hora
        </button>

        <button type="button" class="vh-tab-btn" data-tab="vh-tab-detalle"
          style="width:100%; border:1px solid rgba(0,78,140,.25); background:#F7FBFF; color:#004E8C; padding:9px 10px; border-radius:10px; font-weight:800; font-size:12px;">
          Detalle
        </button>


        <button type="button" class="vh-tab-btn" data-tab="vh-tab-grafico"
        style="width:100%; border:1px solid rgba(0,78,140,.25); background:#F7FBFF; color:#004E8C;
                padding:9px 10px; border-radius:10px; font-weight:800; font-size:12px;">
        Gráfico
        </button>

      </div>

      <!-- PANES -->
      <div>
        <!-- 1) Resumen -->
        <div id="vh-tab-resumen" class="vh-tab-pane" style="display:block;">
          ${resumenHtml}
        </div>

        <!-- 2) Valor Hora -->
        <div id="vh-tab-vh" class="vh-tab-pane" style="display:none;">
          ${calcVHHtml ? calcVHHtml : `
            <div style="padding:10px; border:1px dashed rgba(0,78,140,.25); border-radius:12px; color:#64748b; font-weight:700;">
              No hay información de Valor Hora disponible para esta fila.
            </div>
          `}
        </div>

        <!-- 3) Detalle (tabla campo/valor) -->
        <div id="vh-tab-detalle" class="vh-tab-pane" style="display:none;">
          <div style="max-height:58vh; overflow:auto; padding-right:6px;">
            <table style="width:100%; border-collapse:separate; border-spacing:0 8px;">
              ${leftRowsHtml}
            </table>
          </div>
        </div>

        <!-- 4) Datos personales (avatar + card) -->
        <div id="vh-tab-personal" class="vh-tab-pane" style="display:none;">
          <div style="border:1px solid rgba(0,78,140,.18); border-radius:14px; background:#ffffff; padding:12px;">
            <div style="display:flex; gap:12px; align-items:center;">
              <div style="
                width:56px; height:56px; border-radius:50%;
                background:linear-gradient(135deg, rgba(0,78,140,.12), rgba(0,59,111,.06));
                border:1px solid rgba(0,78,140,.25);
                display:flex; align-items:center; justify-content:center;
                color:#004E8C; font-weight:900; font-size:18px;
              ">
                <i class="bi bi-person-fill"></i>
              </div>

              <div style="min-width:0;">
                <div style="font-weight:900; color:#0f172a; font-size:16px; line-height:1.2;">
                  ${modalTitle}
                </div>
                ${modalSubtitle ? `
                  <div style="margin-top:2px; color:#64748b; font-weight:700; font-size:12px;">
                    ${modalSubtitle}
                  </div>
                ` : ''}
              </div>
            </div>

            <div style="margin-top:10px;">
              <div style="font-weight:900; color:#004E8C; margin-bottom:6px;">Roles</div>
              ${rolesDotsHtml}
            </div>

            <div style="margin-top:10px; font-size:12px; color:#64748b;">
              Información de referencia del docente. Para cambios administrativos, gestionar con la unidad correspondiente.
            </div>
          </div>
        </div>
            <div id="vh-tab-grafico" class="vh-tab-pane" style="display:none;">
            <div style="display:grid; grid-template-columns:1.1fr .9fr; gap:12px;">

                <!-- Izquierda: Distribución -->
                <div style="border:1px solid rgba(0,78,140,.18); border-radius:14px; padding:10px;">
                <div style="font-weight:900; color:#004E8C; margin-bottom:6px;">
                    Distribución de las horas
                </div>
                <canvas id="chartDistribucion" height="160"></canvas>

                <div style="margin-top:8px; font-size:11px; color:#64748b;">
                    Lectivas / No lectivas / Téc. Pedagógicas / No Docentes
                </div>
                </div>

                <!-- Derecha: Totales vs Distribuidas -->
                <div style="border:1px solid rgba(0,78,140,.18); border-radius:14px; padding:10px;">
                <div style="font-weight:900; color:#004E8C; margin-bottom:6px;">
                    HT vs Distribuidas
                </div>
                <canvas id="chartTotales" height="160"></canvas>

                <table style="width:100%; margin-top:8px; font-size:12px;">
                    <tr><td>Horas Totales</td><td style="text-align:right;"><strong>${fmtCL(HT,2)}</strong></td></tr>
                    <tr><td>Horas Distribuidas</td><td style="text-align:right;"><strong>${fmtCL(distrib,2)}</strong></td></tr>
                    <tr style="border-top:1px solid #e5e7eb;">
                    <td><strong>Diferencia</strong></td>
                    <td style="text-align:right;"><strong>${fmtCL(diff,2)}</strong></td>
                    </tr>
                </table>
                </div>

            </div>
            </div>




      </div>

    </div>
  `,
            showCancelButton: true,
            allowOutsideClick: false,
            allowEscapeKey: false,
            confirmButtonText: 'Entendido',
            cancelButtonText: 'Cerrar',
            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok',
                cancelButton: 'btn-cc btn-cancel'
            },
            didOpen: () => {
                const root = Swal.getHtmlContainer();
                if (!root) return;

                const btns = root.querySelectorAll('.vh-tab-btn');
                const panes = root.querySelectorAll('.vh-tab-pane');
                const pdfBtn = root.querySelector('.vh-pdf-btn');

                let chartsInit = false;

                pdfBtn?.addEventListener('click', () => {
                    const url = pdfBtn.getAttribute('data-pdf-url');
                    if (!url) return;
                    window.open(url, '_blank', 'noopener');
                });

                btns.forEach(btn => {
                    btn.addEventListener('click', () => {
                        const id = btn.getAttribute('data-tab');

                        panes.forEach(p => p.style.display = (p.id === id) ? 'block' :
                            'none');
                        btns.forEach(b => {
                            const active = (b === btn);
                            b.classList.toggle('active', active);
                            b.style.background = active ? '#004E8C' : '#F7FBFF';
                            b.style.color = active ? '#fff' : '#004E8C';
                        });

                        // 👇 inicializa gráficos una sola vez
                        if (id === 'vh-tab-grafico' && !chartsInit) {
                            chartsInit = true;

                            // --- Gráfico 1: Distribución ---
                            new Chart(root.querySelector('#chartDistribucion'), {
                                type: 'doughnut',
                                data: {
                                    labels: ['Lectivas', 'No lectivas',
                                        'Téc. Pedagógicas', 'No Docentes'
                                    ],
                                    datasets: [{
                                        data: [totLect, totNoLect, totTP,
                                            totNoDoc
                                        ],
                                        backgroundColor: ['#2563eb',
                                            '#fb7185', '#fb923c',
                                            '#facc15'
                                        ],
                                        borderWidth: 1
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: {
                                            position: 'bottom'
                                        },
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) =>
                                                    `${ctx.label}: ${fmtCL(ctx.raw,2)}`
                                            }
                                        }
                                    }
                                }
                            });

                            // --- Gráfico 2: HT vs Distribuidas ---
                            new Chart(root.querySelector('#chartTotales'), {
                                type: 'bar',
                                data: {
                                    labels: ['Totales'],
                                    datasets: [{
                                            label: 'Horas Total (HT)',
                                            data: [HT],
                                            backgroundColor: '#60a5fa'
                                        },
                                        {
                                            label: 'Distribuidas',
                                            data: [distrib],
                                            backgroundColor: '#fca5a5'
                                        },
                                        {
                                            label: 'Diferencia',
                                            data: [diff],
                                            backgroundColor: '#fdba74'
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    scales: {
                                        y: {
                                            beginAtZero: true
                                        }
                                    },
                                    plugins: {
                                        legend: {
                                            position: 'bottom'
                                        }
                                    }
                                }
                            });
                        }
                    });
                });
            }



        });
    }
