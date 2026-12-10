<?php
namespace Dao\Security;

if (version_compare(phpversion(), '7.4.0', '<')) {
        define('PASSWORD_ALGORITHM', 1);  //BCRYPT
} else {
    define('PASSWORD_ALGORITHM', '2y');  //BCRYPT
}
/*
usercod     varchar(20) PK
useremail   varchar(80)
username    varchar(80)
userpswd    varchar(128)
userfching  datetime
userpswdest char(3)
userpswdexp datetime
userest     char(3)
useractcod  varchar(128)
userpswdchg varchar(128)
usertipo    char(3)

 */

use Exception;

class Security extends \Dao\Table
{
    static public function getUsuarios($filter = "", $page = -1, $items = 0)
    {
        $sqlstr = "SELECT * FROM usuario";
        if ($filter !== "") {
            $sqlstr .= " WHERE " . $filter;
        }
        $sqlstr .= " ORDER BY usercod;";
        return self::obtenerRegistros($sqlstr, array());
    }

    static public function newUsuario($email, $password, $username = "John Doe", $estado = Estados::ACTIVO)
    {
        if (!\Utilities\Validators::IsValidEmail($email)) {
            throw new Exception("Correo no es válido");
        }
        if (!\Utilities\Validators::IsValidPassword($password)) {
            throw new Exception("Contraseña debe ser almenos 8 caracteres, 1 número, 1 mayúscula, 1 símbolo especial");
        }

        $newUser = self::_usuarioStruct();
        //Tratamiento de la Contraseña
        $hashedPassword = self::_hashPassword($password);

        unset($newUser["usercod"]);
        unset($newUser["userfching"]);
        unset($newUser["userpswdchg"]);

        $newUser["useremail"] = $email;
        $newUser["username"] = $username;
        $newUser["userpswd"] = $hashedPassword;
        $newUser["userpswdest"] = Estados::ACTIVO;
        $newUser["userpswdexp"] = date('Y-m-d', time() + 7776000);  //(3*30*24*60*60) (m d h mi s)
        $newUser["userest"] = $estado;
        $newUser["useractcod"] = hash("sha256", $email.time());
        $newUser["usertipo"] = UsuarioTipo::PUBLICO;

        $sqlIns = "INSERT INTO `usuario` (`usercod`, `useremail`, `username`, `userpswd`,
            `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`,
            `userpswdchg`, `usertipo`)
            VALUES
            (:usercod, :useremail, :username, :userpswd,
            now(), :userpswdest, :userpswdexp, :userest, :useractcod,
            now(), :usertipo);";

        return self::insertWithSequentialCode("usuario", "usercod", "CODUSU", $sqlIns, $newUser);

    }

    static public function getUsuarioByEmail($email)
    {
        $sqlstr = "SELECT * from `usuario` where `useremail` = :useremail ;";
        $params = array("useremail"=>$email);

        return self::obtenerUnRegistro($sqlstr, $params);
    }

    static private function _saltPassword($password)
    {
        return hash_hmac(
            "sha256",
            $password,
            \Utilities\Context::getContextByKey("PWD_HASH")
        );
    }

    static private function _hashPassword($password)
    {
        return password_hash(self::_saltPassword($password), PASSWORD_ALGORITHM);
    }

    static public function verifyPassword($raw_password, $hash_password)
    {
        return password_verify(
            self::_saltPassword($raw_password),
            $hash_password
        );
    }


    static private function _usuarioStruct()
    {
        return array(
            "usercod"      => "",
            "useremail"    => "",
            "username"     => "",
            "userpswd"     => "",
            "userfching"   => "",
            "userpswdest"  => "",
            "userpswdexp"  => "",
            "userest"      => "",
            "useractcod"   => "",
            "userpswdchg"  => "",
            "usertipo"     => "",
        );
    }

    static public function getFeature($fncod)
    {
        $sqlstr = "SELECT * from funciones where fncod=:fncod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("fncod"=>$fncod));
        return count($featuresList) > 0;
    }

    static public function addNewFeature($fncod, $fndsc, $fnest, $fntyp )
    {
        $sqlins = "INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`)
            VALUES (:fncod , :fndsc , :fnest , :fntyp );";

        return self::executeNonQuery(
            $sqlins,
            array(
                "fncod" => $fncod,
                "fndsc" => $fndsc,
                "fnest" => $fnest,
                "fntyp" => $fntyp
            )
        );
    }

    static public function getFeatureByUsuario($userCod, $fncod)
    {
        $sqlstr = "select * from
        funciones_roles a inner join roles_usuarios b on a.rolescod = b.rolescod
        inner join roles c on c.rolescod = b.rolescod
        inner join funciones d on d.fncod = a.fncod
        where a.fnrolest = 'ACT' and b.roleuserest='ACT' and c.rolesest='ACT'
        and d.fnest='ACT' and CAST(b.usercod AS CHAR) = CAST(:usercod AS CHAR)
        and a.fncod=:fncod limit 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod"=> $userCod,
                "fncod" => $fncod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRol($rolescod)
    {
        $sqlstr = "SELECT * from roles where rolescod=:rolescod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("rolescod" => $rolescod));
        return count($featuresList) > 0;
    }

    static public function addNewRol($rolescod, $rolesdsc, $rolesest)
    {
        $sqlins = "INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`)
        VALUES (:rolescod, :rolesdsc, :rolesest);";

        return self::executeNonQuery(
            $sqlins,
            array(
                "rolescod" => $rolescod,
                "rolesdsc" => $rolesdsc,
                "rolesest" => $rolesest
            )
        );
    }

    static public function isUsuarioInRol($userCod, $rolescod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.roleuserest='ACT' and CAST(b.usercod AS CHAR) = CAST(:usercod AS CHAR)
        and a.rolescod=:rolescod limit 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod,
                "rolescod" => $rolescod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRolesByUsuario($userCod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.roleuserest = 'ACT' and CAST(b.usercod AS CHAR) = CAST(:usercod AS CHAR);";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod
            )
        );
        return $resultados;
    }

    static public function removeRolFromUser($userCod, $rolescod)
    {
        $sqldel = "UPDATE roles_usuarios set roleuserest='INA' 
        where rolescod=:rolescod and CAST(usercod AS CHAR) = CAST(:usercod AS CHAR);";
        return self::executeNonQuery(
            $sqldel,
            array("rolescod"=>$rolescod, "usercod"=>$userCod)
        );
    }

    static public function removeFeatureFromRol($fncod, $rolescod)
    {
        $sqldel = "UPDATE funciones_roles set fnrolest='INA'
        where fncod=:fncod and rolescod=:rolescod;";
        return self::executeNonQuery(
            $sqldel,
            array("fncod" => $fncod, "rolescod" => $rolescod)
        );
    }

    static public function getAllRoles(bool $includeInactive = false)
    {
        $where = $includeInactive ? "" : " WHERE rolesest = 'ACT'";
        return self::obtenerRegistros(
            "SELECT * FROM roles" . $where . " ORDER BY rolescod;",
            array()
        );
    }

    static public function getUsuariosByRol($rolescod)
    {
        return self::obtenerRegistros(
            "SELECT u.`usercod`, u.`useremail`, u.`username` FROM roles_usuarios a
             INNER JOIN usuario u ON u.usercod = CAST(a.usercod AS CHAR)
             WHERE a.rolescod = :rolescod AND a.roleuserest = 'ACT'
             ORDER BY u.usercod;",
            array("rolescod" => $rolescod)
        );
    }

    static public function getAllFunciones($fntyp = "")
    {
        $sqlstr = "SELECT * FROM funciones WHERE fnest = 'ACT'";
        $params = array();
        if ($fntyp !== "") {
            $sqlstr .= " AND fntyp = :fntyp";
            $params["fntyp"] = $fntyp;
        }
        $sqlstr .= " ORDER BY fntyp, fncod;";
        return self::obtenerRegistros($sqlstr, $params);
    }

    static public function getFuncionesByRol($rolescod)
    {
        return self::obtenerRegistros(
            "SELECT a.`fncod`, b.`fndsc`, b.`fntyp` FROM funciones_roles a
             INNER JOIN funciones b ON b.fncod = a.fncod
             WHERE a.rolescod = :rolescod AND a.fnrolest = 'ACT' AND b.fnest = 'ACT'
             ORDER BY b.fntyp, a.fncod;",
            array("rolescod" => $rolescod)
        );
    }

    static public function roleUserCodeIsText(): bool
    {
        $column = self::obtenerUnRegistro(
            "SELECT DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'roles_usuarios' AND COLUMN_NAME = 'usercod'",
            []
        );
        return ($column["DATA_TYPE"] ?? "") === "varchar";
    }

    static public function addRolToUser($userCod, $rolescod)
    {
        if (!self::roleUserCodeIsText()) {
            return false;
        }

        return self::activateUserRole($userCod, $rolescod);
    }

    private static function activateUserRole($userCod, $rolescod)
    {
        return self::executeNonQuery(
            "INSERT INTO roles_usuarios (usercod, rolescod, roleuserest, roleuserfch)
             VALUES (:usercod, :rolescod, 'ACT', NOW())
             ON DUPLICATE KEY UPDATE roleuserest = 'ACT';",
            array("usercod" => $userCod, "rolescod" => $rolescod)
        );
    }

    static public function setRolesToUser($userCod, array $rolescod)
    {
        if (!self::roleUserCodeIsText()) {
            return false;
        }

        $conn = self::getConn();
        $conn->beginTransaction();
        try {
            // Serializa las ediciones simultáneas, incluso si el usuario aún no tiene roles.
            $usuario = self::obtenerUnRegistro(
                "SELECT usercod FROM usuario WHERE usercod = :usercod FOR UPDATE",
                ["usercod" => $userCod],
                $conn
            );
            if (!$usuario) {
                $conn->rollBack();
                return false;
            }
            self::executeNonQuery(
                "UPDATE roles_usuarios SET roleuserest = 'INA' WHERE usercod = :usercod;",
                ["usercod" => $userCod],
                $conn
            );
            foreach ($rolescod as $rol) {
                self::activateUserRole($userCod, $rol);
            }
            $conn->commit();
            return true;
        } catch (\Throwable $error) {
            $conn->rollBack();
            throw $error;
        }
    }

    static public function addFeatureToRol($fncod, $rolescod)
    {
        return self::executeNonQuery(
            "INSERT INTO funciones_roles (rolescod, fncod, fnrolest)
             VALUES (:rolescod, :fncod, 'ACT')
             ON DUPLICATE KEY UPDATE fnrolest = 'ACT';",
            array("fncod" => $fncod, "rolescod" => $rolescod)
        );
    }

    static public function setFuncionesToRol($rolescod, array $fncod)
    {
        self::executeNonQuery(
            "UPDATE funciones_roles SET fnrolest = 'INA' WHERE rolescod = :rolescod;",
            array("rolescod" => $rolescod)
        );
        foreach ($fncod as $funcion) {
            self::addFeatureToRol($funcion, $rolescod);
        }
        return true;
    }

    static public function getUnAssignedRoles($userCod)
    {
        return self::obtenerRegistros(
            "SELECT a.* FROM roles a
             LEFT JOIN roles_usuarios b
                ON b.rolescod = a.rolescod AND CAST(b.usercod AS CHAR) = CAST(:usercod AS CHAR) AND b.roleuserest = 'ACT'
             WHERE a.rolesest = 'ACT' AND b.rolescod IS NULL;",
            array("usercod" => $userCod)
        );
    }

    static public function getUnAssignedFeatures($rolescod)
    {
        return self::obtenerRegistros(
            "SELECT a.* FROM funciones a
             LEFT JOIN funciones_roles b
                ON b.fncod = a.fncod AND b.rolescod = :rolescod AND b.fnrolest = 'ACT'
             WHERE a.fnest = 'ACT' AND b.fncod IS NULL;",
            array("rolescod" => $rolescod)
        );
    }

    static public function getUsuarioByCod($userCod)
    {
        return self::obtenerUnRegistro(
            "SELECT * FROM usuario WHERE usercod = :usercod;",
            array("usercod" => $userCod)
        );
    }

    static public function emailExists($email, $excludeCod = "")
    {
        $resultados = self::obtenerRegistros(
            "SELECT usercod FROM usuario WHERE useremail = :useremail AND usercod <> :usercod;",
            array("useremail" => $email, "usercod" => $excludeCod)
        );
        return count($resultados) > 0;
    }

    static public function updateUsuario($userCod, $email, $username, $estado, $password = "")
    {
        $params = array(
            "usercod" => $userCod,
            "useremail" => $email,
            "username" => $username,
            "userest" => $estado
        );
        $sqlstr = "UPDATE usuario SET useremail = :useremail, username = :username, userest = :userest";
        if ($password !== "") {
            $sqlstr .= ", userpswd = :userpswd";
            $params["userpswd"] = self::_hashPassword($password);
        }
        $sqlstr .= " WHERE usercod = :usercod;";
        return self::executeNonQuery($sqlstr, $params);
    }

    static public function updateRol($rolescod, $rolesdsc, $rolesest)
    {
        return self::executeNonQuery(
            "UPDATE roles SET rolesdsc = :rolesdsc, rolesest = :rolesest WHERE rolescod = :rolescod;",
            array("rolescod" => $rolescod, "rolesdsc" => $rolesdsc, "rolesest" => $rolesest)
        );
    }
    private function __construct()
    {
    }
    private function __clone()
    {
    }
}


?>
