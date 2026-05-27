const datDetContratoLegacyCtx = window.datDetContratoLegacyCtx || {};
let agregar = 1;
let num_hn_lectiva = Number(datDetContratoLegacyCtx.numHnLectiva || 0);

function legacyNumber(id) {
    const el = document.getElementById(id);
    return Number(el ? el.value : 0);
}

function legacySet(id, value) {
    const el = document.getElementById(id);
    if (el) {
        el.value = value;
    }
}

function valida() {
    var error = "";
    if (error != "") {
        alert("Hay errores en el formulario" + error);
        return false;
    }

    document.formulario.submit();
    return true;
}

function fallecido() {
    document.formulario.ffa.disabled = !document.formulario.ffa.disabled;
    document.formulario.ffa.value = "";
}

function cambio_formato() {
    var bl = true;
    var valor = document.getElementById("fcontrato").value;

    if (valor == 2 || valor == 3) {
        bl = false;
    } else {
        document.getElementById("reemplazo").value = 0;
        document.getElementById("treemplazo").value = 0;
    }

    document.getElementById("reemplazo").disabled = bl;
    document.getElementById("treemplazo").disabled = bl;
}

function cambio_tcontrato() {
    if (document.getElementById("tcontrato").value == 1) {
        document.getElementById("ffin").value = "";
        document.getElementById("ffin").disabled = true;
    } else {
        document.getElementById("ffin").disabled = false;
    }
}

function suma_hnl() {
    var total = 0;

    for (var i = 1; i <= num_hn_lectiva; i++) {
        total += legacyNumber("honl2" + i);
    }

    legacySet("v_hnl0", total);
}

function borrar_hnl(fila) {
    var combo = document.getElementById("honl1" + fila);
    var selected = combo.options[combo.selectedIndex].text;
    var opcion = confirm("Horas no Lectivas \nConfirma borrar " + selected);
    if (opcion == true) {
        document.getElementById("seccion").value = "honl";
        document.getElementById("borrar").value = document.getElementById("honl0" + fila).value;
        document.getElementById("formulario").submit();
    }
}

function valida_hnl() {
    if (document.getElementById("hpnl").value == document.getElementById("v_hnl0").value) {
        document.getElementById("seccion").value = "honl";
        document.getElementById("borrar").value = 0;
        document.getElementById("formulario").submit();
    } else {
        alert("Total de horas no lectivas no coincide con lo informado en horario");
    }
}

function borrar_asignacion(fila) {
    var combo = document.getElementById("asig1" + fila);
    var selected = combo.options[combo.selectedIndex].text;
    var opcion = confirm("Funciones Complementarias y Asignaciones \nConfirma borrar " + selected);
    if (opcion == true) {
        document.getElementById("seccion").value = "asig";
        document.getElementById("borrar").value = document.getElementById("asig0" + fila).value;
        document.getElementById("formulario").submit();
    }
}

function valida_asig() {
    document.getElementById("seccion").value = "asig";
    document.getElementById("borrar").value = 0;
    document.getElementById("formulario").submit();
}

function borrar_nodo(fila) {
    var combo = document.getElementById("nodo1" + fila);
    var selected = combo.options[combo.selectedIndex].text;
    var opcion = confirm("Otros cargos No Docentes\nConfirma borrar " + selected);
    if (opcion == true) {
        document.getElementById("seccion").value = "nodo";
        document.getElementById("borrar").value = document.getElementById("nodo0" + fila).value;
        document.getElementById("formulario").submit();
    }
}

function valida_nodo() {
    document.getElementById("seccion").value = "nodo";
    document.getElementById("borrar").value = 0;
    document.getElementById("formulario").submit();
}

function borrar_cargo(fila) {
    var combo = document.getElementById("carg1" + fila);
    var selected = combo.options[combo.selectedIndex].text;
    var opcion = confirm("Otros Cargos Docentes\nConfirma borrar " + selected);
    if (opcion == true) {
        document.getElementById("seccion").value = "carg";
        document.getElementById("borrar").value = document.getElementById("carg0" + fila).value;
        document.getElementById("formulario").submit();
    }
}

function cr_cal_vhora(fila) {
    var total_ht = 0;
    var total_sb = 0;
    var vh = legacyNumber("nodo2" + fila);
    var ht = legacyNumber("nodo3" + fila);
    var paso = vh * ht;
    legacySet("nodo4" + fila, paso);
    legacySet("ndmu4" + fila, paso);

    for (var i = 1; i <= Number(datDetContratoLegacyCtx.numNoDocente || 0); i++) {
        total_ht += legacyNumber("nodo3" + i);
        total_sb += legacyNumber("nodo4" + i);
    }

    legacySet("cr_t_ht", total_ht);
    legacySet("cr_t_sbase", total_sb);
}

function valida_cargo() {
    document.getElementById("seccion").value = "carg";
    document.getElementById("borrar").value = 0;
    document.getElementById("formulario").submit();
}

function gab_hl() {
    document.getElementById("seccion").value = "gab_hl";
    document.getElementById("borrar").value = 0;
    document.getElementById("formulario").submit();
}

function cal_vhora() {
    var sueldo = Number(datDetContratoLegacyCtx.sueldo || 0);
    var total_hl = 0;
    var total_hnl = 0;
    var total_ht = 0;
    var total_sbase = 0;

    for (var i = 1; i <= Number(datDetContratoLegacyCtx.numCargo || 0); i++) {
        var hl = legacyNumber("carg2" + i);
        var hnl = legacyNumber("carg3" + i);
        var ht = hl + hnl;
        var sb = Math.round(ht * sueldo);

        legacySet("carg4" + i, ht);
        legacySet("carg5" + i, sb);

        total_hl += hl;
        total_hnl += hnl;
        total_ht += ht;
        total_sbase += sb;
    }

    legacySet("t_hl", total_hl);
    legacySet("t_hnl", total_hnl);
    legacySet("t_ht", total_ht);
    legacySet("t_sbase", Math.round(total_sbase));
}

function cal_hl() {
    var total = 0;
    for (var i = 1; i <= 4; i++) {
        total += legacyNumber("hlectiva0" + i);
    }

    legacySet("hlectiva_t", total);
}

function agregar_fila(event) {
    num_hn_lectiva++;

    if (event) {
        event.preventDefault();
    }
    $.ajax({
        url: '../personal/agregar_div.php',
        type: 'post',
        data: {
            nhnl: num_hn_lectiva
        },
        success: function(response) {
            $("#hnl tbody:last-child").before(response);
        }
    });

    agregar++;
}

function guarda_turnos() {
    document.getElementById("formulario").action = "../personal/grabar_turnos.php";
    document.getElementById("formulario").submit();
}

function suma_turno() {
    var total = 0;
    for (var i = 1; i <= 4; i++) {
        total += legacyNumber("turno0" + i);
    }
    legacySet("turno_total", total);
}

function guarda_tpedagogica() {
    document.getElementById("formulario").action = "../personal/grabar_tpedagogica.php";
    document.getElementById("formulario").submit();
}

function SumahlAcordeonPruebaHL8(num_cargo) {
    let total_hl = 0;

    for (let i = 1; i <= num_cargo + 2; i++) {
        const input = document.getElementById("carg2" + i + "_hl8");
        if (input) {
            const valor = parseFloat(input.value) || 0;
            total_hl += valor;
        }
    }

    const totalInput = document.getElementById("t_hl_hl8");
    if (totalInput) {
        totalInput.value = total_hl;
    }
}
