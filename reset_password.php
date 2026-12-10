<?php
// Script para restablecer la contraseña de un usuario existente
// Acceso: http://localhost/ProyectoSanFranciscoAsis-GrupoD/reset_password.php

require_once 'vendor/autoload.php';
require_once 'src/Dao/Dao.php';
require_once 'src/Dao/Table.php';
require_once 'src/Dao/Security/Security.php';
require_once 'src/Dao/Security/Estados.php';
require_once 'src/Dao/Security/UsuarioTipo.php';
require_once 'src/Utilities/Context.php';
require_once 'src/Utilities/Validators.php';

use Dao\Security\Security as SecurityDao;

$configFile = __DIR__ . '/parameters.env';
if (file_exists($configFile)) {
    $lines = file($configFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            \Utilities\Context::setContext(trim($key), trim($value));
        }
    }
}

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    if (\Utilities\Validators::IsEmpty($email)) {
        $error = "Debe ingresar un correo electrónico";
    } elseif (!\Utilities\Validators::IsValidEmail($email)) {
        $error = "El correo no tiene un formato válido";
    } elseif (\Utilities\Validators::IsEmpty($newPassword)) {
        $error = "Debe ingresar una contraseña";
    } elseif (!\Utilities\Validators::IsValidPassword($newPassword)) {
        $error = \Utilities\Validators::GetPasswordRequirements();
    } else {
        $usuario = SecurityDao::getUsuarioByEmail($email);
        if (!$usuario) {
            $error = "Usuario no encontrado";
        } else {
            $result = SecurityDao::updateUsuario($usuario['usercod'], $usuario['useremail'], $usuario['username'], $usuario['userest'], $newPassword);
            if ($result) {
                $message = "Contraseña actualizada para: $email";
                $u2 = SecurityDao::getUsuarioByEmail($email);
                if (SecurityDao::verifyPassword($newPassword, $u2['userpswd'])) {
                    $message .= " (verificada)";
                }
            } else {
                $error = "Error al actualizar";
            }
        }
    }
}

$usuarios = SecurityDao::getUsuarios();
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Reset Contraseña</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f4f4;padding:20px}
.container{max-width:500px;margin:0 auto;background:#fff;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1)}
h1{color:#333;margin-bottom:20px}
.form-group{margin-bottom:15px}
label{display:block;margin-bottom:5px;font-weight:bold;color:#555}
input,select{width:100%;padding:10px;border:1px solid #ddd;border-radius:4px;font-size:16px}
button{background:#28a745;color:#fff;border:none;padding:12px 25px;font-size:16px;border-radius:4px;cursor:pointer;width:100%}
button:hover{background:#218838}
.alert{padding:12px;border-radius:4px;margin-bottom:15px}
.alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.alert-danger{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
a.back{display:block;margin-top:20px;color:#007bff;text-decoration:none}
.req{font-size:12px;color:#666;margin-top:5px}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{padding:8px;border:1px solid #ddd;text-align:left}
th{background:#f8f9fa}
</style>
</head><body>
<div class="container">
<h1>Reset de Contraseña</h1>
<?php if($message): ?><div class="alert alert-success"><?=htmlspecialchars($message)?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
<form method="POST">
<div class="form-group"><label>Usuario / Correo</label>
<select name="email" required><option value="">-- Seleccione --</option>
<?php foreach($usuarios as $u): ?><option value="<?=htmlspecialchars($u['useremail'])?>"><?=htmlspecialchars($u['useremail'])?> - <?=htmlspecialchars($u['username'])?>(<?=htmlspecialchars($u['userest'])?>)</option><?php endforeach; ?>
</select></div>
<div class="form-group"><label>Nueva contraseña</label>
<input type="password" name="new_password" required placeholder="8+ chars, 1 mayúscula, 1 número, 1 especial"><div class="req">Req: 8+ chars, 1 mayúscula, 1 minúscula, 1 número, 1 especial (!@#$%^&*)</div></div>
<button type="submit">Actualizar Contraseña</button>
</form>
<a href="index.php?page=Sec-Login" class="back">Ir al Login</a>
<table><thead><tr><th>Correo</th><th>Nombre</th><th>Estado</th><th>Rol</th></tr></thead><tbody>
<?php foreach($usuarios as $u): $roles=[]; foreach(SecurityDao::getRolesByUsuario(intval($u['usercod'])) as $r){$roles[]=$r['rolescod'];} $rt=count($roles)>0?implode(', ',$roles):'Sin rol'; ?>
<tr><td><?=htmlspecialchars($u['useremail'])?></td><td><?=htmlspecialchars($u['username'])?></td><td><?=htmlspecialchars($u['userest'])?></td><td><?=htmlspecialchars($rt)?></td></tr>
<?php endforeach; ?>
</tbody></table>
</div></body></html>