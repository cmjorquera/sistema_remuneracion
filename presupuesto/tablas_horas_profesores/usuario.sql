-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 04-05-2026 a las 18:35:19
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
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `clave` varchar(6) DEFAULT NULL,
  `estado` varchar(20) DEFAULT 'activo',
  `token_reinicio` varchar(100) DEFAULT NULL,
  `fecha_ini` date NOT NULL DEFAULT '0000-00-00',
  `hora_ini` time NOT NULL DEFAULT '00:00:00',
  `nombre` varchar(50) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `id_comuna` int(11) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `id_colegio` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `fecha_fin` date NOT NULL,
  `hora_fin` time NOT NULL,
  `id_usuario_tipo` int(11) NOT NULL,
  `error` int(11) NOT NULL DEFAULT 0,
  `identificador` varchar(30) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `intentos_fallidos` int(11) DEFAULT 0,
  `ultima_ip_login` varchar(45) DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `num_recuperar` int(11) NOT NULL DEFAULT 0,
  `multicolegio` varchar(2) NOT NULL DEFAULT 'no'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `usuario`, `clave`, `estado`, `token_reinicio`, `fecha_ini`, `hora_ini`, `nombre`, `fecha_nacimiento`, `id_comuna`, `telefono`, `email`, `id_colegio`, `id_funcionario`, `fecha_fin`, `hora_fin`, `id_usuario_tipo`, `error`, `identificador`, `foto`, `intentos_fallidos`, `ultima_ip_login`, `ultimo_login`, `num_recuperar`, `multicolegio`) VALUES
(1, 'rolivaz@vtr.net', '112233', 'activo', NULL, '2025-11-10', '17:13:19', 'Ramon Oliva Z.', NULL, NULL, NULL, NULL, 1, 1, '2025-11-10', '17:43:19', 1, 0, 'wB8fnVV3175Ilrm2Zoji9dnL23R44z', NULL, 0, NULL, NULL, 0, 'no'),
(2, 'fvalenzuela@seduc.cl', '112233', 'activo', NULL, '2025-10-24', '13:51:45', 'Francisco Valenzuela', NULL, NULL, NULL, NULL, 9, 1, '2025-10-24', '14:21:45', 1, 0, '', NULL, 0, NULL, NULL, 0, 'no'),
(3, 'mgutierrez@seduc.cl', '112233', 'activo', NULL, '2026-04-27', '09:23:57', 'Manuel Gutierrez', NULL, NULL, NULL, NULL, 9, 1, '2026-04-27', '09:53:57', 1, 0, '', NULL, 0, NULL, NULL, 0, 'no'),
(4, 'cjorquera@seduc.cl', '112233', 'activo', NULL, '2026-05-04', '17:50:40', 'Cristian Jorquera', NULL, NULL, NULL, NULL, 15, 1, '2026-05-04', '18:20:40', 1, 0, '04uiU4519GWhFkh2koQC43In8Rut0T', NULL, 0, NULL, NULL, 0, 'no'),
(5, 'arojas@seduc.cl', '112233', 'activo', NULL, '2026-04-20', '10:10:50', 'Alejandro Rojas', NULL, NULL, NULL, NULL, 9, 1, '2026-04-20', '10:40:50', 1, 0, '', NULL, 0, NULL, NULL, 0, 'no'),
(6, 'cm.jorquerag@gmail.com', '112233', 'activo', NULL, '2026-04-16', '15:57:09', 'Cristian M. Jorquera', NULL, NULL, NULL, NULL, 9, 1, '2026-04-16', '16:27:09', 1, 0, '8scQusu2RWQQZNDCp9E7TfS4ts3ror', NULL, 0, NULL, NULL, 3, 'no'),
(7, 'administracion@colegiolosandes.cl', '123456', 'activo', NULL, '2026-05-04', '15:34:52', 'Carmen Gloria Riveros', NULL, NULL, NULL, NULL, 9, 1, '2026-05-04', '16:04:52', 3, 0, '', NULL, 0, NULL, NULL, 0, 'no');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD KEY `id_colegio` (`id_colegio`),
  ADD KEY `id_funcionario` (`id_funcionario`),
  ADD KEY `identificador` (`identificador`),
  ADD KEY `fk_usuario_comuna` (`id_comuna`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
