USE clinica;

DROP PROCEDURE IF EXISTS migrar_referencia_compra;
DELIMITER //
CREATE PROCEDURE migrar_referencia_compra(
    IN tabla_hija VARCHAR(64),
    IN columna_codigo VARCHAR(64),
    IN tabla_padre VARCHAR(64),
    IN nombre_fk VARCHAR(64)
)
BEGIN
    DECLARE charset_padre VARCHAR(64);
    DECLARE collation_padre VARCHAR(64);
    DECLARE checks_anteriores INT DEFAULT @@SESSION.FOREIGN_KEY_CHECKS;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET SESSION FOREIGN_KEY_CHECKS = checks_anteriores;
        RESIGNAL;
    END;

    SELECT CHARACTER_SET_NAME, COLLATION_NAME INTO charset_padre, collation_padre
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tabla_padre
      AND COLUMN_NAME = columna_codigo AND DATA_TYPE = 'varchar';

    IF charset_padre IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Primero migra los códigos de usuario y producto.';
    END IF;

    SET SESSION FOREIGN_KEY_CHECKS = 0;
    SET @sql_compra = CONCAT('ALTER TABLE ', tabla_hija, ' MODIFY COLUMN ', columna_codigo,
        ' VARCHAR(20) CHARACTER SET ', charset_padre, ' COLLATE ', collation_padre, ' NOT NULL');
    PREPARE cambio FROM @sql_compra;
    EXECUTE cambio;
    DEALLOCATE PREPARE cambio;

    SET @sql_compra = CONCAT('UPDATE ', tabla_hija, ' h INNER JOIN ', tabla_padre,
        ' p ON h.', columna_codigo, ' = TRIM(LEADING ''0'' FROM SUBSTRING(p.', columna_codigo, ', 8))',
        ' SET h.', columna_codigo, ' = p.', columna_codigo,
        ' WHERE h.', columna_codigo, ' REGEXP ''^[1-9][0-9]*$''',
        ' AND p.', columna_codigo, ' REGEXP ''^COD(PRO|USU)-[0-9]{4,13}$''');
    PREPARE cambio FROM @sql_compra;
    EXECUTE cambio;
    DEALLOCATE PREPARE cambio;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tabla_hija AND COLUMN_NAME = columna_codigo
          AND REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = tabla_padre
          AND REFERENCED_COLUMN_NAME = columna_codigo
    ) THEN
        SET @sql_compra = CONCAT('ALTER TABLE ', tabla_hija, ' ADD CONSTRAINT ', nombre_fk,
            ' FOREIGN KEY (', columna_codigo, ') REFERENCES ', tabla_padre, ' (', columna_codigo, ')');
        PREPARE cambio FROM @sql_compra;
        EXECUTE cambio;
        DEALLOCATE PREPARE cambio;
    END IF;
    SET SESSION FOREIGN_KEY_CHECKS = checks_anteriores;
END//
DELIMITER ;

CALL migrar_referencia_compra('carretilla', 'usercod', 'usuario', 'carretilla_usuario_fk');
CALL migrar_referencia_compra('carretilla', 'prodcod', 'producto', 'carretilla_producto_fk');
CALL migrar_referencia_compra('venta', 'usercod', 'usuario', 'venta_usuario_fk');
CALL migrar_referencia_compra('detalle_venta', 'prodcod', 'producto', 'detalle_venta_producto_fk');
DROP PROCEDURE migrar_referencia_compra;

SELECT c.usercod, c.prodcod, c.crrctd
FROM carretilla c
LEFT JOIN usuario u ON c.usercod = u.usercod
LEFT JOIN producto p ON c.prodcod = p.prodcod
WHERE u.usercod IS NULL OR p.prodcod IS NULL;
