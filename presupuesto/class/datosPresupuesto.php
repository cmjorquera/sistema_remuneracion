<?php

class DatoPresupuesto
{




    // aquí podrás agregar luego datosFuncionario(), etc.
    public function get_tipo_coordinador_options_attr()
        {
            $sql = "
                SELECT id, nombre
                FROM tipo_coordinador
                ORDER BY nombre
            ";

            $db = new MySQL('personal', "", "");
            $consulta = $db->consulta($sql);

            $opts = array();

            if ($db->num_rows($consulta) > 0) {
                while ($row = $db->fetch_array($consulta)) {
                    // id:nombre
                    $opts[] = $row["id"] . ':' . $row["nombre"];
                }
            }

            $db->LimpiarConsulta();
            $db->CerrarConexion();

            // id:nombre|id:nombre|id:nombre...
            return htmlspecialchars(implode('|', $opts), ENT_QUOTES, 'UTF-8');
        }

    public function get_nivel_educativo_options_attr()
        {
            $sql = "
                SELECT id_nivel_educativo, nom_nivel_educativo
                FROM nivel_educativo
                ORDER BY nom_nivel_educativo
            ";

            $db = new MySQL('personal', "", "");
            $consulta = $db->consulta($sql);

            $opts = array();

            if ($db->num_rows($consulta) > 0) {
                while ($row = $db->fetch_array($consulta)) {
                    // id:nombre
                    $opts[] = $row["id_nivel_educativo"] . ':' . $row["nom_nivel_educativo"];
                }
            }

            $db->LimpiarConsulta();
            $db->CerrarConexion();

            // id:nombre|id:nombre|id:nombre...
            return htmlspecialchars(implode('|', $opts), ENT_QUOTES, 'UTF-8');
        }


    public function get_cabeceras_distribucion()
        {
            $sql = "
                SELECT id, nombre, descripcion, titulo, grupo, orden
                FROM cabeceras_distribucion
                ORDER BY
                CASE
                    WHEN grupo IS NULL OR TRIM(grupo) = ''      THEN 0
                    WHEN grupo = 'CLASIFICACION_PROFESOR'       THEN 1
                    WHEN grupo = 'HORAS_LECTIVAS'               THEN 2
                    WHEN grupo = 'HORAS_NO_LECTIVAS'            THEN 3
                    WHEN grupo = 'HORAS_TECNICO_PEDAGOGICAS'    THEN 4
                    WHEN grupo = 'OTRAS_NO_DOCENTES'            THEN 5
                    WHEN grupo = 'TOTAL_HORAS'                           THEN 6          
                    WHEN grupo = 'TURNOS_LECTURAS_EN_HORAS_LECTIVAS'      THEN 7            
                    WHEN grupo = 'REMUNERACIONES'                         THEN 8
                    WHEN grupo = 'RESUMEN_INFORMACION'                    THEN 9

                    ELSE 99
                END,
                orden ASC,
                id ASC
            ";

            $db = new MySQL('personal', "", "");
            $consulta = $db->consulta($sql);

            $cabeceras = [];
            while ($row = $db->fetch_array($consulta)) {
                $cabeceras[] = $row;
            }

            $db->CerrarConexion();
            return $cabeceras;
        }

    public function get_departamentos_options_attr()
        {
            $sql = "
                SELECT id, nombre_corto, nombre
                FROM departamentos
                ORDER BY nombre_corto
            ";

            $db = new MySQL('personal', "", "");
            $consulta = $db->consulta($sql);

            $opts = array();

            if ($db->num_rows($consulta) > 0) {
                while ($r = $db->fetch_array($consulta)) {
                    $id  = (int)$r['id'];
                    $nom = $r['nombre_corto'];
                    $nombre = $r['nombre'];

                    $nom_corto = $r['nombre_corto'];
                    $nombre    = $r['nombre'];

                    $label = $nombre . ' (' . $nom_corto . ')';

                    // Proteger separadores
                    $label = str_replace(['|', ':'], ['&#124;', '&#58;'], $label);

                    // id:nombre
                    $opts[] = $id . ':' . $label;

                }
            }

            $db->LimpiarConsulta();
            $db->CerrarConexion();

            // id:nombre|id:nombre|id:nombre...
            return htmlspecialchars(implode('|', $opts), ENT_QUOTES, 'UTF-8');
        }



// ********************************************ATENCION**********************************************
// *************************************************************************************************
// funciones para calcular valores específicos (ejemplo: valor de tutoria, valor de jefatura, planificacion  etc.)
// *************************************************************************************************
// *************************************************************************************************


    public function obtenerValorFormacionAsamblea($idColegio, $ano, $idAsignatura, $profJefeRaw)
        {
        // echo "<h1>Valor Formacion Asamblea - ProfJefe: $profJefeRaw, idAsignatura: $idAsignatura</h1>";
            $db = new MySQL('personal', "", "");
            $db->consulta("SET NAMES 'utf8mb4'");

            $valor = 0.0; // valor por defecto

            if ((int)$profJefeRaw === 1 && (int)$idAsignatura > 0) {

                $idColegio    = (int)$idColegio;
                $ano          = (int)$ano;
                $idAsignatura = (int)$idAsignatura;

                $sql = "
                    SELECT valor_asamblea
                    FROM calculo_asamblea
                    WHERE id_colegio    = $idColegio
                    AND ano           = $ano
                    AND id_asignatura = $idAsignatura
                    LIMIT 1
                ";

                $res = $db->consulta($sql);

                if ($row = $db->fetch_array($res)) {
                    $valor = (float)$row['valor_asamblea'];
                }

                // DEBUG (si lo necesitas)
                
                // echo $sql."<br>";
                // echo "ProfJefe: $profJefeRaw, idAsignatura: $idAsignatura<br>";
                // echo "valor_asamblea: ".$valor."<br>";
                
            }

            return $valor;
        }






    public function obtenerValorJefaturaCurso($idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw)
        {
            // Sanitizar
            $idFuncionario = (int)$idFuncionario;
            $idColegio     = (int)$idColegio;
            $ano           = (int)$ano;
            $idAsignatura  = (int)$idAsignatura;
            $profJefeRaw   = (int)$profJefeRaw;

            if ($idColegio <= 0 || $ano <= 0 || $idFuncionario <= 0) {
                return 0.00;
            }

            $db = new MySQL('personal', "", "");
            $db->consulta("SET NAMES 'utf8mb4'");

            // echo "<h1>Obtener Valor Jefatura Curso - ProfJefe: $profJefeRaw, idAsignatura: $idAsignatura</h1>";
            // 1 = Profe Jefe: buscar en calculo_jefatura (requiere asignatura)
            if ($profJefeRaw === 1) {

                if ($idAsignatura <= 0) return 0.00;

                $sql = "
                    SELECT valor_jefatura
                    FROM calculo_jefatura
                    WHERE id_colegio    = $idColegio
                    AND ano           = $ano
                    AND id_asignatura = $idAsignatura
                    LIMIT 1
                ";

                $res = $db->consulta($sql);
                if ($res && $db->num_rows($res) > 0) {
                    $row = $db->fetch_array($res);
                    return (float)$row['valor_jefatura'];
                }

                return 0.00;
            }

            // 2 = No Profe Jefe: jefatura debe ser 0.00
            if ($profJefeRaw === 2) {
                return 0.00;
            }

            // Otro valor: no aplica
            return 0.00;
        }


    public function obtenerValorTutoriaDetalle($idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw)
        {
            // Sanitizar
            $idFuncionario = (int)$idFuncionario;
            $idColegio     = (int)$idColegio;
            $ano           = (int)$ano;
            $idAsignatura  = (int)$idAsignatura;
            $profJefeRaw   = (int)$profJefeRaw;

            // Validación base
            if ($idColegio <= 0 || $ano <= 0) {
                return array('valor' => 0.00, 'valor_guardado' => null, 'valor_default' => 0.00, 'fuente' => 'none');
            }

            $valorDefault = 0.00;

            $db = new MySQL('personal', "", "");
            $db->consulta("SET NAMES 'utf8mb4'");

            if ($profJefeRaw === 1 && $idAsignatura > 0) {
                $sql = "
                    SELECT valor_tutoria
                    FROM calculo_tutoria
                    WHERE id_colegio    = $idColegio
                    AND ano           = $ano
                    AND id_asignatura = $idAsignatura
                    LIMIT 1
                ";
                // echo $sql."<br>";

                $res = $db->consulta($sql);
                if ($res && $db->num_rows($res) > 0) {
                    $row   = $db->fetch_array($res);
                    $valorDefault = (float)$row['valor_tutoria'];
                }
            }

            if ($idFuncionario > 0) {
                $sql = "
                    SELECT tutoria
                    FROM horas_no_lectivas_docente
                    WHERE id_funcionario = $idFuncionario
                    AND id_colegio     = $idColegio
                    AND ano            = $ano
                    LIMIT 1
                ";

                $res = $db->consulta($sql);
                if ($res && $db->num_rows($res) > 0) {
                    $row = $db->fetch_array($res);
                    $guardadoRaw = $row['tutoria'];

                    if ($guardadoRaw !== null && trim((string)$guardadoRaw) !== '') {
                        $valorGuardado = (float)$guardadoRaw;
                        $db->LimpiarConsulta();
                        $db->CerrarConexion();
                        return array('valor' => $valorGuardado, 'valor_guardado' => $valorGuardado, 'valor_default' => $valorDefault, 'fuente' => 'saved');
                    }
                }
            }

                $db->LimpiarConsulta();
                $db->CerrarConexion();

                return array('valor' => $valorDefault, 'valor_guardado' => null, 'valor_default' => $valorDefault, 'fuente' => 'default');
        }

    public function obtenerValorTutoria($idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw)
        {
            $detalle = $this->obtenerValorTutoriaDetalle($idFuncionario, $idColegio, $ano, $idAsignatura, $profJefeRaw);
            return isset($detalle['valor']) ? (float)$detalle['valor'] : 0.00;
        }


    public function calcular_planificacion_total($idColegio,$ano,$profJefeRaw,$idAsig1,$idAsig2,$idAsig3,$hl1,$hl2,$hl3,$hl_form_asamblea,$idf) {
        $idColegio = (int)$idColegio;
        $ano = (int)$ano;
        $profJefeRaw = (int)$profJefeRaw;
        $idAsig1 = (int)$idAsig1;
        $idAsig2 = (int)$idAsig2;
        $idAsig3 = (int)$idAsig3;

        if ($idColegio <= 0 || $ano <= 0) {
            return 0.00;
        }

        if ($profJefeRaw !== 1) {
            return 0.00;
        }

        $toFloat = function ($v) {
            $v = trim((string)$v);
            $v = str_replace([' ', ','], ['', '.'], $v);
            if ($v === '' || $v === '.') {
                return 0.0;
            }
            return (float)$v;
        };

        $db = new MySQL('personal', "", "");
        $db->consulta("SET NAMES 'utf8mb4'");

        $getFactor = function ($idAsig) use ($db, $idColegio, $ano, $toFloat) {
            $idAsig = (int)$idAsig;
            if ($idAsig <= 0) {
                return 0.0;
            }

            $sql = "
                SELECT h_planificacion
                FROM calculo_planificacion
                WHERE id_colegio    = $idColegio
                AND ano           = $ano
                AND id_asignatura = $idAsig
                LIMIT 1
            ";
            $res = $db->consulta($sql);
            if ($res && $db->num_rows($res) > 0) {
                $row = $db->fetch_array($res);
                return $toFloat($row['h_planificacion']);
            }

            return 0.0;
        };

        $getFactorFormAsamblea = function () use ($db, $idColegio, $ano, $toFloat) {
            $sql = "
                SELECT valor
                FROM calculo_factor_planificacion
                WHERE ano = $ano
                LIMIT 1
            ";
            $res = $db->consulta($sql);
            if ($res && $db->num_rows($res) > 0) {
                $row = $db->fetch_array($res);
                return $toFloat($row['valor']);
            }

            return 0.5;
        };

        $hPlan1 = $getFactor($idAsig1);
        $hPlan2 = $getFactor($idAsig2);
        $hPlan3 = $getFactor($idAsig3);
        $factorFormAsambleaPlan = $getFactorFormAsamblea();

        $db->CerrarConexion();

        $hl1 = $toFloat($hl1);
        $hl2 = $toFloat($hl2);
        $hl3 = $toFloat($hl3);
        $hl_form_asamblea = $toFloat($hl_form_asamblea);

        $total = ($hl1 * $hPlan1)
            + ($hl2 * $hPlan2)
            + ($hl3 * $hPlan3)
            + ($hl_form_asamblea * $factorFormAsambleaPlan);
        return (float) number_format($total, 2, '.', '');
    }




}
