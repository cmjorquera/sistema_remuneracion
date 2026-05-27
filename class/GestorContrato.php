<?php


class GestionContrato {
    private $db_personal;
    private $db_comun;
    private $db_base;
    private $funciones;
    public $errores = [];

    public function __construct($db_personal, $db_comun, $db_base, $funciones) {
        $this->db_personal = $db_personal;
        $this->db_comun    = $db_comun;
        $this->db_base     = $db_base;
        $this->funciones   = $funciones;
    }

    public function getConfiguracionEtiquetas() {
        $config = [];
        $res = $this->db_personal->consulta("SELECT campo, tabla, campo_tabla, bd FROM campo");
        while ($row = $this->db_personal->fetch_array($res)) {
            $clave = '[' . $row['campo'] . ']';
            $config[$clave] = [
                'tabla'   => $row['tabla'],
                'columna' => $row['campo_tabla'],
                'bd'      => $row['bd']
            ];
        }
        return $config;
    }

    public function obtenerValorEtiqueta($etiqueta, $id_funcionario, &$mostrarHorario) {
        if ($etiqueta === '[horario]') {
            $mostrarHorario = true;
            return '';
        }
        if ($etiqueta === '[numeral]') {
            return '[numeral]';
        }

        $conf = $this->getConfiguracionEtiquetas()[$etiqueta] ?? null;
        if (!$conf) {
            return "<error>SIN-CONFIG-" . strtoupper(str_replace(['[', ']'], '', $etiqueta)) . "</error>";
        }

        $tabla   = $conf['tabla'];
        $columna = $conf['columna'];
        $bd      = $conf['bd'];

        $conexion = $bd === 'base' ? $this->db_base : ($bd === 'comun' ? $this->db_comun : $this->db_personal);
        $res = $conexion->consulta("SELECT * FROM $tabla WHERE id_funcionario = $id_funcionario LIMIT 1");
        $row = $conexion->fetch_array($res);

        if (!$row || !isset($row[$columna])) {
            return "<error>SIN-" . strtoupper(str_replace(['[', ']'], '', $etiqueta)) . "</error>";
        }

        return $row[$columna];
    }

    public function reemplazarEtiquetasDesdeTexto($texto, $id_funcionario, &$mostrarHorario) {
        preg_match_all('/\[(.*?)\]/', $texto, $matches);
        foreach ($matches[0] as $etiqueta) {
            $valor = $this->obtenerValorEtiqueta($etiqueta, $id_funcionario, $mostrarHorario);
            $texto = str_replace($etiqueta, $valor, $texto);
        }
        return $texto;
    }

    public function obtenerArticulosProcesados($id_funcionario, &$mostrarHorario) {
        $procesados = [];

        $resContrato = $this->db_personal->consulta("SELECT id_contrato FROM funcionario_contrato WHERE id_funcionario = $id_funcionario");
        $contrato = $this->db_personal->fetch_array($resContrato);
        if (!$contrato) return [];

        $id_contrato = intval($contrato['id_contrato']);

        $numerales = [];
        $res_ord = $this->db_personal->consulta("SELECT id, nombre_ordinal FROM articulo_ordinales ORDER BY id ASC");
        while ($ord = $this->db_personal->fetch_array($res_ord)) {
            $numerales[$ord['id']] = strtoupper(utf8_decode($ord['nombre_ordinal']));
        }

        $resArt = $this->db_personal->consulta("
            SELECT a.texto, a.bloque
            FROM contrato_articulo ca
            INNER JOIN articulo a ON a.id_articulo = ca.id_articulo
            WHERE ca.id_contrato = $id_contrato
            ORDER BY a.bloque ASC, ca.orden ASC
        ");

        $num = 1;
        while ($row = $this->db_personal->fetch_array($resArt)) {
            $original = $row['texto'];
            $modificado = $original;

            if (strpos($modificado, '[numeral]') !== false) {
                $modificado = str_replace('[numeral]', $numerales[$num] ?? "SIN-ORDINAL", $modificado);
                $num++;
            }

            $modificado = $this->reemplazarEtiquetasDesdeTexto($modificado, $id_funcionario, $mostrarHorario);
            $procesados[] = ['original' => $original, 'texto' => $modificado];
        }

        return $procesados;
    }

    
    
    
    
    public function obtenerHorario($id_funcionario, $ano = null) {
        $ano = $ano ?: date("Y");
        $horarios = [];
        $res = $this->db_personal->consulta("
            SELECT dia, m_inicio, m_fin, t_inicio, t_fin 
            FROM funcionario_horario 
            WHERE id_funcionario = $id_funcionario AND ano = $ano 
            ORDER BY dia ASC
        ");
        while ($row = $this->db_personal->fetch_array($res)) {
            $horarios[$row['dia']] = $row;
        }
        return $horarios;
    }

    
    

    private function formatearFecha($fecha) {
        return intval(substr($fecha, 0, 2)) . utf8_decode('°') . ' de ' .
               substr($fecha, 3, -5) . ' de ' .
               substr($fecha, -4);
    }

    private function fetch($query, $errorMsg = null) {
        $res = $this->db_personal->consulta($query);
        $row = $this->db_personal->fetch_array($res);
        if (!$row && $errorMsg) $this->errores[] = $errorMsg;
        return $row ?: null;
    }

    private function verificarCampo($valor, $mensaje) {
        if (empty($valor) && !in_array($mensaje, $this->errores)) {
            $this->errores[] = $mensaje;
        }
    }
}