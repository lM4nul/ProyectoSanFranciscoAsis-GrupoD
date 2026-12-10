<?php

use Dao\Dao;
use Dao\Security\Estados;
use Dao\Security\Security;
use Utilities\Site;
use Utilities\Validators;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$password = getenv('ADMIN_INITIAL_PASSWORD');
if ($password === false || $password === '') {
    fwrite(STDERR, "Indica la contraseña local en ADMIN_INITIAL_PASSWORD. Consulta el README.\n");
    exit(1);
}

require __DIR__ . '/vendor/autoload.php';
chdir(__DIR__);

$email = 'jimmyferc10@gmail.com';
$connection = null;
try {
    Site::configure();
    $connection = Dao::getConn();
    $connection->beginTransaction();
    $role = $connection->query("SELECT rolesest FROM roles WHERE rolescod = 'ADM' FOR UPDATE")->fetchColumn();
    if ($role !== Estados::ACTIVO) {
        throw new DomainException('El rol ADM debe estar activo. Revisa docs/scripts/03_roles_permisos.sql.');
    }

    $user = Security::getUsuarioByEmail($email);
    if (!$user) {
        if (!Validators::IsValidPassword($password)) {
            throw new DomainException('Usa de 8 a 32 caracteres, con mayúscula, minúscula, número y símbolo.');
        }
        if (!Security::newUsuario($email, $password, 'Administrador')) {
            throw new RuntimeException('No se pudo crear la cuenta.');
        }
        $user = Security::getUsuarioByEmail($email);
    } elseif ($user['userest'] !== Estados::ACTIVO || !Security::verifyPassword($password, $user['userpswd'])) {
        throw new DomainException('La cuenta ya existe. Debe estar activa y debes ingresar su contraseña actual.');
    }

    $grant = $connection->prepare(
        "INSERT INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch)
         VALUES (:usercod, 'ADM', 'ACT', NOW())
         ON DUPLICATE KEY UPDATE roleuserest = 'ACT'"
    );
    $grant->execute(['usercod' => $user['usercod']]);
    $connection->commit();
    echo "Cuenta administradora activa: $email\n";
} catch (Throwable $error) {
    if ($connection && $connection->inTransaction()) {
        $connection->rollBack();
    }
    $message = $error instanceof DomainException
        ? $error->getMessage()
        : 'No se pudo configurar la cuenta. Revisa parameters.env y que el esquema esté instalado.';
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}
