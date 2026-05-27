        
        // modal de jornada Cronologica
 async function editarHtotal(el, id, colegio, ano, valorInicial) {
  try {
    // 1) Parse valor inicial (acepta "HH:MM:SS" o "HH:MM")
    const base = (valorInicial || '00:00:00').trim();
    let [h, m] = base.split(':');
    h = parseInt(h || '0', 10);
    m = parseInt(m || '0', 10);

    // 2) Modal de edición
    const { value: result, isConfirmed } = await Swal.fire({
      title: 'Total de horas',
      html: `
        <div style="
            background:#FFF4CC;
            color:#7A4E00;
            border:1px solid #F9D27D;
            border-radius:10px;
            padding:10px 12px;
            margin-bottom:10px;
            font-size:13px;
            display:flex; align-items:center; gap:8px;">
          <span style="font-size:16px;">⚠️</span>
          <div><strong>Recuerda:</strong> el máximo permitido es <strong>45 horas pedagógicas</strong> (45:00).</div>
        </div>

        <div style="display:flex; gap:8px; justify-content:center; align-items:center;">
          <div>
            <label style="display:block;font-size:12px;">Horas</label>
            <input id="swal-ht-h" type="text" inputmode="numeric" pattern="[0-9]*"
                   value="${h}" class="swal2-input" style="width:80px;text-align:center;">
          </div>
          <div>
            <label style="display:block;font-size:12px;">Minutos</label>
            <input id="swal-ht-m" type="text" inputmode="numeric" pattern="[0-9]*"
                   value="${m}" class="swal2-input" style="width:80px;text-align:center;">
          </div>
        </div>
      `,
      showCancelButton: true,
      confirmButtonText: 'Guardar',
      cancelButtonText: 'Cancelar',
      focusConfirm: false,
      heightAuto: false,

      willOpen: (popup) => {
        function soloNumerosEnRango(input, min, max) {
          input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '');
            if (input.value === '') return;
            let v = parseInt(input.value, 10);
            if (isNaN(v)) v = 0;
            if (v < min) v = min;
            if (v > max) v = max;
            input.value = String(v);
          });
        }
        const hInput = popup.querySelector('#swal-ht-h');
        const mInput = popup.querySelector('#swal-ht-m');
        if (hInput) soloNumerosEnRango(hInput, 0, 45);
        if (mInput) soloNumerosEnRango(mInput, 0, 59);
      },

      preConfirm: () => {
        const hVal = parseInt(document.getElementById('swal-ht-h').value || '0', 10);
        const mVal = parseInt(document.getElementById('swal-ht-m').value || '0', 10);

        const hh = Math.max(0, Math.min(45, isNaN(hVal) ? 0 : hVal));
        const mm = Math.max(0, Math.min(59, isNaN(mVal) ? 0 : mVal));

        if (hh === 45 && mm > 0) {
          Swal.showValidationMessage('El máximo permitido es 45:00');
          return false;
        }
        return { h: hh, m: mm };
      },

      customClass: {
        popup: 'modal-nice',
        title: 'modal-nice-title',
        htmlContainer: 'modal-nice-body',
        actions: 'modal-nice-actions',
        confirmButton: 'btn-cc btn-ok',
        cancelButton: 'btn-cc btn-cancel'
      }
    });

    if (!isConfirmed || !result) return;

    // 3) Formateo destino
    const pad2 = (n) => String(n).padStart(2, '0');
    const nuevoHHMM = `${pad2(result.h)}:${pad2(result.m)}`;
    const nuevoTime = `${nuevoHHMM}:00`;

    // 4) Feedback visual en celda
    const oldHTML = el.innerHTML;
    el.innerHTML = '<span style="font-size:12px">Guardando…</span>';

    // 5) Cierra modal edición y muestra loading (clave para que luego aparezca el success)
    Swal.close();
    await Swal.fire({
      title: 'Guardando…',
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => Swal.showLoading(),
      heightAuto: false,
      customClass: { popup: 'modal-nice' }
    });

    // 6) Payload
    const payload = new URLSearchParams({
      id: String(id),
      table: 'funcionario_anexo',
      field: 'htotal',
      value: nuevoTime,
      dtype: 'time',
      colegio: String(colegio),
      ano: String(ano)
    });

    // 7) Request
    const resp = await fetch('ajax/funcionario_anexo.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: payload.toString()
    });

    // 8) Parse JSON seguro
    let json = null;
    try { json = await resp.json(); } catch (e) {}

    // 9) Cierra loading
    Swal.close();

    if (json && json.ok) {
      // Actualiza UI
      el.textContent = json.label || nuevoHHMM;
      el.dataset.value = json.time || nuevoTime;

      const nombreCompleto = `${json.nombre || ''} ${json.apellido || ''}`.trim() || 'Funcionario';

      // Evita choque de modales (micro-tick)
      await new Promise(r => setTimeout(r, 0));

      // 10) Modal éxito
      await Swal.fire({
        icon: 'success',
        title: '¡Guardado exitosamente!',
        html: `
          <div style="text-align:center; line-height:1.6;">
            <p style="font-size:14px; margin:10px 0;"><strong>Jornada cronológica guardada</strong></p>
            <p style="font-size:13px; color:#666; margin:8px 0;">
              <strong>Funcionario:</strong> ${nombreCompleto}
            </p>
            <p style="font-size:13px; color:#666;">
              <strong>Horas totales:</strong> ${json.label || nuevoHHMM}
            </p>
          </div>
        `,
        confirmButtonText: 'OK',
        heightAuto: false,
        customClass: {
          popup: 'modal-nice',
          title: 'modal-nice-title',
          htmlContainer: 'modal-nice-body',
          actions: 'modal-nice-actions',
          confirmButton: 'btn-cc btn-ok'
        }
      });

    } else {
      // Revertir celda
      el.innerHTML = oldHTML;

      // Modal error (mejor que alert)
      await Swal.fire({
        icon: 'error',
        title: 'No se pudo guardar',
        text: (json && json.error) ? json.error : 'No se pudo guardar.',
        confirmButtonText: 'OK',
        heightAuto: false
      });
    }

  } catch (err) {
    console.error(err);
    await Swal.fire({
      icon: 'error',
      title: 'Error de red',
      text: 'Error de red guardando el cambio.',
      confirmButtonText: 'OK',
      heightAuto: false
    });
  }
}

    

      




    
    
    
    
function getMaxInt(input){  return parseInt(input.dataset.maxint || '59', 10); }
function getVMax(input){    return parseFloat(input.dataset.max || '59.00'); }
function formatHoursUi(num){
  return Number(num).toFixed(2).replace('.', ',');
}

function ingdecimal(evt, input){
  const key = evt.which || evt.keyCode;

  // ENTER => formatea y valida
  if (key === 13){
    evt.preventDefault();
    formatearHoras(input, /*strict*/true);
    return false;
  }

  // teclas de control
  if ([8,9,37,39,46].includes(key)) return true;

  const chr = (key === 188 || key === 44) ? ',' : String.fromCharCode(key);
  if (!(/[0-9,]/.test(chr))) return false;

  const next = valorPrevisto(input, chr);

  // 1 sola coma decimal
  if (chr === ',' && next.split(',').length - 1 > 1){ vibrar(input); return false; }

  // máx 2 decimales
  const p = next.indexOf(',');
  if (p > -1 && next.slice(p+1).length > 2){ vibrar(input); return false; }

  // límites
  const maxInt = getMaxInt(input);
  const vmax   = getVMax(input);

  const enteroStr = (p > -1 ? next.slice(0,p) : next).replace(/^0+(?=\d)/,'');
  if (enteroStr !== '' && Number(enteroStr) > maxInt){ vibrar(input, `Máximo ${maxInt}`); return false; }

  const num = Number(next.replace(',', '.'));
  if (!Number.isNaN(num) && num > vmax + 1e-9){ vibrar(input, `Máximo ${vmax.toFixed(2)}`); return false; }

  return true;
}

function validarPegado(e, input){
  const t = (e.clipboardData || window.clipboardData).getData('text').trim();
  if (!/^\d{1,3}(,\d{0,2})?$/.test(t)){ e.preventDefault(); vibrar(input, 'Use coma como separador decimal'); return false; }
  const maxInt = getMaxInt(input);
  const vmax   = getVMax(input);
  const [ent] = t.split(',');
  if (Number(ent) > maxInt || Number(t.replace(',', '.')) > vmax){ e.preventDefault(); vibrar(input, `Máximo ${vmax.toFixed(2)}`); return false; }
  return true;
}

function esHoraValidaConDataset(input){
  const v = (input.value || '').trim();
  if (v === '' || v === ',' || v.includes('.')) return false;
  const re = input.dataset.pattern ? new RegExp('^' + input.dataset.pattern + '$') : /^\d+(,\d{1,2})?$/;
  if (!re.test(v)) return false;

  const maxInt = getMaxInt(input);
  const vmax   = getVMax(input);
  const [ent]  = v.split(',');
  if (Number(ent) > maxInt) return false;
  if (parseFloat(v.replace(',', '.')) > vmax) return false;
  return true;
}

function formatearHoras(input, strict=false){
  let v = (input.value || '').trim();
  if (v === '' || v === ',') { input.value = ''; return; }
  if (v.includes('.')){ vibrar(input, 'Use coma como separador decimal'); return; }
  if (/^\d+,$/.test(v)) v += '00';
  if (!/^\d+(,\d{0,2})?$/.test(v)){ vibrar(input); return; }

  const maxInt = getMaxInt(input);
  const vmax   = getVMax(input);
  let [ent, dec=''] = v.split(',');

  const num = parseFloat(v.replace(',', '.'));
  if (Number(ent) > maxInt || num > vmax){
    if (strict){ vibrar(input, `Máximo ${vmax.toFixed(2)}`); return; }
    input.value = formatHoursUi(vmax); return; // (si prefieres bloquear, reemplaza por return;)
  }

  if (dec.length === 0) dec = '00';
  if (dec.length === 1) dec += '0';
  input.value = `${Number(ent)},${dec}`;
}




    function exportarFuncionarios(idColegio) {
        const params = new URLSearchParams({
            id_colegio: idColegio,
            vigente: "si"
        });

        window.location = "../personal/exportar_funcionarios_excell_.php?" + params.toString();
    }


    let tourCabecerasState = null;

    function ensureHeaderTourStyles() {
        if (document.getElementById('header-tour-style')) return;
        const style = document.createElement('style');
        style.id = 'header-tour-style';
        style.textContent = `
            .header-tour-backdrop{
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, .32);
                z-index: 2147483000;
            }
            .header-tour-highlight{
                position: relative;
                z-index: 2147483001 !important;
                box-shadow: inset 0 0 0 9999px rgba(255,255,255,.06), 0 0 0 3px rgba(255,255,255,.88), 0 0 0 7px rgba(0,0,0,.35) !important;
                border-radius: 10px;
            }
            .header-tour-card{
                position: fixed;
                width: min(340px, calc(100vw - 24px));
                background: #fff;
                border-radius: 12px;
                border: 1px solid rgba(0, 78, 140, .18);
                box-shadow: 0 18px 40px rgba(0,0,0,.22);
                z-index: 2147483002;
                padding: 0;
                color: #2b2b2b;
                overflow: hidden;
                isolation: isolate;
                transform: translateZ(0);
            }
            .header-tour-content{
                padding: 14px 16px 12px;
                background: #fff;
            }
            .header-tour-close{
                border: 0;
                background: transparent;
                color: rgba(255,255,255,.9);
                font-size: 18px;
                font-weight: 700;
                line-height: 1;
                margin-left: 12px;
                padding: 0;
            }
            .header-tour-head{
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                box-sizing: border-box;
                min-height: 46px;
                padding: 12px 16px;
                background: linear-gradient(135deg, #004E8C, #0066b3);
                border-bottom: 1px solid rgba(255,255,255,.12);
            }
            .header-tour-title{
                font-size: 15px;
                font-weight: 800;
                color: #fff;
                margin: 0;
                padding-right: 10px;
                flex: 1 1 auto;
            }
            .header-tour-body{
                font-size: 13px;
                line-height: 1.55;
                color: #2f3b4a;
                min-height: 108px;
                white-space: pre-line;
            }
            .header-tour-progress{
                display: flex;
                align-items: center;
                gap: 6px;
                margin-top: 14px;
                margin-bottom: 12px;
            }
            .header-tour-dot{
                width: 8px;
                height: 8px;
                border-radius: 999px;
                background: #d1d5db;
                flex: 0 0 auto;
            }
            .header-tour-dot.active{
                width: 20px;
                background: #6b7280;
            }
            .header-tour-actions{
                display: flex;
                justify-content: space-between;
                gap: 10px;
            }
            .header-tour-btn{
                min-width: 88px;
                border-radius: 10px;
                padding: 8px 12px;
                font-weight: 700;
                border: 1px solid rgba(0,0,0,.14);
                background: #f4f6f8;
                color: #2b2b2b;
            }
            .header-tour-btn.primary{
                background: #ffffff;
                border-color: rgba(0,0,0,.22);
                box-shadow: inset 0 0 0 2px rgba(0,0,0,.08);
            }
        `;
        document.head.appendChild(style);
    }

    function buildHeaderTourSteps() {
        return Array.from(document.querySelectorAll('#tablaDistribucion thead .th-info-btn[data-desc], .dataTables_scrollHead .th-info-btn[data-desc]'))
            .map((btn, index) => {
                const th = btn.closest('th');
                const title = String(btn.dataset.title || '').trim();
                const desc = String(btn.dataset.desc || '').trim();
                if (!th || !title || !desc) return null;
                return { index, th, title, desc };
            })
            .filter(Boolean);
    }

    function clearHeaderTour() {
        document.querySelectorAll('.header-tour-highlight').forEach(el => el.classList.remove('header-tour-highlight'));
        document.getElementById('header-tour-backdrop')?.remove();
        document.getElementById('header-tour-card')?.remove();
        if (tourCabecerasState?.onScroll) {
            document.removeEventListener('scroll', tourCabecerasState.onScroll, true);
        }
        if (tourCabecerasState?.onResize) {
            window.removeEventListener('resize', tourCabecerasState.onResize);
        }
        tourCabecerasState = null;
    }

    function positionHeaderTourCard(card, target) {
        if (!card || !target) return;
        const rect = target.getBoundingClientRect();
        const gap = 20;
        const cardWidth = Math.min(340, window.innerWidth - 24);
        const safeTop = 12;
        const safeBottom = window.innerHeight - 12;
        let left = rect.left;
        if (left + cardWidth > window.innerWidth - 12) {
            left = window.innerWidth - cardWidth - 12;
        }
        if (left < 12) left = 12;

        const cardHeight = card.offsetHeight || 240;
        let top = rect.bottom + gap;
        if (top + cardHeight > safeBottom) {
            top = rect.top - cardHeight - gap;
        }
        if (top < safeTop) top = safeTop;

        card.style.left = `${left}px`;
        card.style.top = `${top}px`;
    }

    function renderHeaderTourStep() {
        const state = tourCabecerasState;
        if (!state || !state.steps.length) return;

        const step = state.steps[state.index];
        if (!step || !step.th) return;

        document.querySelectorAll('.header-tour-highlight').forEach(el => el.classList.remove('header-tour-highlight'));
        step.th.classList.add('header-tour-highlight');
        step.th.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });

        let backdrop = document.getElementById('header-tour-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.id = 'header-tour-backdrop';
            backdrop.className = 'header-tour-backdrop';
            backdrop.addEventListener('click', clearHeaderTour);
            document.body.appendChild(backdrop);
        }

        let card = document.getElementById('header-tour-card');
        if (!card) {
            card = document.createElement('div');
            card.id = 'header-tour-card';
            card.className = 'header-tour-card';
            document.body.appendChild(card);
        }

        const dots = state.steps.map((_, idx) =>
            `<span class="header-tour-dot${idx === state.index ? ' active' : ''}"></span>`
        ).join('');

        card.innerHTML = `
            <div class="header-tour-head">
                <div class="header-tour-title">${step.title}</div>
                <button type="button" class="header-tour-close" aria-label="Cerrar">×</button>
            </div>
            <div class="header-tour-content">
                <div class="header-tour-body">${step.desc}</div>
                <div class="header-tour-progress">${dots}</div>
                <div class="header-tour-actions">
                    <button type="button" class="header-tour-btn" ${state.index === 0 ? 'disabled' : ''}>Anterior</button>
                    <button type="button" class="header-tour-btn primary">${state.index === state.steps.length - 1 ? 'Cerrar' : 'Siguiente'}</button>
                </div>
            </div>
        `;

        card.querySelector('.header-tour-close')?.addEventListener('click', clearHeaderTour);
        const [backBtn, nextBtn] = card.querySelectorAll('.header-tour-btn');
        backBtn?.addEventListener('click', function() {
            if (tourCabecerasState.index > 0) {
                tourCabecerasState.index -= 1;
                renderHeaderTourStep();
            }
        });
        nextBtn?.addEventListener('click', function() {
            if (tourCabecerasState.index >= tourCabecerasState.steps.length - 1) {
                clearHeaderTour();
                return;
            }
            tourCabecerasState.index += 1;
            renderHeaderTourStep();
        });

        positionHeaderTourCard(card, step.th);
    }

    function iniciarTourCabecerasDistribucion() {
        const steps = buildHeaderTourSteps();
        if (!steps.length) return false;

        clearHeaderTour();
        ensureHeaderTourStyles();

        const onScroll = function() {
            if (!tourCabecerasState) return;
            const card = document.getElementById('header-tour-card');
            const step = tourCabecerasState.steps[tourCabecerasState.index];
            if (card && step?.th) positionHeaderTourCard(card, step.th);
        };
        const onResize = function() {
            if (!tourCabecerasState) return;
            const card = document.getElementById('header-tour-card');
            const step = tourCabecerasState.steps[tourCabecerasState.index];
            if (card && step?.th) positionHeaderTourCard(card, step.th);
        };

        tourCabecerasState = {
            steps,
            index: 0,
            onScroll,
            onResize
        };

        document.addEventListener('scroll', onScroll, true);
        window.addEventListener('resize', onResize);
        renderHeaderTourStep();
        return true;
    }

    function mostrarAyudaTabla() {
        Swal.fire({
            title: 'Cómo usar esta vista',
            html: `
          <div style="text-align:left">
            <ul class="mb-2" style="padding-left:18px">
              <li><b>Edición rápida:</b> puedes <em>hacer clic</em> en ciertos recuadros para modificar datos. Si el campo es una <b>descripción</b>, se abrirá un modal para escribir texto.</li>
              <li><b>Ordenar columnas:</b> en los encabezados hay <b>flechas</b> que permiten ordenar asc/desc.</li>
              <li><b>Buscador:</b> el cuadro de búsqueda filtra por <i>RUN, nombre y otras características</i> del funcionario.</li>
              <li><b>Totales inferiores:</b> en los bloques de la parte baja verás la <b>suma</b> (o total) de cada columna relevante.</li>
              <li><b>Descarga:</b> usa el botón con ícono de <b>descarga</b> para exportar el Excel.</li>
            </ul>
            <small>Tip: si algo no guarda, revisa conexión o permisos. Los campos con validación muestran un aviso.</small>
          </div>
        `,
            confirmButtonText: 'Entendido',
            heightAuto: false,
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

    function accionTerciaria() {
        iniciarTourCabecerasDistribucion();
    }

    function openHeaderInfoModal(btn) {
        const title = String(btn?.dataset?.title || 'Información').trim();
        const desc = String(btn?.dataset?.desc || '').trim();
        const normalized = title
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

        let html = `<p>${desc || 'Sin descripción disponible.'}</p>`;

        if (normalized.includes('total horas lectivas')) {
            html = `
                <p>
                    El valor correspondiente a <b>Total Horas Lectivas</b> se <b>calcula automáticamente</b>.
                </p>
                <p>
                    Este total corresponde a una suma establecida desde planificación y
                    <b>no se modifica manualmente</b> en esta pantalla.
                </p>
                <div class="formula-box">
                    <div class="formula-title">Detalle del cálculo</div>
                    <div style="font-size:12px;">
                        <strong>Entradas involucradas:</strong> Asignatura 1 + Asignatura 2 + Asignatura 3 +
                        Electivos + Acompa/Co-teacher + Formación/Asamblea
                    </div>
                    <div class="formula-code">
                        HL Total = HL Asig.1 + HL Asig.2 + HL Asig.3 + HL Electivos + HL Acompa + HL Form./Asamblea
                    </div>
                    <div style="font-size:12px;margin-top:8px;">
                        Este total alimenta el cálculo de <b>Planificación</b> mediante una fórmula definida en el sistema.
                    </div>
                </div>
                <p class="mt-2 text-muted" style="font-size:13px;">
                    Este dato no puede ser modificado manualmente desde esta pantalla.
                </p>
            `;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'Validación de información',
                html,
                confirmButtonText: 'Entendido',
                buttonsStyling: false,
                allowOutsideClick: false,
                allowEscapeKey: true,
                customClass: {
                    popup: 'modal-nice',
                    title: 'modal-nice-title',
                    htmlContainer: 'modal-nice-body',
                    actions: 'modal-nice-actions',
                    confirmButton: 'btn-cc btn-ok'
                }
            });
            return;
        }

        window.alert(`${title}\n\n${desc || 'Sin descripción disponible.'}`);
    }

    window.openHeaderInfoModal = openHeaderInfoModal;

    function isHeaderInfoButtonTarget(btn) {
        if (!btn) return false;
        return !!btn.closest('#tablaDistribucion, .dataTables_scrollHead, .dataTables_scroll');
    }

    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.th-info-btn');
        if (!isHeaderInfoButtonTarget(btn)) return;
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
        openHeaderInfoModal(btn);
    }, true);

    document.addEventListener('mousedown', function(e) {
        if (!isHeaderInfoButtonTarget(e.target.closest('.th-info-btn'))) return;
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
    }, true);

    document.addEventListener('mouseup', function(e) {
        if (!isHeaderInfoButtonTarget(e.target.closest('.th-info-btn'))) return;
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
    }, true);






function confirmarCambio(msgOrObj, titulo = 'Confirmar modificación') {
  const isObj = msgOrObj && typeof msgOrObj === 'object' && (
    'valor' in msgOrObj || 'campo' in msgOrObj || 'funcionario' in msgOrObj
  );
  const pedirHoras = !!(isObj && msgOrObj.pedirHoras);
  const horasInicial = String((isObj && msgOrObj.horasInicial != null) ? msgOrObj.horasInicial : '0.00');
  const horasLabel = String((isObj && msgOrObj.horasLabel) ? msgOrObj.horasLabel : 'Horas');
  const horasMax = Number((isObj && msgOrObj.horasMax != null) ? msgOrObj.horasMax : 54.00);
  const extraRows = Array.isArray(isObj && msgOrObj.extraRows) ? msgOrObj.extraRows : [];
  const infoHtml = String((isObj && msgOrObj.infoHtml) ? msgOrObj.infoHtml : '');
  const perfChoice = !!(isObj && msgOrObj.perfeccionamientoMartesChoice);
  const tutoriaChoice = !!(isObj && msgOrObj.tutoriaZeroChoice);
  const defaultChoice = perfChoice || tutoriaChoice;
  const defaultValue = String((isObj && msgOrObj.defaultValue != null) ? msgOrObj.defaultValue : '0.00');
  const defaultValueLabel = String((isObj && msgOrObj.defaultValueLabel) ? msgOrObj.defaultValueLabel : defaultValue);
  const manualValue = String((isObj && msgOrObj.manualValue != null) ? msgOrObj.manualValue : (isObj ? msgOrObj.valor : '0.00'));
  const manualValueLabel = String((isObj && msgOrObj.manualValueLabel) ? msgOrObj.manualValueLabel : manualValue);

  let html;
  if (isObj) {
    const valor = String(msgOrObj.valor ?? '');
    const campo = String(msgOrObj.campo ?? '');
    const funcionario = String(msgOrObj.funcionario ?? '');

    html = `
      <div class="cc-modal">
        <div class="cc-body">
          <div class="cc-left">
            <table class="cc-mini">
              <thead>
                <tr>
                  <th>Detalle</th>
                  <th class="txt-right">Valor</th>
                </tr>
              </thead>
              <tbody>
                ${funcionario ? `
                <tr>
                  <td>Funcionario</td>
                  <td class="txt-right"><b>${funcionario}</b></td>
                </tr>` : ''}
                <tr>
                  <td>Campo</td>
                  <td class="txt-right"><b>${campo}</b></td>
                </tr>
                <tr class="row-strong">
                  <td><b>Valor nuevo</b></td>
                  <td class="txt-right"><b>${valor}</b></td>
                </tr>
                ${extraRows.map(row => `
                <tr>
                  <td>${String(row?.detalle ?? '')}</td>
                  <td class="txt-right"><b>${String(row?.valor ?? '')}</b></td>
                </tr>`).join('')}
                ${pedirHoras ? `
                <tr>
                  <td>${horasLabel}</td>
                  <td class="txt-right">
                    <input id="cc-horas-input" type="text" value="${String(horasInicial) === '0.00' ? '' : horasInicial}"
                      placeholder="0.00"
                      class="swal2-input" style="width:120px; margin:0 0 0 auto; text-align:right;">
                  </td>
                </tr>` : ''}
                ${tutoriaChoice ? `
                <tr>
                  <td>Valor institucional</td>
                  <td class="txt-right"><b>${defaultValueLabel}</b></td>
                </tr>
                <tr>
                  <td>Nuevo valor</td>
                  <td class="txt-right">
                    <input id="cc-tutoria-input" type="text" value="${manualValueLabel}"
                      placeholder="0,00"
                      class="swal2-input" style="width:120px; margin:0 0 0 auto; text-align:right;">
                  </td>
                </tr>` : ''}
              </tbody>
            </table>
            ${infoHtml ? `<div style="margin-top:14px;">${infoHtml}</div>` : ''}
          </div>
        </div>
      </div>`;
  } else {
    html = String(msgOrObj || '');
  }

  if (typeof Swal !== 'undefined') {
    return Swal.fire({
      title: titulo,
      html,
      icon: 'question',
      showCancelButton: !defaultChoice,
      showDenyButton: defaultChoice,
      confirmButtonText: defaultChoice ? 'Nuevo valor' : 'Sí, guardar',
      denyButtonText: defaultChoice ? 'Valor por defecto' : '',
      cancelButtonText: 'Cancelar',
      reverseButtons: true,
      focusCancel: true,
      allowOutsideClick: false,
      allowEscapeKey: true,
      heightAuto: false,
      customClass: {
        popup: 'modal-nice',
        title: 'modal-nice-title',
        htmlContainer: 'modal-nice-body',
        actions: 'modal-nice-actions',
        confirmButton: 'btn-cc btn-ok',
        denyButton: 'btn-cc btn-ok',
        cancelButton: 'btn-cc btn-cancel'
      },

      preConfirm: () => {
        if (tutoriaChoice) {
          const input = document.getElementById('cc-tutoria-input');
          const rawInput = String(input ? input.value : '').trim();
          if (rawInput.includes('.')) {
            Swal.showValidationMessage('Use coma y no punto para los decimales.');
            return false;
          }
          const raw = rawInput.replace(',', '.');
          if (raw === '') {
            Swal.showValidationMessage('Ingrese el nuevo valor de tutoría.');
            return false;
          }
          const n = Number(raw);
          if (!Number.isFinite(n)) {
            Swal.showValidationMessage('Valor de tutoría no válido.');
            return false;
          }
          if (n <= 0 || n > 60) {
            Swal.showValidationMessage('El nuevo valor debe ser mayor a 0 y menor o igual a 60.');
            return false;
          }
          return { value: n.toFixed(2) };
        }
        if (!pedirHoras) return true;
        const input = document.getElementById('cc-horas-input');
        const rawInput = String(input ? input.value : '').trim();
        if (rawInput.includes('.')) {
          Swal.showValidationMessage('Use coma y no punto para los decimales.');
          return false;
        }
        const raw = rawInput.replace(',', '.');
        if (raw === '') {
          Swal.showValidationMessage('Ingrese horas para la asignatura.');
          return false;
        }
        const n = Number(raw);
        if (!Number.isFinite(n)) {
          Swal.showValidationMessage('Valor de horas no válido.');
          return false;
        }
        if (n < 0 || n > horasMax) {
          Swal.showValidationMessage(`Las horas deben estar entre 0 y ${formatHoursUi(horasMax)}.`);
          return false;
        }
        return { horas: n.toFixed(2) };
      },

      didOpen: (popup) => {
        // En confirmaciones normales removemos inputs ocultos de SweetAlert.
        // Si se solicita horas, mantenemos solo el input de horas.
        if (tutoriaChoice) {
          popup.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.id !== 'cc-tutoria-input') el.remove();
          });
          const tutoriaInput = popup.querySelector('#cc-tutoria-input');
          if (tutoriaInput) {
            tutoriaInput.focus();
            tutoriaInput.select();
          }
        } else if (!pedirHoras) {
          popup.querySelectorAll('input, select, textarea').forEach(el => el.remove());
        } else {
          popup.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.id !== 'cc-horas-input') el.remove();
          });
          const horasInput = popup.querySelector('#cc-horas-input');
          if (horasInput) {
            horasInput.addEventListener('focus', () => {
              if (String(horasInput.value).trim() === '0.00') {
                horasInput.value = '';
              }
            });
            horasInput.addEventListener('blur', () => {
              if (String(horasInput.value).trim() === '') {
                horasInput.value = '';
              }
            });
          }
        }
      }
    }).then(r => {
      if (defaultChoice) {
        if (r.isConfirmed) return { confirmed: true, mode: 'custom', value: tutoriaChoice ? (r.value?.value ?? manualValue) : null };
        if (r.isDenied) return { confirmed: true, mode: 'default', value: defaultValue, valueLabel: defaultValueLabel };
        return false;
      }
      if (!r.isConfirmed) return false;
      if (!pedirHoras) return true;
      return { confirmed: true, horas: r.value?.horas ?? '0.00' };
    });
  }

  // Fallback nativo
  if (isObj) {
    if (defaultChoice) {
      const usarNuevo = window.confirm(
        `${titulo}\n\n${msgOrObj.funcionario ? 'Funcionario: ' + msgOrObj.funcionario + '\n' : ''}` +
        `Campo: ${msgOrObj.campo}\nNuevo valor: ${msgOrObj.valor}\nValor por defecto: ${defaultValueLabel}\n\n` +
        `Aceptar = usar nuevo valor\nCancelar = usar valor por defecto`
      );
      return Promise.resolve({
        confirmed: true,
        mode: usarNuevo ? 'custom' : 'default',
        value: usarNuevo ? null : defaultValue,
        valueLabel: defaultValueLabel
      });
    }
    if (pedirHoras) {
      const ok = window.confirm(
        `${titulo}\n\n${msgOrObj.funcionario ? 'Funcionario: ' + msgOrObj.funcionario + '\n' : ''}` +
        `Campo: ${msgOrObj.campo}\nValor nuevo: ${msgOrObj.valor}`
      );
      if (!ok) return Promise.resolve(false);
      const h = window.prompt(horasLabel, horasInicial);
      if (h === null) return Promise.resolve(false);
      return Promise.resolve({ confirmed: true, horas: String(h).trim() });
    }
    return Promise.resolve(window.confirm(
      `${titulo}\n\n${msgOrObj.funcionario ? 'Funcionario: ' + msgOrObj.funcionario + '\n' : ''}` +
      `Campo: ${msgOrObj.campo}\nValor nuevo: ${msgOrObj.valor}`
    ));
  }
  return Promise.resolve(window.confirm((titulo ? (titulo + '\n\n') : '') + (msgOrObj || '')));
}




        function parseOptions(str) {
        if (!str) return [];
        return str.split('|').map(p => {
            const [v, ...r] = p.split(':');
            return {
                v: (v || '').trim(),
                t: (r.join(':') || '').trim()
            }
        })
    }

    function findLabel(opts, val) {
        const o = opts.find(x => String(x.v) === String(val));
        return o ? o.t : ''
    }

    // Beep corto + vibración opcional
    function beepBuzz() {
        try {
            const ac = new(window.AudioContext || window.webkitAudioContext)();
            const o = ac.createOscillator(),
                g = ac.createGain();
            o.type = 'square';
            o.frequency.value = 440;
            g.gain.value = .04;
            o.connect(g);
            g.connect(ac.destination);
            o.start();
            setTimeout(() => {
                o.stop();
                ac.close()
            }, 130);
        } catch (e) {}
        if (navigator.vibrate) navigator.vibrate(80);
    }

    // ---------- Normalizador/validador de horas ----------
    function normalizeHours(raw) {
        if (raw == null) raw = '';
        raw = String(raw).trim();
        if (raw === '' || raw === ',') return null;
        if (raw.includes('.')) return null;

        // Si viene sólo dígitos (sin coma), se interpreta como horas enteras: 5 -> 5,00 / 20 -> 20,00
        if (/^\d+$/.test(raw)) {
            raw = raw + ',00';
        }

        // Si viene algo tipo 12,7 o 12,789 → 12,70 / 12,78
        const m = raw.match(/^(\d{0,3})(?:,(\d{0,}))?$/);
        if (!m) return null;
        let ent = m[1] ? parseInt(m[1], 10) : 0;
        let dec = (m[2] || '').slice(0, 2).padEnd(2, '0');
        if (isNaN(ent)) ent = 0;
        const num = parseFloat(ent + '.' + dec);
        return isFinite(num) ? num : null;
    }

    function clampHours(num, max = 54) {
        if (num == null || isNaN(num)) return null;
        if (num < 0) return 0;
        if (num > max) return max;
        return num;
    }

    function formatHours(num) { // SIEMPRE con punto para backend y 2 decimales para UI
        if (num == null || isNaN(num)) return '0,00';
        return formatHoursUi(num);
    }

    function getHoursValidationMessage(input) {
        const raw = String(input?.value ?? '').trim();
        const max = parseFloat(input?.dataset?.max || '54.00');

        if (raw === '' || raw === ',') return 'Ingrese horas válidas';
        if (raw.includes('.')) return 'Use coma como separador decimal';
        if (!/^\d+(,\d{1,2})?$/.test(raw)) return 'Valor de horas no válido';
        return `Máximo permitido ${max.toFixed(2)}`;
    }

    // ---------- Aplica reglas especiales a inputs de horas ----------
    function attachHoursBehavior(input, td) {
        const max = parseFloat(td.dataset.max || '54.00');

        // filtro en vivo: sólo dígitos y coma decimal
        input.addEventListener('input', () => {
            const c = input.selectionStart;
            input.value = input.value.replace(/[^\d,]/g, '');
            input.setSelectionRange(c, c);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === '.' || e.key === 'Decimal') {
                e.preventDefault();
                input.classList.add('invalid', 'shake');
                beepBuzz();
                setTimeout(() => input.classList.remove('shake'), 450);
            }
        });

        function validateAndFormat(commit) {
            let n = normalizeHours(input.value);
            if (n === null) { // formato inválido
                input.classList.add('invalid', 'shake');
                beepBuzz();
                setTimeout(() => input.classList.remove('shake'), 450);
                if (commit) input.focus();
                return null;
            }
            // clamp por arriba
            if (n > max) {
                n = max;
                input.classList.add('invalid', 'shake');
                beepBuzz();
                setTimeout(() => input.classList.remove('shake'), 450);
            } else {
                input.classList.remove('invalid');
            }
            // siempre mostrar con 2 decimales al salir
            if (commit) input.value = formatHours(n);
            return n;
        }

        input.addEventListener('blur', () => validateAndFormat(true));
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                input.blur();
            }
        });

        // Al abrir, selecciona todo para reescribir rápido
        try {
            input.select();
        } catch (e) {}
    }





    // modales para descripcion 

