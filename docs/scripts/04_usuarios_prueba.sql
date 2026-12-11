USE clinica;

INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('admin@clinica.com', 'Administrador', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('admin@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('inventario@clinica.com', 'Encargado Inventario', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('inventario@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('consultor@clinica.com', 'Consultor', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('consultor@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

-- Permisos de las cuentas de inventario y consulta instaladas por este script.
INSERT INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch)
SELECT usuario.usercod, roles.rolescod, 'ACT', NOW()
FROM usuario
INNER JOIN roles ON roles.rolescod = CASE usuario.useremail
    WHEN 'inventario@clinica.com' THEN 'INV'
    WHEN 'consultor@clinica.com' THEN 'CONS'
END
ON DUPLICATE KEY UPDATE roleuserest = 'ACT';
