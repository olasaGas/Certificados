-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 22-11-2025 a las 10:22:14
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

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
CREATE TABLE `carreras` (
  `id_carrera` int(11) NOT NULL,
  `id_facultad` int(11) DEFAULT NULL,
  `nombre_carrera` varchar(150) NOT NULL,
  `estado` enum('activa','inactiva') NOT NULL DEFAULT 'activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carreras`
--

INSERT INTO `carreras` (`id_carrera`, `id_facultad`, `nombre_carrera`, `estado`) VALUES
(8, 13, 'Analista en Tecnologías de la Información y la Comunicación', 'activa'),
(9, 13, 'Licenciatura en Sistemas', 'activa'),
(10, 14, 'Licenciatura en Administración', 'activa'),
(11, 14, 'Contador Público', 'activa'),
(12, 15, 'Abogacía', 'activa'),
(13, 16, 'Ingeniería en Sistemas', 'activa'),
(14, 16, 'Ingeniería Industrial', 'activa'),
(15, 17, 'Licenciatura en Economía', 'activa'),
(16, 18, 'Ingeniería Electrónica', 'activa');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `certificados`
--

DROP TABLE IF EXISTS `certificados`;
CREATE TABLE `certificados` (
  `id_certificado` int(11) NOT NULL,
  `nombre_certificado` varchar(150) NOT NULL,
  `plantilla_pdf` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `certificados`
--

INSERT INTO `certificados` (`id_certificado`, `nombre_certificado`, `plantilla_pdf`, `estado`, `fecha_creacion`, `actualizado_en`) VALUES
(1, 'Rendí un examen', 'plantilla_examen_2025-11-22_02-21.pdf', 'activo', '2025-11-22 04:51:19', '2025-11-22 02:21:52'),
(2, 'Asistí a cursada', 'plantilla_cursada_2025-11-22_02-22.pdf', 'activo', '2025-11-22 04:51:19', '2025-11-22 02:22:07'),
(3, 'Curso como alumno regular', 'plantilla_regular_2025-11-22_02-22.pdf', 'activo', '2025-11-22 04:51:19', '2025-11-22 02:22:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultades`
--

DROP TABLE IF EXISTS `facultades`;
CREATE TABLE `facultades` (
  `id_facultad` int(11) NOT NULL,
  `id_universidad` int(11) NOT NULL,
  `nombre_facultad` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facultades`
--

INSERT INTO `facultades` (`id_facultad`, `id_universidad`, `nombre_facultad`, `estado`) VALUES
(13, 13, 'Facultad de Informatica', 'activo'),
(14, 13, 'Facultad de Ciencias Económicas', 'activo'),
(15, 13, 'Facultad de Ciencias Jurídicas y Sociales', 'activo'),
(16, 14, 'Facultad de Ingeniería', 'activo'),
(17, 14, 'Facultad de Ciencias Económicas', 'activo'),
(18, 15, 'Facultad Regional Buenos Aires', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materias`
--

DROP TABLE IF EXISTS `materias`;
CREATE TABLE `materias` (
  `id_materia` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `nombre_materia` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `materias`
--

INSERT INTO `materias` (`id_materia`, `id_carrera`, `nombre_materia`, `estado`) VALUES
(26, 15, 'Microeconomía I', 'activo'),
(27, 15, 'Macroeconomía I', 'activo'),
(28, 15, 'Matemática I', 'activo'),
(29, 13, 'Algoritmos y Estructura de Datos', 'activo'),
(30, 13, 'Física I', 'activo'),
(31, 13, 'Cálculo I', 'activo'),
(32, 14, 'Gestión Induastrial I', 'activo'),
(33, 11, 'Contabilidad I', 'activo'),
(34, 10, 'Administración I', 'activo'),
(35, 12, 'Derecho Constitucional', 'activo'),
(36, 8, 'Introducción a la Programación', 'activo'),
(37, 8, 'Bases de Datos I', 'activo'),
(38, 8, 'Arquitectura de Computadoras', 'activo'),
(39, 9, 'Algoritmos y Programación I', 'activo'),
(40, 9, 'Sistemas y Organizaciones', 'activo'),
(41, 9, 'Matemática Discreta', 'activo'),
(42, 16, 'Electrónica I', 'activo'),
(43, 16, 'Circuitos Eléctricos', 'activo'),
(44, 16, 'Álgebra y Geometría Analítica', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE `notificaciones` (
  `id_notificacion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `mensaje` text NOT NULL,
  `rol_destino` varchar(20) NOT NULL DEFAULT 'admin',
  `link_interno` varchar(255) DEFAULT NULL,
  `leido` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notificaciones`
--

INSERT INTO `notificaciones` (`id_notificacion`, `id_usuario`, `titulo`, `mensaje`, `rol_destino`, `link_interno`, `leido`, `fecha_envio`) VALUES
(7, 6, 'Nuevo registro pendiente', 'El usuario Juan Pisculichi (kevingamerroblex788@gmail.com) se registró y está pendiente de activación.', 'admin', 'usuarios.php', 1, '2025-11-20 09:22:18'),
(8, 6, 'Nuevo registro pendiente', 'El usuario Valentino Olasagaste (cosamia2007@gmail.com) se registró y está pendiente de activación.', 'admin', 'usuarios.php', 1, '2025-11-20 10:01:05'),
(9, 6, 'Nuevo registro pendiente', 'El usuario Viggo Olasagaste (cosamia200@gmail.com) se registró y está pendiente de activación.', 'admin', 'usuarios.php', 1, '2025-11-20 18:57:22'),
(10, 6, 'Solicitud de legajo', 'El usuario Viggo Olasagaste solicitó un legajo para la carrera Tecnicatura en Electrónica.', 'admin', 'solicitudes_legajo.php', 1, '2025-11-20 19:12:55'),
(12, 6, 'Solicitud de legajo', 'El usuario Viggo Olasagaste solicitó un legajo para la carrera Tecnicatura en Electrónica.', 'admin', 'solicitudes_legajo.php', 1, '2025-11-20 19:20:01'),
(13, 6, 'Solicitud de legajo', 'El usuario Viggo Olasagaste solicitó un legajo para la carrera Licenciatura en Administración.', 'admin', 'solicitudes_legajo.php', 1, '2025-11-20 19:20:06'),
(25, 6, 'Solicitud de cambio de datos', 'El usuario Valentin Valor solicitó cambiar su nombre.', 'admin', 'solicitudes_cambio_admin.php', 1, '2025-11-20 21:43:26'),
(26, 6, 'Solicitud de cambio de datos', 'El usuario Valentin Valor solicitó cambiar su nombre.', 'admin', 'solicitudes_cambio_admin.php', 1, '2025-11-20 21:44:49'),
(29, 6, 'Nuevo registro pendiente', 'El usuario Lucas Mussi (cosamia200@gmail.com) se registró y está pendiente de activación.', 'admin', 'usuarios.php', 1, '2025-11-20 21:56:20'),
(30, 6, 'Solicitud de legajo', 'El usuario Lucas Mussi solicitó un legajo para la carrera Licenciatura en Administración.', 'admin', 'solicitudes_legajo.php', 1, '2025-11-20 21:59:06'),
(32, 6, 'Solicitud de legajo', 'El usuario Valentino Olasagaste solicitó un legajo para Ingeniería Electrónica.', 'admin', 'solicitudes_legajo.php', 1, '2025-11-22 01:12:57'),
(33, 15, 'Legajo aprobado', 'Tu solicitud de legajo para la carrera fue aprobada. Ahora está registrado correctamente.', 'admin', 'home_user.php', 1, '2025-11-22 01:13:09'),
(34, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 01:52:11'),
(35, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 02:44:03'),
(36, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 02:44:03'),
(37, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 03:02:57'),
(38, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 03:03:20'),
(39, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Asistí a cursada\' fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 03:15:38'),
(40, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Curso como alumno regular\' fue rechazado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 03:17:33'),
(41, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 03:18:30'),
(42, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 03:20:56'),
(43, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 04:21:31'),
(44, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue rechazado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:21'),
(45, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue rechazado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:21'),
(46, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Asistí a cursada\' fue rechazado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:27'),
(47, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue rechazado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:27'),
(48, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:29'),
(49, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:36:29'),
(50, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 04:43:56'),
(51, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:44:32'),
(52, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 04:44:32'),
(53, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 05:05:31'),
(54, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 05:05:50'),
(55, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 05:24:29'),
(56, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Curso como alumno regular\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:13'),
(57, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:13'),
(58, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:15'),
(59, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:15'),
(60, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:17'),
(61, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 1, '2025-11-22 05:45:17'),
(62, 6, 'Solicitud de cambio de datos', 'El usuario Valentino Olasagaste solicitó cambiar su nombre.', 'admin', 'solicitudes_cambio_admin.php', 1, '2025-11-22 05:47:44'),
(63, 6, 'Solicitud de cambio de datos', 'El usuario Valentino Olasagaste solicitó cambiar su apellido.', 'admin', 'solicitudes_cambio_admin.php', 1, '2025-11-22 05:47:52'),
(64, 6, 'Solicitud de cambio de datos', 'El usuario Valentino Olasagaste solicitó cambiar su dni.', 'admin', 'solicitudes_cambio_admin.php', 1, '2025-11-22 05:48:01'),
(65, 6, 'Nueva solicitud de certificado', 'El usuario ID 15 generó una solicitud de certificado (ID 0).', 'admin', 'solicitudes.php?id=0', 1, '2025-11-22 05:48:25'),
(66, 15, 'Resultado de solicitud', 'Tu solicitud para cambiar el campo \'dni\' fue APROBADA.', 'estudiante', 'mi_perfil.php', 0, '2025-11-22 05:59:19'),
(67, 15, 'Resultado de solicitud', 'Tu solicitud para cambiar el campo \'apellido\' fue APROBADA.', 'estudiante', 'mi_perfil.php', 0, '2025-11-22 05:59:28'),
(68, 15, 'Resultado de solicitud', 'Tu solicitud para cambiar el campo \'nombre\' fue APROBADA.', 'estudiante', 'mi_perfil.php', 0, '2025-11-22 05:59:29'),
(69, 15, 'Solicitud de certificado actualizada', 'Tu solicitud del certificado \'Rendí un examen\' fue aceptado el 22/11/2025.', 'admin', 'mis_solicitudes.php', 0, '2025-11-22 06:00:08'),
(70, 15, 'Solicitud de certificado', 'Tu solicitud de certificado fue aceptado.', 'admin', 'mis_solicitudes.php', 0, '2025-11-22 06:00:08');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes`
--

DROP TABLE IF EXISTS `solicitudes`;
CREATE TABLE `solicitudes` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `id_materia` int(11) DEFAULT NULL,
  `tipo_examen` enum('parcial','final') DEFAULT NULL,
  `es_virtual` tinyint(1) DEFAULT 0,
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
  `ruta_pdf_generado` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes`
--

INSERT INTO `solicitudes` (`id_solicitud`, `id_usuario`, `id_carrera`, `id_materia`, `tipo_examen`, `es_virtual`, `id_certificado`, `legajo`, `materia`, `facultad`, `universidad`, `fecha_certificado`, `fecha_solicitud`, `estado`, `archivado`, `fecha_respuesta`, `comentario_admin`, `ruta_pdf_generado`) VALUES
(3, 15, 16, 42, 'parcial', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-22', '2025-11-22 01:52:11', 'aceptado', 1, '2025-11-22 02:44:03', '', 'public/pdf/emitidos/certificado_3.pdf'),
(4, 15, 16, 43, NULL, 0, 2, '11233124/3', '', NULL, NULL, '2025-11-23', '2025-11-22 03:02:57', 'aceptado', 1, '2025-11-22 03:15:38', '', 'public/pdf/emitidos/certificado_4.pdf'),
(5, 15, 16, NULL, NULL, 0, 3, '11233124/3', '', NULL, NULL, '2025-11-24', '2025-11-22 03:03:20', 'rechazado', 1, '2025-11-22 03:17:33', '', NULL),
(6, 15, 16, 44, 'final', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-25', '2025-11-22 03:18:30', 'rechazado', 1, '2025-11-22 04:36:21', '', NULL),
(7, 15, 16, 43, NULL, 1, 2, '11233124/3', '', NULL, NULL, '2025-11-22', '2025-11-22 03:20:56', 'rechazado', 1, '2025-11-22 04:36:26', '', NULL),
(8, 15, 16, 44, 'parcial', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-24', '2025-11-22 04:21:31', 'aceptado', 1, '2025-11-22 04:36:29', '', 'public/pdf/emitidos/certificado_8.pdf'),
(9, 15, 16, 44, 'final', 0, 1, '11233124/3', '', NULL, NULL, '2025-11-26', '2025-11-22 04:43:56', 'aceptado', 1, '2025-11-22 04:44:32', '', 'public/pdf/emitidos/certificado_9.pdf'),
(10, 15, 16, NULL, NULL, 0, 3, '11233124/3', '', NULL, NULL, '2025-11-13', '2025-11-22 05:05:31', 'aceptado', 1, '2025-11-22 05:45:12', '', 'public/pdf/emitidos/certificado_10.pdf'),
(11, 15, 16, 43, 'parcial', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-20', '2025-11-22 05:05:50', 'aceptado', 1, '2025-11-22 05:45:15', '', 'public/pdf/emitidos/certificado_11.pdf'),
(12, 15, 16, 43, 'parcial', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-30', '2025-11-22 05:24:29', 'aceptado', 1, '2025-11-22 05:45:17', '', 'public/pdf/emitidos/certificado_12.pdf'),
(13, 15, 16, 44, 'parcial', 1, 1, '11233124/3', '', NULL, NULL, '2025-11-27', '2025-11-22 05:48:25', 'aceptado', 0, '2025-11-22 06:00:08', '', 'public/pdf/emitidos/certificado_13.pdf');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_cambio_datos`
--

DROP TABLE IF EXISTS `solicitudes_cambio_datos`;
CREATE TABLE `solicitudes_cambio_datos` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `campo` varchar(50) NOT NULL,
  `valor_anterior` varchar(255) NOT NULL,
  `valor_nuevo` varchar(255) NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `fecha_solicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes_cambio_datos`
--

INSERT INTO `solicitudes_cambio_datos` (`id_solicitud`, `id_usuario`, `campo`, `valor_anterior`, `valor_nuevo`, `estado`, `fecha_solicitud`) VALUES
(14, 15, 'nombre', 'Valentino', 'Mariano', 'aprobado', '2025-11-22 05:47:43'),
(15, 15, 'apellido', 'Olasagaste', 'Perez', 'aprobado', '2025-11-22 05:47:52'),
(16, 15, 'dni', '47948854', '47948855', 'aprobado', '2025-11-22 05:48:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_carrera`
--

DROP TABLE IF EXISTS `solicitudes_carrera`;
CREATE TABLE `solicitudes_carrera` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `tipo` enum('agregar','quitar') NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `fecha_solicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_legajo`
--

DROP TABLE IF EXISTS `solicitudes_legajo`;
CREATE TABLE `solicitudes_legajo` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_uc` int(11) NOT NULL,
  `legajo_solicitado` varchar(50) NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `fecha_solicitud` datetime NOT NULL,
  `fecha_respuesta` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes_legajo`
--

INSERT INTO `solicitudes_legajo` (`id_solicitud`, `id_usuario`, `id_uc`, `legajo_solicitado`, `estado`, `fecha_solicitud`, `fecha_respuesta`) VALUES
(5, 15, 20, '11233124/3', 'aprobado', '2025-11-22 01:12:57', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitud_legajo`
--

DROP TABLE IF EXISTS `solicitud_legajo`;
CREATE TABLE `solicitud_legajo` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `legajo_solicitado` varchar(30) NOT NULL,
  `estado` enum('pendiente','aceptado','rechazado') DEFAULT 'pendiente',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_certificados`
--

DROP TABLE IF EXISTS `tipos_certificados`;
CREATE TABLE `tipos_certificados` (
  `id_certificado` int(11) NOT NULL,
  `nombre_certificado` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `plantilla_pdf` varchar(255) NOT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
CREATE TABLE `universidades` (
  `id_universidad` int(11) NOT NULL,
  `nombre_universidad` varchar(150) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `universidades`
--

INSERT INTO `universidades` (`id_universidad`, `nombre_universidad`, `estado`) VALUES
(13, 'Universidad Nacional de La Plata', 'activo'),
(14, 'Universidad de Buenos Aires', 'activo'),
(15, 'Universidad Tecnológica Nacional', 'activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `dni` varchar(15) DEFAULT NULL,
  `legajo` varchar(30) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','estudiante') NOT NULL DEFAULT 'estudiante',
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellido`, `dni`, `legajo`, `email`, `password`, `rol`, `status`, `fecha_registro`, `actualizado_en`) VALUES
(6, 'Administrador', 'CURS', '00000000', '001', 'admin@curs.local', '$2y$10$KJk1cDCZs3qZCsgq0s/paucvIonPNCc6cwbh5km.gu4XWsu3gqTf6', 'admin', 1, '2025-10-29 09:48:21', '2025-11-20 09:57:23'),
(15, 'Mariano', 'Perez', '47948855', NULL, 'cosamia2007@gmail.com', '$2y$10$/2RRWk5870144s4XjDJn5Oicj/iWTPCg.JnDQxMI.Bb6xJzu9NnAS', 'estudiante', 1, '2025-11-20 10:01:05', '2025-11-22 05:59:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_carreras`
--

DROP TABLE IF EXISTS `usuario_carreras`;
CREATE TABLE `usuario_carreras` (
  `id_uc` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `legajo` varchar(30) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_carreras`
--

INSERT INTO `usuario_carreras` (`id_uc`, `id_usuario`, `id_carrera`, `legajo`, `creado_en`) VALUES
(20, 15, 16, '11233124/3', '2025-11-22 01:08:13');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `carreras`
--
ALTER TABLE `carreras`
  ADD PRIMARY KEY (`id_carrera`),
  ADD UNIQUE KEY `uk_carrera_nombre` (`nombre_carrera`),
  ADD KEY `fk_carr_fac` (`id_facultad`);

--
-- Indices de la tabla `certificados`
--
ALTER TABLE `certificados`
  ADD PRIMARY KEY (`id_certificado`);

--
-- Indices de la tabla `facultades`
--
ALTER TABLE `facultades`
  ADD PRIMARY KEY (`id_facultad`),
  ADD KEY `fk_fac_uni` (`id_universidad`);

--
-- Indices de la tabla `materias`
--
ALTER TABLE `materias`
  ADD PRIMARY KEY (`id_materia`),
  ADD KEY `fk_mat_car` (`id_carrera`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id_notificacion`),
  ADD KEY `id_usuario` (`id_usuario`,`leido`,`fecha_envio`);

--
-- Indices de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `fk_sol_carrera` (`id_carrera`),
  ADD KEY `estado` (`estado`),
  ADD KEY `fecha_solicitud` (`fecha_solicitud`),
  ADD KEY `id_usuario` (`id_usuario`,`estado`),
  ADD KEY `fk_sol_certificado` (`id_certificado`),
  ADD KEY `fk_solicitudes_materia` (`id_materia`);

--
-- Indices de la tabla `solicitudes_cambio_datos`
--
ALTER TABLE `solicitudes_cambio_datos`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `solicitudes_carrera`
--
ALTER TABLE `solicitudes_carrera`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_carrera` (`id_carrera`);

--
-- Indices de la tabla `solicitudes_legajo`
--
ALTER TABLE `solicitudes_legajo`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `fk_solic_leg_user` (`id_usuario`),
  ADD KEY `fk_solic_leg_uc` (`id_uc`);

--
-- Indices de la tabla `solicitud_legajo`
--
ALTER TABLE `solicitud_legajo`
  ADD PRIMARY KEY (`id_solicitud`);

--
-- Indices de la tabla `tipos_certificados`
--
ALTER TABLE `tipos_certificados`
  ADD PRIMARY KEY (`id_certificado`),
  ADD UNIQUE KEY `uk_certificado_nombre` (`nombre_certificado`);

--
-- Indices de la tabla `universidades`
--
ALTER TABLE `universidades`
  ADD PRIMARY KEY (`id_universidad`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `rol` (`rol`),
  ADD KEY `status` (`status`);

--
-- Indices de la tabla `usuario_carreras`
--
ALTER TABLE `usuario_carreras`
  ADD PRIMARY KEY (`id_uc`),
  ADD UNIQUE KEY `uk_usuario_carrera` (`id_usuario`,`id_carrera`),
  ADD KEY `fk_uc_carrera` (`id_carrera`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `carreras`
--
ALTER TABLE `carreras`
  MODIFY `id_carrera` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `certificados`
--
ALTER TABLE `certificados`
  MODIFY `id_certificado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `facultades`
--
ALTER TABLE `facultades`
  MODIFY `id_facultad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `materias`
--
ALTER TABLE `materias`
  MODIFY `id_materia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id_notificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `solicitudes_cambio_datos`
--
ALTER TABLE `solicitudes_cambio_datos`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `solicitudes_carrera`
--
ALTER TABLE `solicitudes_carrera`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `solicitudes_legajo`
--
ALTER TABLE `solicitudes_legajo`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `solicitud_legajo`
--
ALTER TABLE `solicitud_legajo`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `tipos_certificados`
--
ALTER TABLE `tipos_certificados`
  MODIFY `id_certificado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `universidades`
--
ALTER TABLE `universidades`
  MODIFY `id_universidad` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `usuario_carreras`
--
ALTER TABLE `usuario_carreras`
  MODIFY `id_uc` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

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
-- Filtros para la tabla `solicitudes_cambio_datos`
--
ALTER TABLE `solicitudes_cambio_datos`
  ADD CONSTRAINT `solicitudes_cambio_datos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitudes_carrera`
--
ALTER TABLE `solicitudes_carrera`
  ADD CONSTRAINT `solicitudes_carrera_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `solicitudes_carrera_ibfk_2` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitudes_legajo`
--
ALTER TABLE `solicitudes_legajo`
  ADD CONSTRAINT `fk_solic_leg_uc` FOREIGN KEY (`id_uc`) REFERENCES `usuario_carreras` (`id_uc`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_solic_leg_user` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuario_carreras`
--
ALTER TABLE `usuario_carreras`
  ADD CONSTRAINT `fk_uc_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
