function toNum(v) {
    const n = parseFloat(String(v ?? '').replace(',', '.').trim());
    return Number.isNaN(n) ? 0 : n;
}

function sumNodes(sel) {
    let s = 0;
    document.querySelectorAll(sel).forEach((el) => {
        s += toNum(el.value);
    });
    return s;
}

const fmt2 = (n) => toNum(n).toFixed(2);

function leerOpcion1() {
    return {
        cd: toNum((document.getElementById('totalHoras01') || {}).value),
        hl: sumNodes('.hl-total'),
        hnl: sumNodes('.nl-total'),
        tp: toNum((document.getElementById('htp_total') || {}).value),
        ond: sumNodes('.ht-no-docente'),
    };
}

function vibrar(el) {
    el.classList.remove('shake');
    void el.offsetWidth;
    el.classList.add('shake', 'is-invalid');
    setTimeout(() => el.classList.remove('is-invalid'), 600);
    if (navigator.vibrate) {
        navigator.vibrate(50);
    }
}

function valorPrevisto(input, key) {
    const start = input.selectionStart ?? input.value.length;
    const end = input.selectionEnd ?? input.value.length;
    return input.value.slice(0, start) + key + input.value.slice(end);
}

function ingdecimal(evt, input) {
    const key = evt.which || evt.keyCode;
    const chr = key === 46 ? '.' : String.fromCharCode(key);

    if ([8, 9, 13, 37, 39, 46].includes(key)) {
        return true;
    }
    if (!/[0-9.]/.test(chr)) {
        return false;
    }

    const proximo = valorPrevisto(input, chr);
    if (chr === '.' && proximo.split('.').length - 1 > 1) {
        vibrar(input);
        return false;
    }

    const punto = proximo.indexOf('.');
    if (punto > -1 && proximo.slice(punto + 1).length > 2) {
        vibrar(input);
        return false;
    }

    const maxInt = parseInt(input.dataset.maxint || '54', 10);
    const enteroStr = (punto > -1 ? proximo.slice(0, punto) : proximo).replace(/^0+(?=\d)/, '');
    if (enteroStr !== '' && Number(enteroStr) > maxInt) {
        vibrar(input);
        return false;
    }

    return true;
}

function validarPegado(e, input) {
    const texto = (e.clipboardData || window.clipboardData).getData('text');
    if (!/^\d{1,3}(\.\d{0,2})?$/.test(texto)) {
        e.preventDefault();
        vibrar(input);
        return false;
    }

    const maxInt = parseInt(input.dataset.maxint || '54', 10);
    const [ent] = texto.split('.');
    if (Number(ent) > maxInt) {
        e.preventDefault();
        vibrar(input);
        return false;
    }

    return true;
}

function formatearHoras(input) {
    let v = input.value.trim();
    if (v === '' || v === '.') {
        input.value = '';
        return;
    }
    if (!/^\d+(\.\d{0,2})?$/.test(v)) {
        vibrar(input);
        return;
    }

    const maxInt = parseInt(input.dataset.maxint || '54', 10);
    let [ent, dec = ''] = v.split('.');
    if (Number(ent) > maxInt) {
        vibrar(input);
        return;
    }

    if (dec.length === 0) {
        dec = '00';
    } else if (dec.length === 1) {
        dec += '0';
    }
    input.value = `${Number(ent)}.${dec}`;
}

function normalize(str) {
    let s = String(str || '').trim().replace(',', '.');
    s = s.replace(/[^0-9.]/g, '');
    const i = s.indexOf('.');
    if (i !== -1) {
        s = s.slice(0, i + 1) + s.slice(i + 1).replace(/\./g, '');
    }
    if (s.startsWith('.')) {
        s = `0${s}`;
    }
    return s;
}

function setHorasMask(input, { maxInt = 54, decs = 2 } = {}) {
    let prev = input.value;

    function formatFromDigits(digits) {
        if (digits.length <= 2) {
            return digits;
        }
        const ent = digits.slice(0, 2).replace(/^0+(?=\d)/, '') || '0';
        const dec = digits.slice(2, 2 + decs);
        return dec.length ? `${ent}.${dec}` : `${ent}.`;
    }

    function applyMask(raw) {
        const max = parseInt(input.dataset.maxint || maxInt, 10) || maxInt;
        let v = normalize(raw);
        let out;

        if (v.includes('.')) {
            let [ent, dec = ''] = v.split('.');
            ent = ent.replace(/\D/g, '').replace(/^0+(?=\d)/, '') || '0';
            dec = dec.replace(/\D/g, '').slice(0, decs);
            out = dec.length ? `${ent}.${dec}` : `${ent}.`;
        } else {
            out = formatFromDigits(v.replace(/\D/g, ''));
        }

        if (Number(out.split('.')[0] || '0') > max) {
            vibrar(input);
            return prev;
        }

        return out;
    }

    input.addEventListener('input', () => {
        const masked = applyMask(input.value);
        if (masked !== input.value) {
            const atEnd = document.activeElement === input;
            input.value = masked;
            if (atEnd) {
                try {
                    input.setSelectionRange(masked.length, masked.length);
                } catch (err) {}
            }
        }
        prev = input.value;
    });

    input.addEventListener('blur', () => {
        let v = input.value;
        if (!v) {
            return;
        }
        v = normalize(v);
        let [ent, dec = ''] = v.split('.');
        ent = ent || '0';
        if (dec.length === 0) {
            dec = '00';
        } else if (dec.length === 1) {
            dec += '0';
        }
        input.value = `${Number(ent)}.${dec}`;
        prev = input.value;
    });
}

function actualizarTotalDistribuidas() {
    const total = sumNodes('.hl-total') + sumNodes('.nl-total') + toNum((document.getElementById('htp_total') || {}).value) + sumNodes('.ht-no-docente');
    const out = document.querySelector('input[name="total_distribuidas1"]');
    if (out) {
        out.value = total.toFixed(2);
    }
}

function mostrarGraficoContrato() {
    const op1 = leerOpcion1();
    const HT = op1.cd;
    const DIST = op1.hl + op1.hnl + op1.tp + op1.ond;
    const DIF = HT - DIST;
    const status = Math.abs(DIF) <= 0.01
        ? 'Carga cuadrada'
        : DIF > 0
            ? `Faltan ${fmt2(DIF)} horas por distribuir`
            : `Sobran ${fmt2(Math.abs(DIF))} horas distribuidas`;

    Swal.fire({
        title: 'Distribución de Horas',
        width: 950,
        html: `
            <div class="row g-3">
                <div class="col-md-6">
                    <h6 class="mb-2">Totales por categoría</h6>
                    <canvas id="graficoHoras" height="190"></canvas>
                </div>
                <div class="col-md-6">
                    <h6 class="mb-2">Horas Totales vs Horas Distribuidas</h6>
                    <canvas id="graficoComparacion" height="190"></canvas>
                </div>
                <div class="col-12">
                    <hr class="my-2"/>
                    <div class="alert ${Math.abs(DIF) <= 0.01 ? 'alert-success' : DIF > 0 ? 'alert-warning' : 'alert-danger'} py-2 mb-2">
                        ${status}
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Horas</th>
                                    <th class="text-end">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Horas Totales (HT)</td><td class="text-end">${fmt2(HT)}</td></tr>
                                <tr><td>Horas Lectivas</td><td class="text-end">${fmt2(op1.hl)}</td></tr>
                                <tr><td>Horas No Lectivas</td><td class="text-end">${fmt2(op1.hnl)}</td></tr>
                                <tr><td>Horas Técnico-Pedagógicas</td><td class="text-end">${fmt2(op1.tp)}</td></tr>
                                <tr><td>Otras No Docentes</td><td class="text-end">${fmt2(op1.ond)}</td></tr>
                                <tr><td>Horas Distribuidas</td><td class="text-end">${fmt2(DIST)}</td></tr>
                                <tr class="fw-bold">
                                    <td>Diferencia</td>
                                    <td class="text-end">${DIF > 0 ? '+' : ''}${fmt2(DIF)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        `,
        showCloseButton: true,
        showConfirmButton: false,
        didOpen: () => {
            new Chart(document.getElementById('graficoHoras').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Lectivas', 'No lectivas', 'Téc. pedagógicas', 'No docentes'],
                    datasets: [{
                        label: 'Horas',
                        data: [op1.hl, op1.hnl, op1.tp, op1.ond],
                        backgroundColor: ['#0d6efd', '#4f8dd6', '#7aa9e8', '#0b5fa5'],
                    }],
                },
                options: {
                    responsive: true,
                    scales: {
                        y: { beginAtZero: true },
                    },
                },
            });

            new Chart(document.getElementById('graficoComparacion').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Totales'],
                    datasets: [
                        { label: 'Horas Total (HT)', data: [HT] },
                        { label: 'Total Distribuidas (2-5)', data: [DIST] },
                        { label: 'Diferencia (HT - Distribuidas)', data: [DIF] },
                    ],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: {
                        x: { beginAtZero: true },
                    },
                },
            });
        },
    });
}

function DescargaInfo() {
    const ctx = window.datDetContratoCtx || {};
    const id = ctx.id_funcionario || new URLSearchParams(window.location.search).get('id') || '';
    const colegio = ctx.id_colegio || '';
    const ano = ctx.ano || new Date().getFullYear();

    if (!id || !colegio) {
        Swal.fire('No se pudo descargar', 'Faltan datos del funcionario o colegio.', 'warning');
        return;
    }

    const url = `../presupuesto/ajax/descargar_resumen_funcionario_pdf.php?id_funcionario=${encodeURIComponent(id)}&id_colegio=${encodeURIComponent(colegio)}&ano=${encodeURIComponent(ano)}`;
    window.open(url, '_blank');
}

function DecargaInfo() {
    DescargaInfo();
}

function guardarDescripcionNoDocente(id, ano, id_colegio) {
    const offcanvas = document.getElementById(`offcanvas_${id}`);
    const textarea = offcanvas ? offcanvas.querySelector('textarea') : null;
    const descripcion = textarea ? textarea.value.trim() : '';

    if (descripcion === '') {
        Swal.fire('Descripcion vacia', 'Por favor ingresa una descripcion antes de guardar.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Deseas guardar esta descripcion?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Si, guardar',
        cancelButtonText: 'Cancelar',
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        fetch('../personal/guardar/guadarDescripcionOtasNoDocentes.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${encodeURIComponent(id)}&ano=${encodeURIComponent(ano)}&id_colegio=${encodeURIComponent(id_colegio)}&descripcion=${encodeURIComponent(descripcion)}`,
        })
            .then((response) => response.text())
            .then((data) => {
                if (data.trim() === 'OK') {
                    Swal.fire('Descripcion guardada', 'La descripcion fue registrada correctamente.', 'success');
                } else {
                    Swal.fire('Error', data, 'error');
                }
            })
            .catch((err) => {
                console.error('Error en la solicitud:', err);
                Swal.fire('Error', 'No se pudo guardar la descripcion.', 'error');
            });
    });
}

function guardarDescripcion(n, id_funcionario, ano, id_colegio) {
    const descripcion = document.getElementById(`descripcion_tpedagogica${n}`).value;

    if (descripcion.trim() === '') {
        Swal.fire('Descripcion vacia', 'Por favor ingresa una descripcion antes de guardar.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Deseas guardar esta descripcion?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Si, guardar',
        cancelButtonText: 'Cancelar',
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        fetch('../personal/guardar/guadarDescripcionHorasTecnicoPedagigicas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id_funcionario=${encodeURIComponent(id_funcionario)}&ano=${encodeURIComponent(ano)}&id_colegio=${encodeURIComponent(id_colegio)}&descripcion=${encodeURIComponent(descripcion)}&n=${encodeURIComponent(n)}`,
        })
            .then((r) => r.text())
            .then((data) => {
                if (data.trim() === 'OK') {
                    Swal.fire('Descripcion guardada', 'La descripcion fue registrada correctamente.', 'success');
                } else {
                    Swal.fire('Error', data, 'error');
                }
            })
            .catch((err) => {
                console.error(err);
                Swal.fire('Error', 'No se pudo guardar la descripcion.', 'error');
            });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const totalHoras = document.getElementById('totalHoras01');
    if (totalHoras) {
        setHorasMask(totalHoras, { maxInt: 54, decs: 2 });
    }

    document.querySelectorAll('#cuerpoTablaLectiva input[type="text"]').forEach((el) => {
        setHorasMask(el, { maxInt: 54, decs: 2 });
    });

    document.querySelectorAll('#cuerpoTablaLectiva tr').forEach((tr) => {
        let total = 0;
        tr.querySelectorAll('.hl-in').forEach((i) => {
            const v = parseFloat(String(i.value || '').replace(',', '.'));
            if (!Number.isNaN(v)) {
                total += v;
            }
        });
        const out = tr.querySelector('.hl-total');
        if (out) {
            out.value = total.toFixed(2);
        }
    });

    actualizarTotalDistribuidas();

    ['scrollTablaLectiva', 'scrollTablaClasificacion'].forEach((id) => {
        const tabla = document.getElementById(id);
        if (tabla) {
            tabla.scrollLeft = tabla.scrollWidth;
        }
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new bootstrap.Tooltip(el, { container: 'body' });
    });

    document.querySelectorAll('[data-bs-toggle="popover"]').forEach((el) => {
        new bootstrap.Popover(el, {
            container: 'body',
            html: true,
            sanitize: false,
            trigger: 'click',
            fallbackPlacements: ['bottom', 'top', 'right', 'left'],
        });
    });

    if (typeof cal_vhora === 'function') {
        cal_vhora();
    }
    if (typeof suma_hnl === 'function') {
        suma_hnl();
    }
    if (typeof cr_cal_vhora === 'function') {
        cr_cal_vhora(1);
    }
    if (typeof suma_turno === 'function') {
        suma_turno();
    }
    if (typeof suma_tpedagogica === 'function') {
        suma_tpedagogica();
    }
});
