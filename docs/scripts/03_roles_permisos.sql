USE clinica;

INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`) VALUES
    ('ADM', 'Administrador', 'ACT'),
    ('INV', 'Encargado de inventario', 'ACT'),
    ('CONS', 'Consultor (solo lectura)', 'ACT')
ON DUPLICATE KEY UPDATE `rolesdsc` = VALUES(`rolesdsc`), `rolesest` = 'ACT';

INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Menu_PaymentCheckout', 'Catalogo y compras', 'ACT', 'MNU'),
    ('Menu_Productos', 'Productos', 'ACT', 'MNU'),
    ('Menu_Categorias', 'Categorias', 'ACT', 'MNU'),
    ('Menu_Carretilla', 'Carretilla', 'ACT', 'MNU'),
    ('Menu_Usuarios', 'Usuarios', 'ACT', 'MNU'),
    ('Menu_Roles', 'Roles', 'ACT', 'MNU'),
    ('Menu_Reportes', 'Reporteria de ventas', 'ACT', 'MNU'),
    ('Controllers\\Mnt\\Categorias\\CategoriaList', 'Listar categorias', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Categorias\\CategoriaForm', 'Editar categorias', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Productos\\ProductoList', 'Listar productos', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Productos\\ProductoForm', 'Editar productos', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Usuarios\\UsuarioList', 'Listar usuarios', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Usuarios\\UsuarioForm', 'Editar usuarios', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Roles\\RolList', 'Listar roles', 'ACT', 'CTR'),
    ('Controllers\\Mnt\\Roles\\RolForm', 'Editar roles', 'ACT', 'CTR'),
    ('Controllers\\Rpts\\Ventas', 'Reporteria de ventas', 'ACT', 'CTR'),
    ('INV_EDIT', 'Modificar inventario', 'ACT', 'FNC'),
    ('USR_EDIT', 'Modificar usuarios y roles', 'ACT', 'FNC'),
    ('ROL_EDIT', 'Modificar roles y permisos', 'ACT', 'FNC')
ON DUPLICATE KEY UPDATE `fndsc` = VALUES(`fndsc`), `fnest` = 'ACT', `fntyp` = VALUES(`fntyp`);

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`) VALUES
    ('ADM', 'Menu_PaymentCheckout', 'ACT'),
    ('ADM', 'Menu_Productos', 'ACT'),
    ('ADM', 'Menu_Categorias', 'ACT'),
    ('ADM', 'Menu_Carretilla', 'ACT'),
    ('ADM', 'Menu_Usuarios', 'ACT'),
    ('ADM', 'Menu_Roles', 'ACT'),
    ('ADM', 'Menu_Reportes', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Categorias\\CategoriaList', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Categorias\\CategoriaForm', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Productos\\ProductoList', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Productos\\ProductoForm', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Usuarios\\UsuarioList', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Usuarios\\UsuarioForm', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Roles\\RolList', 'ACT'),
    ('ADM', 'Controllers\\Mnt\\Roles\\RolForm', 'ACT'),
    ('ADM', 'Controllers\\Rpts\\Ventas', 'ACT'),
    ('ADM', 'INV_EDIT', 'ACT'),
    ('ADM', 'USR_EDIT', 'ACT'),
    ('ADM', 'ROL_EDIT', 'ACT')
ON DUPLICATE KEY UPDATE `fnrolest` = 'ACT';

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`) VALUES
    ('INV', 'Menu_PaymentCheckout', 'ACT'),
    ('INV', 'Menu_Productos', 'ACT'),
    ('INV', 'Menu_Categorias', 'ACT'),
    ('INV', 'Controllers\\Mnt\\Categorias\\CategoriaList', 'ACT'),
    ('INV', 'Controllers\\Mnt\\Categorias\\CategoriaForm', 'ACT'),
    ('INV', 'Controllers\\Mnt\\Productos\\ProductoList', 'ACT'),
    ('INV', 'Controllers\\Mnt\\Productos\\ProductoForm', 'ACT'),
    ('INV', 'INV_EDIT', 'ACT')
ON DUPLICATE KEY UPDATE `fnrolest` = 'ACT';

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`) VALUES
    ('CONS', 'Menu_PaymentCheckout', 'ACT'),
    ('CONS', 'Menu_Productos', 'ACT'),
    ('CONS', 'Menu_Categorias', 'ACT'),
    ('CONS', 'Menu_Usuarios', 'ACT'),
    ('CONS', 'Menu_Roles', 'ACT'),
    ('CONS', 'Menu_Reportes', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Categorias\\CategoriaList', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Categorias\\CategoriaForm', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Productos\\ProductoList', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Productos\\ProductoForm', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Usuarios\\UsuarioList', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Usuarios\\UsuarioForm', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Roles\\RolList', 'ACT'),
    ('CONS', 'Controllers\\Mnt\\Roles\\RolForm', 'ACT'),
    ('CONS', 'Controllers\\Rpts\\Ventas', 'ACT')
ON DUPLICATE KEY UPDATE `fnrolest` = 'ACT';

INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`)
SELECT usercod, CASE useremail
    WHEN 'inventario@clinica.com' THEN 'INV'
    WHEN 'consultor@clinica.com' THEN 'CONS'
END, 'ACT', NOW()
FROM usuario WHERE useremail IN ('inventario@clinica.com', 'consultor@clinica.com')
ON DUPLICATE KEY UPDATE `roleuserest` = 'ACT';

SET FOREIGN_KEY_CHECKS = 0;
UPDATE `funciones` SET `fncod` = REPLACE(`fncod`, CHAR(92,92), CHAR(92)) WHERE `fntyp` = 'CTR';
UPDATE `funciones_roles` SET `fncod` = REPLACE(`fncod`, CHAR(92,92), CHAR(92)) WHERE `fncod` LIKE 'Controllers%';
SET FOREIGN_KEY_CHECKS = 1;
