<?php
class MySQL
{
    private $conexion;
    private $total_consultas = 0;
    private $error;
    private $ultima_consulta;

    /*
     * Mapa de aliases: en el servidor QA el usuario qaseduc_sistema_personal
     * sólo tiene acceso a qaseduc_sistema_personal.
     * Se redirigen todas las BDs inaccesibles hasta que el servidor las habilite.
     */
    private static $db_alias = [
        'comun'    => 'sistema_personal',
        'base'     => 'sistema_personal',
        'personal' => 'sistema_personal',
    ];

    public function __construct($bd, $usuario, $pass)
    {
        $this->MySQL($bd, $usuario, $pass);
    }

    public function MySQL($bd, $usuario, $pass)
    {
        if (!isset($this->conexion)) {
            /* Aplicar alias de base de datos */
            if (isset(self::$db_alias[$bd])) {
                $bd = self::$db_alias[$bd];
            }

            try {
                $this->conexion = mysqli_connect('localhost', 'qaseduc_sistema_personal', 'Ingeniero86#', "qaseduc_" . $bd);
            } catch (\mysqli_sql_exception $e) {
                $this->error    = $e->getMessage();
                $this->conexion = null;
                return;
            }

            if (!$this->conexion || mysqli_connect_errno()) {
                $this->error    = mysqli_connect_error();
                $this->conexion = null;
                return;
            }
            mysqli_set_charset($this->conexion, 'utf8mb4');
        }
    }

    public function consulta($consulta)
    {
        if (!$this->conexion) return false;

        $this->total_consultas++;
        $resultado = mysqli_query($this->conexion, $consulta);
        if (!$resultado) {
            echo 'MySQL Error: ' . mysqli_error($this->conexion);
            exit;
        }
        if ($resultado instanceof mysqli_result) {
            $this->ultima_consulta = $resultado;
        }
        return $resultado;
    }

    public function fetch_array($consulta)
    {
        if (!$consulta) return null;
        return $consulta->fetch_array(MYSQLI_ASSOC);
    }

    public function num_rows($consulta)
    {
        if (!$consulta) return 0;
        return $consulta->num_rows;
    }

    public function getTotalConsultas()
    {
        return $this->total_consultas;
    }

    public function guardar($sql)
    {
        if (!$this->conexion) return -1;

        $bl        = 0;
        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado) {
            $bl = mysqli_errno($this->conexion);
        }
        return $bl;
    }

    /* Igual que consulta() pero devuelve false en error (no hace exit) */
    public function consultaSafe($consulta)
    {
        if (!$this->conexion) return false;

        $this->total_consultas++;
        $resultado = mysqli_query($this->conexion, $consulta);
        if (!$resultado) {
            $this->error = mysqli_error($this->conexion);
            return false;
        }
        if ($resultado instanceof mysqli_result) {
            $this->ultima_consulta = $resultado;
        }
        return $resultado;
    }

    public function escape($valor)
    {
        if (!$this->conexion) return addslashes((string)$valor);
        return mysqli_real_escape_string($this->conexion, (string)$valor);
    }

    public function columnExists($table, $column)
    {
        if (!$this->conexion) return false;

        $table  = trim((string)$table);
        $column = trim((string)$column);

        if ($table === '' || $column === '') return false;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) return false;

        $sql      = "SHOW COLUMNS FROM `{$table}` LIKE '" . mysqli_real_escape_string($this->conexion, $column) . "'";
        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado) return false;
        return mysqli_num_rows($resultado) > 0;
    }

    public function borrar($sql)
    {
        if (!$this->conexion) return;

        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado) {
            $this->error = mysqli_error($this->conexion);
        }
    }

    function CerrarConexion()
    {
        if (!$this->conexion) return true;

        if (!@mysqli_close($this->conexion)) {
            $this->error    = mysqli_error($this->conexion);
            return false;
        }
        $this->conexion = null;
        return true;
    }

    function LimpiarConsulta($consulta = null)
    {
        $resultado = $consulta ?: $this->ultima_consulta;

        if (!$resultado instanceof mysqli_result) return true;

        if (!@mysqli_free_result($resultado)) {
            if ($this->conexion) $this->error = mysqli_error($this->conexion);
            return false;
        }
        if ($resultado === $this->ultima_consulta) {
            $this->ultima_consulta = null;
        }
        return true;
    }

    public function getInsertId()
    {
        if (!$this->conexion) return 0;
        return mysqli_insert_id($this->conexion);
    }
}
?>
