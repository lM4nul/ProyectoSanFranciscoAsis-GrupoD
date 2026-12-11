<?php

namespace Controllers\Mnt\Roles;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Utilities\Site;
use Utilities\Validators;
use Views\Renderer;

const ROL_FORM_VIEW = "mnt/roles/rolForm";
const ROL_FORM_LIST_URL = "index.php?page=Mnt-Roles-RolList";
const ROL_FORM_XSF_SEED = "7f31c0de-roles-xsrf";

class RolForm extends PrivateController
{
    private $rolescod = "";
    private $rolesdsc = "";
    private $rolesest = "ACT";
    private $funcionesSeleccionadas = array();
    private $mode = "INS";
    private $error = "";

    public function run(): void
    {
        $this->getQueryParams();
        if ($this->mode !== "DSP" && !$this->isFeatureAutorized("ROL_EDIT")) {
            throw new \Controllers\PrivateNoAuthException();
        }
        if ($this->isPostBack()) {
            if (!$this->isFeatureAutorized("ROL_EDIT")) {
                throw new \Controllers\PrivateNoAuthException();
            }
            $this->getPostBody();
            if ($this->validate() && $this->save()) {
                return;
            }
        }
        Renderer::render(ROL_FORM_VIEW, $this->prepareViewData());
    }

    private function xss(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    private function fail(string $error, bool $redirect = false): void
    {
        $this->error = $error;
        if ($redirect) {
            Site::redirectToWithMsg(ROL_FORM_LIST_URL, $error);
        }
    }

    private function getQueryParams(): void
    {
        $this->mode = $_GET["mode"] ?? "INS";
        if (!in_array($this->mode, array("INS", "UPD", "DSP"), true)) {
            $this->fail("Modo no válido para este formulario", true);
        }
        if ($this->mode === "INS") {
            $this->rolescod = "";
            return;
        }
        $this->rolescod = $this->xss($_GET["rolescod"] ?? "");
        $roles = SecurityDao::getAllRoles(true);
        $encontrado = false;
        foreach ($roles as $rol) {
            if ($rol["rolescod"] === $this->rolescod) {
                $this->rolesdsc = $this->xss($rol["rolesdsc"] ?? "");
                $this->rolesest = $this->xss($rol["rolesest"] ?? "ACT");
                $encontrado = true;
                break;
            }
        }
        if (!$encontrado) {
            $this->fail("El rol no existe", true);
        }
        foreach (SecurityDao::getFuncionesByRol($this->rolescod) as $funcion) {
            $this->funcionesSeleccionadas[] = $funcion["fncod"];
        }
    }

    private function generarCodigoRol(string $descripcion): string
    {
        $palabras = explode(" ", trim($descripcion));
        $codigoBase = "";

        foreach ($palabras as $palabra) {
            if (!empty($palabra)) {
                $codigoBase .= strtoupper(substr($palabra, 0, 1));
            }
        }

        if (empty($codigoBase)) {
            $codigoBase = "ROL";
        }

        $codigo = $codigoBase;
        $contador = 1;

        while (SecurityDao::getRol($codigo)) {
            $codigo = $codigoBase . $contador;
            $contador++;
        }

        return $codigo;
    }

    private function getPostBody(): void
    {
        $token = $_POST["xsftoken"] ?? "";
        $expected = hash("sha256", ROL_FORM_XSF_SEED . session_id());
        if ($token !== $expected) {
            $this->fail("Solicitud inválida. Intente de nuevo.", true);
        }
        $this->mode = $_POST["mode"] ?? "INS";
        if (!in_array($this->mode, ["INS", "UPD"], true)) {
            $this->fail("Modo no válido para guardar roles", true);
        }
        $this->rolescod = $this->xss($_POST["rolescod"] ?? "");
        $this->rolesdsc = $this->xss($_POST["rolesdsc"] ?? "");
        $this->rolesest = $_POST["rolesest"] ?? "ACT";
        $this->funcionesSeleccionadas = $_POST["funciones"] ?? array();

        if ($this->mode === "INS" && empty($this->rolescod) && !empty($this->rolesdsc)) {
            $this->rolescod = $this->generarCodigoRol($this->rolesdsc);
        }
    }

    private function validate(): bool
    {
        if ($this->error !== "" || $this->mode === "DSP") {
            return false;
        }
        if (Validators::IsEmpty($this->rolescod)) {
            $this->fail("El código del rol es requerido");
            return false;
        }
        if (Validators::IsEmpty($this->rolesdsc)) {
            $this->fail("La descripción del rol es requerida");
            return false;
        }
        if (!in_array($this->rolesest, array("ACT", "INA"), true)) {
            $this->fail("El estado indicado no es válido");
            return false;
        }
        $validFunctions = array_column(SecurityDao::getAllFunciones(), "fncod");
        if (!is_array($this->funcionesSeleccionadas) ||
            array_filter($this->funcionesSeleccionadas, static function ($function) use ($validFunctions) {
                return !is_string($function) || !in_array($function, $validFunctions, true);
            })) {
            $this->fail("Selecciona permisos activos y válidos.");
            return false;
        }
        if ($this->rolescod === "ADM" && ($this->rolesest !== "ACT" || array_diff(
            ["ROL_EDIT", "USR_EDIT", RolForm::class, RolList::class,
             \Controllers\Mnt\Usuarios\UsuarioForm::class, \Controllers\Mnt\Usuarios\UsuarioList::class],
            $this->funcionesSeleccionadas
        ))) {
            $this->fail("El rol Administrador debe conservar activo el acceso a usuarios y roles.");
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
            ROL_FORM_LIST_URL,
            $this->mode === "INS" ? "Rol creado satisfactoriamente" : "Rol actualizado satisfactoriamente"
        );
        return true;
    }

    private function persist(): bool
    {
        if ($this->mode === "INS") {
            if (SecurityDao::getRol($this->rolescod)) {
                $this->fail("Ya existe un rol con ese código");
                return false;
            }
            if (!SecurityDao::addNewRol($this->rolescod, $this->rolesdsc, $this->rolesest)) {
                $this->fail("No se pudo crear el rol");
                return false;
            }
        } elseif (!SecurityDao::updateRol($this->rolescod, $this->rolesdsc, $this->rolesest)) {
            $this->fail("No se pudo actualizar el rol");
            return false;
        }

        SecurityDao::setFuncionesToRol($this->rolescod, $this->funcionesSeleccionadas);
        return true;
    }

    private function prepareViewData(): array
    {
        $soloLectura = $this->mode === "DSP" || !$this->isFeatureAutorized("ROL_EDIT");
        $titulos = array("INS" => "Nuevo rol", "UPD" => "Editar rol", "DSP" => "Detalle del rol");
        $estados = array();
        foreach (array("ACT" => "Activo", "INA" => "Inactivo") as $cod => $dsc) {
            $estados[] = array(
                "cod" => $cod,
                "dsc" => $dsc,
                "selectedAttr" => $cod === $this->rolesest ? "selected" : ""
            );
        }

        $tipos = array("CTR" => "Acceso a pantallas", "FNC" => "Acciones", "MNU" => "Menú");
        $grupos = array();
        foreach (SecurityDao::getAllFunciones() as $funcion) {
            $tipo = $funcion["fntyp"];
            if (!isset($grupos[$tipo])) {
                $grupos[$tipo] = array("nombre" => $tipos[$tipo] ?? $this->xss($tipo), "funciones" => array());
            }
            $grupos[$tipo]["funciones"][] = array(
                "fncod" => $this->xss($funcion["fncod"]),
                "fndsc" => $this->xss($funcion["fndsc"] ?? ""),
                "checkedAttr" => in_array($funcion["fncod"], $this->funcionesSeleccionadas, true) ? "checked" : ""
            );
        }
        return array(
            "mode" => $this->mode,
            "titulo" => $titulos[$this->mode] ?? "Rol",
            "esNuevo" => $this->mode === "INS",
            "soloLectura" => $soloLectura,
            "rolescod" => $this->rolescod,
            "rolesdsc" => $this->rolesdsc,
            "rolesest" => $this->rolesest,
            "estados" => $estados,
            "grupos" => array_values($grupos),
            "hayFunciones" => !empty($grupos),
            "error" => $this->error,
            "showGuardar" => !$soloLectura,
            "xsftoken" => hash("sha256", ROL_FORM_XSF_SEED . session_id())
        );
    }
}
