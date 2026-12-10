USE clinica;

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE `producto` MODIFY COLUMN `prodcod` VARCHAR(20) NOT NULL;

ALTER TABLE `usuario` MODIFY COLUMN `usercod` VARCHAR(20) NOT NULL;

UPDATE `producto` SET `prodcod` = CONCAT('CODPRO-', LPAD(`prodcod` + 0, 4, '0'));

UPDATE `usuario` SET `usercod` = CONCAT('CODUSU-', LPAD(`usercod` + 0, 4, '0'));

SET FOREIGN_KEY_CHECKS = 1;