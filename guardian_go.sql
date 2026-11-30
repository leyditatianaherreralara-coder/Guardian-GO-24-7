-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 05-09-2026 a las 05:52:08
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
-- Base de datos: `guardian_go`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificacion_resena`
--

CREATE TABLE `calificacion_resena` (
  `id_calificacion` int(11) NOT NULL,
  `id_autor` int(11) NOT NULL,
  `id_evaluado` int(11) NOT NULL,
  `id_solicitud` int(11) NOT NULL,
  `puntaje` int(11) DEFAULT NULL CHECK (`puntaje` between 1 and 5),
  `comentario` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `camara`
--

CREATE TABLE `camara` (
  `id_camara` int(11) NOT NULL,
  `id_anfitrion` int(11) NOT NULL,
  `url_stream` varchar(255) NOT NULL,
  `activa` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuidador`
--

CREATE TABLE `cuidador` (
  `id_cuidador` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `experiencia` text DEFAULT NULL,
  `calificacion` decimal(3,2) DEFAULT 5.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cuidador`
--

INSERT INTO `cuidador` (`id_cuidador`, `id_usuario`, `experiencia`, `calificacion`) VALUES
(1, 1, NULL, 5.00),
(2, 3, NULL, 5.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuidadores_postulados`
--

CREATE TABLE `cuidadores_postulados` (
  `id_postulacion` int(11) NOT NULL,
  `id_cuidador` int(11) NOT NULL,
  `titulo_servicio` varchar(150) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `tarifa_diaria` decimal(10,2) DEFAULT NULL,
  `hoja_vida` varchar(255) DEFAULT NULL,
  `estado` varchar(50) DEFAULT 'Activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cuidadores_postulados`
--

INSERT INTO `cuidadores_postulados` (`id_postulacion`, `id_cuidador`, `titulo_servicio`, `descripcion`, `tarifa_diaria`, `hoja_vida`, `estado`, `fecha_creacion`) VALUES
(1, 1, 'Sin experiencia previa', 'responsable', 50000.00, 'HV_1_1788203396.pdf', 'Activo', '2026-08-31 19:09:56');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mascota`
--

CREATE TABLE `mascota` (
  `id_mascota` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `foto_url` varchar(255) DEFAULT 'img/gato_y_perro.jpg',
  `estado` enum('con_dueno','en_adopcion') DEFAULT 'con_dueno'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mascota_adopcion`
--

CREATE TABLE `mascota_adopcion` (
  `id_mascota` int(11) NOT NULL,
  `id_usuario_publica` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `edad` varchar(50) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `estado` varchar(50) DEFAULT 'Disponible',
  `fecha_publicacion` datetime DEFAULT current_timestamp(),
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mascota_adopcion`
--

INSERT INTO `mascota_adopcion` (`id_mascota`, `id_usuario_publica`, `nombre`, `edad`, `descripcion`, `estado`, `fecha_publicacion`, `foto`) VALUES
(1, 1, 'Copito', '2 años', 'muy hermoso', 'Disponible', '2026-08-31 16:47:07', 'subidas/04b2db7c09136b57ba12b41aaa42ac85.jpg'),
(2, 1, 'Copito', '2 años', 'muy hermoso', 'Disponible', '2026-08-31 16:49:40', 'subidas/c4bf72a5b79368a601adbbfa5cef869e.jpg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensaje`
--

CREATE TABLE `mensaje` (
  `id_mensaje` int(11) NOT NULL,
  `id_remitente` int(11) NOT NULL,
  `id_destinatario` int(11) NOT NULL,
  `contenido` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes`
--

CREATE TABLE `mensajes` (
  `id_mensaje` int(11) NOT NULL,
  `remitente_id` int(11) NOT NULL,
  `destinatario_id` int(11) NOT NULL,
  `mensaje` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mensajes`
--

INSERT INTO `mensajes` (`id_mensaje`, `remitente_id`, `destinatario_id`, `mensaje`, `fecha_envio`) VALUES
(1, 1, 3, 'hola', '2026-08-31 22:20:14'),
(2, 3, 1, 'estoy interesada', '2026-08-31 22:20:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil`
--

CREATE TABLE `perfil` (
  `id_perfil` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `foto_url` varchar(255) DEFAULT 'img/perro_relajado.jpg',
  `disponibilidad` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `postulacion`
--

CREATE TABLE `postulacion` (
  `id_postulacion` int(11) NOT NULL,
  `id_solicitud` int(11) NOT NULL,
  `id_cuidador` int(11) NOT NULL,
  `tarifa` decimal(10,2) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `estado` enum('pendiente','aceptada','rechazada') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitud_adopcion`
--

CREATE TABLE `solicitud_adopcion` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_mascota` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `experiencia` varchar(255) DEFAULT NULL,
  `espacio_hogar` varchar(255) NOT NULL,
  `estado` varchar(50) DEFAULT 'Pendiente',
  `fecha_solicitud` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitud_adopcion`
--

INSERT INTO `solicitud_adopcion` (`id_solicitud`, `id_usuario`, `id_mascota`, `motivo`, `experiencia`, `espacio_hogar`, `estado`, `fecha_solicitud`) VALUES
(1, 1, 2, 'me encantan los gatos', 'si tengo un gato', 'apartamento amplio', 'Pendiente', '2026-08-31 16:43:17'),
(2, 1, 2, 'me encantan los gatos', 'si tengo un gato', 'apartamento amplio', 'Pendiente', '2026-08-31 16:46:25'),
(3, 3, 2, 'Me encantan los animales y cuento con el espacio', 'si tengo un gato', 'apartamento amplio', 'Pendiente', '2026-08-31 16:57:43'),
(4, 3, 2, 'Me encantan los animales y cuento con el espacio', 'si tengo un gato', 'apartamento amplio', 'Rechazada', '2026-08-31 17:02:57'),
(5, 3, 1, 'Me encantan los animales y cuento con el espacio', 'si tengo un gato', 'apartamento amplio', 'Aceptada', '2026-08-31 17:03:54');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitud_cuidado`
--

CREATE TABLE `solicitud_cuidado` (
  `id_solicitud` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(255) DEFAULT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `tarifa` decimal(10,2) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo` varchar(50) NOT NULL,
  `especie` varchar(255) DEFAULT NULL,
  `estado` enum('pendiente','aceptada','completada','cancelada') DEFAULT 'pendiente',
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitud_cuidado`
--

INSERT INTO `solicitud_cuidado` (`id_solicitud`, `id_usuario`, `titulo`, `fecha_inicio`, `fecha_fin`, `ubicacion`, `tarifa`, `descripcion`, `tipo`, `especie`, `estado`, `foto`) VALUES
(1, 3, 'Cuidado de hogar, plantas de Jardín y un gato', '2026-09-03 00:00:00', '2026-09-09 00:00:00', 'villeta Arenal del Río', 40000.00, 'Especie/Detalle: \ncuidado general', 'Cuidado Integral de Hogar', NULL, 'pendiente', NULL),
(2, 3, 'Cuidado de hogar, plantas de Jardín y un gato', '2026-09-04 00:00:00', '2026-09-09 00:00:00', 'villeta Arenal del Río', 40000.00, 'Especie/Detalle: plantas de jardin,casa y gato\ncuidado de hogar plantas y una mascota un gato', 'Cuidado de Planta/Hogar', NULL, 'pendiente', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('anfitrion','cuidador','admin') DEFAULT 'anfitrion',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `telefono` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nombre`, `apellido`, `correo`, `contrasena`, `rol`, `fecha_registro`, `telefono`) VALUES
(1, 'Tatiana', '', 'leyditatianaherreralara@gmail.com', '$2y$10$UwcZW0VbiHJwQmKYiFvjTO7UevDLnpNwypl0q8ilprzuxc5Fz0lGW', 'cuidador', '2026-08-28 23:35:28', NULL),
(3, 'Tatiana', 'Herrera', 'leyditatianaherreralara1991@gmail.com', '$2y$10$updNuPmbNZA0hFveY/orL.wm/RMJV2IGRhE34OUPaGzMNCRaUIjj6', 'anfitrion', '2026-08-29 00:57:41', NULL),
(5, 'Tatiana', 'Herrera', 'tatiana.prueba@gmail.com', '$2y$10$PecRr9QS0VtT7Z0GBwYeTe39.d.2jV9v6atLE/s7SVEv1diTZJ4zW', 'anfitrion', '2026-09-04 03:54:05', NULL),
(6, 'Tatiana Herrera', '', 'leyditatianaherreralara199@gmail.com', '$2y$10$0lMl4azDwQ8jcbEhnTGN6.bCj2UjQFHDsNbejod/F7XHILXRrpE0O', 'anfitrion', '2026-09-04 04:31:26', NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `calificacion_resena`
--
ALTER TABLE `calificacion_resena`
  ADD PRIMARY KEY (`id_calificacion`),
  ADD KEY `id_autor` (`id_autor`),
  ADD KEY `id_evaluado` (`id_evaluado`),
  ADD KEY `id_solicitud` (`id_solicitud`);

--
-- Indices de la tabla `camara`
--
ALTER TABLE `camara`
  ADD PRIMARY KEY (`id_camara`),
  ADD KEY `id_anfitrion` (`id_anfitrion`);

--
-- Indices de la tabla `cuidador`
--
ALTER TABLE `cuidador`
  ADD PRIMARY KEY (`id_cuidador`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `cuidadores_postulados`
--
ALTER TABLE `cuidadores_postulados`
  ADD PRIMARY KEY (`id_postulacion`),
  ADD KEY `id_cuidador` (`id_cuidador`);

--
-- Indices de la tabla `mascota`
--
ALTER TABLE `mascota`
  ADD PRIMARY KEY (`id_mascota`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `mascota_adopcion`
--
ALTER TABLE `mascota_adopcion`
  ADD PRIMARY KEY (`id_mascota`);

--
-- Indices de la tabla `mensaje`
--
ALTER TABLE `mensaje`
  ADD PRIMARY KEY (`id_mensaje`),
  ADD KEY `id_remitente` (`id_remitente`),
  ADD KEY `id_destinatario` (`id_destinatario`);

--
-- Indices de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD PRIMARY KEY (`id_mensaje`);

--
-- Indices de la tabla `perfil`
--
ALTER TABLE `perfil`
  ADD PRIMARY KEY (`id_perfil`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `postulacion`
--
ALTER TABLE `postulacion`
  ADD PRIMARY KEY (`id_postulacion`),
  ADD KEY `id_solicitud` (`id_solicitud`),
  ADD KEY `id_cuidador` (`id_cuidador`);

--
-- Indices de la tabla `solicitud_adopcion`
--
ALTER TABLE `solicitud_adopcion`
  ADD PRIMARY KEY (`id_solicitud`);

--
-- Indices de la tabla `solicitud_cuidado`
--
ALTER TABLE `solicitud_cuidado`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `id_anfitrion` (`id_usuario`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `calificacion_resena`
--
ALTER TABLE `calificacion_resena`
  MODIFY `id_calificacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `camara`
--
ALTER TABLE `camara`
  MODIFY `id_camara` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuidador`
--
ALTER TABLE `cuidador`
  MODIFY `id_cuidador` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `cuidadores_postulados`
--
ALTER TABLE `cuidadores_postulados`
  MODIFY `id_postulacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `mascota`
--
ALTER TABLE `mascota`
  MODIFY `id_mascota` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `mascota_adopcion`
--
ALTER TABLE `mascota_adopcion`
  MODIFY `id_mascota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `mensaje`
--
ALTER TABLE `mensaje`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `perfil`
--
ALTER TABLE `perfil`
  MODIFY `id_perfil` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `postulacion`
--
ALTER TABLE `postulacion`
  MODIFY `id_postulacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `solicitud_adopcion`
--
ALTER TABLE `solicitud_adopcion`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `solicitud_cuidado`
--
ALTER TABLE `solicitud_cuidado`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `calificacion_resena`
--
ALTER TABLE `calificacion_resena`
  ADD CONSTRAINT `calificacion_resena_ibfk_1` FOREIGN KEY (`id_autor`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `calificacion_resena_ibfk_2` FOREIGN KEY (`id_evaluado`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `calificacion_resena_ibfk_3` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_cuidado` (`id_solicitud`) ON DELETE CASCADE;

--
-- Filtros para la tabla `camara`
--
ALTER TABLE `camara`
  ADD CONSTRAINT `camara_ibfk_1` FOREIGN KEY (`id_anfitrion`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cuidador`
--
ALTER TABLE `cuidador`
  ADD CONSTRAINT `cuidador_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cuidadores_postulados`
--
ALTER TABLE `cuidadores_postulados`
  ADD CONSTRAINT `cuidadores_postulados_ibfk_1` FOREIGN KEY (`id_cuidador`) REFERENCES `cuidador` (`id_cuidador`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mascota`
--
ALTER TABLE `mascota`
  ADD CONSTRAINT `mascota_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mensaje`
--
ALTER TABLE `mensaje`
  ADD CONSTRAINT `mensaje_ibfk_1` FOREIGN KEY (`id_remitente`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `mensaje_ibfk_2` FOREIGN KEY (`id_destinatario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `perfil`
--
ALTER TABLE `perfil`
  ADD CONSTRAINT `perfil_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `postulacion`
--
ALTER TABLE `postulacion`
  ADD CONSTRAINT `postulacion_ibfk_1` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitud_cuidado` (`id_solicitud`) ON DELETE CASCADE,
  ADD CONSTRAINT `postulacion_ibfk_2` FOREIGN KEY (`id_cuidador`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitud_cuidado`
--
ALTER TABLE `solicitud_cuidado`
  ADD CONSTRAINT `solicitud_cuidado_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
