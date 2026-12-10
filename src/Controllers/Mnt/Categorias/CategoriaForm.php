<?php

namespace Controllers\Mnt\Categorias;

use Controllers\PrivateController;
use Views\Renderer;
use Utilities\Site;
use Utilities\Validators;
use Dao\Store\Categoria as CategoriaDao;

const CATEGORIA_FORM_VIEW = "mnt/categorias/categoriaForm";
const CATEGORIA_FORM_XSF_SEED = "3f7b1c94-2d58-4a6e-9c11-6b0e4f8a2d77";
const CATEGORIA_LIST_URL = "index.php?page=Mnt-Categorias-CategoriaList";

class CategoriaForm extends PrivateController
{
    private $viewData = [];

    private $catcod = "";
    private $catnombre = "";

    private $mode = "NA";
    private $modeDscArr = [
        "DSP" => "Detalles de %s - %s",
        "INS" => "Crear nueva Categoría",
        "UPD" => "Actualizar %s - %s",
        "DEL" => "Eliminar %s - %s"
    ];

    private function generarCodigoCategoria(string $nombre): string
    {
        $palabras = explode(" ", trim($nombre));
        $codigoBase = "";

        foreach ($palabras as $palabra) {
            if (!empty($palabra)) {
                $codigoBase .= strtoupper(substr($palabra, 0, 3));
            }
        }

        if (empty($codigoBase)) {
            $codigoBase = "CAT";
        }

        $codigo = $codigoBase;
        $contador = 1;

        while (CategoriaDao::getById($codigo)) {
            $codigo = $codigoBase . $contador;
            $contador++;
        }

        return $codigo;
    }

    private $hasErrors = false;
    private $errors = [];

    private $xsfToken = "";


    public function run(): void
    {

        $this->getQueryParams();
        if ($this->isPostBack()) {
            $this->getPostBody();
            if ($this->validatePostBody()) {
                $this->processPostBody();
            }
        }
        $this->prepareViewData();
        Renderer::render(
            CATEGORIA_FORM_VIEW,
            $this->viewData
        );
    }

    private function xss(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    }

    private function registerError(string $error, bool $redirect): void
    {
        $this->hasErrors = true;
        $this->errors[] = $error;
        if ($redirect) {
            Site::redirectToWithMsg(CATEGORIA_LIST_URL, implode("\n", $this->errors));
        }
    }
    private function getQueryParams(): void
    {
        $tmpMode = $_GET["mode"] ?? "NA";
        if ($tmpMode === "NA") {
            $this->registerError("El modo no fué enviada a este formulario", true);
        }
        if (!isset($this->modeDscArr[$tmpMode])) {
            $this->registerError("El modo no existe para este formulario", true);
        }
        $this->mode = $tmpMode;
        if ($this->mode !== "INS") {
            $tmpCatcod = $_GET["catcod"] ?? "NA";
            if ($tmpCatcod === "NA") {
                $this->registerError("El Código de la Categoría no fue enviado este formulario", true);
            }
            if (!preg_match('/^[A-Z0-9]{3,20}$/', $tmpCatcod)) {
                $this->registerError("El Código de la Categoría no es válido (usa letras y números, ej. ANAL)", true);
            }
            $this->catcod = $tmpCatcod;
            $tmpCategoriaRow = CategoriaDao::getById($this->catcod);
            if (!$tmpCategoriaRow) {
                $tmpCategoriaRow = [];
            }
            if (count($tmpCategoriaRow) === 0) {
                $this->registerError("Categoría no existe", true);
            }

            $this->catcod = $tmpCategoriaRow["catcod"];
            $this->catnombre = $this->xss($tmpCategoriaRow["catnombre"] ?? "");
        }
    }
    private function getPostBody(): void
    {
        $this->validateXsfToken($_POST["xsftoken"] ?? "");
        $this->catcod = $this->xss($_POST["catcod"] ?? "");
        $this->catnombre = $this->xss($_POST["catnombre"] ?? "");
    }
    private function validatePostBody(): bool
    {
        if ($this->mode === "DEL") {
            if ($this->catcod === "") {
                $this->registerError("El Código de la Categoría no es válido", true);
            }
            if (CategoriaDao::tieneProductos($this->catcod)) {
                $this->registerError("No se puede eliminar la categoría porque tiene productos asociados. Elimine primero los productos.", true);
            }
            return !$this->hasErrors;
        }

        if ($this->mode === "INS" || $this->mode === "UPD") {
            if (Validators::IsEmpty($this->catcod)) {
                $this->registerError("El Código de la Categoría es requerido", true);
            } elseif (!preg_match('/^[A-Z0-9]{3,20}$/', $this->catcod)) {
                $this->registerError("El Código de la Categoría no es válido (usa letras y números, ej. ANAL)", true);
            }
        }

        if (Validators::IsEmpty($this->catnombre)) {
            $this->registerError("El Nombre de la Categoría es requerido", true);
        }

        return !$this->hasErrors;
    }
    private function processPostBody(): void
    {
        switch ($this->mode) {
            case "INS":
                if (empty($this->catcod) && !empty($this->catnombre)) {
                    $this->catcod = $this->generarCodigoCategoria($this->catnombre);
                }
                if (CategoriaDao::new(
                    $this->catcod,
                    $this->catnombre
                )) {
                    Site::redirectToWithMsg(CATEGORIA_LIST_URL, "Categoria Agregada Satisfactoriamente");
                }
                break;
            case "UPD":
                if (CategoriaDao::update(
                    $this->catnombre,
                    $this->catcod
                )) {
                    Site::redirectToWithMsg(CATEGORIA_LIST_URL, "Categoria Actualizada Satisfactoriamente");
                }
                break;
            case "DEL":
                if (CategoriaDao::delete(
                    $this->catcod
                )) {
                    Site::redirectToWithMsg(CATEGORIA_LIST_URL, "Categoria Eliminada Satisfactoriamente");
                }
                break;
        }
    }
    private function generarXsfToken()
    {
        $token =  hash("sha256", time() . rand(10000, 99999) . CATEGORIA_FORM_XSF_SEED);
        $_SESSION["CATEGORIA_FORM_XSF_T"] = $token;
        $this->xsfToken = $token;
    }
    private function validateXsfToken($token)
    {
        if (isset($_SESSION["CATEGORIA_FORM_XSF_T"])) {
            if ($token !== $_SESSION["CATEGORIA_FORM_XSF_T"]) {
                $this->registerError("Algo no esta bien, intente nuevamente!", true);
            }
        } else {
            $this->registerError("Algo no esta bien, intente nuevamente!", true);
        }
    }
    private function prepareViewData(): void
    {
        $this->viewData["mode"] = $this->mode;

        $this->viewData["modeDsc"] = sprintf(
            $this->modeDscArr[$this->mode],
            $this->catcod,
            $this->catnombre
        );

        $this->viewData["catcod"] = $this->catcod;
        $this->viewData["catnombre"] = $this->catnombre;
        $this->viewData["readonly"] = "";
        $this->viewData["showGuardar"] = true;
        if (in_array($this->mode, ["DSP", "DEL"])) {
            $this->viewData["readonly"] = "readonly";
            $this->viewData["showGuardar"] = ($this->mode !== "DSP");
        }


        $this->viewData["action"] = "index.php?page=Mnt-Categorias-CategoriaForm&mode=" . $this->mode;
        if ($this->mode !== "INS") {
            $this->viewData["action"] .= "&catcod=" . $this->catcod;
        }
        $this->generarXsfToken();
        $this->viewData["xsftoken"] = $this->xsfToken;
    }
}
