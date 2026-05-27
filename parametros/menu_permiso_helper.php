<?php

function pm_h(string $valor): string {
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function pm_clave_permiso_menu_v(array $row): string {
    return 'MENU_V_ID_' . (int)$row['id_menu_v'];
}

function pm_obtener_menu_h($db): array {
    $lista = [];
    $c = $db->consulta('SELECT * FROM menu_h ORDER BY orden, id_menu_h');
    while ($row = $db->fetch_array($c)) {
        $lista[(int)$row['id_menu_h']] = $row;
    }
    $db->LimpiarConsulta();
    return $lista;
}

function pm_obtener_menu_v_arbol($db): array {
    $arbol = [];
    $c = $db->consulta('SELECT * FROM menu_v ORDER BY id_menu_h, nivel_1, nivel_2, nivel_3, id_menu_v');
    while ($row = $db->fetch_array($c)) {
        $id_menu_h = (int)$row['id_menu_h'];
        $nivel_1   = (int)$row['nivel_1'];
        $nivel_2   = (int)$row['nivel_2'];
        $nivel_3   = (int)$row['nivel_3'];
        $blank_node = ['row' => null, 'children' => []];

        if (!isset($arbol[$id_menu_h])) {
            $arbol[$id_menu_h] = ['items' => []];
        }

        if ($nivel_2 === 0 && $nivel_3 === 0) {
            $arbol[$id_menu_h]['items'][$nivel_1] = ['row' => $row, 'children' => []];
            continue;
        }

        if (!isset($arbol[$id_menu_h]['items'][$nivel_1])) {
            $arbol[$id_menu_h]['items'][$nivel_1] = ['row' => ['id_menu_v' => 0, 'menu' => 'Nivel 1', 'icono' => '', 'pagina' => '#', 'id_menu_h' => $id_menu_h, 'nivel_1' => $nivel_1, 'nivel_2' => 0, 'nivel_3' => 0], 'children' => []];
        }

        if ($nivel_2 !== 0 && $nivel_3 === 0) {
            $arbol[$id_menu_h]['items'][$nivel_1]['children'][$nivel_2] = ['row' => $row, 'children' => []];
            continue;
        }

        if (!isset($arbol[$id_menu_h]['items'][$nivel_1]['children'][$nivel_2])) {
            $arbol[$id_menu_h]['items'][$nivel_1]['children'][$nivel_2] = ['row' => ['id_menu_v' => 0, 'menu' => 'Nivel 2', 'icono' => '', 'pagina' => '#', 'id_menu_h' => $id_menu_h, 'nivel_1' => $nivel_1, 'nivel_2' => $nivel_2, 'nivel_3' => 0], 'children' => []];
        }

        $arbol[$id_menu_h]['items'][$nivel_1]['children'][$nivel_2]['children'][] = ['row' => $row, 'children' => []];
    }
    $db->LimpiarConsulta();
    return $arbol;
}

function pm_flatten_menu_v_rows(array $arbol): array {
    $filas = [];
    foreach ($arbol as $bloque) {
        foreach ($bloque['items'] as $item1) {
            if (isset($item1['row']['id_menu_v']) && (int)$item1['row']['id_menu_v'] > 0) {
                $filas[(int)$item1['row']['id_menu_v']] = $item1['row'];
            }
            foreach ($item1['children'] as $item2) {
                if (isset($item2['row']['id_menu_v']) && (int)$item2['row']['id_menu_v'] > 0) {
                    $filas[(int)$item2['row']['id_menu_v']] = $item2['row'];
                }
                foreach ($item2['children'] as $item3) {
                    if (isset($item3['row']['id_menu_v']) && (int)$item3['row']['id_menu_v'] > 0) {
                        $filas[(int)$item3['row']['id_menu_v']] = $item3['row'];
                    }
                }
            }
        }
    }
    return $filas;
}

function pm_obtener_usuario_por_id($db, int $id_usuario): ?array {
    $c = $db->consulta("SELECT * FROM usuario WHERE id_usuario = '$id_usuario' LIMIT 1");
    $fila = $db->num_rows($c) === 1 ? $db->fetch_array($c) : null;
    $db->LimpiarConsulta();
    return $fila;
}

function pm_obtener_menu_v_usuario($db, int $id_usuario): array {
    $mapa = [];
    $c = $db->consulta("SELECT id_menu_v, permiso FROM menu_v_usu WHERE id_usuario = '$id_usuario'");
    while ($row = $db->fetch_array($c)) {
        $mapa[(int)$row['id_menu_v']] = (int)$row['permiso'] === 1 ? 'si' : 'no';
    }
    $db->LimpiarConsulta();
    return $mapa;
}

function pm_obtener_ids_menu_h_usuario($db, int $id_usuario): array {
    $ids = [];
    $c = $db->consulta("SELECT * FROM menu_h_usu WHERE id_usuario = '$id_usuario' LIMIT 1");
    if ($db->num_rows($c) === 1) {
        $row = $db->fetch_array($c);
        for ($i = 1; $i <= 20; $i++) {
            $campo = 'm' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            if (isset($row[$campo]) && (int)$row[$campo] === 1) {
                $ids[] = $i;
            }
        }
    }
    $db->LimpiarConsulta();
    return $ids;
}

function pm_obtener_ids_usuarios_tipo($db, int $id_usuario_tipo, int $id_colegio): array {
    $ids = [];
    $sql = "SELECT id_usuario FROM usuario WHERE id_usuario_tipo = '$id_usuario_tipo'";
    if ($id_colegio > 0) {
        $sql .= " AND id_colegio = '$id_colegio'";
    }
    $sql .= ' ORDER BY nombre, usuario';
    $c = $db->consulta($sql);
    while ($row = $db->fetch_array($c)) {
        $ids[] = (int)$row['id_usuario'];
    }
    $db->LimpiarConsulta();
    return $ids;
}

function pm_obtener_mapa_permiso_ids($db, array $menu_v_rows): array {
    $mapa = [];
    if (count($menu_v_rows) === 0) return $mapa;
    $claves = [];
    foreach ($menu_v_rows as $row) {
        $claves[] = "'" . $db->escape(pm_clave_permiso_menu_v($row)) . "'";
    }
    $c = $db->consulta('SELECT id_permiso, nom_permiso FROM permiso WHERE nom_permiso IN (' . implode(',', $claves) . ')');
    while ($row = $db->fetch_array($c)) {
        $mapa[$row['nom_permiso']] = (int)$row['id_permiso'];
    }
    $db->LimpiarConsulta();
    return $mapa;
}

function pm_obtener_estados_menu_v_usuario($db, int $id_usuario, int $id_colegio, array $menu_v_rows, array $permiso_ids): array {
    $estados = [];
    $ids_permiso    = array_values($permiso_ids);
    $estado_permiso = [];
    $usuario        = pm_obtener_usuario_por_id($db, $id_usuario);
    $menu_v_base    = $usuario ? pm_obtener_menu_v_usuario($db, $id_usuario) : [];

    if (count($ids_permiso) > 0) {
        $sql = "SELECT id_permiso, permiso FROM permiso_usuario WHERE id_usuario = '$id_usuario' AND id_colegio = '$id_colegio' AND id_permiso IN (" . implode(',', $ids_permiso) . ')';
        $c = $db->consulta($sql);
        while ($row = $db->fetch_array($c)) {
            $estado_permiso[(int)$row['id_permiso']] = $row['permiso'];
        }
        $db->LimpiarConsulta();
    }

    foreach ($menu_v_rows as $id_menu_v => $row) {
        $clave = pm_clave_permiso_menu_v($row);
        if (!isset($permiso_ids[$clave])) {
            $estados[$id_menu_v] = isset($menu_v_base[$id_menu_v]) ? ($menu_v_base[$id_menu_v] === 'si' ? 'yes' : 'no') : 'yes';
            continue;
        }
        $id_permiso = (int)$permiso_ids[$clave];
        if (isset($estado_permiso[$id_permiso])) {
            $estados[$id_menu_v] = $estado_permiso[$id_permiso] === 'si' ? 'yes' : 'no';
            continue;
        }
        $estados[$id_menu_v] = isset($menu_v_base[$id_menu_v]) ? ($menu_v_base[$id_menu_v] === 'si' ? 'yes' : 'no') : 'no';
    }
    return $estados;
}

function pm_guardar_menu_h_usuario($db, int $id_usuario, array $menu_h_seleccionados): void {
    $menu_h_seleccionados = array_map('intval', $menu_h_seleccionados);
    $c = $db->consulta("SELECT id_usuario FROM menu_h_usu WHERE id_usuario = '$id_usuario' LIMIT 1");
    $existe = $db->num_rows($c) === 1;
    $db->LimpiarConsulta();

    $campos = $set = $vals_arr = [];
    for ($i = 1; $i <= 20; $i++) {
        $campo = 'm' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $val   = in_array($i, $menu_h_seleccionados) ? 1 : 0;
        $campos[]    = $campo;
        $set[]       = "$campo = $val";
        $vals_arr[]  = $val;
    }

    if ($existe) {
        $db->guardar('UPDATE menu_h_usu SET ' . implode(', ', $set) . " WHERE id_usuario = '$id_usuario' LIMIT 1");
    } else {
        $cols = 'id_usuario,' . implode(',', $campos);
        $vals = "'$id_usuario'," . implode(',', array_map('intval', $vals_arr));
        $db->guardar("INSERT INTO menu_h_usu ($cols) VALUES ($vals)");
    }
}

function pm_guardar_menu_v_usuario($db, int $id_usuario, array $seleccionados_menu_v, array $menu_v_rows): void {
    $seleccionados_menu_v = array_map('intval', $seleccionados_menu_v);
    $existentes = [];
    $c = $db->consulta("SELECT id_menu_v_usu, id_menu_v FROM menu_v_usu WHERE id_usuario = '$id_usuario'");
    while ($row = $db->fetch_array($c)) {
        $existentes[(int)$row['id_menu_v']] = (int)$row['id_menu_v_usu'];
    }
    $db->LimpiarConsulta();

    foreach ($menu_v_rows as $id_menu_v => $row) {
        $valor = in_array((int)$id_menu_v, $seleccionados_menu_v) ? 1 : 0;
        if (isset($existentes[(int)$id_menu_v])) {
            $db->guardar('UPDATE menu_v_usu SET permiso = ' . $valor . " WHERE id_menu_v_usu = '" . $existentes[(int)$id_menu_v] . "' LIMIT 1");
        } else {
            $db->guardar("INSERT INTO menu_v_usu (id_usuario, id_menu_v, permiso) VALUES ('$id_usuario', '" . (int)$id_menu_v . "', $valor)");
        }
    }
}
