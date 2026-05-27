function tab(fr)  // tabular estre input
{
	var nc=fr.form.elements.length;
	var bl=0;
	var tabi=fr.tabIndex;
	for(var i=0;i<nc;i++)
	{
		if(fr.form.elements[i].getAttribute("tabIndex")==tabi+1)
		{
			fr.form.elements[i].focus();
			nc=i;
			bl=1;
		}
	}
	if(bl==0)
		fr.form.elements[0].focus();
}

function ingfecha(fr,evt)   //  ingreso fecha
{
	// NOTE: Backspace = 8, Enter = 13, '0' = 48, '9' = 57, '-' = 45, '.' = 46
	if(window.event)
		key = evt.keyCode;  // IE
	else
		key = evt.which;
	if(key==13)
		tab(fr);
	return (key <= 13 || (key >= 48 && key <= 57) || key == 45);
}

function ingrun(evt,fr) // ingreso rut
{
	//NOTE: Backspace = 8, Enter = 13, '0' = 48, '9' = 57, '-' = 45, 'k' = 75, 'K' = 107
	if(window.event)
		key = evt.keyCode;  // IE
	else
		key = evt.which;
	if(key==13)
		tab(fr);
	return (key <= 13 || (key >= 48 && key <= 57) || key ==75 || key == 45 || key == 107);
}

function ingtexto(evt,fr) // ingreso texto
{
	//NOTE: Backspace = 8, Enter = 13, '0' = 48, '9' = 57, '-' = 45, 'k' = 75, 'K' = 107
	if(window.event)
		key = evt.keyCode;  // IE
	else
		key = evt.which;
	if(key==13)
		tab(fr);
	return true;
}

// FUNCION ORIGINAL 
// function ingdecimal(evt) //ingreso numero decimal
// 	{
// 		//NOTE: Backspace = 8, Enter = 13, '0' = 48, '9' = 57
// 		if(window.event)
// 			key = evt.keyCode;  // IE
// 		else
// 			key = evt.which;
// 		return (key <= 13 || (key >= 48 && key <= 57) || key ==46);
// 	}
	
	
	
	
	
	function ingdecimal(evt, input) {
    let key = evt.which || evt.keyCode;

    // Permitir: backspace (8), tab (9), enter (13), delete (46), flechas (37–40)
    if ([8,9,13,37,39,46].indexOf(key) !== -1) {
        return true;
    }

    // Permitir números y el punto decimal
    if ((key >= 48 && key <= 57) || key === 46) {
        let valor = input.value;
        let cursorPos = input.selectionStart;

        // Si ya tiene punto y presionas otro, cancelar
        if (key === 46 && valor.includes('.')) {
            return false;
        }

        // Si ya hay punto, limitar a 2 decimales
        let puntoPos = valor.indexOf('.');
        if (puntoPos > -1) {
            let decimales = valor.substring(puntoPos + 1);

            // Si el cursor está después del punto y ya hay 2 decimales, bloquear más
            if (cursorPos > puntoPos && decimales.length >= 2) {
                return false;
            }
        }

        return true;
    }

    // Cualquier otra tecla, no permitir
    return false;
}

	
function vibrar(el) {
  el.classList.remove('shake'); // reinicia animación si se repite
  // forzar reflow
  void el.offsetWidth;
  el.classList.add('shake','is-invalid');
  // Quitar rojo luego de un momento
  setTimeout(() => el.classList.remove('is-invalid'), 600);
  // Vibración (si móvil lo soporta)
  if (navigator.vibrate) navigator.vibrate(60);
}

function valorPrevisto(input, key) {
  const start = input.selectionStart ?? input.value.length;
  const end   = input.selectionEnd ?? input.value.length;
  return input.value.slice(0, start) + key + input.value.slice(end);
}

function ingdecimal(evt, input) {
  const key = evt.which || evt.keyCode;
  const chr = (key === 46) ? '.' : String.fromCharCode(key);

  // Permitir: control, borrar, flechas, tab, enter
  if ([8,9,13,37,39,46].includes(key)) return true;

  // Sólo dígitos y punto
  if (!(/[0-9.]/.test(chr))) return false;

  const proximo = valorPrevisto(input, chr);

  // No permitir 2 puntos
  if ((chr === '.') && proximo.split('.').length - 1 > 1) {
    vibrar(input);
    return false;
  }

  // Limitar a 2 decimales
  const punto = proximo.indexOf('.');
  if (punto > -1) {
    const dec = proximo.slice(punto + 1);
    // Si se intenta escribir más de 2 decimales
    if (dec.length > 2) {
      vibrar(input);
      return false;
    }
  }

  // Limitar parte entera (antes del punto) a <= data-maxint (default 54)
  const maxInt = parseInt(input.dataset.maxint || '54', 10);
  const enteroStr = (punto > -1 ? proximo.slice(0, punto) : proximo).replace(/^0+(?=\d)/,'');
  if (enteroStr !== '' && Number(enteroStr) > maxInt) {
    vibrar(input);
    return false;
  }

  return true;
}

// Bloquear pegado inválido y normalizar
function validarPegado(e, input) {
  const texto = (e.clipboardData || window.clipboardData).getData('text');
  if (!/^\d{1,3}(\.\d{0,2})?$/.test(texto)) { // solo ### o ###.## (máx 2 dec)
    e.preventDefault();
    vibrar(input);
    return false;
  }
  const maxInt = parseInt(input.dataset.maxint || '54', 10);
  const [ent, dec=''] = texto.split('.');
  if (Number(ent) > maxInt) {
    e.preventDefault();
    vibrar(input);
    return false;
  }
  return true;
}

// Formatear a 2 decimales al salir
function formatearHoras(input) {
  let v = input.value.trim();
  if (v === '' || v === '.') { input.value = ''; return; }
  // normalizar
  if (!/^\d+(\.\d{0,2})?$/.test(v)) { vibrar(input); return; }
  const maxInt = parseInt(input.dataset.maxint || '54', 10);
  let [ent, dec=''] = v.split('.');
  if (Number(ent) > maxInt) { vibrar(input); return; }
  if (dec.length === 0) dec = '00';
  if (dec.length === 1) dec = dec + '0';
  input.value = `${Number(ent)}.${dec}`;
}

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	

function ingentero(evt,fr) // ingreso numero entero
	{
		//NOTE: Backspace = 8, Enter = 13, '0' = 48, '9' = 57
		if(window.event)
			key = evt.keyCode;  // IE
		else
			key = evt.which;
		if(key==13)
			tab(fr);
		return (key <= 13 || (key >= 48 && key <= 57));
	}
	
	
	

function esBisiesto(nAno) //valida año bisiesto parametro año
	{
		var bRes = false;
		if((nAno % 4 == 0) && ((nAno % 100 != 0) || (nAno % 400 == 0)))
			bRes = true;
		return bRes;
	}

function finMes(nMes, nAno)  //numero de dias del mes parametros mes y año
	{
		var nRes = 0;
		if(nMes == 1)	nRes = 31;
		if(nMes == 2)	nRes = 28;
		if(nMes == 3)	nRes = 31;
		if(nMes == 4)	nRes = 30;
		if(nMes == 5)	nRes = 31;
		if(nMes == 6)	nRes = 30;
		if(nMes == 7)	nRes = 31;
		if(nMes == 8)	nRes = 31;
		if(nMes == 9)	nRes = 30;
		if(nMes == 10)	nRes = 31;
		if(nMes == 11)	nRes = 30;
		if(nMes == 12)	nRes = 31;
		if((nMes == 2) && esBisiesto(nAno))
			nRes=29;
		return nRes;
	}

function validafecha(fecha) //validador de fecha formato de entrada dd-mm-aaaa
	{
		var bRes=true;
		var Dia=fecha.substring(0,2);
		var Mes=fecha.substring(3,5);
		var Ano=fecha.substring(6,10);
		if(fecha.length!=10) 
			bRes=false;

		if(Ano<1900 || Ano>2100) 
			bRes=false;
		if(bRes)
			{
				if(finMes(Mes, Ano)<Dia)
					{
						//alert("Error ingreso de fecha \n- formato correcto dd-mm-aaaa\n");
						bRes=false; 
					}
			}
		//else
		//alert("Error ingreso de fecha \n- formato correcto dd-mm-aaaa\n- rango de fecha 01-01-1900 hasta 31-12-2100");
		if(fecha=="")
			bRes=false;
		return bRes;
	}

function validarun(rut,tipo) // tipo 1: rut chileno formato xxxxxx-x    0: extranjero sin validacion
{
	var dv=dvp='';
	var suma=res=0;
	var i;
	var fac=2;
	var bl=true;
	if(tipo==1)
	{
		if(rut.length<=2)
		{
			//alert("Debe ingresar el RUT completo");
			bl=false;
		}
		else
		{
			dv=rut.charAt(rut.length-1);
			for(i= rut.length -3 ; i >= 0; i--)
			{
				if(rut.charAt(i)=="-" || rut.charAt(i)=="K")
				{
					i=-2;
					//alert("Error ingreso de R.U.T. \n-Debe ingresar R.U.T. con formato correcto");
					bl=false;
				}
				else
				{
					suma = suma + parseInt(rut.charAt(i)) * fac;
					if(fac == 7)
						fac = 2;
					else
						fac++;
				}
			}
			res = 11-suma % 11;
			if(res==10)
				dvp = "K";
			else 
				dvp = res;
			
			if(res==11)
				dvp=0;
			
			if(i!=-3)
				if(dv!=dvp)
				{
					//alert("Error ingreso de R.U.T. \n- no corresponde a un R.U.T valido");
					bl=false;
				}
			
			if(rut.charAt(rut.length-2)!='-')
				bl=false;
		}
	}
	return bl;
}

function esc_nota(fr)
	{
		var nota=fr.value;
		var nnum=0;
		if(nota!="" && nota.length<3)
			{
				nnum=parseInt(nota)
				if(nnum<10)
					nnum=nnum*10;
				if(nnum>=10 && nnum<=70)
					{
						nnum=nnum/10;
						fr.value=nnum.toFixed(1);
					}
				else
					{
						alert("Nota no valida, por favor ingrese notas de 1,0 a 7,0");
						fr.value="";
					}
			}
	}

function val_email(valor)
{
	var error=true;
	if(valor!="")
	{
		expr =/^([a-zA-Z0-9_\.\-])+\@(([a-zA-Z0-9\-])+\.)+([a-zA-Z0-9]{2,4})+$/;
		if( !expr.test(valor) )
			error=false;
	}
	else
		error=false;
	return error;
}

function valida_texto(txt)
{
	var miCampoTexto = document.getElementById(txt).value;
	//la condición
	if(miCampoTexto.length == 0 || /^\s+$/.test(miCampoTexto))
	{
		return true;
	}
	return false;
}//fin valida_texto
	
