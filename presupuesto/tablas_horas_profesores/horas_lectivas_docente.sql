-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 11:17:44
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
-- Volcado de datos para la tabla `horas_lectivas_docente`
--

INSERT INTO `horas_lectivas_docente` (`id`, `id_funcionario`, `id_colegio`, `ano`, `mes`, `hl_asig1`, `hl_asig2`, `hl_asig3`, `hl_electiva`, `hl_acomp_coach`, `hl_form_asamblea`, `hl_turno_lectura`, `hl_total`, `created_at`, `updated_at`) VALUES
(10, 1929, 11, 2026, 1, 4.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-04-17 18:54:43', '2026-04-17 18:54:43'),
(11, 3371, 8, 2026, 1, 5.00, 0.00, 0.00, 0.00, 0.00, 1.00, 1.50, 6.00, '2026-04-17 19:19:39', '2026-04-22 13:26:18'),
(20, 1064, 9, 2026, 1, 4.00, 6.00, 0.00, 0.00, 0.00, 0.00, 2.25, 10.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(21, 3058, 9, 2026, 1, 12.00, 0.00, 0.00, 0.00, 1.00, 1.00, 2.25, 14.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(22, 2035, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2.25, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(23, 3144, 9, 2026, 1, 14.75, 2.00, 0.00, 0.00, 0.00, 0.00, 2.25, 16.75, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(24, 2712, 9, 2026, 1, 12.00, 6.00, 0.00, 0.00, 1.00, 1.00, 2.25, 20.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(25, 1391, 9, 2026, 1, 18.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2.25, 18.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(26, 3311, 9, 2026, 1, 2.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2.25, 2.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(27, 2958, 9, 2026, 1, 10.00, 6.00, 0.00, 0.00, 0.00, 0.00, 2.25, 16.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10');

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
