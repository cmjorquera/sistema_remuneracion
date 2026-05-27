-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 13:14:06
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
