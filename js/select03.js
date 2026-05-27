// JavaScript Document
	$(document).ready(function()
			{
				// Parametros para el combo
				$("#select1").change(function () 
					{
						$("#select1 option:selected").each(function ()
							{
								elegido=$(this).val();
								$.post("cambio_select.php", { elegido: elegido,tabla: 1 }, function(data)
									{
										$("#select2").html(data);
										$("#select2").change();
									});
							});
					});
					
				$("#select2").change(function () 
					{
						$("#select2 option:selected").each(function ()
							{
								elegido=$(this).val();
								$.post("cambio_select.php", { elegido: elegido,tabla: 2 }, function(data)
									{
										$("#select3").html(data);
									});
							});
					});	
			});