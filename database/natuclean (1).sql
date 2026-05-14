-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 22-07-2025 a las 23:50:00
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
-- Base de datos: `natuclean`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_categorias`
--

CREATE TABLE `tbl_categorias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_categorias`
--

INSERT INTO `tbl_categorias` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'Limpiadores Multiusos', 'Productos para limpieza general de superficies', 1),
(2, 'Limpiadores de Baño', 'Productos especializados para la limpieza de baños', 1),
(3, 'Limpiadores de Cocina', 'Productos para la limpieza de cocinas y electrodomésticos', 1),
(4, 'Limpiadores de Pisos', 'Productos para la limpieza y mantenimiento de pisos', 1),
(5, 'Limpiadores de Madera', '', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_detalles_pedido`
--

CREATE TABLE `tbl_detalles_pedido` (
  `id` int(11) NOT NULL,
  `pedido_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_detalles_pedido`
--

INSERT INTO `tbl_detalles_pedido` (`id`, `pedido_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(1, 1, 8, 1, 4.00, 4.00),
(2, 2, 12, 1, 0.50, 0.50);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_pedidos`
--

CREATE TABLE `tbl_pedidos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_pedido` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','procesando','enviado','entregado','cancelado') DEFAULT 'pendiente',
  `total` decimal(10,2) NOT NULL,
  `direccion_envio` text NOT NULL,
  `telefono_contacto` varchar(20) NOT NULL,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_pedidos`
--

INSERT INTO `tbl_pedidos` (`id`, `usuario_id`, `fecha_pedido`, `estado`, `total`, `direccion_envio`, `telefono_contacto`, `notas`) VALUES
(1, 3, '2025-07-10 04:33:23', 'pendiente', 4.00, 'Jacinto Gonzales y Junin', '0995438776', 'Casa de 2 pisos con estilo rustico'),
(2, 3, '2025-07-10 14:35:15', 'pendiente', 0.50, 'Jacinto Gonzales y Junin', '0995438776', '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_productos`
--

CREATE TABLE `tbl_productos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 5,
  `imagen` blob DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `es_recargable` tinyint(1) NOT NULL DEFAULT 0,
  `tipo_producto` enum('solido','liquido','gel','polvo') NOT NULL DEFAULT 'solido',
  `precio_recarga` decimal(10,2) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_productos`
--

INSERT INTO `tbl_productos` (`id`, `nombre`, `descripcion`, `categoria_id`, `precio`, `stock`, `stock_minimo`, `imagen`, `activo`, `es_recargable`, `tipo_producto`, `precio_recarga`, `fecha_creacion`) VALUES
(1, 'Limpiador Ecológico Multiusos', 'Limpiador natural para todo tipo de superficies', 1, 9.46, 50, 5, 0x363836623030366463366635662e6a706567, 1, 0, 'solido', 0.00, '2025-06-11 02:44:12'),
(2, 'Limpiador de Baño Antibacterial', 'Elimina el 99.9% de bacterias y hongos', 2, 11.28, 30, 5, 0x363836623032366231333263612e6a706567, 1, 0, 'solido', 0.00, '2025-07-02 02:44:12'),
(3, 'Desengrasante Natural', 'Potente desengrasante para cocinas', 3, 13.65, 40, 5, 0x363836623033356261656163642e6a706567, 1, 0, 'solido', 0.00, '2025-07-02 02:44:12'),
(4, 'Limpiador de Pisos de Madera', 'Especial para pisos de madera natural', 4, 16.72, 2, 5, 0x363836626365653461656365342e6a706567, 1, 0, 'solido', 0.00, '2025-07-02 02:44:12'),
(8, 'Jabón para manos Natural', 'Jabón para manos con esencia de jazmín', 2, 2.90, 39, 5, 0x363836626337363731623962642e6a706567, 1, 0, 'solido', 0.00, '2025-07-07 13:10:47'),
(9, 'Jabón Líquido Multiusos', 'Jabón líquido natural para múltiples superficies.', 1, 4.36, 17, 5, 0x363836663465393764363662632e6a7067, 1, 0, 'solido', 0.00, '2025-07-10 05:24:39'),
(10, 'Limpiador Cocina Cítrico', 'Limpiador natural para cocina con extracto de limón.', 3, 4.73, 8, 5, 0x363836663530343638373564382e6a7067, 1, 0, 'solido', 0.00, '2025-07-10 05:31:50'),
(11, 'Spray Multiusos', 'Spray limpiador con aroma a menta.', 1, 5.27, 10, 0, 0x363836663530373934363663332e6a7067, 1, 0, 'solido', 0.00, '2025-07-10 05:32:41'),
(12, 'Escoba', 'Escoba de madera', 4, 0.50, 1, 1, 0x363836666366326161663765662e6a7067, 1, 0, 'solido', 0.00, '2025-07-10 14:33:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_usuarios`
--

CREATE TABLE `tbl_usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `tipo_usuario` enum('admin','cliente') DEFAULT 'cliente',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_usuarios`
--

INSERT INTO `tbl_usuarios` (`id`, `nombre`, `apellido`, `email`, `username`, `password`, `telefono`, `tipo_usuario`, `fecha_registro`, `activo`) VALUES
(1, 'Admin', 'Sistema', 'admin@natuclean.com', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'admin', '2025-07-02 02:44:12', 1),
(3, 'Jhoel', 'Ramirez', 'jairojhoel2@gmail.com', 'Anelito', '$2y$10$0R.YVMC3CJGzbI03nYDk4OsM5mVJPDldyWPi31mU.dscwTF.3z/be', NULL, 'admin', '2025-07-02 02:59:15', 1),
(4, 'Victor Hugo', 'Benavides', 'hugo@gmail.com', 'Hugito', '$2y$10$O55hEJbv8rDUX1So6YOsbuVbo5NnvQXPKbK5.ZJpxrcfW5vfojcUW', NULL, 'cliente', '2025-07-02 13:52:58', 1),
(5, 'Mateo', 'Acurio', 'mateo_acurio@gmail.com', 'Matex', '$2y$10$39i.a5WTqg6pvz/eqIN2ru4G1idfIO24VrjrdBt9H.u3p.ExKStsm', NULL, 'cliente', '2025-07-02 17:07:01', 1),
(9, 'Jhoel', 'Ramirez', 'jhoel@gmail.com', 'Angel2', '$2y$10$suawJSTRVLlcoRdua1S6dOylm4kuvy3kzbb7xePx07tm.2HUd3A6G', NULL, 'cliente', '2025-07-22 20:59:29', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `tbl_categorias`
--
ALTER TABLE `tbl_categorias`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `tbl_detalles_pedido`
--
ALTER TABLE `tbl_detalles_pedido`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pedido_id` (`pedido_id`),
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `tbl_pedidos`
--
ALTER TABLE `tbl_pedidos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `tbl_productos`
--
ALTER TABLE `tbl_productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Indices de la tabla `tbl_usuarios`
--
ALTER TABLE `tbl_usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `tbl_categorias`
--
ALTER TABLE `tbl_categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `tbl_detalles_pedido`
--
ALTER TABLE `tbl_detalles_pedido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tbl_pedidos`
--
ALTER TABLE `tbl_pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tbl_productos`
--
ALTER TABLE `tbl_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `tbl_usuarios`
--
ALTER TABLE `tbl_usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `tbl_detalles_pedido`
--
ALTER TABLE `tbl_detalles_pedido`
  ADD CONSTRAINT `tbl_detalles_pedido_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `tbl_pedidos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tbl_detalles_pedido_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `tbl_productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tbl_pedidos`
--
ALTER TABLE `tbl_pedidos`
  ADD CONSTRAINT `tbl_pedidos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `tbl_usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tbl_productos`
--
ALTER TABLE `tbl_productos`
  ADD CONSTRAINT `tbl_productos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `tbl_categorias` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
