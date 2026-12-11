<?php

namespace Controllers\Mnt\Usuarios;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Utilities\Site;
use Utilities\Validators;
use Views\Renderer;

const USUARIO_FORM_VIEW = "mnt/usuarios/usuarioForm";
const USUARIO_FORM_LIST_URL = "index.php?page=Mnt-Usuarios-UsuarioList";
const USUARIO_FORM_XSF_SEED = "0e1c6a4b-usuarios-xsrf";

class UsuarioForm extends PrivateController
{
    private $usercod = "";
    private $useremail = "";
    private $username = "";
    private $userpswd = "";
    private $userest = "ACT";
    private $rolesSeleccionados = array();
    private $mode = "INS";
    private $xsfToken = "";
    private $error = "";
    private $passwordError = "";


    public function run(): void
    {
        $this->getQueryParams();
        if ($this->mode !== "DSP" && (!$this->isFeatureAutorized("USR_EDIT") ||
            !\Utilities\Security::isInRol(\Utilities\Security::getUserId(), "ADM"))) {
            throw new \Controllers\PrivateNoAuthException();
        }
        if ($this->isPostBack()) {
            if (!$this->isFeatureAutorized("USR_EDIT")) {
                throw new \Controllers\PrivateNoAuthException();
            }
            $this->getPostBody();
            if ($this->validate() && $this->save()) {
                return;
            }
        }
        Renderer::render(USUARIO_FORM_VIEW, $this->prepareViewData());
    }

    private function xss(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    private function fail(string $error, bool $redirect = false): void
    {
        $this->error = $error;
        if ($redirect) {
            Site::redirectToWithMsg(USUARIO_FORM_LIST_URL, $error);
        }
    }

    private function getQueryParams(): void
    {
        $this->mode = $_GET["mode"] ?? "INS";
        if (!in_array($this->mode, array("INS", "UPD", "DSP"), true)) {
            $this->fail("Modo no válido para este formulario", true);
        }
        if ($this->mode === "INS") {
            return;
        }
        $this->usercod = (string) ($_GET["usercod"] ?? "");
        $row = SecurityDao::getUsuarioByCod($this->usercod);
        if (!$row) {
            $this->fail("El usuario no existe", true);
        }
        $this->useremail = $this->xss($row["useremail"] ?? "");
        $this->username = $this->xss($row["username"] ?? "");
        $this->userest = $this->xss($row["userest"] ?? "ACT");
        foreach (SecurityDao::getRolesByUsuario($this->usercod) as $rol) {
            $this->rolesSeleccionados[] = $rol["rolescod"];
        }
    }

    private function getPostBody(): void
    {
        $token = $_POST["xsftoken"] ?? "";
        $expected = hash("sha256", USUARIO_FORM_XSF_SEED . session_id());
        if ($token !== $expected) {
            $this->fail("Solicitud inválida. Intente de nuevo.", true);
        }
        $this->mode = $_POST["mode"] ?? "INS";
        if (!in_array($this->mode, ["INS", "UPD"], true)) {
            $this->fail("Modo no válido para guardar usuarios", true);
        }
        $this->usercod = (string) ($_POST["usercod"] ?? $_GET["usercod"] ?? "");
        $this->useremail = $this->xss($_POST["txtEmail"] ?? "");
        $this->username = $this->xss($_POST["txtUsername"] ?? "");
        $this->userpswd = $_POST["txtPswd"] ?? "";
        $this->userest = $_POST["userest"] ?? "ACT";
        $this->rolesSeleccionados = $_POST["roles"] ?? array();
    }

    private function validate(): bool
    {
        if ($this->error !== "") {
            return false;
        }
        if (!Validators::IsValidEmail($this->useremail)) {
            $this->fail("El correo no tiene el formato adecuado");
            return false;
        }
        if (Validators::IsEmpty($this->username)) {
            $this->fail("El nombre del usuario es requerido");
            return false;
        }
        if (!in_array($this->userest, array("ACT", "INA", "BLQ", "SUS"), true)) {
            $this->fail("El estado indicado no es válido");
            return false;
        }
        if ($this->mode === "INS" && !Validators::IsValidPassword($this->userpswd)) {
            $this->passwordError = Validators::GetPasswordRequirements();
            return false;
        }
        if ($this->mode !== "INS" && $this->userpswd !== "" && !Validators::IsValidPassword($this->userpswd)) {
            $this->passwordError = Validators::GetPasswordRequirements();
            return false;
        }
        $activeRoles = array_column(SecurityDao::getAllRoles(), "rolescod");
        if (!is_array($this->rolesSeleccionados) ||
            array_filter($this->rolesSeleccionados, static function ($role) use ($activeRoles) {
                return !is_string($role) || !in_array($role, $activeRoles, true);
            })) {
            $this->fail("Selecciona roles activos y válidos.");
            return false;
        }
        if (!\Utilities\Security::isInRol(\Utilities\Security::getUserId(), "ADM")) {
            $this->fail("Solo el administrador puede gestionar usuarios y sus roles.");
            return false;
        }
        if ($this->mode === "UPD" && $this->usercod === (string) \Utilities\Security::getUserId()
            && ($this->userest !== "ACT" || !in_array("ADM", $this->rolesSeleccionados, true))) {
            $this->fail("Tu cuenta debe conservar el estado activo y el rol Administrador.");
            return false;
        }
        if (SecurityDao::emailExists($this->useremail, $this->usercod)) {
            $this->fail("Ya existe otro usuario con ese correo");
            return false;
        }
        return true;
    }

    private function save(): bool
    {
        $connection = \Dao\Dao::getConn();
        $connection->beginTransaction();
        try {
            if (!$this->persist()) {
                $connection->rollBack();
                return false;
            }
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
        \Utilities\Nav::invalidateNavData();
        Site::redirectToWithMsg(
            USUARIO_FORM_LIST_URL,
            $this->mode === "INS" ? "Usuario creado satisfactoriamente" : "Usuario actualizado satisfactoriamente"
        );
        return true;
    }

    private function persist(): bool
    {
        if (!$this->isFeatureAutorized("USR_EDIT")) {
            $this->fail("No tiene permiso para modificar usuarios", true);
            return false;
        }
        if ($this->mode === "INS") {
            if (!SecurityDao::newUsuario($this->useremail, $this->userpswd, $this->username, $this->userest)) {
                $this->fail("No se pudo crear el usuario");
                return false;
            }
            $row = SecurityDao::getUsuarioByEmail($this->useremail);
            $this->usercod = $row["usercod"];
        } else {
            if (!preg_match('/^(?:CODUSU-[0-9]{4,13}|[1-9][0-9]{0,18})$/D', $this->usercod)) {
                $this->fail("Código de usuario inválido", true);
                return false;
            }
            $existing = SecurityDao::getUsuarioByCod($this->usercod);
            if (!$existing) {
                $this->fail("El usuario no existe", true);
                return false;
            }
            $passwordToUpdate = ($this->userpswd !== "") ? $this->userpswd : "";
            if (!SecurityDao::updateUsuario(
                $this->usercod,
                $this->useremail,
                $this->username,
                $this->userest,
                $passwordToUpdate
            )) {
                $this->fail("No se pudo actualizar el usuario");
                return false;
            }
        }

        if (!SecurityDao::setRolesToUser($this->usercod, $this->rolesSeleccionados)) {
            $this->fail("No se pudieron guardar los roles del usuario.");
            return false;
        }
        return true;
    }

    private function prepareViewData(): array
    {
        $canEdit = $this->isFeatureAutorized("USR_EDIT") && \Utilities\Security::isInRol(\Utilities\Security::getUserId(), "ADM");
        $readOnly = $this->mode === "DSP" || !$canEdit;
        $estados = array();
        foreach (array("ACT" => "Activo", "INA" => "Inactivo", "BLQ" => "Bloqueado", "SUS" => "Suspendido") as $cod => $dsc) {
            $estados[] = array(
                "cod" => $cod,
                "dsc" => $dsc,
                "selectedAttr" => $cod === $this->userest ? "selected" : ""
            );
        }

        $roles = array();
        foreach (SecurityDao::getAllRoles() as $rol) {
            $roles[] = array(
                "rolescod" => $rol["rolescod"],
                "rolesdsc" => $rol["rolesdsc"],
                "checkedAttr" => in_array($rol["rolescod"], $this->rolesSeleccionados, true) ? "checked" : ""
            );
        }
        $modeDscArr = array("INS" => "Crear", "UPD" => "Editar", "DSP" => "Detalle");

        return array(
            "mode" => $this->mode,
            "modeDsc" => $modeDscArr[$this->mode] ?? $this->mode,
            "usercod" => $this->usercod,
            "useremail" => $this->useremail,
            "username" => $this->username,
            "userest" => $this->userest,
            "estados" => $estados,
            "roles" => $roles,
            "error" => $this->error,
            "passwordError" => $this->passwordError,
            "canEdit" => $canEdit,
            "showGuardar" => !$readOnly,
            "soloLectura" => $readOnly,
            "isINS" => ($this->mode === "INS"),
            "isUPD" => ($this->mode === "UPD" && !$readOnly),
            "isDSP" => ($this->mode === "DSP"),
            "xsftoken" => hash("sha256", USUARIO_FORM_XSF_SEED . session_id())
        );
    }
}