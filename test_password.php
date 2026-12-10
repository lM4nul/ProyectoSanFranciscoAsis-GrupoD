<?php
// Script para probar cambio de contraseña de un usuario existente
// http://localhost/ProyectoSanFranciscoAsis-GrupoD/test_password.php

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

$email = $_GET['email'] ?? 'inventario@clinica.com';
$newPassword = $_GET['password'] ?? 'Inventario123@';

echo "<h1>Prueba de Cambio de Contraseña</h1>";
echo "<pre>";

// Obtener usuario
$usuario = SecurityDao::getUsuarioByEmail($email);

if (!$usuario) {
    echo "❌ Usuario no encontrado: $email\n";
    echo "</pre>";
    echo "<p><a href='index.php?page=Mnt-Usuarios-UsuarioList'>Ver lista de usuarios</a></p>";
    exit;
}

echo "✓ Usuario encontrado:\n";
echo "  Email: {$usuario['useremail']}\n";
echo "  Nombre: {$usuario['username']}\n";
echo "  Estado: {$usuario['userest']}\n";
echo "  Código: {$usuario['usercod']}\n\n";

// Validar nueva contraseña
if (!\Utilities\Validators::IsValidPassword($newPassword)) {
    echo "❌ La nueva contraseña no cumple con los requisitos:\n";
    echo "  " . \Utilities\Validators::GetPasswordRequirements() . "\n";
    echo "</pre>";
    exit;
}

echo "✓ La contraseña cumple con los requisitos\n\n";

// Actualizar contraseña
echo "Actualizando contraseña...\n";
$result = SecurityDao::updateUsuario(
    $usuario['usercod'],
    $usuario['useremail'],
    $usuario['username'],
    $usuario['userest'],
    $newPassword
);

if ($result) {
    echo "✓ Contraseña actualizada exitosamente\n\n";

    // Verificar que se puede loguear
    echo "Verificando login...\n";
    $usuarioActualizado = SecurityDao::getUsuarioByEmail($email);
    $verificacion = SecurityDao::verifyPassword($newPassword, $usuarioActualizado['userpswd']);

    if ($verificacion) {
        echo "✓ Verificación de contraseña exitosa\n\n";
        echo "=== CREDENCIALES PARA LOGIN ===\n";
        echo "Email: $email\n";
        echo "Contraseña: $newPassword\n";
        echo "===============================\n\n";
        echo "<a href='index.php?page=Sec-Login'>Ir al Login</a>\n";
    } else {
        echo "❌ Error: La verificación de contraseña falló\n";
        echo "Esto indica un problema con el hash de la contraseña\n";
    }
} else {
    echo "❌ Error al actualizar la contraseña\n";
}

echo "</pre>";
?>
