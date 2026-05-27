//****************************************************************************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->
//****************************************************HORAS LECTIVAS (2)***************************************************************************************************************-->
//***************************************************************************************************************************************************************************************-->

function recalcularTotalHorasLectivas(tr) {
  if (!tr) return;

  // 1) campos que suman
  const campos = [
    "hl_asig1",
    "hl_asig2",
    "hl_asig3",
    "hl_electiva",
    "hl_acomp_coach",
    "hl_form_asamblea",
    "hl_turno_lectura",
  ];

  let total = 0;

  campos.forEach((f) => {
    const td = tr.querySelector(`[data-field="${f}"]`);
    if (!td) return;

    let v = 0;

    // ✅ Prioridad: data-value (suele venir "5.00")
    if (td.dataset.value !== undefined && td.dataset.value !== "") {
      v = parseFloat(String(td.dataset.value).trim().replace(",", "."));
    } else {
      // ✅ Fallback: texto (podría venir "5,00" o "1.234,56")
      const rawText = String(td.textContent || "0").trim();
      v = parseFloat(rawText.replace(/\./g, "").replace(",", "."));
    }

    total += isNaN(v) ? 0 : v;
  });

  // 2) actualizar celda TOTAL
  const tdTot = tr.querySelector('[data-field="hl_total"]');
  if (!tdTot) return;

  const totalFixed = total.toFixed(2);

  // UI
  tdTot.dataset.value = totalFixed;
  tdTot.textContent = totalFixed.replace(".", ",");
  recalcularIndicadoresCronologicosFila(tr);

  // 3) Persistir en BD
  persistirHlTotal(tdTot, totalFixed);
}

function leerNumeroDesdeTd(td) {
  if (!td) return 0;
  const fromData = td.dataset && td.dataset.value != null
    ? parseFloat(String(td.dataset.value).replace(",", "."))
    : NaN;
  if (!isNaN(fromData)) return fromData;

  const rawText = String(td.textContent || "")
    .replace(/\./g, "")
    .replace(",", ".")
    .replace(/[^\d.-]/g, "");
  const fromText = parseFloat(rawText);
  return isNaN(fromText) ? 0 : fromText;
}

function fmtHorasEsCl(n) {
  return (isFinite(n) ? n : 0).toLocaleString("es-CL", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

function persistirTurnosLecturasEnHorasLectivas(tr) {
  if (!tr) return;

  const tdRef = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_total"]'
  );
  if (!tdRef) return;

  const id = String(tdRef.dataset.id || "").trim();
  const colegio = String(tdRef.dataset.colegio || "").trim();
  const ano = String(tdRef.dataset.ano || "").trim();
  if (!id || !colegio || !ano) return;

  const hlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]')
  );
  const htpCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]')
  );
  const otrasNoDocCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]')
  );
  const hnlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]')
  );
  const hlHtPct = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="porcentaje_hl_ht"]')
  );
  const hnlHtPct = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="porcentaje_hnl_ht"]')
  );

  clearTimeout(tr._tTurnosLecturasHorasLectivas);
  tr._tTurnosLecturasHorasLectivas = setTimeout(() => {
    const payload = new URLSearchParams({
      id,
      colegio,
      ano,
      hl_cronologica: hlCrono.toFixed(2),
      htp_cronologica: htpCrono.toFixed(2),
      otras_no_doc_cronologica: otrasNoDocCrono.toFixed(2),
      hnl_cronologica: hnlCrono.toFixed(2),
      hl_ht_pct: hlHtPct.toFixed(2),
      hnl_ht_pct: hnlHtPct.toFixed(2),
    });

    fetch("ajax/update/turnos_lecturas_en_horas_lectivas.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        if (!json || !json.ok) {
          console.error(
            "No se pudo persistir turnos_lecturas_en_horas_lectivas",
            json?.error || json
          );
        }
      })
      .catch((err) => {
        console.error(
          "Error de red persistiendo turnos_lecturas_en_horas_lectivas",
          err
        );
      });
  }, 400);
}

function recalcularHlCronologicasFila(tr) {
  if (!tr) return;

  const tdHlTotal = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_total"]'
  );
  const tdTurnoLectura = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_turno_lectura"]'
  );
  const tdHlCrono = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="hl_cronologicas"]'
  );

  if (!tdHlTotal || !tdHlCrono) return;

  const hlTotal = leerNumeroDesdeTd(tdHlTotal);
  const hlCrono = (hlTotal * 40) / 60;
  const hlCronoFixed = hlCrono.toFixed(2);

  tdHlCrono.dataset.value = hlCronoFixed;
  tdHlCrono.textContent = fmtHorasEsCl(hlCrono);
}

function mostrarModalCalculoHlCronologicas(tdCrono) {
  if (!tdCrono || !window.Swal) return;
  const tr = tdCrono.closest("tr");
  if (!tr) return;

  const tdHlTotal = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_total"]'
  );
  const tdTurnoLectura = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_turno_lectura"]'
  );
  if (!tdHlTotal) return;

  const hlTotal = leerNumeroDesdeTd(tdHlTotal);
  const suma = hlTotal;
  const resultado = (suma * 40) / 60;

  Swal.fire({
    icon: "info",
    title: "HL Cronológicas",
    html: `
      <div style="text-align:left;">
        <div><strong>Dato calculado automáticamente</strong></div>
        <div style="margin-top:8px;">Fórmula:</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          Total Horas Lectivas * 40 / 60
        </div>
        <hr class="my-2">
        <div><strong>Total Horas Lectivas:</strong> ${fmtHorasEsCl(hlTotal)}</div>
        <div><strong>Suma base:</strong> ${fmtHorasEsCl(suma)}</div>
        <div style="margin-top:8px;"><strong>Resultado:</strong> ${fmtHorasEsCl(resultado)}</div>
      </div>
    `,
    confirmButtonText: "Entendido",
    buttonsStyling: false,
    customClass: {
      popup: "modal-nice",
      title: "modal-nice-title",
      htmlContainer: "modal-nice-body",
      actions: "modal-nice-actions",
      confirmButton: "btn-cc btn-ok",
    },
  });
}

function recalcularNoDocentesCronologicasFila(tr) {
  if (!tr) return;

  const tdNoDocTotal = tr.querySelector(
    '[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]'
  );
  const tdNoDocCrono = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]'
  );
  if (!tdNoDocTotal || !tdNoDocCrono) return;

  const totalNoDocentes = leerNumeroDesdeTd(tdNoDocTotal);
  const factorCronologico = 40 / 60;
  const noDocCronologicas = totalNoDocentes * factorCronologico;
  const noDocCronologicasFixed = noDocCronologicas.toFixed(2);

  tdNoDocCrono.dataset.value = noDocCronologicasFixed;
  tdNoDocCrono.textContent = fmtHorasEsCl(noDocCronologicas);
}

function leerHorasJornadaDesdeFila(tr) {
  if (!tr) return 0;

  const tdHorasTotal = tr.querySelector(
    '[data-table="clasificacion_docente"][data-field="horas_total"]'
  );
  const horasTotal = leerNumeroDesdeTd(tdHorasTotal);
  if (horasTotal > 0) return horasTotal;

  const tdHtotal = tr.querySelector(
    '[data-table="funcionario_anexo"][data-field="htotal"]'
  );
  const raw = String(tdHtotal?.textContent || "").trim();
  if (!raw) return 0;

  const hhmm = raw.match(/(\d{1,2})\s*:\s*(\d{2})/);
  if (hhmm) {
    const h = parseInt(hhmm[1], 10) || 0;
    const m = parseInt(hhmm[2], 10) || 0;
    return h + m / 60;
  }

  return leerNumeroDesdeTd(tdHtotal);
}

function recalcularHtpCronologicasFila(tr) {
  if (!tr) return;

  const tdHtpTotal = tr.querySelector(
    '[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]'
  );
  const tdHtpCrono = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]'
  );
  if (!tdHtpTotal || !tdHtpCrono) return;

  const totalHtp = leerNumeroDesdeTd(tdHtpTotal);
  const factorCronologico = 40 / 60;
  const htpCrono = totalHtp * factorCronologico;

  tdHtpCrono.dataset.value = htpCrono.toFixed(2);
  tdHtpCrono.textContent = fmtHorasEsCl(htpCrono);
}

function recalcularHnlCronologicasFila(tr) {
  if (!tr) return;

  const tdHnlCrono = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]'
  );
  if (!tdHnlCrono) return;

  const horasJornada = leerHorasJornadaDesdeFila(tr);
  const hlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]')
  );
  const htpCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]')
  );
  const noDocCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]')
  );

  const hnlCrono = horasJornada - hlCrono - htpCrono - noDocCrono;
  tdHnlCrono.dataset.value = hnlCrono.toFixed(2);
  tdHnlCrono.textContent = fmtHorasEsCl(hnlCrono);
}

function recalcularPorcentajesHlHnlFila(tr) {
  if (!tr) return;

  const tdPctHl = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="porcentaje_hl_ht"]'
  );
  const tdPctHnl = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="porcentaje_hnl_ht"]'
  );
  if (!tdPctHl || !tdPctHnl) return;

  const hlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]')
  );
  const hnlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]')
  );
  const base = hlCrono + hnlCrono;

  const pctHl = base > 0 ? (hlCrono / base) * 100 : 0;
  const pctHnl = base > 0 ? (hnlCrono / base) * 100 : 0;

  tdPctHl.dataset.value = pctHl.toFixed(2);
  tdPctHl.textContent = `${fmtHorasEsCl(pctHl)}%`;
  tdPctHnl.dataset.value = pctHnl.toFixed(2);
  tdPctHnl.textContent = `${fmtHorasEsCl(pctHnl)}%`;
}

function recalcularIndicadoresCronologicosFila(tr) {
  if (!tr) return;
  recalcularHlCronologicasFila(tr);
  recalcularHtpCronologicasFila(tr);
  recalcularNoDocentesCronologicasFila(tr);
  recalcularHnlCronologicasFila(tr);
  recalcularPorcentajesHlHnlFila(tr);
  persistirTurnosLecturasEnHorasLectivas(tr);
}

function mostrarModalCalculoNoDocentesCronologicas(tdCrono) {
  if (!tdCrono || !window.Swal) return;
  const tr = tdCrono.closest("tr");
  if (!tr) return;

  const tdNoDocTotal = tr.querySelector(
    '[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]'
  );
  if (!tdNoDocTotal) return;

  const totalNoDocentes = leerNumeroDesdeTd(tdNoDocTotal);
  const factorCronologico = 40 / 60;
  const resultado = totalNoDocentes * factorCronologico;

  Swal.fire({
    icon: "info",
    title: "No Docentes Cronológicas",
    html: `
      <div style="text-align:left;">
        <div><strong>Dato calculado automáticamente</strong></div>
        <div style="margin-top:8px;">Fórmula:</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          Total Horas No Docentes * 40 / 60
        </div>
        <hr class="my-2">
        <div><strong>Total Horas No Docentes:</strong> ${fmtHorasEsCl(totalNoDocentes)}</div>
        <div><strong>Factor cronológico:</strong> ${fmtHorasEsCl(factorCronologico)}</div>
        <div style="margin-top:8px;"><strong>Resultado:</strong> ${fmtHorasEsCl(resultado)}</div>
      </div>
    `,
    confirmButtonText: "Entendido",
    buttonsStyling: false,
    customClass: {
      popup: "modal-nice",
      title: "modal-nice-title",
      htmlContainer: "modal-nice-body",
      actions: "modal-nice-actions",
      confirmButton: "btn-cc btn-ok",
    },
  });
}

function mostrarModalCalculoHtpCronologicas(tdCrono) {
  if (!tdCrono || !window.Swal) return;
  const tr = tdCrono.closest("tr");
  if (!tr) return;

  const tdHtpTotal = tr.querySelector(
    '[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]'
  );
  if (!tdHtpTotal) return;

  const totalHtp = leerNumeroDesdeTd(tdHtpTotal);
  const factorCronologico = 40 / 60;
  const resultado = totalHtp * factorCronologico;

  Swal.fire({
    icon: "info",
    title: "HTP Cronológicas",
    html: `
      <div style="text-align:left;">
        <div><strong>Dato calculado automáticamente</strong></div>
        <div style="margin-top:8px;">Fórmula:</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          Total HTP * 40 / 60
        </div>
        <hr class="my-2">
        <div><strong>Total HTP:</strong> ${fmtHorasEsCl(totalHtp)}</div>
        <div><strong>Factor cronológico:</strong> ${fmtHorasEsCl(factorCronologico)}</div>
        <div style="margin-top:8px;"><strong>Resultado:</strong> ${fmtHorasEsCl(resultado)}</div>
      </div>
    `,
    confirmButtonText: "Entendido",
    buttonsStyling: false,
    customClass: {
      popup: "modal-nice",
      title: "modal-nice-title",
      htmlContainer: "modal-nice-body",
      actions: "modal-nice-actions",
      confirmButton: "btn-cc btn-ok",
    },
  });
}

function mostrarModalCalculoHnlCronologicas(tdCrono) {
  if (!tdCrono || !window.Swal) return;
  const tr = tdCrono.closest("tr");
  if (!tr) return;

  const horasJornada = leerHorasJornadaDesdeFila(tr);
  const hlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]')
  );
  const htpCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]')
  );
  const noDocCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]')
  );
  const resultado = horasJornada - hlCrono - htpCrono - noDocCrono;

  Swal.fire({
    icon: "info",
    title: "HNL Cronológicas",
    html: `
      <div style="text-align:left;">
        <div><strong>Dato calculado automáticamente</strong></div>
        <div style="margin-top:8px;">Fórmula:</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          Jornada - HL Crono - HTP Crono - No Doc Crono
        </div>
        <hr class="my-2">
        <div><strong>Jornada:</strong> ${fmtHorasEsCl(horasJornada)}</div>
        <div><strong>HL Crono:</strong> ${fmtHorasEsCl(hlCrono)}</div>
        <div><strong>HTP Crono:</strong> ${fmtHorasEsCl(htpCrono)}</div>
        <div><strong>No Doc Crono:</strong> ${fmtHorasEsCl(noDocCrono)}</div>
        <div style="margin-top:8px;"><strong>Resultado:</strong> ${fmtHorasEsCl(resultado)}</div>
      </div>
    `,
    confirmButtonText: "Entendido",
    buttonsStyling: false,
    customClass: {
      popup: "modal-nice",
      title: "modal-nice-title",
      htmlContainer: "modal-nice-body",
      actions: "modal-nice-actions",
      confirmButton: "btn-cc btn-ok",
    },
  });
}

function mostrarModalCalculoPorcentajesCronologicos(tdPorcentaje, tipo) {
  if (!tdPorcentaje || !window.Swal) return;
  const tr = tdPorcentaje.closest("tr");
  if (!tr) return;

  const hlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="hl_cronologicas"]')
  );
  const hnlCrono = leerNumeroDesdeTd(
    tr.querySelector('[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]')
  );
  const base = hlCrono + hnlCrono;
  const pctHl = base > 0 ? (hlCrono / base) * 100 : 0;
  const pctHnl = base > 0 ? (hnlCrono / base) * 100 : 0;
  const esHl = tipo === "hl";

  Swal.fire({
    icon: "info",
    title: esHl ? "% HL / HT" : "% HNL / HT",
    html: `
      <div style="text-align:left;">
        <div><strong>Dato calculado automáticamente</strong></div>
        <div style="margin-top:8px;">Fórmula base:</div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          HL% = HL Crono / (HL Crono + HNL Crono) * 100
        </div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;margin:6px 0;">
          HNL% = HNL Crono / (HL Crono + HNL Crono) * 100
        </div>
        <hr class="my-2">
        <div><strong>HL Crono:</strong> ${fmtHorasEsCl(hlCrono)}</div>
        <div><strong>HNL Crono:</strong> ${fmtHorasEsCl(hnlCrono)}</div>
        <div><strong>Base:</strong> ${fmtHorasEsCl(base)}</div>
        <div style="margin-top:8px;"><strong>Resultado HL%:</strong> ${fmtHorasEsCl(pctHl)}%</div>
        <div><strong>Resultado HNL%:</strong> ${fmtHorasEsCl(pctHnl)}%</div>
      </div>
    `,
    confirmButtonText: "Entendido",
    buttonsStyling: false,
    customClass: {
      popup: "modal-nice",
      title: "modal-nice-title",
      htmlContainer: "modal-nice-body",
      actions: "modal-nice-actions",
      confirmButton: "btn-cc btn-ok",
    },
  });
}

document.addEventListener("click", function (ev) {
  if (window.__USE_FORMULA_OFFCANVAS__) return;

  const tdHlCrono = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="hl_cronologicas"]'
  );
  if (tdHlCrono) {
    ev.preventDefault();
    ev.stopPropagation();
    mostrarModalCalculoHlCronologicas(tdHlCrono);
    return;
  }

  const tdHtpCrono = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="hora_tecnico_ped_cronologicas"]'
  );
  if (tdHtpCrono) {
    ev.preventDefault();
    ev.stopPropagation();
    mostrarModalCalculoHtpCronologicas(tdHtpCrono);
    return;
  }

  const tdNoDocCrono = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="horas_no_docentes_cronologicas"]'
  );
  if (tdNoDocCrono) {
    ev.preventDefault();
    ev.stopPropagation();
    mostrarModalCalculoNoDocentesCronologicas(tdNoDocCrono);
    return;
  }

  const tdHnlCrono = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="horas_no_lectivas_cronologicas"]'
  );
  if (tdHnlCrono) {
    ev.preventDefault();
    ev.stopPropagation();
    mostrarModalCalculoHnlCronologicas(tdHnlCrono);
    return;
  }

  const tdPctHl = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="porcentaje_hl_ht"]'
  );
  if (tdPctHl) {
    ev.preventDefault();
    ev.stopPropagation();
    mostrarModalCalculoPorcentajesCronologicos(tdPctHl, "hl");
    return;
  }

  const tdPctHnl = ev.target.closest(
    'td[data-table="funcionario_contrato"][data-field="porcentaje_hnl_ht"]'
  );
  if (!tdPctHnl) return;

  ev.preventDefault();
  ev.stopPropagation();
  mostrarModalCalculoPorcentajesCronologicos(tdPctHnl, "hnl");
});

function persistirHlTotal(tdTot, totalFixed) {
  const tr = tdTot.closest("tr");
  if (!tr) return;

  clearTimeout(tr._tHlTotal);
  tr._tHlTotal = setTimeout(() => {
    const payload = new URLSearchParams({
      id: tdTot.dataset.id || "",
      table: "horas_lectivas_docente",
      field: "hl_total",
      value: totalFixed,
      dtype: "text",
      colegio: tdTot.dataset.colegio || "",
      ano: tdTot.dataset.ano || "",
    });

    fetch("ajax/horas_lectivas_docentes.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        if (!json || !json.ok) {
          // console.warn("No se pudo persistir hl_total", json?.error);
        }
      })
      .catch(() => {
        // console.warn("Error de red persistiendo hl_total");
      });
  }, 400);
}


//***********************************************************************************************************************************************************************************-->
//*********************************HORAS NO ELECTIVAS***********************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->

function recalcularTotalHorasNoLectivas(tr) {
  if (!tr) return;

  // 1) campos que suman al TOTAL HNL (según tu tabla)
  const campos = [
    "planificacion",
    "jefatura_curso",
    "tutoria",
    "perfeccionamiento_martes",
    "academia_contrato",
    "extra_programaticas",
    "laboratorio",
    "encargado_epc",
    // "turno_lectura",
    "turno_almuerzo",
    "turno_patio",
    "turno_entrada_salida",
    "otras_horas",
    // OJO: 'descripcion_otras' NO se suma (texto)
  ];

  let total = 0;

  campos.forEach((f) => {
    const td = tr.querySelector(`[data-field="${f}"]`);
    const raw = td?.dataset.value ?? "0"; // siempre trabajamos con dataset.value
    const v = parseFloat(String(raw).replace(",", "."));
    total += isNaN(v) ? 0 : v;
  });

  // 2) actualizar celda TOTAL (tu td azul con data-field="total")
  const tdTot = tr.querySelector('[data-field="total"]');
  if (!tdTot) return;

  const totalFixed = total.toFixed(2);

  tdTot.dataset.value = totalFixed;
  tdTot.textContent = totalFixed.replace(".", ","); // formato con coma (si quieres)

  // 3) Persistir en BD (igual que tu ejemplo)
  persistirHnlTotal(tdTot, totalFixed);
}

function persistirHnlTotal(tdTot, totalFixed) {
  const tr = tdTot.closest("tr");
  if (!tr) return;

  clearTimeout(tr._tHnlTotal);
  tr._tHnlTotal = setTimeout(() => {
    // campos HNL que quieres mandar al backend
    const campos = [
      "planificacion",
      "jefatura_curso",
      "tutoria",
      "perfeccionamiento_martes",
      "academia_contrato",
      "extra_programaticas",
      "laboratorio",
      "encargado_epc",
      "turno_lectura",
      "turno_almuerzo",
      "turno_patio",
      "turno_entrada_salida",
      "otras_horas",
    ];

    // Payload base (igual que tú)
    const payload = new URLSearchParams({
      id: tdTot.dataset.id || "",
      table: "horas_no_lectivas_docente",
      field: "total",
      value: totalFixed,
      dtype: "text",
      colegio: tdTot.dataset.colegio || "",
      ano: tdTot.dataset.ano || "",
    });

    // Adjuntar al mismo payload todos los valores de la fila
    campos.forEach((f) => {
      const td = tr.querySelector(`[data-field="${f}"]`);
      const raw = td?.dataset.value ?? "0";
      const n = parseFloat(String(raw).replace(",", "."));
      const fixed = (isNaN(n) ? 0 : n).toFixed(2);
      payload.append(f, fixed);
    });
// C:\Users\cmjor\Desktop\sistema_personal\presupuesto\ajax\update\total_horas_no_lectivas.php
    fetch("ajax/horas_no_lectivas_docente.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        if (!json || !json.ok) {
          // opcional: console.warn(json?.error || 'No se pudo guardar total HNL');
        }
      })
      .catch(() => {
        // opcional
      });
  }, 400);
}

//****************************************************************************************************************************************************************************************-->                    <!--********************************************************************************************************************************************************************-->
//*********************************************************************HORAS TECNICO PEDAGOGICAS**********************************************************************-->
//********************************************************************************************************************************************************************-->

function recalcularTotalHorasTecnicoPedagogicas(tr) {
  if (!tr) return;

  const campos = [
    "coordinacion",
    "jefe_departamento",
    "encargado_utp",
    "otras_horas",
  ];
  let total = 0;

  campos.forEach((f) => {
    const td = tr.querySelector(
      `[data-table="horas_tecnico_pedagogicas_docente"][data-field="${f}"]`
    );
    const raw =
      td && td.dataset && td.dataset.value != null ? td.dataset.value : "0";
    const v = parseFloat(String(raw).replace(",", "."));
    total += isNaN(v) ? 0 : v;
  });

  const tdTot = tr.querySelector(
    '[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]'
  );
  if (!tdTot) return;

  const totalFixed = total.toFixed(2);

  // UI
  tdTot.dataset.value = totalFixed;
  tdTot.textContent = totalFixed.replace(".", ",");
  recalcularIndicadoresCronologicosFila(tr);

  // Persistir en BD
  persistirHtpTotal(tdTot, totalFixed, tr);
}

function persistirHtpTotal(tdTot, totalFixed, tr) {
  if (!tr) tr = tdTot.closest("tr");
  if (!tr) return;
  clearTimeout(tr._tHtpTotal);
  tr._tHtpTotal = setTimeout(() => {
    // mismo estilo que tú (value + append columnas)
    const payload = new URLSearchParams({
      id: tdTot.dataset.id || "",
      table: "horas_tecnico_pedagogicas_docente",
      field: "total",
      value: totalFixed,
      dtype: "text",
      colegio: tdTot.dataset.colegio || "",
      ano: tdTot.dataset.ano || "",
    });
    // mandar también todas las columnas (para tu update completo)
    const campos = [
      "coordinacion",
      "jefe_departamento",
      "encargado_utp",
      "otras_horas",
    ];
    campos.forEach((f) => {
      const td = tr.querySelector(
        `[data-table="horas_tecnico_pedagogicas_docente"][data-field="${f}"]`
      );
      const raw =
        td && td.dataset && td.dataset.value != null ? td.dataset.value : "0";
      const n = parseFloat(String(raw).replace(",", "."));
      payload.append(f, (isNaN(n) ? 0 : n).toFixed(2));
    });
    fetch("ajax/update/total_horas_tecnico_pedagogicas.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        if (!json || !json.ok) {
          // opcional: console.warn(json?.error || 'No se pudo guardar total HTP');
        }
      })
      .catch(() => {
        // opcional
      });
  }, 400);
}

//********************************************************************************************************************************************************************-->
//*********************************************************************HORAS NO DOCENTES**********************************************************************-->
//********************************************************************************************************************************************************************--

function recalcularTotalHorasNoDocentes(tr) {
  if (!tr) return;

  // Por ahora solo sumamos "horas".
  // Mañana si agregas más campos, solo los agregas aquí.
  const campos = ["horas"];
  let total = 0;

  campos.forEach((f) => {
    const td = tr.querySelector(
      `[data-table="horas_no_docentes_docente"][data-field="${f}"]`
    );
    const raw =
      td && td.dataset && td.dataset.value != null ? td.dataset.value : "0";
    const v = parseFloat(String(raw).replace(",", "."));
    total += isNaN(v) ? 0 : v;
  });

  // TD AZUL (total_horas_no_docentes)
  const tdTot = tr.querySelector(
    '[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]'
  );
  if (!tdTot) return;

  const totalFixed = total.toFixed(2);

  // UI
  tdTot.dataset.value = totalFixed;
  tdTot.textContent = totalFixed.replace(".", ",");
  recalcularIndicadoresCronologicosFila(tr);

  // Persistir en BD
  persistirTotalNoDocentes(tdTot, totalFixed, tr);
}

function persistirTotalNoDocentes(tdTot, totalFixed, tr) {
  if (!tr) tr = tdTot.closest("tr");
  if (!tr) return;

  clearTimeout(tr._tNoDocTotal);
  tr._tNoDocTotal = setTimeout(() => {
    // payload base (igual a tus otros totales)
    const payload = new URLSearchParams({
      id: tdTot.dataset.id || "", // id_funcionario
      table: "horas_no_docentes_docente",
      field: "total_horas_no_docentes",
      value: totalFixed,
      dtype: "text",
      colegio: tdTot.dataset.colegio || "",
      ano: tdTot.dataset.ano || "",
    });

    // Enviamos también "horas" (para update completo si quieres)
    const tdHoras = tr.querySelector(
      '[data-table="horas_no_docentes_docente"][data-field="horas"]'
    );
    const raw =
      tdHoras && tdHoras.dataset && tdHoras.dataset.value != null
        ? tdHoras.dataset.value
        : "0";
    const n = parseFloat(String(raw).replace(",", "."));
    payload.append("horas", (isNaN(n) ? 0 : n).toFixed(2));

    fetch("ajax/update/total_horas_no_docentes.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        if (!json || !json.ok) {
          // opcional: console.warn(json?.error || 'No se pudo guardar total no docentes');
        }
      })
      .catch(() => {
        // opcional: console.warn('Error de red guardando total no docentes');
      });
  }, 400);
}

function recalcularResumenHorasFila(tr) {
  if (!tr) return;
  recalcularIndicadoresCronologicosFila(tr);

  function parseNumeroTd(td) {
    if (!td) return 0;

    const rawDataset =
      td.dataset && td.dataset.value != null ? String(td.dataset.value) : "";
    const nDataset = parseFloat(rawDataset.replace(",", "."));

    // Si dataset no sirve, tomamos el texto visible (por ejemplo celdas con formato)
    if (!isNaN(nDataset)) return nDataset;

    const rawText = String(td.textContent || "")
      .replace(/\$/g, "")
      .replace(/\./g, "")
      .replace(",", ".")
      .replace(/[^\d.-]/g, "");
    const nText = parseFloat(rawText);
    return isNaN(nText) ? 0 : nText;
  }

  // 1) Leer los 4 totales
  const tdHl = tr.querySelector(
    '[data-table="horas_lectivas_docente"][data-field="hl_total"]'
  );
  const tdHnl = tr.querySelector(
    '[data-table="horas_no_lectivas_docente"][data-field="total"]'
  );
  const tdHtp = tr.querySelector(
    '[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]'
  );
  const tdOnd = tr.querySelector(
    '[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]'
  );

  // El resumen se calcula SOLO desde los totales de sección (no desde inputs sueltos)
  const hl = parseNumeroTd(tdHl);
  const hnl = parseNumeroTd(tdHnl);
  const htp = parseNumeroTd(tdHtp);
  const ond = parseNumeroTd(tdOnd);

  const total = hl + hnl + htp + ond;
  const totalFixed = total.toFixed(2);

  // 2) TD objetivo: total_distribuidas (NO romper icono: actualizar .kpi-val)
  const tdTot = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="total_distribuidas"]'
  );
  if (tdTot) {
    tdTot.dataset.value = totalFixed;

    const kpiVal = tdTot.querySelector(".kpi-val");
    if (kpiVal) {
      kpiVal.textContent = totalFixed.replace(".", ",");
    } else {
      // fallback por si algún td no tiene el span
      tdTot.textContent = totalFixed.replace(".", ",");
    }
  }

  // 3) DIFERENCIA = horas_total - total_distribuidas
  const tdHorasTotal = tr.querySelector(
    '[data-table="clasificacion_docente"][data-field="horas_total"]'
  );
  const horasTotal =
    parseFloat(String(tdHorasTotal?.dataset.value || "0").replace(",", ".")) ||
    0;

  const diff = horasTotal - total;
  const diffFixed = diff.toFixed(2);

  const tdDiff = tr.querySelector(
    '[data-table="funcionario_contrato"][data-field="dif_h_totales"]'
  );
  if (tdDiff) {
    tdDiff.dataset.value = diffFixed;

    const kpiValDiff = tdDiff.querySelector(".kpi-val");
    if (kpiValDiff) {
      kpiValDiff.textContent = diffFixed.replace(".", ",");
    } else {
      tdDiff.textContent = diffFixed.replace(".", ",");
    }

    // 4) Color por clases (0 => verde, distinto de 0 => rojo/alerta)
    // tolerancia para evitar -0.00 / 0.01 por redondeos
    const ok = Math.abs(diff) < 0.01;

    tdDiff.classList.remove("td-kpi-diff-ok", "td-kpi-diff-bad");
    tdDiff.classList.add(ok ? "td-kpi-diff-ok" : "td-kpi-diff-bad");
  }

  // 5) Persistir total_distribuidas
  if (tdTot) {
    persistirTotalDistribuidas(tdTot, totalFixed, tr);
  }

  // (opcional) Si también persistes la diferencia, aquí llamarías a persistirDifTotales(...)
}

function persistirTotalDistribuidas(tdTot, totalFixed, tr) {
  if (!tr) tr = tdTot.closest("tr");
  if (!tr) return;

  function tdToFixed(selector) {
    const td = tr.querySelector(selector);
    const rawDataset =
      td && td.dataset && td.dataset.value != null ? String(td.dataset.value) : "";
    let n = parseFloat(rawDataset.replace(",", "."));

    if (isNaN(n)) {
      const rawText = String(td?.textContent || "")
        .replace(/\$/g, "")
        .replace(/\./g, "")
        .replace(",", ".")
        .replace(/[^\d.-]/g, "");
      n = parseFloat(rawText);
    }

    return (isNaN(n) ? 0 : n).toFixed(2);
  }

  clearTimeout(tr._tDistrib);
  tr._tDistrib = setTimeout(() => {
    const payload = new URLSearchParams({
      id: tdTot.dataset.id || "", // id_funcionario
      table: "funcionario_contrato",
      field: "total_distribuidas",
      value: totalFixed,
      dtype: "text",
      colegio: tdTot.dataset.colegio || "",
      ano: tdTot.dataset.ano || "",
    });

    // si quieres mandar los 4 totales también (por depuración o update completo)
    payload.append(
      "hl_total",
      tdToFixed('[data-table="horas_lectivas_docente"][data-field="hl_total"]')
    );
    payload.append(
      "hnl_total",
      tdToFixed('[data-table="horas_no_lectivas_docente"][data-field="total"]')
    );
    payload.append(
      "htp_total",
      tdToFixed('[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]')
    );
    payload.append(
      "ond_total",
      tdToFixed('[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]')
    );

    fetch("ajax/update/total_distribuidas.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: payload.toString(),
    })
      .then((r) => r.json().catch(() => null))
      .then((json) => {
        // opcional: manejar error sin romper UI
        // if (!json || !json.ok) console.warn(json?.error || 'No se pudo guardar total distribuidas');
      })
      .catch(() => {});
  }, 400);
}

// ****************************************************************************************************************************************************************************************-->
// ****************************************************************************************************************************************************************************************-->                /* =========================
//   1) Función: recalcular 1 fila
// ========================= */

function actualizarValorHoraUI(tdVh, mostrarRecalculando = false) {
  if (!tdVh) return;

  const sueldo =
    parseInt(String(tdVh.dataset.sueldo || "0").replace(/[^\d]/g, ""), 10) || 0;
  const horas =
    parseFloat(String(tdVh.dataset.totalhoras || "0").replace(",", ".")) || 0;
  const vh = horas > 0 ? Math.round(sueldo / horas) : 0;

  // actualiza data-value siempre
  tdVh.dataset.value = String(vh);

  // actualiza solo el span interno (no rompas el badge)
  const span = tdVh.querySelector(".vh-text");

  const texto = "$ " + vh.toLocaleString("es-CL");

  if (mostrarRecalculando && span) {
    span.textContent = "Recalculando…";
    setTimeout(() => {
      span.textContent = texto;
    }, 350);
  } else if (span) {
    span.textContent = texto;
  } else {
    // fallback si no existe span
    tdVh.textContent = texto;
  }
}

/* =========================
    2) Helpers para leer sueldo/horas desde sus celdas editables
    ========================= */
function leerSueldoDesdeTd(tdSueldo) {
  // prioriza data-value, si no toma texto
  const raw =
    tdSueldo?.dataset?.value && String(tdSueldo.dataset.value).trim() !== ""
      ? String(tdSueldo.dataset.value)
      : tdSueldo?.textContent || "";
  const cleaned = raw.replace(/[^\d]/g, "");
  return cleaned ? String(parseInt(cleaned, 10)) : "0";
}

function leerHorasDesdeTd(tdHoras) {
  const raw =
    tdHoras?.dataset?.value && String(tdHoras.dataset.value).trim() !== ""
      ? String(tdHoras.dataset.value)
      : tdHoras?.textContent || "";

  let s = raw.replace(/[^\d,\.]/g, "");
  if (s.includes(",")) s = s.replace(/\./g, "").replace(",", "."); // "43,25" => "43.25"
  const n = parseFloat(s);
  return isNaN(n) ? "0" : String(n);
}

/* =========================
    3) Inicial + “escuchar cambios” sin tocar tu listener
    ========================= */
document.addEventListener("DOMContentLoaded", function () {
  // (A) Al cargar: recalcula todo lo visible
  document
    .querySelectorAll(
      '[data-table="funcionario_contrato"][data-field="valorHora"]'
    )
    .forEach((tdVh) => actualizarValorHoraUI(tdVh));

  // (B) Observer: detecta cambios en el DOM (texto/estructura)
  const obs = new MutationObserver((mutations) => {
    for (const m of mutations) {
      const base = m.target.nodeType === 3 ? m.target.parentElement : m.target; // 3 = Text
      const td = base?.closest?.("td");

      if (!td) continue;

      const table = td.dataset.table || "";
      const field = td.dataset.field || "";

      // Solo nos interesan cambios en sueldo u horas_total
      const esCambioSueldo =
        table === "funcionario_contrato" && field === "sueldo";
      const esCambioHoras =
        table === "clasificacion_docente" && field === "horas_total";

      if (!esCambioSueldo && !esCambioHoras) continue;

      const tr = td.closest("tr");
      if (!tr) continue;

      const tdVh = tr.querySelector(
        '[data-table="funcionario_contrato"][data-field="valorHora"]'
      );
      if (!tdVh) continue;

      // Actualiza dependencias en tdVh y recalcula
      if (esCambioSueldo) {
        tdVh.dataset.sueldo = leerSueldoDesdeTd(td);
      }
      if (esCambioHoras) {
        tdVh.dataset.totalhoras = leerHorasDesdeTd(td);
      }

      // debounce por fila
      clearTimeout(tr._vhTimer);
      tr._vhTimer = setTimeout(() => actualizarValorHoraUI(tdVh), 80);
    }
  });

  // Observa cambios de texto/DOM en toda la tabla/página
  obs.observe(document.body, {
    subtree: true,
    childList: true,
    characterData: true,
  });
});








    
// <!-- FUNCIONA PARA QUE SE VEA EL TOSCAR PARA LAS CABEZERAS -->
    (function() {
        const toastEl = document.getElementById('thInfoToast');
        const titleEl = document.getElementById('thInfoToastTitle');
        const bodyEl = document.getElementById('thInfoToastBody');
        const toast = bootstrap.Toast.getOrCreateInstance(toastEl, {
            autohide: false
        });

        let hideTimer = null;

        // Evita que el sort se dispare por eventos del ícono
        function stopSort(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Delegación: tu tabla es dinámica
        document.addEventListener('mouseover', function(e) {
            const btn = e.target.closest('.th-info-btn');
            if (!btn) return;

            // si venías por ocultar, cancela
            if (hideTimer) {
                clearTimeout(hideTimer);
                hideTimer = null;
            }

            // evita sort
            stopSort(e);

            const title = btn.dataset.title || 'Info';
            const desc = btn.dataset.desc || '';

            titleEl.textContent = title;
            bodyEl.textContent = desc;

            toast.show();
        }, true);

        document.addEventListener('mouseout', function(e) {
            const btn = e.target.closest('.th-info-btn');
            if (!btn) return;

            stopSort(e);

            // pequeño delay para que no parpadee si el mouse “tiembla”
            hideTimer = setTimeout(() => {
                toast.hide();
            }, 120);
        }, true);

        // extra: bloquear click/mousedown del icono (por si DataTables engancha click)
        document.addEventListener('mousedown', function(e) {
            if (e.target.closest('.th-info-btn')) stopSort(e);
        }, true);

        document.addEventListener('click', function(e) {
            if (e.target.closest('.th-info-btn')) stopSort(e);
            if (e.target.closest('#thInfoToast .btn-close')) {
                toast.hide();
            }
        }, true);
    })();
    
    
    
    
    // ACA SE CARGAR LOS POPPER DE LAS SUMATORIAS -->

    
  document.addEventListener('mouseover', function(e) {
        const el = e.target.closest('[data-bs-toggle="popover"]');
        if (!el) return;

        if (!el._bsPopover) {
            el._bsPopover = new bootstrap.Popover(el, {
                container: 'body',
                boundary: 'viewport',
                trigger: 'hover focus'
            });
        }
    });
    



// ************************************************************************************************************
// ************************************************************************************************************
// ************************************************************************************************************


(function excelNavAndEdit() {

  const CELL_SELECTOR = 'td.editable, td.desc-otras';
  const ACTIVE_CLASS  = 'xl-active';

  // ========== 1) Parche GLOBAL: elimina inputs type=file en cualquier Swal ==========
  function removeFileInputsFromSwal(popup) {
    if (!popup) return;

    // elimina inputs file (el "Seleccionar archivo")
    popup.querySelectorAll('input[type="file"]').forEach(el => el.remove());

    // por si viene envuelto
    popup.querySelectorAll('label, .custom-file, .file, .file-input').forEach(el => {
      const hasFile = el.querySelector && el.querySelector('input[type="file"]');
      if (hasFile) el.remove();
    });
  }

  // Hook global: cuando se abre CUALQUIER Swal, limpiamos el popup
  // (no sobreescribimos tu configuración, solo hacemos post-proceso)
  (function hookSwalOpenOnce(){
    if (!window.Swal || !Swal.fire) return;
    if (Swal.__xlsHooked) return;
    Swal.__xlsHooked = true;

    const _fire = Swal.fire.bind(Swal);
    Swal.fire = function(...args) {
      const p = _fire(...args);
      // cuando esté renderizado
      p.then(() => {}); // no-op, pero mantiene promesa
      setTimeout(() => {
        try {
          const popup = Swal.getPopup && Swal.getPopup();
          removeFileInputsFromSwal(popup);
        } catch(e){}
      }, 0);
      return p;
    };
  })();

  // ========== Config común del modal editor ==========
  const SWAL_COMMON = {
    showCancelButton: true,
    confirmButtonText: 'Guardar',
    cancelButtonText: 'Cancelar',
    heightAuto: false,
    customClass: {
      popup: 'modal-nice',
      title: 'modal-nice-title',
      htmlContainer: 'modal-nice-body',
      actions: 'modal-nice-actions',
      confirmButton: 'btn-cc btn-ok',
      cancelButton: 'btn-cc btn-cancel'
    }
  };

  // títulos estáticos fallback
  const FIELD_TITLES = {
    'prof_jefe'           :'¿Profesor jefe?',
    'jefe_departamento'   : '¿Jefe de Departamento?',
    'coordinador'         : '¿Es Coordinador?',
    'id_tipo_coordinador'       : 'Tipo de Coordinador',
    'id_nivel_educativo'        : 'Ciclo / Nivel educativo',
    'horas_total'               : 'Horas Totales',
    'hl_acomp_coach'            : 'Acompañamiento / Coach',
    'hl_form_asamblea'          : 'Formacion Asamblea',
    'perfeccionamiento_martes'  : 'Perfecionamiento Loa Martes',
    'academia_contrato'         : 'Solo horas de Contrato',
    'extra_programaticas'       : 'Extra Programaticas',
    'laboratorio'               : 'Horas Laboratorio',
    'encargado_epc'             : 'Encargado EPC',
    'turno_lectura'             : 'Turno Lectura',
    'turno_almuerzo'            : 'Turno Almuerzo',
    'turno_patio'               : 'Turno Patio',
    'turno_entrada_salida'      : 'Turno Entrada/Salida',
    'otras_horas'               : 'Otras horas no Lectivas',
    'coordinacion'                   : 'Horas de Coordinacion',
    'encargado_utp'                  : 'Horas Encargado de UTP',
    'horas'                          : 'Horas No Docentes',
    'horas_no_lectivas_cronologicas' : 'Horas no Lectiva Cronologica',
    'horas_no_docentes_cronologicas' : 'Horas No Docentes Cronologicas',
    'hora_tecnico_ped_cronologicas'  : 'Horas tecnico Pedagogicas',
    'sueldo'                         : 'Valor Sueldo',
  };

  let active = null;

  // Fix liviano (no altera tus modales, solo overflow y widths)
function ensureSwalFixOnce() {
  if (document.getElementById('swal-fix-xls')) return;
  const s = document.createElement('style');
  s.id = 'swal-fix-xls';
  s.textContent = `
    .swal2-popup.modal-nice{ overflow:hidden !important; }
    .swal2-popup.modal-nice .swal2-html-container{ overflow:hidden !important; }

    /* ✅ SOLO tu input custom */
    .swal2-popup.modal-nice #xlText{
      width:100% !important;
      max-width:100% !important;
      min-width:0 !important;
      box-sizing:border-box !important;
      display:block !important;
    }

    /* ✅ SOLO el select de Swal cuando corresponde */
    .swal2-popup.modal-nice .swal2-select{
      width:100% !important;
      max-width:100% !important;
      min-width:0 !important;
      box-sizing:border-box !important;
      display:block !important;
    }

    /* ✅ Mantén ocultos los inputs “default” de SweetAlert2 */
    .swal2-popup.modal-nice .swal2-input,
    .swal2-popup.modal-nice .swal2-textarea,
    .swal2-popup.modal-nice .swal2-file{
      display:none !important;
    }

    /* por si algo intenta mostrar file */
    .swal2-popup.modal-nice input[type="file"]{ display:none !important; }
  `;
  document.head.appendChild(s);
}



  function setActive(td) {
    if (!td) return;
    if (active) active.classList.remove(ACTIVE_CLASS);
    active = td;
    active.classList.add(ACTIVE_CLASS);
    active.tabIndex = 0;
    active.focus({ preventScroll:true });
    active.scrollIntoView({ block:'nearest', inline:'nearest' });
  }

  function refocusActive() {
    setTimeout(() => {
      if (active) active.focus({ preventScroll:true });
    }, 0);
  }

  function getPos(td) {
    const tr = td.parentElement;
    const table = tr.closest('table');
    return { table, r: tr.rowIndex, c: td.cellIndex };
  }

  function getCell(table, r, c) {
    const row = table && table.rows ? table.rows[r] : null;
    return row && row.cells ? row.cells[c] : null;
  }

  function findNext(table, r, c, dr, dc) {
    for (let i=0; i<2000; i++){
      const td = getCell(table, r, c);
      if (td && td.matches && td.matches(CELL_SELECTOR)) return td;
      r += dr; c += dc;
      if (r < 0 || c < 0) return null;
    }
    return null;
  }

  function move(dr, dc) {
    if (!active) return;
    const { table, r, c } = getPos(active);
    const next = findNext(table, r + dr, c + dc, dr, dc);
    if (next) setActive(next);
  }

  function decodeHtmlEntities(str) {
    const t = document.createElement('textarea');
    t.innerHTML = str;
    return t.value;
  }

  // data-options: JSON o "id:nombre|id:nombre"
  function parseOptions(td) {
    const raw = (td.dataset.options || '').trim();
    if (!raw) return [];

    if (raw[0] === '[' || raw[0] === '{') {
      try {
        const j = JSON.parse(raw);
        if (Array.isArray(j)) {
          return j.map(x => ({
            value: String(x.value ?? x.id ?? ''),
            label: String(x.label ?? x.text ?? x.nombre ?? x.value ?? '')
          }));
        }
      } catch(e) {}
    }

    return raw.split('|')
      .map(s => s.trim())
      .filter(Boolean)
      .map(pair => {
        const idx = pair.indexOf(':');
        if (idx === -1) return null;
        return {
          value: pair.slice(0, idx).trim(),
          label: decodeHtmlEntities(pair.slice(idx+1).trim())
        };
      })
      .filter(Boolean);
  }

  // labels actuales en TR
  function getRowDeptoLabel(tr, slot) {
    if (!tr) return '';
    if (slot === 'asig1') return tr.dataset.asig1Label || '';
    if (slot === 'asig2') return tr.dataset.asig2Label || '';
    if (slot === 'asig3') return tr.dataset.asig3Label || '';
    if (slot === 'electivo') return tr.dataset.electivoLabel || '';
    return '';
  }
  function setRowDeptoLabel(tr, slot, label) {
    if (!tr) return;
    if (slot === 'asig1') tr.dataset.asig1Label = label || '';
    if (slot === 'asig2') tr.dataset.asig2Label = label || '';
    if (slot === 'asig3') tr.dataset.asig3Label = label || '';
    if (slot === 'electivo') tr.dataset.electivoLabel = label || '';
  }

  function buildTitle(td) {
    const field = (td.dataset.field || '').toLowerCase();

    // prioridad: data-label del TD
    if (td.dataset.label && td.dataset.label.trim()) return td.dataset.label.trim();

    // título dinámico para hl_*
    if (field === 'hl_asig1' || field === 'hl_asig2' || field === 'hl_asig3' || field === 'hl_electiva') {
      const tr = td.closest('tr');
      const slot =
        (field === 'hl_asig1') ? 'asig1' :
        (field === 'hl_asig2') ? 'asig2' :
        (field === 'hl_asig3') ? 'asig3' : 'electivo';

      const depto = (getRowDeptoLabel(tr, slot) || '').trim();
      return 'Horas Totales - ' + (depto ? depto : '(Sin depto)');
    }

    return FIELD_TITLES[field] || td.dataset.field || 'Editar';
  }

  function escapeAttr(s) {
    return String(s ?? '')
      .replaceAll('&','&amp;')
      .replaceAll('"','&quot;')
      .replaceAll('<','&lt;')
      .replaceAll('>','&gt;');
  }


  async function openEditor(td) {
    if (!td) return;
    if (window.Swal && Swal.isVisible && Swal.isVisible()) return;

    ensureSwalFixOnce();

    const type  = (td.dataset.type || 'text').toLowerCase();
    const role  = (td.dataset.role || '').toLowerCase();
    const title = buildTitle(td);

    const currentValueRaw = (td.dataset.value !== undefined)
      ? String(td.dataset.value)
      : (td.textContent || '').trim().replace('—','').trim();

    const currentValue = (currentValueRaw === 'null' || currentValueRaw === 'undefined')
      ? ''
      : currentValueRaw;

    // ========= SELECT =========
    if (type === 'select') {
      const slot  = (td.dataset.slot || '').toLowerCase(); // deptos: asig1/asig2/asig3/electivo
      const opts  = parseOptions(td);

      const inputOptions = {};

      // solo deptos tienen opción vacía
      const isDepto = (slot === 'asig1' || slot === 'asig2' || slot === 'asig3' || slot === 'electivo');
      if (isDepto) inputOptions[''] = 'No aplica';

      opts.forEach(o => { inputOptions[String(o.value)] = String(o.label); });

      const res = await Swal.fire({
        ...SWAL_COMMON,
        title,
        input: 'select',
        inputOptions,
        inputValue: String(currentValue),
        didOpen: () => {
          swalKeepOnlySwalSelect();

          const el = Swal.getInput(); // <-- es el .swal2-select
          if (el) {
            // 1) QUE OCUPE TODO EL ANCHO
            el.style.width = '100%';
            el.style.maxWidth = '100%';
            el.style.display = 'block';
            el.style.boxSizing = 'border-box';

            // 2) ELIMINA EL MARGEN DEFAULT QUE LO “DESCUADRA”
            el.style.margin = '0';

            // 3) ESTÉTICA (padding interno correcto)
            el.style.height = '38px';
            el.style.fontSize = '14px';
            el.style.padding = '6px 34px 6px 12px';
          }

          // (opcional) si tu contenedor queda “apretado”, dale padding parejo al htmlContainer
          const hc = Swal.getHtmlContainer();
          if (hc) {
            hc.style.padding = '0 24px';   // margen izquierdo/derecho parejo
            hc.style.boxSizing = 'border-box';
          }
        }


      });

      refocusActive();
      if (!res.isConfirmed) return;

      const value = String(res.value ?? '');

      if (isDepto && value === '') {
        td.dataset.value = '';
        td.textContent = '—';
        setRowDeptoLabel(td.closest('tr'), slot, '');
        td.click();
        return;
      }

      td.dataset.value = value;
      td.textContent = inputOptions[value] ?? value;

      if (isDepto) {
        setRowDeptoLabel(td.closest('tr'), slot, inputOptions[value] ?? '');
      }

      td.click();
      return;
    }

    // ========= TEXT (blindado: 1 input, no file) =========
    const res = await Swal.fire({
      ...SWAL_COMMON,
      title,
      html: `
        <input id="xlText" type="text" class="swal2-input"
               style="width:100%;max-width:100%;min-width:0;box-sizing:border-box;display:block;height:38px;font-size:14px"
               value="${escapeAttr(currentValue)}">
      `,
      focusConfirm: false,
      didOpen: () => {
        swalKeepOnlyTextInput();

        const el = document.getElementById('xlText');
        if (el) { el.focus(); el.select(); }
      },

      preConfirm: () => {
        const el = document.getElementById('xlText');
        const val = el ? el.value : '';

        const max  = td.dataset.max  ? parseFloat(td.dataset.max)  : null;
        const step = td.dataset.step ? parseFloat(td.dataset.step) : null;

        if (role === 'horas' || max !== null || step !== null) {
          const n = parseFloat(String(val).replace(',', '.'));
          if (isNaN(n)) { Swal.showValidationMessage('Ingresa un número válido'); return false; }
          if (max !== null && n > max) { Swal.showValidationMessage(`Máximo permitido: ${max}`); return false; }
          if (step !== null) {
            const tol = 1e-9;
            const k = n / step;
            if (Math.abs(k - Math.round(k)) > tol) {
              Swal.showValidationMessage(`Debe ser múltiplo de ${step}`);
              return false;
            }
          }
          return String(n);
        }

        return String(val ?? '');
      }
    });

    refocusActive();
    if (!res.isConfirmed) return;

    const newVal = String(res.value ?? '');
    td.dataset.value = newVal;
    td.textContent = (newVal === '' ? '—' : newVal);
    td.click();
  }

  // Click = activar celda
  document.addEventListener('click', (ev) => {
    const td = ev.target.closest(CELL_SELECTOR);
    if (td) setActive(td);
  });

  // Flechas + Enter/F2
  document.addEventListener('keydown', (ev) => {
    const tag = (ev.target && ev.target.tagName) ? ev.target.tagName.toLowerCase() : '';
    if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
    if (window.Swal && Swal.isVisible && Swal.isVisible()) return;

    if (!active) {
      const first = document.querySelector(CELL_SELECTOR);
      if (first) setActive(first);
      else return;
    }

    if (ev.key === 'ArrowUp')    { ev.preventDefault(); move(-1,0); return; }
    if (ev.key === 'ArrowDown')  { ev.preventDefault(); move( 1,0); return; }
    if (ev.key === 'ArrowLeft')  { ev.preventDefault(); move(0,-1); return; }
    if (ev.key === 'ArrowRight') { ev.preventDefault(); move(0, 1); return; }

    if (ev.key === 'Enter' || ev.key === 'F2') {
      ev.preventDefault();
      openEditor(active);
      return;
    }
  });

})();



function swalKeepOnlyTextInput() {
  const popup = Swal.getPopup();
  if (!popup) return;

  // elimina cualquier file
  popup.querySelectorAll('input[type="file"]').forEach(el => el.remove());

  // deja SOLO #xlText (el que ponemos nosotros)
  popup.querySelectorAll('input, select, textarea').forEach(el => {
    if (el.id !== 'xlText') el.remove();
  });
}

function swalKeepOnlySwalSelect() {
  const popup = Swal.getPopup();
  if (!popup) return;

  popup.querySelectorAll('input[type="file"]').forEach(el => el.remove());

  // Swal usa .swal2-select como input principal
  const keep = popup.querySelector('.swal2-select');
  popup.querySelectorAll('input, select, textarea').forEach(el => {
    if (keep && el === keep) return;
    el.remove();
  });
}



function refrescarPlanificacion(tr) {
  const tdPlan = tr.querySelector('td[data-field="planificacion"][data-auto="1"]');
  if (!tdPlan) return;

  // Estos datos deben venir de tu fila o datasets existentes
  const idColegio = tdPlan.dataset.colegio;
  const ano       = tdPlan.dataset.ano;

  // Saca valores HL1/2/3 desde la fila (ajusta selectores a tus td reales)
  const hl1 = Number(tr.querySelector('td[data-field*="Asignatura 1" i] input')?.value || 0);
  const hl2 = Number(tr.querySelector('td[data-field*="Asignatura 2" i] input')?.value || 0);
  const hl3 = Number(tr.querySelector('td[data-field*="Asignatura 3" i] input')?.value || 0);

  // Total lectivas (si lo tienes visible o calculado)
  const hlTotal = Number(tr.querySelector('td[data-field*="Total Horas Lectivas" i]')?.dataset?.value || 0);

  // Profesor jefe (según tu tabla: X => 1, — => 0)
  const pjTxt = (tr.querySelector('td[data-field*="Profesor Jefe" i]')?.innerText || '').trim().toUpperCase();
  const profJefeRaw = (pjTxt === 'X') ? 1 : 0;

  // idAsig1: ideal que lo tengas en dataset (si no, lo sacas del select de Asig 1)
  const idAsig1 = Number(tr.querySelector('select[name*="asig1" i]')?.value || 0);

  const fd = new FormData();
  fd.append('idFuncionario', tdPlan.dataset.id || '');
  fd.append('idColegio', idColegio);
  fd.append('ano', ano);
  fd.append('profJefeRaw', profJefeRaw);
  fd.append('idAsig1', idAsig1);
  fd.append('hl1', hl1);
  fd.append('hl2', hl2);
  fd.append('hl3', hl3);
  fd.append('hlTotal', hlTotal);

  fetch('ajax/recalcular_planificacion.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(j => {
      if (!j || !j.ok) return;

      const val = Number(j.planificacion || 0);

      // actualiza dataset
      tdPlan.dataset.value = val.toFixed(2);

      // actualiza visual: badge o input
      const badge = tdPlan.querySelector('.badge-auto');
      if (badge) {
        badge.innerHTML = `<i class="bi bi-calculator me-1"></i> ${
          val.toLocaleString('es-CL', {minimumFractionDigits:2, maximumFractionDigits:2})
        }`;
      }

      // si tu planificacion es input editable, aquí lo pones también:
      const inp = tdPlan.querySelector('input');
      if (inp) inp.value = val.toFixed(2);
    });
}
