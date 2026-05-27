

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clasificacion_docente`
--

CREATE TABLE `clasificacion_docente` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `horas_total` decimal(5,2) NOT NULL DEFAULT 0.00,
  `prof_jefe` tinyint(1) NOT NULL DEFAULT 0,
  `jefe_departamento` tinyint(1) NOT NULL DEFAULT 0,
  `coordinador` tinyint(1) NOT NULL DEFAULT 0,
  `id_tipo_coordinador` int(11) DEFAULT NULL,
  `id_nivel_educativo` int(11) DEFAULT NULL,
  `asignatura_1` int(11) DEFAULT NULL,
  `asignatura_2` int(11) DEFAULT NULL,
  `asignatura_3` int(11) DEFAULT NULL,
  `electivo_depto` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clasificacion_docente`
--

-- Índices para tablas volcadas
--

--
-- Indices de la tabla `clasificacion_docente`
--
ALTER TABLE `clasificacion_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_cd_func_coleg_ano` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `idx_cd_tipo_coord` (`id_tipo_coordinador`),
  ADD KEY `idx_cd_nivel` (`id_nivel_educativo`),
  ADD KEY `idx_asignatura_1` (`asignatura_1`),
  ADD KEY `idx_asignatura_2` (`asignatura_2`),
  ADD KEY `idx_asignatura_3` (`asignatura_3`),
  ADD KEY `fk_clasificacion_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `clasificacion_docente`
--
ALTER TABLE `clasificacion_docente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `clasificacion_docente`
--
ALTER TABLE `clasificacion_docente`
  ADD CONSTRAINT `fk_clasificacion_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`),
  ADD CONSTRAINT `fk_clasificacion_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--

--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `colegio`
--

CREATE TABLE `colegio` (
  `id_colegio` int(11) NOT NULL,
  `nom_colegio` varchar(60) NOT NULL,
  `rza_colegio` varchar(50) NOT NULL,
  `nco_colegio` varchar(150) NOT NULL,
  `dir_colegio` varchar(50) NOT NULL,
  `rbd_colegio` varchar(10) NOT NULL,
  `id_dependencia` int(11) NOT NULL,
  `id_comuna` int(11) DEFAULT NULL,
  `tel_colegio` varchar(10) NOT NULL,
  `web_colegio` varchar(60) NOT NULL,
  `logo_institucion` varchar(100) DEFAULT NULL,
  `bd` varchar(30) NOT NULL,
  `orden` int(11) NOT NULL,
  `email_entrevista` varchar(100) NOT NULL,
  `num_r_educacion` int(11) NOT NULL,
  `ano_r_educacion` int(11) NOT NULL,
  `ip` varchar(15) NOT NULL,
  `email_comunicaciones` varchar(100) NOT NULL,
  `sexo` int(11) NOT NULL DEFAULT 0,
  `multi_cole` varchar(2) NOT NULL DEFAULT 'no',
  `identificador` varchar(20) NOT NULL,
  `rut_colegio` varchar(12) NOT NULL,
  `nom_contrato` varchar(150) DEFAULT NULL,
  `color_principal` varchar(20) DEFAULT NULL,
  `color_secundario` varchar(20) DEFAULT NULL,
  `color_terciario` varchar(20) DEFAULT NULL,
  `color_cuaternario` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

--

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `colegio`
--
ALTER TABLE `colegio`
  ADD PRIMARY KEY (`id_colegio`),
  ADD UNIQUE KEY `rb_colegio` (`rbd_colegio`),
  ADD KEY `rbd_colegio` (`rbd_colegio`),
  ADD KEY `idx_colegio_id_comuna` (`id_comuna`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `colegio`
--
ALTER TABLE `colegio`
  MODIFY `id_colegio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `colegio`
--
ALTER TABLE `colegio`
  ADD CONSTRAINT `fk_colegio_comuna` FOREIGN KEY (`id_comuna`) REFERENCES `comuna` (`id_comuna`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:54:36
-- Versión del servidor: 10.6.19-MariaDB


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `funcionario_colegio`
--

CREATE TABLE `funcionario_colegio` (
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `vigente` varchar(2) NOT NULL DEFAULT 'si'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;


--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `funcionario_colegio`
--
ALTER TABLE `funcionario_colegio`
  ADD PRIMARY KEY (`id_funcionario`,`id_colegio`),
  ADD UNIQUE KEY `uq_funcionario_colegio` (`id_funcionario`,`id_colegio`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `funcionario_contrato`
--

CREATE TABLE `funcionario_contrato` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `id_ccosto` int(11) NOT NULL,
  `id_cargo` int(11) NOT NULL,
  `id_contrato` int(11) NOT NULL,
  `fec_ingreso` date NOT NULL,
  `fec_firma_contrato` date NOT NULL,
  `fec_inicio_contrato` date NOT NULL,
  `sueldo` int(11) NOT NULL,
  `causal_ter_contrato` int(10) NOT NULL,
  `articulo_22` varchar(2) NOT NULL DEFAULT 'no',
  `bh_planta` varchar(2) NOT NULL DEFAULT 'no',
  `id_contrato_tipo` int(11) NOT NULL,
  `fec_fin_contrato` date NOT NULL,
  `id_contrato_formato` int(11) NOT NULL,
  `id_contrato_reemplazo` int(11) NOT NULL,
  `reemplazo` varchar(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

--
-- Volcado de datos para la tabla `funcionario_contrato`
--


--
-- Indices de la tabla `funcionario_contrato`
--
ALTER TABLE `funcionario_contrato`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cod_seduc` (`id_ccosto`,`id_cargo`),
  ADD KEY `id_contrato_tipo` (`id_contrato_tipo`),
  ADD KEY `id_contrato_formato` (`id_contrato_formato`),
  ADD KEY `id_contrato_reemplazo` (`id_contrato_reemplazo`),
  ADD KEY `fk_funcionario_contrato_colegio` (`id_colegio`),
  ADD KEY `idx_fc_id_funcionario` (`id_funcionario`),
  ADD KEY `idx_fc_id_contrato` (`id_contrato`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `funcionario_contrato`
--
ALTER TABLE `funcionario_contrato`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=959;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 11:17:44
-- Versión del servidor: 10.6.19-MariaDB

-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horas_lectivas_docente`
--

CREATE TABLE `horas_lectivas_docente` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `hl_asig1` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_asig2` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_asig3` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_electiva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_acomp_coach` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_form_asamblea` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_turno_lectura` decimal(5,2) NOT NULL DEFAULT 0.00,
  `hl_total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `horas_lectivas_docente`
--
ALTER TABLE `horas_lectivas_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_horas_lectivas_docente` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `fk_hl_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `horas_lectivas_docente`
--
ALTER TABLE `horas_lectivas_docente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `horas_lectivas_docente`
--
ALTER TABLE `horas_lectivas_docente`
  ADD CONSTRAINT `fk_hl_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`),
  ADD CONSTRAINT `fk_hl_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:53:39
-----------------------------------------

--
-- Estructura de tabla para la tabla `horas_no_docentes_docente`
--

CREATE TABLE `horas_no_docentes_docente` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `horas` decimal(5,2) NOT NULL DEFAULT 0.00,
  `descripcion` text DEFAULT NULL,
  `total_horas_no_docentes` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `horas_no_docentes_docente`
--
ALTER TABLE `horas_no_docentes_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_horas_no_docentes_docente` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `fk_hnd_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `horas_no_docentes_docente`
--
ALTER TABLE `horas_no_docentes_docente`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `horas_no_docentes_docente`
--
ALTER TABLE `horas_no_docentes_docente`
  ADD CONSTRAINT `fk_hnd_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`),
  ADD CONSTRAINT `fk_hnd_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`);
COMMIT;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horas_no_lectivas_docente`
--

CREATE TABLE `horas_no_lectivas_docente` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `planificacion` decimal(5,2) NOT NULL DEFAULT 0.00,
  `jefatura_curso` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tutoria` decimal(5,2) NOT NULL DEFAULT 0.00,
  `perfeccionamiento_martes` decimal(5,2) NOT NULL DEFAULT 0.00,
  `academia_contrato` decimal(5,2) NOT NULL DEFAULT 0.00,
  `extra_programaticas` decimal(5,2) NOT NULL DEFAULT 0.00,
  `laboratorio` decimal(5,2) NOT NULL DEFAULT 0.00,
  `encargado_epc` decimal(5,2) NOT NULL DEFAULT 0.00,
  `turno_almuerzo` decimal(5,2) NOT NULL DEFAULT 0.00,
  `turno_patio` decimal(5,2) NOT NULL DEFAULT 0.00,
  `turno_entrada_salida` decimal(5,2) NOT NULL DEFAULT 0.00,
  `otras_horas` decimal(5,2) NOT NULL DEFAULT 0.00,
  `descripcion_otras` varchar(255) DEFAULT NULL,
  `total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `horas_no_lectivas_docente`

-- Índices para tablas volcadas
--

--
-- Indices de la tabla `horas_no_lectivas_docente`
--
ALTER TABLE `horas_no_lectivas_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_hnl` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `fk_hnl_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `horas_no_lectivas_docente`
--
ALTER TABLE `horas_no_lectivas_docente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `horas_no_lectivas_docente`
--
ALTER TABLE `horas_no_lectivas_docente`
  ADD CONSTRAINT `fk_hnl_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hnl_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:53:25
-- Versión del servidor: 10.6.19-MariaDB
-- Versión de PHP: 8.1.34

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horas_tecnico_pedagogicas_docente`
--

CREATE TABLE `horas_tecnico_pedagogicas_docente` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `coordinacion` decimal(5,2) NOT NULL DEFAULT 0.00,
  `jefe_departamento` decimal(5,2) NOT NULL DEFAULT 0.00,
  `encargado_utp` decimal(5,2) NOT NULL DEFAULT 0.00,
  `otras_horas` decimal(5,2) NOT NULL DEFAULT 0.00,
  `descripcion_otras` varchar(200) DEFAULT NULL,
  `total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--

-- Índices para tablas volcadas
--

--
-- Indices de la tabla `horas_tecnico_pedagogicas_docente`
--
ALTER TABLE `horas_tecnico_pedagogicas_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_horas_tecnico_pedagogicas_docente` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `fk_htp_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `horas_tecnico_pedagogicas_docente`
--
ALTER TABLE `horas_tecnico_pedagogicas_docente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `horas_tecnico_pedagogicas_docente`
--
ALTER TABLE `horas_tecnico_pedagogicas_docente`
  ADD CONSTRAINT `fk_htp_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`),
  ADD CONSTRAINT `fk_htp_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



-- phpMyAdmin SQL Dump
SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resumen_distribucion_docente`
--

CREATE TABLE `resumen_distribucion_docente` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL DEFAULT 1,
  `horas_contrato` decimal(6,2) NOT NULL DEFAULT 0.00,
  `horas_lectivas_total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `horas_no_docentes_total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `horas_tecnico_pedagogicas_total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `total_horas_distribuidas` decimal(6,2) NOT NULL DEFAULT 0.00,
  `diferencia_con_ht` decimal(6,2) NOT NULL DEFAULT 0.00,
  `jornada_cronologica` decimal(6,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `resumen_distribucion_docente`
--

-- Índices para tablas volcadas
--

--
-- Indices de la tabla `resumen_distribucion_docente`
--
ALTER TABLE `resumen_distribucion_docente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_resumen` (`id_funcionario`,`id_colegio`,`ano`),
  ADD UNIQUE KEY `uq_resumen_funcionario_colegio_ano` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `fk_resumen_colegio` (`id_colegio`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `resumen_distribucion_docente`
--
ALTER TABLE `resumen_distribucion_docente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `resumen_distribucion_docente`
--
ALTER TABLE `resumen_distribucion_docente`
  ADD CONSTRAINT `fk_resumen_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_resumen_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historico_contratos_funcionarios`
--

CREATE TABLE `historico_contratos_funcionarios` (
  `id_historico_contrato` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `id_contrato` int(11) NOT NULL,
  `id_ccosto` int(11) DEFAULT NULL,
  `id_cargo` int(11) DEFAULT NULL,
  `fec_ingreso` date DEFAULT NULL,
  `fec_firma_contrato` date DEFAULT NULL,
  `fec_inicio_contrato` date DEFAULT NULL,
  `sueldo` int(11) DEFAULT NULL,
  `causal_ter_contrato` int(10) DEFAULT NULL,
  `articulo_22` varchar(255) DEFAULT NULL,
  `bh_planta` varchar(255) DEFAULT NULL,
  `id_contrato_tipo` int(11) DEFAULT NULL,
  `fec_fin_contrato` date DEFAULT NULL,
  `id_contrato_formato` int(11) DEFAULT NULL,
  `id_contrato_reemplazo` int(11) DEFAULT NULL,
  `reemplazo` tinyint(1) DEFAULT 0,
  `contrato_created_at` datetime DEFAULT NULL,
  `contrato_updated_at` datetime DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `historico_contratos_funcionarios`
--
ALTER TABLE `historico_contratos_funcionarios`
  ADD PRIMARY KEY (`id_historico_contrato`),
  ADD UNIQUE KEY `uk_hist_contrato_periodo` (`id_funcionario`,`id_colegio`,`id_contrato`,`ano`,`mes`),
  ADD KEY `idx_funcionario_periodo` (`id_funcionario`,`ano`,`mes`),
  ADD KEY `idx_colegio_periodo` (`id_colegio`,`ano`,`mes`),
  ADD KEY `idx_contrato` (`id_contrato`),
  ADD KEY `idx_ccosto` (`id_ccosto`),
  ADD KEY `idx_cargo` (`id_cargo`),
  ADD KEY `idx_tipo_contrato` (`id_contrato_tipo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `historico_contratos_funcionarios`
--
ALTER TABLE `historico_contratos_funcionarios`
  MODIFY `id_historico_contrato` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;




-- Estructura de tabla para la tabla `historico_datos_funcionarios`
--

CREATE TABLE `historico_datos_funcionarios` (
  `id_historico` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `mes` tinyint(4) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `id_ccosto` int(11) NOT NULL,
  `cd_horas_total` decimal(5,2) DEFAULT 0.00,
  `cd_prof_jefe` tinyint(1) DEFAULT 0,
  `cd_jefe_departamento` tinyint(1) DEFAULT 0,
  `cd_coordinador` tinyint(1) DEFAULT 0,
  `cd_id_tipo_coordinador` int(11) DEFAULT NULL,
  `cd_id_nivel_educativo` int(11) DEFAULT NULL,
  `cd_asignatura_1` int(11) DEFAULT NULL,
  `cd_asignatura_2` int(11) DEFAULT NULL,
  `cd_asignatura_3` int(11) DEFAULT NULL,
  `cd_electivo_depto` int(11) DEFAULT NULL,
  `cd_created_at` datetime DEFAULT NULL,
  `cd_updated_at` datetime DEFAULT NULL,
  `hld_hl_asig1` decimal(5,2) DEFAULT 0.00,
  `hld_hl_asig2` decimal(5,2) DEFAULT 0.00,
  `hld_hl_asig3` decimal(5,2) DEFAULT 0.00,
  `hld_hl_electiva` decimal(5,2) DEFAULT 0.00,
  `hld_hl_acomp_coach` decimal(5,2) DEFAULT 0.00,
  `hld_hl_form_asamblea` decimal(5,2) DEFAULT 0.00,
  `hld_hl_turno_lectura` decimal(5,2) DEFAULT 0.00,
  `hld_hl_total` decimal(6,2) DEFAULT 0.00,
  `hld_created_at` datetime DEFAULT NULL,
  `hld_updated_at` datetime DEFAULT NULL,
  `hnld_planificacion` decimal(5,2) DEFAULT 0.00,
  `hnld_jefatura_curso` decimal(5,2) DEFAULT 0.00,
  `hnld_tutoria` decimal(5,2) DEFAULT 0.00,
  `hnld_perfeccionamiento_martes` decimal(5,2) DEFAULT 0.00,
  `hnld_academia_contrato` decimal(5,2) DEFAULT 0.00,
  `hnld_extra_programaticas` decimal(5,2) DEFAULT 0.00,
  `hnld_laboratorio` decimal(5,2) DEFAULT 0.00,
  `hnld_encargado_epc` decimal(5,2) DEFAULT 0.00,
  `hnld_turno_almuerzo` decimal(5,2) DEFAULT 0.00,
  `hnld_turno_patio` decimal(5,2) DEFAULT 0.00,
  `hnld_turno_entrada_salida` decimal(5,2) DEFAULT 0.00,
  `hnld_otras_horas` decimal(5,2) DEFAULT 0.00,
  `hnld_descripcion_otras` varchar(255) DEFAULT NULL,
  `hnld_total` decimal(6,2) DEFAULT 0.00,
  `hnld_created_at` datetime DEFAULT NULL,
  `hnld_updated_at` datetime DEFAULT NULL,
  `htpd_coordinacion` decimal(5,2) DEFAULT 0.00,
  `htpd_jefe_departamento` decimal(5,2) DEFAULT 0.00,
  `htpd_encargado_utp` decimal(5,2) DEFAULT 0.00,
  `htpd_otras_horas` decimal(5,2) DEFAULT 0.00,
  `htpd_descripcion_otras` varchar(200) DEFAULT NULL,
  `htpd_total` decimal(6,2) DEFAULT 0.00,
  `htpd_created_at` datetime DEFAULT NULL,
  `htpd_updated_at` datetime DEFAULT NULL,
  `hndd_horas` decimal(6,2) DEFAULT 0.00,
  `hndd_descripcion` text DEFAULT NULL,
  `hndd_total_horas_no_docentes` decimal(6,2) DEFAULT 0.00,
  `hndd_created_at` datetime DEFAULT NULL,
  `hndd_updated_at` datetime DEFAULT NULL,
  `tleh_hl_cronologica` decimal(6,2) DEFAULT 0.00,
  `tleh_htp_cronologica` decimal(6,2) DEFAULT 0.00,
  `tleh_otras_no_doc_cronologica` decimal(6,2) DEFAULT 0.00,
  `tleh_hnl_cronologica` decimal(6,2) DEFAULT 0.00,
  `tleh_hl_ht_pct` decimal(6,2) DEFAULT 0.00,
  `tleh_hnl_ht_pct` decimal(6,2) DEFAULT 0.00,
  `tleh_created_at` datetime DEFAULT NULL,
  `tleh_updated_at` datetime DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `historico_datos_funcionarios`
--
ALTER TABLE `historico_datos_funcionarios`
  ADD PRIMARY KEY (`id_historico`),
  ADD UNIQUE KEY `uk_hist_funcionario_periodo_ccosto` (`id_funcionario`,`id_colegio`,`id_ccosto`,`ano`,`mes`),
  ADD KEY `idx_colegio_periodo` (`id_colegio`,`ano`,`mes`),
  ADD KEY `idx_funcionario_periodo` (`id_funcionario`,`ano`,`mes`),
  ADD KEY `idx_ccosto` (`id_ccosto`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `historico_datos_funcionarios`
--
ALTER TABLE `historico_datos_funcionarios`
  MODIFY `id_historico` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
