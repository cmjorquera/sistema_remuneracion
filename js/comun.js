	function cmenu(op,pag,campos)
		{
			pag=pag+"?letra="+op+campos;
			window.location.href=pag;
		}

	function calendario(txt,fecha)
		{
			var st="../comun/calendario.php?campo=" + txt + "& fecha=" + fecha;
			var ws=screen.width;
			var hs=screen.height;
			var wpd=380;
			var hpd=230;
			var ml=(ws-wpd)/2;
			var mt=(hs-hpd)/2;
			var parametros="width=" + wpd + ",height=" + hpd + ",left=" + ml + ",top=" + mt + ",scrollbars=no";
			//"height=230,width=380,left = 212,top = 184,scrollbars=no"
			window.open(st,"popDialog",parametros);
		}
		
	function div_mostrar_ocultar(tdiv,on) //tdiv: total de div - on: div seleccionado
		{
			for(i=1;i<=tdiv;i++)
				{
					document.getElementById("div" + i).style.display = "none";
				}
			document.getElementById("div" + on).style.display = "block";
		}
		
	function div_mostrar_todo(tdiv) //tdiv: total de div - on: div seleccionado
		{
			for(i=1;i<=tdiv;i++)
				{
					document.getElementById("div" + i).style.display = "block";
				}
		}
		
	function comprueba_extension(archivo,extensiones_permitidas)
		{
			//var extensiones_permitidas = new Array(".gif", ".jpg", ".pdf");
			var mierror = "";
			var ok=false;
			if(!archivo)
				{
					//Si no tengo archivo, es que no se ha seleccionado un archivo en el formulario
					//mierror = "No has seleccionado ningún archivo";
					ok=true;
				}
			else
				{
					//recupero la extensión de este nombre de archivo
						extension = (archivo.substring(archivo.lastIndexOf("."))).toLowerCase();
						//alert (extension);
						//compruebo si la extensión está entre las permitidas
						permitida = false;
						for(var i = 0; i < extensiones_permitidas.length; i++) 
							{
								if(extensiones_permitidas[i] == extension)
									{
										permitida = true;
										break;
									}
							}
						if(!permitida)
							{
								/*mierror = "Comprueba la extensión de los archivos a subir. \nSólo se pueden subir archivos con extensiones: " 
								+ extensiones_permitidas.join();*/
								ok=false;
							}
						else
							{
								ok=true;
								//submito!
								//alert ("Todo correcto. Voy a submitir el formulario.");
								//formulario.submit();
								return ok;
							}
					}
				//si estoy aqui es que no se ha podido submitir
				//alert(mierror);
				return ok;
			}
	
	function com_fecha(desde,hasta)
		{
			var dd=parseInt(desde.substr(0,2),10);
			var dm=parseInt(desde.substring(3,5),10)-1;
			var da=parseInt(desde.substring(6,10),10);
			var hd=parseInt(hasta.substring(0,2),10);
			var hm=parseInt(hasta.substring(3,5),10)-1;
			var ha=parseInt(hasta.substring(6,10),10);
			var fd=new Date();
			var fh=new Date();
			fd.setFullYear(da,dm,dd);
			fh.setFullYear(ha,hm,hd);
			
			if(fd<=fh)
				bl=true;
			else
				bl=false;
			
			return bl;
		}