<?php

namespace Utilities;

use Dao\Security\Security as DaoSecurity;
class Security {
    private function __construct()
    {
        
    }
    private function __clone()
    {
        
    }
    public static function logout()
    {
        unset($_SESSION["login"], $_SESSION["CHECKOUT_XSRF_TOKEN"], $_SESSION["orderid"], $_SESSION["checkout_order"], $_SESSION["checkout_last_ventacod"]);
    }
    public static function login($userId, $userName, $userEmail)
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION["CHECKOUT_XSRF_TOKEN"], $_SESSION["orderid"], $_SESSION["checkout_order"], $_SESSION["checkout_last_ventacod"]);
        $_SESSION["login"] = array(
            "isLogged" => true,
            "userId" => $userId,
            "userName" => $userName,
            "userEmail" => $userEmail
        );
    }
    public static function isLogged():bool
    {
        return isset($_SESSION["login"]) && $_SESSION["login"]["isLogged"];
    }
    public static function canShop(): bool
    {
        if (!self::isLogged()) {
            return false;
        }
        $userId = self::getUserId();
        return self::isInRol($userId, "ADM") ||
            (!self::isInRol($userId, "INV") && !self::isInRol($userId, "CONS"));
    }

    public static function getUser()
    {
        if (isset($_SESSION["login"])) {
            return $_SESSION["login"];
        }
        return false;
    }
    public static function getUserId(): string
    {
        if (isset($_SESSION["login"])) {
            return (string) $_SESSION["login"]["userId"];
        }
        return "";
    }
    public static function isAuthorized($userId, $function, $type = 'FNC'):bool
    {
        if (\Utilities\Context::getContextByKey("DEVELOPMENT") == "1") {
            $functionInDb = DaoSecurity::getFeature($function);
            if (!$functionInDb) {
                DaoSecurity::addNewFeature($function, $function, "ACT", $type);
            }
        }
        return DaoSecurity::getFeatureByUsuario($userId, $function);
    }
    public static function isInRol($userId, $rol):bool
    {
        if (\Utilities\Context::getContextByKey("DEVELOPMENT") == "1") {
            $rolInDb = DaoSecurity::getRol($rol);
            if (!$rolInDb) {
                DaoSecurity::addNewRol($rol, $rol, "ACT");
            }
        }
        return DaoSecurity::isUsuarioInRol($userId, $rol);
    }
}
