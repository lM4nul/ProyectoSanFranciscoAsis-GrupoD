<?php

namespace Utilities;

class Validators {

    static public function IsEmpty($valor)
    {
        return preg_match("/^\s*$/", $valor) && true;
    }

    static public function IsValidEmail($valor)
    {
        return is_string($valor) && strlen($valor) <= 80 && filter_var($valor, FILTER_VALIDATE_EMAIL) !== false;
    }

    static public function IsValidPassword($valor){
        return preg_match("/^(?=.*\d)(?=.*[A-Z])(?=.*[a-z])(?=.*[^\w\d\s:])([^\s]){8,32}$/", $valor) && true;
    }

    static public function GetPasswordRequirements(){
        return "La contraseña debe tener: mínimo 8 caracteres, 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial (ej: !@#$%^&*)";
    }

    private function __construct()
    {
        
    }
    private function __clone()
    {
        
    }
}

?>
