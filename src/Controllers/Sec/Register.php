<?php

namespace Controllers\Sec;

use Controllers\PublicController;
use \Utilities\Validators;
use Exception;

class Register extends PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail ="";
    private $errorPswd = "";
    private $hasErrors = false;

    public function run() :void
    {

        if ($this->isPostBack()) {
            $this->txtEmail = trim(is_string($_POST["txtEmail"] ?? null) ? $_POST["txtEmail"] : "");
            $this->txtPswd = is_string($_POST["txtPswd"] ?? null) ? $_POST["txtPswd"] : "";
            if (!(Validators::IsValidEmail($this->txtEmail))) {
                $this->errorEmail = "El correo no tiene el formato adecuado";
                $this->hasErrors = true;
            }
            if (!Validators::IsValidPassword($this->txtPswd)) {
                $this->errorPswd = "La contraseña debe tener al menos 8 caracteres una mayúscula, un número y un caracter especial.";
                $this->hasErrors = true;
            }

            if (!$this->hasErrors) {
                try{
                    if (\Dao\Security\Security::emailExists($this->txtEmail, "")) {
                        $this->errorEmail = "Ya existe una cuenta con ese correo.";
                    } elseif (\Dao\Security\Security::newUsuario($this->txtEmail, $this->txtPswd)) {
                        \Utilities\Site::redirectToWithMsg("index.php?page=Sec_Login", "Usuario registrado. Ya puedes iniciar sesión.");
                    } else {
                        $this->errorEmail = "No fue posible registrar la cuenta.";
                    }
                } catch (\PDOException $error) {
                    if ($error->getCode() !== "23000") {
                        throw $error;
                    }
                    $this->errorEmail = "Ya existe una cuenta con ese correo.";
                }
            }
        }
        $this->txtEmail = htmlspecialchars($this->txtEmail, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
        $viewData = get_object_vars($this);
        unset($viewData["txtPswd"]);
        \Views\Renderer::render("security/sigin", $viewData);
    }
}
