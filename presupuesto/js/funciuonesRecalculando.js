//*************************************************************
//******************FUNCIONES RECALCULANDO**********************
//*************************************************************

//****************************************************************************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->
//****************************************************HORAS LECTIVAS (2)***************************************************************************************************************-->
//***************************************************************************************************************************************************************************************-->

// function recalcularTotalHorasLectivas(tr) {
//   if (!tr) return;

//   // 1) campos que suman
//   const campos = [
//     "hl_asig1",
//     "hl_asig2",
//     "hl_asig3",
//     "hl_electiva",
//     "hl_acomp_coach",
//     "hl_form_asamblea",
//     "turno_lectura",
//   ];

//   let total = 0;

//   campos.forEach((f) => {
//     const td = tr.querySelector(`[data-field="${f}"]`);
//     if (!td) return;

//     let v = 0;

//     // ✅ Prioridad: data-value (suele venir "5.00")
//     if (td.dataset.value !== undefined && td.dataset.value !== "") {
//       v = parseFloat(String(td.dataset.value).trim().replace(",", "."));
//     } else {
//       // ✅ Fallback: texto (podría venir "5,00" o "1.234,56")
//       const rawText = String(td.textContent || "0").trim();
//       v = parseFloat(rawText.replace(/\./g, "").replace(",", "."));
//     }

//     total += isNaN(v) ? 0 : v;
//   });

//   // 2) actualizar celda TOTAL
//   const tdTot = tr.querySelector('[data-field="hl_total"]');
//   if (!tdTot) return;

//   const totalFixed = total.toFixed(2);

//   // UI
//   tdTot.dataset.value = totalFixed;
//   tdTot.textContent = totalFixed.replace(".", ",");

//   // 3) Persistir en BD
//   persistirHlTotal(tdTot, totalFixed);
// }

// function persistirHlTotal(tdTot, totalFixed) {
//   const tr = tdTot.closest("tr");
//   if (!tr) return;

//   clearTimeout(tr._tHlTotal);
//   tr._tHlTotal = setTimeout(() => {
//     const payload = new URLSearchParams({
//       id: tdTot.dataset.id || "",
//       table: "horas_lectivas_docente",
//       field: "hl_total",
//       value: totalFixed,
//       dtype: "text",
//       colegio: tdTot.dataset.colegio || "",
//       ano: tdTot.dataset.ano || "",
//     });

//     fetch("ajax/update/total_horas_electivas.php", {
//       method: "POST",
//       headers: {
//         "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
//       },
//       body: payload.toString(),
//     })
//       .then((r) => r.json().catch(() => null))
//       .then((json) => {
//         if (!json || !json.ok) {
//           // console.warn("No se pudo persistir hl_total", json?.error);
//         }
//       })
//       .catch(() => {
//         // console.warn("Error de red persistiendo hl_total");
//       });
//   }, 400);
// }











//***********************************************************************************************************************************************************************************-->
//*********************************HORAS NO ELECTIVAS***********************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->
//****************************************************************************************************************************************************************************************-->

// function recalcularTotalHorasNoLectivas(tr) {
//   if (!tr) return;

//   // 1) campos que suman al TOTAL HNL (según tu tabla)
//   const campos = [
//     "planificacion",
//     "jefatura_curso",
//     "tutoria",
//     "perfeccionamiento_martes",
//     "academia_contrato",
//     "extra_programaticas",
//     "laboratorio",
//     "encargado_epc",
//     "turno_lectura",
//     "turno_almuerzo",
//     "turno_patio",
//     "turno_entrada_salida",
//     "otras_horas",
//     // OJO: 'descripcion_otras' NO se suma (texto)
//   ];

//   let total = 0;

//   campos.forEach((f) => {
//     const td = tr.querySelector(`[data-field="${f}"]`);
//     const raw = td?.dataset.value ?? "0"; // siempre trabajamos con dataset.value
//     const v = parseFloat(String(raw).replace(",", "."));
//     total += isNaN(v) ? 0 : v;
//   });

//   // 2) actualizar celda TOTAL (tu td azul con data-field="total")
//   const tdTot = tr.querySelector('[data-field="total"]');
//   if (!tdTot) return;

//   const totalFixed = total.toFixed(2);

//   tdTot.dataset.value = totalFixed;
//   tdTot.textContent = totalFixed.replace(".", ","); // formato con coma (si quieres)

//   // 3) Persistir en BD (igual que tu ejemplo)
//   persistirHnlTotal(tdTot, totalFixed);
// }

// function persistirHnlTotal(tdTot, totalFixed) {
//   const tr = tdTot.closest("tr");
//   if (!tr) return;

//   clearTimeout(tr._tHnlTotal);
//   tr._tHnlTotal = setTimeout(() => {
//     // campos HNL que quieres mandar al backend
//     const campos = [
//       "planificacion",
//       "jefatura_curso",
//       "tutoria",
//       "perfeccionamiento_martes",
//       "academia_contrato",
//       "extra_programaticas",
//       "laboratorio",
//       "encargado_epc",
//       "turno_lectura",
//       "turno_almuerzo",
//       "turno_patio",
//       "turno_entrada_salida",
//       "otras_horas",
//     ];

//     // Payload base (igual que tú)
//     const payload = new URLSearchParams({
//       id: tdTot.dataset.id || "",
//       table: "horas_no_lectivas_docente",
//       field: "total",
//       value: totalFixed,
//       dtype: "text",
//       colegio: tdTot.dataset.colegio || "",
//       ano: tdTot.dataset.ano || "",
//     });

//     // Adjuntar al mismo payload todos los valores de la fila
//     campos.forEach((f) => {
//       const td = tr.querySelector(`[data-field="${f}"]`);
//       const raw = td?.dataset.value ?? "0";
//       const n = parseFloat(String(raw).replace(",", "."));
//       const fixed = (isNaN(n) ? 0 : n).toFixed(2);
//       payload.append(f, fixed);
//     });

//     fetch("../ajax/update/total_horas_no_lectivas.php", {
//       method: "POST",
//       headers: {
//         "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
//       },
//       body: payload.toString(),
//     })
//       .then((r) => r.json().catch(() => null))
//       .then((json) => {
//         if (!json || !json.ok) {
//           // opcional: console.warn(json?.error || 'No se pudo guardar total HNL');
//         }
//       })
//       .catch(() => {
//         // opcional
//       });
//   }, 400);
// }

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

  const hl =
    parseFloat(String(tdHl?.dataset.value || "0").replace(",", ".")) || 0;
  const hnl =
    parseFloat(String(tdHnl?.dataset.value || "0").replace(",", ".")) || 0;
  const htp =
    parseFloat(String(tdHtp?.dataset.value || "0").replace(",", ".")) || 0;
  const ond =
    parseFloat(String(tdOnd?.dataset.value || "0").replace(",", ".")) || 0;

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

  if (typeof window.recalcularTotalesPieTabla === "function") {
    window.recalcularTotalesPieTabla();
  }

  // (opcional) Si también persistes la diferencia, aquí llamarías a persistirDifTotales(...)
}

// function persistirTotalDistribuidas(tdTot, totalFixed, tr) {
//   if (!tr) tr = tdTot.closest("tr");
//   if (!tr) return;

//   clearTimeout(tr._tDistrib);
//   tr._tDistrib = setTimeout(() => {
//     const payload = new URLSearchParams({
//       id: tdTot.dataset.id || "", // id_funcionario
//       table: "funcionario_contrato",
//       field: "total_distribuidas",
//       value: totalFixed,
//       dtype: "text",
//       colegio: tdTot.dataset.colegio || "",
//       ano: tdTot.dataset.ano || "",
//     });

//     // si quieres mandar los 4 totales también (por depuración o update completo)
//     payload.append(
//       "hl_total",
//       (
//         parseFloat(
//           String(
//             tr.querySelector(
//               '[data-table="horas_lectivas_docente"][data-field="hl_total"]'
//             )?.dataset.value || "0"
//           ).replace(",", ".")
//         ) || 0
//       ).toFixed(2)
//     );
//     payload.append(
//       "hnl_total",
//       (
//         parseFloat(
//           String(
//             tr.querySelector(
//               '[data-table="horas_no_lectivas_docente"][data-field="total"]'
//             )?.dataset.value || "0"
//           ).replace(",", ".")
//         ) || 0
//       ).toFixed(2)
//     );
//     payload.append(
//       "htp_total",
//       (
//         parseFloat(
//           String(
//             tr.querySelector(
//               '[data-table="horas_tecnico_pedagogicas_docente"][data-field="total"]'
//             )?.dataset.value || "0"
//           ).replace(",", ".")
//         ) || 0
//       ).toFixed(2)
//     );
//     payload.append(
//       "ond_total",
//       (
//         parseFloat(
//           String(
//             tr.querySelector(
//               '[data-table="horas_no_docentes_docente"][data-field="total_horas_no_docentes"]'
//             )?.dataset.value || "0"
//           ).replace(",", ".")
//         ) || 0
//       ).toFixed(2)
//     );

//     fetch("../ajax/update/total_distribuidas.php", {
//       method: "POST",
//       headers: {
//         "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
//       },
//       body: payload.toString(),
//     })
//       .then((r) => r.json().catch(() => null))
//       .then((json) => {
//         // opcional: manejar error sin romper UI
//         // if (!json || !json.ok) console.warn(json?.error || 'No se pudo guardar total distribuidas');
//       })
//       .catch(() => {});
//   }, 400);
// }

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






    

(function () {

  // =================== CONFIG ===================
  // Campos de horas lectivas que participan del total HL
  const HL_FIELDS = [
    "hl_asig1",
    "hl_asig2",
    "hl_asig3",
    "hl_electiva",
    "hl_form_asamblea",
    "hl_acomp_coach",
    "hl_turno_lectura",
  ];

  // Campos de horas no lectivas que participan del total HNL
  const HNL_FIELDS = [
    "planificacion",
    "jefatura_curso",
    "tutoria",
    "perfeccionamiento_martes",
    "academia_contrato",
    "extra_programaticas",
    "laboratorio",
    "encargado_epc",
    "turno_almuerzo",
    "turno_patio",
    "turno_entrada_salida",
    "otras_horas",
  ];

  // Campos técnico pedagógicos (si aplica)
  const HTP_FIELDS = [
    "coordinacion",
    "jefe_departamento",
    "encargado_utp",
    "otras_horas"
  ];

  // Campos no docentes (si aplica)
  const HND_FIELDS = [
    "horas"
  ];

  // =================== UTILIDADES BASE ===================
  function num(v) {
    const n = parseFloat(String(v ?? '').replace(',', '.'));
    return isNaN(n) ? 0 : n;
  }

  function fmt2(n) {
    return (Math.round((n + Number.EPSILON) * 100) / 100).toFixed(2);
  }

  function getTdValue(td) {
    if (!td) return '';
    if (td.dataset && td.dataset.value !== undefined) return String(td.dataset.value ?? '');
    return (td.textContent || '').trim();
  }

  function setTdDisplay(td, text) {
    if (!td) return;

    const normalizedText = String(text ?? '');
    const badge = td.querySelector('.badge-auto');
    if (!badge) {
      td.textContent = normalizedText;
      return;
    }

    let valueEl = badge.querySelector('.badge-auto-value');
    if (!valueEl) {
      badge.innerHTML = '<i class="bi bi-calculator me-1"></i><span class="badge-auto-value"></span><span class="badge-auto-unit"></span>';
      valueEl = badge.querySelector('.badge-auto-value');
    }

    if (valueEl) {
      valueEl.textContent = normalizedText;
    }
  }

  function setTdValue(td, value, label = null) {
    if (!td) return;
    td.dataset.value = String(value ?? '');
    if (label !== null) setTdDisplay(td, label);
    else setTdDisplay(td, value ?? '');
  }

  function findTd(tr, field) {
    if (!tr) return null;
    return tr.querySelector(`[data-field="${field}"]`);
  }

  function sumFields(tr, fields) {
    let total = 0;
    fields.forEach(f => {
      const td = findTd(tr, f);
      total += num(getTdValue(td));
    });
    return total;
  }

  function isClonedRow(row) {
    return !!row?.closest('.DTFC_Cloned, .dtfc-fixed-left, .dtfc-fixed-right, .dtfc-fixed-start, .dtfc-fixed-end');
  }

  function getBaseRows() {
    return Array.from(document.querySelectorAll('tr.fila-docente')).filter(row => !isClonedRow(row));
  }

  function parseDisplayNumber(raw) {
    const text = String(raw ?? '').trim();
    if (!text) return 0;

    const hhmm = text.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
    if (hhmm) {
      return (parseInt(hhmm[1], 10) || 0) + ((parseInt(hhmm[2], 10) || 0) / 60);
    }

    const cleaned = text
      .replace(/\$/g, '')
      .replace(/%/g, '')
      .replace(/\s/g, '')
      .replace(/\.(?=\d{3}(?:\D|$))/g, '')
      .replace(',', '.')
      .replace(/[^\d.-]/g, '');

    const n = parseFloat(cleaned);
    return isNaN(n) ? 0 : n;
  }

  function getCellNumericValue(row, table, field) {
    const td = row?.querySelector(`[data-table="${table}"][data-field="${field}"]`);
    if (!td) return 0;
    const dataValue = td.dataset?.value;
    if (dataValue !== undefined && String(dataValue).trim() !== '') {
      return parseDisplayNumber(dataValue);
    }
    return parseDisplayNumber(td.textContent || '');
  }

  function setFooterNumber(id, value, decimals = 2) {
    const el = document.getElementById(id);
    if (!el) return;
    const n = Number(value || 0);
    el.textContent = n.toLocaleString('es-CL', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    });
  }

  function setFooterInteger(id, value) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = String(Math.round(Number(value || 0)));
  }

  function setFooterPercent(id, value) {
    const el = document.getElementById(id);
    if (!el) return;
    const n = Number(value || 0);
    el.textContent = `${n.toLocaleString('es-CL', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    })}%`;
  }

  function setFooterCurrency(id, value) {
    const el = document.getElementById(id);
    if (!el) return;
    const n = Math.round(Number(value || 0));
    el.textContent = n.toLocaleString('es-CL');
  }

  function recalcularTotalesPieTabla() {
    const rows = getBaseRows();
    if (!rows.length) return;

    const sum = (table, field) =>
      rows.reduce((acc, row) => acc + getCellNumericValue(row, table, field), 0);

    const totalFuncionarios = rows.length;
    const totalHoras = sum('clasificacion_docente', 'horas_total');

    const totHl1 = sum('horas_lectivas_docente', 'hl_asig1');
    const totHl2 = sum('horas_lectivas_docente', 'hl_asig2');
    const totHl3 = sum('horas_lectivas_docente', 'hl_asig3');
    const totHlElec = sum('horas_lectivas_docente', 'hl_electiva');
    const totHlCoach = sum('horas_lectivas_docente', 'hl_acomp_coach');
    const totHlAsamblea = sum('horas_lectivas_docente', 'hl_form_asamblea');
    const totHlTurnoLectura = sum('horas_lectivas_docente', 'hl_turno_lectura');
    const totHlTotal = sum('horas_lectivas_docente', 'hl_total');

    const totPlan = sum('horas_no_lectivas_docente', 'planificacion');
    const totJef = sum('horas_no_lectivas_docente', 'jefatura_curso');
    const totTuto = sum('horas_no_lectivas_docente', 'tutoria');
    const totMartes = sum('horas_no_lectivas_docente', 'perfeccionamiento_martes');
    const totAcad = sum('horas_no_lectivas_docente', 'academia_contrato');
    const totExtra = sum('horas_no_lectivas_docente', 'extra_programaticas');
    const totLab = sum('horas_no_lectivas_docente', 'laboratorio');
    const totEpc = sum('horas_no_lectivas_docente', 'encargado_epc');
    const totAlmuerzo = sum('horas_no_lectivas_docente', 'turno_almuerzo');
    const totPatio = sum('horas_no_lectivas_docente', 'turno_patio');
    const totEntSal = sum('horas_no_lectivas_docente', 'turno_entrada_salida');
    const totHnlOtras = sum('horas_no_lectivas_docente', 'otras_horas');
    const totHnlTotal = sum('horas_no_lectivas_docente', 'total');

    const totHtpCoord = sum('horas_tecnico_pedagogicas_docente', 'coordinacion');
    const totHtpJefe = sum('horas_tecnico_pedagogicas_docente', 'jefe_departamento');
    const totHtpUtp = sum('horas_tecnico_pedagogicas_docente', 'encargado_utp');
    const totHtpOtras = sum('horas_tecnico_pedagogicas_docente', 'otras_horas');
    const totHtpTotal = sum('horas_tecnico_pedagogicas_docente', 'total');

    const totNoDocHoras = sum('horas_no_docentes_docente', 'horas');
    const totNoDocTotal = sum('horas_no_docentes_docente', 'total_horas_no_docentes');

    const totDistribuidas = sum('funcionario_contrato', 'total_distribuidas');
    const totDiff = sum('funcionario_contrato', 'dif_h_totales');
    const totAnexo = sum('funcionario_anexo', 'htotal');
    const totHlCrono = sum('funcionario_contrato', 'hl_cronologicas');
    const totHtpCrono = sum('funcionario_contrato', 'hora_tecnico_ped_cronologicas');
    const totNoDocCrono = sum('funcionario_contrato', 'horas_no_docentes_cronologicas');
    const totHnlCrono = sum('funcionario_contrato', 'horas_no_lectivas_cronologicas');
    const totHlHt = sum('funcionario_contrato', 'porcentaje_hl_ht');
    const totHnlHt = sum('funcionario_contrato', 'porcentaje_hnl_ht');
    const totSueldo = sum('funcionario_contrato', 'sueldo');

    setFooterInteger('tot-funcionarios', totalFuncionarios);
    setFooterNumber('tot-horas-total', totalHoras);

    setFooterNumber('tot-hl1', totHl1);
    setFooterNumber('tot-hl2', totHl2);
    setFooterNumber('tot-hl3', totHl3);
    setFooterNumber('tot-hl-elec', totHlElec);
    setFooterNumber('tot-hl-coach', totHlCoach);
    setFooterNumber('tot-hl-asamblea', totHlAsamblea);
    setFooterNumber('tot-hl-turno-lectura', totHlTurnoLectura);
    setFooterNumber('tot-hl-total', totHlTotal);

    setFooterNumber('tot-plan', totPlan);
    setFooterNumber('tot-jef', totJef);
    setFooterNumber('tot-tuto', totTuto);
    setFooterNumber('tot-martes', totMartes);
    setFooterNumber('tot-acad', totAcad);
    setFooterNumber('tot-extra', totExtra);
    setFooterNumber('tot-lab', totLab);
    setFooterNumber('tot-epc', totEpc);
    setFooterNumber('tot-almuerzo', totAlmuerzo);
    setFooterNumber('tot-patio', totPatio);
    setFooterNumber('tot-ent-sal', totEntSal);
    setFooterNumber('tot-hnl-otras', totHnlOtras);
    setFooterNumber('tot-hnl-total', totHnlTotal);

    setFooterNumber('tot-htp-coord', totHtpCoord);
    setFooterNumber('tot-htp-jefe', totHtpJefe);
    setFooterNumber('tot-htp-utp', totHtpUtp);
    setFooterNumber('tot-htp-otras', totHtpOtras);
    setFooterNumber('tot-htp-total', totHtpTotal);

    setFooterNumber('tot-horas-no-doc-horas', totNoDocHoras);
    setFooterNumber('tot-horas-no-doc-total', totNoDocTotal);

    setFooterNumber('tot-distribuidas', totDistribuidas);
    setFooterNumber('tot-diff', totDiff);
    setFooterNumber('tot-func-anexo', totAnexo);
    setFooterNumber('tot-crono-hl', totHlCrono);
    setFooterNumber('tot-crono-htp', totHtpCrono);
    setFooterNumber('tot-crono-ond', totNoDocCrono);
    setFooterNumber('tot-crono-hnl', totHnlCrono);
    setFooterPercent('tot-hl-ht', totHlHt);
    setFooterPercent('tot-hnl-ht', totHnlHt);
    setFooterCurrency('tot-sueldo', totSueldo);

    if (typeof window.recalcularResumenTotalesPresupuesto === 'function') {
      window.recalcularResumenTotalesPresupuesto();
    }
  }

  // =================== RECÁLCULOS ===================
  window.recalcularTotalHorasLectivas = function (tr) {
    if (!tr) return;
    const total = sumFields(tr, HL_FIELDS);
    const tdTotal = findTd(tr, 'hl_total');
    if (tdTotal) setTdValue(tdTotal, fmt2(total), fmt2(total));
    recalcularTotalesPieTabla();
    return total;
  };

  window.recalcularTotalHorasNoLectivas = function (tr) {
    if (!tr) return;
    const total = sumFields(tr, HNL_FIELDS);
    const tdTotal = findTd(tr, 'total');
    if (tdTotal) setTdValue(tdTotal, fmt2(total), fmt2(total));
    recalcularTotalesPieTabla();
    return total;
  };

  window.recalcularTotalHorasTecnicoPedagogicas = function (tr) {
    if (!tr) return;
    const total = sumFields(tr, HTP_FIELDS);
    const tdTotal = findTd(tr, 'total');
    if (tdTotal) setTdValue(tdTotal, fmt2(total), fmt2(total));
    recalcularTotalesPieTabla();
    return total;
  };

  window.recalcularTotalHorasNoDocentes = function (tr) {
    if (!tr) return;
    const total = sumFields(tr, HND_FIELDS);
    const tdTotal = findTd(tr, 'total_horas_no_docentes');
    if (tdTotal) setTdValue(tdTotal, fmt2(total), fmt2(total));
    recalcularTotalesPieTabla();
    return total;
  };

  window.recalcularTotalesPieTabla = recalcularTotalesPieTabla;

  // Resumen por fila (si ya existe en otro archivo, no rompe)
  window.recalcularResumenHorasFila = window.recalcularResumenHorasFila || function () { };

  // =================== NAVEGACIÓN EXCEL + EDITOR (ENTER/F2) ===================
  (function excelNavAndEdit() {

    const CELL_SELECTOR = 'td.editable, td.desc-otras';
    const ACTIVE_CLASS = 'xl-active';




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
    (function hookSwalOpenOnce() {
      if (!window.Swal || !Swal.fire) return;
      if (Swal.__xlsHooked) return;
      Swal.__xlsHooked = true;

      const _fire = Swal.fire.bind(Swal);
      Swal.fire = function (...args) {
        const p = _fire(...args);
        setTimeout(() => {
          try {
            const popup = Swal.getPopup && Swal.getPopup();
            removeFileInputsFromSwal(popup);
          } catch (e) { }
        }, 0);
        return p;
      };
    })();

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', recalcularTotalesPieTabla, { once: true });
    } else {
      recalcularTotalesPieTabla();
    }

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
     'prof_jefe'                       :'¿Profesor jefe?',
      'jefe_departamento'              : '¿Jefe de Departamento?',
      'coordinador'                    : '¿Es Coordinador?',
      'id_tipo_coordinador'            : 'Tipo de Coordinador',
      'id_nivel_educativo'             : 'Ciclo / Nivel educativo',
      'horas_total'                    : 'Horas Totales',
      'hl_acomp_coach'                 : 'Acompañamiento / Coach',
      'hl_form_asamblea'               : 'Formacion Asamblea',
      'perfeccionamiento_martes'       : 'Perfecionamiento Loa Martes',
      'academia_contrato'              : 'Solo horas de Contrato',
      'extra_programaticas'            : 'Extra Programaticas',
      'laboratorio'                    : 'Horas Laboratorio',
      'encargado_epc'                  : 'Encargado EPC',
      'turno_lectura'                  : 'Turno Lectura',
      'turno_almuerzo'                 : 'Turno Almuerzo',
      'turno_patio'                    : 'Turno Patio',
      'turno_entrada_salida'           : 'Turno Entrada/Salida',
      'otras_horas'                    : 'Otras horas no Lectivas',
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

        .swal2-popup.modal-nice input,
        .swal2-popup.modal-nice select{
          width:100% !important;
          max-width:100% !important;
          min-width:0 !important;
          box-sizing:border-box !important;
          display:block !important;
        }

        /* por si algo intenta mostrar file dentro del modal-nice */
        .swal2-popup.modal-nice input[type="file"]{ display:none !important; }

        /* highlight celda activa (opcional) */
        td.${ACTIVE_CLASS}{ outline: 2px solid rgba(0,0,0,.25); outline-offset:-2px; }
      `;
      document.head.appendChild(s);
    }

    function setActive(td) {
      if (!td) return;
      if (active) active.classList.remove(ACTIVE_CLASS);
      active = td;
      active.classList.add(ACTIVE_CLASS);
      active.tabIndex = 0;
      active.focus({ preventScroll: true });
      active.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    function refocusActive() {
      setTimeout(() => {
        if (active) active.focus({ preventScroll: true });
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
      for (let i = 0; i < 2000; i++) {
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
        } catch (e) { }
      }

      return raw.split('|')
        .map(s => s.trim())
        .filter(Boolean)
        .map(pair => {
          const idx = pair.indexOf(':');
          if (idx === -1) return null;
          return {
            value: pair.slice(0, idx).trim(),
            label: decodeHtmlEntities(pair.slice(idx + 1).trim())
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

      const type = (td.dataset.type || 'text').toLowerCase();
      const role = (td.dataset.role || '').toLowerCase();
      const title = buildTitle(td);

      const currentValueRaw = (td.dataset.value !== undefined)
        ? String(td.dataset.value)
        : (td.textContent || '').trim().replace('—', '').trim();

      const currentValue = (currentValueRaw === 'null' || currentValueRaw === 'undefined')
        ? ''
        : currentValueRaw;

      // ========= SELECT =========
      if (type === 'select') {
        const fieldLower = (td.dataset.field || '').trim().toLowerCase();

        //  Campos binarios (guardan 1/0, muestran X/—): RADIO Sí/No
        const isYesNo     = (fieldLower === 'prof_jefe' || fieldLower === 'jefe_departamento' || fieldLower === 'coordinador');
        const isRadioList = (fieldLower === 'id_tipo_coordinador' || fieldLower === 'id_nivel_educativo');


    //  Campos lista (guardan id, muestran texto): RADIO cards
    if (isRadioList) {
      const opts = parseOptions(td); // [{value,label},...]
      const curr = String(currentValue ?? '').trim();

      // Escapes mínimos (defínelos aquí mismo para no depender de nada externo)
      const escAttr = (v) => String(v ?? '')
        .replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;')
        .replace(/</g,'&lt;').replace(/>/g,'&gt;');

      const escHtml = (v) => String(v ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

      const cards = opts.map(o => {
        const v = String(o.value ?? '');
        const lbl = String(o.label ?? o.value ?? '');
        const checked = (v === curr) ? 'checked' : '';
        return `
          <label class="rc-card">
            <input type="radio" name="xlRadioList" value="${escAttr(v)}" ${checked}>
            <div class="rc-body">
              <div class="rc-title">${escHtml(lbl)}</div>
            </div>
          </label>
        `;
      }).join('');

      const resRadio = await Swal.fire({
        ...SWAL_COMMON,
        title,
        html: `
          <div class="rc-wrap">
            <div class="rc-sub">Selecciona una opción</div>
            <div class="rc-grid" role="radiogroup" aria-label="Opciones">
              ${cards}
            </div>
          </div>
        `,
        focusConfirm: false,
        didOpen: () => {
          // CSS una sola vez
          if (!document.getElementById('rc-swal-style')) {
            const st = document.createElement('style');
            st.id = 'rc-swal-style';
            st.textContent = `
              .rc-wrap{ max-width:720px; margin:0 auto; }
              .rc-sub{ text-align:center; font-size:14px; opacity:.75; margin:8px 0 14px; }
              .rc-grid{
                display:grid;
                grid-template-columns: 1fr 1fr;
                gap:12px;
                align-items:stretch;
              }
              .rc-card{
                position:relative;
                display:block;
                border:1px solid rgba(0,0,0,.12);
                border-radius:14px;
                padding:14px;
                cursor:pointer;
                background:#fff;
                transition: transform .08s ease, box-shadow .08s ease, border-color .08s ease;
              }
              .rc-card:hover{
                transform: translateY(-1px);
                box-shadow: 0 6px 18px rgba(0,0,0,.08);
                border-color: rgba(0,0,0,.18);
              }
              /* Oculta el radio real, pero sigue funcionando */
              .rc-card input[type="radio"]{
                position:absolute;
                opacity:0;
                pointer-events:none;
              }

              /* Cuerpo centrado y limpio */
              .rc-body{
                display:flex;
                align-items:center;
                justify-content:center;
                min-height:44px;
              }

              /* “check” visual */
              .rc-card::after{
                content:"";
                position:absolute;
                top:12px;
                right:12px;
                width:14px;
                height:14px;
                border-radius:999px;
                border:2px solid rgba(0,0,0,.25);
                background:#fff;
              }

              .rc-card:has(input[type="radio"]:checked)::after{
                border-color: rgba(40,167,69,.75);
                background: rgba(40,167,69,.15);
                box-shadow: 0 0 0 3px rgba(40,167,69,.12);
              }

              .rc-title{ font-weight:700; font-size:14px; }
              .rc-card:has(input[type="radio"]:checked){
                border-color: rgba(40,167,69,.65);
                box-shadow: 0 10px 24px rgba(40,167,69,.12);
              }
              @media (max-width: 520px){
                .rc-grid{ grid-template-columns: 1fr; }
              }
            `;
            document.head.appendChild(st);
          }

          // limpia inputs "fantasma"
          const popup = Swal.getPopup();
          if (popup) {
            popup.querySelectorAll('input[type="file"]').forEach(el => el.remove());
            popup.querySelectorAll('.swal2-select, .swal2-input, .swal2-textarea, .swal2-file')
              .forEach(el => el.remove());
          }

          // padding parejo
          const hc = Swal.getHtmlContainer();
          if (hc) {
            hc.style.padding = '0 24px';
            hc.style.boxSizing = 'border-box';
          }
        },
        preConfirm: () => {
          const checked = document.querySelector('input[name="xlRadioList"]:checked');
          if (!checked) {
            Swal.showValidationMessage('Selecciona una opción');
            return false;
          }
          return checked.value;
        }
      });

      refocusActive();
      if (!resRadio.isConfirmed) return;

      const value = String(resRadio.value ?? '');
      td.dataset.value = value;

      // Mostrar label humano
      const opt = opts.find(o => String(o.value) === value);
      td.textContent = opt ? opt.label : value;

      td.click();
      return;
    }
    if (isYesNo) {
          const curr = String(currentValue || '0').trim();
          const isYes = (curr === '1');

          const resYesNo = await Swal.fire({
            ...SWAL_COMMON,
            title,
            html: `
              <div class="yn-wrap">
                <div class="yn-icon" aria-hidden="true">
                  <!-- ícono simple (bootstrap-like) -->
                  <svg viewBox="0 0 24 24" width="44" height="44">
                    <path fill="currentColor" d="M12 2a10 10 0 1 0 .001 20.001A10 10 0 0 0 12 2Zm1 15h-2v-2h2v2Zm0-4h-2V7h2v6Z"/>
                  </svg>
                </div>

                <div class="yn-sub">Selecciona una opción</div>

                <div class="yn-grid" role="radiogroup" aria-label="Sí o No">
                  <label class="yn-card">
                    <input type="radio" name="xlYesNo" value="1" ${isYes ? 'checked' : ''}>
                    <div class="yn-card-body">
                      <div class="yn-badge yes">Sí</div>
                      <div class="yn-desc">Marca como <b>X</b></div>
                    </div>
                  </label>

                  <label class="yn-card">
                    <input type="radio" name="xlYesNo" value="0" ${!isYes ? 'checked' : ''}>
                    <div class="yn-card-body">
                      <div class="yn-badge no">No</div>
                      <div class="yn-desc">Deja como <b>—</b></div>
                    </div>
                  </label>
                </div>
              </div>
            `,
            focusConfirm: false,

            didOpen: () => {
              const popup = Swal.getPopup();
              if (!popup) return;

              // limpia inputs "fantasma" (select/input default)
              popup.querySelectorAll('input[type="file"]').forEach(el => el.remove());
              popup.querySelectorAll('.swal2-select, .swal2-input, .swal2-textarea, .swal2-file')
                .forEach(el => el.remove());

              // deja SOLO radios xlYesNo
              popup.querySelectorAll('input, select, textarea').forEach(el => {
                if (el.type === 'radio' && el.name === 'xlYesNo') return;
                if (el.closest && el.closest('.yn-wrap')) return; // mantiene lo nuestro
                // si no pertenece a nuestro bloque, fuera
                // (en general no debería haber más inputs ya)
              });

              // inyecta CSS una sola vez
              if (!document.getElementById('yn-swal-style')) {
                const st = document.createElement('style');
                st.id = 'yn-swal-style';
                st.textContent = `
                  .yn-wrap{ max-width:620px; margin:0 auto; text-align:center; }
                  .yn-icon{ display:flex; justify-content:center; color:#2b2b2b; opacity:.85; margin:6px 0 6px; }
                  .yn-sub{ font-size:14px; opacity:.75; margin-bottom:14px; }

                  .yn-grid{
                    display:grid;
                    grid-template-columns: 1fr 1fr;
                    gap:14px;
                    align-items:stretch;
                  }

                  .yn-card{
                    position:relative;
                    display:block;
                    border:1px solid rgba(0,0,0,.12);
                    border-radius:14px;
                    padding:14px 14px;
                    cursor:pointer;
                    user-select:none;
                    transition: transform .08s ease, box-shadow .08s ease, border-color .08s ease;
                    background:#fff;
                  }

                  .yn-card:hover{
                    transform: translateY(-1px);
                    box-shadow: 0 6px 18px rgba(0,0,0,.08);
                    border-color: rgba(0,0,0,.18);
                  }

                  .yn-card input[type="radio"]{
                    position:absolute;
                    top:12px;
                    right:12px;
                    transform: scale(1.1);
                  }

                  .yn-card-body{
                    display:flex;
                    flex-direction:column;
                    gap:8px;
                    text-align:left;
                    padding-right:26px; /* deja espacio al radio */
                  }

                  .yn-badge{
                    display:inline-flex;
                    align-items:center;
                    justify-content:center;
                    width:52px;
                    height:30px;
                    border-radius:999px;
                    font-weight:700;
                    letter-spacing:.2px;
                  }

                  .yn-badge.yes{ background: rgba(40,167,69,.15); color:#1f7a33; }
                  .yn-badge.no{  background: rgba(108,117,125,.15); color:#495057; }

                  .yn-desc{ font-size:13px; opacity:.85; line-height:1.2; }

                  /* estado checked: borde más marcado */
                  .yn-card:has(input[type="radio"]:checked){
                    border-color: rgba(40,167,69,.65);
                    box-shadow: 0 10px 24px rgba(40,167,69,.12);
                  }

                  /* responsive */
                  @media (max-width: 520px){
                    .yn-grid{ grid-template-columns: 1fr; }
                  }
                `;
                document.head.appendChild(st);
              }

              // foco al checked
              const checked = popup.querySelector('input[name="xlYesNo"]:checked');
              if (checked) checked.focus();
            },

            preConfirm: () => {
              const checked = document.querySelector('input[name="xlYesNo"]:checked');
              if (!checked) {
                Swal.showValidationMessage('Selecciona Sí o No');
                return false;
              }
              return checked.value;
            }
          });

          refocusActive();
          if (!resYesNo.isConfirmed) return;

          const value = String(resYesNo.value ?? '0');
          td.dataset.value = value;
          td.textContent = (value === '1') ? 'X' : '—';

          td.click();
          return;
    }


        // Lógica normal: SELECT para deptos/ciclo/tipo coordinador/etc.
        const slot = (td.dataset.slot || '').toLowerCase(); // deptos: asig1/asig2/asig3/electivo
        const opts = parseOptions(td);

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

            const el = Swal.getInput(); // .swal2-select
            if (el) {
              el.style.width = '100%';
              el.style.maxWidth = '100%';
              el.style.display = 'block';
              el.style.boxSizing = 'border-box';
              el.style.margin = '0';

              el.style.height = '38px';
              el.style.fontSize = '14px';
              el.style.padding = '6px 34px 6px 12px';
            }

            const hc = Swal.getHtmlContainer();
            if (hc) {
              hc.style.padding = '0 24px';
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

          const max = td.dataset.max ? parseFloat(td.dataset.max) : null;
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
      setTdDisplay(td, (newVal === '' ? '—' : newVal));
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

      if (ev.key === 'ArrowUp') { ev.preventDefault(); move(-1, 0); return; }
      if (ev.key === 'ArrowDown') { ev.preventDefault(); move(1, 0); return; }
      if (ev.key === 'ArrowLeft') { ev.preventDefault(); move(0, -1); return; }
      if (ev.key === 'ArrowRight') { ev.preventDefault(); move(0, 1); return; }

      if (ev.key === 'Enter' || ev.key === 'F2') {
        ev.preventDefault();
        openEditor(active);
        return;
      }
    });

  })();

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


