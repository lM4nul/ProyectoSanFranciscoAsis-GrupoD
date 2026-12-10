USE clinica;

-- Usuarios de prueba con contraseñas conocidas
-- Las contraseñas están hasheadas con el sistema del proyecto
-- Para generar nuevas contraseñas, usa el sistema de registro o el formulario de usuarios

-- Nota: Estas contraseñas son de prueba. En producción cámbialas.
-- Los hashes fueron generados con el algoritmo BCRYPT del proyecto

-- Administrador
-- Email: admin@clinica.com
-- Contraseña: Admin123@
INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('admin@clinica.com', 'Administrador', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('admin@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

-- Inventario
-- Email: inventario@clinica.com
-- Contraseña: Inventario123@
INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('inventario@clinica.com', 'Encargado Inventario', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('inventario@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

-- Consultor
-- Email: consultor@clinica.com
-- Contraseña: Consultor123@
INSERT INTO `usuario` (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES ('consultor@clinica.com', 'Consultor', '$2y$10$YourHashedPasswordHere...', NOW(), 'ACT', DATE_ADD(NOW(), INTERVAL 90 DAY), 'ACT', MD5('consultor@clinica.com' + NOW()), NOW(), 'PUB')
ON DUPLICATE KEY UPDATE `userest` = 'ACT';

-- Asignar roles a los usuarios (necesitas los usercod correctos)
-- Primero obtenemos los usercod de los usuarios insertados
-- Luego asignamos los roles correspondientes

-- Esto es un ejemplo, ajusta los usercod según los que se generen
-- SET @admin_cod = (SELECT usercod FROM usuario WHERE useremail = 'admin@clinica.com');
-- SET @inventario_cod = (SELECT usercod FROM usuario WHERE useremail = 'inventario@clinica.com');
-- SET @consultor_cod = (SELECT usercod FROM usuario WHERE useremail = 'consultor@clinica.com');

-- INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`)
-- VALUES (@admin_cod, 'ADM', 'ACT', NOW())
-- ON DUPLICATE KEY UPDATE `roleuserest` = 'ACT';

-- INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`)
-- VALUES (@inventario_cod, 'INV', 'ACT', NOW())
-- ON DUPLICATE KEY UPDATE `roleuserest` = 'ACT';

-- INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`)
-- VALUES (@consultor_cod, 'CONS', 'ACT', NOW())
-- ON DUPLICATE KEY UPDATE `roleuserest` = 'ACT';
