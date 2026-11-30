-- ============================================================================
-- Script de limpieza del módulo de cámaras - Guardian Go 24/7
-- Propósito: Eliminar de la base de datos la tabla `camara` (que quedó fuera
-- del alcance del proyecto) sin alterar los respaldos SQL originales.
-- ============================================================================

-- DROP TABLE IF EXISTS evita errores si la tabla ya fue eliminada previamente.
DROP TABLE IF EXISTS `camara`;
