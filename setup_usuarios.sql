-- ============================================================
--  ACTUALIZACIÓN TABLA usuarios — Juzgado Tercero Civil
--  Ejecutar una sola vez en phpMyAdmin > SQL
-- ============================================================

-- 1. Agregar columna rol (si no existe)
ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `rol` ENUM('Administrador','Juez','Secretario','Auxiliar','Sustanciador') NOT NULL DEFAULT 'Auxiliar' AFTER `cargo`,
  ADD COLUMN IF NOT EXISTS `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `rol`;

-- 2. Migrar datos existentes: usar campo cargo como rol base
UPDATE `usuarios` SET `rol` = `cargo` WHERE `cargo` IN ('Administrador','Juez','Secretario','Auxiliar','Sustanciador');
UPDATE `usuarios` SET `rol` = 'Administrador' WHERE `usuario` = 'fhawasly';

-- 3. Verificar resultado
SELECT id, usuario, nombre, apellido, correo_electronico, rol, activo FROM `usuarios`;
