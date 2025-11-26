-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 17-11-2025 a las 14:55:43
-- Versión del servidor: 10.4.28-MariaDB
-- Versión de PHP: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `curs_certificados`
--
CREATE DATABASE IF NOT EXISTS `curs_certificados` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `curs_certificados`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carreras`
--

DROP TABLE IF EXISTS `carreras`;
CREATE TABLE IF NOT EXISTS `carreras` (
  `id_carrera` int(11) NOT NULL AUTO_INCREMENT,
  `id_facultad` int(11) DEFAULT NULL,
  `nombre_carrera` varchar(150) NOT NULL,
  `estado` enum('activa','inactiva') NOT NULL DEFAULT 'activa',
  PRIMARY KEY (`id_carrera`),
  UNIQUE KEY `uk_carrera_nombre` (`nombre_carrera`),
  KEY `fk_carr_fac` (`id_facultad`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carreras`
--

INSERT INTO `carreras` (`id_carrera`, `id_facultad`, `nombre_carrera`, `estado`) VALUES
(1, 1, 'Tecnicatura en Programación', 'activa'),
(2, 1, 'Tecnicatura en Electrónica', 'activa'),
(3, 2, 'Licenciatura en Administración', 'activa'),
(4, 3, 'Ingeniería en Sistemas', 'activa'),
(5, 4, 'Ingeniería Industrial', 'activa'),
(6, NULL, 'Nueva Carrera', 'activa');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `certificados`
--

DROP TABLE IF EXISTS `certificados`;
CREATE TABLE IF NOT EXISTS `certificados` (
  `id_certificado` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_certificado` varchar(150) NOT NULL,
  `plantilla_pdf` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id_certificado`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `certificados`
--

INSERT INTO `certificados` (`id_certificado`, `nombre_certificado`, `plantilla_pdf`, `estado`, `fecha_creacion`, `actualizado_en`) VALUES
(9, 'PDF Test', 'pdf-test_2025-11-05_09-01_2025-11-17_09-33.pdf', 'activo', '2025-11-17 12:33:33', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultades`
--

DROP TABLE IF EXISTS `facultades`;
CREATE TABLE IF NOT EXISTS `facultades` (
  `id_facultad` int(11) NOT NULL AUTO_INCREMENT,
  `id_universidad` int(11) NOT NULL,
  `nombre_facultad` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id_facultad`),
  KEY `fk_fac_uni` (`id_universidad`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facultades`
--

INSERT INTO `facultades` (`id_facultad`, `id_universidad`, `nombre_facultad`, `estado`) VALUES
(1, 1, 'Facultad de Ciencias Exactas y Tecnología', 'activo'),
(2, 1, 'Facultad de Ciencias Sociales', 'activo'),
(3, 2, 'Facultad de Ingeniería', 'activo'),
(4, 3, 'Facultad Regional Buenos Aires', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materias`
--

DROP TABLE IF EXISTS `materias`;
CREATE TABLE IF NOT EXISTS `materias` (
  `id_materia` int(11) NOT NULL AUTO_INCREMENT,
  `id_carrera` int(11) NOT NULL,
  `nombre_materia` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id_materia`),
  KEY `fk_mat_car` (`id_carrera`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `materias`
--

INSERT INTO `materias` (`id_materia`, `id_carrera`, `nombre_materia`, `estado`) VALUES
(1, 1, 'Programación I', 'activo'),
(2, 1, 'Base de Datos', 'activo'),
(3, 1, 'Arquitectura de Computadoras', 'activo'),
(4, 2, 'Electrónica Digital', 'activo'),
(5, 3, 'Economía General', 'activo'),
(6, 3, 'Contabilidad I', 'activo'),
(7, 4, 'Análisis Matemático', 'activo'),
(9, 5, 'Gestión de la Producción', 'activo'),
(10, 5, 'Mecánica Aplicada', 'activo'),
(12, 6, 'Nueva Materia I', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `mensaje` text NOT NULL,
  `link_interno` varchar(255) DEFAULT NULL,
  `leido` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notificacion`),
  KEY `id_usuario` (`id_usuario`,`leido`,`fecha_envio`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notificaciones`
--

INSERT INTO `notificaciones` (`id_notificacion`, `id_usuario`, `titulo`, `mensaje`, `link_interno`, `leido`, `fecha_envio`) VALUES
(5, 12, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'PDF Test\' fue aceptado el 17/11/2025.', 'mis_solicitudes.php', 1, '2025-11-17 09:58:55'),
(6, 12, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'mis_solicitudes.php', 1, '2025-11-17 09:58:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes`
--

DROP TABLE IF EXISTS `solicitudes`;
CREATE TABLE IF NOT EXISTS `solicitudes` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `id_materia` int(11) DEFAULT NULL,
  `id_certificado` int(11) NOT NULL,
  `legajo` varchar(30) NOT NULL,
  `materia` varchar(150) NOT NULL,
  `facultad` varchar(150) DEFAULT NULL,
  `universidad` varchar(150) DEFAULT NULL,
  `fecha_certificado` date NOT NULL,
  `fecha_solicitud` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','aceptado','rechazado') NOT NULL DEFAULT 'pendiente',
  `archivado` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_respuesta` datetime DEFAULT NULL,
  `comentario_admin` text DEFAULT NULL,
  `ruta_pdf_generado` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  KEY `fk_sol_carrera` (`id_carrera`),
  KEY `estado` (`estado`),
  KEY `fecha_solicitud` (`fecha_solicitud`),
  KEY `id_usuario` (`id_usuario`,`estado`),
  KEY `fk_sol_certificado` (`id_certificado`),
  KEY `fk_solicitudes_materia` (`id_materia`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes`
--

INSERT INTO `solicitudes` (`id_solicitud`, `id_usuario`, `id_carrera`, `id_materia`, `id_certificado`, `legajo`, `materia`, `facultad`, `universidad`, `fecha_certificado`, `fecha_solicitud`, `estado`, `archivado`, `fecha_respuesta`, `comentario_admin`, `ruta_pdf_generado`) VALUES
(1, 12, 4, 7, 9, '', '', NULL, NULL, '2024-02-01', '2025-11-17 09:47:53', 'aceptado', 0, '2025-11-17 09:58:55', '', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_certificados`
--

DROP TABLE IF EXISTS `tipos_certificados`;
CREATE TABLE IF NOT EXISTS `tipos_certificados` (
  `id_certificado` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_certificado` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `plantilla_pdf` varchar(255) NOT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_certificado`),
  UNIQUE KEY `uk_certificado_nombre` (`nombre_certificado`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_certificados`
--

INSERT INTO `tipos_certificados` (`id_certificado`, `nombre_certificado`, `descripcion`, `plantilla_pdf`, `estado`) VALUES
(1, 'Constancia de Alumno Regular', 'Certifica condición de alumno regular.', 'resources/pdf/constancia_regular.pdf', 'activo'),
(2, 'Constancia de Cursada de Materia', 'Certifica cursada de una materia específica.', 'resources/pdf/constancia_cursada.pdf', 'activo'),
(3, 'Constancia de Examen Aprobado', 'Certifica examen aprobado de una materia.', 'resources/pdf/examen_aprobado.pdf', 'activo'),
(4, 'Certificado de Finalización de Materia', 'Certifica finalización de una materia completa.', 'resources/pdf/finalizacion.pdf', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `universidades`
--

DROP TABLE IF EXISTS `universidades`;
CREATE TABLE IF NOT EXISTS `universidades` (
  `id_universidad` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_universidad` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id_universidad`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `universidades`
--

INSERT INTO `universidades` (`id_universidad`, `nombre_universidad`, `estado`) VALUES
(1, 'Universidad Nacional de Saladillo', 'activo'),
(2, 'Universidad Nacional de La Plata', 'activo'),
(3, 'Universidad Tecnológica Nacional', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `dni` varchar(15) DEFAULT NULL,
  `legajo` varchar(30) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','estudiante') NOT NULL DEFAULT 'estudiante',
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `rol` (`rol`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellido`, `dni`, `legajo`, `email`, `password`, `rol`, `status`, `fecha_registro`, `actualizado_en`) VALUES
(6, 'Administrador', 'CURS', '00000000', 'ADMIN001', 'admin@curs.local', '$2y$10$KJk1cDCZs3qZCsgq0s/paucvIonPNCc6cwbh5km.gu4XWsu3gqTf6', 'admin', 1, '2025-10-29 09:48:21', '2025-10-29 09:53:02'),
(12, 'Valentino', 'Olasagaste', '47948854', 'OLA123', 'cosamia2007@gmail.com', '$2y$10$Q.P2nZM8Ts8tnryVrVntnu43Kl66n/6I6PXVAB580ZouY5VdIbVNO', 'estudiante', 1, '2025-11-05 10:00:15', '2025-11-05 10:01:06'),
(13, 'José', 'Méndez', '48948821', 'PAS123', 'cosamia200@gmail.com', '$2y$10$8F8aBZNORtgcFuH1rRYAHeynDiARLEsRM.U4f1Y2DylbrycKihBMG', 'estudiante', 0, '2025-11-17 10:52:02', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_carrera`
--

DROP TABLE IF EXISTS `usuario_carrera`;
CREATE TABLE IF NOT EXISTS `usuario_carrera` (
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  PRIMARY KEY (`id_usuario`,`id_carrera`),
  KEY `fk_uc_carr` (`id_carrera`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_carreras`
--

DROP TABLE IF EXISTS `usuario_carreras`;
CREATE TABLE IF NOT EXISTS `usuario_carreras` (
  `id_uc` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_uc`),
  UNIQUE KEY `uk_usuario_carrera` (`id_usuario`,`id_carrera`),
  KEY `fk_uc_carrera` (`id_carrera`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_carreras`
--

INSERT INTO `usuario_carreras` (`id_uc`, `id_usuario`, `id_carrera`, `creado_en`) VALUES
(9, 13, 4, '2025-11-17 10:52:02'),
(10, 13, 1, '2025-11-17 10:52:02');

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `carreras`
--
ALTER TABLE `carreras`
  ADD CONSTRAINT `fk_carr_fac` FOREIGN KEY (`id_facultad`) REFERENCES `facultades` (`id_facultad`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `facultades`
--
ALTER TABLE `facultades`
  ADD CONSTRAINT `fk_fac_uni` FOREIGN KEY (`id_universidad`) REFERENCES `universidades` (`id_universidad`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `materias`
--
ALTER TABLE `materias`
  ADD CONSTRAINT `fk_mat_car` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `fk_notif_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD CONSTRAINT `fk_sol_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sol_certificado` FOREIGN KEY (`id_certificado`) REFERENCES `certificados` (`id_certificado`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sol_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_solicitudes_materia` FOREIGN KEY (`id_materia`) REFERENCES `materias` (`id_materia`) ON DELETE SET NULL;

--
-- Filtros para la tabla `usuario_carrera`
--
ALTER TABLE `usuario_carrera`
  ADD CONSTRAINT `fk_uc_carr` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_uc_user` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_carreras`
--
ALTER TABLE `usuario_carreras`
  ADD CONSTRAINT `fk_uc_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_uc_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
