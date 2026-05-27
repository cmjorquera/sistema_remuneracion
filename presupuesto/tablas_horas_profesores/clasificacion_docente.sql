-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:51:11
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

INSERT INTO `clasificacion_docente` (`id`, `id_funcionario`, `id_colegio`, `ano`, `mes`, `horas_total`, `prof_jefe`, `jefe_departamento`, `coordinador`, `id_tipo_coordinador`, `id_nivel_educativo`, `asignatura_1`, `asignatura_2`, `asignatura_3`, `electivo_depto`, `created_at`, `updated_at`) VALUES
(8, 1929, 11, 2026, 1, 40.00, 0, 0, 1, 1, 3, 1, NULL, NULL, NULL, '2026-04-17 18:54:43', '2026-04-17 18:54:43'),
(9, 3371, 8, 2026, 1, 50.00, 1, 0, 0, NULL, NULL, 5, NULL, NULL, NULL, '2026-04-17 19:19:39', '2026-04-17 19:20:10'),
(18, 1064, 9, 2026, 1, 41.25, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(19, 3058, 9, 2026, 1, 49.75, 1, 0, 0, NULL, NULL, 13, NULL, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(20, 2035, 9, 2026, 1, 11.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(21, 3144, 9, 2026, 1, 28.38, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(22, 2712, 9, 2026, 1, 40.75, 1, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(23, 1391, 9, 2026, 1, 46.25, 0, 1, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(24, 3311, 9, 2026, 1, 3.00, 0, 0, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(25, 2958, 9, 2026, 1, 47.25, 0, 1, 0, NULL, NULL, 5, 13, NULL, NULL, '2026-04-20 18:54:03', '2026-04-20 18:54:03');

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
