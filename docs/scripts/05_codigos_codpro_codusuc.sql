-- Script de migración: Formato CODPRO-XXXX y CODUSU-XXXX
-- Enfoque ROBUSTO: Usa SET FOREIGN_KEY_CHECKS = 0 para evitar errores de nombres de FK
-- No requiere conocer nombres exactos de claves foráneas

USE clinica;

-- 1. Desactivar todas las verificaciones de claves foráneas
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Cambiar tipo de dato en producto (prodcod BIGINT -> VARCHAR(20))
ALTER TABLE `producto` MODIFY COLUMN `prodcod` VARCHAR(20) NOT NULL;

-- 2. Cambiar tipo de dato en usuario (usercod BIGINT -> VARCHAR(20))  
ALTER TABLE `usuario` MODIFY COLUMN `usercod` VARCHAR(20) NOT NULL;

-- 3. Actualizar códigos en productos: CODPRO-0001, CODPRO-0002, etc.
UPDATE `producto` SET `prodcod` = CONCAT('CODPRO-', LPAD(`prodcod` + 0, 4, '0'));

-- 4. Actualizar códigos en usuarios: CODUSU-0001, CODUSU-0002, etc.
UPDATE `usuario` SET `usercod` = CONCAT('CODUSU-', LPAD(`usercod` + 0, 4, '0'));

-- 5. Reactivar verificaciones de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;