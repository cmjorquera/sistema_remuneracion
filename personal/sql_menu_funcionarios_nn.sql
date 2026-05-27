-- Agrega acceso lateral para Funcionarios NN/provisorios.
-- Ejecutar en la base personasseduc_personal si el menu se carga desde BD.

INSERT INTO menu_v (id_menu_v, id_menu_h, nivel_1, nivel_2, nivel_3, menu, icono, pagina)
SELECT 221, 1, 4, 0, 0, 'Lista Personal NN', 'user-secret', 'personal/personal_lista.php?provisorio=1'
WHERE NOT EXISTS (
	SELECT 1
	FROM menu_v
	WHERE pagina = 'personal/personal_lista.php?provisorio=1'
);
	