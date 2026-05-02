-- ============================================================
--  ACTUALIZACIÓN TABLA usuarios — Sistema de Registro con Aprobación
--  Ejecutar UNA SOLA VEZ en phpMyAdmin > SQL
-- ============================================================

-- 1. Agregar columna estado_registro para controlar aprobaciones
ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `estado_registro`
    ENUM('pendiente','aprobado','rechazado')
    NOT NULL DEFAULT 'aprobado'
    AFTER `activo`;

-- 2. Agregar columna fecha_solicitud
ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `fecha_solicitud`
    DATETIME NULL
    AFTER `estado_registro`;

-- 3. Todos los usuarios existentes quedan como aprobados
UPDATE `usuarios` SET `estado_registro` = 'aprobado' WHERE `estado_registro` != 'aprobado';

-- 4. Verificar resultado
SELECT id, usuario, nombre, apellido, rol, activo, estado_registro FROM `usuarios`;
