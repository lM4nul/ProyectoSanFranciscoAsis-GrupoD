USE clinica;

-- Ejecutar después de convertir usuario.usercod a CODUSU-XXXX.
DROP PROCEDURE IF EXISTS migrar_codigos_roles_usuario;
DELIMITER //
CREATE PROCEDURE migrar_codigos_roles_usuario()
BEGIN
    DECLARE charset_usuario VARCHAR(64);
    DECLARE collation_usuario VARCHAR(64);
    DECLARE fk_checks_anterior INT DEFAULT @@SESSION.FOREIGN_KEY_CHECKS;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET SESSION FOREIGN_KEY_CHECKS = fk_checks_anterior;
        RESIGNAL;
    END;

    SELECT CHARACTER_SET_NAME, COLLATION_NAME INTO charset_usuario, collation_usuario
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuario'
      AND COLUMN_NAME = 'usercod' AND DATA_TYPE = 'varchar';

    IF charset_usuario IS NULL
        OR EXISTS (SELECT 1 FROM usuario WHERE usercod NOT REGEXP '^CODUSU-[0-9]{4,13}$') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'usuario.usercod debe contener códigos CODUSU antes de migrar los roles';
    END IF;

    SET SESSION FOREIGN_KEY_CHECKS = 0;
    SET @ddl_roles_usuario = CONCAT(
        'ALTER TABLE roles_usuarios MODIFY COLUMN usercod VARCHAR(20) CHARACTER SET ',
        charset_usuario, ' COLLATE ', collation_usuario, ' NOT NULL'
    );
    PREPARE ddl_roles FROM @ddl_roles_usuario;
    EXECUTE ddl_roles;
    DEALLOCATE PREPARE ddl_roles;

    -- Solo migrar códigos numéricos con una cuenta identificable. El 0 no
    -- identifica una cuenta y se conserva para revisar las asignaciones previas.
    UPDATE roles_usuarios r
    INNER JOIN usuario u
        ON r.usercod = TRIM(LEADING '0' FROM SUBSTRING(u.usercod, 8))
    SET r.usercod = u.usercod
    WHERE r.usercod REGEXP '^[1-9][0-9]*$';

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'roles_usuarios'
          AND COLUMN_NAME = 'usercod' AND REFERENCED_TABLE_SCHEMA = DATABASE()
          AND REFERENCED_TABLE_NAME = 'usuario' AND REFERENCED_COLUMN_NAME = 'usercod'
    ) THEN
        ALTER TABLE roles_usuarios ADD CONSTRAINT usuario_rol_key
            FOREIGN KEY (usercod) REFERENCES usuario (usercod);
    END IF;

    SET SESSION FOREIGN_KEY_CHECKS = fk_checks_anterior;
END//
DELIMITER ;
CALL migrar_codigos_roles_usuario();
DROP PROCEDURE migrar_codigos_roles_usuario;

SELECT r.usercod, r.rolescod, r.roleuserest
FROM roles_usuarios r
LEFT JOIN usuario u ON u.usercod = r.usercod
WHERE u.usercod IS NULL;
