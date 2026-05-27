-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:53:25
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
-- Volcado de datos para la tabla `horas_tecnico_pedagogicas_docente`
--

INSERT INTO `horas_tecnico_pedagogicas_docente` (`id`, `id_funcionario`, `id_colegio`, `ano`, `mes`, `coordinacion`, `jefe_departamento`, `encargado_utp`, `otras_horas`, `descripcion_otras`, `total`, `created_at`, `updated_at`) VALUES
(8, 1929, 11, 2026, 1, 0.00, 0.00, 0.00, 0.00, '30', 0.00, '2026-04-17 18:54:43', '2026-04-17 18:54:43'),
(9, 3371, 8, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-17 19:19:39', '2026-04-17 19:20:13'),
(18, 1064, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(19, 3058, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(20, 2035, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(21, 3144, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(22, 2712, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(23, 1391, 9, 2026, 1, 6.00, 0.00, 0.00, 0.00, NULL, 6.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(24, 3311, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, NULL, 0.00, '2026-04-20 18:54:03', '2026-04-20 18:54:03'),
(25, 2958, 9, 2026, 1, 6.00, 0.00, 0.00, 0.00, NULL, 6.00, '2026-04-20 18:54:03', '2026-04-20 18:54:10');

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
