<?php
require_once __DIR__ . '/class/mysql.php';
$db = new MySQL('sistema_personal', '', '');
$db->guardar("UPDATE colegio SET color_principal='#0f2d52', color_secundario='#22c55e' WHERE id_colegio=15");
echo 'Colores de SEDUC (id_colegio=15) actualizados correctamente.';
