<?php

require_once __DIR__ . '/RecalculoAutomaticoPresupuesto.php';

class CargaMasivaFuncionarios
{
    protected $conexion;
    protected $idColegio;
    protected $ano;
    protected $campoTurnoLecturaHl = null;
    protected $cacheDepartamentos = null;
    protected $cacheTiposCoordinador = null;
    protected $cacheNivelesEducativos = null;
    protected $recalculador = null;

    public function __construct($conexion, $idColegio, $ano)
    {
        $this->conexion = $conexion;
        $this->idColegio = (int)$idColegio;
        $this->ano = (int)$ano;
        $this->recalculador = new RecalculoAutomaticoPresupuesto($conexion, $this->idColegio, $this->ano);
    }

    public function procesarFuncionarioExcel($filaExcel, $conexion = null)
    {
        if ($conexion instanceof mysqli) {
            $this->conexion = $conexion;
        }

        $rut = $this->normalizarRun(isset($filaExcel['rut']) ? $filaExcel['rut'] : '');
        $datosExcel = $this->extraerDatosExcelPorTabla($filaExcel);

        $respuesta = array(
            'rut' => $rut,
            'existe_funcionario' => false,
            'accion' => 'agregar',
            'estado' => 'no existe',
            'diferencias' => array(
                'tiene_diferencias' => false,
                'por_tabla' => array()
            ),
            'datos_bd' => array(),
            'datos_excel' => $datosExcel,
            'funcionario' => null
        );

        if ($rut === '') {
            $respuesta['estado'] = 'rut invalido';
            return $respuesta;
        }

        $funcionario = $this->buscarFuncionario($rut);
        if (!$funcionario) {
            return $respuesta;
        }

        $respuesta['existe_funcionario'] = true;
        $respuesta['funcionario'] = $funcionario;

        $datosBd = $this->obtenerDatosActualesFuncionario($funcionario['id_funcionario']);
        $respuesta['datos_bd'] = $datosBd;

        if (!$this->tieneDatosHorario($datosBd)) {
            $respuesta['accion'] = 'cargar';
            $respuesta['estado'] = 'sin datos de horario';
            return $respuesta;
        }

        $diferencias = $this->compararDatosExcelConBd($datosExcel, $datosBd);
        $respuesta['diferencias'] = $diferencias;

        if (!$diferencias['tiene_diferencias']) {
            $respuesta['accion'] = 'omitir';
            $respuesta['estado'] = 'datos iguales';
            return $respuesta;
        }

        $respuesta['accion'] = 'comparar';
        $respuesta['estado'] = 'datos distintos';
        return $respuesta;
    }

    public function buscarFuncionario($rut)
    {
        $rut = $this->normalizarRun($rut);
        if ($rut === '') {
            return null;
        }

        $rutSql = mysqli_real_escape_string($this->conexion, $rut);
        $sql = "
            SELECT id_funcionario, run, nombre, ape_paterno, ape_materno
            FROM funcionario
            WHERE run = '{$rutSql}'
            LIMIT 1
        ";

        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado || mysqli_num_rows($resultado) === 0) {
            return null;
        }

        $fila = mysqli_fetch_assoc($resultado);
        return array(
            'id_funcionario' => (int)$fila['id_funcionario'],
            'rut' => $this->normalizarRun($fila['run']),
            'nombre' => (string)$fila['nombre'],
            'apellido_paterno' => (string)$fila['ape_paterno'],
            'apellido_materno' => (string)$fila['ape_materno']
        );
    }

    public function tieneDatosHorario($datosBd)
    {
        foreach ($this->obtenerDefinicionesTablas() as $tabla => $definicion) {
            if (!empty($datosBd[$tabla])) {
                return true;
            }
        }

        return false;
    }

    public function obtenerDatosActualesFuncionario($idFuncionario)
    {
        $idFuncionario = (int)$idFuncionario;
        if ($idFuncionario <= 0 || $this->idColegio <= 0 || $this->ano <= 0) {
            return array();
        }

        return array(
            'clasificacion_docente' => $this->obtenerClasificacionDocenteActual($idFuncionario),
            'horas_lectivas_docente' => $this->obtenerHorasLectivasActual($idFuncionario),
            'horas_no_lectivas_docente' => $this->obtenerHorasNoLectivasActual($idFuncionario),
            'horas_no_docentes_docente' => $this->obtenerHorasNoDocentesActual($idFuncionario),
            'horas_tecnico_pedagogicas_docente' => $this->obtenerHorasTecnicoPedagogicasActual($idFuncionario),
            'turnos_lectura_en_horas_lectivas' => $this->obtenerTurnosLecturaActual($idFuncionario)
        );
    }

    public function compararDatosExcelConBd($datosExcel, $datosBd)
    {
        $resultado = array(
            'tiene_diferencias' => false,
            'por_tabla' => array()
        );

        foreach ($this->obtenerDefinicionesTablas() as $tabla => $definicion) {
            $excelTabla = isset($datosExcel[$tabla]) && is_array($datosExcel[$tabla]) ? $datosExcel[$tabla] : array();
            $bdTabla = isset($datosBd[$tabla]) && is_array($datosBd[$tabla]) ? $datosBd[$tabla] : array();

            $comparacionTabla = array(
                'tabla' => $tabla,
                'titulo' => $definicion['titulo'],
                'tiene_diferencias' => false,
                'campos' => array()
            );

            foreach ($definicion['campos'] as $campo => $config) {
                $valorExcelOriginal = isset($excelTabla[$campo]) ? $excelTabla[$campo] : '';
                $valorBdOriginal = isset($bdTabla[$campo]) ? $bdTabla[$campo] : '';
                $valorExcel = $this->normalizarValorComparacion($valorExcelOriginal, $config);
                $valorBd = $this->normalizarValorComparacion($valorBdOriginal, $config);
                $igual = ($valorExcel === $valorBd);

                if (!$igual) {
                    $comparacionTabla['tiene_diferencias'] = true;
                    $resultado['tiene_diferencias'] = true;
                }

                $comparacionTabla['campos'][] = array(
                    'campo' => $campo,
                    'label' => $config['label'],
                    'bd' => $this->formatearValorVisible($valorBdOriginal, $config),
                    'excel' => $this->formatearValorVisible($valorExcelOriginal, $config),
                    'igual' => $igual
                );
            }

            $resultado['por_tabla'][$tabla] = $comparacionTabla;
        }

        return $resultado;
    }

    public function aplicarActualizacionDesdeExcel($filaExcel)
    {
        $proceso = $this->procesarFuncionarioExcel($filaExcel);
        if (empty($proceso['existe_funcionario'])) {
            throw new RuntimeException('El funcionario no existe en la tabla funcionario.');
        }

        $idFuncionario = (int)$proceso['funcionario']['id_funcionario'];
        $datosExcel = $proceso['datos_excel'];

        mysqli_begin_transaction($this->conexion);

        try {
            $this->upsertClasificacionDocente($idFuncionario, $datosExcel['clasificacion_docente']);
            $this->upsertHorasLectivas($idFuncionario, $datosExcel['horas_lectivas_docente']);
            $this->upsertHorasNoLectivas($idFuncionario, $datosExcel['horas_no_lectivas_docente']);
            $this->upsertHorasNoDocentes($idFuncionario, $datosExcel['horas_no_docentes_docente']);
            $this->upsertHorasTecnicoPedagogicas($idFuncionario, $datosExcel['horas_tecnico_pedagogicas_docente']);
            $this->upsertTurnosLectura($idFuncionario, $datosExcel['turnos_lectura_en_horas_lectivas']);
            $this->recalculador->recalcularFuncionario($idFuncionario);

            mysqli_commit($this->conexion);
        } catch (Throwable $error) {
            mysqli_rollback($this->conexion);
            throw $error;
        }

        return $this->procesarFuncionarioExcel($filaExcel);
    }

    public function extraerDatosExcelPorTabla($filaExcel)
    {
        return array(
            'clasificacion_docente' => array(
                'asignatura_1' => $this->texto(isset($filaExcel['asignatura_1']) ? $filaExcel['asignatura_1'] : ''),
                'asignatura_2' => $this->texto(isset($filaExcel['asignatura_2']) ? $filaExcel['asignatura_2'] : ''),
                'asignatura_3' => $this->texto(isset($filaExcel['asignatura_3']) ? $filaExcel['asignatura_3'] : ''),
                'electivo_depto' => $this->texto(isset($filaExcel['electivo_depto']) ? $filaExcel['electivo_depto'] : ''),
                'prof_jefe' => $this->texto(isset($filaExcel['prof_jefe']) ? $filaExcel['prof_jefe'] : ''),
                'jefe_depto' => $this->texto(isset($filaExcel['jefe_depto']) ? $filaExcel['jefe_depto'] : ''),
                'coordinador' => $this->texto(isset($filaExcel['coordinador']) ? $filaExcel['coordinador'] : ''),
                'tipo_coordinador' => $this->texto(isset($filaExcel['tipo_coordinador']) ? $filaExcel['tipo_coordinador'] : ''),
                'ciclo' => $this->texto(isset($filaExcel['ciclo']) ? $filaExcel['ciclo'] : ''),
                'horas_totales' => $this->texto(isset($filaExcel['horas_totales']) ? $filaExcel['horas_totales'] : '')
            ),
            'horas_lectivas_docente' => array(
                'hl_asig1' => $this->texto(isset($filaExcel['hl_asig1']) ? $filaExcel['hl_asig1'] : ''),
                'hl_asig2' => $this->texto(isset($filaExcel['hl_asig2']) ? $filaExcel['hl_asig2'] : ''),
                'hl_asig3' => $this->texto(isset($filaExcel['hl_asig3']) ? $filaExcel['hl_asig3'] : ''),
                'hl_electiva' => $this->texto(isset($filaExcel['hl_electivos']) ? $filaExcel['hl_electivos'] : ''),
                /**
                 * Regla de origen de datos:
                 * - Horas Acompa / Co-teacher se importa desde el Excel.
                 * - Hora Form. / Asamblea no se importa desde Excel; se calcula desde calculo_asamblea.
                 */
                'hl_acomp_coach' => $this->texto(isset($filaExcel['hl_acompa_coteacher']) ? $filaExcel['hl_acompa_coteacher'] : ''),
                'hl_form_asamblea' => '',
                'turno_lectura' => '',
                'hl_total' => ''
            ),
            'horas_no_lectivas_docente' => array(
                // Los campos calculados se excluyen de la carga y se recalculan al final.
                'planificacion' => '',
                'jefatura_curso' => '',
                'tutoria' => '',
                'perfeccionamiento_martes' => $this->texto(isset($filaExcel['perfeccionamiento_martes']) ? $filaExcel['perfeccionamiento_martes'] : ''),
                'academia_contrato' => $this->texto(isset($filaExcel['academia']) ? $filaExcel['academia'] : ''),
                'extra_programaticas' => $this->texto(isset($filaExcel['extraprogramaticas']) ? $filaExcel['extraprogramaticas'] : ''),
                'laboratorio' => $this->texto(isset($filaExcel['laboratorio']) ? $filaExcel['laboratorio'] : ''),
                'encargado_epc' => $this->texto(isset($filaExcel['encargado_epc']) ? $filaExcel['encargado_epc'] : ''),
                'turno_almuerzo' => $this->texto(isset($filaExcel['turno_almuerzo']) ? $filaExcel['turno_almuerzo'] : ''),
                'turno_patio' => $this->texto(isset($filaExcel['turno_patio']) ? $filaExcel['turno_patio'] : ''),
                'turno_entrada_salida' => $this->texto(isset($filaExcel['entrada_salida']) ? $filaExcel['entrada_salida'] : ''),
                'otras_horas' => $this->texto(isset($filaExcel['otras_hnl']) ? $filaExcel['otras_hnl'] : ''),
                'descripcion_otras' => $this->texto(isset($filaExcel['descripcion_otras_hnl']) ? $filaExcel['descripcion_otras_hnl'] : ''),
                'total' => ''
            ),
            'horas_no_docentes_docente' => array(
                'horas' => $this->texto(isset($filaExcel['otras_no_docentes']) ? $filaExcel['otras_no_docentes'] : ''),
                'descripcion' => $this->texto(isset($filaExcel['descripcion_horas_no_docentes']) ? $filaExcel['descripcion_horas_no_docentes'] : ''),
                // Este total es calculado, por lo que se ignora durante la importación.
                'total_horas_no_docentes' => ''
            ),
            'horas_tecnico_pedagogicas_docente' => array(
                'coordinacion' => $this->texto(isset($filaExcel['coordinacion']) ? $filaExcel['coordinacion'] : ''),
                'jefe_departamento' => $this->texto(isset($filaExcel['jefe_depto']) ? $filaExcel['jefe_depto'] : (isset($filaExcel['jefe_depto_htp']) ? $filaExcel['jefe_depto_htp'] : '')),
                'encargado_utp' => $this->texto(isset($filaExcel['encargado_utp']) ? $filaExcel['encargado_utp'] : ''),
                'otras_horas' => $this->texto(isset($filaExcel['otras_horas_tecnico_pedagogicas']) ? $filaExcel['otras_horas_tecnico_pedagogicas'] : ''),
                'descripcion_otras' => $this->texto(isset($filaExcel['descripcion']) ? $filaExcel['descripcion'] : ''),
                // Este total es calculado, por lo que se ignora durante la importación.
                'total' => ''
            ),
            'turnos_lectura_en_horas_lectivas' => array(
                'hl_cronologica' => $this->texto(isset($filaExcel['hl_cronologica']) ? $filaExcel['hl_cronologica'] : ''),
                'htp_cronologica' => $this->texto(isset($filaExcel['htp_cronologica']) ? $filaExcel['htp_cronologica'] : ''),
                'otras_no_doc_cronologica' => $this->texto(isset($filaExcel['otras_no_doc_cronologica']) ? $filaExcel['otras_no_doc_cronologica'] : ''),
                'hnl_cronologica' => $this->texto(isset($filaExcel['hnl_cronologica']) ? $filaExcel['hnl_cronologica'] : ''),
                'hl_ht_pct' => $this->texto(isset($filaExcel['hl_ht_pct']) ? $filaExcel['hl_ht_pct'] : ''),
                'hnl_ht_pct' => $this->texto(isset($filaExcel['hnl_ht_pct']) ? $filaExcel['hnl_ht_pct'] : '')
            )
        );
    }

    protected function obtenerDefinicionesTablas()
    {
        return array(
            'clasificacion_docente' => array(
                'titulo' => 'Clasificacion docente',
                'campos' => array(
                    'asignatura_1' => array('label' => 'Asignatura 1'),
                    'asignatura_2' => array('label' => 'Asignatura 2'),
                    'asignatura_3' => array('label' => 'Asignatura 3'),
                    'electivo_depto' => array('label' => 'Electivo Depto'),
                    'prof_jefe' => array('label' => 'Profesor Jefe', 'ignore_case' => true),
                    'jefe_depto' => array('label' => 'Jefe Depto', 'ignore_case' => true),
                    'coordinador' => array('label' => 'Coordinador', 'ignore_case' => true),
                    'tipo_coordinador' => array('label' => 'Tipo Coordinador'),
                    'ciclo' => array('label' => 'Ciclo'),
                    'horas_totales' => array('label' => 'Horas Totales', 'compare_as_number' => true)
                )
            ),
            'horas_lectivas_docente' => array(
                'titulo' => 'Horas lectivas',
                'campos' => array(
                    'hl_asig1' => array('label' => 'HL Asig 1', 'compare_as_number' => true),
                    'hl_asig2' => array('label' => 'HL Asig 2', 'compare_as_number' => true),
                    'hl_asig3' => array('label' => 'HL Asig 3', 'compare_as_number' => true),
                    'hl_electiva' => array('label' => 'HL Electiva', 'compare_as_number' => true),
                    'hl_form_asamblea' => array('label' => 'Hora Form. / Asamblea', 'compare_as_number' => true),
                    'hl_acomp_coach' => array('label' => 'HL Acomp / Co-teacher', 'compare_as_number' => true)
                )
            ),
            'horas_no_lectivas_docente' => array(
                'titulo' => 'Horas no lectivas',
                'campos' => array(
                    'perfeccionamiento_martes' => array('label' => 'Perfeccionamiento Martes', 'compare_as_number' => true),
                    'academia_contrato' => array('label' => 'Academia Contrato', 'compare_as_number' => true),
                    'extra_programaticas' => array('label' => 'Extra Programaticas', 'compare_as_number' => true),
                    'laboratorio' => array('label' => 'Laboratorio', 'compare_as_number' => true),
                    'encargado_epc' => array('label' => 'Encargado EPC', 'compare_as_number' => true),
                    'turno_almuerzo' => array('label' => 'Turno Almuerzo', 'compare_as_number' => true),
                    'turno_patio' => array('label' => 'Turno Patio', 'compare_as_number' => true),
                    'turno_entrada_salida' => array('label' => 'Turno Entrada / Salida', 'compare_as_number' => true),
                    'otras_horas' => array('label' => 'Otras Horas', 'compare_as_number' => true),
                    'descripcion_otras' => array('label' => 'Descripcion Otras')
                )
            ),
            'horas_no_docentes_docente' => array(
                'titulo' => 'Horas no docentes',
                'campos' => array(
                    'horas' => array('label' => 'Horas', 'compare_as_number' => true),
                    'descripcion' => array('label' => 'Descripcion')
                )
            ),
            'horas_tecnico_pedagogicas_docente' => array(
                'titulo' => 'Horas tecnico pedagogicas',
                'campos' => array(
                    'coordinacion' => array('label' => 'Coordinacion', 'compare_as_number' => true),
                    'jefe_departamento' => array('label' => 'Jefe Departamento', 'compare_as_number' => true),
                    'encargado_utp' => array('label' => 'Encargado UTP', 'compare_as_number' => true),
                    'otras_horas' => array('label' => 'Otras Horas', 'compare_as_number' => true),
                    'descripcion_otras' => array('label' => 'Descripcion')
                )
            ),
            'turnos_lectura_en_horas_lectivas' => array(
                'titulo' => 'Turnos lectura en horas lectivas',
                'campos' => array(
                    'hl_cronologica' => array('label' => 'HL Cronologica', 'compare_as_number' => true),
                    'htp_cronologica' => array('label' => 'HTP Cronologica', 'compare_as_number' => true),
                    'otras_no_doc_cronologica' => array('label' => 'Otras No Doc Cronologica', 'compare_as_number' => true),
                    'hnl_cronologica' => array('label' => 'HNL Cronologica', 'compare_as_number' => true),
                    'hl_ht_pct' => array('label' => 'HL / HT %', 'compare_as_number' => true),
                    'hnl_ht_pct' => array('label' => 'HNL / HT %', 'compare_as_number' => true)
                )
            )
        );
    }

    protected function obtenerClasificacionDocenteActual($idFuncionario)
    {
        $sql = "
            SELECT
                cd.id,
                COALESCE(d1.nombre_corto, d1.nombre, '') AS asignatura_1,
                COALESCE(d2.nombre_corto, d2.nombre, '') AS asignatura_2,
                COALESCE(d3.nombre_corto, d3.nombre, '') AS asignatura_3,
                COALESCE(de.nombre_corto, de.nombre, '') AS electivo_depto,
                CASE cd.prof_jefe WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS prof_jefe,
                CASE cd.jefe_departamento WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS jefe_depto,
                CASE cd.coordinador WHEN 1 THEN 'x' WHEN 2 THEN 'No' ELSE '' END AS coordinador,
                COALESCE(tc.nombre, '') AS tipo_coordinador,
                COALESCE(ne.nom_nivel_educativo, '') AS ciclo,
                COALESCE(cd.horas_total, '') AS horas_totales
            FROM clasificacion_docente cd
            LEFT JOIN departamentos d1 ON d1.id = cd.asignatura_1
            LEFT JOIN departamentos d2 ON d2.id = cd.asignatura_2
            LEFT JOIN departamentos d3 ON d3.id = cd.asignatura_3
            LEFT JOIN departamentos de ON de.id = cd.electivo_depto
            LEFT JOIN tipo_coordinador tc ON tc.id = cd.id_tipo_coordinador
            LEFT JOIN nivel_educativo ne ON ne.id_nivel_educativo = cd.id_nivel_educativo
            WHERE cd.id_funcionario = " . (int)$idFuncionario . "
              AND cd.id_colegio = " . $this->idColegio . "
              AND cd.ano = " . $this->ano . "
            ORDER BY cd.id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerHorasLectivasActual($idFuncionario)
    {
        $campoTurnoLecturaHl = $this->obtenerCampoTurnoLecturaHl();

        $sql = "
            SELECT
                id,
                COALESCE(hl_asig1, '') AS hl_asig1,
                COALESCE(hl_asig2, '') AS hl_asig2,
                COALESCE(hl_asig3, '') AS hl_asig3,
                COALESCE(hl_electiva, '') AS hl_electiva,
                COALESCE(hl_acomp_coach, '') AS hl_acomp_coach,
                COALESCE(hl_form_asamblea, '') AS hl_form_asamblea,
                COALESCE({$campoTurnoLecturaHl}, '') AS turno_lectura,
                COALESCE(hl_total, '') AS hl_total
            FROM horas_lectivas_docente
            WHERE id_funcionario = " . (int)$idFuncionario . "
              AND id_colegio = " . $this->idColegio . "
              AND ano = " . $this->ano . "
            ORDER BY id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerHorasNoDocentesActual($idFuncionario)
    {
        $sql = "
            SELECT
                id,
                COALESCE(horas, '') AS horas,
                COALESCE(descripcion, '') AS descripcion,
                COALESCE(total_horas_no_docentes, '') AS total_horas_no_docentes
            FROM horas_no_docentes_docente
            WHERE id_funcionario = " . (int)$idFuncionario . "
              AND id_colegio = " . $this->idColegio . "
              AND ano = " . $this->ano . "
            ORDER BY id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerCampoTurnoLecturaHl()
    {
        if ($this->campoTurnoLecturaHl !== null) {
            return $this->campoTurnoLecturaHl;
        }

        $resultado = mysqli_query($this->conexion, "SHOW COLUMNS FROM horas_lectivas_docente LIKE 'hl_turno_lectura'");
        $this->campoTurnoLecturaHl = ($resultado && mysqli_num_rows($resultado) > 0)
            ? 'hl_turno_lectura'
            : 'turno_lectura';

        return $this->campoTurnoLecturaHl;
    }

    protected function obtenerHorasNoLectivasActual($idFuncionario)
    {
        $sql = "
            SELECT
                id,
                COALESCE(perfeccionamiento_martes, '') AS perfeccionamiento_martes,
                COALESCE(academia_contrato, '') AS academia_contrato,
                COALESCE(extra_programaticas, '') AS extra_programaticas,
                COALESCE(laboratorio, '') AS laboratorio,
                COALESCE(encargado_epc, '') AS encargado_epc,
                COALESCE(turno_almuerzo, '') AS turno_almuerzo,
                COALESCE(turno_patio, '') AS turno_patio,
                COALESCE(turno_entrada_salida, '') AS turno_entrada_salida,
                COALESCE(otras_horas, '') AS otras_horas,
                COALESCE(descripcion_otras, '') AS descripcion_otras
            FROM horas_no_lectivas_docente
            WHERE id_funcionario = " . (int)$idFuncionario . "
              AND id_colegio = " . $this->idColegio . "
              AND ano = " . $this->ano . "
            ORDER BY id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerHorasTecnicoPedagogicasActual($idFuncionario)
    {
        $sql = "
            SELECT
                id,
                COALESCE(coordinacion, '') AS coordinacion,
                COALESCE(jefe_departamento, '') AS jefe_departamento,
                COALESCE(encargado_utp, '') AS encargado_utp,
                COALESCE(otras_horas, '') AS otras_horas,
                COALESCE(descripcion_otras, '') AS descripcion_otras,
                COALESCE(total, '') AS total
            FROM horas_tecnico_pedagogicas_docente
            WHERE id_funcionario = " . (int)$idFuncionario . "
              AND id_colegio = " . $this->idColegio . "
              AND ano = " . $this->ano . "
            ORDER BY id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerTurnosLecturaActual($idFuncionario)
    {
        $sql = "
            SELECT
                id,
                COALESCE(hl_cronologica, '') AS hl_cronologica,
                COALESCE(htp_cronologica, '') AS htp_cronologica,
                COALESCE(otras_no_doc_cronologica, '') AS otras_no_doc_cronologica,
                COALESCE(hnl_cronologica, '') AS hnl_cronologica,
                COALESCE(hl_ht_pct, '') AS hl_ht_pct,
                COALESCE(hnl_ht_pct, '') AS hnl_ht_pct
            FROM turnos_lectura_en_horas_lectivas
            WHERE id_funcionario = " . (int)$idFuncionario . "
              AND id_colegio = " . $this->idColegio . "
              AND ano = " . $this->ano . "
            ORDER BY id DESC
            LIMIT 1
        ";

        return $this->obtenerFilaSql($sql);
    }

    protected function obtenerFilaSql($sql)
    {
        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado || mysqli_num_rows($resultado) === 0) {
            return array();
        }

        return mysqli_fetch_assoc($resultado);
    }

    protected function upsertClasificacionDocente($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'asignatura_1' => $this->resolverDepartamentoId(isset($datos['asignatura_1']) ? $datos['asignatura_1'] : ''),
            'asignatura_2' => $this->resolverDepartamentoId(isset($datos['asignatura_2']) ? $datos['asignatura_2'] : ''),
            'asignatura_3' => $this->resolverDepartamentoId(isset($datos['asignatura_3']) ? $datos['asignatura_3'] : ''),
            'electivo_depto' => $this->resolverDepartamentoId(isset($datos['electivo_depto']) ? $datos['electivo_depto'] : ''),
            'prof_jefe' => $this->resolverMarcaX(isset($datos['prof_jefe']) ? $datos['prof_jefe'] : ''),
            'jefe_departamento' => $this->resolverMarcaX(isset($datos['jefe_depto']) ? $datos['jefe_depto'] : ''),
            'coordinador' => $this->resolverMarcaX(isset($datos['coordinador']) ? $datos['coordinador'] : ''),
            'id_tipo_coordinador' => $this->resolverTipoCoordinadorId(isset($datos['tipo_coordinador']) ? $datos['tipo_coordinador'] : ''),
            'id_nivel_educativo' => $this->resolverNivelEducativoId(isset($datos['ciclo']) ? $datos['ciclo'] : ''),
            'horas_total' => $this->resolverNumero(isset($datos['horas_totales']) ? $datos['horas_totales'] : '')
        );

        $this->upsertTablaSimple('clasificacion_docente', $idFuncionario, $campos);
    }

    protected function upsertHorasLectivas($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'hl_asig1' => $this->resolverNumero(isset($datos['hl_asig1']) ? $datos['hl_asig1'] : ''),
            'hl_asig2' => $this->resolverNumero(isset($datos['hl_asig2']) ? $datos['hl_asig2'] : ''),
            'hl_asig3' => $this->resolverNumero(isset($datos['hl_asig3']) ? $datos['hl_asig3'] : ''),
            'hl_electiva' => $this->resolverNumero(isset($datos['hl_electiva']) ? $datos['hl_electiva'] : ''),
            'hl_acomp_coach' => $this->resolverNumero(isset($datos['hl_acomp_coach']) ? $datos['hl_acomp_coach'] : '')
        );

        $this->upsertTablaSimple('horas_lectivas_docente', $idFuncionario, $campos);
    }

    protected function upsertHorasNoLectivas($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'perfeccionamiento_martes' => $this->resolverNumero(isset($datos['perfeccionamiento_martes']) ? $datos['perfeccionamiento_martes'] : ''),
            'academia_contrato' => $this->resolverNumero(isset($datos['academia_contrato']) ? $datos['academia_contrato'] : ''),
            'extra_programaticas' => $this->resolverNumero(isset($datos['extra_programaticas']) ? $datos['extra_programaticas'] : ''),
            'laboratorio' => $this->resolverNumero(isset($datos['laboratorio']) ? $datos['laboratorio'] : ''),
            'encargado_epc' => $this->resolverNumero(isset($datos['encargado_epc']) ? $datos['encargado_epc'] : ''),
            'turno_almuerzo' => $this->resolverNumero(isset($datos['turno_almuerzo']) ? $datos['turno_almuerzo'] : ''),
            'turno_patio' => $this->resolverNumero(isset($datos['turno_patio']) ? $datos['turno_patio'] : ''),
            'turno_entrada_salida' => $this->resolverNumero(isset($datos['turno_entrada_salida']) ? $datos['turno_entrada_salida'] : ''),
            'otras_horas' => $this->resolverNumero(isset($datos['otras_horas']) ? $datos['otras_horas'] : ''),
            'descripcion_otras' => $this->resolverTextoSql(isset($datos['descripcion_otras']) ? $datos['descripcion_otras'] : '')
        );

        $this->upsertTablaSimple('horas_no_lectivas_docente', $idFuncionario, $campos);
    }

    protected function upsertHorasNoDocentes($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'horas' => $this->resolverNumero(isset($datos['horas']) ? $datos['horas'] : ''),
            'descripcion' => $this->resolverTextoSql(isset($datos['descripcion']) ? $datos['descripcion'] : ''),
            'total_horas_no_docentes' => $this->resolverNumero(isset($datos['total_horas_no_docentes']) ? $datos['total_horas_no_docentes'] : '')
        );

        $this->upsertTablaSimple('horas_no_docentes_docente', $idFuncionario, $campos);
    }

    protected function upsertHorasTecnicoPedagogicas($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'coordinacion' => $this->resolverNumero(isset($datos['coordinacion']) ? $datos['coordinacion'] : ''),
            'jefe_departamento' => $this->resolverNumero(isset($datos['jefe_departamento']) ? $datos['jefe_departamento'] : ''),
            'encargado_utp' => $this->resolverNumero(isset($datos['encargado_utp']) ? $datos['encargado_utp'] : ''),
            'otras_horas' => $this->resolverNumero(isset($datos['otras_horas']) ? $datos['otras_horas'] : ''),
            'descripcion_otras' => $this->resolverTextoSql(isset($datos['descripcion_otras']) ? $datos['descripcion_otras'] : ''),
            'total' => $this->resolverNumero(isset($datos['total']) ? $datos['total'] : '')
        );

        $this->upsertTablaSimple('horas_tecnico_pedagogicas_docente', $idFuncionario, $campos);
    }

    protected function upsertTurnosLectura($idFuncionario, $datos)
    {
        if (!$this->tablaTieneContenido($datos)) {
            return;
        }

        $campos = array(
            'hl_cronologica' => $this->resolverNumero(isset($datos['hl_cronologica']) ? $datos['hl_cronologica'] : ''),
            'htp_cronologica' => $this->resolverNumero(isset($datos['htp_cronologica']) ? $datos['htp_cronologica'] : ''),
            'otras_no_doc_cronologica' => $this->resolverNumero(isset($datos['otras_no_doc_cronologica']) ? $datos['otras_no_doc_cronologica'] : ''),
            'hnl_cronologica' => $this->resolverNumero(isset($datos['hnl_cronologica']) ? $datos['hnl_cronologica'] : ''),
            'hl_ht_pct' => $this->resolverNumero(isset($datos['hl_ht_pct']) ? $datos['hl_ht_pct'] : ''),
            'hnl_ht_pct' => $this->resolverNumero(isset($datos['hnl_ht_pct']) ? $datos['hnl_ht_pct'] : '')
        );

        $this->upsertTablaSimple(
            'turnos_lectura_en_horas_lectivas',
            $idFuncionario,
            $campos,
            array('created_at' => 'NOW()', 'updated_at' => 'NOW()'),
            array('updated_at' => 'NOW()')
        );
    }

    protected function upsertTablaSimple($tabla, $idFuncionario, $campos, $camposInsertExtra = array(), $camposUpdateExtra = array())
    {
        $idFuncionario = (int)$idFuncionario;
        if ($idFuncionario <= 0 || $this->idColegio <= 0 || $this->ano <= 0) {
            throw new RuntimeException('Parametros invalidos para actualizar ' . $tabla . '.');
        }

        $sqlExiste = "
            SELECT id
            FROM {$tabla}
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            LIMIT 1
        ";

        $resultadoExiste = mysqli_query($this->conexion, $sqlExiste);
        if ($resultadoExiste === false) {
            throw new RuntimeException('No se pudo validar existencia en ' . $tabla . ': ' . mysqli_error($this->conexion));
        }

        $existe = mysqli_num_rows($resultadoExiste) > 0;
        $valoresSql = array();
        foreach ($campos as $campo => $valorSql) {
            $valoresSql[$campo] = $campo . ' = ' . $valorSql;
        }

        if ($existe) {
            foreach ($camposUpdateExtra as $campo => $valorSql) {
                $valoresSql[$campo] = $campo . ' = ' . $valorSql;
            }

            $sql = "
                UPDATE {$tabla}
                SET " . implode(",\n                    ", $valoresSql) . "
                WHERE id_funcionario = {$idFuncionario}
                  AND id_colegio = {$this->idColegio}
                  AND ano = {$this->ano}
                LIMIT 1
            ";
        } else {
            $columnas = array('id_funcionario', 'id_colegio', 'ano');
            $valores = array($idFuncionario, $this->idColegio, $this->ano);

            foreach ($campos as $campo => $valorSql) {
                $columnas[] = $campo;
                $valores[] = $valorSql;
            }

            foreach ($camposInsertExtra as $campo => $valorSql) {
                $columnas[] = $campo;
                $valores[] = $valorSql;
            }

            $sql = "
                INSERT INTO {$tabla} (" . implode(', ', $columnas) . ")
                VALUES (" . implode(', ', $valores) . ")
            ";
        }

        if (!mysqli_query($this->conexion, $sql)) {
            throw new RuntimeException('No se pudo guardar en ' . $tabla . ': ' . mysqli_error($this->conexion));
        }
    }

    protected function tablaTieneContenido($datos)
    {
        if (!is_array($datos)) {
            return false;
        }

        foreach ($datos as $valor) {
            if (trim((string)$valor) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function resolverDepartamentoId($texto)
    {
        $texto = $this->normalizarTextoBusqueda($texto);
        if ($texto === '') {
            return 'NULL';
        }

        if ($this->cacheDepartamentos === null) {
            $this->cacheDepartamentos = array();
            $sql = "SELECT id, nombre, COALESCE(nombre_corto, '') AS nombre_corto FROM departamentos";
            $resultado = mysqli_query($this->conexion, $sql);
            if ($resultado) {
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $id = (int)$fila['id'];
                    $claves = array(
                        $this->normalizarTextoBusqueda($fila['nombre']),
                        $this->normalizarTextoBusqueda($fila['nombre_corto'])
                    );
                    foreach ($claves as $clave) {
                        if ($clave !== '' && !isset($this->cacheDepartamentos[$clave])) {
                            $this->cacheDepartamentos[$clave] = $id;
                        }
                    }
                }
            }
        }

        if (isset($this->cacheDepartamentos[$texto])) {
            return (string)(int)$this->cacheDepartamentos[$texto];
        }

        foreach ($this->cacheDepartamentos as $clave => $id) {
            if (strpos($clave, $texto) === 0 || strpos($texto, $clave) === 0) {
                return (string)(int)$id;
            }
        }

        return 'NULL';
    }

    protected function resolverTipoCoordinadorId($texto)
    {
        $texto = $this->normalizarTextoBusqueda($texto);
        if ($texto === '') {
            return 'NULL';
        }

        if ($this->cacheTiposCoordinador === null) {
            $this->cacheTiposCoordinador = array();
            $sql = "SELECT id, nombre FROM tipo_coordinador";
            $resultado = mysqli_query($this->conexion, $sql);
            if ($resultado) {
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $clave = $this->normalizarTextoBusqueda($fila['nombre']);
                    if ($clave !== '' && !isset($this->cacheTiposCoordinador[$clave])) {
                        $this->cacheTiposCoordinador[$clave] = (int)$fila['id'];
                    }
                }
            }
        }

        return isset($this->cacheTiposCoordinador[$texto]) ? (string)(int)$this->cacheTiposCoordinador[$texto] : 'NULL';
    }

    protected function resolverNivelEducativoId($texto)
    {
        $texto = $this->normalizarTextoBusqueda($texto);
        if ($texto === '') {
            return 'NULL';
        }

        if ($this->cacheNivelesEducativos === null) {
            $this->cacheNivelesEducativos = array();
            $sql = "SELECT id_nivel_educativo, nom_nivel_educativo FROM nivel_educativo";
            $resultado = mysqli_query($this->conexion, $sql);
            if ($resultado) {
                while ($fila = mysqli_fetch_assoc($resultado)) {
                    $clave = $this->normalizarTextoBusqueda($fila['nom_nivel_educativo']);
                    if ($clave !== '' && !isset($this->cacheNivelesEducativos[$clave])) {
                        $this->cacheNivelesEducativos[$clave] = (int)$fila['id_nivel_educativo'];
                    }
                }
            }
        }

        return isset($this->cacheNivelesEducativos[$texto]) ? (string)(int)$this->cacheNivelesEducativos[$texto] : 'NULL';
    }

    protected function resolverMarcaX($valor)
    {
        $valor = $this->normalizarTextoBusqueda($valor);
        if ($valor === '' || $valor === '0') {
            return '0';
        }

        if (in_array($valor, array('x', 'si', '1', 'true'), true)) {
            return '1';
        }

        if (in_array($valor, array('no', '2', 'false'), true)) {
            return '2';
        }

        return '0';
    }

    protected function resolverNumero($valor)
    {
        $numero = $this->numero($valor);
        return "'" . mysqli_real_escape_string($this->conexion, number_format($numero, 2, '.', '')) . "'";
    }

    protected function resolverTextoSql($valor)
    {
        return "'" . mysqli_real_escape_string($this->conexion, $this->texto($valor)) . "'";
    }

    protected function numero($valor)
    {
        $texto = trim((string)$valor);
        if ($texto === '') {
            return 0.0;
        }

        $texto = preg_replace('/[^0-9,\.\-]/', '', $texto);
        $texto = str_replace(',', '.', $texto);

        if (substr_count($texto, '.') > 1) {
            $partes = explode('.', $texto);
            $decimal = array_pop($partes);
            $texto = implode('', $partes) . '.' . $decimal;
        }

        return is_numeric($texto) ? (float)$texto : 0.0;
    }

    protected function texto($valor)
    {
        return trim((string)$valor);
    }

    protected function normalizarRun($run)
    {
        $raw = strtoupper(trim((string)$run));
        $raw = preg_replace('/[^0-9K]/', '', $raw);

        if ($raw === '' || strlen($raw) < 2) {
            return '';
        }

        $dv = substr($raw, -1);
        $num = ltrim(substr($raw, 0, -1), '0');
        if ($num === '') {
            $num = '0';
        }

        return $num . '-' . $dv;
    }

    protected function normalizarValorComparacion($valor, $config)
    {
        if (!empty($config['compare_as_number'])) {
            return number_format($this->numero($valor), 6, '.', '');
        }

        $texto = $this->texto($valor);
        $texto = preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $texto));
        $texto = trim($texto);

        if (!empty($config['ignore_case'])) {
            $texto = function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
        }

        return $texto;
    }

    protected function formatearValorVisible($valor, $config)
    {
        if (!empty($config['compare_as_number'])) {
            return number_format($this->numero($valor), 2, '.', '');
        }

        return $this->texto($valor);
    }

    protected function normalizarTextoBusqueda($texto)
    {
        $texto = trim((string)$texto);
        if ($texto === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $convertido = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
            if ($convertido !== false) {
                $texto = $convertido;
            }
        }

        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);
        return trim($texto);
    }
}
