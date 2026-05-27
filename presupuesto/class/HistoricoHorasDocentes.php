<?php
// |--------------------------------------------------------------------------
// | TABLAS INVOLUCRADAS INDIRECTAMENTE
// |--------------------------------------------------------------------------
// | A través de la clase HistoricoHorasDocentes, este módulo puede trabajar con:
// |
// | - historico_datos_funcionarios
// | - clasificacion_docente
// | - horas_lectivas_docente
// | - horas_no_lectivas_docente
// | - horas_tecnico_pedagogicas_docente
// | - horas_no_docentes_docente
// | - funcionario
// | - funcionario_colegio
// | - colegio
// | - departamentos / asignaturas / centros de costo, según filtros disponibles

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../class/mysql.php';

class HistoricoHorasDocentes
{
    /*
    |--------------------------------------------------------------------------
    | CLASE HISTORICO DE HORAS DOCENTES
    |--------------------------------------------------------------------------
    | Esta clase pertenece al modulo historico de presupuesto y es utilizada por
    | presupuesto/historico.php para centralizar filtros, permisos y consultas
    | del historico de horas docentes.
    |
    | Tabla principal:
    | - historico_datos_funcionarios
    |
    | Tablas relacionadas:
    | - clasificacion_docente
    | - horas_lectivas_docente
    | - horas_no_lectivas_docente
    | - horas_tecnico_pedagogicas_docente
    | - horas_no_docentes_docente
    | - funcionario
    | - funcionario_colegio
    | - colegio
    | - meses
    | - centros de costo / departamentos, segun los filtros disponibles
    |--------------------------------------------------------------------------
    */
    const CCOSTO_DEFAULT = 2811;

    protected $db;
    protected $idColegioSesion;
    protected $esSuperadmin;
    protected $meses;

    protected function sqlNombreFuncionario($alias = 'f')
    {
        return "TRIM(CONCAT_WS(' ', NULLIF(TRIM({$alias}.nombre), ''), NULLIF(TRIM({$alias}.ape_paterno), ''), NULLIF(TRIM({$alias}.ape_materno), '')))";
    }

    /*
    |--------------------------------------------------------------------------
    | CONSTRUCTOR
    |--------------------------------------------------------------------------
    | Inicializa la conexion a base de datos, configura la codificacion y obtiene
    | el colegio asociado a la sesion activa.
    |
    | Uso:
    | - Define id_colegio desde $_SESSION.
    | - Define si el usuario es superadmin.
    | - La regla de superadmin corresponde a id_colegio = 15.
    | - Carga los meses desde la tabla meses, evitando depender de arreglos
    |   hardcodeados cuando existe la tabla parametrica.
    |
    | Retorna:
    | - No retorna valor; deja la instancia preparada para consultar historicos.
    |--------------------------------------------------------------------------
    */
    public function __construct()
    {
        $this->db = new MySQL('personal', '', '');
        $this->db->consulta("SET NAMES 'utf8mb4'");

        $this->idColegioSesion = isset($_SESSION['id_colegio']) ? (int)$_SESSION['id_colegio'] : 0;
        $idUsuarioTipo = 0;
        if (isset($_SESSION['id_usuario_tipo'])) {
            $idUsuarioTipo = (int)$_SESSION['id_usuario_tipo'];
        } elseif (isset($_SESSION['idusuario_tipo'])) {
            $idUsuarioTipo = (int)$_SESSION['idusuario_tipo'];
        }
        $this->esSuperadmin = ($this->idColegioSesion === 15 || $idUsuarioTipo === 1);
        $this->meses = $this->getMeses();
    }

    /*
    |--------------------------------------------------------------------------
    | ES SUPERADMIN
    |--------------------------------------------------------------------------
    | Indica si el usuario activo puede consultar informacion de todos los
    | colegios del historico.
    |
    | Uso:
    | - La regla vigente considera superadmin al usuario con id_colegio = 15.
    | - Se utiliza para decidir si corresponde aplicar restricciones por colegio.
    |
    | Retorna:
    | - Booleano con el estado de superadmin.
    |--------------------------------------------------------------------------
    */
    public function esSuperadmin()
    {
        return $this->esSuperadmin;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER COLEGIO DE SESION
    |--------------------------------------------------------------------------
    | Entrega el id_colegio guardado en la sesion activa.
    |
    | Uso:
    | - Permite limitar consultas para usuarios no superadmin.
    | - Sirve como valor base para filtros de colegio.
    |
    | Retorna:
    | - Entero con el id_colegio de la sesion.
    |--------------------------------------------------------------------------
    */
    public function getIdColegioSesion()
    {
        return $this->idColegioSesion;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER MESES
    |--------------------------------------------------------------------------
    | Consulta la tabla meses para obtener el catalogo parametrico usado por los
    | filtros, selectores, graficos y etiquetas del historico.
    |
    | Uso:
    | - Lee id_mes, nombre, nombre_corto y orden desde la tabla meses.
    | - Mantiene el retorno como arreglo id_mes => nombre para compatibilidad con
    |   el codigo actual de presupuesto/historico.php.
    |
    | Retorna:
    | - Arreglo asociativo de meses, indexado por id_mes.
    |--------------------------------------------------------------------------
    */
    public function getMeses()
    {
        $meses = array();
        $sql = "
            SELECT id_mes, nombre, nombre_corto, orden
            FROM meses
            ORDER BY orden ASC
        ";
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $idMes = isset($row['id_mes']) ? (int)$row['id_mes'] : 0;
            if ($idMes > 0) {
                $meses[$idMes] = (string)$row['nombre'];
            }
        }

        return $meses;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER MESES DISPONIBLES
    |--------------------------------------------------------------------------
    | Determina que meses tienen informacion historica para los filtros vigentes,
    | tomando el nombre y orden desde la tabla meses.
    |
    | Uso:
    | - Consulta historico_datos_funcionarios para detectar meses con datos.
    | - Une contra meses para respetar el catalogo y su orden parametrico.
    | - Conserva los filtros de ano, colegio, centro de costo y demas criterios
    |   aplicados por buildWhereHistorico().
    |
    | Retorna:
    | - Arreglo de id_mes compatible con los selectores existentes.
    |--------------------------------------------------------------------------
    */
    public function getMesesDisponibles($filters)
    {
        $ano = isset($filters['ano']) ? (int)$filters['ano'] : (int)date('Y');
        $anoActual = (int)date('Y');
        $mesActual = (int)date('n');
        $mesMaximo = ($ano === $anoActual) ? $mesActual : 12;

        if ($ano > $anoActual) {
            return array();
        }

        $where = $this->buildWhereHistorico($filters, 'h', false, array('mes', 'id_funcionario', 'id_departamento'));
        $sql = "
            SELECT DISTINCT
                m.id_mes,
                m.nombre,
                m.nombre_corto,
                m.orden
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            {$where}
            AND h.ano = {$ano}
            ORDER BY m.orden ASC
        ";

        $mesesConDatos = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $mes = (int)$row['id_mes'];
            if ($mes >= 1 && $mes <= $mesMaximo) {
                $mesesConDatos[] = $mes;
            }
        }

        if ($ano === $anoActual && isset($this->meses[$mesActual]) && !in_array($mesActual, $mesesConDatos, true)) {
            $mesesConDatos[] = $mesActual;
            sort($mesesConDatos);
        }

        $mesSeleccionado = isset($filters['mes']) ? (int)$filters['mes'] : 0;
        if ($mesSeleccionado >= 1 && $mesSeleccionado <= $mesMaximo && isset($this->meses[$mesSeleccionado]) && !in_array($mesSeleccionado, $mesesConDatos, true)) {
            $mesesConDatos[] = $mesSeleccionado;
            sort($mesesConDatos);
        }

        if (!empty($mesesConDatos)) {
            return $mesesConDatos;
        }

        $meses = array();
        foreach ($this->meses as $mes => $nombreMes) {
            if ((int)$mes <= $mesMaximo) {
                $meses[] = (int)$mes;
            }
        }

        return $meses;
    }

    /*
    |--------------------------------------------------------------------------
    | SANITIZAR FILTROS
    |--------------------------------------------------------------------------
    | Normaliza los parametros recibidos desde la interfaz para evitar valores
    | fuera de rango en las consultas del historico.
    |
    | Uso:
    | - Valida ano, mes, colegio, funcionario, departamento, centro de costo y tab.
    | - Si el usuario no es superadmin, fuerza el colegio de la sesion.
    |
    | Retorna:
    | - Arreglo de filtros listo para ser usado por las consultas de la clase.
    |--------------------------------------------------------------------------
    */
    public function sanitizeFilters($source)
    {
        $anoActual = (int)date('Y');
        $mesActual = (int)date('n');
        $sourceTieneAno = isset($source['ano']) && (string)$source['ano'] !== '';
        $sourceTieneMes = isset($source['mes']) && (string)$source['mes'] !== '';

        $ano = $sourceTieneAno ? (int)$source['ano'] : $anoActual;
        if (!$sourceTieneAno && !$sourceTieneMes && $mesActual === 1) {
            $ano = $anoActual - 1;
        }
        if ($ano < 2020 || $ano > ($anoActual + 5)) {
            $ano = $anoActual;
        }

        $mes = $sourceTieneMes ? (int)$source['mes'] : 0;
        if ($mes < 1 || $mes > 12) {
            if ($ano === $anoActual) {
                $mes = ($mesActual > 1) ? $mesActual - 1 : 1;
            } else {
                $mes = 12;
            }
        }

        $idCcosto = self::CCOSTO_DEFAULT;

        $idColegio = isset($source['id_colegio']) ? (int)$source['id_colegio'] : 0;
        // Permisos por colegio: el superadmin (id_colegio = 15) puede consultar todos los colegios;
        // los demas usuarios quedan limitados al colegio guardado en sesion.
        if ($this->esSuperadmin) {
            if ($idColegio < 0) {
                $idColegio = 0;
            }
        } else {
            $idColegio = $this->idColegioSesion;
        }

        $idFuncionario = isset($source['id_funcionario']) ? (int)$source['id_funcionario'] : 0;
        if ($idFuncionario < 0) {
            $idFuncionario = 0;
        }

        $idDepartamento = isset($source['id_departamento']) ? (int)$source['id_departamento'] : 0;
        if ($idDepartamento < 0) {
            $idDepartamento = 0;
        }

        $tab = isset($source['tab']) ? trim((string)$source['tab']) : 'resumen';
        $tabsValidos = array('resumen', 'datos_generales', 'detalle', 'cambios', 'desglose', 'funcionario', 'departamento', 'colegio', 'contratos');
        if (!in_array($tab, $tabsValidos, true)) {
            $tab = 'resumen';
        }

        return array(
            'ano' => $ano,
            'mes' => $mes,
            'id_colegio' => $idColegio,
            'id_funcionario' => $idFuncionario,
            'id_departamento' => $idDepartamento,
            'id_ccosto' => $idCcosto,
            'tab' => $tab,
        );
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER ANOS DISPONIBLES
    |--------------------------------------------------------------------------
    | Lista los anos existentes en la tabla historico_datos_funcionarios para
    | alimentar el selector de periodo.
    |
    | Uso:
    | - Consulta anos distintos registrados en el historico.
    | - Entrega un rango basico alrededor del ano actual si no hay datos.
    |
    | Retorna:
    | - Arreglo de anos ordenados de forma descendente.
    |--------------------------------------------------------------------------
    */
    public function getAniosDisponibles()
    {
        $anios = array();
        $sql = "SELECT DISTINCT ano FROM historico_datos_funcionarios ORDER BY ano DESC";
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $anios[] = (int)$row['ano'];
        }

        if (empty($anios)) {
            $actual = (int)date('Y');
            $anios = array($actual - 1, $actual, $actual + 1);
        }

        return $anios;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER COLEGIOS DISPONIBLES
    |--------------------------------------------------------------------------
    | Obtiene los colegios activos que pueden mostrarse en filtros y vistas del
    | modulo historico.
    |
    | Uso:
    | - Lista colegios con estado activo.
    | - El control efectivo de permisos se aplica en los filtros y consultas.
    |
    | Retorna:
    | - Arreglo de colegios con id_colegio y nom_colegio.
    |--------------------------------------------------------------------------
    */
    public function getColegiosDisponibles()
    {
        $colegios = array();
        $sql = "
            SELECT id_colegio, nom_colegio
            FROM colegio WHERE estado = 1
            ORDER BY nom_colegio ASC
        ";
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $colegios[] = array(
                'id_colegio' => (int)$row['id_colegio'],
                'nom_colegio' => (string)$row['nom_colegio'],
            );
        }

        return $colegios;
    }

    public function obtenerColegiosDisponibles()
    {
        return $this->getColegiosDisponibles();
    }

    public function obtenerNombreColegio($id_colegio)
    {
        $idColegio = (int)$id_colegio;
        if ($idColegio <= 0) {
            return '';
        }

        $row = $this->queryOne("
            SELECT nom_colegio
            FROM colegio
            WHERE id_colegio = {$idColegio}
            LIMIT 1
        ");

        return isset($row['nom_colegio']) ? (string)$row['nom_colegio'] : 'Colegio ' . $idColegio;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER CENTROS DE COSTO DISPONIBLES
    |--------------------------------------------------------------------------
    | Lista centros de costo presentes en los datos historicos para alimentar el
    | filtro correspondiente.
    |
    | Uso:
    | - Incluye la opcion Todos.
    | - Usa ccosto cuando existe informacion descriptiva asociada.
    |
    | Retorna:
    | - Arreglo de opciones de centro de costo.
    |--------------------------------------------------------------------------
    */
    public function getCentrosCostoDisponibles()
    {
        $opciones = array(
            0 => array(
                'id_ccosto' => 0,
                'nom_ccosto' => 'Todos',
                'nom_corto' => 'Todos',
            ),
        );
        $sql = "
            SELECT DISTINCT
                h.id_ccosto,
                c.nom_ccosto,
                c.nom_corto
            FROM historico_datos_funcionarios h
            LEFT JOIN ccosto c
                ON c.id_ccosto = h.id_ccosto
            WHERE h.id_ccosto IS NOT NULL
            ORDER BY h.id_ccosto ASC
        ";
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $valor = (int)$row['id_ccosto'];
            if ($valor > 0) {
                $nombre = isset($row['nom_ccosto']) ? trim((string)$row['nom_ccosto']) : '';
                $corto = isset($row['nom_corto']) ? trim((string)$row['nom_corto']) : '';
                if ($nombre === '' && $corto !== '') {
                    $nombre = $corto;
                }
                if ($nombre === '') {
                    $nombre = 'Centro de costo';
                }
                $opciones[$valor] = array(
                    'id_ccosto' => $valor,
                    'nom_ccosto' => $nombre,
                    'nom_corto' => $corto,
                );
            }
        }

        if (count($opciones) === 1 && !isset($opciones[self::CCOSTO_DEFAULT])) {
            $opciones[self::CCOSTO_DEFAULT] = array(
                'id_ccosto' => self::CCOSTO_DEFAULT,
                'nom_ccosto' => 'Docente',
                'nom_corto' => 'Docente',
            );
        }

        ksort($opciones);
        return array_values($opciones);
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER MESES COMO ARREGLO
    |--------------------------------------------------------------------------
    | Entrega el catalogo de meses cargado desde la tabla meses en el formato
    | utilizado historicamente por la clase.
    |
    | Uso:
    | - Mantiene compatibilidad con codigo existente que espera id_mes => nombre.
    | - Evita exponer arreglos hardcodeados.
    |
    | Retorna:
    | - Arreglo asociativo de meses.
    |--------------------------------------------------------------------------
    */
    public function obtenerMesesArray()
    {
        return $this->meses;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER FUNCIONARIOS BASE PARA SNAPSHOT
    |--------------------------------------------------------------------------
    | Busca los funcionarios docentes que forman la base esperada para crear o
    | validar una fotografia mensual del historico.
    |
    | Uso:
    | - Respeta el colegio administrable segun permisos.
    | - Toma la base desde clasificacion_docente para el ano indicado.
    |
    | Retorna:
    | - Arreglo de funcionarios base con colegio y nombre completo.
    |--------------------------------------------------------------------------
    */
    public function obtenerFuncionariosBaseParaSnapshot($id_colegio = null, $ano = null)
    {
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $ano = $ano !== null ? (int)$ano : (int)date('Y');
        $whereColegio = $idColegio > 0 ? ' AND cd.id_colegio = ' . $idColegio : '';
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');

        $sql = "
            SELECT DISTINCT
                cd.id_funcionario,
                cd.id_colegio,
                {$nombreFuncionarioSql} AS funcionario
            FROM clasificacion_docente cd
            INNER JOIN funcionario_colegio fc
                ON fc.id_funcionario = cd.id_funcionario
               AND fc.id_colegio = cd.id_colegio
               AND fc.vigente = 'si'
            INNER JOIN funcionario f
                ON f.id_funcionario = cd.id_funcionario
            WHERE cd.ano = {$ano}
              {$whereColegio}
            ORDER BY funcionario ASC, cd.id_funcionario ASC
        ";

        return $this->queryAll($sql);
    }

    /*
    |--------------------------------------------------------------------------
    | CONTAR SNAPSHOT
    |--------------------------------------------------------------------------
    | Cuenta funcionarios historificados para un colegio, ano y mes especificos.
    |
    | Uso:
    | - Valida que el periodo sea consistente.
    | - Aplica el colegio administrable de acuerdo con la sesion.
    |
    | Retorna:
    | - Total de funcionarios distintos registrados en el snapshot.
    |--------------------------------------------------------------------------
    */
    public function contarSnapshot($ano, $mes, $id_colegio = null, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND id_colegio = ' . $idColegio : '';

        if ($ano <= 0 || $mes < 1 || $mes > 12) {
            return 0;
        }

        $sql = "
            SELECT COUNT(DISTINCT id_funcionario) AS total
            FROM historico_datos_funcionarios
            WHERE ano = {$ano}
              AND mes = {$mes}
              AND id_ccosto = {$idCcosto}
              {$whereColegio}
        ";
        $row = $this->queryOne($sql);
        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER RESUMEN DE SNAPSHOTS
    |--------------------------------------------------------------------------
    | Construye el estado mensual de las fotografias historicas disponibles para
    | un ano y colegio.
    |
    | Uso:
    | - Compara funcionarios esperados contra funcionarios historificados.
    | - Clasifica cada mes como completo, parcial o sin foto.
    |
    | Retorna:
    | - Arreglo con tarjetas resumen y detalle mensual de snapshots.
    |--------------------------------------------------------------------------
    */
    public function obtenerResumenSnapshots($ano, $id_colegio = null)
    {
        return $this->obtenerResumenAdminHistorico($ano, $id_colegio, self::CCOSTO_DEFAULT);
    }

    public function obtenerResumenAdminHistorico($ano, $id_colegio = null, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        if ($ano <= 0) {
            $ano = (int)date('Y');
        }

        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND h.id_colegio = ' . $idColegio : '';

        $sql = "
            SELECT
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                COUNT(DISTINCT h.id_funcionario) AS funcionarios,
                MIN(h.created_at) AS primera_carga,
                MAX(COALESCE(h.updated_at, h.created_at)) AS ultima_actualizacion
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            WHERE h.ano = {$ano}
              AND h.id_ccosto = {$idCcosto}
              {$whereColegio}
            GROUP BY h.mes, m.nombre, m.nombre_corto, m.orden
            ORDER BY m.orden ASC
        ";

        $porMes = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $porMes[(int)$row['mes']] = $row;
        }

        $rows = array();
        $mesesConFoto = array();
        $mesesPendientes = array();
        $totalHistoricos = $this->contarFuncionariosHistoricos($ano, $idColegio, $idCcosto);
        $ultimaFoto = $this->obtenerUltimaFoto($ano, $idColegio, $idCcosto);

        foreach ($this->meses as $numeroMes => $nombreMes) {
            $info = isset($porMes[$numeroMes]) ? $porMes[$numeroMes] : array();
            $funcionarios = isset($info['funcionarios']) ? (int)$info['funcionarios'] : 0;
            $estado = $funcionarios > 0 ? 'cargado' : 'sin_foto';

            if ($funcionarios > 0) {
                $mesesConFoto[] = isset($info['nombre_mes']) ? (string)$info['nombre_mes'] : $nombreMes;
            } else {
                $mesesPendientes[] = $nombreMes;
            }

            $rows[] = array(
                'ano' => $ano,
                'mes' => $numeroMes,
                'mes_nombre' => isset($info['nombre_mes']) ? (string)$info['nombre_mes'] : $nombreMes,
                'nombre_mes' => isset($info['nombre_mes']) ? (string)$info['nombre_mes'] : $nombreMes,
                'nombre_corto' => isset($info['nombre_corto']) ? (string)$info['nombre_corto'] : '',
                'funcionarios' => $funcionarios,
                'primera_carga' => isset($info['primera_carga']) ? (string)$info['primera_carga'] : '',
                'ultima_actualizacion' => isset($info['ultima_actualizacion']) ? (string)$info['ultima_actualizacion'] : '',
                'estado' => $estado,
            );
        }

        return array(
            'cards' => array(
                'meses_con_foto' => implode(', ', $mesesConFoto),
                'total_funcionarios_historicos' => $totalHistoricos,
                'ultima_foto' => $ultimaFoto,
                'meses_pendientes' => implode(', ', $mesesPendientes),
            ),
            'meses' => $rows,
        );
    }

    public function obtenerEstadoCronMensual($id_colegio = null, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $periodoEsperado = new DateTime('first day of last month');
        $anoEsperado = (int)$periodoEsperado->format('Y');
        $mesEsperado = (int)$periodoEsperado->format('n');
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND id_colegio = ' . $idColegio : '';

        $row = $this->queryOne("
            SELECT COUNT(*) AS total,
                   MAX(created_at) AS ultima_fecha
            FROM historico_datos_funcionarios
            WHERE ano = {$anoEsperado}
              AND mes = {$mesEsperado}
              {$whereColegio}
              AND id_ccosto = {$idCcosto}
        ");

        $total = isset($row['total']) ? (int)$row['total'] : 0;
        $nombreMes = isset($this->meses[$mesEsperado]) ? (string)$this->meses[$mesEsperado] : (string)$periodoEsperado->format('m');

        return array(
            'ano' => $anoEsperado,
            'mes' => $mesEsperado,
            'mes_nombre' => $nombreMes,
            'id_colegio' => $idColegio,
            'id_ccosto' => $idCcosto,
            'total' => $total,
            'ultima_fecha' => isset($row['ultima_fecha']) ? (string)$row['ultima_fecha'] : '',
            'ejecutado' => $total > 0,
        );
    }

    public function obtenerMesesConFoto($ano, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $resumen = $this->obtenerResumenAdminHistorico($ano, $id_colegio, $id_ccosto);
        return isset($resumen['cards']['meses_con_foto']) && $resumen['cards']['meses_con_foto'] !== ''
            ? explode(', ', $resumen['cards']['meses_con_foto'])
            : array();
    }

    public function obtenerMesesPendientes($ano, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $resumen = $this->obtenerResumenAdminHistorico($ano, $id_colegio, $id_ccosto);
        return isset($resumen['cards']['meses_pendientes']) && $resumen['cards']['meses_pendientes'] !== ''
            ? explode(', ', $resumen['cards']['meses_pendientes'])
            : array();
    }

    public function contarFuncionariosHistoricos($ano, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND id_colegio = ' . $idColegio : '';
        $row = $this->queryOne("
            SELECT COUNT(*) AS total
            FROM historico_datos_funcionarios
            WHERE ano = {$ano}
              AND id_ccosto = {$idCcosto}
              {$whereColegio}
        ");
        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    public function obtenerUltimaFoto($ano, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND id_colegio = ' . $idColegio : '';
        $row = $this->queryOne("
            SELECT MAX(COALESCE(updated_at, created_at)) AS ultima_foto
            FROM historico_datos_funcionarios
            WHERE ano = {$ano}
              AND id_ccosto = {$idCcosto}
              {$whereColegio}
        ");
        return isset($row['ultima_foto']) ? (string)$row['ultima_foto'] : '';
    }

    public function obtenerEstadoMeses($ano, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $resumen = $this->obtenerResumenAdminHistorico($ano, $id_colegio, $id_ccosto);
        return isset($resumen['meses']) ? $resumen['meses'] : array();
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER DETALLE DE SNAPSHOT
    |--------------------------------------------------------------------------
    | Lista los registros historicos de un snapshot mensual, calculando totales
    | distribuidos y diferencia contra clasificacion docente.
    |
    | Uso:
    | - Requiere ano y mes validos.
    | - Respeta el colegio administrable de la sesion.
    |
    | Retorna:
    | - Arreglo de filas con detalle por funcionario.
    |--------------------------------------------------------------------------
    */
    public function obtenerDetalleSnapshot($ano, $mes, $id_colegio = null, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND h.id_colegio = ' . $idColegio : '';
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');

        if ($ano <= 0 || $mes < 1 || $mes > 12) {
            return array();
        }

        $sql = "
            SELECT
                h.ano,
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                h.id_funcionario,
                h.id_colegio,
                h.id_ccosto,
                {$nombreFuncionarioSql} AS funcionario,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                h.cd_horas_total,
                h.hld_hl_total,
                h.hnld_total,
                h.htpd_total,
                h.hndd_total_horas_no_docentes,
                h.observacion,
                h.created_at,
                h.updated_at
            FROM historico_datos_funcionarios h
            INNER JOIN meses m ON m.id_mes = h.mes
            INNER JOIN funcionario f ON f.id_funcionario = h.id_funcionario
            LEFT JOIN colegio c ON c.id_colegio = h.id_colegio
            WHERE h.ano = {$ano}
              AND h.mes = {$mes}
              AND h.id_ccosto = {$idCcosto}
              {$whereColegio}
            ORDER BY funcionario ASC, h.id_funcionario ASC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$row) {
            $row['total_distribuido'] = round(
                $this->toFloat($row['hld_hl_total']) +
                $this->toFloat($row['hnld_total']) +
                $this->toFloat($row['htpd_total']) +
                $this->toFloat($row['hndd_total_horas_no_docentes']),
                2
            );
            $row['diferencia'] = round($this->toFloat($row['cd_horas_total']) - $row['total_distribuido'], 2);
        }
        unset($row);

        return $rows;
    }

    public function obtenerFuncionariosSnapshot($ano, $mes, $id_colegio, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $whereColegio = $idColegio > 0 ? ' AND h.id_colegio = ' . $idColegio : '';
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');

        if ($ano <= 0 || $mes < 1 || $mes > 12) {
            return array('total' => 0, 'funcionarios' => array(), 'colegio' => '');
        }

        $sql = "
            SELECT
                h.id_funcionario,
                COALESCE(f.run, '') AS run,
                {$nombreFuncionarioSql} AS funcionario,
                h.id_colegio,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                h.created_at
            FROM historico_datos_funcionarios h
            LEFT JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            LEFT JOIN colegio c
                ON c.id_colegio = h.id_colegio
            WHERE h.ano = {$ano}
              AND h.mes = {$mes}
              AND h.id_ccosto = {$idCcosto}
              {$whereColegio}
            GROUP BY h.id_funcionario, run, funcionario, h.id_colegio, colegio, h.created_at
            ORDER BY colegio ASC, funcionario ASC, h.id_funcionario ASC
        ";

        $rows = $this->queryAll($sql);
        return array(
            'total' => count($rows),
            'funcionarios' => $rows,
            'colegio' => isset($rows[0]['colegio']) ? (string)$rows[0]['colegio'] : '',
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR SNAPSHOT MENSUAL
    |--------------------------------------------------------------------------
    | Genera registros historicos mensuales a partir de las tablas operacionales
    | de horas docentes.
    |
    | Uso:
    | - Permite crear, agregar faltantes o reemplazar un snapshot.
    | - Ejecuta la operacion dentro de una transaccion.
    |
    | Retorna:
    | - Arreglo con insertados, eliminados, esperados y total final.
    |--------------------------------------------------------------------------
    */
    public function crearSnapshotMensual($ano, $mes, $id_colegio, $modo, $observacion, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        $modo = trim((string)$modo);
        $observacionSql = "'" . $this->db->escape($observacion) . "'";

        if ($ano <= 0 || $mes < 1 || $mes > 12) {
            throw new RuntimeException('Periodo invalido para generar snapshot.');
        }
        if ($idColegio <= 0) {
            throw new RuntimeException('Debes seleccionar un colegio para generar snapshot.');
        }
        if (!in_array($modo, array('crear', 'agregar_faltantes', 'reemplazar'), true)) {
            throw new RuntimeException('Modo de snapshot invalido.');
        }

        $esperados = count($this->obtenerFuncionariosBaseParaSnapshot($idColegio, $ano));
        if ($esperados <= 0) {
            return array('insertados' => 0, 'eliminados' => 0, 'esperados' => 0, 'existentes_antes' => 0);
        }

        $existentesAntes = $this->contarSnapshot($ano, $mes, $idColegio, $idCcosto);
        $eliminados = 0;
        $this->db->consulta('START TRANSACTION');

        try {
            if ($modo === 'reemplazar') {
                $eliminados = $this->eliminarSnapshotMensual($ano, $mes, $idColegio, false, $idCcosto);
            }

            $insertSql = $this->buildInsertSnapshotSql($ano, $mes, $idColegio, $observacionSql, $idCcosto);
            if ($modo !== 'reemplazar') {
                $insertSql .= "
                    AND NOT EXISTS (
                        SELECT 1
                        FROM historico_datos_funcionarios hx
                        WHERE hx.ano = {$ano}
                          AND hx.mes = {$mes}
                          AND hx.id_colegio = cd.id_colegio
                          AND hx.id_funcionario = cd.id_funcionario
                          AND hx.id_ccosto = {$idCcosto}
                    )
                ";
            }

            $this->db->consulta($insertSql);
            $insertados = max(0, $this->contarSnapshot($ano, $mes, $idColegio, $idCcosto) - ($modo === 'reemplazar' ? 0 : $existentesAntes));
            $this->db->consulta('COMMIT');

            return array(
                'insertados' => $insertados,
                'eliminados' => $eliminados,
                'esperados' => $esperados,
                'existentes_antes' => $existentesAntes,
                'total_snapshot' => $this->contarSnapshot($ano, $mes, $idColegio, $idCcosto),
            );
        } catch (Throwable $e) {
            $this->db->consulta('ROLLBACK');
            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ELIMINAR SNAPSHOT MENSUAL
    |--------------------------------------------------------------------------
    | Elimina la fotografia historica de un colegio, ano y mes especificos.
    |
    | Uso:
    | - Valida periodo y colegio antes de ejecutar.
    | - Puede usar transaccion propia o integrarse a una transaccion externa.
    |
    | Retorna:
    | - Cantidad de funcionarios existentes antes de eliminar.
    |--------------------------------------------------------------------------
    */
    public function eliminarSnapshotMensual($ano, $mes, $id_colegio, $usarTransaccion = true, $id_ccosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = $this->resolverColegioAdministrable($id_colegio);
        $idCcosto = (int)$id_ccosto > 0 ? (int)$id_ccosto : self::CCOSTO_DEFAULT;
        if ($ano <= 0 || $mes < 1 || $mes > 12 || $idColegio <= 0) {
            throw new RuntimeException('Periodo o colegio invalido para eliminar snapshot.');
        }

        $existentes = $this->contarSnapshot($ano, $mes, $idColegio, $idCcosto);
        if ($usarTransaccion) {
            $this->db->consulta('START TRANSACTION');
        }

        try {
            $sql = "
                DELETE FROM historico_datos_funcionarios
                WHERE ano = {$ano}
                  AND mes = {$mes}
                  AND id_colegio = {$idColegio}
                  AND id_ccosto = {$idCcosto}
            ";
            $this->db->consulta($sql);
            if ($usarTransaccion) {
                $this->db->consulta('COMMIT');
            }
            return $existentes;
        } catch (Throwable $e) {
            if ($usarTransaccion) {
                $this->db->consulta('ROLLBACK');
            }
            throw $e;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER DEPARTAMENTOS DISPONIBLES
    |--------------------------------------------------------------------------
    | Lista departamentos presentes en el historico para los filtros activos.
    |
    | Uso:
    | - Usa historico_datos_funcionarios como fuente de disponibilidad.
    | - Mantiene los filtros vigentes mediante buildWhereHistorico().
    |
    | Retorna:
    | - Arreglo de departamentos disponibles.
    |--------------------------------------------------------------------------
    */
    public function getDepartamentosDisponibles($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $where = $this->buildWhereActualDocente($filters, 'cd', array('id_departamento'));
            $sql = "
                SELECT DISTINCT
                    d.id AS id_departamento,
                    COALESCE(NULLIF(TRIM(d.nombre), ''), d.nombre) AS departamento
                FROM clasificacion_docente cd
                LEFT JOIN departamentos d
                    ON d.id = cd.asignatura_1
                {$where}
                AND cd.asignatura_1 IS NOT NULL
                ORDER BY departamento ASC
            ";

            return $this->queryAll($sql);
        }

        $where = $this->buildWhereHistorico($filters, 'h', false);
        $sql = "
            SELECT DISTINCT
                d.id AS id_departamento,
                COALESCE(NULLIF(TRIM(d.nombre), ''), d.nombre) AS departamento
            FROM historico_datos_funcionarios h
            LEFT JOIN departamentos d
                ON d.id = h.cd_asignatura_1
            {$where}
            AND h.cd_asignatura_1 IS NOT NULL
            ORDER BY departamento ASC
        ";

        return $this->queryAll($sql);
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER FUNCIONARIOS DISPONIBLES
    |--------------------------------------------------------------------------
    | Lista funcionarios que tienen registros historicos para los filtros
    | seleccionados.
    |
    | Uso:
    | - Ignora el filtro de funcionario para poblar el selector completo.
    | - Respeta filtros de ano, mes, colegio y centro de costo.
    |
    | Retorna:
    | - Arreglo de funcionarios disponibles.
    |--------------------------------------------------------------------------
    */
    public function getFuncionariosDisponibles($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $where = $this->buildWhereActualDocente($filters, 'cd', array('id_funcionario', 'id_departamento'));
            $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
            $sql = "
                SELECT DISTINCT
                    f.id_funcionario,
                    {$nombreFuncionarioSql} AS funcionario
                FROM clasificacion_docente cd
                INNER JOIN funcionario f
                    ON f.id_funcionario = cd.id_funcionario
                {$where}
                ORDER BY funcionario ASC, f.id_funcionario ASC
            ";

            return $this->queryAll($sql);
        }

        $where = $this->buildWhereHistorico($filters, 'h', true, array('id_funcionario', 'id_departamento'));
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT DISTINCT
                f.id_funcionario,
                {$nombreFuncionarioSql} AS funcionario
            FROM historico_datos_funcionarios h
            INNER JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            {$where}
            ORDER BY funcionario ASC, f.id_funcionario ASC
        ";

        return $this->queryAll($sql);
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER RESUMEN GENERAL
    |--------------------------------------------------------------------------
    | Calcula indicadores agregados del historico para la pestana Resumen general.
    |
    | Uso:
    | - Agrupa totales y promedios de horas por bloque.
    | - Incluye conteos de funcionarios por sexo cuando existe el dato.
    |
    | Retorna:
    | - Arreglo con totales, promedios y cantidades resumidas.
    |--------------------------------------------------------------------------
    */
    public function getResumen($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h');
        $sql = "
            SELECT
                COUNT(*) AS total_registros,
                COUNT(DISTINCT h.id_funcionario) AS total_funcionarios,
                COUNT(DISTINCT CASE WHEN f.id_sexo = 1 THEN h.id_funcionario END) AS total_hombres,
                COUNT(DISTINCT CASE WHEN f.id_sexo = 2 THEN h.id_funcionario END) AS total_mujeres,
                COUNT(DISTINCT CASE WHEN f.id_sexo IS NULL OR f.id_sexo NOT IN (1, 2) THEN h.id_funcionario END) AS total_sin_sexo,
                ROUND(SUM(h.cd_horas_total), 2) AS total_horas_totales,
                ROUND(AVG(h.cd_horas_total), 2) AS promedio_horas_totales,
                ROUND(SUM(h.hld_hl_total), 2) AS total_lectivas,
                ROUND(AVG(h.hld_hl_total), 2) AS promedio_lectivas,
                ROUND(SUM(h.hnld_total), 2) AS total_no_lectivas,
                ROUND(AVG(h.hnld_total), 2) AS promedio_no_lectivas,
                ROUND(SUM(h.htpd_total), 2) AS total_tecnico,
                ROUND(AVG(h.htpd_total), 2) AS promedio_tecnico,
                ROUND(SUM(h.hndd_total_horas_no_docentes), 2) AS total_no_docentes,
                ROUND(AVG(h.hndd_total_horas_no_docentes), 2) AS promedio_no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            {$where}
        ";
        $row = $this->queryOne($sql);

        return array(
            'total_registros' => isset($row['total_registros']) ? (int)$row['total_registros'] : 0,
            'total_funcionarios' => isset($row['total_funcionarios']) ? (int)$row['total_funcionarios'] : 0,
            'total_hombres' => isset($row['total_hombres']) ? (int)$row['total_hombres'] : 0,
            'total_mujeres' => isset($row['total_mujeres']) ? (int)$row['total_mujeres'] : 0,
            'total_sin_sexo' => isset($row['total_sin_sexo']) ? (int)$row['total_sin_sexo'] : 0,
            'total_horas_totales' => $this->toFloat(isset($row['total_horas_totales']) ? $row['total_horas_totales'] : 0),
            'promedio_horas_totales' => $this->toFloat(isset($row['promedio_horas_totales']) ? $row['promedio_horas_totales'] : 0),
            'total_lectivas' => $this->toFloat(isset($row['total_lectivas']) ? $row['total_lectivas'] : 0),
            'promedio_lectivas' => $this->toFloat(isset($row['promedio_lectivas']) ? $row['promedio_lectivas'] : 0),
            'total_no_lectivas' => $this->toFloat(isset($row['total_no_lectivas']) ? $row['total_no_lectivas'] : 0),
            'promedio_no_lectivas' => $this->toFloat(isset($row['promedio_no_lectivas']) ? $row['promedio_no_lectivas'] : 0),
            'total_tecnico' => $this->toFloat(isset($row['total_tecnico']) ? $row['total_tecnico'] : 0),
            'promedio_tecnico' => $this->toFloat(isset($row['promedio_tecnico']) ? $row['promedio_tecnico'] : 0),
            'total_no_docentes' => $this->toFloat(isset($row['total_no_docentes']) ? $row['total_no_docentes'] : 0),
            'promedio_no_docentes' => $this->toFloat(isset($row['promedio_no_docentes']) ? $row['promedio_no_docentes'] : 0),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO DE HORAS POR MES
    |--------------------------------------------------------------------------
    | Prepara series mensuales de horas lectivas, no lectivas, tecnico
    | pedagogicas y no docentes.
    |
    | Uso:
    | - Respeta los filtros activos, ignorando el mes para dibujar la serie.
    | - Completa meses sin datos con cero para mantener la escala mensual.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartHorasPorMes($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h', true, array('mes'));
        $sql = "
            SELECT
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                ROUND(SUM(h.hld_hl_total), 2) AS lectivas,
                ROUND(SUM(h.hnld_total), 2) AS no_lectivas,
                ROUND(SUM(h.htpd_total), 2) AS tecnico,
                ROUND(SUM(h.hndd_total_horas_no_docentes), 2) AS no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            {$where}
            GROUP BY h.mes, m.nombre, m.nombre_corto, m.orden
            ORDER BY m.orden ASC
        ";

        $mapa = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $mapa[(int)$row['mes']] = $row;
        }

        $labels = array();
        $lectivas = array();
        $noLectivas = array();
        $tecnico = array();
        $noDocentes = array();

        $mesesObjetivo = ($filters['mes'] > 0) ? array($filters['mes']) : array_keys($this->meses);
        foreach ($mesesObjetivo as $mes) {
            $labels[] = isset($mapa[$mes]['nombre_mes']) ? (string)$mapa[$mes]['nombre_mes'] : $this->getNombreMes($mes);
            $lectivas[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['lectivas']) : 0;
            $noLectivas[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['no_lectivas']) : 0;
            $tecnico[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['tecnico']) : 0;
            $noDocentes[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['no_docentes']) : 0;
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => 'Lectivas',
                    'backgroundColor' => '#0f5b9d',
                    'data' => $lectivas,
                ),
                array(
                    'label' => 'No lectivas',
                    'backgroundColor' => '#c98b2c',
                    'data' => $noLectivas,
                ),
                array(
                    'label' => 'Técnico pedagógicas',
                    'backgroundColor' => '#4d8f3a',
                    'data' => $tecnico,
                ),
                array(
                    'label' => 'No docentes',
                    'backgroundColor' => '#7b8794',
                    'data' => $noDocentes,
                ),
            ),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO DE SUELDOS POR MES
    |--------------------------------------------------------------------------
    | Prepara series mensuales de sueldo promedio y total desde el historico de
    | contratos.
    |
    | Uso:
    | - Respeta filtros activos, ignorando el mes para construir la serie.
    | - Completa meses sin datos con valor cero.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartSueldosPorMes($filters)
    {
        $where = $this->buildWhereContratos($filters, 'hc', true, array('mes'));
        $sql = "
            SELECT
                hc.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                ROUND(AVG(hc.sueldo), 0) AS sueldo_promedio,
                ROUND(SUM(hc.sueldo), 0) AS sueldo_total
            FROM historico_contratos_funcionarios hc
            INNER JOIN meses m
                ON m.id_mes = hc.mes
            {$where}
            GROUP BY hc.mes, m.nombre, m.nombre_corto, m.orden
            ORDER BY m.orden ASC
        ";

        $mapa = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $mapa[(int)$row['mes']] = $row;
        }

        $labels = array();
        $promedios = array();
        $totales = array();
        $mesesObjetivo = ($filters['mes'] > 0) ? array($filters['mes']) : array_keys($this->meses);
        foreach ($mesesObjetivo as $mes) {
            $labels[] = isset($mapa[$mes]['nombre_mes']) ? (string)$mapa[$mes]['nombre_mes'] : $this->getNombreMes($mes);
            $promedios[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['sueldo_promedio']) : 0;
            $totales[] = isset($mapa[$mes]) ? $this->toFloat($mapa[$mes]['sueldo_total']) : 0;
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => 'Sueldo promedio',
                    'borderColor' => '#004e8c',
                    'backgroundColor' => 'rgba(0, 78, 140, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'data' => $promedios,
                ),
                array(
                    'label' => 'Sueldo total',
                    'borderColor' => '#198754',
                    'backgroundColor' => 'rgba(25, 135, 84, 0.10)',
                    'fill' => false,
                    'tension' => 0.35,
                    'data' => $totales,
                ),
            ),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO DE DEPARTAMENTOS
    |--------------------------------------------------------------------------
    | Calcula los principales departamentos por total de horas distribuidas.
    |
    | Uso:
    | - Aplica los filtros activos del historico.
    | - Agrupa por departamento/asignatura principal.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartDepartamentos($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h');
        $sql = "
            SELECT
                COALESCE(NULLIF(TRIM(d.nombre_corto), ''), d.nombre, 'Sin departamento') AS departamento,
                ROUND(SUM(h.hld_hl_total + h.hnld_total + h.htpd_total + h.hndd_total_horas_no_docentes), 2) AS total_horas
            FROM historico_datos_funcionarios h
            LEFT JOIN departamentos d
                ON d.id = h.cd_asignatura_1
            {$where}
            GROUP BY h.cd_asignatura_1, departamento
            ORDER BY total_horas DESC
            LIMIT 8
        ";

        $labels = array();
        $data = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $labels[] = (string)$row['departamento'];
            $data[] = $this->toFloat($row['total_horas']);
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array(
                    'label' => 'Horas',
                    'backgroundColor' => '#d6a74b',
                    'borderColor' => '#b78321',
                    'borderWidth' => 1,
                    'data' => $data,
                ),
            ),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILAS POR FUNCIONARIO
    |--------------------------------------------------------------------------
    | Obtiene el detalle historico por funcionario para la pestana correspondiente.
    |
    | Uso:
    | - Calcula total distribuido y diferencia contra clasificacion docente.
    | - Respeta ano, mes, colegio, funcionario, departamento y centro de costo.
    |
    | Retorna:
    | - Arreglo de filas por funcionario.
    |--------------------------------------------------------------------------
    */
    public function getRowsFuncionario($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h');
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                h.ano,
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                h.id_funcionario,
                h.id_colegio,
                {$nombreFuncionarioSql} AS funcionario,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                COALESCE(NULLIF(TRIM(d.nombre_corto), ''), d.nombre, 'Sin departamento') AS departamento,
                h.cd_horas_total,
                h.hld_hl_total,
                h.hnld_total,
                h.htpd_total,
                h.hndd_total_horas_no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            INNER JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            LEFT JOIN colegio c
                ON c.id_colegio = h.id_colegio
            LEFT JOIN departamentos d
                ON d.id = h.cd_asignatura_1
            {$where}
            ORDER BY funcionario ASC, h.ano DESC, m.orden DESC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$row) {
            $row['total_distribuidas'] = round(
                $this->toFloat($row['hld_hl_total']) +
                $this->toFloat($row['hnld_total']) +
                $this->toFloat($row['htpd_total']) +
                $this->toFloat($row['hndd_total_horas_no_docentes']),
                2
            );
            $row['diferencia'] = round($this->toFloat($row['cd_horas_total']) - $row['total_distribuidas'], 2);
        }
        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | FILAS POR DEPARTAMENTO
    |--------------------------------------------------------------------------
    | Obtiene registros historicos agrupables por departamento y funcionario.
    |
    | Uso:
    | - Calcula el total de horas por fila.
    | - Alimenta la pestana de departamento.
    |
    | Retorna:
    | - Arreglo de filas por departamento.
    |--------------------------------------------------------------------------
    */
    public function getRowsDepartamento($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h');
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                COALESCE(NULLIF(TRIM(d.nombre_corto), ''), d.nombre, 'Sin departamento') AS departamento,
                {$nombreFuncionarioSql} AS funcionario,
                h.ano,
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                h.hld_hl_total,
                h.hnld_total,
                h.htpd_total,
                h.hndd_total_horas_no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            INNER JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            LEFT JOIN departamentos d
                ON d.id = h.cd_asignatura_1
            LEFT JOIN colegio c
                ON c.id_colegio = h.id_colegio
            {$where}
            ORDER BY departamento ASC, funcionario ASC, h.ano DESC, m.orden DESC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$row) {
            $row['total_horas'] = round(
                $this->toFloat($row['hld_hl_total']) +
                $this->toFloat($row['hnld_total']) +
                $this->toFloat($row['htpd_total']) +
                $this->toFloat($row['hndd_total_horas_no_docentes']),
                2
            );
        }
        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | FILAS POR COLEGIO
    |--------------------------------------------------------------------------
    | Resume el historico por colegio, ano y mes.
    |
    | Uso:
    | - Agrupa funcionarios y bloques de horas por colegio.
    | - Respeta los permisos y filtros activos.
    |
    | Retorna:
    | - Arreglo de filas por colegio.
    |--------------------------------------------------------------------------
    */
    public function getRowsColegio($filters)
    {
        $where = $this->buildWhereHistorico($filters, 'h');
        $sql = "
            SELECT
                h.id_colegio,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                h.ano,
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                COUNT(DISTINCT h.id_funcionario) AS cantidad_funcionarios,
                ROUND(SUM(h.hld_hl_total), 2) AS lectivas,
                ROUND(SUM(h.hnld_total), 2) AS no_lectivas,
                ROUND(SUM(h.htpd_total), 2) AS tecnico,
                ROUND(SUM(h.hndd_total_horas_no_docentes), 2) AS no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            LEFT JOIN colegio c
                ON c.id_colegio = h.id_colegio
            {$where}
            GROUP BY h.id_colegio, colegio, h.ano, h.mes, m.nombre, m.nombre_corto, m.orden
            ORDER BY colegio ASC, h.ano DESC, m.orden DESC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$row) {
            $row['total_horas'] = round(
                $this->toFloat($row['lectivas']) +
                $this->toFloat($row['no_lectivas']) +
                $this->toFloat($row['tecnico']) +
                $this->toFloat($row['no_docentes']),
                2
            );
        }
        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | FILAS DE CONTRATOS
    |--------------------------------------------------------------------------
    | Obtiene datos historicos de contratos y detecta cambios administrativos
    | relevantes entre registros consecutivos.
    |
    | Uso:
    | - Revisa cambios de sueldo, cargo y centro de costo.
    | - Mantiene el orden cronologico por funcionario y contrato.
    |
    | Retorna:
    | - Arreglo de filas de contratos con listado de cambios.
    |--------------------------------------------------------------------------
    */
    public function getRowsContratos($filters)
    {
        $where = $this->buildWhereContratos($filters, 'hc');
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                hc.ano,
                hc.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                hc.id_funcionario,
                hc.id_colegio,
                hc.id_contrato,
                hc.id_ccosto,
                hc.id_cargo,
                hc.sueldo,
                hc.id_contrato_tipo,
                hc.fec_ingreso,
                hc.fec_inicio_contrato,
                hc.fec_fin_contrato,
                {$nombreFuncionarioSql} AS funcionario,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', hc.id_colegio)) AS colegio
            FROM historico_contratos_funcionarios hc
            INNER JOIN meses m
                ON m.id_mes = hc.mes
            INNER JOIN funcionario f
                ON f.id_funcionario = hc.id_funcionario
            LEFT JOIN colegio c
                ON c.id_colegio = hc.id_colegio
            {$where}
            ORDER BY funcionario ASC, hc.ano ASC, m.orden ASC, hc.id_contrato ASC
        ";

        $rows = $this->queryAll($sql);
        $anteriores = array();
        foreach ($rows as &$row) {
            $clave = $row['id_funcionario'] . '_' . $row['id_colegio'];
            $cambios = array();
            if (isset($anteriores[$clave])) {
                $previo = $anteriores[$clave];
                if ((int)$previo['sueldo'] !== (int)$row['sueldo']) {
                    $cambios[] = 'Sueldo';
                }
                if ((int)$previo['id_cargo'] !== (int)$row['id_cargo']) {
                    $cambios[] = 'Cargo';
                }
                if ((int)$previo['id_ccosto'] !== (int)$row['id_ccosto']) {
                    $cambios[] = 'C. costo';
                }
            }
            $row['cambios'] = $cambios;
            $anteriores[$clave] = $row;
        }
        unset($row);

        return $rows;
    }

    /*
    |--------------------------------------------------------------------------
    | RESUMEN MENSUAL
    |--------------------------------------------------------------------------
    | Calcula la evolucion mensual de horas para la pestana Resumen general.
    |
    | Uso:
    | - Consolida por mes evitando duplicidades por funcionario/colegio/ccosto.
    | - Normaliza totales, diferencias y variaciones mensuales.
    |
    | Retorna:
    | - Arreglo de filas mensuales normalizadas.
    |--------------------------------------------------------------------------
    */
    public function getResumenMensual($filters)
    {
        $baseSql = $this->getHistoricoMensualBaseSql($filters, true, array('mes'));
        $sql = "
            SELECT
                h.mes,
                h.nombre_mes,
                h.nombre_corto,
                h.orden,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2) AS ht,
                ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2) AS lectivas,
                ROUND(SUM(COALESCE(h.hnld_total, 0)), 2) AS no_lectivas,
                ROUND(SUM(COALESCE(h.htpd_total, 0)), 2) AS tecnico,
                ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2) AS no_docentes,
                COUNT(DISTINCT h.id_funcionario) AS funcionarios
            FROM {$baseSql} h
            GROUP BY h.mes, h.nombre_mes, h.nombre_corto, h.orden
            ORDER BY h.orden ASC
        ";

        $rows = $this->queryAll($sql);
        return $this->normalizarFilasMensuales($rows);
    }

    /*
    |--------------------------------------------------------------------------
    | KPIS DE RESUMEN
    |--------------------------------------------------------------------------
    | Deriva indicadores principales desde el resumen mensual.
    |
    | Uso:
    | - Toma el ultimo mes disponible.
    | - Calcula variacion respecto del mes anterior cuando existe.
    |
    | Retorna:
    | - Arreglo con indicadores para tarjetas de resumen.
    |--------------------------------------------------------------------------
    */
    public function getKpisResumen($filters)
    {
        $rows = $this->getResumenMensual($filters);
        if (empty($rows)) {
            return array(
                'ultimo_mes' => '',
                'horas_totales' => 0,
                'lectivas' => 0,
                'no_lectivas' => 0,
                'tecnico' => 0,
                'no_docentes' => 0,
                'total_distribuido' => 0,
                'diferencia' => 0,
                'variacion' => 0,
                'variacion_estado' => 'neutral',
            );
        }

        $ultimo = $rows[count($rows) - 1];
        $previo = count($rows) > 1 ? $rows[count($rows) - 2] : null;
        $variacion = $previo ? round($ultimo['total_distribuido'] - $previo['total_distribuido'], 2) : 0;

        return array(
            'ultimo_mes' => isset($ultimo['nombre_mes']) ? (string)$ultimo['nombre_mes'] : $this->getNombreMes((int)$ultimo['mes']),
            'horas_totales' => $this->toFloat($ultimo['ht']),
            'lectivas' => $this->toFloat($ultimo['lectivas']),
            'no_lectivas' => $this->toFloat($ultimo['no_lectivas']),
            'tecnico' => $this->toFloat($ultimo['tecnico']),
            'no_docentes' => $this->toFloat($ultimo['no_docentes']),
            'total_distribuido' => $this->toFloat($ultimo['total_distribuido']),
            'diferencia' => $this->toFloat($ultimo['diferencia']),
            'variacion' => $variacion,
            'variacion_estado' => $this->estadoVariacion($variacion),
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETALLE POR FUNCIONARIO
    |--------------------------------------------------------------------------
    | Calcula la evolucion mensual de un funcionario especifico.
    |
    | Uso:
    | - Requiere id_funcionario valido.
    | - Alimenta tablas y graficos de detalle por funcionario.
    |
    | Retorna:
    | - Arreglo mensual normalizado o arreglo vacio si falta funcionario.
    |--------------------------------------------------------------------------
    */
    public function getDetalleFuncionario($filters)
    {
        if ((int)$filters['id_funcionario'] <= 0) {
            return array();
        }

        $baseSql = $this->getHistoricoMensualBaseSql($filters, true, array('mes'));
        $sql = "
            SELECT
                h.mes,
                h.nombre_mes,
                h.nombre_corto,
                h.orden,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2) AS ht,
                ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2) AS lectivas,
                ROUND(SUM(COALESCE(h.hnld_total, 0)), 2) AS no_lectivas,
                ROUND(SUM(COALESCE(h.htpd_total, 0)), 2) AS tecnico,
                ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2) AS no_docentes
            FROM {$baseSql} h
            GROUP BY h.mes, h.nombre_mes, h.nombre_corto, h.orden
            ORDER BY h.orden ASC
        ";

        return $this->normalizarFilasMensuales($this->queryAll($sql));
    }

    /*
    |--------------------------------------------------------------------------
    | CAMBIOS DETECTADOS
    |--------------------------------------------------------------------------
    | Detecta variaciones de horas entre meses consecutivos por funcionario.
    |
    | Uso:
    | - Compara la referencia mensual de clasificacion docente.
    | - Ordena los cambios por mayor variacion absoluta.
    |
    | Retorna:
    | - Arreglo de cambios detectados para la pestana correspondiente.
    |--------------------------------------------------------------------------
    */
    public function getCambiosDetectados($filters)
    {
        $baseSql = $this->getHistoricoMensualBaseSql($filters, true, array('mes', 'id_funcionario'));
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                h.id_funcionario,
                {$nombreFuncionarioSql} AS funcionario,
                h.mes,
                h.nombre_mes,
                h.nombre_corto,
                h.orden,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2) AS ht,
                ROUND(SUM(
                    COALESCE(h.hld_hl_total, 0) +
                    COALESCE(h.hnld_total, 0) +
                    COALESCE(h.htpd_total, 0) +
                    COALESCE(h.hndd_total_horas_no_docentes, 0)
                ), 2) AS total_distribuido,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2) AS horas_referencia
            FROM {$baseSql} h
            INNER JOIN funcionario f
                ON f.id_funcionario = h.id_funcionario
            GROUP BY h.id_funcionario, funcionario, h.mes, h.nombre_mes, h.nombre_corto, h.orden
            ORDER BY funcionario ASC, h.id_funcionario ASC, h.orden ASC
        ";

        $rows = $this->queryAll($sql);
        $previos = array();
        $cambios = array();
        foreach ($rows as $row) {
            $id = (int)$row['id_funcionario'];
            $actual = $this->toFloat($row['horas_referencia']);
            if (isset($previos[$id])) {
                $previo = $previos[$id];
                $valorPrevio = $this->toFloat($previo['horas_referencia']);
                $delta = round($actual - $valorPrevio, 2);
                $cambios[] = array(
                    'id_funcionario' => $id,
                    'funcionario' => (string)$row['funcionario'],
                    'mes_anterior' => (int)$previo['mes'],
                    'nombre_mes_anterior' => isset($previo['nombre_mes']) ? (string)$previo['nombre_mes'] : $this->getNombreMes((int)$previo['mes']),
                    'mes_actual' => (int)$row['mes'],
                    'nombre_mes_actual' => isset($row['nombre_mes']) ? (string)$row['nombre_mes'] : $this->getNombreMes((int)$row['mes']),
                    'valor_anterior' => $valorPrevio,
                    'valor_actual' => $actual,
                    'cambio' => $delta,
                    'tipo' => $this->textoTipoVariacion($delta),
                    'estado' => $this->estadoVariacion($delta),
                );
            }
            $previos[$id] = $row;
        }

        usort($cambios, function ($a, $b) {
            $absA = abs($a['cambio']);
            $absB = abs($b['cambio']);
            if ($absA < $absB) {
                return 1;
            }
            if ($absA > $absB) {
                return -1;
            }
            return strcmp($a['funcionario'], $b['funcionario']);
        });

        return $cambios;
    }

    /*
    |--------------------------------------------------------------------------
    | DESGLOSE POR FUNCIONARIO Y MES
    |--------------------------------------------------------------------------
    | Obtiene una fila historica detallada para revisar la composicion de horas
    | de un funcionario en un mes.
    |
    | Uso:
    | - Si no se selecciona mes, busca el ultimo mes disponible.
    | - Une nombres de colegio y departamentos relacionados.
    |
    | Retorna:
    | - Arreglo con el desglose completo o arreglo vacio.
    |--------------------------------------------------------------------------
    */
    public function getDesgloseFuncionarioMes($filters)
    {
        if ((int)$filters['id_funcionario'] <= 0) {
            return array();
        }

        $filtersConsulta = $filters;
        if ((int)$filtersConsulta['mes'] <= 0) {
            $whereUltimo = $this->buildWhereHistorico($filtersConsulta, 'h', true, array('mes'));
            $rowUltimo = $this->queryOne("
                SELECT h.mes
                FROM historico_datos_funcionarios h
                INNER JOIN meses m
                    ON m.id_mes = h.mes
                {$whereUltimo}
                ORDER BY m.orden DESC
                LIMIT 1
            ");
            $filtersConsulta['mes'] = isset($rowUltimo['mes']) ? (int)$rowUltimo['mes'] : 0;
        }

        if ((int)$filtersConsulta['mes'] <= 0) {
            return array();
        }

        $where = $this->buildWhereHistorico($filtersConsulta, 'h');
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                h.*,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                {$nombreFuncionarioSql} AS funcionario,
                COALESCE(c.nom_colegio, CONCAT('Colegio ', h.id_colegio)) AS colegio,
                d1.nombre AS asig1_nombre,
                d1.nombre_corto AS asig1_corto,
                d2.nombre AS asig2_nombre,
                d2.nombre_corto AS asig2_corto,
                d3.nombre AS asig3_nombre,
                d3.nombre_corto AS asig3_corto,
                de.nombre AS electivo_nombre,
                de.nombre_corto AS electivo_corto
            FROM historico_datos_funcionarios h
            INNER JOIN meses m ON m.id_mes = h.mes
            INNER JOIN funcionario f ON f.id_funcionario = h.id_funcionario
            LEFT JOIN colegio c ON c.id_colegio = h.id_colegio
            LEFT JOIN departamentos d1 ON d1.id = h.cd_asignatura_1
            LEFT JOIN departamentos d2 ON d2.id = h.cd_asignatura_2
            LEFT JOIN departamentos d3 ON d3.id = h.cd_asignatura_3
            LEFT JOIN departamentos de ON de.id = h.cd_electivo_depto
            {$where}
            ORDER BY h.ano DESC, m.orden DESC, h.id_funcionario ASC
            LIMIT 1
        ";

        return $this->queryOne($sql);
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO RESUMEN DE LINEAS
    |--------------------------------------------------------------------------
    | Construye el grafico lineal del resumen mensual.
    |
    | Uso:
    | - Reutiliza getResumenMensual().
    | - Genera series de clasificacion, distribuido y diferencia.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartResumenLineas($filters)
    {
        $rows = $this->getResumenMensual($filters);
        return $this->buildLineChartFromRows($rows);
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO RESUMEN POR BLOQUES
    |--------------------------------------------------------------------------
    | Construye el grafico de bloques de horas por mes.
    |
    | Uso:
    | - Reutiliza getResumenMensual().
    | - Separa lectivas, no lectivas, tecnico pedagogicas y no docentes.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartResumenBloques($filters)
    {
        $rows = $this->getResumenMensual($filters);
        return $this->buildBlocksChartFromRows($rows);
    }

    /*
    |--------------------------------------------------------------------------
    | GRAFICO DETALLE FUNCIONARIO
    |--------------------------------------------------------------------------
    | Construye el grafico lineal para la evolucion mensual de un funcionario.
    |
    | Uso:
    | - Reutiliza getDetalleFuncionario().
    | - Mantiene el mismo formato de serie del resumen general.
    |
    | Retorna:
    | - Arreglo compatible con Chart.js.
    |--------------------------------------------------------------------------
    */
    public function getChartDetalleFuncionario($filters)
    {
        $rows = $this->getDetalleFuncionario($filters);
        return $this->buildLineChartFromRows($rows);
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER KPIS RESUMEN MENSUAL
    |--------------------------------------------------------------------------
    | Genera el HTML de tarjetas KPI para el resumen mensual.
    |
    | Uso:
    | - Recibe los datos calculados por getKpisResumen().
    | - Mantiene el formato visual esperado por la vista historica.
    |
    | Retorna:
    | - Cadena HTML con las tarjetas KPI.
    |--------------------------------------------------------------------------
    */
    public function renderKpiResumenMensual($kpis)
    {
        $cards = array(
            array('label' => 'Último mes registrado', 'value' => $kpis['ultimo_mes'] !== '' ? $kpis['ultimo_mes'] : 'Sin datos', 'meta' => 'Corte histórico', 'icon' => 'bi-calendar2-week', 'tone' => 'primary'),
            array('label' => 'Clasificación docente (horas totales)', 'value' => $this->nf($kpis['horas_totales']), 'meta' => 'Horas totales último mes', 'icon' => 'bi-clock-history', 'tone' => 'lectivas'),
            array('label' => 'Horas lectivas', 'value' => $this->nf($kpis['lectivas']), 'meta' => 'Último mes registrado', 'icon' => 'bi-journal-text', 'tone' => 'lectivas'),
            array('label' => 'Horas no lectivas', 'value' => $this->nf($kpis['no_lectivas']), 'meta' => 'Último mes registrado', 'icon' => 'bi-stack', 'tone' => 'hnl'),
            array('label' => 'Horas técnico pedagógicas', 'value' => $this->nf($kpis['tecnico']), 'meta' => 'Último mes registrado', 'icon' => 'bi-diagram-3-fill', 'tone' => 'htp'),
            array('label' => 'Otras no docentes', 'value' => $this->nf($kpis['no_docentes']), 'meta' => 'Último mes registrado', 'icon' => 'bi-person-gear', 'tone' => 'ond'),
            array('label' => 'Total distribuido último mes', 'value' => $this->nf($kpis['total_distribuido']), 'meta' => 'Suma de bloques', 'icon' => 'bi-diagram-3-fill', 'tone' => 'htp'),
            array('label' => 'Diferencia con clasificación', 'value' => $this->nf($kpis['diferencia']), 'meta' => 'Clasificación - distribuido', 'icon' => 'bi-sliders', 'tone' => 'hnl'),
            array('label' => 'Variación mes anterior', 'value' => $this->formatearDelta($kpis['variacion']), 'meta' => 'Total distribuido', 'icon' => 'bi-activity', 'tone' => 'ond', 'trend' => $kpis['variacion_estado']),
        );

        $html = '';
        foreach ($cards as $card) {
            $html .= '<div class="col-12 col-sm-6 col-xl-3">';
            $html .= '<article class="hist-card hist-card-' . $this->h($card['tone']) . '">';
            $html .= '<div class="d-flex justify-content-between align-items-start gap-2">';
            $html .= '<div class="hist-card-meta">' . $this->h($card['meta']) . '</div>';
            $html .= isset($card['trend']) ? $this->renderTrendBadge($card['trend']) : '';
            $html .= '</div>';
            $html .= '<div class="hist-card-icon"><i class="bi ' . $this->h($card['icon']) . '"></i></div>';
            $html .= '<div class="hist-card-value">' . $this->h($card['value']) . '</div>';
            $html .= '<div class="hist-card-label">' . $this->h($card['label']) . '</div>';
            $html .= '</article></div>';
        }

        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TABLA RESUMEN MENSUAL
    |--------------------------------------------------------------------------
    | Genera la tabla HTML usada por la pestana Resumen general.
    |
    | Uso:
    | - Muestra totales mensuales, diferencias y variaciones.
    | - Entrega estado vacio cuando no existen datos.
    |
    | Retorna:
    | - Cadena HTML de la tabla o estado vacio.
    |--------------------------------------------------------------------------
    */
    public function renderTablaResumenMensual($rows)
    {
        if (empty($rows)) {
            return $this->renderEmptyState();
        }

        $html = '<div class="table-responsive"><table id="tabla_resumen_mensual" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr><th>Mes</th><th>Clasificación docente</th><th>Lectivas</th><th>No lectivas</th><th>Técnico pedagógicas</th><th>No docentes</th><th>Total distribuido</th><th>Diferencia con clasificación</th><th>Variación mensual</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['ht']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['tecnico']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_docentes']) . '</td>';
            $html .= '<td class="text-end fw-semibold">' . $this->nf($row['total_distribuido']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['diferencia']) . '</td>';
            $html .= '<td>' . $this->renderVariacionBadge($row['variacion']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TABLA DETALLE FUNCIONARIO
    |--------------------------------------------------------------------------
    | Genera la tabla HTML de evolucion mensual para un funcionario.
    |
    | Uso:
    | - Requiere id_funcionario en filtros.
    | - Muestra variacion y bloques que cambiaron.
    |
    | Retorna:
    | - Cadena HTML de la tabla o mensaje de seleccion/estado vacio.
    |--------------------------------------------------------------------------
    */
    public function renderTablaDetalleFuncionario($rows, $filters)
    {
        if ((int)$filters['id_funcionario'] <= 0) {
            return '<div class="hist-empty"><i class="bi bi-person-vcard"></i><p>Selecciona un funcionario para ver su evolución mensual.</p></div>';
        }
        if (empty($rows)) {
            return $this->renderEmptyState();
        }

        $html = '<div class="table-responsive"><table id="tabla_detalle_funcionario" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr><th>Mes</th><th>Clasificación docente</th><th>Lectivas</th><th>No lectivas</th><th>Técnico pedagógicas</th><th>No docentes</th><th>Total distribuido</th><th>Diferencia</th><th>Variación</th><th>Bloques con cambio</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['ht']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['tecnico']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_docentes']) . '</td>';
            $html .= '<td class="text-end fw-semibold">' . $this->nf($row['total_distribuido']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['diferencia']) . '</td>';
            $html .= '<td>' . $this->renderVariacionBadge($row['variacion']) . '</td>';
            $html .= '<td>' . $this->renderBloquesCambio($row['bloques_cambio']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TABLA CAMBIOS DETECTADOS
    |--------------------------------------------------------------------------
    | Genera la tabla HTML de variaciones detectadas entre meses.
    |
    | Uso:
    | - Consume los cambios calculados por getCambiosDetectados().
    | - Presenta mes anterior, mes actual y delta.
    |
    | Retorna:
    | - Cadena HTML de la tabla o estado vacio.
    |--------------------------------------------------------------------------
    */
    public function renderTablaCambiosDetectados($rows)
    {
        if (empty($rows)) {
            return $this->renderEmptyState();
        }

        $html = '<div class="table-responsive"><table id="tabla_cambios_detectados" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr><th>Funcionario</th><th>Mes anterior</th><th>Mes actual</th><th>Valor anterior</th><th>Valor actual</th><th>Cambio</th><th>Tipo</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($row['funcionario']) . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row, 'mes_anterior', 'nombre_mes_anterior')) . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row, 'mes_actual', 'nombre_mes_actual')) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['valor_anterior']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['valor_actual']) . '</td>';
            $html .= '<td>' . $this->renderVariacionBadge($row['cambio']) . '</td>';
            $html .= '<td>' . $this->renderTipoCambioBadge($row['tipo'], $row['estado']) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER DESGLOSE FUNCIONARIO MES
    |--------------------------------------------------------------------------
    | Genera el HTML de desglose de horas por bloques para un funcionario y mes.
    |
    | Uso:
    | - Muestra lectivas, no lectivas, tecnico pedagogicas y no docentes.
    | - Entrega mensajes de seleccion o estado vacio cuando corresponde.
    |
    | Retorna:
    | - Cadena HTML del desglose.
    |--------------------------------------------------------------------------
    */
    public function renderDesgloseFuncionarioMes($row, $filters)
    {
        if ((int)$filters['id_funcionario'] <= 0) {
            return '<div class="hist-empty"><i class="bi bi-person-vcard"></i><p>Selecciona un funcionario y un mes para ver el desglose.</p></div>';
        }
        if (empty($row)) {
            return $this->renderEmptyState();
        }

        $lectivas = array(
            array($this->nombreDepto($row, 'asig1'), $row['hld_hl_asig1']),
            array($this->nombreDepto($row, 'asig2'), $row['hld_hl_asig2']),
            array($this->nombreDepto($row, 'asig3'), $row['hld_hl_asig3']),
            array($this->nombreDepto($row, 'electivo'), $row['hld_hl_electiva']),
            array('Acompañamiento / Co-teacher', $row['hld_hl_acomp_coach']),
            array('Formación / Asamblea', $row['hld_hl_form_asamblea']),
            array('Turno lectura', $row['hld_hl_turno_lectura']),
        );
        $noLectivas = array(
            array('Planificación', $row['hnld_planificacion']),
            array('Jefatura curso', $row['hnld_jefatura_curso']),
            array('Tutoría', $row['hnld_tutoria']),
            array('Perfeccionamiento martes', $row['hnld_perfeccionamiento_martes']),
            array('Academia contrato', $row['hnld_academia_contrato']),
            array('Extra programáticas', $row['hnld_extra_programaticas']),
            array('Laboratorio', $row['hnld_laboratorio']),
            array('Encargado EPC', $row['hnld_encargado_epc']),
            array('Turno almuerzo', $row['hnld_turno_almuerzo']),
            array('Turno patio', $row['hnld_turno_patio']),
            array('Entrada / salida', $row['hnld_turno_entrada_salida']),
            array('Otras horas', $row['hnld_otras_horas']),
        );
        $tecnico = array(
            array('Coordinación', $row['htpd_coordinacion']),
            array('Jefe departamento', $row['htpd_jefe_departamento']),
            array('Encargado UTP', $row['htpd_encargado_utp']),
            array('Otras horas', $row['htpd_otras_horas']),
        );
        $noDocentes = array(
            array('Horas no docentes', $row['hndd_horas']),
        );

        $html = '<div class="hist-desglose-head">';
        $html .= '<div><div class="hist-section-title mb-1"><i class="bi bi-person-lines-fill"></i> ' . $this->h($row['funcionario']) . '</div>';
        $html .= '<div class="text-muted">' . $this->h($row['colegio']) . ' | ' . $this->h($this->getNombreMesFila($row)) . ' ' . (int)$row['ano'] . '</div></div>';
        $html .= '<div class="text-end"><div class="small text-muted">Clasificación docente</div><div class="fs-4 fw-bold text-primary">' . $this->nf($row['cd_horas_total']) . '</div></div>';
        $html .= '</div>';
        $html .= '<div class="row g-3">';
        $html .= $this->renderDesgloseCard('Lectivas', $lectivas, $row['hld_hl_total'], 'bi-journal-bookmark-fill');
        $html .= $this->renderDesgloseCard('No lectivas', $noLectivas, $row['hnld_total'], 'bi-stack');
        $html .= $this->renderDesgloseCard('Técnico pedagógicas', $tecnico, $row['htpd_total'], 'bi-diagram-3-fill');
        $html .= $this->renderDesgloseCard('No docentes', $noDocentes, $row['hndd_total_horas_no_docentes'], 'bi-briefcase-fill');
        $html .= '</div>';

        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TARJETAS DE RESUMEN
    |--------------------------------------------------------------------------
    | Genera las tarjetas principales de resumen general del historico.
    |
    | Uso:
    | - Recibe totales y promedios calculados por getResumen().
    | - Formatea tendencias visuales por bloque.
    |
    | Retorna:
    | - Cadena HTML con las tarjetas de resumen.
    |--------------------------------------------------------------------------
    */
    public function renderSummaryCards($summary)
    {
        $metaFuncionarios = $summary['total_hombres'] . ' hombres / ' . $summary['total_mujeres'] . ' mujeres';
        if (!empty($summary['total_sin_sexo'])) {
            $metaFuncionarios .= ' / ' . (int)$summary['total_sin_sexo'] . ' sin sexo';
        }

        $cards = array(
            array(
                'label' => 'Funcionarios',
                'value' => number_format((int)$summary['total_funcionarios'], 0, ',', '.'),
                'meta' => $metaFuncionarios,
                'icon' => 'bi-people-fill',
                'tone' => 'primary',
                'trend' => 'neutral',
            ),
            array(
                'label' => 'Horas Totales',
                'value' => $this->nf($summary['total_horas_totales']),
                'meta' => 'Promedio: ' . $this->nf($summary['promedio_horas_totales']),
                'icon' => 'bi-clock-history',
                'tone' => 'primary',
                'trend' => $this->getTrendState($summary['total_horas_totales'], $summary['promedio_horas_totales']),
            ),
            array(
                'label' => 'Horas Lectivas',
                'value' => $this->nf($summary['total_lectivas']),
                'meta' => 'Promedio: ' . $this->nf($summary['promedio_lectivas']),
                'icon' => 'bi-journal-bookmark-fill',
                'tone' => 'lectivas',
                'trend' => $this->getTrendState($summary['total_lectivas'], $summary['promedio_lectivas']),
            ),
            array(
                'label' => 'Horas No Lectivas',
                'value' => $this->nf($summary['total_no_lectivas']),
                'meta' => 'Promedio: ' . $this->nf($summary['promedio_no_lectivas']),
                'icon' => 'bi-stack',
                'tone' => 'hnl',
                'trend' => $this->getTrendState($summary['total_no_lectivas'], $summary['promedio_no_lectivas']),
            ),
            array(
                'label' => 'Horas Técnico Pedagógicas',
                'value' => $this->nf($summary['total_tecnico']),
                'meta' => 'Promedio: ' . $this->nf($summary['promedio_tecnico']),
                'icon' => 'bi-diagram-3-fill',
                'tone' => 'htp',
                'trend' => $this->getTrendState($summary['total_tecnico'], $summary['promedio_tecnico']),
            ),
            array(
                'label' => 'Horas No Docentes',
                'value' => $this->nf($summary['total_no_docentes']),
                'meta' => 'Promedio: ' . $this->nf($summary['promedio_no_docentes']),
                'icon' => 'bi-briefcase-fill',
                'tone' => 'ond',
                'trend' => $this->getTrendState($summary['total_no_docentes'], $summary['promedio_no_docentes']),
            ),
        );

        $html = '';
        foreach ($cards as $card) {
            $html .= '<div class="col-12 col-sm-6 col-xl-2">';
            $html .= '<article class="hist-card hist-card-' . $this->h($card['tone']) . '">';
            $html .= '<div class="d-flex justify-content-between align-items-start gap-2">';
            $html .= '<div class="hist-card-meta">' . $this->h($card['meta']) . '</div>';
            $html .= $this->renderTrendBadge($card['trend']);
            $html .= '</div>';
            $html .= '<div class="hist-card-icon"><i class="bi ' . $this->h($card['icon']) . '"></i></div>';
            $html .= '<div class="hist-card-value">' . $this->h($card['value']) . '</div>';
            $html .= '<div class="hist-card-label">' . $this->h($card['label']) . '</div>';
            $html .= '</article>';
            $html .= '</div>';
        }

        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TEXTO DE RESUMEN
    |--------------------------------------------------------------------------
    | Construye una descripcion legible de los filtros aplicados al historico.
    |
    | Uso:
    | - Resume ano, mes, colegio, centro de costo y cantidad de funcionarios.
    | - Ajusta el texto cuando la vista es global de superadmin.
    |
    | Retorna:
    | - Texto descriptivo para la interfaz.
    |--------------------------------------------------------------------------
    */
    public function renderResumenTexto($filters, $summary)
    {
        $partes = array();
        $partes[] = 'Mostrando histórico ' . (int)$filters['ano'];

        if ($filters['mes'] > 0) {
            $partes[] = 'del mes de ' . $this->getNombreMes($filters['mes']);
        } else {
            $partes[] = 'con corte mensual acumulado';
        }

        if ($filters['id_colegio'] > 0) {
            $nombreColegio = $this->getNombreColegio((int)$filters['id_colegio']);
            $partes[] = 'del colegio ' . $nombreColegio;
        } elseif ($this->esSuperadmin) {
            $partes[] = 'con vista global de colegios';
        }

        if ((int)$filters['id_ccosto'] > 0) {
            $partes[] = 'para centro de costo ' . $this->getNombreCentroCosto((int)$filters['id_ccosto']);
        } else {
            $partes[] = 'para todos los centros de costo';
        }
        $partes[] = 'y ' . number_format((int)$summary['total_funcionarios'], 0, ',', '.') . ' funcionario(s).';

        return implode(' ', $partes);
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER OPCIONES DE MES
    |--------------------------------------------------------------------------
    | Genera las opciones HTML del selector de meses.
    |
    | Uso:
    | - Obtiene meses disponibles desde historico_datos_funcionarios unido a meses.
    | - Mantiene la opcion Todos para vistas acumuladas.
    |
    | Retorna:
    | - Cadena HTML con opciones de select.
    |--------------------------------------------------------------------------
    */
    public function renderMesOptions($filters)
    {
        $mesesDisponibles = $this->getMesesDisponibles($filters);
        $selected = isset($filters['mes']) ? (int)$filters['mes'] : 0;

        $html = '<option value="0">Todos</option>';
        foreach ($mesesDisponibles as $mes) {
            $sel = ($selected === (int)$mes) ? ' selected' : '';
            $html .= '<option value="' . (int)$mes . '"' . $sel . '>' . $this->h($this->getNombreMes($mes)) . '</option>';
        }

        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TAB FUNCIONARIO
    |--------------------------------------------------------------------------
    | Genera la tabla HTML de la pestana Por funcionario.
    |
    | Uso:
    | - Recibe filas procesadas por getRowsFuncionario().
    | - Formatea horas y estado de diferencias.
    |
    | Retorna:
    | - Cadena HTML de la tabla.
    |--------------------------------------------------------------------------
    */
    public function renderTabFuncionario($rows)
    {
        $html = '<div class="table-responsive">';
        $html .= '<table id="tabla_historico_funcionario" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr>';
        $html .= '<th>Funcionario</th><th>Año</th><th>Mes</th><th>Colegio</th><th>Departamento</th>';
        $html .= '<th data-bs-toggle="tooltip" title="Horas lectivas históricas">Lectivas</th>';
        $html .= '<th>No lectivas</th><th>Téc. pedagógicas</th><th>No docentes</th><th>Total</th><th>Estado</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($row['funcionario']) . '</td>';
            $html .= '<td class="text-center">' . (int)$row['ano'] . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td>' . $this->h($row['colegio']) . '</td>';
            $html .= '<td>' . $this->h($row['departamento']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['hld_hl_total']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['hnld_total']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['htpd_total']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['hndd_total_horas_no_docentes']) . '</td>';
            $html .= '<td class="text-end fw-semibold">' . $this->nf($row['total_distribuidas']) . '</td>';
            $html .= '<td>' . $this->renderEstadoHorasBadge($row['diferencia']) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TAB DEPARTAMENTO
    |--------------------------------------------------------------------------
    | Genera la tabla HTML de la pestana Por departamento.
    |
    | Uso:
    | - Recibe filas procesadas por getRowsDepartamento().
    | - Muestra funcionario, colegio, mes y totales.
    |
    | Retorna:
    | - Cadena HTML de la tabla.
    |--------------------------------------------------------------------------
    */
    public function renderTabDepartamento($rows)
    {
        $html = '<div class="table-responsive">';
        $html .= '<table id="tabla_historico_departamento" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr>';
        $html .= '<th>Departamento</th><th>Funcionario</th><th>Año</th><th>Mes</th><th>Colegio</th><th>Lectivas</th><th>No lectivas</th><th>Total</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($row['departamento']) . '</td>';
            $html .= '<td>' . $this->h($row['funcionario']) . '</td>';
            $html .= '<td class="text-center">' . (int)$row['ano'] . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td>' . $this->h($row['colegio']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['hld_hl_total']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['hnld_total']) . '</td>';
            $html .= '<td class="text-end fw-semibold">' . $this->nf($row['total_horas']) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TAB COLEGIO
    |--------------------------------------------------------------------------
    | Genera la tabla HTML de la pestana Por colegio.
    |
    | Uso:
    | - Recibe filas procesadas por getRowsColegio().
    | - Muestra cantidad de funcionarios y bloques de horas.
    |
    | Retorna:
    | - Cadena HTML de la tabla.
    |--------------------------------------------------------------------------
    */
    public function renderTabColegio($rows)
    {
        $html = '<div class="table-responsive">';
        $html .= '<table id="tabla_historico_colegio" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr>';
        $html .= '<th>Colegio</th><th>Año</th><th>Mes</th><th>Funcionarios</th><th>Lectivas</th><th>No lectivas</th><th>Téc. pedagógicas</th><th>No docentes</th><th>Total horas</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($row['colegio']) . '</td>';
            $html .= '<td class="text-center">' . (int)$row['ano'] . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td class="text-center">' . number_format((int)$row['cantidad_funcionarios'], 0, ',', '.') . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_lectivas']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['tecnico']) . '</td>';
            $html .= '<td class="text-end">' . $this->nf($row['no_docentes']) . '</td>';
            $html .= '<td class="text-end fw-semibold">' . $this->nf($row['total_horas']) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TAB CONTRATOS
    |--------------------------------------------------------------------------
    | Genera la tabla HTML con el historico de contratos.
    |
    | Uso:
    | - Recibe filas procesadas por getRowsContratos().
    | - Muestra cambios administrativos detectados.
    |
    | Retorna:
    | - Cadena HTML de la tabla.
    |--------------------------------------------------------------------------
    */
    public function renderTabContratos($rows)
    {
        $html = '<div class="table-responsive">';
        $html .= '<table id="tabla_historico_contratos" class="table table-striped table-bordered table-hover tabla-historico w-100">';
        $html .= '<thead><tr>';
        $html .= '<th>Funcionario</th><th>Colegio</th><th>Año</th><th>Mes</th><th>ID contrato</th><th>ID ccosto</th><th>ID cargo</th><th>Sueldo</th><th>Tipo contrato</th><th>Ingreso</th><th>Inicio</th><th>Término</th><th>Cambios</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            $html .= '<td>' . $this->h($row['funcionario']) . '</td>';
            $html .= '<td>' . $this->h($row['colegio']) . '</td>';
            $html .= '<td class="text-center">' . (int)$row['ano'] . '</td>';
            $html .= '<td>' . $this->h($this->getNombreMesFila($row)) . '</td>';
            $html .= '<td class="text-center">' . (int)$row['id_contrato'] . '</td>';
            $html .= '<td class="text-center">' . (int)$row['id_ccosto'] . '</td>';
            $html .= '<td class="text-center">' . (int)$row['id_cargo'] . '</td>';
            $html .= '<td class="text-end">$ ' . number_format((float)$row['sueldo'], 0, ',', '.') . '</td>';
            $html .= '<td class="text-center">' . ((int)$row['id_contrato_tipo'] > 0 ? (int)$row['id_contrato_tipo'] : '-') . '</td>';
            $html .= '<td>' . $this->h($this->fmtFecha($row['fec_ingreso'])) . '</td>';
            $html .= '<td>' . $this->h($this->fmtFecha($row['fec_inicio_contrato'])) . '</td>';
            $html .= '<td>' . $this->h($this->fmtFecha($row['fec_fin_contrato'])) . '</td>';
            $html .= '<td>' . $this->renderCambiosBadge($row['cambios']) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | DATOS DE EXPORTACION POR TAB
    |--------------------------------------------------------------------------
    | Prepara titulos, columnas y filas para exportar la pestana activa.
    |
    | Uso:
    | - Ejecuta la consulta correspondiente segun el tab recibido.
    | - Convierte los datos al formato plano esperado por exportaciones.
    |
    | Retorna:
    | - Arreglo con title, columns y rows.
    |--------------------------------------------------------------------------
    */
    public function getTabExportData($tab, $filters)
    {
        switch ($tab) {
            case 'detalle':
                $rows = $this->getDetalleFuncionario($filters);
                return array(
                    'title' => 'Detalle mensual por funcionario',
                    'columns' => array('Mes', 'Clasificación docente', 'Lectivas', 'No lectivas', 'Téc. pedagógicas', 'No docentes', 'Total distribuido', 'Diferencia', 'Variación'),
                    'rows' => $this->mapRowsMensualExport($rows),
                );
            case 'cambios':
                $rows = $this->getCambiosDetectados($filters);
                return array(
                    'title' => 'Cambios detectados',
                    'columns' => array('Funcionario', 'Mes anterior', 'Mes actual', 'Valor anterior', 'Valor actual', 'Cambio', 'Tipo'),
                    'rows' => $this->mapRowsCambiosExport($rows),
                );
            case 'resumen':
            case 'desglose':
                $rows = $this->getResumenMensual($filters);
                return array(
                    'title' => 'Resumen mensual histórico',
                    'columns' => array('Mes', 'Clasificación docente', 'Lectivas', 'No lectivas', 'Téc. pedagógicas', 'No docentes', 'Total distribuido', 'Diferencia con clasificación', 'Variación mensual'),
                    'rows' => $this->mapRowsMensualExport($rows),
                );
            case 'departamento':
                $rows = $this->getRowsDepartamento($filters);
                return array(
                    'title' => 'Histórico por departamento',
                    'columns' => array('Departamento', 'Funcionario', 'Año', 'Mes', 'Colegio', 'Lectivas', 'No lectivas', 'Total'),
                    'rows' => $this->mapRowsDepartamentoExport($rows),
                );
            case 'colegio':
                $rows = $this->getRowsColegio($filters);
                return array(
                    'title' => 'Histórico por colegio',
                    'columns' => array('Colegio', 'Año', 'Mes', 'Cantidad funcionarios', 'Lectivas', 'No lectivas', 'Téc. pedagógicas', 'No docentes', 'Total horas'),
                    'rows' => $this->mapRowsColegioExport($rows),
                );
            case 'contratos':
                $rows = $this->getRowsContratos($filters);
                return array(
                    'title' => 'Histórico de contratos y sueldos',
                    'columns' => array('Funcionario', 'Colegio', 'Año', 'Mes', 'ID contrato', 'ID ccosto', 'ID cargo', 'Sueldo', 'Tipo contrato', 'Ingreso', 'Inicio', 'Término', 'Cambios'),
                    'rows' => $this->mapRowsContratosExport($rows),
                );
            case 'funcionario':
            default:
                $rows = $this->getRowsFuncionario($filters);
                return array(
                    'title' => 'Histórico por funcionario',
                    'columns' => array('Funcionario', 'Año', 'Mes', 'Colegio', 'Departamento', 'Lectivas', 'No lectivas', 'Téc. pedagógicas', 'No docentes', 'Total distribuidas', 'Estado'),
                    'rows' => $this->mapRowsFuncionarioExport($rows),
                );
        }
    }

    protected function mapRowsMensualExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $this->getNombreMesFila($row),
                $this->nf($row['ht']),
                $this->nf($row['lectivas']),
                $this->nf($row['no_lectivas']),
                $this->nf($row['tecnico']),
                $this->nf($row['no_docentes']),
                $this->nf($row['total_distribuido']),
                $this->nf($row['diferencia']),
                $this->formatearDelta($row['variacion']),
            );
        }
        return $out;
    }

    protected function mapRowsCambiosExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $row['funcionario'],
                $this->getNombreMesFila($row, 'mes_anterior', 'nombre_mes_anterior'),
                $this->getNombreMesFila($row, 'mes_actual', 'nombre_mes_actual'),
                $this->nf($row['valor_anterior']),
                $this->nf($row['valor_actual']),
                $this->formatearDelta($row['cambio']),
                $row['tipo'],
            );
        }
        return $out;
    }

    protected function mapRowsFuncionarioExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $row['funcionario'],
                (int)$row['ano'],
                $this->getNombreMesFila($row),
                $row['colegio'],
                $row['departamento'],
                $this->nf($row['hld_hl_total']),
                $this->nf($row['hnld_total']),
                $this->nf($row['htpd_total']),
                $this->nf($row['hndd_total_horas_no_docentes']),
                $this->nf($row['total_distribuidas']),
                $this->renderEstadoTexto($row['diferencia']),
            );
        }
        return $out;
    }

    protected function mapRowsDepartamentoExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $row['departamento'],
                $row['funcionario'],
                (int)$row['ano'],
                $this->getNombreMesFila($row),
                $row['colegio'],
                $this->nf($row['hld_hl_total']),
                $this->nf($row['hnld_total']),
                $this->nf($row['total_horas']),
            );
        }
        return $out;
    }

    protected function mapRowsColegioExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $row['colegio'],
                (int)$row['ano'],
                $this->getNombreMesFila($row),
                (int)$row['cantidad_funcionarios'],
                $this->nf($row['lectivas']),
                $this->nf($row['no_lectivas']),
                $this->nf($row['tecnico']),
                $this->nf($row['no_docentes']),
                $this->nf($row['total_horas']),
            );
        }
        return $out;
    }

    protected function mapRowsContratosExport($rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                $row['funcionario'],
                $row['colegio'],
                (int)$row['ano'],
                $this->getNombreMesFila($row),
                (int)$row['id_contrato'],
                (int)$row['id_ccosto'],
                (int)$row['id_cargo'],
                '$ ' . number_format((float)$row['sueldo'], 0, ',', '.'),
                (int)$row['id_contrato_tipo'],
                $this->fmtFecha($row['fec_ingreso']),
                $this->fmtFecha($row['fec_inicio_contrato']),
                $this->fmtFecha($row['fec_fin_contrato']),
                implode(', ', $row['cambios']),
            );
        }
        return $out;
    }

    protected function buildWhereHistorico($filters, $alias, $includeMesSeleccion = true, $ignore = array())
    {
        $conds = array('1=1');
        $ignoreMap = array_flip($ignore);

        if ($filters['ano'] > 0) {
            $conds[] = $alias . '.ano = ' . (int)$filters['ano'];
        }

        if ($includeMesSeleccion && $filters['mes'] > 0 && !isset($ignoreMap['mes'])) {
            $conds[] = $alias . '.mes = ' . (int)$filters['mes'];
        }

        // Permisos por colegio: el superadmin (id_colegio = 15) puede consultar todos los colegios;
        // los demas usuarios deben quedar restringidos al colegio guardado en sesion.
        if ($filters['id_colegio'] > 0 && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$filters['id_colegio'];
        } elseif (!$this->esSuperadmin && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$this->idColegioSesion;
        }

        if (!isset($ignoreMap['id_ccosto'])) {
            $conds[] = $alias . '.id_ccosto = ' . self::CCOSTO_DEFAULT;
        }

        if ($filters['id_funcionario'] > 0 && !isset($ignoreMap['id_funcionario'])) {
            $conds[] = $alias . '.id_funcionario = ' . (int)$filters['id_funcionario'];
        }

        if ($filters['id_departamento'] > 0 && !isset($ignoreMap['id_departamento'])) {
            $conds[] = $alias . '.cd_asignatura_1 = ' . (int)$filters['id_departamento'];
        }

        return 'WHERE ' . implode(' AND ', $conds);
    }

    protected function buildWhereContratos($filters, $alias, $includeMesSeleccion = true, $ignore = array())
    {
        $conds = array('1=1');
        $ignoreMap = array_flip($ignore);

        if ($filters['ano'] > 0) {
            $conds[] = $alias . '.ano = ' . (int)$filters['ano'];
        }

        if ($includeMesSeleccion && $filters['mes'] > 0 && !isset($ignoreMap['mes'])) {
            $conds[] = $alias . '.mes = ' . (int)$filters['mes'];
        }

        // Permisos por colegio: el superadmin (id_colegio = 15) puede consultar todos los colegios;
        // los demas usuarios deben quedar restringidos al colegio guardado en sesion.
        if ($filters['id_colegio'] > 0 && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$filters['id_colegio'];
        } elseif (!$this->esSuperadmin && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$this->idColegioSesion;
        }

        if ($filters['id_ccosto'] > 0 && !isset($ignoreMap['id_ccosto'])) {
            $conds[] = $alias . '.id_ccosto = ' . (int)$filters['id_ccosto'];
        }

        if ($filters['id_funcionario'] > 0 && !isset($ignoreMap['id_funcionario'])) {
            $conds[] = $alias . '.id_funcionario = ' . (int)$filters['id_funcionario'];
        }

        return 'WHERE ' . implode(' AND ', $conds);
    }

    protected function getHistoricoMensualBaseSql($filters, $includeMesSeleccion = true, $ignore = array())
    {
        $where = $this->buildWhereHistorico($filters, 'h', $includeMesSeleccion, $ignore);
        return "(
            SELECT
                h.ano,
                h.mes,
                m.nombre AS nombre_mes,
                m.nombre_corto,
                m.orden,
                h.id_funcionario,
                h.id_colegio,
                h.id_ccosto,
                MAX(COALESCE(h.cd_horas_total, 0)) AS cd_horas_total,
                MAX(COALESCE(h.hld_hl_total, 0)) AS hld_hl_total,
                MAX(COALESCE(h.hnld_total, 0)) AS hnld_total,
                MAX(COALESCE(h.htpd_total, 0)) AS htpd_total,
                MAX(COALESCE(h.hndd_total_horas_no_docentes, 0)) AS hndd_total_horas_no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m
                ON m.id_mes = h.mes
            {$where}
            GROUP BY h.ano, h.mes, m.nombre, m.nombre_corto, m.orden, h.id_funcionario, h.id_colegio, h.id_ccosto
        )";
    }

    protected function resolverColegioAdministrable($idColegio)
    {
        $idColegio = (int)$idColegio;
        // Permisos por colegio: el superadmin (id_colegio = 15) puede resolver cualquier colegio;
        // los demas usuarios siempre operan con el colegio guardado en sesion.
        if (!$this->esSuperadmin) {
            return (int)$this->idColegioSesion;
        }
        return $idColegio > 0 ? $idColegio : 0;
    }

    protected function tableExists($table)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string)$table)) {
            return false;
        }

        $tableSql = $this->db->escape($table);
        $rs = $this->db->consulta("SHOW TABLES LIKE '{$tableSql}'");
        return $rs && $this->db->num_rows($rs) > 0;
    }

    protected function getTableColumns($table)
    {
        if (!$this->tableExists($table)) {
            return array();
        }

        $columns = array();
        $rs = $this->db->consulta("SHOW COLUMNS FROM `{$table}`");
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            if (!empty($row['Field'])) {
                $columns[] = (string)$row['Field'];
            }
        }
        return $columns;
    }

    protected function buildInsertSnapshotSql($ano, $mes, $idColegio, $observacionSql, $idCcosto = self::CCOSTO_DEFAULT)
    {
        $ano = (int)$ano;
        $mes = (int)$mes;
        $idColegio = (int)$idColegio;
        $idCcosto = (int)$idCcosto > 0 ? (int)$idCcosto : self::CCOSTO_DEFAULT;
        $histColumns = $this->getTableColumns('historico_datos_funcionarios');
        $turnosExiste = $this->tableExists('turnos_lectura_en_horas_lectivas');
        $hldTurnoLecturaExpr = $this->db->columnExists('horas_lectivas_docente', 'hl_turno_lectura')
            ? 'COALESCE(hld.hl_turno_lectura, 0)'
            : ($this->db->columnExists('horas_lectivas_docente', 'turno_lectura') ? 'COALESCE(hld.turno_lectura, 0)' : '0');

        $map = array(
            'ano' => (string)$ano,
            'mes' => (string)$mes,
            'id_funcionario' => 'cd.id_funcionario',
            'id_colegio' => 'cd.id_colegio',
            'id_ccosto' => (string)$idCcosto,
            'cd_horas_total' => 'COALESCE(cd.horas_total, 0)',
            'cd_prof_jefe' => 'COALESCE(cd.prof_jefe, 0)',
            'cd_jefe_departamento' => 'COALESCE(cd.jefe_departamento, 0)',
            'cd_coordinador' => 'COALESCE(cd.coordinador, 0)',
            'cd_id_tipo_coordinador' => 'cd.id_tipo_coordinador',
            'cd_id_nivel_educativo' => 'cd.id_nivel_educativo',
            'cd_asignatura_1' => 'cd.asignatura_1',
            'cd_asignatura_2' => 'cd.asignatura_2',
            'cd_asignatura_3' => 'cd.asignatura_3',
            'cd_electivo_depto' => 'cd.electivo_depto',
            'cd_created_at' => 'cd.created_at',
            'cd_updated_at' => 'cd.updated_at',
            'hld_hl_asig1' => 'COALESCE(hld.hl_asig1, 0)',
            'hld_hl_asig2' => 'COALESCE(hld.hl_asig2, 0)',
            'hld_hl_asig3' => 'COALESCE(hld.hl_asig3, 0)',
            'hld_hl_electiva' => 'COALESCE(hld.hl_electiva, 0)',
            'hld_hl_acomp_coach' => 'COALESCE(hld.hl_acomp_coach, 0)',
            'hld_hl_form_asamblea' => 'COALESCE(hld.hl_form_asamblea, 0)',
            'hld_hl_turno_lectura' => $hldTurnoLecturaExpr,
            'hld_hl_total' => 'COALESCE(hld.hl_total, 0)',
            'hld_created_at' => 'hld.created_at',
            'hld_updated_at' => 'hld.updated_at',
            'hnld_planificacion' => 'COALESCE(hnld.planificacion, 0)',
            'hnld_jefatura_curso' => 'COALESCE(hnld.jefatura_curso, 0)',
            'hnld_tutoria' => 'COALESCE(hnld.tutoria, 0)',
            'hnld_perfeccionamiento_martes' => 'COALESCE(hnld.perfeccionamiento_martes, 0)',
            'hnld_academia_contrato' => 'COALESCE(hnld.academia_contrato, 0)',
            'hnld_extra_programaticas' => 'COALESCE(hnld.extra_programaticas, 0)',
            'hnld_laboratorio' => 'COALESCE(hnld.laboratorio, 0)',
            'hnld_encargado_epc' => 'COALESCE(hnld.encargado_epc, 0)',
            'hnld_turno_almuerzo' => 'COALESCE(hnld.turno_almuerzo, 0)',
            'hnld_turno_patio' => 'COALESCE(hnld.turno_patio, 0)',
            'hnld_turno_entrada_salida' => 'COALESCE(hnld.turno_entrada_salida, 0)',
            'hnld_otras_horas' => 'COALESCE(hnld.otras_horas, 0)',
            'hnld_descripcion_otras' => 'hnld.descripcion_otras',
            'hnld_total' => 'COALESCE(hnld.total, 0)',
            'hnld_created_at' => 'hnld.created_at',
            'hnld_updated_at' => 'hnld.updated_at',
            'htpd_coordinacion' => 'COALESCE(htpd.coordinacion, 0)',
            'htpd_jefe_departamento' => 'COALESCE(htpd.jefe_departamento, 0)',
            'htpd_encargado_utp' => 'COALESCE(htpd.encargado_utp, 0)',
            'htpd_otras_horas' => 'COALESCE(htpd.otras_horas, 0)',
            'htpd_descripcion_otras' => 'htpd.descripcion_otras',
            'htpd_total' => 'COALESCE(htpd.total, 0)',
            'htpd_created_at' => 'htpd.created_at',
            'htpd_updated_at' => 'htpd.updated_at',
            'hndd_horas' => 'COALESCE(hndd.horas, 0)',
            'hndd_descripcion' => 'hndd.descripcion',
            'hndd_total_horas_no_docentes' => 'COALESCE(hndd.total_horas_no_docentes, 0)',
            'hndd_created_at' => 'hndd.created_at',
            'hndd_updated_at' => 'hndd.updated_at',
            'observacion' => $observacionSql,
            'created_at' => 'NOW()',
            'updated_at' => 'NOW()',
        );

        $turnosMap = array(
            'tleh_hl_cronologica' => 'COALESCE(tleh.hl_cronologica, 0)',
            'tleh_htp_cronologica' => 'COALESCE(tleh.htp_cronologica, 0)',
            'tleh_otras_no_doc_cronologica' => 'COALESCE(tleh.otras_no_doc_cronologica, 0)',
            'tleh_hnl_cronologica' => 'COALESCE(tleh.hnl_cronologica, 0)',
            'tleh_hl_ht_pct' => 'COALESCE(tleh.hl_ht_pct, 0)',
            'tleh_hnl_ht_pct' => 'COALESCE(tleh.hnl_ht_pct, 0)',
            'tleh_created_at' => 'tleh.created_at',
            'tleh_updated_at' => 'tleh.updated_at',
        );

        foreach ($turnosMap as $column => $expr) {
            $map[$column] = $turnosExiste ? $expr : (strpos($column, '_created_at') !== false || strpos($column, '_updated_at') !== false ? 'NULL' : '0');
        }

        $insertColumns = array();
        $selectExpressions = array();
        foreach ($histColumns as $column) {
            if ($column === 'id_historico' || !isset($map[$column])) {
                continue;
            }
            $insertColumns[] = "`{$column}`";
            $selectExpressions[] = $map[$column] . " AS `{$column}`";
        }

        if (empty($insertColumns)) {
            throw new RuntimeException('No se pudieron resolver columnas para historico_datos_funcionarios.');
        }

        $joinTurnos = $turnosExiste ? "
            LEFT JOIN turnos_lectura_en_horas_lectivas tleh
                ON tleh.id_funcionario = cd.id_funcionario
               AND tleh.id_colegio = cd.id_colegio
               AND tleh.ano = cd.ano
        " : '';

        return "
            INSERT INTO historico_datos_funcionarios (" . implode(', ', $insertColumns) . ")
            SELECT " . implode(",\n                ", $selectExpressions) . "
            FROM clasificacion_docente cd
            INNER JOIN funcionario_colegio fc
                ON fc.id_funcionario = cd.id_funcionario
               AND fc.id_colegio = cd.id_colegio
               AND fc.vigente = 'si'
            LEFT JOIN horas_lectivas_docente hld
                ON hld.id_funcionario = cd.id_funcionario
               AND hld.id_colegio = cd.id_colegio
               AND hld.ano = cd.ano
            LEFT JOIN horas_no_lectivas_docente hnld
                ON hnld.id_funcionario = cd.id_funcionario
               AND hnld.id_colegio = cd.id_colegio
               AND hnld.ano = cd.ano
            LEFT JOIN horas_tecnico_pedagogicas_docente htpd
                ON htpd.id_funcionario = cd.id_funcionario
               AND htpd.id_colegio = cd.id_colegio
               AND htpd.ano = cd.ano
            LEFT JOIN horas_no_docentes_docente hndd
                ON hndd.id_funcionario = cd.id_funcionario
               AND hndd.id_colegio = cd.id_colegio
               AND hndd.ano = cd.ano
            {$joinTurnos}
            WHERE cd.ano = {$ano}
              AND cd.id_colegio = {$idColegio}
        ";
    }

    protected function queryAll($sql)
    {
        $rows = array();
        $rs = $this->db->consulta($sql);
        while ($rs && ($row = $this->db->fetch_array($rs))) {
            $rows[] = $row;
        }
        return $rows;
    }

    protected function queryOne($sql)
    {
        $rs = $this->db->consulta($sql);
        if ($rs && $this->db->num_rows($rs) > 0) {
            return $this->db->fetch_array($rs);
        }
        return array();
    }

    protected function h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    protected function nf($value)
    {
        return number_format($this->toFloat($value), 2, ',', '.');
    }

    protected function toFloat($value)
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float)$value;
        }

        $value = str_replace('.', '', (string)$value);
        $value = str_replace(',', '.', $value);
        return is_numeric($value) ? (float)$value : 0.0;
    }

    protected function normalizarFilasMensuales($rows)
    {
        $out = array();
        $previo = null;
        foreach ($rows as $row) {
            $lectivas = $this->toFloat(isset($row['lectivas']) ? $row['lectivas'] : 0);
            $noLectivas = $this->toFloat(isset($row['no_lectivas']) ? $row['no_lectivas'] : 0);
            $tecnico = $this->toFloat(isset($row['tecnico']) ? $row['tecnico'] : 0);
            $noDocentes = $this->toFloat(isset($row['no_docentes']) ? $row['no_docentes'] : 0);
            $ht = $this->toFloat(isset($row['ht']) ? $row['ht'] : 0);
            $totalDistribuido = round($lectivas + $noLectivas + $tecnico + $noDocentes, 2);
            $variacion = $previo ? round($totalDistribuido - $previo['total_distribuido'], 2) : 0;

            $fila = array(
                'mes' => (int)$row['mes'],
                'nombre_mes' => isset($row['nombre_mes']) ? (string)$row['nombre_mes'] : $this->getNombreMes((int)$row['mes']),
                'nombre_corto' => isset($row['nombre_corto']) ? (string)$row['nombre_corto'] : '',
                'ht' => $ht,
                'lectivas' => $lectivas,
                'no_lectivas' => $noLectivas,
                'tecnico' => $tecnico,
                'no_docentes' => $noDocentes,
                'total_distribuido' => $totalDistribuido,
                'diferencia' => round($ht - $totalDistribuido, 2),
                'variacion' => $variacion,
                'bloques_cambio' => $this->calcularBloquesCambio($row, $previo),
            );

            $out[] = $fila;
            $previo = $fila;
        }

        return $out;
    }

    protected function calcularBloquesCambio($row, $previo)
    {
        if (!$previo) {
            return array();
        }

        $mapa = array(
            'ht' => 'Clasificación',
            'lectivas' => 'Lectivas',
            'no_lectivas' => 'No lectivas',
            'tecnico' => 'Técnico pedagógicas',
            'no_docentes' => 'No docentes',
        );
        $cambios = array();
        foreach ($mapa as $campo => $label) {
            $actual = $this->toFloat(isset($row[$campo]) ? $row[$campo] : 0);
            $anterior = $this->toFloat(isset($previo[$campo]) ? $previo[$campo] : 0);
            if (abs($actual - $anterior) >= 0.01) {
                $cambios[] = $label;
            }
        }
        return $cambios;
    }

    protected function buildLineChartFromRows($rows)
    {
        $labels = array();
        $ht = array();
        $distribuido = array();
        $diferencia = array();
        foreach ($rows as $row) {
            $labels[] = isset($row['nombre_mes']) ? (string)$row['nombre_mes'] : $this->getNombreMes((int)$row['mes']);
            $ht[] = $this->toFloat($row['ht']);
            $distribuido[] = $this->toFloat($row['total_distribuido']);
            $diferencia[] = $this->toFloat($row['diferencia']);
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array('label' => 'Clasificación docente', 'borderColor' => '#004E8C', 'backgroundColor' => 'rgba(0,78,140,.10)', 'fill' => false, 'tension' => .32, 'data' => $ht),
                array('label' => 'Total distribuido', 'borderColor' => '#198754', 'backgroundColor' => 'rgba(25,135,84,.10)', 'fill' => false, 'tension' => .32, 'data' => $distribuido),
                array('label' => 'Diferencia con clasificación', 'borderColor' => '#dc3545', 'backgroundColor' => 'rgba(220,53,69,.10)', 'fill' => false, 'tension' => .32, 'data' => $diferencia),
            ),
        );
    }

    protected function buildBlocksChartFromRows($rows)
    {
        $labels = array();
        $lectivas = array();
        $noLectivas = array();
        $tecnico = array();
        $noDocentes = array();
        foreach ($rows as $row) {
            $labels[] = isset($row['nombre_mes']) ? (string)$row['nombre_mes'] : $this->getNombreMes((int)$row['mes']);
            $lectivas[] = $this->toFloat($row['lectivas']);
            $noLectivas[] = $this->toFloat($row['no_lectivas']);
            $tecnico[] = $this->toFloat($row['tecnico']);
            $noDocentes[] = $this->toFloat($row['no_docentes']);
        }

        return array(
            'labels' => $labels,
            'datasets' => array(
                array('label' => 'Lectivas', 'backgroundColor' => '#004E8C', 'data' => $lectivas),
                array('label' => 'No lectivas', 'backgroundColor' => '#d6a74b', 'data' => $noLectivas),
                array('label' => 'Técnico pedagógicas', 'backgroundColor' => '#4d8f3a', 'data' => $tecnico),
                array('label' => 'No docentes', 'backgroundColor' => '#7b8794', 'data' => $noDocentes),
            ),
        );
    }

    protected function estadoVariacion($delta)
    {
        $delta = $this->toFloat($delta);
        if (abs($delta) < 0.01) {
            return 'neutral';
        }
        return $delta > 0 ? 'up' : 'down';
    }

    protected function textoTipoVariacion($delta)
    {
        $delta = $this->toFloat($delta);
        if (abs($delta) < 0.01) {
            return 'sin cambio';
        }
        return $delta > 0 ? 'aumento de horas' : 'baja de horas';
    }

    protected function formatearDelta($delta)
    {
        $delta = $this->toFloat($delta);
        $signo = $delta > 0 ? '+' : '';
        return $signo . $this->nf($delta);
    }

    protected function renderVariacionBadge($delta)
    {
        $estado = $this->estadoVariacion($delta);
        $class = 'bg-secondary-subtle text-secondary';
        $icon = 'bi-dash-lg';
        if ($estado === 'up') {
            $class = 'bg-success-subtle text-success';
            $icon = 'bi-arrow-up-right';
        } elseif ($estado === 'down') {
            $class = 'bg-danger-subtle text-danger';
            $icon = 'bi-arrow-down-right';
        }

        return '<span class="badge rounded-pill ' . $class . '"><i class="bi ' . $icon . '"></i> ' . $this->h($this->formatearDelta($delta)) . '</span>';
    }

    protected function renderTipoCambioBadge($texto, $estado)
    {
        $class = 'bg-secondary-subtle text-secondary';
        if ($estado === 'up') {
            $class = 'bg-success-subtle text-success';
        } elseif ($estado === 'down') {
            $class = 'bg-danger-subtle text-danger';
        }
        return '<span class="badge rounded-pill ' . $class . '">' . $this->h($texto) . '</span>';
    }

    protected function renderBloquesCambio($bloques)
    {
        if (!is_array($bloques) || empty($bloques)) {
            return '<span class="badge rounded-pill bg-secondary-subtle text-secondary">Sin cambios</span>';
        }

        $html = '';
        foreach ($bloques as $bloque) {
            $html .= '<span class="badge rounded-pill bg-primary-subtle text-primary me-1">' . $this->h($bloque) . '</span>';
        }
        return $html;
    }

    protected function renderEmptyState()
    {
        return '<div class="hist-empty"><i class="bi bi-inbox"></i><p>No existen datos históricos para los filtros seleccionados</p></div>';
    }

    protected function nombreDepto($row, $prefix)
    {
        $corto = isset($row[$prefix . '_corto']) ? trim((string)$row[$prefix . '_corto']) : '';
        $nombre = isset($row[$prefix . '_nombre']) ? trim((string)$row[$prefix . '_nombre']) : '';
        if ($corto !== '') {
            return $corto;
        }
        if ($nombre !== '') {
            return $nombre;
        }
        return 'Sin departamento';
    }

    protected function renderDesgloseCard($titulo, $items, $total, $icon)
    {
        $html = '<div class="col-12 col-xl-6"><article class="hist-breakdown-card">';
        $html .= '<div class="hist-breakdown-title"><span><i class="bi ' . $this->h($icon) . '"></i> ' . $this->h($titulo) . '</span><strong>' . $this->nf($total) . '</strong></div>';
        $html .= '<div class="hist-breakdown-list">';
        foreach ($items as $item) {
            $valor = $this->toFloat($item[1]);
            if (abs($valor) < 0.01) {
                continue;
            }
            $html .= '<div class="hist-breakdown-row"><span>' . $this->h($item[0]) . '</span><strong>' . $this->nf($valor) . '</strong></div>';
        }
        $html .= '</div></article></div>';
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER NOMBRE DE MES
    |--------------------------------------------------------------------------
    | Resuelve la etiqueta de un mes usando el catalogo cargado desde la tabla
    | meses.
    |
    | Uso:
    | - Recibe el numero de mes almacenado en el historico.
    | - Mantiene una respuesta generica si el id no existe en el catalogo.
    |
    | Retorna:
    | - Nombre del mes o texto generico.
    |--------------------------------------------------------------------------
    */
    public function getNombreMes($mes)
    {
        return isset($this->meses[(int)$mes]) ? $this->meses[(int)$mes] : 'Mes';
    }

    protected function getNombreMesFila($row, $mesKey = 'mes', $nombreKey = 'nombre_mes')
    {
        if (isset($row[$nombreKey]) && trim((string)$row[$nombreKey]) !== '') {
            return (string)$row[$nombreKey];
        }
        return $this->getNombreMes(isset($row[$mesKey]) ? (int)$row[$mesKey] : 0);
    }

    protected function getNombreColegio($idColegio)
    {
        $idColegio = (int)$idColegio;
        if ($idColegio <= 0) {
            return 'Todos los colegios';
        }

        $sql = "SELECT nom_colegio FROM colegio WHERE id_colegio = {$idColegio} LIMIT 1";
        $row = $this->queryOne($sql);
        return isset($row['nom_colegio']) && $row['nom_colegio'] !== '' ? (string)$row['nom_colegio'] : ('Colegio ' . $idColegio);
    }

    protected function getNombreCentroCosto($idCcosto)
    {
        $idCcosto = (int)$idCcosto;
        if ($idCcosto <= 0) {
            return 'Todos los centros de costo';
        }

        $sql = "
            SELECT nom_ccosto, nom_corto
            FROM ccosto
            WHERE id_ccosto = {$idCcosto}
            LIMIT 1
        ";
        $row = $this->queryOne($sql);
        if (!empty($row['nom_ccosto'])) {
            return $idCcosto . ' - ' . (string)$row['nom_ccosto'];
        }
        if (!empty($row['nom_corto'])) {
            return $idCcosto . ' - ' . (string)$row['nom_corto'];
        }

        return (string)$idCcosto;
    }

    protected function getTrendState($value, $average)
    {
        $value = $this->toFloat($value);
        $average = $this->toFloat($average);

        if ($average <= 0) {
            return 'neutral';
        }

        $delta = $value - $average;
        if (abs($delta) <= 0.01) {
            return 'neutral';
        }

        return ($delta > 0) ? 'up' : 'down';
    }

    protected function renderTrendBadge($trend)
    {
        if ($trend === 'up') {
            return '<span class="hist-trend hist-trend-up"><i class="bi bi-arrow-up-right"></i></span>';
        }
        if ($trend === 'down') {
            return '<span class="hist-trend hist-trend-down"><i class="bi bi-arrow-down-right"></i></span>';
        }
        return '<span class="hist-trend hist-trend-neutral"><i class="bi bi-dash-lg"></i></span>';
    }

    protected function renderEstadoHorasBadge($diferencia)
    {
        $texto = $this->renderEstadoTexto($diferencia);
        $class = 'bg-success-subtle text-success';

        if (abs((float)$diferencia) >= 1) {
            $class = 'bg-warning-subtle text-warning-emphasis';
        }
        if (abs((float)$diferencia) >= 5) {
            $class = 'bg-danger-subtle text-danger';
        }

        return '<span class="badge rounded-pill ' . $class . '">' . $this->h($texto) . '</span>';
    }

    protected function renderEstadoTexto($diferencia)
    {
        $diferencia = (float)$diferencia;
        if (abs($diferencia) < 0.01) {
            return 'Cuadrado';
        }
        if ($diferencia > 0) {
            return 'Faltan ' . $this->nf(abs($diferencia)) . ' hrs';
        }
        return 'Exceso ' . $this->nf(abs($diferencia)) . ' hrs';
    }

    protected function renderCambiosBadge($cambios)
    {
        if (!is_array($cambios) || empty($cambios)) {
            return '<span class="badge rounded-pill bg-secondary-subtle text-secondary">Sin cambios</span>';
        }

        $html = '';
        foreach ($cambios as $cambio) {
            $html .= '<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis me-1">' . $this->h($cambio) . '</span>';
        }
        return $html;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER TAB HORAS TOTALES
    |--------------------------------------------------------------------------
    | Genera el contenido HTML de la vista de horas totales del historico.
    |
    | Uso:
    | - Recibe el resumen general y el resumen mensual ya calculados.
    | - Muestra tarjetas de totales y la tabla mensual asociada.
    |
    | Retorna:
    | - Cadena HTML para la pestana de horas totales.
    |--------------------------------------------------------------------------
    */
    public function renderTabHorasTotales($summary, $resumenMensual)
    {
        $totalDistribuido = round(
            $summary['total_lectivas'] +
            $summary['total_no_lectivas'] +
            $summary['total_tecnico'] +
            $summary['total_no_docentes'],
            2
        );

        $cards = array(
            array(
                'label' => 'Total Horas Lectivas',
                'value' => $this->nf($summary['total_lectivas']),
                'meta'  => 'Promedio: ' . $this->nf($summary['promedio_lectivas']),
                'icon'  => 'bi-journal-bookmark-fill',
                'tone'  => 'lectivas',
            ),
            array(
                'label' => 'Total Horas No Lectivas',
                'value' => $this->nf($summary['total_no_lectivas']),
                'meta'  => 'Promedio: ' . $this->nf($summary['promedio_no_lectivas']),
                'icon'  => 'bi-stack',
                'tone'  => 'hnl',
            ),
            array(
                'label' => 'Total Téc. Pedagógicas',
                'value' => $this->nf($summary['total_tecnico']),
                'meta'  => 'Promedio: ' . $this->nf($summary['promedio_tecnico']),
                'icon'  => 'bi-diagram-3-fill',
                'tone'  => 'htp',
            ),
            array(
                'label' => 'Total Horas No Docentes',
                'value' => $this->nf($summary['total_no_docentes']),
                'meta'  => 'Promedio: ' . $this->nf($summary['promedio_no_docentes']),
                'icon'  => 'bi-briefcase-fill',
                'tone'  => 'ond',
            ),
            array(
                'label' => 'Total Distribuido',
                'value' => $this->nf($totalDistribuido),
                'meta'  => (int)$summary['total_funcionarios'] . ' funcionario(s)',
                'icon'  => 'bi-calculator-fill',
                'tone'  => 'primary',
            ),
        );

        $html = '<div class="row g-3 mb-4">';
        foreach ($cards as $card) {
            $html .= '<div class="col-12 col-sm-6 col-xl">';
            $html .= '<article class="hist-card hist-card-' . $this->h($card['tone']) . '">';
            $html .= '<div class="hist-card-meta">' . $this->h($card['meta']) . '</div>';
            $html .= '<div class="hist-card-icon"><i class="bi ' . $this->h($card['icon']) . '"></i></div>';
            $html .= '<div class="hist-card-value">' . $this->h($card['value']) . '</div>';
            $html .= '<div class="hist-card-label">' . $this->h($card['label']) . '</div>';
            $html .= '</article></div>';
        }
        $html .= '</div>';
        $html .= $this->renderTablaResumenMensual($resumenMensual);

        return $html;
    }

    protected function fmtFecha($fecha)
    {
        if ($fecha === null || $fecha === '' || $fecha === '0000-00-00') {
            return '-';
        }

        $ts = strtotime((string)$fecha);
        if ($ts === false) {
            return (string)$fecha;
        }

        return date('d-m-Y', $ts);
    }

    // =========================================================================
    // MÓDULO HISTORIAL — métodos exclusivos de presupuesto/historial.php
    // No modificar ni llamar desde presupuesto_1.php
    // =========================================================================

    protected function esMesActualSeleccionado($filters)
    {
        return (int)$filters['ano'] === (int)date('Y') && (int)$filters['mes'] === (int)date('n');
    }

    protected function buildWhereActualDocente($filters, $alias = 'cd', $ignore = array())
    {
        $conds = array('1=1');
        $ignoreMap = array_flip($ignore);

        if ($filters['ano'] > 0) {
            $conds[] = $alias . '.ano = ' . (int)$filters['ano'];
        }

        if ($filters['id_colegio'] > 0 && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$filters['id_colegio'];
        } elseif (!$this->esSuperadmin && !isset($ignoreMap['id_colegio'])) {
            $conds[] = $alias . '.id_colegio = ' . (int)$this->idColegioSesion;
        }

        if (!isset($ignoreMap['id_ccosto'])) {
            if ($this->db->columnExists('clasificacion_docente', 'id_ccosto')) {
                $conds[] = $alias . '.id_ccosto = ' . self::CCOSTO_DEFAULT;
            } elseif ($this->tableExists('funcionario_contrato') && $this->db->columnExists('funcionario_contrato', 'id_ccosto')) {
                $conds[] = "EXISTS (
                    SELECT 1
                    FROM funcionario_contrato cct
                    WHERE cct.id_funcionario = {$alias}.id_funcionario
                      AND cct.id_colegio = {$alias}.id_colegio
                      AND cct.id_ccosto = " . self::CCOSTO_DEFAULT . "
                )";
            }
            // Si id_ccosto no existe en clasificacion_docente ni en funcionario_contrato,
            // no se inventa columna; el filtro debe aplicarse donde el modelo de datos lo exponga.
        }

        if ($filters['id_funcionario'] > 0 && !isset($ignoreMap['id_funcionario'])) {
            $conds[] = $alias . '.id_funcionario = ' . (int)$filters['id_funcionario'];
        }

        if ($filters['id_departamento'] > 0 && !isset($ignoreMap['id_departamento'])) {
            $conds[] = $alias . '.asignatura_1 = ' . (int)$filters['id_departamento'];
        }

        return 'WHERE ' . implode(' AND ', $conds);
    }

    protected function getActualBaseSql($filters, $ignore = array())
    {
        $where = $this->buildWhereActualDocente($filters, 'cd', $ignore);
        return "(
            SELECT
                cd.id_funcionario,
                cd.id_colegio,
                cd.asignatura_1 AS cd_asignatura_1,
                cd.asignatura_2 AS cd_asignatura_2,
                cd.asignatura_3 AS cd_asignatura_3,
                cd.electivo_depto AS cd_electivo_depto,
                ROUND(COALESCE(cd.horas_total, 0), 2) AS total_horas_profesor,
                ROUND(COALESCE(hld.hl_asig1, 0), 2) AS lectivas_asig1,
                ROUND(COALESCE(hld.hl_asig2, 0), 2) AS lectivas_asig2,
                ROUND(COALESCE(hld.hl_asig3, 0), 2) AS lectivas_asig3,
                ROUND(COALESCE(hld.hl_electiva, 0), 2) AS lectivas_electiva,
                ROUND(COALESCE(hld.hl_total, 0), 2) AS lectivas,
                ROUND(COALESCE(hnld.total, 0), 2) AS no_lectivas,
                ROUND(COALESCE(htpd.total, 0), 2) AS tecnico,
                ROUND(COALESCE(hndd.total_horas_no_docentes, 0), 2) AS no_docentes,
                ROUND(
                    COALESCE(hld.hl_total, 0) +
                    COALESCE(hnld.total, 0) +
                    COALESCE(htpd.total, 0) +
                    COALESCE(hndd.total_horas_no_docentes, 0)
                , 2) AS total_distribuido
            FROM clasificacion_docente cd
            LEFT JOIN horas_lectivas_docente hld
                ON hld.id_funcionario = cd.id_funcionario
               AND hld.id_colegio = cd.id_colegio
               AND hld.ano = cd.ano
            LEFT JOIN horas_no_lectivas_docente hnld
                ON hnld.id_funcionario = cd.id_funcionario
               AND hnld.id_colegio = cd.id_colegio
               AND hnld.ano = cd.ano
            LEFT JOIN horas_tecnico_pedagogicas_docente htpd
                ON htpd.id_funcionario = cd.id_funcionario
               AND htpd.id_colegio = cd.id_colegio
               AND htpd.ano = cd.ano
            LEFT JOIN horas_no_docentes_docente hndd
                ON hndd.id_funcionario = cd.id_funcionario
               AND hndd.id_colegio = cd.id_colegio
               AND hndd.ano = cd.ano
            {$where}
        )";
    }

    public function getHistorialKpisActual($filters)
    {
        $base = $this->getActualBaseSql($filters);
        $sql = "
            SELECT
                ROUND(SUM(total_horas_profesor), 2) AS total_horas_profesor,
                ROUND(SUM(total_distribuido), 2) AS total_distribuido,
                ROUND(SUM(lectivas), 2) AS total_lectivas,
                ROUND(SUM(no_lectivas), 2) AS total_no_lectivas,
                ROUND(SUM(tecnico), 2) AS total_tecnico,
                ROUND(SUM(no_docentes), 2) AS total_no_docentes,
                COUNT(DISTINCT CASE WHEN ROUND(total_horas_profesor - total_distribuido, 2) = 0 THEN id_funcionario END) AS func_completos,
                COUNT(DISTINCT CASE WHEN ROUND(total_horas_profesor - total_distribuido, 2) > 0 THEN id_funcionario END) AS func_faltantes,
                COUNT(DISTINCT CASE WHEN ROUND(total_horas_profesor - total_distribuido, 2) < 0 THEN id_funcionario END) AS func_exceso,
                COUNT(DISTINCT id_funcionario) AS total_funcionarios,
                ROUND(SUM(CASE WHEN total_horas_profesor - total_distribuido > 0 THEN total_horas_profesor - total_distribuido ELSE 0 END), 2) AS horas_faltantes,
                ROUND(SUM(CASE WHEN total_horas_profesor - total_distribuido < 0 THEN ABS(total_horas_profesor - total_distribuido) ELSE 0 END), 2) AS horas_exceso
            FROM {$base} actual
        ";

        $row = $this->queryOne($sql);
        $totalProf = $this->toFloat(isset($row['total_horas_profesor']) ? $row['total_horas_profesor'] : 0);
        $totalDist = $this->toFloat(isset($row['total_distribuido']) ? $row['total_distribuido'] : 0);

        return array(
            'total_horas_profesor' => $totalProf,
            'total_distribuido'    => $totalDist,
            'total_lectivas'       => $this->toFloat(isset($row['total_lectivas']) ? $row['total_lectivas'] : 0),
            'total_no_lectivas'    => $this->toFloat(isset($row['total_no_lectivas']) ? $row['total_no_lectivas'] : 0),
            'total_tecnico'        => $this->toFloat(isset($row['total_tecnico']) ? $row['total_tecnico'] : 0),
            'total_no_docentes'    => $this->toFloat(isset($row['total_no_docentes']) ? $row['total_no_docentes'] : 0),
            'horas_faltantes'      => $this->toFloat(isset($row['horas_faltantes']) ? $row['horas_faltantes'] : 0),
            'horas_exceso'         => $this->toFloat(isset($row['horas_exceso']) ? $row['horas_exceso'] : 0),
            'pct_distribucion'     => $totalProf > 0 ? round($totalDist / $totalProf * 100, 1) : 0,
            'func_completos'       => isset($row['func_completos']) ? (int)$row['func_completos'] : 0,
            'func_faltantes'       => isset($row['func_faltantes']) ? (int)$row['func_faltantes'] : 0,
            'func_exceso'          => isset($row['func_exceso']) ? (int)$row['func_exceso'] : 0,
            'total_funcionarios'   => isset($row['total_funcionarios']) ? (int)$row['total_funcionarios'] : 0,
        );
    }

    public function getHistorialKpis($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            return $this->getHistorialKpisActual($filters);
        }

        $where = $this->buildWhereHistorico($filters, 'h');
        $sql = "
            SELECT
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2)                                                          AS total_horas_profesor,
                ROUND(SUM(
                    COALESCE(h.hld_hl_total, 0) +
                    COALESCE(h.hnld_total, 0) +
                    COALESCE(h.htpd_total, 0) +
                    COALESCE(h.hndd_total_horas_no_docentes, 0)
                ), 2)                                                                                                  AS total_distribuido,
                ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2)                                                            AS total_lectivas,
                ROUND(SUM(COALESCE(h.hnld_total, 0)), 2)                                                              AS total_no_lectivas,
                ROUND(SUM(COALESCE(h.htpd_total, 0)), 2)                                                              AS total_tecnico,
                ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2)                                            AS total_no_docentes,
                COUNT(DISTINCT CASE WHEN
                    ROUND(COALESCE(h.cd_horas_total, 0) - (
                        COALESCE(h.hld_hl_total, 0) +
                        COALESCE(h.hnld_total, 0) +
                        COALESCE(h.htpd_total, 0) +
                        COALESCE(h.hndd_total_horas_no_docentes, 0)
                    ), 2) = 0 THEN h.id_funcionario END)                                                              AS func_completos,
                COUNT(DISTINCT CASE WHEN
                    ROUND(COALESCE(h.cd_horas_total, 0) - (
                        COALESCE(h.hld_hl_total, 0) +
                        COALESCE(h.hnld_total, 0) +
                        COALESCE(h.htpd_total, 0) +
                        COALESCE(h.hndd_total_horas_no_docentes, 0)
                    ), 2) > 0 THEN h.id_funcionario END)                                                              AS func_faltantes,
                COUNT(DISTINCT CASE WHEN
                    ROUND(COALESCE(h.cd_horas_total, 0) - (
                        COALESCE(h.hld_hl_total, 0) +
                        COALESCE(h.hnld_total, 0) +
                        COALESCE(h.htpd_total, 0) +
                        COALESCE(h.hndd_total_horas_no_docentes, 0)
                    ), 2) < 0 THEN h.id_funcionario END)                                                              AS func_exceso,
                COUNT(DISTINCT h.id_funcionario)                                                                       AS total_funcionarios
            FROM historico_datos_funcionarios h
            {$where}
        ";

        $row = $this->queryOne($sql);
        if (empty($row)) {
            return array(
                'total_horas_profesor' => 0,
                'total_distribuido'    => 0,
                'total_lectivas'       => 0,
                'total_no_lectivas'    => 0,
                'total_tecnico'        => 0,
                'total_no_docentes'    => 0,
                'horas_faltantes'      => 0,
                'horas_exceso'         => 0,
                'pct_distribucion'     => 0,
                'func_completos'       => 0,
                'func_faltantes'       => 0,
                'func_exceso'          => 0,
                'total_funcionarios'   => 0,
            );
        }

        $totalProf  = $this->toFloat($row['total_horas_profesor']);
        $totalDist  = $this->toFloat($row['total_distribuido']);
        $diferencia = round($totalProf - $totalDist, 2);

        return array(
            'total_horas_profesor' => $totalProf,
            'total_distribuido'    => $totalDist,
            'total_lectivas'       => $this->toFloat($row['total_lectivas']),
            'total_no_lectivas'    => $this->toFloat($row['total_no_lectivas']),
            'total_tecnico'        => $this->toFloat($row['total_tecnico']),
            'total_no_docentes'    => $this->toFloat($row['total_no_docentes']),
            'horas_faltantes'      => $diferencia > 0 ? $diferencia : 0,
            'horas_exceso'         => $diferencia < 0 ? abs($diferencia) : 0,
            'pct_distribucion'     => $totalProf > 0 ? round($totalDist / $totalProf * 100, 1) : 0,
            'func_completos'       => (int)$row['func_completos'],
            'func_faltantes'       => (int)$row['func_faltantes'],
            'func_exceso'          => (int)$row['func_exceso'],
            'total_funcionarios'   => (int)$row['total_funcionarios'],
        );
    }

    public function getHistorialEvolucionMensual($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $filtersHistorico = $filters;
            $filtersHistorico['mes'] = 0;
            $where = $this->buildWhereHistorico($filtersHistorico, 'h', false);
            $mesActual = (int)date('n');
            $sqlHistorico = "
                SELECT
                    h.mes,
                    m.nombre AS nombre_mes,
                    m.nombre_corto,
                    m.orden,
                    ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2) AS total_horas_profesor,
                    ROUND(SUM(
                        COALESCE(h.hld_hl_total, 0) +
                        COALESCE(h.hnld_total, 0) +
                        COALESCE(h.htpd_total, 0) +
                        COALESCE(h.hndd_total_horas_no_docentes, 0)
                    ), 2) AS total_distribuido,
                    ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2) AS lectivas,
                    ROUND(SUM(COALESCE(h.hnld_total, 0)), 2) AS no_lectivas,
                    ROUND(SUM(COALESCE(h.htpd_total, 0)), 2) AS tecnico,
                    ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2) AS no_docentes
                FROM historico_datos_funcionarios h
                INNER JOIN meses m ON m.id_mes = h.mes
                {$where}
                AND h.mes < {$mesActual}
                GROUP BY h.mes, m.nombre, m.nombre_corto, m.orden
            ";
            $rows = $this->queryAll($sqlHistorico);

            $kpisActual = $this->getHistorialKpisActual($filters);
            $rows[] = array(
                'mes' => $mesActual,
                'nombre_mes' => isset($this->meses[$mesActual]) ? $this->meses[$mesActual] : 'Mes actual',
                'nombre_corto' => isset($this->meses[$mesActual]) ? $this->meses[$mesActual] : 'Actual',
                'orden' => $mesActual,
                'total_horas_profesor' => $kpisActual['total_horas_profesor'],
                'total_distribuido' => $kpisActual['total_distribuido'],
                'lectivas' => $kpisActual['total_lectivas'],
                'no_lectivas' => $kpisActual['total_no_lectivas'],
                'tecnico' => $kpisActual['total_tecnico'],
                'no_docentes' => $kpisActual['total_no_docentes'],
            );

            foreach ($rows as &$r) {
                $prof = $this->toFloat($r['total_horas_profesor']);
                $dist = $this->toFloat($r['total_distribuido']);
                $r['diferencia'] = round($prof - $dist, 2);
            }
            unset($r);

            usort($rows, function ($a, $b) {
                $ordenA = (int)$a['orden'];
                $ordenB = (int)$b['orden'];
                if ($ordenA === $ordenB) {
                    return 0;
                }
                return ($ordenA < $ordenB) ? -1 : 1;
            });

            return $rows;
        }

        $where = $this->buildWhereHistorico($filters, 'h', false);
        $sql = "
            SELECT
                h.mes,
                m.nombre        AS nombre_mes,
                m.nombre_corto,
                m.orden,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2)                                   AS total_horas_profesor,
                ROUND(SUM(
                    COALESCE(h.hld_hl_total, 0) +
                    COALESCE(h.hnld_total, 0) +
                    COALESCE(h.htpd_total, 0) +
                    COALESCE(h.hndd_total_horas_no_docentes, 0)
                ), 2)                                                                           AS total_distribuido,
                ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2)                                     AS lectivas,
                ROUND(SUM(COALESCE(h.hnld_total, 0)), 2)                                       AS no_lectivas,
                ROUND(SUM(COALESCE(h.htpd_total, 0)), 2)                                       AS tecnico,
                ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2)                     AS no_docentes
            FROM historico_datos_funcionarios h
            INNER JOIN meses m ON m.id_mes = h.mes
            {$where}
            GROUP BY h.mes, m.nombre, m.nombre_corto, m.orden
            ORDER BY m.orden ASC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$r) {
            $prof = $this->toFloat($r['total_horas_profesor']);
            $dist = $this->toFloat($r['total_distribuido']);
            $r['diferencia'] = round($prof - $dist, 2);
        }
        unset($r);

        return $rows;
    }

    public function getHistorialFuncionarios($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $base = $this->getActualBaseSql($filters);
            $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
            $sql = "
                SELECT
                    actual.id_funcionario,
                    {$nombreFuncionarioSql} AS funcionario,
                    ROUND(SUM(actual.total_horas_profesor), 2) AS total_horas_profesor,
                    ROUND(SUM(actual.lectivas), 2) AS lectivas,
                    ROUND(SUM(actual.no_lectivas), 2) AS no_lectivas,
                    ROUND(SUM(actual.tecnico), 2) AS tecnico,
                    ROUND(SUM(actual.no_docentes), 2) AS no_docentes,
                    ROUND(SUM(actual.total_distribuido), 2) AS total_distribuido
                FROM {$base} actual
                INNER JOIN funcionario f ON f.id_funcionario = actual.id_funcionario
                GROUP BY actual.id_funcionario, funcionario
                ORDER BY funcionario ASC
            ";

            $rows = $this->queryAll($sql);
            foreach ($rows as &$r) {
                $prof = $this->toFloat($r['total_horas_profesor']);
                $dist = $this->toFloat($r['total_distribuido']);
                $dif  = round($prof - $dist, 2);
                $r['diferencia'] = $dif;
                if ($dif == 0) {
                    $r['estado'] = 'completo';
                } elseif ($dif > 0) {
                    $r['estado'] = 'faltante';
                } else {
                    $r['estado'] = 'exceso';
                }
            }
            unset($r);

            return $rows;
        }

        $where = $this->buildWhereHistorico($filters, 'h');
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                h.id_funcionario,
                {$nombreFuncionarioSql}                                                             AS funcionario,
                ROUND(SUM(COALESCE(h.cd_horas_total, 0)), 2)                                       AS total_horas_profesor,
                ROUND(SUM(COALESCE(h.hld_hl_total, 0)), 2)                                         AS lectivas,
                ROUND(SUM(COALESCE(h.hnld_total, 0)), 2)                                           AS no_lectivas,
                ROUND(SUM(COALESCE(h.htpd_total, 0)), 2)                                           AS tecnico,
                ROUND(SUM(COALESCE(h.hndd_total_horas_no_docentes, 0)), 2)                         AS no_docentes,
                ROUND(SUM(
                    COALESCE(h.hld_hl_total, 0) +
                    COALESCE(h.hnld_total, 0) +
                    COALESCE(h.htpd_total, 0) +
                    COALESCE(h.hndd_total_horas_no_docentes, 0)
                ), 2)                                                                               AS total_distribuido
            FROM historico_datos_funcionarios h
            INNER JOIN funcionario f ON f.id_funcionario = h.id_funcionario
            {$where}
            GROUP BY h.id_funcionario, funcionario
            ORDER BY funcionario ASC
        ";

        $rows = $this->queryAll($sql);
        foreach ($rows as &$r) {
            $prof = $this->toFloat($r['total_horas_profesor']);
            $dist = $this->toFloat($r['total_distribuido']);
            $dif  = round($prof - $dist, 2);
            $r['diferencia'] = $dif;
            if ($dif == 0) {
                $r['estado'] = 'completo';
            } elseif ($dif > 0) {
                $r['estado'] = 'faltante';
            } else {
                $r['estado'] = 'exceso';
            }
        }
        unset($r);

        return $rows;
    }

    public function getHistorialDepartamentos($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $base = $this->getActualBaseSql($filters);
            $sql = "
                SELECT
                    id_departamento,
                    MAX(nom_departamento) AS departamento,
                    ROUND(SUM(CASE WHEN slot = 1 THEN horas ELSE 0 END), 2) AS horas_asig1,
                    ROUND(SUM(CASE WHEN slot = 2 THEN horas ELSE 0 END), 2) AS horas_asig2,
                    ROUND(SUM(CASE WHEN slot = 3 THEN horas ELSE 0 END), 2) AS horas_asig3,
                    ROUND(SUM(CASE WHEN slot = 4 THEN horas ELSE 0 END), 2) AS horas_electiva,
                    ROUND(SUM(horas), 2) AS total_horas
                FROM (
                    SELECT actual.cd_asignatura_1 AS id_departamento,
                           COALESCE(NULLIF(TRIM(d1.nombre),''), 'Sin nombre') AS nom_departamento,
                           actual.lectivas_asig1 AS horas,
                           1 AS slot
                    FROM {$base} actual
                    LEFT JOIN departamentos d1 ON d1.id = actual.cd_asignatura_1
                    WHERE actual.cd_asignatura_1 IS NOT NULL AND actual.lectivas_asig1 > 0

                    UNION ALL

                    SELECT actual.cd_asignatura_2,
                           COALESCE(NULLIF(TRIM(d2.nombre),''), 'Sin nombre'),
                           actual.lectivas_asig2,
                           2
                    FROM {$base} actual
                    LEFT JOIN departamentos d2 ON d2.id = actual.cd_asignatura_2
                    WHERE actual.cd_asignatura_2 IS NOT NULL AND actual.lectivas_asig2 > 0

                    UNION ALL

                    SELECT actual.cd_asignatura_3,
                           COALESCE(NULLIF(TRIM(d3.nombre),''), 'Sin nombre'),
                           actual.lectivas_asig3,
                           3
                    FROM {$base} actual
                    LEFT JOIN departamentos d3 ON d3.id = actual.cd_asignatura_3
                    WHERE actual.cd_asignatura_3 IS NOT NULL AND actual.lectivas_asig3 > 0

                    UNION ALL

                    SELECT actual.cd_electivo_depto,
                           COALESCE(NULLIF(TRIM(d4.nombre),''), 'Sin nombre'),
                           actual.lectivas_electiva,
                           4
                    FROM {$base} actual
                    LEFT JOIN departamentos d4 ON d4.id = actual.cd_electivo_depto
                    WHERE actual.cd_electivo_depto IS NOT NULL AND actual.lectivas_electiva > 0
                ) union_deptos
                GROUP BY id_departamento
                HAVING total_horas > 0
                ORDER BY total_horas DESC
            ";

            $rows = $this->queryAll($sql);
            $totalGlobal = 0;
            foreach ($rows as $r) {
                $totalGlobal += $this->toFloat($r['total_horas']);
            }
            foreach ($rows as &$r) {
                $total = $this->toFloat($r['total_horas']);
                $r['pct'] = $totalGlobal > 0 ? round($total / $totalGlobal * 100, 1) : 0;
            }
            unset($r);

            return $rows;
        }

        $where = $this->buildWhereHistorico($filters, 'h');
        $sql = "
            SELECT
                id_departamento,
                MAX(nom_departamento)                     AS departamento,
                ROUND(SUM(CASE WHEN slot = 1 THEN horas ELSE 0 END), 2) AS horas_asig1,
                ROUND(SUM(CASE WHEN slot = 2 THEN horas ELSE 0 END), 2) AS horas_asig2,
                ROUND(SUM(CASE WHEN slot = 3 THEN horas ELSE 0 END), 2) AS horas_asig3,
                ROUND(SUM(CASE WHEN slot = 4 THEN horas ELSE 0 END), 2) AS horas_electiva,
                ROUND(SUM(horas), 2)                                     AS total_horas
            FROM (
                SELECT
                    h.cd_asignatura_1                                      AS id_departamento,
                    COALESCE(NULLIF(TRIM(d1.nombre),''), 'Sin nombre')    AS nom_departamento,
                    COALESCE(h.hld_hl_asig1, 0)                           AS horas,
                    1                                                      AS slot
                FROM historico_datos_funcionarios h
                LEFT JOIN departamentos d1 ON d1.id = h.cd_asignatura_1
                {$where}
                AND h.cd_asignatura_1 IS NOT NULL
                AND COALESCE(h.hld_hl_asig1, 0) > 0

                UNION ALL

                SELECT
                    h.cd_asignatura_2,
                    COALESCE(NULLIF(TRIM(d2.nombre),''), 'Sin nombre'),
                    COALESCE(h.hld_hl_asig2, 0),
                    2
                FROM historico_datos_funcionarios h
                LEFT JOIN departamentos d2 ON d2.id = h.cd_asignatura_2
                {$where}
                AND h.cd_asignatura_2 IS NOT NULL
                AND COALESCE(h.hld_hl_asig2, 0) > 0

                UNION ALL

                SELECT
                    h.cd_asignatura_3,
                    COALESCE(NULLIF(TRIM(d3.nombre),''), 'Sin nombre'),
                    COALESCE(h.hld_hl_asig3, 0),
                    3
                FROM historico_datos_funcionarios h
                LEFT JOIN departamentos d3 ON d3.id = h.cd_asignatura_3
                {$where}
                AND h.cd_asignatura_3 IS NOT NULL
                AND COALESCE(h.hld_hl_asig3, 0) > 0

                UNION ALL

                SELECT
                    h.cd_electivo_depto,
                    COALESCE(NULLIF(TRIM(d4.nombre),''), 'Sin nombre'),
                    COALESCE(h.hld_hl_electiva, 0),
                    4
                FROM historico_datos_funcionarios h
                LEFT JOIN departamentos d4 ON d4.id = h.cd_electivo_depto
                {$where}
                AND h.cd_electivo_depto IS NOT NULL
                AND COALESCE(h.hld_hl_electiva, 0) > 0
            ) union_deptos
            GROUP BY id_departamento
            HAVING total_horas > 0
            ORDER BY total_horas DESC
        ";

        $rows = $this->queryAll($sql);
        $totalGlobal = 0;
        foreach ($rows as $r) {
            $totalGlobal += $this->toFloat($r['total_horas']);
        }
        foreach ($rows as &$r) {
            $total = $this->toFloat($r['total_horas']);
            $r['pct'] = $totalGlobal > 0 ? round($total / $totalGlobal * 100, 1) : 0;
        }
        unset($r);

        return $rows;
    }

    public function getHistorialCambios($filters)
    {
        if ($this->esMesActualSeleccionado($filters)) {
            $filtersHistorico = $filters;
            $filtersHistorico['mes'] = 0;
            $where = $this->buildWhereHistorico($filtersHistorico, 'h', false);
            $mesActual = (int)date('n');
            $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
            $sqlHistorico = "
                SELECT
                    h.id_funcionario,
                    {$nombreFuncionarioSql} AS funcionario,
                    h.mes,
                    m.nombre AS nombre_mes,
                    m.orden,
                    ROUND(COALESCE(h.cd_horas_total, 0), 2) AS ht,
                    ROUND(COALESCE(h.hld_hl_total, 0), 2) AS lectivas,
                    ROUND(COALESCE(h.hnld_total, 0), 2) AS no_lectivas,
                    ROUND(COALESCE(h.htpd_total, 0), 2) AS tecnico,
                    ROUND(COALESCE(h.hndd_total_horas_no_docentes, 0), 2) AS no_docentes,
                    ROUND(
                        COALESCE(h.hld_hl_total, 0) +
                        COALESCE(h.hnld_total, 0) +
                        COALESCE(h.htpd_total, 0) +
                        COALESCE(h.hndd_total_horas_no_docentes, 0)
                    , 2) AS total_distribuido
                FROM historico_datos_funcionarios h
                INNER JOIN meses m ON m.id_mes = h.mes
                INNER JOIN funcionario f ON f.id_funcionario = h.id_funcionario
                {$where}
                AND h.mes < {$mesActual}
            ";
            $rows = $this->queryAll($sqlHistorico);

            $base = $this->getActualBaseSql($filters);
            $nombreMesActual = isset($this->meses[$mesActual]) ? $this->meses[$mesActual] : 'Mes actual';
            $nombreMesActualSql = $this->db->escape($nombreMesActual);
            $sqlActual = "
                SELECT
                    actual.id_funcionario,
                    {$nombreFuncionarioSql} AS funcionario,
                    {$mesActual} AS mes,
                    '{$nombreMesActualSql}' AS nombre_mes,
                    {$mesActual} AS orden,
                    ROUND(SUM(actual.total_horas_profesor), 2) AS ht,
                    ROUND(SUM(actual.lectivas), 2) AS lectivas,
                    ROUND(SUM(actual.no_lectivas), 2) AS no_lectivas,
                    ROUND(SUM(actual.tecnico), 2) AS tecnico,
                    ROUND(SUM(actual.no_docentes), 2) AS no_docentes,
                    ROUND(SUM(actual.total_distribuido), 2) AS total_distribuido
                FROM {$base} actual
                INNER JOIN funcionario f ON f.id_funcionario = actual.id_funcionario
                GROUP BY actual.id_funcionario, funcionario
            ";
            $rows = array_merge($rows, $this->queryAll($sqlActual));

            usort($rows, function ($a, $b) {
                $func = strcmp((string)$a['funcionario'], (string)$b['funcionario']);
                if ($func !== 0) {
                    return $func;
                }
                $ordenA = (int)$a['orden'];
                $ordenB = (int)$b['orden'];
                if ($ordenA === $ordenB) {
                    return 0;
                }
                return ($ordenA < $ordenB) ? -1 : 1;
            });

            return $this->armarCambiosDesdeFilas($rows);
        }

        $where = $this->buildWhereHistorico($filters, 'h', false);
        $nombreFuncionarioSql = $this->sqlNombreFuncionario('f');
        $sql = "
            SELECT
                h.id_funcionario,
                {$nombreFuncionarioSql}                                                     AS funcionario,
                h.mes,
                m.nombre                                                                    AS nombre_mes,
                m.orden,
                ROUND(COALESCE(h.cd_horas_total, 0), 2)                                   AS ht,
                ROUND(COALESCE(h.hld_hl_total, 0), 2)                                     AS lectivas,
                ROUND(COALESCE(h.hnld_total, 0), 2)                                       AS no_lectivas,
                ROUND(COALESCE(h.htpd_total, 0), 2)                                       AS tecnico,
                ROUND(COALESCE(h.hndd_total_horas_no_docentes, 0), 2)                     AS no_docentes,
                ROUND(
                    COALESCE(h.hld_hl_total, 0) +
                    COALESCE(h.hnld_total, 0) +
                    COALESCE(h.htpd_total, 0) +
                    COALESCE(h.hndd_total_horas_no_docentes, 0)
                , 2)                                                                        AS total_distribuido
            FROM historico_datos_funcionarios h
            INNER JOIN meses m ON m.id_mes = h.mes
            INNER JOIN funcionario f ON f.id_funcionario = h.id_funcionario
            {$where}
            ORDER BY funcionario ASC, h.id_funcionario ASC, m.orden ASC
        ";

        $rows    = $this->queryAll($sql);

        return $this->armarCambiosDesdeFilas($rows);
    }

    protected function armarCambiosDesdeFilas($rows)
    {
        $previos = array();
        $cambios = array();
        $campos  = array('ht', 'lectivas', 'no_lectivas', 'tecnico', 'no_docentes', 'total_distribuido');

        foreach ($rows as $row) {
            $id   = (int)$row['id_funcionario'];
            $func = (string)$row['funcionario'];

            if (isset($previos[$id])) {
                $prev  = $previos[$id];
                $haCambiado = false;
                foreach ($campos as $campo) {
                    $vPrev = $this->toFloat($prev[$campo]);
                    $vCurr = $this->toFloat($row[$campo]);
                    $delta = round($vCurr - $vPrev, 2);
                    if ($delta != 0) {
                        $haCambiado = true;
                    }
                    $cambios[] = array(
                        'id_funcionario'     => $id,
                        'funcionario'        => $func,
                        'mes_anterior'       => (int)$prev['mes'],
                        'nombre_mes_anterior'=> (string)$prev['nombre_mes'],
                        'mes_actual'         => (int)$row['mes'],
                        'nombre_mes_actual'  => (string)$row['nombre_mes'],
                        'campo'              => $campo,
                        'valor_anterior'     => $vPrev,
                        'valor_actual'       => $vCurr,
                        'variacion'          => $delta,
                        'tipo'               => $this->textoTipoVariacion($delta),
                        'estado'             => $this->estadoVariacion($delta),
                    );
                }

                if (!$haCambiado) {
                    // quitar las filas sin cambio que se acaban de agregar (los últimos 6)
                    $cambios = array_slice($cambios, 0, count($cambios) - count($campos));
                    $cambios[] = array(
                        'id_funcionario'     => $id,
                        'funcionario'        => $func,
                        'mes_anterior'       => (int)$prev['mes'],
                        'nombre_mes_anterior'=> (string)$prev['nombre_mes'],
                        'mes_actual'         => (int)$row['mes'],
                        'nombre_mes_actual'  => (string)$row['nombre_mes'],
                        'campo'              => 'todos',
                        'valor_anterior'     => null,
                        'valor_actual'       => null,
                        'variacion'          => 0,
                        'tipo'               => 'Sin cambio',
                        'estado'             => 'neutral',
                    );
                }
            }

            $previos[$id] = $row;
        }

        return $cambios;
    }

    public function getHistorialBloques($filters)
    {
        $kpis = $this->getHistorialKpis($filters);
        return array(
            array('label' => 'Lectivas',           'horas' => $kpis['total_lectivas']),
            array('label' => 'No Lectivas',         'horas' => $kpis['total_no_lectivas']),
            array('label' => 'Téc. Pedagógicas',    'horas' => $kpis['total_tecnico']),
            array('label' => 'No Docentes',          'horas' => $kpis['total_no_docentes']),
        );
    }

    public function getDashboardHistorial($filters)
    {
        $kpis       = $this->getHistorialKpis($filters);
        $evolucion  = $this->getHistorialEvolucionMensual($filters);
        $funcionarios = $this->getHistorialFuncionarios($filters);

        return array(
            'kpis'             => $kpis,
            'bloques'          => array(
                array('label' => 'Lectivas',          'horas' => $kpis['total_lectivas']),
                array('label' => 'No Lectivas',        'horas' => $kpis['total_no_lectivas']),
                array('label' => 'Téc. Pedagógicas',   'horas' => $kpis['total_tecnico']),
                array('label' => 'No Docentes',         'horas' => $kpis['total_no_docentes']),
            ),
            'evolucion_mensual'=> $evolucion,
            'funcionarios'     => $funcionarios,
            'departamentos'    => $this->getHistorialDepartamentos($filters),
            'cambios'          => $this->getHistorialCambios($filters),
            'es_mes_actual'    => $this->esMesActualSeleccionado($filters),
        );
    }
}
