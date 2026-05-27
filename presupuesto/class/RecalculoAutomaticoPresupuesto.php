<?php

class RecalculoAutomaticoPresupuesto
{
    protected $conexion;
    protected $idColegio;
    protected $ano;
    protected $campoTurnoLecturaHl = null;

    public function __construct($conexion, $idColegio, $ano)
    {
        $this->conexion = $conexion;
        $this->idColegio = (int)$idColegio;
        $this->ano = (int)$ano;
    }

    public function recalcularFuncionario($idFuncionario)
    {
        $idFuncionario = (int)$idFuncionario;
        if ($idFuncionario <= 0 || $this->idColegio <= 0 || $this->ano <= 0) {
            return array();
        }

        $clasificacion = $this->obtenerFila("
            SELECT asignatura_1, asignatura_2, asignatura_3, prof_jefe
            FROM clasificacion_docente
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            ORDER BY id DESC
            LIMIT 1
        ");

        $campoTurnoLecturaHl = $this->obtenerCampoTurnoLecturaHl();

        $horasLectivas = $this->obtenerFila("
            SELECT hl_asig1, hl_asig2, hl_asig3, hl_electiva, hl_acomp_coach, {$campoTurnoLecturaHl} AS hl_turno_lectura
            FROM horas_lectivas_docente
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            ORDER BY id DESC
            LIMIT 1
        ");

        $horasNoLectivas = $this->obtenerFila("
            SELECT perfeccionamiento_martes, academia_contrato, extra_programaticas,
                   laboratorio, encargado_epc, turno_almuerzo, turno_patio,
                   turno_entrada_salida, otras_horas, tutoria
            FROM horas_no_lectivas_docente
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            ORDER BY id DESC
            LIMIT 1
        ");

        $horasTecnicoPedagogicas = $this->obtenerFila("
            SELECT coordinacion, jefe_departamento, encargado_utp, otras_horas
            FROM horas_tecnico_pedagogicas_docente
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            ORDER BY id DESC
            LIMIT 1
        ");

        $horasNoDocentes = $this->obtenerFila("
            SELECT horas
            FROM horas_no_docentes_docente
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            ORDER BY id DESC
            LIMIT 1
        ");

        $idAsig1 = (int)$this->numero($clasificacion, 'asignatura_1');
        $idAsig2 = (int)$this->numero($clasificacion, 'asignatura_2');
        $idAsig3 = (int)$this->numero($clasificacion, 'asignatura_3');
        $profJefe = ((int)$this->numero($clasificacion, 'prof_jefe') === 1) ? 1 : 0;

        $hl1 = $this->numero($horasLectivas, 'hl_asig1');
        $hl2 = $this->numero($horasLectivas, 'hl_asig2');
        $hl3 = $this->numero($horasLectivas, 'hl_asig3');
        $hlElectiva = $this->numero($horasLectivas, 'hl_electiva');
        $hlAcompCoach = $this->numero($horasLectivas, 'hl_acomp_coach');
        $turnoLecturaImportado = $this->numero($horasLectivas, 'hl_turno_lectura');

        $valorAsamblea = $this->obtenerValorAsignatura('calculo_asamblea', 'valor_asamblea', $idAsig1, false);
        $valorJefatura = $this->obtenerValorAsignatura('calculo_jefatura', 'valor_jefatura', $idAsig1, true, $profJefe);
        $valorTutoria = $this->obtenerValorTutoriaCalculada($horasNoLectivas, $idAsig1, $profJefe);

        $tienePerfeccionamientoManual = is_array($horasNoLectivas)
            && array_key_exists('perfeccionamiento_martes', $horasNoLectivas)
            && $horasNoLectivas['perfeccionamiento_martes'] !== null
            && $horasNoLectivas['perfeccionamiento_martes'] !== '';
        $perfeccionamientoManual = $this->numero($horasNoLectivas, 'perfeccionamiento_martes');
        $perfeccionamientoBase = $this->obtenerValorPerfeccionamientoMartes();
        $perfeccionamientoEfectivo = $tienePerfeccionamientoManual
            ? $perfeccionamientoManual
            : $perfeccionamientoBase;

        $factorPlan1 = $this->obtenerFactorPlanificacion($idAsig1);
        $factorPlan2 = $this->obtenerFactorPlanificacion($idAsig2);
        $factorPlan3 = $this->obtenerFactorPlanificacion($idAsig3);
        $factorFormacionAsamblea = $this->obtenerFactorFormacionAsambleaPlanificacion();

        $planificacion = ($hl1 * $factorPlan1)
            + ($hl2 * $factorPlan2)
            + ($hl3 * $factorPlan3)
            + ($valorAsamblea * $factorFormacionAsamblea);

        $totalHorasLectivas = $hl1 + $hl2 + $hl3 + $hlElectiva + $valorAsamblea + $hlAcompCoach + $turnoLecturaImportado;
        $totalHorasNoLectivas = $planificacion
            + $valorJefatura
            + $valorTutoria
            + $perfeccionamientoEfectivo
            + $this->numero($horasNoLectivas, 'academia_contrato')
            + $this->numero($horasNoLectivas, 'extra_programaticas')
            + $this->numero($horasNoLectivas, 'laboratorio')
            + $this->numero($horasNoLectivas, 'encargado_epc')
            + $this->numero($horasNoLectivas, 'turno_almuerzo')
            + $this->numero($horasNoLectivas, 'turno_patio')
            + $this->numero($horasNoLectivas, 'turno_entrada_salida')
            + $this->numero($horasNoLectivas, 'otras_horas');

        $totalHorasTecnicoPedagogicas = $this->numero($horasTecnicoPedagogicas, 'coordinacion')
            + $this->numero($horasTecnicoPedagogicas, 'jefe_departamento')
            + $this->numero($horasTecnicoPedagogicas, 'encargado_utp')
            + $this->numero($horasTecnicoPedagogicas, 'otras_horas');

        $totalHorasNoDocentes = $this->numero($horasNoDocentes, 'horas');

        $this->upsertTablaNumerica('horas_lectivas_docente', $idFuncionario, array(
            // La formación/asamblea y el total siguen siendo calculados.
            // Turno de lectura se respeta desde la carga Excel/manual.
            'hl_form_asamblea' => $valorAsamblea,
            $campoTurnoLecturaHl => $turnoLecturaImportado,
            'hl_total' => $totalHorasLectivas
        ));

        $this->upsertTablaNumerica('horas_no_lectivas_docente', $idFuncionario, array(
            // Estos valores son calculados: se regeneran post-importación y no se toman desde Excel.
            'planificacion' => $planificacion,
            'jefatura_curso' => $valorJefatura,
            'tutoria' => $valorTutoria,
            'perfeccionamiento_martes' => $perfeccionamientoEfectivo,
            'total' => $totalHorasNoLectivas
        ));

        $this->upsertTablaNumerica('horas_tecnico_pedagogicas_docente', $idFuncionario, array(
            // Este total es calculado: se regenera post-importación y no se toma desde Excel.
            'total' => $totalHorasTecnicoPedagogicas
        ));

        $this->upsertTablaNumerica('horas_no_docentes_docente', $idFuncionario, array(
            // Este total es calculado: se regenera post-importación y no se toma desde Excel.
            'total_horas_no_docentes' => $totalHorasNoDocentes
        ));

        return array(
            'hl_form_asamblea' => $this->formatearNumero($valorAsamblea),
            'hl_turno_lectura' => $this->formatearNumero($turnoLecturaImportado),
            'hl_total' => $this->formatearNumero($totalHorasLectivas),
            'planificacion' => $this->formatearNumero($planificacion),
            'jefatura_curso' => $this->formatearNumero($valorJefatura),
            'tutoria' => $this->formatearNumero($valorTutoria),
            'total_horas_no_lectivas' => $this->formatearNumero($totalHorasNoLectivas),
            'total_horas_tecnico_pedagogicas' => $this->formatearNumero($totalHorasTecnicoPedagogicas),
            'total_horas_no_docentes' => $this->formatearNumero($totalHorasNoDocentes)
        );
    }

    protected function obtenerFila($sql)
    {
        $resultado = mysqli_query($this->conexion, $sql);
        if (!$resultado || mysqli_num_rows($resultado) === 0) {
            return array();
        }

        return mysqli_fetch_assoc($resultado);
    }

    protected function numero($fila, $campo)
    {
        if (!is_array($fila) || !isset($fila[$campo]) || $fila[$campo] === null || $fila[$campo] === '') {
            return 0.0;
        }

        return (float)str_replace(',', '.', (string)$fila[$campo]);
    }

    protected function obtenerCampoTurnoLecturaHl()
    {
        if ($this->campoTurnoLecturaHl !== null) {
            return $this->campoTurnoLecturaHl;
        }

        $sql = "SHOW COLUMNS FROM horas_lectivas_docente LIKE 'hl_turno_lectura'";
        $resultado = mysqli_query($this->conexion, $sql);
        $this->campoTurnoLecturaHl = ($resultado && mysqli_num_rows($resultado) > 0)
            ? 'hl_turno_lectura'
            : 'turno_lectura';

        return $this->campoTurnoLecturaHl;
    }

    /**
     * Obtiene un valor institucional por asignatura.
     *
     * Algunas reglas, como jefatura y tutoría, solo aplican si el docente es
     * Profesor Jefe. Hora Form. / Asamblea no depende de esa marca y siempre
     * se busca por colegio, año y asignatura/departamento principal.
     */
    protected function obtenerValorAsignatura($tabla, $campo, $idAsignatura, $requiereProfesorJefe = true, $profJefe = 0)
    {
        $idAsignatura = (int)$idAsignatura;
        $profJefe = (int)$profJefe;

        if ($idAsignatura <= 0 || ($requiereProfesorJefe && $profJefe !== 1)) {
            return 0.0;
        }

        $sql = "
            SELECT {$campo}
            FROM {$tabla}
            WHERE id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
              AND id_asignatura = {$idAsignatura}
            LIMIT 1
        ";

        $fila = $this->obtenerFila($sql);
        return $this->numero($fila, $campo);
    }

    /**
     * Calcula o rescata el valor de Tutoría para un docente.
     *
     * La tutoría solo aplica cuando el docente está marcado como Profesor Jefe.
     * Si no es Profesor Jefe, retorna 0.00. Si es Profesor Jefe, primero respeta
     * el valor manual guardado en horas_no_lectivas_docente.tutoria y, si no existe,
     * rescata el valor institucional desde calculo_tutoria según colegio, año y
     * asignatura/departamento principal.
     */
    protected function obtenerValorTutoriaCalculada($horasNoLectivas, $idAsignatura, $profJefe)
    {
        if ((int)$profJefe !== 1) {
            return 0.0;
        }

        if (is_array($horasNoLectivas) && array_key_exists('tutoria', $horasNoLectivas) && $horasNoLectivas['tutoria'] !== null && $horasNoLectivas['tutoria'] !== '') {
            return $this->numero($horasNoLectivas, 'tutoria');
        }

        return $this->obtenerValorAsignatura('calculo_tutoria', 'valor_tutoria', $idAsignatura, true, $profJefe);
    }

    protected function obtenerValorPerfeccionamientoMartes()
    {
        $sql = "
            SELECT valor_perfeccionamiento_martes
            FROM calculo_perfeccionamiento_martes
            WHERE id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            LIMIT 1
        ";

        $fila = $this->obtenerFila($sql);
        return $this->numero($fila, 'valor_perfeccionamiento_martes');
    }

    protected function obtenerFactorPlanificacion($idAsignatura)
    {
        $idAsignatura = (int)$idAsignatura;
        if ($idAsignatura <= 0) {
            return 0.0;
        }

        $sql = "
            SELECT h_planificacion
            FROM calculo_planificacion
            WHERE id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
              AND id_asignatura = {$idAsignatura}
            LIMIT 1
        ";

        $fila = $this->obtenerFila($sql);
        return $this->numero($fila, 'h_planificacion');
    }

    protected function obtenerFactorFormacionAsambleaPlanificacion()
    {
        $sql = "
            SELECT valor
            FROM calculo_factor_planificacion
            WHERE ano = {$this->ano}
            LIMIT 1
        ";

        $fila = $this->obtenerFila($sql);
        $valor = $this->numero($fila, 'valor');
        return $valor > 0 ? $valor : 0.5;
    }

    protected function upsertTablaNumerica($tabla, $idFuncionario, $campos)
    {
        if (!is_array($campos) || empty($campos)) {
            return;
        }

        $idFuncionario = (int)$idFuncionario;
        $sqlCheck = "
            SELECT id
            FROM {$tabla}
            WHERE id_funcionario = {$idFuncionario}
              AND id_colegio = {$this->idColegio}
              AND ano = {$this->ano}
            LIMIT 1
        ";

        $filaExistente = $this->obtenerFila($sqlCheck);
        $pares = array();
        $columnas = array('id_funcionario', 'id_colegio', 'ano');
        $valores = array($idFuncionario, $this->idColegio, $this->ano);

        foreach ($campos as $campo => $valor) {
            $valorSql = $this->formatearNumero($valor);
            $pares[] = "{$campo} = {$valorSql}";
            $columnas[] = $campo;
            $valores[] = $valorSql;
        }

        if (!empty($filaExistente)) {
            $sql = "
                UPDATE {$tabla}
                SET " . implode(', ', $pares) . "
                WHERE id_funcionario = {$idFuncionario}
                  AND id_colegio = {$this->idColegio}
                  AND ano = {$this->ano}
                LIMIT 1
            ";
        } else {
            $sql = "
                INSERT INTO {$tabla} (" . implode(', ', $columnas) . ")
                VALUES (" . implode(', ', $valores) . ")
            ";
        }

        if (!mysqli_query($this->conexion, $sql)) {
            throw new RuntimeException('No se pudo recalcular ' . $tabla . ': ' . mysqli_error($this->conexion));
        }
    }

    protected function formatearNumero($valor)
    {
        return number_format((float)$valor, 2, '.', '');
    }
}
