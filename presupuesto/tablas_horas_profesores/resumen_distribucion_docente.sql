-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:53:50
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

INSERT INTO `resumen_distribucion_docente` (`id`, `id_funcionario`, `id_colegio`, `ano`, `mes`, `horas_contrato`, `horas_lectivas_total`, `horas_no_docentes_total`, `horas_tecnico_pedagogicas_total`, `total_horas_distribuidas`, `diferencia_con_ht`, `jornada_cronologica`, `created_at`, `updated_at`) VALUES
(7, 1929, 11, 2026, 1, 40.00, 0.00, 0.00, 0.00, 0.00, 31.00, 3.00, '2026-03-31 13:04:38', '2026-04-17 18:54:43'),
(8, 3371, 8, 2026, 1, 50.00, 6.00, 0.00, 0.00, 17.50, 32.50, 0.00, '2026-04-17 19:19:39', '2026-04-22 13:26:18'),
(17, 1064, 9, 2026, 1, 41.25, 10.00, 0.00, 0.00, 17.25, 24.00, 33.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(18, 3058, 9, 2026, 1, 49.75, 14.00, 0.00, 0.00, 30.75, 19.00, 35.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(19, 2035, 9, 2026, 1, 11.00, 0.00, 0.00, 0.00, 13.25, -2.25, 17.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(20, 3144, 9, 2026, 1, 28.38, 16.75, 0.00, 0.00, 27.38, 1.00, 17.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(21, 2712, 9, 2026, 1, 40.75, 20.00, 0.00, 0.00, 39.75, 1.00, 29.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(22, 1391, 9, 2026, 1, 46.25, 18.00, 0.00, 6.00, 42.25, 4.00, 33.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(23, 3311, 9, 2026, 1, 3.00, 2.00, 0.00, 0.00, 5.25, -2.25, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(24, 2958, 9, 2026, 1, 47.25, 16.00, 0.00, 6.00, 32.25, 15.00, 33.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10');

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
