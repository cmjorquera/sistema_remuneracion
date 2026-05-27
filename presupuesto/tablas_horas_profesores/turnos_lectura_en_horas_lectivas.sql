-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 22-04-2026 a las 10:57:05
-- Versión del servidor: 10.6.19-MariaDB


--
-- Base de datos: `personasseduc_personal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `turnos_lectura_en_horas_lectivas`
--

CREATE TABLE `turnos_lectura_en_horas_lectivas` (
  `id` int(11) NOT NULL,
  `id_funcionario` int(11) NOT NULL,
  `id_colegio` int(11) NOT NULL,
  `ano` int(11) NOT NULL,
  `hl_cronologica` decimal(6,2) NOT NULL DEFAULT 0.00,
  `htp_cronologica` decimal(6,2) NOT NULL DEFAULT 0.00,
  `otras_no_doc_cronologica` decimal(6,2) NOT NULL DEFAULT 0.00,
  `hnl_cronologica` decimal(6,2) NOT NULL DEFAULT 0.00,
  `hl_ht_pct` decimal(6,2) NOT NULL DEFAULT 0.00,
  `hnl_ht_pct` decimal(6,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `turnos_lectura_en_horas_lectivas`
--
ALTER TABLE `turnos_lectura_en_horas_lectivas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_turnos_lectura_horas_lectivas` (`id_funcionario`,`id_colegio`,`ano`),
  ADD KEY `idx_turnos_lectura_colegio_ano` (`id_colegio`,`ano`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `turnos_lectura_en_horas_lectivas`
--
ALTER TABLE `turnos_lectura_en_horas_lectivas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=459;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `turnos_lectura_en_horas_lectivas`
--
ALTER TABLE `turnos_lectura_en_horas_lectivas`
  ADD CONSTRAINT `fk_turnos_colegio` FOREIGN KEY (`id_colegio`) REFERENCES `colegio` (`id_colegio`),
  ADD CONSTRAINT `fk_turnos_funcionario` FOREIGN KEY (`id_funcionario`) REFERENCES `funcionario` (`id_funcionario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
