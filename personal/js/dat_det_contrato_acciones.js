// Funciones de acciones de dat_det_contrato.php migradas desde scripts inline.

function guardarClasificacionProfesor(idFuncionario, idColegio, ano) {
                                    // --- referencias a los campos ---
                                    const a1 = document.getElementById('asignatura_01'); // opcional (no lo usa el PHP)
                                    const a2 = document.getElementById('asignatura_02'); // opcional
                                    const a3 = document.getElementById('asignatura_03'); // opcional
                                    const electivo = document.getElementById('electivoDepartamento'); // opcional

                                    const horas = document.getElementById('totalHoras01'); // texto decimal
                                    const profJ = document.getElementById('profJefe01'); // 1 / 0 / 2
                                    const jefeD = document.getElementById('jefeDpto01'); // 1 / 0 / 2
                                    const coord = document.getElementById('coord01'); // 1 / 0 / 2
                                    const tipoC = document.getElementById('tipoCoord01'); // num o 0 (vacío)
                                    const ciclo = document.getElementById('ciclo01'); // num o 0 (vacío)

                                    // --- limpiar marcas de error previas ---
                                    [horas, profJ, jefeD, coord, tipoC, ciclo].forEach(el => el?.classList.remove(
                                        'is-invalid'));

                                    // --- validaciones básicas ---
                                    const errores = [];
                                    const horasStr = (horas?.value || '').trim().replace(',', '.');
                                    const horasNum = Number(horasStr);

                                    if (horasStr === '' || Number.isNaN(horasNum)) {
                                        errores.push('Horas Totales: número válido requerido');
                                    } else if (horasNum < 0 || horasNum > 54.99) {
                                        errores.push('Horas Totales fuera de rango (0–54.99)');
                                    }
                                    if (!profJ?.value) errores.push('Profesor Jefe');
                                    if (!jefeD?.value) errores.push('Jefe de Departamento');
                                    if (!coord?.value) errores.push('Coordinador');

                                    if (errores.length) {
                                        if (horasStr === '' || Number.isNaN(horasNum) || horasNum < 0 || horasNum >
                                            54.99) horas?.classList.add('is-invalid');
                                        if (!profJ?.value) profJ?.classList.add('is-invalid');
                                        if (!jefeD?.value) jefeD?.classList.add('is-invalid');
                                        if (!coord?.value) coord?.classList.add('is-invalid');

                                        Swal.fire({
                                            icon: 'warning',
                                            title: 'Campos requeridos',
                                            html: errores.map(e => `- ${e}`).join('<br>')
                                        });
                                        return;
                                    }

                                    // --- payload ---
                                    const fd = new FormData();
                                    fd.set('id_funcionario', idFuncionario);
                                    fd.set('id_colegio', idColegio);
                                    fd.set('ano', ano);
                                    fd.set('horas_total', horasNum);

                                    // enviar 1/0/2 tal cual
                                    fd.set('prof_jefe', parseInt(profJ.value, 10));
                                    fd.set('jefe_departamento', parseInt(jefeD.value, 10));
                                    fd.set('coordinador', parseInt(coord.value, 10));

                                    // nullables: solo si no es "0"
                                    if (tipoC && tipoC.value !== '0' && tipoC.value.trim() !== '') fd.set(
                                        'id_tipo_coordinador', tipoC.value);
                                    if (ciclo && ciclo.value !== '0' && ciclo.value.trim() !== '') fd.set(
                                        'id_nivel_educativo', ciclo.value);

                                    // (opcional) mandar asignaturas si luego las usarás en el backend
                                    if (a1) fd.set('asignatura01', a1.value);
                                    if (a2) fd.set('asignatura02', a2.value);
                                    if (a3) fd.set('asignatura03', a3.value);
                                    if (electivo) fd.set('electivoDepartamento', electivo.value);


                                    // --- enviar ---
                                    fetch('../personal/guardarClasificacionProfesor.php', {
                                            method: 'POST',
                                            body: fd
                                        })
                                        .then(r => r.text())
                                        .then(txt => {
                                            if (txt.trim() === 'ok') {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Clasificación guardada',
                                                    timer: 2000,
                                                    showConfirmButton: false
                                                }).then(() => {
                                                    window.location.href =
                                                        `../tab/tab.php?grupo=funcionario&activo=7&id=${idFuncionario}`;
                                                });
                                            } else {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error al guardar',
                                                    text: txt || 'Respuesta inesperada del servidor.'
                                                });
                                            }
                                        })
                                        .catch(err => {
                                            console.error(err);
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Error de red',
                                                text: 'No se pudo comunicar con el servidor.'
                                            });
                                        });
                                }

document.addEventListener('DOMContentLoaded', () => {
                                    // IDs de los collapses que NO deben cerrarse
                                    const mustStayOpen = ['collapse_asig1_9', 'collapseClasificacion'];

                                    mustStayOpen.forEach((cid) => {
                                        const el = document.getElementById(cid);
                                        if (!el) return;

                                        // Botón que controla este collapse (si existe)
                                        const btn = document.querySelector(
                                        `[data-bs-target="#${cid}"]`);

                                        // Crear/recuperar instancia y mostrar SIN toggle automático
                                        const coll = bootstrap.Collapse.getOrCreateInstance(el, {
                                            toggle: false
                                        });
                                        coll.show(); // abrir
                                        el.classList.add('show'); // asegurar clase
                                        if (btn) {
                                            btn.classList.remove('collapsed');
                                            btn.setAttribute('aria-expanded', 'true');
                                        }

                                        // Bloquear cualquier cierre (clic, data-bs-parent, etc.)
                                        el.addEventListener('hide.bs.collapse', (ev) => {
                                            ev.preventDefault();
                                        });

                                        // Si por algo externo se cerró, reabrir
                                        el.addEventListener('hidden.bs.collapse', () => {
                                            coll.show();
                                            if (btn) {
                                                btn.classList.remove('collapsed');
                                                btn.setAttribute('aria-expanded', 'true');
                                            }
                                        });

                                        // Asegurar estado del botón al abrir
                                        el.addEventListener('shown.bs.collapse', () => {
                                            if (btn) {
                                                btn.classList.remove('collapsed');
                                                btn.setAttribute('aria-expanded', 'true');
                                            }
                                        });
                                    });

                                    // (Opcional pero recomendado) evita que otras secciones intenten cerrar estas:
                                    const inner = document.getElementById('collapseClasificacion');
                                    if (inner) inner.removeAttribute(
                                    'data-bs-parent'); // que no “sincronice” con otros items
                                });

// Total = hl_01 + hl_02 + hl_03  (incluye hl_04 si quieres)
                                function sumar_hl(el) {
                                    const tr = el.closest('tr');
                                    if (!tr) return;
                                    let total = 0;
                                    const ins = tr.querySelectorAll('.hl-in');
                                    // console.log([...ins].map(i => i.id || i.name)); // debug: qué inputs suma
                                    ins.forEach(i => {
                                        const v = parseFloat(String(i.value || '').replace(',', '.'));
                                        if (!isNaN(v)) total += v;
                                    });
                                    const out = tr.querySelector('.hl-total');
                                    if (out) out.value = total.toFixed(2);
                                    recalcularTotalesGlobales(); // <--- añade esto

                                }

                                function horas_Electivas(id_funcionario, id_colegio, ano) {
                                    Swal.fire({
                                        title: '¿Estás seguro?',
                                        text: '¿Deseas guardar las horas lectivas ingresadas?',
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sí, guardar',
                                        cancelButtonText: 'Cancelar',
                                        customClass: {
                                            confirmButton: 'btn btn-success',
                                            cancelButton: 'btn btn-secondary ms-2'
                                        },
                                        buttonsStyling: false
                                    }).then((result) => {
                                        if (!result.isConfirmed) return;

                                        const form = document.getElementById('formLectivaEditable');
                                        const fd = new FormData(form);

                                        // Helper: leer número por id, soporta coma decimal
                                        const num = (id) => parseFloat((document.getElementById(id)?.value ||
                                            '0').replace(',', '.')) || 0;

                                        // Lee los campos vigentes
                                        const hl_asig1 = num('HorasElectivasAsignatura_1');
                                        const hl_asig2 = num('HorasElectivasAsignatura_2');
                                        const hl_asig3 = num('HorasElectivasAsignatura_3');
                                        const hl_electiva = num('horasElectivas'); // <- este se guarda
                                        const hl_acomp_coach = num('comp_coach');
                                        const hl_form_asamblea = num('formacionAsamblea');


                                        // Total: toma el input .hl-total si existe; si no, lo recalcula
                                        let hl_total = 0;
                                        const totalInput = form.querySelector('.hl-total');
                                        if (totalInput) {
                                            hl_total = parseFloat((totalInput.value || '0').replace(',',
                                                '.')) || 0;
                                        } else {
                                            hl_total = hl_asig1 + hl_asig2 + hl_asig3 + hl_electiva +
                                                hl_acomp_coach + hl_form_asamblea;
                                        }

                                        // Cap opcional (mismo criterio del backend)
                                        const cap = (x) => Math.min(Math.max(x, 0), 54.99);
                                        const v1 = cap(hl_asig1);
                                        const v2 = cap(hl_asig2);
                                        const v3 = cap(hl_asig3);
                                        const ve = cap(hl_electiva);
                                        const va = cap(hl_acomp_coach);
                                        const vf = cap(hl_form_asamblea);
                                        const vt = cap(hl_total);

                                        // Campos que el PHP espera (sin hl_turno_lectura)
                                        fd.set('id_funcionario', id_funcionario);
                                        fd.set('id_colegio', id_colegio);
                                        fd.set('ano', ano);

                                        fd.set('hl_asig1', v1.toFixed(2));
                                        fd.set('hl_asig2', v2.toFixed(2));
                                        fd.set('hl_asig3', v3.toFixed(2));
                                        fd.set('hl_electiva', ve.toFixed(2));
                                        fd.set('hl_acomp_coach', va.toFixed(2));
                                        fd.set('hl_form_asamblea', vf.toFixed(2));
                                        fd.set('hl_total', vt.toFixed(2));

                                        fetch('../personal/guardarHorasLectivas.php', {
                                                method: 'POST',
                                                body: fd
                                            })
                                            .then(async (r) => {
                                                const text = await r.text();
                                                try {
                                                    return JSON.parse(text);
                                                } catch {
                                                    return {
                                                        status: (text.trim().toUpperCase() === 'OK' ?
                                                            'ok' : 'error'),
                                                        msg: text
                                                    };
                                                }
                                            })
                                            .then(res => {
                                                if (res.status === 'ok') {
                                                    Swal.fire({
                                                        icon: 'success',
                                                        title: 'Guardado correctamente',
                                                        text: 'Las horas lectivas fueron registradas.',
                                                        confirmButtonText: 'OK',
                                                        customClass: {
                                                            confirmButton: 'btn btn-primary'
                                                        },
                                                        buttonsStyling: false
                                                    });
                                                } else {
                                                    Swal.fire('Error', res.msg ||
                                                        'Revisa la respuesta del servidor.', 'error');
                                                }
                                            })
                                            .catch(err => {
                                                console.error('Error al guardar:', err);
                                                Swal.fire('Error', 'No se pudo guardar la información.',
                                                    'error');
                                            });
                                    });
                                }

function sumar_hnl(el) {
                                      const tr = el.closest('tr');
                                      if (!tr) return;
                                      let total = 0;
                                      tr.querySelectorAll('.nl-in').forEach(i => {
                                          const v = parseFloat(String(i.value || '').replace(',', '.'));
                                          if (!isNaN(v)) total += v;
                                      });
                                      const out = tr.querySelector('.nl-total');

                                      // 🔹 Truncar a 2 decimales (sin redondear)
                                      const t = total >= 0 ? Math.floor(total * 100) : Math.ceil(total * 100);

                                      if (out) out.value = (t / 100).toLocaleString('es-CL', {
                                          minimumFractionDigits: 2,
                                          maximumFractionDigits: 2
                                      });

                                      recalcularTotalesGlobales(); // se mantiene
                                  }

                                  function guardarHorasNoElectivas(idFuncionario, idColegio, ano) {
                                      Swal.fire({
                                          title: '¿Estás seguro?',
                                          text: '¿Deseas guardar las horas no lectivas ingresadas?',
                                          icon: 'question',
                                          showCancelButton: true,
                                          confirmButtonText: 'Sí, guardar',
                                          cancelButtonText: 'Cancelar',
                                          customClass: {
                                              confirmButton: 'btn btn-success',
                                              cancelButton: 'btn btn-secondary ms-2'
                                          },
                                          buttonsStyling: false
                                      }).then((result) => {
                                          if (!result.isConfirmed) return;

                                          const form = document.getElementById('formNoLectivas');
                                          if (!form) {
                                              Swal.fire('Error', 'No se encontró el formulario "formNoLectivas".',
                                                  'error');
                                              return;
                                          }

                                          // Tomamos todos los campos del form
                                          const fd = new FormData(form);

                                          // Adjuntamos los identificadores obligatorios
                                          fd.set('id_funcionario', idFuncionario);
                                          fd.set('id_colegio', idColegio);
                                          fd.set('ano', ano);

                                          // Enviar
                                          fetch('../personal/guardarHorasNoElectivas2.php', {
                                                  method: 'POST',
                                                  body: fd
                                              })
                                              .then(async (r) => {
                                                  const text = await r.text();
                                                  try {
                                                      return JSON.parse(
                                                      text); // {status: 'ok', msg: '...'}
                                                  } catch {
                                                      return {
                                                          status: text.trim() === 'OK' ? 'ok' : 'error',
                                                          msg: text
                                                      };
                                                  }
                                              })
                                              .then(res => {
                                                  if (res.status === 'ok') {
                                                      Swal.fire({
                                                          icon: 'success',
                                                          title: 'Información guardada',
                                                          text: 'Las horas no lectivas fueron registradas correctamente.',
                                                          confirmButtonText: 'OK',
                                                          customClass: {
                                                              confirmButton: 'btn btn-primary'
                                                          },
                                                          buttonsStyling: false
                                                      });

                                                      // Si quieres forzar que el panel quede abierto (opcional):
                                                      // const panel = document.querySelector('#accordionNoLectivas .accordion-collapse');
                                                      // if (panel) bootstrap.Collapse.getOrCreateInstance(panel, {toggle:false}).show();

                                                  } else {
                                                      Swal.fire('Error', res.msg ||
                                                          'Respuesta no válida del servidor.', 'error');
                                                  }
                                              })
                                              .catch(err => {
                                                  console.error('Error en la solicitud:', err);
                                                  Swal.fire('Error', 'No se pudo guardar la información.',
                                                      'error');
                                              });
                                      });
                                  }
                             
                                function openComentario(id) {
                                    const ocId = `offcanvas_HorasNoElectivas${id}`;
                                    const taId = `${ocId}_textarea`;
                                    const hidId = `desc_hnl_${id}`;

                                    // 1) pedir al backend la descripción actual
                                    cargarDescripcionNoLectivas(id)
                                        .then(descripcion => {
                                            // 2) poblar textarea + hidden + (opcional) preview
                                            const ta = document.getElementById(taId);
                                            const hidden = document.getElementById(hidId);
                                            const prev = document.getElementById(
                                            `desc_hnl_${id}_preview`); // si tienes un preview visible

                                            if (ta) ta.value = descripcion || '';
                                            if (hidden) hidden.value = descripcion || '';
                                            if (prev) prev.textContent = (descripcion || '').trim();

                                            // 3) abrir offcanvas
                                            const el = document.getElementById(ocId);
                                            if (!el) return;
                                            const oc = bootstrap.Offcanvas.getOrCreateInstance(el, {
                                                backdrop: false,
                                                scroll: true
                                            });
                                            oc.show();
                                        })
                                        .catch(() => {
                                            // si falla la carga, igual abre para que el usuario pueda escribir
                                            const el = document.getElementById(ocId);
                                            if (!el) return;
                                            const oc = bootstrap.Offcanvas.getOrCreateInstance(el, {
                                                backdrop: false,
                                                scroll: true
                                            });
                                            oc.show();
                                        });
                                }

                                async function cargarDescripcionNoLectivas(id) {
                                    const fd = new FormData();
                                    fd.set('id_funcionario', String(id));

                                    const resp = await fetch(
                                    '../personal/rescatar/DescripcionHorasNoElectivas.php', {
                                        method: 'POST',
                                        body: fd
                                    });

                                    const text = await resp.text();
                                    let data;
                                    try {
                                        data = JSON.parse(text);
                                    } catch {
                                        throw new Error('Respuesta inválida');
                                    }

                                    if (data.status !== 'ok') {
                                        throw new Error(data.msg || 'No se pudo cargar la descripción');
                                    }
                                    // devolver string (o vacío si no hay registro)
                                    return (data.descripcion || '');
                                }

                                function guardarComentario(id) {
                                    const ocId = `offcanvas_HorasNoElectivas${id}`;
                                    const ta = document.getElementById(`${ocId}_textarea`);
                                    const hidden = document.getElementById(`desc_hnl_${id}`);
                                    const prev = document.getElementById(`desc_hnl_${id}_preview`);

                                    const MAX = 2000;
                                    const descripcion = (ta?.value || '').trim().slice(0, MAX);

                                    if (hidden) hidden.value = descripcion;
                                    if (prev) prev.textContent = descripcion;

                                    const fd = new FormData();
                                    fd.set('id_funcionario', String(id));
                                    fd.set('descripcion', descripcion);

                                    fetch('../personal/guardarDescripcionHorasNoElectivas.php', {
                                            method: 'POST',
                                            body: fd
                                        })
                                        .then(async r => {
                                            const t = await r.text();
                                            try {
                                                return JSON.parse(t);
                                            } catch {
                                                return {
                                                    status: (t.trim().toUpperCase() === 'OK' ? 'ok' : 'error'),
                                                    msg: t
                                                };
                                            }
                                        })
                                        .then(res => {
                                            if (res.status === 'ok') {
                                                const el = document.getElementById(ocId);
                                                if (el) bootstrap.Offcanvas.getOrCreateInstance(el).hide();
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Comentario guardado',
                                                    timer: 1300,
                                                    showConfirmButton: false
                                                });
                                            } else {
                                                Swal.fire('Error', res.msg || 'No se pudo guardar el comentario.',
                                                    'error');
                                            }
                                        })
                                        .catch(err => {
                                            console.error(err);
                                            Swal.fire('Error', 'No se pudo guardar el comentario.', 'error');
                                        });
                                }

function guardarhtpedagogicas(id_funcionario, id_colegio, ano) {
                                      Swal.fire({
                                          title: '¿Guardar horas técnico-pedagógicas?',
                                          icon: 'question',
                                          showCancelButton: true,
                                          confirmButtonText: 'Sí, guardar',
                                          cancelButtonText: 'Cancelar',
                                          customClass: {
                                              confirmButton: 'btn btn-success',
                                              cancelButton: 'btn btn-secondary ms-2'
                                          },
                                          buttonsStyling: false
                                      }).then((res) => {
                                          if (!res.isConfirmed) return;

                                          // Helper para leer números (acepta coma o punto)
                                          const num = (id) => {
                                              const v = (document.getElementById(id)?.value || '').toString()
                                                  .replace(',', '.');
                                              const n = parseFloat(v);
                                              return isNaN(n) ? 0 : n;
                                          };

                                          const coordinacion = num('htp_cordinacion');
                                          const jefe_departamento = num('htp_jefeDepartamento');
                                          const encargado_utp = num('htp_encargadoutp');
                                          const otras_horas = num('htp_otrasHoras');
                                          const comentario = num('comentarioPedagogicas');

                                          const total = coordinacion + jefe_departamento + encargado_utp +
                                              otras_horas;

                                          // reflejar total en pantalla por si aún no se actualizó
                                          const out = document.getElementById('htp_total');
                                          if (out) out.value = total.toFixed(2);

                                          // descripción (hidden que llenas desde el offcanvas)
                                          const descripcion_otras = document.getElementById(
                                              'comentarioPedagogicas')?.value || '';

                                          const fd = new FormData();
                                          fd.append('id_funcionario', id_funcionario);
                                          fd.append('id_colegio', id_colegio);
                                          fd.append('ano', ano);

                                          // Campos que tu PHP/tabla esperan
                                          fd.append('coordinacion', coordinacion);
                                          fd.append('jefe_departamento', jefe_departamento);
                                          fd.append('encargado_utp', encargado_utp);
                                          fd.append('otras_horas', otras_horas);
                                          fd.append('total', total);
                                          fd.append('comentario', descripcion_otras);

                                          fetch('../personal/guardarHorasTecnicasPedagogicas.php', {
                                                  method: 'POST',
                                                  body: fd
                                              })
                                              .then(r => r.text())
                                              .then(txt => {
                                                  if (txt.trim().toUpperCase() === 'OK') {
                                                      Swal.fire({
                                                          icon: 'success',
                                                          title: 'Horas técnico-pedagógicas guardadas',
                                                          confirmButtonText: 'OK',
                                                          customClass: {
                                                              confirmButton: 'btn btn-primary'
                                                          },
                                                          buttonsStyling: false
                                                      });
                                                  } else {
                                                      Swal.fire('Error', txt, 'error');
                                                  }
                                              })
                                              .catch(err => {
                                                  console.error(err);
                                                  Swal.fire('Error', 'No se pudo guardar la información.',
                                                      'error');
                                              });
                                      });
                                  }

                                  function suma_tecnicasp() {
                                      const v1 = parseFloat(String((document.getElementById('htp_cordinacion') || {})
                                          .value || '').replace(',', '.')) || 0;
                                      const v2 = parseFloat(String((document.getElementById('htp_jefeDepartamento') || {})
                                          .value || '').replace(',', '.')) || 0;
                                      const v3 = parseFloat(String((document.getElementById('htp_encargadoutp') || {})
                                          .value || '').replace(',', '.')) || 0;
                                      const v4 = parseFloat(String((document.getElementById('htp_otrasHoras') || {})
                                          .value || '').replace(',', '.')) || 0;

                                      const total = v1 + v2 + v3 + v4;
                                      const out = document.getElementById('htp_total');
                                      if (out) out.value = total.toFixed(2);
                                      recalcularTotalesGlobales(); // <--- añade esto

                                  }

function guardarHorasNoDocentes(id_funcionario, id_colegio, ano) {
                                    Swal.fire({
                                        title: '¿Estás seguro?',
                                        text: '¿Deseas guardar las horas no docentes ingresadas?',
                                        icon: 'question',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sí, guardar',
                                        cancelButtonText: 'Cancelar',
                                        customClass: {
                                            confirmButton: 'btn btn-success',
                                            cancelButton: 'btn btn-secondary ms-2'
                                        },
                                        buttonsStyling: false
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            const form = document.getElementById('formNoDocente');
                                            const formData = new FormData(form);

                                            // Agregamos los valores clave al FormData
                                            formData.append('id_funcionario', id_funcionario);
                                            formData.append('id_colegio', id_colegio);
                                            formData.append('ano', ano);

                                            fetch('../personal/guardarotrasNoDocentes.php', {
                                                    method: 'POST',
                                                    body: formData
                                                })
                                                .then(response => response.text())
                                                .then(data => {
                                                    if (data.trim() === "OK") {
                                                        Swal.fire({
                                                            icon: 'success',
                                                            title: 'Información guardada',
                                                            text: 'Las horas no docentes fueron registradas correctamente.',
                                                            confirmButtonText: 'OK',
                                                            customClass: {
                                                                confirmButton: 'btn btn-primary'
                                                            },
                                                            buttonsStyling: false
                                                        });
                                                    } else {
                                                        Swal.fire({
                                                            icon: 'error',
                                                            title: 'Error',
                                                            text: data,
                                                            confirmButtonText: 'OK',
                                                            customClass: {
                                                                confirmButton: 'btn btn-danger'
                                                            },
                                                            buttonsStyling: false
                                                        });
                                                    }
                                                })
                                                .catch(err => {
                                                    console.error('Error en la solicitud:', err);
                                                    Swal.fire({
                                                        icon: 'error',
                                                        title: 'Error de conexión',
                                                        text: 'No se pudo guardar la información.',
                                                        confirmButtonText: 'OK',
                                                        customClass: {
                                                            confirmButton: 'btn btn-danger'
                                                        },
                                                        buttonsStyling: false
                                                    });
                                                });
                                        }
                                    });
                                }


                                function sumarHorasNoDocentesFila(el) {
                                    const tr = el.closest('tr');
                                    if (!tr) return;
                                    let total = 0;
                                    tr.querySelectorAll('.horas-no-docente').forEach(i => {
                                        const v = parseFloat(String(i.value || '').replace(',', '.'));
                                        if (!isNaN(v)) total += v;
                                    });
                                    const out = tr.querySelector('.ht-no-docente');
                                    if (out) out.value = total.toFixed(2); // ⬅️ aquí el cambio
                                    recalcularTotalesGlobales(); // <--- añade esto

                                }
