-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 11:15:37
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
--

INSERT INTO `horas_no_lectivas_docente` (`id`, `id_funcionario`, `id_colegio`, `ano`, `mes`, `planificacion`, `jefatura_curso`, `tutoria`, `perfeccionamiento_martes`, `academia_contrato`, `extra_programaticas`, `laboratorio`, `encargado_epc`, `turno_almuerzo`, `turno_patio`, `turno_entrada_salida`, `otras_horas`, `descripcion_otras`, `total`, `created_at`, `updated_at`) VALUES
(9, 1929, 11, 2026, 1, 0.00, 0.00, 0.00, 2.00, 0.00, 0.00, 0.00, 0.00, 1.00, 1.00, 0.00, 0.00, NULL, 0.00, '2026-04-17 18:54:43', '2026-04-17 18:54:43'),
(10, 3371, 8, 2026, 1, 2.00, 4.00, 4.00, 1.50, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 11.50, '2026-04-17 19:19:39', '2026-04-17 19:20:13'),
(19, 1064, 9, 2026, 1, 5.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 7.25, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(20, 3058, 9, 2026, 1, 6.50, 4.00, 4.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 16.75, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(21, 2035, 9, 2026, 1, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 11.00, 'CONECTA', 13.25, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(22, 3144, 9, 2026, 1, 8.38, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 10.63, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(23, 2712, 9, 2026, 1, 9.50, 4.00, 4.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 19.75, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(24, 1391, 9, 2026, 1, 9.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2.00, 0.00, 0.00, 5.00, 'CONECTA', 18.25, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(25, 3311, 9, 2026, 1, 1.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 3.25, '2026-04-20 18:54:03', '2026-04-20 18:54:10'),
(26, 2958, 9, 2026, 1, 8.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, 10.25, '2026-04-20 18:54:03', '2026-04-20 18:54:10');

--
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
