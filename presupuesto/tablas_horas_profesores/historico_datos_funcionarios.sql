-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 29-04-2026 a las 19:02:41
-- Versión del servidor: 10.6.19-MariaDB
-- Versión de PHP: 8.1.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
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
-- Volcado de datos para la tabla `historico_datos_funcionarios`
--

INSERT INTO `historico_datos_funcionarios` (`id_historico`, `ano`, `mes`, `id_funcionario`, `id_colegio`, `id_ccosto`, `cd_horas_total`, `cd_prof_jefe`, `cd_jefe_departamento`, `cd_coordinador`, `cd_id_tipo_coordinador`, `cd_id_nivel_educativo`, `cd_asignatura_1`, `cd_asignatura_2`, `cd_asignatura_3`, `cd_electivo_depto`, `cd_created_at`, `cd_updated_at`, `hld_hl_asig1`, `hld_hl_asig2`, `hld_hl_asig3`, `hld_hl_electiva`, `hld_hl_acomp_coach`, `hld_hl_form_asamblea`, `hld_hl_turno_lectura`, `hld_hl_total`, `hld_created_at`, `hld_updated_at`, `hnld_planificacion`, `hnld_jefatura_curso`, `hnld_tutoria`, `hnld_perfeccionamiento_martes`, `hnld_academia_contrato`, `hnld_extra_programaticas`, `hnld_laboratorio`, `hnld_encargado_epc`, `hnld_turno_almuerzo`, `hnld_turno_patio`, `hnld_turno_entrada_salida`, `hnld_otras_horas`, `hnld_descripcion_otras`, `hnld_total`, `hnld_created_at`, `hnld_updated_at`, `htpd_coordinacion`, `htpd_jefe_departamento`, `htpd_encargado_utp`, `htpd_otras_horas`, `htpd_descripcion_otras`, `htpd_total`, `htpd_created_at`, `htpd_updated_at`, `hndd_horas`, `hndd_descripcion`, `hndd_total_horas_no_docentes`, `hndd_created_at`, `hndd_updated_at`, `tleh_hl_cronologica`, `tleh_htp_cronologica`, `tleh_otras_no_doc_cronologica`, `tleh_hnl_cronologica`, `tleh_hl_ht_pct`, `tleh_hnl_ht_pct`, `tleh_created_at`, `tleh_updated_at`, `observacion`, `created_at`, `updated_at`) VALUES
(55, 2026, 1, 1064, 15, 0, 39.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 18:58:50'),
(56, 2026, 2, 1064, 15, 0, 40.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(57, 2026, 3, 1064, 15, 0, 41.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(58, 2026, 4, 1064, 15, 0, 42.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(59, 2026, 5, 1064, 15, 0, 41.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(60, 2026, 1, 3058, 15, 0, 47.75, 0, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(61, 2026, 2, 3058, 15, 0, 48.75, 0, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(62, 2026, 3, 3058, 15, 0, 49.75, 0, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(63, 2026, 4, 3058, 15, 0, 50.75, 0, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(64, 2026, 5, 3058, 15, 0, 49.75, 0, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(65, 2026, 1, 3144, 15, 0, 26.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(66, 2026, 2, 3144, 15, 0, 27.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(67, 2026, 3, 3144, 15, 0, 28.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(68, 2026, 4, 3144, 15, 0, 29.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(69, 2026, 5, 3144, 15, 0, 28.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(70, 2026, 1, 2712, 15, 0, 38.75, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(71, 2026, 2, 2712, 15, 0, 39.75, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(72, 2026, 3, 2712, 15, 0, 40.75, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(73, 2026, 4, 2712, 15, 0, 41.75, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(74, 2026, 5, 2712, 15, 0, 40.75, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(75, 2026, 1, 1391, 15, 0, 44.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(76, 2026, 2, 1391, 15, 0, 45.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(77, 2026, 3, 1391, 15, 0, 46.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(78, 2026, 4, 1391, 15, 0, 47.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(79, 2026, 5, 1391, 15, 0, 46.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(80, 2026, 1, 3311, 15, 0, 1.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(81, 2026, 2, 3311, 15, 0, 2.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(82, 2026, 3, 3311, 15, 0, 3.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(83, 2026, 4, 3311, 15, 0, 4.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(84, 2026, 5, 3311, 15, 0, 3.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(85, 2026, 1, 2958, 15, 0, 45.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Enero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(86, 2026, 2, 2958, 15, 0, 46.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Febrero 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(87, 2026, 3, 2958, 15, 0, 47.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Marzo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(88, 2026, 4, 2958, 15, 0, 48.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Abril 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47'),
(89, 2026, 5, 2958, 15, 0, 47.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-29 16:09:06', '2026-04-29 16:09:06', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, NULL, NULL, 0.00, NULL, 0.00, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 'Snapshot prueba mes Mayo 2026', '2026-04-29 16:19:47', '2026-04-29 16:19:47');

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
  MODIFY `id_historico` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=118;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
