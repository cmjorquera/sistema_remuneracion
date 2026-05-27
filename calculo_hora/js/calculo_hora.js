(function () {
    var CONFIG = window.CALCULO_HORA_CONFIG || {};
    var DAYS = CONFIG.dias || [];
    var PED_MINUTES = 40;
    var LEGAL_WEEK_MINUTES = 2400;
    var MAX_PED = 54;
    var GLOBAL_VIEW = !!CONFIG.globalView;
    var IS_SUPER_ADMIN = !!CONFIG.isSuperAdmin;
    var selectedCcostoId = parseInt(CONFIG.defaultCcostoId, 10) || 0;
    var activeFilter = String(CONFIG.initialFilter || '');
    var autoOpenAddHandled = false;
    var selectedColegioId = CONFIG.defaultColegioId === null || typeof CONFIG.defaultColegioId === 'undefined'
        ? ''
        : String(CONFIG.defaultColegioId);
    var anoActual = parseInt(CONFIG.anoActual, 10) || (new Date()).getFullYear();
    var currentEdit = {
        idFuncionario: 0,
        idContratoRel: 0,
        colegioId: CONFIG.defaultColegioId,
        ccostoId: parseInt(CONFIG.defaultCcostoId, 10) || 2811,
        run: '',
        nombres: '',
        apellidoPaterno: '',
        apellidoMaterno: '',
        cargoId: 0,
        cargoNombre: '',
        colegioNombre: '',
        observacion: '',
        nacionalidadId: 0,
        sexoId: 0,
        estado: 'sin_horario',
        anoCargado: anoActual,
        anoActual: anoActual,
        ultimoAnoHistorico: 0
    };
    var employees = [];
    var sortState = { key: 'numero', direction: 'asc' };
    var tableState = { page: 1, pageSize: 20 };

    function byId(id) {
        return document.getElementById(id);
    }

    function getEditorOffcanvas() {
        var panel = byId('offcanvasHorarioFuncionario');
        if (panel && panel.getAttribute('data-editor-inline') === '1') return null;
        if (!panel || typeof bootstrap === 'undefined' || !bootstrap.Offcanvas) return null;
        return bootstrap.Offcanvas.getOrCreateInstance(panel);
    }

    function openEditorOffcanvas() {
        var instance = getEditorOffcanvas();
        if (instance) instance.show();
    }

    function closeEditorOffcanvas() {
        var instance = getEditorOffcanvas();
        if (instance) instance.hide();
    }

    function swalBaseOptions(options) {
        var base = {
            heightAuto: false,
            buttonsStyling: false,
            customClass: {
                popup: 'modal-nice',
                title: 'modal-nice-title',
                htmlContainer: 'modal-nice-body',
                actions: 'modal-nice-actions',
                confirmButton: 'btn-cc btn-ok',
                cancelButton: 'btn-cc btn-cancel'
            }
        };
        var merged = Object.assign({}, base, options || {});
        var custom = Object.assign({}, base.customClass, (options && options.customClass) || {});
        merged.customClass = custom;
        return merged;
    }

    function firstByIds(ids) {
        for (var i = 0; i < ids.length; i++) {
            var found = byId(ids[i]);
            if (found) return found;
        }
        return null;
    }

    function pad2(value) {
        return String(Math.max(0, parseInt(value || 0, 10) || 0)).padStart(2, '0');
    }

    function normalizeText(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function minutesToHHMM(total) {
        total = Math.max(0, Math.round(Number(total) || 0));
        return pad2(Math.floor(total / 60)) + ':' + pad2(total % 60);
    }

    function formatMinutesValue(total) {
        return minutesToHHMM(parseInt(total, 10) || 0);
    }

    function hhmmToMinutes(value) {
        var parts = String(value || '00:00').split(':');
        if (parts.length < 2) return 0;
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function pedagogicToMinutes(value) {
        return Math.round((parseFloat(String(value).replace(',', '.')) || 0) * PED_MINUTES);
    }

    function minutesToPedagogic(value) {
        return ((Number(value) || 0) / PED_MINUTES);
    }

    function formatPedagogic(value) {
        var rounded = Math.round((Number(value) || 0) * 10) / 10;
        return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(1);
    }

    function normalizeRunValue(value) {
        var raw = String(value || '').toUpperCase().replace(/[^0-9K]/g, '');
        if (raw.length <= 1) return raw;
        var body = raw.slice(0, -1);
        var dv = raw.slice(-1);
        body = body.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return body + '-' + dv;
    }

    function isDocenteMode() {
        return parseInt(currentEdit.ccostoId, 10) === 2811;
    }

    function getSelectedCcostoName() {
        var ccostoSelect = byId('empCcosto');
        if (!ccostoSelect) return 'Funcionarios';
        var option = ccostoSelect.options[ccostoSelect.selectedIndex];
        return option ? String(option.text || '').trim() : 'Funcionarios';
    }

    function updateEmployeeSectionHeading() {
        var title = byId('employeeSectionTitle');
        if (!title) return;
        title.textContent = parseInt(selectedCcostoId, 10) > 0
            ? 'Funcionarios ' + getSelectedCcostoName().toLowerCase()
            : 'Funcionarios';
    }

    function horarioEstadoBadge(row) {
        if (row.estado_horario === 'actual') {
            return '<span class="ch-state-badge ch-state-badge--actual">Horario actual</span>';
        }
        if (row.estado_horario === 'historico') {
            return '<span class="ch-state-badge ch-state-badge--historic">Horario ' + escapeHtml(String(row.ultimo_ano_historico || '')) + '</span>';
        }
        return '<span class="ch-state-badge ch-state-badge--none">Sin horario</span>';
    }

    function horarioActionButton(row) {
        var tooltip = 'Ver horario';
        var icon = 'bi-calendar-check';
        var tieneHorario = row.estado_horario === 'sin_horario' ? 0 : 1;
        if (row.estado_horario === 'historico') {
            tooltip = 'Usar horario histórico';
            icon = 'bi-calendar-event';
        } else if (row.estado_horario === 'sin_horario') {
            tooltip = 'Agregar horario';
            icon = 'bi-calendar-plus';
        }

        return '<button type="button" class="btn btn-sm btn-outline-primary rounded-circle ch-row-action-icon btn-horario"'
            + ' data-action="schedule"'
            + ' data-id-funcionario="' + row.id_funcionario + '"'
            + ' data-id-colegio="' + row.id_colegio + '"'
            + ' data-tiene-horario="' + tieneHorario + '"'
            + ' data-nombre="' + escapeHtml(row.nombres || '') + '"'
            + ' data-apellido="' + escapeHtml([row.apellido_paterno || '', row.apellido_materno || ''].join(' ').trim()) + '"'
            + ' title="' + tooltip + '"'
            + ' aria-label="' + tooltip + '">'
            + '<i class="bi ' + icon + '"></i>'
            + '</button>';
    }

    function horarioDetailButton(row) {
        if (row.estado_horario === 'sin_horario') return '';

        return '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle ch-row-action-icon"'
            + ' data-action="detail"'
            + ' data-id-funcionario="' + row.id_funcionario + '"'
            + ' data-id-colegio="' + row.id_colegio + '"'
            + ' title="Mostrar horario"'
            + ' aria-label="Mostrar horario">'
            + '<i class="bi bi-eye"></i>'
            + '</button>';
    }

    function observationActionButton(row) {
        var observacion = String(row.observacion || '').trim();
        if (!observacion) return '';

        return '<button type="button" class="btn btn-sm btn-outline-secondary rounded-circle ch-row-action-icon"'
            + ' data-action="obs"'
            + ' data-id-funcionario="' + row.id_funcionario + '"'
            + ' data-id-colegio="' + row.id_colegio + '"'
            + ' title="Ver observación"'
            + ' aria-label="Ver observación">'
            + '<i class="bi bi-chat-left-text"></i>'
            + '</button>';
    }

    function toggleSummaryMode() {
        var docenteMode = isDocenteMode();
        var lectivasBlock = byId('summaryLectivasBlock');
        var noLectivasBlock = byId('summaryNoLectivasBlock');
        var pedRow = byId('summaryPedRow');
        var title = byId('summaryMainTitle');
        var pedLabel = byId('summaryPedLabel');
        var croLabel = byId('summaryCroLabel');
        var pedagogicWarning = byId('pedagogicLimitWarning');

        if (lectivasBlock) lectivasBlock.hidden = !docenteMode;
        if (noLectivasBlock) noLectivasBlock.hidden = !docenteMode;
        if (pedRow) pedRow.hidden = !docenteMode;
        if (title) title.textContent = docenteMode ? 'Jornada ordinaria' : 'Jornada ordinaria de trabajo';
        if (pedLabel) pedLabel.textContent = 'Pedagógicas';
        if (croLabel) croLabel.textContent = docenteMode ? 'Cronológicas' : 'Horas';
        if (!docenteMode && pedagogicWarning) {
            pedagogicWarning.hidden = true;
            pedagogicWarning.textContent = '';
        }
    }

    function dayLocked(dayCode) {
        var check = document.querySelector('[data-day-toggle="' + dayCode + '"]');
        return check ? !!check.checked : false;
    }

    function getSelectValue(name) {
        var field = document.querySelector('[name="' + name + '"]');
        return field ? field.value : '00';
    }

    function setSelectValue(name, value) {
        var field = document.querySelector('[name="' + name + '"]');
        if (field) field.value = value;
    }

    function clearDayFields(dayCode) {
        ['man', 'tar'].forEach(function (block) {
            ['ini', 'fin'].forEach(function (point) {
                setSelectValue(dayCode + '_' + block + '_' + point + '_h', '00');
                setSelectValue(dayCode + '_' + block + '_' + point + '_m', '00');
            });
        });
    }

    function dayFieldValue(dayCode, block, point) {
        return getSelectValue(dayCode + '_' + block + '_' + point + '_h') + ':' + getSelectValue(dayCode + '_' + block + '_' + point + '_m');
    }

    function isZeroHHMM(value) {
        return String(value || '00:00') === '00:00';
    }

    function isCopyDownEnabled() {
        var toggle = byId('copyDownToggle');
        return toggle ? !!toggle.checked : false;
    }

    function copyFieldToNextDays(dayCode, block, point, part) {
        if (!isCopyDownEnabled()) return;

        var dayIndex = DAYS.findIndex(function (day) {
            return day.code === dayCode;
        });
        if (dayIndex < 0) return;

        var fieldName = dayCode + '_' + block + '_' + point + '_' + part;
        var fieldValue = getSelectValue(fieldName);

        for (var i = dayIndex + 1; i < DAYS.length; i++) {
            var nextDay = DAYS[i];
            if (dayLocked(nextDay.code)) continue;
            setSelectValue(nextDay.code + '_' + block + '_' + point + '_' + part, fieldValue);
        }
    }

    function getTimePair(dayCode, block, point) {
        return {
            hour: document.querySelector('[name="' + dayCode + '_' + block + '_' + point + '_h"]'),
            minute: document.querySelector('[name="' + dayCode + '_' + block + '_' + point + '_m"]')
        };
    }

    function setConstraint(pair, minMinutes) {
        if (!pair.hour || !pair.minute) return;

        var normalizedMin = Math.max(0, parseInt(minMinutes, 10) || 0);
        var minHour = Math.floor(normalizedMin / 60);
        var minMinute = normalizedMin % 60;
        var hasConstraint = normalizedMin > 0;
        var selectedHour = parseInt(pair.hour.value, 10) || 0;
        var selectedMinute = parseInt(pair.minute.value, 10) || 0;
        var isEmptySelection = selectedHour === 0 && selectedMinute === 0;

        Array.prototype.forEach.call(pair.hour.options, function (option) {
            var hour = parseInt(option.value, 10) || 0;
            option.disabled = hasConstraint && !isEmptySelection && hour < minHour;
        });

        if (hasConstraint && !isEmptySelection && selectedHour < minHour) {
            pair.hour.value = pad2(minHour);
            selectedHour = minHour;
        }

        Array.prototype.forEach.call(pair.minute.options, function (option) {
            var minute = parseInt(option.value, 10) || 0;
            option.disabled = hasConstraint && !isEmptySelection && selectedHour === minHour && minute < minMinute;
        });

        if (hasConstraint && !isEmptySelection && selectedHour === minHour && selectedMinute < minMinute) {
            pair.minute.value = pad2(minMinute);
        }
    }

    function applyTimeConstraints() {
        DAYS.forEach(function (day) {
            var manIni = dayFieldValue(day.code, 'man', 'ini');
            var manFin = dayFieldValue(day.code, 'man', 'fin');
            var tarIni = dayFieldValue(day.code, 'tar', 'ini');

            var manFinPair = getTimePair(day.code, 'man', 'fin');
            var tarIniPair = getTimePair(day.code, 'tar', 'ini');
            var tarFinPair = getTimePair(day.code, 'tar', 'fin');

            setConstraint(manFinPair, isZeroHHMM(manIni) ? 0 : hhmmToMinutes(manIni));
            setConstraint(tarIniPair, isZeroHHMM(manFin) ? 0 : hhmmToMinutes(manFin));
            setConstraint(tarFinPair, isZeroHHMM(tarIni) ? 0 : hhmmToMinutes(tarIni));
        });
    }

    function blockMinutes(dayCode, block) {
        if (dayLocked(dayCode)) return 0;
        var iniH = getSelectValue(dayCode + '_' + block + '_ini_h');
        var iniM = getSelectValue(dayCode + '_' + block + '_ini_m');
        var finH = getSelectValue(dayCode + '_' + block + '_fin_h');
        var finM = getSelectValue(dayCode + '_' + block + '_fin_m');
        if (iniH === '00' && iniM === '00') return 0;
        if (finH === '00' && finM === '00') return 0;
        var start = (parseInt(iniH, 10) || 0) * 60 + (parseInt(iniM, 10) || 0);
        var end = (parseInt(finH, 10) || 0) * 60 + (parseInt(finM, 10) || 0);
        if (start === end) return 0;
        return Math.max(0, end - start);
    }

    function clearWarnings() {
        DAYS.forEach(function (day) {
            var row = document.querySelector('[data-day-warning-row="' + day.code + '"]');
            var box = byId('warn_' + day.code);
            if (row) row.hidden = true;
            if (box) box.textContent = '';
        });
    }

    function getWeeklyMinutes() {
        var weeklyMinutes = 0;
        DAYS.forEach(function (day) {
            weeklyMinutes += blockMinutes(day.code, 'man') + blockMinutes(day.code, 'tar');
        });
        return weeklyMinutes;
    }

    function hasActiveSchedule() {
        return getWeeklyMinutes() > 0;
    }

    function updateDayState() {
        DAYS.forEach(function (day) {
            var row = document.querySelector('[data-day-row="' + day.code + '"]');
            var locked = dayLocked(day.code);
            if (!row) return;
            if (locked) {
                clearDayFields(day.code);
            }
            row.classList.toggle('is-locked', locked);
            row.querySelectorAll('select').forEach(function (select) {
                select.disabled = locked;
            });
            var warningRow = document.querySelector('[data-day-warning-row="' + day.code + '"]');
            var warningBox = byId('warn_' + day.code);
            if (locked) {
                if (warningRow) warningRow.hidden = true;
                if (warningBox) warningBox.textContent = '';
            }
        });
    }

    function updateDayWarnings() {
        clearWarnings();
        var warnings = [];
        DAYS.forEach(function (day) {
            if (dayLocked(day.code)) return;
            var dayMessages = [];
            var manFin = dayFieldValue(day.code, 'man', 'fin');
            var tarIni = dayFieldValue(day.code, 'tar', 'ini');
            ['man', 'tar'].forEach(function (block) {
                var ini = dayFieldValue(day.code, block, 'ini');
                var fin = dayFieldValue(day.code, block, 'fin');
                var blockName = block === 'man' ? 'mañana' : 'tarde';
                if (!isZeroHHMM(ini) && isZeroHHMM(fin)) {
                    dayMessages.push('Falta el término en ' + blockName + '.');
                }
                if (isZeroHHMM(ini) && !isZeroHHMM(fin)) {
                    dayMessages.push('Falta el inicio en ' + blockName + '.');
                }
                if (!isZeroHHMM(ini) && !isZeroHHMM(fin) && ini === fin) {
                    dayMessages.push('Inicio y término son iguales en ' + blockName + '.');
                }
                if (!isZeroHHMM(ini) && !isZeroHHMM(fin) && hhmmToMinutes(fin) < hhmmToMinutes(ini)) {
                    dayMessages.push('El término no puede ser menor al inicio en ' + blockName + '.');
                }
            });
            if (!isZeroHHMM(manFin) && !isZeroHHMM(tarIni) && hhmmToMinutes(tarIni) < hhmmToMinutes(manFin)) {
                dayMessages.push('La tarde no puede comenzar antes del cierre de la mañana.');
            }

            if (dayMessages.length) {
                var row = document.querySelector('[data-day-warning-row="' + day.code + '"]');
                var box = byId('warn_' + day.code);
                if (row) row.hidden = false;
                if (box) box.textContent = dayMessages.join(' ');
                warnings.push(day.label + ': ' + dayMessages.join(' '));
            }
        });

    }

    function updateScheduleSummary() {
        var weeklyMinutes = 0;
        DAYS.forEach(function (day) {
            var total = blockMinutes(day.code, 'man') + blockMinutes(day.code, 'tar');
            weeklyMinutes += total;
            var label = byId('hours_' + day.code);
            if (label) label.textContent = total > 0 ? minutesToHHMM(total) : '00:00';
        });

        byId('sumJornadaCro').textContent = minutesToHHMM(weeklyMinutes);

        var weeklyLawWarning = byId('weeklyLawWarning');
        weeklyLawWarning.classList.remove('ch-alert--ok', 'ch-alert--warn');
        if (weeklyMinutes > 0 && weeklyMinutes === LEGAL_WEEK_MINUTES) {
            weeklyLawWarning.hidden = false;
            weeklyLawWarning.classList.add('ch-alert--ok');
            weeklyLawWarning.textContent = 'Cumple con las 40 horas legales (Ley 21.561).';
        } else if (weeklyMinutes > 0) {
            weeklyLawWarning.hidden = false;
            weeklyLawWarning.classList.add('ch-alert--warn');
            weeklyLawWarning.textContent = weeklyMinutes < LEGAL_WEEK_MINUTES
                ? 'Está bajo las 40 horas legales (Ley 21.561).'
                : 'Supera las 40 horas legales (Ley 21.561).';
        } else {
            weeklyLawWarning.hidden = true;
            weeklyLawWarning.textContent = '';
        }
    }

    function validatePedagogicInputs() {
        if (!isDocenteMode()) {
            var hiddenWarning = byId('pedagogicLimitWarning');
            if (hiddenWarning) {
                hiddenWarning.hidden = true;
                hiddenWarning.textContent = '';
            }
            return;
        }
        var lectivasInput = byId('sumLectivasPed');
        var noLectivasInput = byId('sumNoLectivasPed');
        var lectivas = parseFloat(String(lectivasInput.value || '0').replace(',', '.')) || 0;
        var noLectivas = parseFloat(String(noLectivasInput.value || '0').replace(',', '.')) || 0;
        var total = lectivas + noLectivas;
        var invalid = lectivas > MAX_PED || noLectivas > MAX_PED || total > MAX_PED;
        lectivasInput.classList.toggle('is-invalid', invalid || lectivas > MAX_PED);
        noLectivasInput.classList.toggle('is-invalid', invalid || noLectivas > MAX_PED);

        var warning = byId('pedagogicLimitWarning');
        if (invalid) {
            warning.hidden = false;
            warning.textContent = 'Las horas pedagógicas no pueden superar 54 en total ni individualmente.';
        } else {
            warning.hidden = true;
            warning.textContent = '';
        }
    }

    function updatePedagogicSummary() {
        var lectivasInput = byId('sumLectivasPed');
        var noLectivasInput = byId('sumNoLectivasPed');
        var lectivasPed = parseFloat(String(lectivasInput.value || '0').replace(',', '.')) || 0;
        var noLectivasPed = parseFloat(String(noLectivasInput.value || '0').replace(',', '.')) || 0;

        if (!isDocenteMode()) {
            lectivasInput.value = '0';
            noLectivasInput.value = '0';
            byId('sumJornadaPed').textContent = '0';
            byId('sumLectivasCro').value = '00:00';
            byId('sumNoLectivasCro').value = '00:00';
            validatePedagogicInputs();
            return;
        }

        if (lectivasPed < 0) lectivasPed = 0;
        if (noLectivasPed < 0) noLectivasPed = 0;
        if (lectivasPed > MAX_PED) lectivasPed = MAX_PED;
        if (noLectivasPed > MAX_PED) noLectivasPed = MAX_PED;
        if (lectivasPed + noLectivasPed > MAX_PED) {
            var maxNoLectivas = Math.max(0, MAX_PED - lectivasPed);
            noLectivasPed = maxNoLectivas;
        }

        lectivasInput.value = formatPedagogic(lectivasPed);
        noLectivasInput.value = formatPedagogic(noLectivasPed);
        byId('sumJornadaPed').textContent = formatPedagogic(lectivasPed + noLectivasPed);
        byId('sumLectivasCro').value = minutesToHHMM(pedagogicToMinutes(lectivasPed));
        byId('sumNoLectivasCro').value = minutesToHHMM(pedagogicToMinutes(noLectivasPed));
        validatePedagogicInputs();
    }

    function refreshAll() {
        applyTimeConstraints();
        updateDayState();
        updateDayWarnings();
        updateScheduleSummary();
        updatePedagogicSummary();
    }

    function updateSelectedEmployeeCard() {
        var card = byId('selectedEmployeeCard');
        var nameNode = byId('selectedEmployeeName');
        var metaNode = byId('selectedEmployeeMeta');
        var extraNode = byId('selectedEmployeeExtra');
        if (!card || !nameNode || !metaNode) return;

        var fullName = employeeName({
            nombres: currentEdit.nombres || '',
            apellido_paterno: currentEdit.apellidoPaterno || '',
            apellido_materno: currentEdit.apellidoMaterno || ''
        });
        var run = String(currentEdit.run || '').trim();
        var meta = [];
        var extra = [];

        if (run) meta.push('RUN: ' + run);
        if (currentEdit.colegioNombre) meta.push(currentEdit.colegioNombre);
        if (currentEdit.cargoNombre) extra.push('Cargo: ' + currentEdit.cargoNombre);
        extra.push('Año cargado: ' + (currentEdit.anoCargado || anoActual));
        extra.push('Estado: ' + (
            currentEdit.estado === 'actual'
                ? 'Horario actual'
                : (currentEdit.estado === 'historico'
                    ? 'Horario ' + (currentEdit.anoCargado || '')
                    : 'Sin horario')
        ));

        if (!fullName && !run) {
            card.hidden = true;
            nameNode.textContent = 'Sin selección';
            metaNode.textContent = '';
            if (extraNode) extraNode.textContent = '';
            return;
        }

        card.hidden = false;
        nameNode.textContent = fullName || run;
        metaNode.textContent = meta.join(' | ');
        if (extraNode) {
            extraNode.innerHTML = extra.map(function (item) {
                return '<span>' + escapeHtml(item) + '</span>';
            }).join('');
        }
    }

    function updateHistoricalAlert() {
        var box = byId('historicalScheduleAlert');
        var text = byId('historicalScheduleAlertText');
        var copyBtn = byId('btnCopyHistoricalSchedule');
        var viewBtn = byId('btnViewHistoricalOnly');
        if (!box || !text || !copyBtn || !viewBtn) return;

        if (currentEdit.estado !== 'historico' || !(parseInt(currentEdit.anoCargado, 10) > 0) || parseInt(currentEdit.anoCargado, 10) === anoActual) {
            box.hidden = true;
            text.textContent = '';
            copyBtn.hidden = true;
            viewBtn.hidden = true;
            return;
        }

        box.hidden = false;
        text.textContent = 'Este funcionario tiene horario registrado en el año ' + currentEdit.anoCargado + '. ¿Deseas mantener este horario para el año ' + anoActual + '?';
        copyBtn.hidden = false;
        copyBtn.textContent = 'Usar para ' + anoActual;
        viewBtn.hidden = false;
    }

    function resetForm() {
        currentEdit = {
            idFuncionario: 0,
            idContratoRel: 0,
            colegioId: CONFIG.defaultColegioId,
            ccostoId: parseInt(selectedCcostoId, 10) || 2811,
            run: '',
            nombres: '',
            apellidoPaterno: '',
            apellidoMaterno: '',
            cargoId: 0,
            cargoNombre: '',
            colegioNombre: '',
            observacion: '',
            nacionalidadId: 0,
            sexoId: 0,
            estado: 'sin_horario',
            anoCargado: anoActual,
            anoActual: anoActual,
            ultimoAnoHistorico: 0
        };
        window.empleadoSeleccionadoPrefill = null;
        byId('btnGuardar').textContent = 'Agregar';
        DAYS.forEach(function (day) {
            var toggle = document.querySelector('[data-day-toggle="' + day.code + '"]');
            if (toggle) toggle.checked = false;
            ['man', 'tar'].forEach(function (block) {
                ['ini', 'fin'].forEach(function (point) {
                    setSelectValue(day.code + '_' + block + '_' + point + '_h', '00');
                    setSelectValue(day.code + '_' + block + '_' + point + '_m', '00');
                });
            });
        });
        byId('sumLectivasPed').value = '0';
        byId('sumNoLectivasPed').value = '0';
        byId('sumColacionSelect').value = '';
        byId('btnGuardar').textContent = 'Agregar';
        byId('btnGuardar').disabled = false;
        updateSelectedEmployeeCard();
        updateHistoricalAlert();
        toggleSummaryMode();
        refreshAll();
    }

    function employeeName(row) {
        return [row.nombres || '', row.apellido_paterno || '', row.apellido_materno || ''].join(' ').trim();
    }

    function employeeToSearchText(row) {
        return normalizeText([
            row.run,
            row.nombres || '',
            row.apellido_paterno || '',
            row.apellido_materno || '',
            row.nom_cargo || '',
            row.nom_ccosto || '',
            row.nom_colegio || '',
            row.estado_horario || '',
            row.ano_actual || '',
            minutesToHHMM(row.horas_semanales_cron || 0),
            (row.min_colacion_diaria || 0) + ' min',
            minutesToHHMM(row.horas_no_lectivas_min || 0),
            minutesToHHMM(row.horas_lectivas_min || 0)
        ].join(' '));
    }

    function compareRows(a, b, type, key) {
        var left;
        var right;
        if (key === 'numero') {
            left = a.__index;
            right = b.__index;
        } else {
            left = a[key];
            right = b[key];
        }
        if (type === 'time') return hhmmToMinutes(String(left || '00:00')) - hhmmToMinutes(String(right || '00:00'));
        if (type === 'minutes') return (parseInt(left, 10) || 0) - (parseInt(right, 10) || 0);
        if (type === 'number') return (parseFloat(left) || 0) - (parseFloat(right) || 0);
        return String(left || '').localeCompare(String(right || ''), 'es', { sensitivity: 'base' });
    }

    function copyText(value) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(String(value || ''));
        }
        return Promise.reject(new Error('Clipboard no disponible'));
    }

    function renderTable() {
        var tbody = byId('employeeTableBody');
        var rows = getFilteredSortedRows();
        var pageSize = Math.max(1, parseInt(tableState.pageSize, 10) || 20);
        var totalRows = rows.length;
        var totalPages = Math.max(1, Math.ceil(totalRows / pageSize));

        if (tableState.page > totalPages) {
            tableState.page = totalPages;
        }
        if (tableState.page < 1) {
            tableState.page = 1;
        }

        renderTableStatus(totalRows, totalPages);
        renderPagination(totalRows, totalPages);

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="' + (GLOBAL_VIEW ? '16' : '15') + '" class="ch-empty-table">No hay registros para mostrar.</td></tr>';
            return;
        }

        var start = (tableState.page - 1) * pageSize;
        var pageRows = rows.slice(start, start + pageSize);

        tbody.innerHTML = pageRows.map(function (row, index) {
            var rowNumber = start + index + 1;
            var esDocente = parseInt(row.id_ccosto, 10) === 2811;
            var jornada = minutesToHHMM(row.horas_semanales_cron || 0);
            var lectivas = esDocente ? minutesToHHMM(row.horas_lectivas_min || 0) : '—';
            var noLectivas = esDocente ? minutesToHHMM(row.horas_no_lectivas_min || 0) : '—';
            var colacion = (parseInt(row.min_colacion_diaria, 10) || 0) + ' min';
            var cargo = row.nom_cargo || 'Sin cargo';
            var ccosto = row.nom_ccosto || 'Sin centro de costo';
            var anoFila = parseInt(row.ano_actual, 10) || anoActual;
            var colegioCell = GLOBAL_VIEW ? '<td>' + colegioWithAvatar(row) + '</td>' : '';
            return '' +
                '<tr data-row-id="' + row.id_funcionario + '" data-id-funcionario="' + row.id_funcionario + '" data-id-colegio="' + row.id_colegio + '" data-tiene-horario="' + (row.estado_horario === 'sin_horario' ? 0 : 1) + '" data-ano="' + anoFila + '" data-run="' + escapeHtml(row.run || '') + '">' +
                    '<td>' + rowNumber + '</td>' +
                    '<td>' + funcionarioAvatarCell(row) + '</td>' +
                    '<td>' + cellWithCopy(row.run) + '</td>' +
                    '<td>' + plainCell(row.nombres || '') + '</td>' +
                    '<td>' + plainCell(row.apellido_paterno || '') + '</td>' +
                    '<td>' + plainCell(row.apellido_materno || '') + '</td>' +
                    '<td>' + plainCell(cargo) + '</td>' +
                    '<td>' + plainCell(ccosto) + '</td>' +
                    colegioCell +
                    '<td>' + plainCell(String(anoFila)) + '</td>' +
                    '<td>' + cellWithCopy(jornada) + '</td>' +
                    '<td>' + cellWithCopy(colacion) + '</td>' +
                    '<td>' + cellWithCopy(noLectivas) + '</td>' +
                    '<td>' + cellWithCopy(lectivas) + '</td>' +
                    '<td>' + horarioEstadoBadge(row) + '</td>' +
                    '<td><div class="ch-row-actions">' + horarioActionButton(row) + horarioDetailButton(row) + observationActionButton(row) + '</div></td>' +
                '</tr>';
        }).join('');
    }

    function getFilteredSortedRows() {
        var searchInput = firstByIds(['employeeSearch', 'empSearch']);
        var search = normalizeText(searchInput ? searchInput.value || '' : '');
        var rows = employees.slice().filter(function (row) {
            return !search || employeeToSearchText(row).indexOf(search) !== -1;
        });

        rows.sort(function (a, b) {
            var cmp = compareRows(a, b, sortState.type || 'number', sortState.key);
            return sortState.direction === 'asc' ? cmp : -cmp;
        });

        return rows;
    }

    function cellWithCopy(value) {
        var raw = String(value || '');
        var safe = escapeHtml(raw);
        return '<span class="ch-cell-main"><span>' + safe + '</span><button type="button" class="ch-copy-btn" data-copy="' + safe.replace(/"/g, '&quot;') + '"><i class="bi bi-clipboard"></i></button></span>';
    }

    function plainCell(value) {
        return '<span class="ch-cell-plain">' + escapeHtml(String(value || '')) + '</span>';
    }

    function colegioWithAvatar(row) {
        var name = String(row.nom_colegio || 'Sin colegio');
        var idColegio = parseInt(row.id_colegio, 10) || 0;
        var src = '../imagen/escudo/' + idColegio + '.png';
        var fallbackJpg = '../imagen/escudo/' + idColegio + '.jpg';
        return ''
            + '<span class="ch-college-badge">'
            +   '<span class="ch-college-avatar">'
            +       '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(name) + '" '
            +       'data-fallback-jpg="' + escapeHtml(fallbackJpg) + '" '
            +       'data-fallback-default="imagen/escudo/seduc.jpg" '
            +       'loading="lazy">'
            +   '</span>'
            +   '<span class="ch-college-name">' + escapeHtml(name) + '</span>'
            + '</span>';
    }

    function funcionarioAvatarCell(row) {
        var url = '../personal/dat_personal.php?id=' + encodeURIComponent(row.id_funcionario || 0)
            + '&id_funcionario=' + encodeURIComponent(row.id_funcionario || 0)
            + '&id_colegio=' + encodeURIComponent(row.id_colegio || 0);
        var initialA = String((row.nombres || '').trim()).charAt(0).toUpperCase();
        var initialB = String((row.apellido_paterno || '').trim()).charAt(0).toUpperCase();
        var initials = (initialA + initialB).trim();
        if (!initials) {
            initials = '<i class="bi bi-person"></i>';
        }
        return ''
            + '<a href="' + escapeHtml(url) + '" class="ch-func-avatar" title="Ver ficha del funcionario" target="_blank" rel="noopener noreferrer">'
            +     '<span class="ch-func-avatar__inner">' + initials + '</span>'
            + '</a>';
    }

    function renderTableStatus(totalRows, totalPages) {
        var node = byId('empTableStatus');
        if (!node) return;
        if (!totalRows) {
            node.textContent = 'Sin resultados para los filtros actuales.';
            return;
        }
        var pageSize = Math.max(1, parseInt(tableState.pageSize, 10) || 20);
        var start = ((tableState.page - 1) * pageSize) + 1;
        var end = Math.min(totalRows, tableState.page * pageSize);
        node.textContent = 'Mostrando ' + start + ' - ' + end + ' de ' + totalRows + ' funcionarios. Página ' + tableState.page + ' de ' + totalPages + '.';
    }

    function renderPagination(totalRows, totalPages) {
        var node = byId('empPagination');
        if (!node) return;
        if (!totalRows) {
            node.innerHTML = '';
            return;
        }

        var pages = [];
        pages.push(pageButton('prev', '&laquo;', tableState.page <= 1, null));
        for (var page = 1; page <= totalPages; page++) {
            if (page === 1 || page === totalPages || Math.abs(page - tableState.page) <= 1) {
                pages.push(pageButton('page', String(page), false, page, page === tableState.page));
            } else if (page === 2 && tableState.page > 4) {
                pages.push('<span class="ch-page-dots">...</span>');
            } else if (page === totalPages - 1 && tableState.page < totalPages - 3) {
                pages.push('<span class="ch-page-dots">...</span>');
            }
        }
        pages.push(pageButton('next', '&raquo;', tableState.page >= totalPages, null));
        node.innerHTML = pages.join('');
    }

    function pageButton(kind, label, disabled, page, active) {
        return '<button type="button" class="ch-page-btn'
            + (active ? ' is-active' : '')
            + '" data-page-kind="' + kind + '"'
            + (page ? ' data-page="' + page + '"' : '')
            + (disabled ? ' disabled' : '')
            + '>' + label + '</button>';
    }

    function handleEscudoFallback(img) {
        if (!img) return;
        var triedJpg = img.getAttribute('data-tried-jpg') === '1';
        var fallbackJpg = img.getAttribute('data-fallback-jpg') || '';
        var fallbackDefault = img.getAttribute('data-fallback-default') || 'imagen/escudo/seduc.jpg';
        if (!triedJpg && fallbackJpg) {
            img.setAttribute('data-tried-jpg', '1');
            img.src = fallbackJpg;
            return;
        }
        img.src = fallbackDefault;
    }

    function collectHorario() {
        var horario = {};
        DAYS.forEach(function (day) {
            horario[day.code] = {
                man_ini: dayFieldValue(day.code, 'man', 'ini'),
                man_fin: dayFieldValue(day.code, 'man', 'fin'),
                tar_ini: dayFieldValue(day.code, 'tar', 'ini'),
                tar_fin: dayFieldValue(day.code, 'tar', 'fin'),
                locked: dayLocked(day.code)
            };
        });
        return horario;
    }

    function buildPayload() {
        var payload = {
            id_funcionario: currentEdit.idFuncionario,
            id_contrato_rel: currentEdit.idContratoRel,
            id_colegio: currentEdit.colegioId || CONFIG.defaultColegioId,
            id_ccosto: currentEdit.ccostoId || parseInt(selectedCcostoId, 10) || 0,
            id_cargo: currentEdit.cargoId || 0,
            ano: anoActual,
            id_colacion_sel: byId('sumColacionSelect').value,
            lectivas_cro: byId('sumLectivasCro').value,
            no_lectivas_cro: byId('sumNoLectivasCro').value,
            jornada_cro: byId('sumJornadaCro').textContent,
            horario: collectHorario()
        };
        payload.observacion = currentEdit.observacion || '';
        if (!(parseInt(currentEdit.idFuncionario, 10) > 0)) {
            payload.funcionario = {
                run: currentEdit.run || '',
                nombre: currentEdit.nombres || '',
                ape_paterno: currentEdit.apellidoPaterno || '',
                ape_materno: currentEdit.apellidoMaterno || '',
                id_cargo: currentEdit.cargoId || 0,
                id_ccosto: currentEdit.ccostoId || parseInt(selectedCcostoId, 10) || 0,
                id_nacionalidad: currentEdit.nacionalidadId || 0,
                id_sexo: currentEdit.sexoId || 0
            };
        }
        return payload;
    }

    function getFormValidationMessage() {
        if (!byId('pedagogicLimitWarning').hidden) {
            return byId('pedagogicLimitWarning').textContent || 'Revisa el límite de horas pedagógicas.';
        }
        if (document.querySelector('.ch-day-warning-row:not([hidden])')) {
            return 'Revisa las inconsistencias horarias antes de guardar.';
        }
        if (!hasActiveSchedule()) {
            return 'Debes ingresar al menos un tramo horario válido antes de guardar.';
        }
        if (!(parseInt(currentEdit.idFuncionario, 10) > 0) && !(parseInt(selectedCcostoId, 10) > 0)) {
            return 'Para registrar un funcionario nuevo debes seleccionar un centro de costo.';
        }
        if (!byId('sumColacionSelect').value) {
            return 'Debes seleccionar la colación diaria del funcionamiento.';
        }
        return '';
    }

    function promptFuncionarioData(callback) {
        var colegioValue = currentEdit.colegioId || selectedColegioId || CONFIG.defaultColegioId || '';
        var colegioOptions = ['<option value="">Selecciona...</option>'].concat((CONFIG.colegios || []).map(function (row) {
            var id = parseInt(row.id_colegio, 10) || 0;
            var selected = String(colegioValue) === String(id) ? ' selected' : '';
            return '<option value="' + id + '"' + selected + '>' + escapeHtml(row.nom_colegio || '') + '</option>';
        })).join('');
        var cargoOptions = ['<option value="0">Sin cargo</option>'].concat((CONFIG.cargos || []).map(function (row) {
            var id = parseInt(row.id_cargo, 10) || 0;
            return '<option value="' + id + '">' + escapeHtml(row.nom_cargo || '') + '</option>';
        })).join('');
        var nacionalidadOptions = ['<option value="0">Selecciona...</option>'].concat((CONFIG.nacionalidades || []).map(function (row) {
            var id = parseInt(row.id_nacionalidad, 10) || 0;
            var selected = currentEdit.nacionalidadId && parseInt(currentEdit.nacionalidadId, 10) === id ? ' selected' : '';
            return '<option value="' + id + '"' + selected + '>' + escapeHtml(row.nom_nacionalidad || '') + '</option>';
        })).join('');
        var sexoOptions = ['<option value="0">Selecciona...</option>'].concat((CONFIG.sexos || []).map(function (row) {
            var id = parseInt(row.id_sexo, 10) || 0;
            var selected = currentEdit.sexoId && parseInt(currentEdit.sexoId, 10) === id ? ' selected' : '';
            return '<option value="' + id + '"' + selected + '>' + escapeHtml(row.nom_sexo || '') + '</option>';
        })).join('');

        Swal.fire(swalBaseOptions({
            title: 'Registrar funcionario',
            width: 860,
            html: ''
                + '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;text-align:left">'
                +   '<label style="display:grid;gap:6px"><span>RUN</span><input id="sw_run" class="swal2-input" placeholder="12.345.678-9" value="' + escapeHtml(currentEdit.run || '') + '" style="margin:0"></label>'
                +   '<label style="display:grid;gap:6px"><span>Nombre</span><input id="sw_nombre" class="swal2-input" placeholder="Nombre" value="' + escapeHtml(currentEdit.nombres || '') + '" style="margin:0"></label>'
                +   '<label style="display:grid;gap:6px"><span>Apellido paterno</span><input id="sw_ap_pat" class="swal2-input" placeholder="Apellido paterno" value="' + escapeHtml(currentEdit.apellidoPaterno || '') + '" style="margin:0"></label>'
                +   '<label style="display:grid;gap:6px"><span>Apellido materno</span><input id="sw_ap_mat" class="swal2-input" placeholder="Apellido materno" value="' + escapeHtml(currentEdit.apellidoMaterno || '') + '" style="margin:0"></label>'
                +   '<label style="display:grid;gap:6px"><span>Nacionalidad</span><select id="sw_nacionalidad" class="swal2-input" style="margin:0">' + nacionalidadOptions + '</select></label>'
                +   '<label style="display:grid;gap:6px"><span>Sexo</span><select id="sw_sexo" class="swal2-input" style="margin:0">' + sexoOptions + '</select></label>'
                +   '<label style="display:grid;gap:6px"><span>Colegio</span><select id="sw_colegio" class="swal2-input" style="margin:0"' + (IS_SUPER_ADMIN ? '' : ' disabled') + '>' + colegioOptions + '</select></label>'
                +   '<label style="display:grid;gap:6px"><span>Cargo</span><select id="sw_cargo" class="swal2-input" style="margin:0">' + cargoOptions + '</select></label>'
                +   '<label style="display:grid;gap:6px;grid-column:1 / -1"><span>Observación</span><textarea id="sw_observacion" class="swal2-textarea" placeholder="Comentario del horario" style="margin:0;min-height:110px">' + escapeHtml(currentEdit.observacion || '') + '</textarea></label>'
                +   '<div id="sw_run_msg" style="grid-column:1 / -1;display:none;border:1px solid #c7d7ea;background:#f7fbff;color:#163a63;padding:10px 12px;border-radius:12px;font-size:14px"></div>'
                + '</div>',
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            didOpen: function () {
                var runInput = byId('sw_run');
                var nombreInput = byId('sw_nombre');
                var apePatInput = byId('sw_ap_pat');
                var apeMatInput = byId('sw_ap_mat');
                var nacionalidadInput = byId('sw_nacionalidad');
                var sexoInput = byId('sw_sexo');
                var colegioInput = byId('sw_colegio');
                var runMsg = byId('sw_run_msg');
                var existingFuncionarioId = 0;
                var runTimer = null;

                function setFuncionarioFields(data, lockFields) {
                    if (data) {
                        if (nombreInput) nombreInput.value = data.nombre || '';
                        if (apePatInput) apePatInput.value = data.ape_paterno || '';
                        if (apeMatInput) apeMatInput.value = data.ape_materno || '';
                        if (nacionalidadInput && data.id_nacionalidad) nacionalidadInput.value = String(data.id_nacionalidad);
                        if (sexoInput && data.id_sexo) sexoInput.value = String(data.id_sexo);
                    }
                    [nombreInput, apePatInput, apeMatInput].forEach(function (input) {
                        if (!input) return;
                        input.readOnly = !!lockFields;
                    });
                }

                function setRunMessage(text, type) {
                    if (!runMsg) return;
                    if (!text) {
                        runMsg.style.display = 'none';
                        runMsg.textContent = '';
                        return;
                    }
                    runMsg.style.display = 'block';
                    runMsg.textContent = text;
                    if (type === 'ok') {
                        runMsg.style.borderColor = '#9ad9b0';
                        runMsg.style.background = '#f2fcf5';
                        runMsg.style.color = '#155724';
                    } else if (type === 'warn') {
                        runMsg.style.borderColor = '#f3c56d';
                        runMsg.style.background = '#fff8e8';
                        runMsg.style.color = '#8a5a00';
                    } else {
                        runMsg.style.borderColor = '#c7d7ea';
                        runMsg.style.background = '#f7fbff';
                        runMsg.style.color = '#163a63';
                    }
                }

                function lookupRun() {
                    var run = normalizeRunValue(runInput ? runInput.value : '');
                    if (!run) {
                        existingFuncionarioId = 0;
                        setFuncionarioFields(null, false);
                        setRunMessage('', '');
                        if (runInput) runInput.dataset.funcionarioId = '0';
                        return;
                    }

                    var colegioId = IS_SUPER_ADMIN
                        ? parseInt(colegioInput && colegioInput.value ? colegioInput.value : '0', 10) || 0
                        : (parseInt(CONFIG.defaultColegioId, 10) || 0);

                    fetch('ajax/buscar_funcionario.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'run=' + encodeURIComponent(run)
                            + '&id_colegio=' + encodeURIComponent(colegioId)
                            + '&ano=' + encodeURIComponent((new Date()).getFullYear())
                    })
                    .then(function (response) { return response.json(); })
                    .then(function (json) {
                        if (!runInput || normalizeRunValue(runInput.value) !== run) return;
                        if (!json.ok) {
                            throw new Error(json.msg || 'No fue posible validar el RUN.');
                        }
                        if (json.exists) {
                            existingFuncionarioId = parseInt(json.id_funcionario, 10) || 0;
                            if (runInput) runInput.dataset.funcionarioId = String(existingFuncionarioId);
                            setFuncionarioFields(json, true);
                            setRunMessage(
                                json.tiene_horario
                                    ? 'RUN encontrado. Se asociará al funcionario existente y ya tiene horario registrado en este colegio/año.'
                                    : 'Funcionario existe, pero no tiene horario registrado en este colegio/año.',
                                'ok'
                            );
                        } else {
                            existingFuncionarioId = 0;
                            if (runInput) runInput.dataset.funcionarioId = '0';
                            setFuncionarioFields(null, false);
                            setRunMessage('RUN no encontrado. Se creará un nuevo funcionario con estos datos.', 'warn');
                        }
                    })
                    .catch(function () {
                        existingFuncionarioId = 0;
                        if (runInput) runInput.dataset.funcionarioId = '0';
                        setRunMessage('No se pudo validar el RUN en este momento.', 'warn');
                    });
                }

                if (runInput) {
                    runInput.addEventListener('input', function () {
                        runInput.value = normalizeRunValue(runInput.value);
                        if (runTimer) clearTimeout(runTimer);
                        runTimer = setTimeout(lookupRun, 300);
                    });
                    runInput.dataset.funcionarioId = currentEdit.idFuncionario ? String(currentEdit.idFuncionario) : '0';
                    if (currentEdit.run) {
                        lookupRun();
                    }
                }
                if (colegioInput && IS_SUPER_ADMIN) {
                    colegioInput.addEventListener('change', lookupRun);
                }
            },
            preConfirm: function () {
                var existingId = parseInt((byId('sw_run').dataset.funcionarioId || '0'), 10) || 0;
                var run = normalizeRunValue(byId('sw_run').value || '');
                var nombre = (byId('sw_nombre').value || '').trim();
                var apePat = (byId('sw_ap_pat').value || '').trim();
                var apeMat = (byId('sw_ap_mat').value || '').trim();
                var colegio = IS_SUPER_ADMIN ? (byId('sw_colegio').value || '') : String(CONFIG.defaultColegioId || selectedColegioId || '');
                var cargo = byId('sw_cargo').value || '0';
                var nacionalidad = byId('sw_nacionalidad').value || '0';
                var sexo = byId('sw_sexo').value || '0';
                var observacion = (byId('sw_observacion').value || '').trim();
                if (!run || !nombre || !apePat || !apeMat) {
                    Swal.showValidationMessage('RUN, nombre y apellidos son obligatorios.');
                    return false;
                }
                if (!colegio) {
                    Swal.showValidationMessage('Debes seleccionar un colegio.');
                    return false;
                }
                return {
                    id_funcionario: existingId,
                    run: run,
                    nombre: nombre,
                    ape_paterno: apePat,
                    ape_materno: apeMat,
                    id_colegio: parseInt(colegio, 10) || 0,
                    id_cargo: parseInt(cargo, 10) || 0,
                    id_nacionalidad: parseInt(nacionalidad, 10) || 0,
                    id_sexo: parseInt(sexo, 10) || 0,
                    observacion: observacion
                };
            }
        })).then(function (result) {
            if (!result.isConfirmed) return;
            currentEdit.idFuncionario = parseInt(result.value.id_funcionario, 10) || 0;
            currentEdit.run = result.value.run;
            currentEdit.nombres = result.value.nombre;
            currentEdit.apellidoPaterno = result.value.ape_paterno;
            currentEdit.apellidoMaterno = result.value.ape_materno;
            currentEdit.colegioId = result.value.id_colegio;
            currentEdit.cargoId = result.value.id_cargo;
            currentEdit.nacionalidadId = result.value.id_nacionalidad || 0;
            currentEdit.sexoId = result.value.id_sexo || 0;
            currentEdit.observacion = result.value.observacion || '';
            var colegioFound = (CONFIG.colegios || []).find(function (row) {
                return String(row.id_colegio) === String(result.value.id_colegio);
            });
            currentEdit.colegioNombre = colegioFound ? String(colegioFound.nom_colegio || '') : '';
            updateSelectedEmployeeCard();
            callback();
        });
    }

    function saveCurrent() {
        if (currentEdit.estado === 'historico' && parseInt(currentEdit.anoCargado, 10) !== anoActual) {
            Swal.fire(swalBaseOptions({
                icon: 'info',
                title: 'Horario histórico',
                text: 'Para guardar este horario en ' + anoActual + ' primero debes usar la opción "Usar para ' + anoActual + '".'
            }));
            return;
        }
        validatePedagogicInputs();
        refreshAll();
        var formMessage = getFormValidationMessage();
        if (formMessage) {
            Swal.fire(swalBaseOptions({ icon: 'warning', title: 'Revisa el formulario', text: formMessage }));
            return;
        }
        function doSave() {
            fetch('ajax/guardar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(buildPayload())
        })
            .then(function (response) { return response.json(); })
            .then(function (json) {
                if (!json.ok) {
                    throw new Error(json.msg || 'No fue posible guardar.');
                }
                Swal.fire(swalBaseOptions({ icon: 'success', title: 'Guardado', text: json.msg || 'Registro actualizado.' }));
                fetchEmployees();
                resetForm();
                closeEditorOffcanvas();
            })
            .catch(function (error) {
                Swal.fire(swalBaseOptions({ icon: 'error', title: 'Error', text: error.message || 'No fue posible guardar.' }));
            });
        }

        if (!(parseInt(currentEdit.idFuncionario, 10) > 0)) {
            promptFuncionarioData(doSave);
            return;
        }

        doSave();
    }

    function applyEmployeeToForm(employee, detailRows, resumen) {
        var info = resumen || {};
        currentEdit.idFuncionario = parseInt(employee.id_funcionario, 10) || 0;
        currentEdit.idContratoRel = parseInt(info.id_contrato_rel || employee.id_contrato_rel, 10) || 0;
        currentEdit.colegioId = employee.id_colegio ? parseInt(employee.id_colegio, 10) : CONFIG.defaultColegioId;
        currentEdit.ccostoId = parseInt(info.id_ccosto || employee.id_ccosto, 10) || 0;
        currentEdit.run = employee.run || '';
        currentEdit.nombres = employee.nombres || '';
        currentEdit.apellidoPaterno = employee.apellido_paterno || '';
        currentEdit.apellidoMaterno = employee.apellido_materno || '';
        currentEdit.colegioNombre = info.nom_colegio || employee.nom_colegio || '';
        currentEdit.cargoId = employee.id_cargo ? parseInt(employee.id_cargo, 10) : 0;
        currentEdit.nacionalidadId = employee.id_nacionalidad ? parseInt(employee.id_nacionalidad, 10) : 0;
        currentEdit.sexoId = employee.id_sexo ? parseInt(employee.id_sexo, 10) : 0;
        currentEdit.observacion = info.observacion || employee.observacion || '';

        DAYS.forEach(function (day) {
            var toggle = document.querySelector('[data-day-toggle="' + day.code + '"]');
            if (toggle) toggle.checked = true;
            ['man', 'tar'].forEach(function (block) {
                ['ini', 'fin'].forEach(function (point) {
                    setSelectValue(day.code + '_' + block + '_' + point + '_h', '00');
                    setSelectValue(day.code + '_' + block + '_' + point + '_m', '00');
                });
            });
        });

        (detailRows || []).forEach(function (detail) {
            var code = String(detail.dia_code || '').toLowerCase();
            var toggle = document.querySelector('[data-day-toggle="' + code + '"]');
            if (!toggle) return;
            toggle.checked = false;
            fillTime(code, 'man', 'ini', detail.man_ini);
            fillTime(code, 'man', 'fin', detail.man_fin);
            fillTime(code, 'tar', 'ini', detail.tar_ini);
            fillTime(code, 'tar', 'fin', detail.tar_fin);
        });

        if (parseInt(currentEdit.ccostoId, 10) === 2811) {
            byId('sumLectivasPed').value = formatPedagogic(minutesToPedagogic(info.horas_lectivas || employee.horas_lectivas_min || 0));
            byId('sumNoLectivasPed').value = formatPedagogic(minutesToPedagogic(info.horas_no_lectivas || employee.horas_no_lectivas_min || 0));
        } else {
            byId('sumLectivasPed').value = '0';
            byId('sumNoLectivasPed').value = '0';
        }
        byId('sumColacionSelect').value = String(info.min_colacion_diaria || employee.min_colacion_diaria || '');
        byId('btnGuardar').textContent = parseInt(employee.tiene_horario, 10) === 1 ? 'Modificar' : 'Agregar';
        updateSelectedEmployeeCard();
        toggleSummaryMode();
        refreshAll();
    }

    function fillTime(dayCode, block, point, value) {
        var text = String(value || '00:00').substring(0, 5);
        var parts = text.split(':');
        setSelectValue(dayCode + '_' + block + '_' + point + '_h', pad2(parts[0] || '00'));
        setSelectValue(dayCode + '_' + block + '_' + point + '_m', pad2(parts[1] || '00'));
    }

    function fetchEmployees() {
        var query = [];
        if (parseInt(selectedCcostoId, 10) > 0) {
            query.push('id_ccosto=' + encodeURIComponent(selectedCcostoId));
        }
        if (IS_SUPER_ADMIN && selectedColegioId !== '') {
            query.push('id_colegio=' + encodeURIComponent(selectedColegioId));
        }
        if (activeFilter) {
            query.push('filtro=' + encodeURIComponent(activeFilter));
        }
        fetch('ajax/listar.php' + (query.length ? '?' + query.join('&') : ''))
            .then(function (response) { return response.json(); })
            .then(function (json) {
                employees = (json || []).map(function (row, index) {
                    row.__index = index + 1;
                    row.nombre = employeeName(row);
                    row.cargo = row.nom_cargo || 'Sin cargo';
                    row.ccosto = row.nom_ccosto || 'Sin centro de costo';
                    row.colegio = row.nom_colegio || '';
                    row.ano_actual = parseInt(row.ano_actual, 10) || anoActual;
                    row.jornada = minutesToHHMM(row.horas_semanales_cron || 0);
                    row.noLectivas = parseInt(row.id_ccosto, 10) === 2811 ? minutesToHHMM(row.horas_no_lectivas_min || 0) : '—';
                    row.lectivas = parseInt(row.id_ccosto, 10) === 2811 ? minutesToHHMM(row.horas_lectivas_min || 0) : '—';
                    row.colacion = parseInt(row.min_colacion_diaria, 10) || 0;
                    row.tiene_horario_actual = parseInt(row.tiene_horario_actual, 10) > 0 ? 1 : 0;
                    row.ultimo_ano_historico = parseInt(row.ultimo_ano_historico, 10) || 0;
                    row.estado_horario = String(row.estado_horario || 'sin_horario');
                    return row;
                });
                tableState.page = 1;
                renderTable();
                autoOpenAddFromQuery();
            })
            .catch(function () {
                byId('employeeTableBody').innerHTML = '<tr><td colspan="' + (GLOBAL_VIEW ? '16' : '15') + '" class="ch-empty-table">No fue posible cargar funcionarios.</td></tr>';
            });
    }

    function fetchHorarioData(idFuncionario, idColegio, anoObjetivo) {
        var body = 'accion=obtener_horario'
            + '&id_funcionario=' + encodeURIComponent(idFuncionario)
            + '&id_colegio=' + encodeURIComponent(idColegio)
            + '&ano=' + encodeURIComponent(anoObjetivo || anoActual);
        var requestOptions = {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        };
        return fetch('ajax/obtener_horario.php', requestOptions)
            .then(function (response) {
                if (response.status === 404) {
                    return fetch('ajax/obtener_horario_1.php', requestOptions);
                }
                return response;
            })
            .then(function (response) { return response.json(); });
    }

    function sanitizeHorarioValue(value) {
        var text = String(value == null ? '' : value).trim();
        if (!text || text === '—' || text === '00:00' || text === '00:00:00') return '00:00';
        return text.substring(0, 5);
    }

    function applyHorarioResponse(employee, payload) {
        var funcionario = payload && payload.funcionario ? payload.funcionario : {};
        var resumen = payload && payload.resumen ? payload.resumen : {};
        var dias = payload && payload.dias ? payload.dias : [];

        currentEdit.idFuncionario = parseInt(employee.id_funcionario, 10) || 0;
        currentEdit.idContratoRel = parseInt(funcionario.id_contrato_rel || employee.id_contrato_rel, 10) || 0;
        currentEdit.colegioId = parseInt(employee.id_colegio || funcionario.id_colegio, 10) || CONFIG.defaultColegioId;
        currentEdit.ccostoId = parseInt(funcionario.id_ccosto || employee.id_ccosto, 10) || 0;
        currentEdit.run = funcionario.run || employee.run || '';
        currentEdit.nombres = employee.nombres || '';
        currentEdit.apellidoPaterno = employee.apellido_paterno || '';
        currentEdit.apellidoMaterno = employee.apellido_materno || '';
        currentEdit.cargoId = parseInt(funcionario.id_cargo || employee.id_cargo, 10) || 0;
        currentEdit.cargoNombre = funcionario.cargo || employee.nom_cargo || '';
        currentEdit.colegioNombre = funcionario.colegio || employee.nom_colegio || '';
        currentEdit.nacionalidadId = parseInt(funcionario.id_nacionalidad || employee.id_nacionalidad, 10) || 0;
        currentEdit.sexoId = parseInt(funcionario.id_sexo || employee.id_sexo, 10) || 0;
        currentEdit.observacion = funcionario.observacion || employee.observacion || '';
        currentEdit.estado = payload.estado || 'sin_horario';
        currentEdit.anoCargado = parseInt(payload.ano_cargado, 10) || anoActual;
        currentEdit.anoActual = parseInt(payload.ano_actual, 10) || anoActual;
        currentEdit.ultimoAnoHistorico = currentEdit.estado === 'historico' ? currentEdit.anoCargado : 0;

        DAYS.forEach(function (day) {
            var toggle = document.querySelector('[data-day-toggle="' + day.code + '"]');
            if (toggle) toggle.checked = true;
            ['man', 'tar'].forEach(function (block) {
                ['ini', 'fin'].forEach(function (point) {
                    setSelectValue(day.code + '_' + block + '_' + point + '_h', '00');
                    setSelectValue(day.code + '_' + block + '_' + point + '_m', '00');
                });
            });
        });

        (dias || []).forEach(function (detail) {
            var code = DAYS[(parseInt(detail.dia, 10) || 1) - 1];
            if (!code) return;
            var toggle = document.querySelector('[data-day-toggle="' + code.code + '"]');
            var mIni = sanitizeHorarioValue(detail.m_inicio);
            var mFin = sanitizeHorarioValue(detail.m_fin);
            var tIni = sanitizeHorarioValue(detail.t_inicio);
            var tFin = sanitizeHorarioValue(detail.t_fin);
            var hasBlock = [mIni, mFin, tIni, tFin].some(function (item) { return item !== '00:00'; });
            if (toggle) toggle.checked = !hasBlock;
            fillTime(code.code, 'man', 'ini', mIni);
            fillTime(code.code, 'man', 'fin', mFin);
            fillTime(code.code, 'tar', 'ini', tIni);
            fillTime(code.code, 'tar', 'fin', tFin);
        });

        byId('sumJornadaCro').textContent = sanitizeHorarioValue(resumen.htotal);
        if (parseInt(currentEdit.ccostoId, 10) === 2811) {
            byId('sumLectivasPed').value = formatPedagogic(parseFloat(String(resumen.hpl_num || '0').replace(',', '.')) || 0);
            byId('sumNoLectivasPed').value = formatPedagogic(parseFloat(String(resumen.hpnl_num || '0').replace(',', '.')) || 0);
            byId('sumLectivasCro').value = sanitizeHorarioValue(resumen.hpl_cro);
            byId('sumNoLectivasCro').value = sanitizeHorarioValue(resumen.hpnl_cro);
        } else {
            byId('sumLectivasPed').value = '0';
            byId('sumNoLectivasPed').value = '0';
            byId('sumLectivasCro').value = '00:00';
            byId('sumNoLectivasCro').value = '00:00';
        }
        byId('sumColacionSelect').value = String(resumen.colacion || '');
        byId('btnGuardar').textContent = currentEdit.estado === 'actual' ? 'Guardar cambios' : 'Guardar como horario ' + anoActual;
        byId('btnGuardar').disabled = currentEdit.estado === 'historico';
        updateSelectedEmployeeCard();
        updateHistoricalAlert();
        toggleSummaryMode();
        refreshAll();
    }

    function redirectToAgregarHorario(employee) {
        var url = 'agregar_horario.php?id_funcionario=' + encodeURIComponent(employee.id_funcionario || 0)
            + '&id_colegio=' + encodeURIComponent(employee.id_colegio || 0)
            + '&ano=' + encodeURIComponent(anoActual);
        window.location.href = url;
    }

    function getQueryParams() {
        try {
            return new URLSearchParams(window.location.search || '');
        } catch (error) {
            return new URLSearchParams('');
        }
    }

    function openAddEditorForEmployee(employee) {
        if (!employee) return;
        resetForm();
        currentEdit.idFuncionario = parseInt(employee.id_funcionario, 10) || 0;
        currentEdit.idContratoRel = parseInt(employee.id_contrato_rel, 10) || 0;
        currentEdit.colegioId = parseInt(employee.id_colegio, 10) || 0;
        currentEdit.ccostoId = parseInt(employee.id_ccosto, 10) || 0;
        currentEdit.run = employee.run || '';
        currentEdit.nombres = employee.nombres || '';
        currentEdit.apellidoPaterno = employee.apellido_paterno || '';
        currentEdit.apellidoMaterno = employee.apellido_materno || '';
        currentEdit.cargoId = parseInt(employee.id_cargo, 10) || 0;
        currentEdit.cargoNombre = employee.nom_cargo || '';
        currentEdit.colegioNombre = employee.nom_colegio || '';
        currentEdit.nacionalidadId = parseInt(employee.id_nacionalidad, 10) || 0;
        currentEdit.sexoId = parseInt(employee.id_sexo, 10) || 0;
        currentEdit.observacion = '';
        currentEdit.estado = 'sin_horario';
        currentEdit.anoCargado = anoActual;
        currentEdit.anoActual = anoActual;
        currentEdit.ultimoAnoHistorico = 0;
        byId('btnGuardar').textContent = 'Agregar';
        byId('btnGuardar').disabled = false;
        updateSelectedEmployeeCard();
        updateHistoricalAlert();
        toggleSummaryMode();
        refreshAll();
        openEditorOffcanvas();
    }

    function autoOpenAddFromQuery() {
        if (autoOpenAddHandled) return;
        var pathname = String(window.location.pathname || '').toLowerCase();
        if (pathname.indexOf('/agregar_horario.php') === -1 && pathname.indexOf('\\agregar_horario.php') === -1 && pathname.lastIndexOf('agregar_horario.php') === -1) {
            return;
        }

        var params = getQueryParams();
        var idFuncionario = parseInt(params.get('id_funcionario'), 10) || 0;
        var idColegio = parseInt(params.get('id_colegio'), 10) || 0;
        if (!(idFuncionario > 0) || !(idColegio > 0)) {
            autoOpenAddHandled = true;
            return;
        }

        var employee = employees.find(function (row) {
            return parseInt(row.id_funcionario, 10) === idFuncionario
                && parseInt(row.id_colegio, 10) === idColegio;
        });
        if (!employee) {
            return;
        }

        autoOpenAddHandled = true;
        openAddEditorForEmployee(employee);
    }

    function copyHistoricalSchedule() {
        if (currentEdit.estado !== 'historico' || !(parseInt(currentEdit.anoCargado, 10) > 0)) return;

        var nombreCompleto = [
            currentEdit.nombres,
            currentEdit.apellidoPaterno,
            currentEdit.apellidoMaterno
        ].join(' ').replace(/\s+/g, ' ').trim();
        var anoOrigen = parseInt(currentEdit.anoCargado, 10) || 0;

        Swal.fire(swalBaseOptions({
            icon: 'question',
            title: 'Confirmar horario',
            html: '<b>' + escapeHtml(nombreCompleto || 'Funcionario') + '</b><br>'
                + 'RUN: ' + escapeHtml(currentEdit.run || '') + '<br><br>'
                + '¿Deseas mantener el horario del año ' + escapeHtml(anoOrigen) + ' para el año ' + escapeHtml(anoActual) + '?',
            showCancelButton: true,
            confirmButtonText: 'Sí, usar para ' + anoActual,
            cancelButtonText: 'Cancelar'
        })).then(function (result) {
            if (!result.isConfirmed) return null;

            return fetch('ajax/copiar_horario.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id_funcionario: currentEdit.idFuncionario,
                    id_colegio: currentEdit.colegioId,
                    ano_origen: anoOrigen,
                    ano_destino: anoActual
                })
            });
        })
            .then(function (response) {
                if (!response) return null;
                return response.json();
            })
            .then(function (json) {
                if (!json) return;
                if (!json.ok) throw new Error(json.msg || 'No fue posible copiar el horario histórico.');

                var employee = employees.find(function (row) {
                    return parseInt(row.id_funcionario, 10) === parseInt(currentEdit.idFuncionario, 10)
                        && parseInt(row.id_colegio, 10) === parseInt(currentEdit.colegioId, 10);
                });
                if (!employee) throw new Error('No fue posible refrescar el funcionario.');

                return fetchHorarioData(currentEdit.idFuncionario, currentEdit.colegioId, anoActual).then(function (payload) {
                    if (!payload.ok) throw new Error(payload.msg || 'No fue posible recargar el horario actual.');
                    employee.estado_horario = 'actual';
                    employee.tiene_horario_actual = 1;
                    employee.ultimo_ano_historico = parseInt(currentEdit.anoCargado, 10) || 0;
                    applyHorarioResponse(employee, payload);
                    fetchEmployees();
                    Swal.fire(swalBaseOptions({
                        icon: 'success',
                        title: 'Horario copiado',
                        text: json.msg || 'El horario histórico fue copiado al año actual.'
                    }));
                });
            })
            .catch(function (error) {
                Swal.fire(swalBaseOptions({ icon: 'error', title: 'Error', text: error.message || 'No fue posible copiar el horario histórico.' }));
            });
    }

    function showDetail(employee, detailRows, resumen, anoDetalle) {
        var rows = DAYS.map(function (day) {
            var found = (detailRows || []).find(function (item) {
                var diaCode = String(item.dia_code || '').toLowerCase();
                if (!diaCode && item.dia) {
                    var dayIndex = (parseInt(item.dia, 10) || 1) - 1;
                    diaCode = DAYS[dayIndex] ? DAYS[dayIndex].code : '';
                }
                return diaCode === day.code;
            }) || {};
            var manIni = found.man_ini || found.m_inicio || '—';
            var manFin = found.man_fin || found.m_fin || '—';
            var tarIni = found.tar_ini || found.t_inicio || '—';
            var tarFin = found.tar_fin || found.t_fin || '—';
            return '<tr>'
                + '<td>' + day.label + '</td>'
                + '<td>' + escapeHtml(manIni) + '</td>'
                + '<td>' + escapeHtml(manFin) + '</td>'
                + '<td>' + escapeHtml(tarIni) + '</td>'
                + '<td>' + escapeHtml(tarFin) + '</td>'
                + '</tr>';
        }).join('');

        var info = resumen || {};
        var pdfUrl = 'ajax/pdf.php?id_funcionario=' + encodeURIComponent(employee.id_funcionario || 0)
            + '&id_colegio=' + encodeURIComponent(employee.id_colegio || 0)
            + '&ano=' + encodeURIComponent(anoDetalle || anoActual);

        Swal.fire(swalBaseOptions({
            title: 'Detalle de horario',
            width: 860,
            html: ''
                + '<div class="ch-detail-modal">'
                +   '<div class="ch-detail-modal__meta">'
                +       '<div><strong>' + escapeHtml(employeeName(employee)) + '</strong></div>'
                +       '<div>RUN: ' + escapeHtml(info.run || employee.run || '') + '</div>'
                +       '<div>Colegio: ' + escapeHtml(info.nom_colegio || info.colegio || employee.nom_colegio || 'Sin asignación') + '</div>'
                +       '<div>Año: ' + escapeHtml(anoDetalle || anoActual) + '</div>'
                +   '</div>'
                +   '<div class="ch-detail-modal__table-wrap">'
                +       '<table class="ch-detail-modal__table">'
                +           '<thead>'
                +               '<tr>'
                +                   '<th>Día</th>'
                +                   '<th>Inicio (Mañana)</th>'
                +                   '<th>Término (Mañana)</th>'
                +                   '<th>Inicio (Tarde)</th>'
                +                   '<th>Término (Tarde)</th>'
                +               '</tr>'
                +           '</thead>'
                +           '<tbody>' + rows + '</tbody>'
                +       '</table>'
                +   '</div>'
                + '</div>',
            confirmButtonText: 'Cerrar',
            showDenyButton: true,
            denyButtonText: 'Descargar PDF'
        })).then(function (result) {
            if (result.isDenied) {
                window.open(pdfUrl, '_blank', 'noopener');
            }
        });
    }

    function editObservation(employee) {
        Swal.fire(swalBaseOptions({
            icon: 'info',
            title: employeeName(employee) || 'Funcionario',
            text: employee.observacion || 'Sin observación.'
        }));
    }

    function exportExcel() {
        var query = [];
        if (parseInt(selectedCcostoId, 10) > 0) {
            query.push('id_ccosto=' + encodeURIComponent(selectedCcostoId));
        }
        if (IS_SUPER_ADMIN && selectedColegioId !== '') {
            query.push('id_colegio=' + encodeURIComponent(selectedColegioId));
        }
        window.location.href = 'descarga/empleados_excel.php' + (query.length ? '?' + query.join('&') : '');
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function bindEvents() {
        document.querySelectorAll('.ch-time-select').forEach(function (select) {
            select.addEventListener('change', function (event) {
                var name = event.target ? String(event.target.name || '') : '';
                var match = name.match(/^([a-z]{3})_(man|tar)_(ini|fin)_([hm])$/);
                if (match) {
                    copyFieldToNextDays(match[1], match[2], match[3], match[4]);
                }
                refreshAll();
            });
        });
        document.querySelectorAll('.day-lock-toggle').forEach(function (toggle) {
            toggle.addEventListener('change', refreshAll);
        });
        ['sumLectivasPed', 'sumNoLectivasPed'].forEach(function (id) {
            byId(id).addEventListener('input', updatePedagogicSummary);
        });
        byId('btnLimpiar').addEventListener('click', resetForm);
        byId('btnGuardar').addEventListener('click', saveCurrent);
        if (byId('btnCopyHistoricalSchedule')) {
            byId('btnCopyHistoricalSchedule').addEventListener('click', copyHistoricalSchedule);
        }
        if (byId('btnViewHistoricalOnly')) {
            byId('btnViewHistoricalOnly').addEventListener('click', function () {
                var box = byId('historicalScheduleAlert');
                if (box) box.hidden = true;
            });
        }
        var searchInput = firstByIds(['employeeSearch', 'empSearch']);
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                tableState.page = 1;
                renderTable();
            });
        }
        var pageSizeSelect = byId('empPageSize');
        if (pageSizeSelect) {
            pageSizeSelect.value = String(tableState.pageSize);
            pageSizeSelect.addEventListener('change', function () {
                tableState.pageSize = parseInt(pageSizeSelect.value, 10) || 20;
                tableState.page = 1;
                renderTable();
            });
        }
        var ccostoSelect = byId('empCcosto');
        if (ccostoSelect) {
            ccostoSelect.value = String(selectedCcostoId);
            ccostoSelect.addEventListener('change', function () {
                selectedCcostoId = parseInt(ccostoSelect.value, 10) || 0;
                tableState.page = 1;
                updateEmployeeSectionHeading();
                resetForm();
                fetchEmployees();
            });
        }
        var colegioSelect = byId('empColegio');
        if (colegioSelect) {
            colegioSelect.value = String(selectedColegioId);
            colegioSelect.addEventListener('change', function () {
                selectedColegioId = colegioSelect.value || '';
                tableState.page = 1;
                resetForm();
                fetchEmployees();
            });
        }
        var clearBtn = byId('empClear');
        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                tableState.page = 1;
                renderTable();
                searchInput.focus();
            });
        }
        byId('btnExportarExcel').addEventListener('click', exportExcel);
        if (byId('btnFiltrarSinHorario')) {
            byId('btnFiltrarSinHorario').addEventListener('click', function () {
                var params = getQueryParams();
                params.set('filtro', 'sin_horario');
                if (IS_SUPER_ADMIN && selectedColegioId !== '') {
                    params.set('id_colegio', selectedColegioId);
                }
                window.location.href = 'index.php?' + params.toString();
            });
        }

        document.querySelectorAll('#employeeTable thead th, #empTable thead th').forEach(function (th) {
            th.addEventListener('click', function () {
                var key = th.getAttribute('data-sort-key');
                var type = th.getAttribute('data-sort-type') || 'text';
                if (!key) return;
                if (sortState.key === key) {
                    sortState.direction = sortState.direction === 'asc' ? 'desc' : 'asc';
                } else {
                    sortState.key = key;
                    sortState.type = type;
                    sortState.direction = 'asc';
                }
                tableState.page = 1;
                renderTable();
            });
        });

        byId('employeeTableBody').addEventListener('click', function (event) {
            var copyBtn = event.target.closest('[data-copy]');
            if (copyBtn) {
                copyText(copyBtn.getAttribute('data-copy')).then(function () {
                    Swal.fire(swalBaseOptions({ toast: true, position: 'top-end', icon: 'success', title: 'Copiado ✅', showConfirmButton: false, timer: 1600 }));
                });
                return;
            }

            var actionBtn = event.target.closest('[data-action]');
            if (!actionBtn) return;
            var action = actionBtn.getAttribute('data-action');
            var idFuncionario = parseInt(actionBtn.getAttribute('data-id-funcionario'), 10) || 0;
            var idColegio = parseInt(actionBtn.getAttribute('data-id-colegio'), 10) || 0;
            var tieneHorario = parseInt(actionBtn.getAttribute('data-tiene-horario'), 10) || 0;
            var nombre = String(actionBtn.getAttribute('data-nombre') || '').trim();
            var apellido = String(actionBtn.getAttribute('data-apellido') || '').trim();
            var rowNode = actionBtn.closest('tr');
            var rowFuncionario = rowNode ? parseInt(rowNode.getAttribute('data-id-funcionario'), 10) || 0 : 0;
            var rowColegio = rowNode ? parseInt(rowNode.getAttribute('data-id-colegio'), 10) || 0 : 0;
            var employee = employees.find(function (row) {
                return parseInt(row.id_funcionario, 10) === rowFuncionario
                    && parseInt(row.id_colegio, 10) === rowColegio;
            });
            if (!employee) return;

            if (action === 'obs') {
                editObservation(employee);
                return;
            }

            if (action === 'detail') {
                fetchHorarioData(idFuncionario, idColegio, anoActual)
                    .then(function (json) {
                        if (!json.ok) throw new Error(json.msg || 'No fue posible cargar el horario.');
                        if (json.estado === 'sin_horario') {
                            throw new Error('El funcionario no tiene horario disponible para mostrar.');
                        }
                        showDetail(employee, json.dias || [], json.funcionario || {}, json.ano_cargado || anoActual);
                    })
                    .catch(function (error) {
                        Swal.fire(swalBaseOptions({ icon: 'error', title: 'Error', text: error.message || 'No fue posible cargar el detalle.' }));
                    });
                return;
            }

            if (action !== 'schedule') return;

            if (tieneHorario !== 1) {
                Swal.fire(swalBaseOptions({
                    icon: 'question',
                    title: 'Sin horario',
                    html: 'Este funcionario no tiene horario.<br><b>' + escapeHtml((nombre + ' ' + apellido).trim()) + '</b><br><br>¿Deseas agregar uno?',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, agregar',
                    cancelButtonText: 'Cancelar'
                })).then(function (result) {
                    if (result.isConfirmed) {
                        redirectToAgregarHorario(employee);
                    }
                });
                return;
            }

            fetchHorarioData(idFuncionario, idColegio, anoActual)
                .then(function (json) {
                    if (!json.ok) throw new Error(json.msg || 'No fue posible cargar el horario.');
                    if (json.estado === 'sin_horario') {
                        throw new Error('El funcionario no tiene horario disponible para cargar.');
                    }
                    applyHorarioResponse(employee, json);
                    openEditorOffcanvas();
                })
                .catch(function (error) {
                    Swal.fire(swalBaseOptions({ icon: 'error', title: 'Error', text: error.message || 'No fue posible cargar el detalle.' }));
                });
        });

        var pagination = byId('empPagination');
        if (pagination) {
            pagination.addEventListener('click', function (event) {
                var button = event.target.closest('[data-page-kind]');
                if (!button || button.disabled) return;
                var kind = button.getAttribute('data-page-kind');
                var totalRows = getFilteredSortedRows().length;
                var totalPages = Math.max(1, Math.ceil(totalRows / Math.max(1, parseInt(tableState.pageSize, 10) || 20)));
                if (kind === 'prev' && tableState.page > 1) {
                    tableState.page -= 1;
                } else if (kind === 'next' && tableState.page < totalPages) {
                    tableState.page += 1;
                } else if (kind === 'page') {
                    tableState.page = parseInt(button.getAttribute('data-page'), 10) || 1;
                }
                renderTable();
            });
        }

        byId('employeeTableBody').addEventListener('error', function (event) {
            if (event.target && event.target.tagName === 'IMG') {
                handleEscudoFallback(event.target);
            }
        }, true);
    }

        document.addEventListener('DOMContentLoaded', function () {
        updateEmployeeSectionHeading();
        toggleSummaryMode();
        bindEvents();
        resetForm();
        fetchEmployees();
        var offcanvasNode = byId('offcanvasHorarioFuncionario');
        if (offcanvasNode) {
            offcanvasNode.addEventListener('hidden.bs.offcanvas', function () {
                resetForm();
            });
        }
    });
})();
