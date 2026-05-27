(function() {
    const $ = sel => document.querySelector(sel);
    const qsa = sel => Array.from(document.querySelectorAll(sel));
    const toNumLocal = v => {
        const n = parseFloat(String(v ?? '').replace(',', '.').trim());
        return Number.isNaN(n) ? 0 : n;
    };
    const fmt = n => toNumLocal(n).toFixed(2);
    const sumVals = sel => qsa(sel).reduce((s, el) => s + toNumLocal(el.value), 0);
    const SAVE_CTX = window.datDetContratoCtx || {};
    let saveTimer = null;
    let lastSavedKey = '';

    function buildTurnosLecturaPayload(HT, HL, HNL, HTP, OND) {
        const hlCron = HL;
        const htpCron = HTP;
        const otrasCron = OND;
        const hnlCron = HNL;
        const hlHtPct = HT > 0 ? (hlCron / HT) * 100 : 0;
        const hnlHtPct = HT > 0 ? (hnlCron / HT) * 100 : 0;

        return {
            id_funcionario: SAVE_CTX.id_funcionario,
            id_colegio: SAVE_CTX.id_colegio,
            ano: SAVE_CTX.ano,
            hl_cronologica: fmt(hlCron),
            htp_cronologica: fmt(htpCron),
            otras_no_doc_cronologica: fmt(otrasCron),
            hnl_cronologica: fmt(hnlCron),
            hl_ht_pct: fmt(hlHtPct),
            hnl_ht_pct: fmt(hnlHtPct)
        };
    }

    function persistTurnosLectura(payload) {
        const fd = new FormData();
        Object.keys(payload).forEach(k => fd.append(k, payload[k]));
        fetch('../personal/guardarTurnosLecturaHorasLectivas.php', {
            method: 'POST',
            body: fd
        }).catch(() => {});
    }

    function schedulePersistTurnosLectura(HT, HL, HNL, HTP, OND) {
        const payload = buildTurnosLecturaPayload(HT, HL, HNL, HTP, OND);
        const key = JSON.stringify(payload);
        if (key === lastSavedKey) return;

        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            persistTurnosLectura(payload);
            lastSavedKey = key;
        }, 500);
    }

    function recalcTotalHoras() {
        const HT = toNumLocal((document.getElementById('totalHoras01') || {}).value);
        const HL = sumVals('.hl-total');
        const HNL = sumVals('.nl-total');
        const HTP = toNumLocal((document.getElementById('htp_total') || {}).value);
        const OND = sumVals('.ht-no-docente');

        const DISTR = HL + HNL + HTP + OND;
        const DIF = HT - DISTR;

        const pane = document.getElementById('totalHoras');
        if (pane) {
            const setVal = (name, val) => {
                const el = pane.querySelector(`input[name="${name}"]`);
                if (el) el.value = fmt(val);
            };
            setVal('totalHorasClasificacionDocente', HT);
            setVal('total_distribuidas1', DISTR);
            setVal('dif_con_ht1', DIF);
        }

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = fmt(val);
        };
        setText('brk_hl', HL);
        setText('brk_hnl', HNL);
        setText('brk_htp', HTP);
        setText('brk_ond', OND);
        setText('brk_total', DISTR);
        schedulePersistTurnosLectura(HT, HL, HNL, HTP, OND);

        const box = $('#msgHT');
        const icon = $('#msgIcon');
        const txt = $('#msgText');
        const tip = $('#msgTip');
        if (!box || !icon || !txt) {
            return;
        }

        const EPS = 0.01;
        box.classList.remove('alert-success', 'alert-warning', 'alert-danger');
        icon.className = 'bi';

        const parts = [
            { k: 'Horas Lectivas', v: HL },
            { k: 'Horas No Lectivas', v: HNL },
            { k: 'Horas Técnico-Pedagógicas', v: HTP },
            { k: 'Otras No Docentes', v: OND },
        ].sort((a, b) => b.v - a.v);
        const mayor = parts[0];
        let suggestion = '';

        if (Math.abs(DIF) <= EPS) {
            box.classList.add('alert-success');
            icon.classList.add('bi-emoji-smile');
            txt.innerHTML = `Perfecto: HT <strong>${fmt(HT)}</strong> vs distribuidas <strong>${fmt(DISTR)}</strong>.`;
            suggestion = `Si deseas exactitud matemática, ajusta ±${fmt(DIF)} (o ignora al ser tolerancia).`;
        } else if (DIF > 0) {
            box.classList.add('alert-warning');
            icon.classList.add('bi-emoji-neutral');
            txt.innerHTML = `Faltan <strong>${fmt(DIF)}</strong> horas para igualar las <strong>${fmt(HT)}</strong> definidas en HT.`;

            const vacias = [];
            if (HL === 0) vacias.push('Horas Lectivas');
            if (HNL === 0) vacias.push('Horas No Lectivas');
            if (HTP === 0) vacias.push('Horas Técnico-Pedagógicas');
            if (OND === 0) vacias.push('Otras No Docentes');
            if (vacias.length) {
                suggestion = `Puedes sumar <strong>${fmt(DIF)}</strong> en: <strong>${vacias.join(', ')}</strong>.`;
            } else {
                const menor = parts[3];
                suggestion = `Puedes sumar <strong>${fmt(DIF)}</strong> en la sección con menor carga: <strong>${menor.k} (${fmt(menor.v)}h)</strong>.`;
            }
        } else {
            const sobra = Math.abs(DIF);
            box.classList.add('alert-danger');
            icon.classList.add('bi-emoji-frown');
            txt.innerHTML = `Sobran <strong>${fmt(sobra)}</strong> horas distribuidas respecto a HT <strong>${fmt(HT)}</strong> (distribuidas: <strong>${fmt(DISTR)}</strong>).`;

            suggestion = `
                <div class="mt-1">
                    <div class="small">Opciones:</div>
                    <ul class="mb-0 ps-3">
                        <li>Reducir <strong>${fmt(sobra)}</strong> en alguna categoría (sugerida: <strong>${mayor.k}</strong>, hoy con <strong>${fmt(mayor.v)}h</strong>).</li>
                        <li>O bien subir el total contractual (HT) a <strong>${fmt(DISTR)}</strong> si corresponde al contrato real.</li>
                    </ul>
                </div>
            `;
        }

        if (tip) {
            tip.innerHTML = suggestion;
        } else if (suggestion) {
            txt.insertAdjacentHTML('beforeend', suggestion);
        }
    }

    function initTotalHoras() {
        if (initTotalHoras._inited) return;
        initTotalHoras._inited = true;

        recalcTotalHoras();

        const t1 = document.getElementById('totalHoras01');
        if (t1) {
            ['input', 'change', 'blur'].forEach(e => t1.addEventListener(e, recalcTotalHoras));
        }

        document.addEventListener('input', (ev) => {
            const el = ev.target;
            if (!el) return;
            if (
                el.classList?.contains('hl-total') ||
                el.classList?.contains('nl-total') ||
                el.classList?.contains('ht-no-docente') ||
                el.id === 'htp_total' ||
                el.id === 'htp_cordinacion' ||
                el.id === 'htp_jefeDepartamento' ||
                el.id === 'htp_encargadoutp' ||
                el.id === 'htp_otrasHoras'
            ) {
                setTimeout(recalcTotalHoras, 0);
            }
        });

        document.addEventListener('shown.bs.tab', (e) => {
            const ctrl = e.target?.getAttribute('aria-controls') || '';
            const href = e.target?.getAttribute('href') || '';
            if (ctrl === 'totalHoras' || href === '#totalHoras') {
                recalcTotalHoras();
            }
        });
    }

    window.recalcularTotalesGlobales = recalcTotalHoras;
    document.addEventListener('DOMContentLoaded', initTotalHoras);
})();
