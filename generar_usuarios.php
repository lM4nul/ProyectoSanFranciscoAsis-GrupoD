<?php
// Script para generar usuarios de prueba con contraseñas
// Ejecuta este script desde el navegador: http://localhost/ProyectoSanFranciscoAsis-GrupoD/generar_usuarios.php

require_once 'vendor/autoload.php';
require_once 'src/Dao/Dao.php';
require_once 'src/Dao/Table.php';
require_once 'src/Dao/Security/Security.php';
require_once 'src/Dao/Security/Estados.php';
require_once 'src/Dao/Security/UsuarioTipo.php';
require_once 'src/Utilities/Context.php';
require_once 'src/Utilities/Validators.php';

use Dao\Security\Security as SecurityDao;

// Cargar configuración
$configFile = __DIR__ . '/parameters.env';
if (file_exists($configFile)) {
    $lines = file($configFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            \Utilities\Context::setContextByKey(trim($key), trim($value));
        }
    }
}

// Usuarios a crear
$usuarios = [
    [
        'email' => 'admin@clinica.com',
        'username' => 'Administrador',
        'password' => 'Admin123@',
        'rol' => 'ADM'
    ],
    [
        'email' => 'inventario@clinica.com',
        'username' => 'Encargado Inventario',
        'password' => 'Inventario123@',
        'rol' => 'INV'
    ],
    [
        'email' => 'consultor@clinica.com',
        'username' => 'Consultor',
        'password' => 'Consultor123@',
        'rol' => 'CONS'
    ]
];

echo "<h1>Generación de Usuarios de Prueba</h1>";
echo "<pre>";

foreach ($usuarios as $usuario) {
    echo "\n=== Creando usuario: {$usuario['email']} ===\n";

    try {
        // Verificar si el usuario ya existe
        $existente = SecurityDao::getUsuarioByEmail($usuario['email']);

        if ($existente) {
            echo "El usuario ya existe. Actualizando...\n";
            // Actualizar contraseña y estado
            SecurityDao::updateUsuario(
                $existente['usercod'],
                $usuario['email'],
                $usuario['username'],
                'ACT',
                $usuario['password']
            );
            $usercod = $existente['usercod'];
        } else {
            echo "Creando nuevo usuario...\n";
            // Crear nuevo usuario
            SecurityDao::newUsuario(
                $usuario['email'],
                $usuario['password'],
                $usuario['username'],
                'ACT'
            );
            // Obtener el usercod del usuario recién creado
            $nuevo = SecurityDao::getUsuarioByEmail($usuario['email']);
            $usercod = $nuevo['usercod'];
        }

        // Asignar rol
        echo "Asignando rol: {$usuario['rol']}...\n";
        SecurityDao::setRolesToUser($usercod, [$usuario['rol']]);

        echo "✓ Usuario creado/actualizado exitosamente\n";
        echo "  Email: {$usuario['email']}\n";
        echo "  Contraseña: {$usuario['password']}\n";
        echo "  Rol: {$usuario['rol']}\n";

    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Resumen ===\n";
echo "Usuarios creados/actualizados:\n";
foreach ($usuarios as $usuario) {
    echo "- {$usuario['email']} / {$usuario['password']} (Rol: {$usuario['rol']})\n";
}

echo "\n</pre>";
echo "<p><a href='index.php?page=Sec-Login'>Ir al Login</a></p>";
?>
