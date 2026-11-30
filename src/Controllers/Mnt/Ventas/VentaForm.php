<?php

namespace Controllers\Mnt\Ventas;

use Controllers\PublicController;
use Views\Renderer;
use Utilities\Site;
use Dao\Store\Venta as VentaDao;
use Dao\Store\DetalleVenta as DetalleVentaDao;

const VENTA_FORM_VIEW = "mnt/ventas/ventaForm";
const VENTA_FORM_XSF_SEED = "d2f6c8a1-3b7e-4f9a-8c2d-5e1b7a9c4f60";
const VENTA_LIST_URL = "index.php?page=Mnt-Ventas-VentaList";

class VentaForm extends PublicController
{
    private $viewData = [];

    private $ventacod = 0;
    private $usercod = 0;
    private $ventafch = "";
    private $ventatotal = 0;
    private $ventaest = "PEN";
    private $ventapagoref = "";
    private $ventadsc = "";
    private $username = "";

    private $mode = "NA";
    private $modeDscArr = [
        "DSP" => "Detalles de la venta %s - %s",
        "INS" => "Crear nueva Venta",
        "UPD" => "Actualizar venta %s - %s",
        "DEL" => "Eliminar venta %s - %s"
    ];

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
            VENTA_FORM_VIEW,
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
            Site::redirectToWithMsg(VENTA_LIST_URL, implode("\n", $this->errors));
        }
    }

    private function getQueryParams(): void
    {
        $tmpMode = $_GET["mode"] ?? "NA";
        if ($tmpMode === "NA") {
            $this->registerError("El modo no fue enviado a este formulario", true);
        }
        if (!isset($this->modeDscArr[$tmpMode])) {
            $this->registerError("El modo no existe para este formulario", true);
        }
        $this->mode = $tmpMode;
        if ($this->mode === "INS") {
            $this->ventafch = date("Y-m-d\TH:i");
            return;
        }
        $tmpVentacod = $_GET["ventacod"] ?? "NA";
        if ($tmpVentacod === "NA") {
            $this->registerError("El Código de la Venta no fue enviado a este formulario", true);
        }
        if (!is_numeric($tmpVentacod)) {
            $this->registerError("El Código de la Venta no es válido", true);
        }
        $this->ventacod = intval($tmpVentacod);
        $tmpVentaRow = VentaDao::getById($this->ventacod);
        if (!$tmpVentaRow) {
            $tmpVentaRow = [];
        }
        if (count($tmpVentaRow) === 0) {
            $this->registerError("La venta no existe", true);
        }

        $this->ventacod = intval($tmpVentaRow["ventacod"]);
        $this->usercod = intval($tmpVentaRow["usercod"]);
        $this->ventafch = $this->xss($tmpVentaRow["ventafch"] ?? "");
        if ($this->ventafch !== "" && strtotime($this->ventafch) !== false) {
            $this->ventafch = date("Y-m-d\TH:i", strtotime($this->ventafch));
        }
        $this->ventatotal = floatval($tmpVentaRow["ventatotal"]);
        $this->ventaest = $this->xss($tmpVentaRow["ventaest"] ?? "PEN");
        $this->ventapagoref = $this->xss($tmpVentaRow["ventapagoref"] ?? "");
        $this->ventadsc = $this->xss($tmpVentaRow["ventadsc"] ?? "");
        $this->username = $this->xss($tmpVentaRow["username"] ?? "");
    }

    private function getPostBody(): void
    {
        $this->validateXsfToken($_POST["xsftoken"] ?? "");
        $this->usercod = intval($_POST["usercod"] ?? "0");
        $this->ventafch = trim($_POST["ventafch"] ?? "");
        $this->ventatotal = floatval($_POST["ventatotal"] ?? "0");
        $this->ventaest = $this->xss($_POST["ventaest"] ?? "");
        $this->ventapagoref = $this->xss($_POST["ventapagoref"] ?? "");
        $this->ventadsc = $this->xss($_POST["ventadsc"] ?? "");
    }

    private function validatePostBody(): bool
    {
        if ($this->mode === "DEL") {
            if ($this->ventacod <= 0) {
                $this->registerError("El Código de la Venta no es válido", true);
            }
            if (count(DetalleVentaDao::getByVenta($this->ventacod)) > 0) {
                $this->registerError("No se puede eliminar la venta porque tiene detalles asociados. Elimine primero los detalles.", true);
            }
            return !$this->hasErrors;
        }

        if ($this->usercod <= 0) {
            $this->registerError("El Código de Usuario es requerido", true);
        }

        if (!VentaDao::usuarioExiste($this->usercod)) {
            $this->registerError("El Usuario indicado no existe", true);
        }

        if ($this->ventafch === "" || strtotime($this->ventafch) === false) {
            $this->registerError("La Fecha de la Venta es requerida y debe ser válida", true);
        }

        if (!is_numeric($_POST["ventatotal"] ?? "") || $this->ventatotal < 0) {
            $this->registerError("El Total debe ser un número mayor o igual a cero", true);
        }

        if (!in_array($this->ventaest, ["PEN", "PAG", "ANU"], true)) {
            $this->registerError("El Estado debe ser PEN, PAG o ANU", true);
        }

        return !$this->hasErrors;
    }

    private function processPostBody(): void
    {
        $tmpVentafch = date("Y-m-d H:i:s", strtotime($this->ventafch));
        $tmpPagoRef = $this->ventapagoref === "" ? null : $this->ventapagoref;
        $tmpDsc = $this->ventadsc === "" ? null : $this->ventadsc;
        switch ($this->mode) {
            case "INS":
                if (VentaDao::new(
                    $this->usercod,
                    $tmpVentafch,
                    $this->ventatotal,
                    $this->ventaest,
                    $tmpPagoRef,
                    $tmpDsc
                )) {
                    Site::redirectToWithMsg(VENTA_LIST_URL, "Venta Agregada Satisfactoriamente");
                }
                break;
            case "UPD":
                if (VentaDao::update(
                    $this->usercod,
                    $tmpVentafch,
                    $this->ventatotal,
                    $this->ventaest,
                    $tmpPagoRef,
                    $tmpDsc,
                    $this->ventacod
                )) {
                    Site::redirectToWithMsg(VENTA_LIST_URL, "Venta Actualizada Satisfactoriamente");
                }
                break;
            case "DEL":
                if (VentaDao::delete(
                    $this->ventacod
                )) {
                    Site::redirectToWithMsg(VENTA_LIST_URL, "Venta Eliminada Satisfactoriamente");
                }
                break;
        }
    }

    private function generarXsfToken()
    {
        $token =  hash("sha256", time() . rand(10000, 99999) . VENTA_FORM_XSF_SEED);
        $_SESSION["VENTA_FORM_XSF_T"] = $token;
        $this->xsfToken = $token;
    }

    private function validateXsfToken($token)
    {
        if (isset($_SESSION["VENTA_FORM_XSF_T"])) {
            if ($token !== $_SESSION["VENTA_FORM_XSF_T"]) {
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
            $this->ventacod,
            $this->username
        );

        $this->viewData["ventacod"] = $this->ventacod;
        $this->viewData["usercod"] = $this->usercod;
        $this->viewData["ventafch"] = $this->ventafch;
        $this->viewData["ventatotal"] = $this->ventatotal;
        $this->viewData["ventaest"] = $this->ventaest;
        $this->viewData["ventapagoref"] = $this->ventapagoref;
        $this->viewData["ventadsc"] = $this->ventadsc;

        $this->viewData["penSelected"] = ($this->ventaest === "PEN") ? 1 : 0;
        $this->viewData["pagSelected"] = ($this->ventaest === "PAG") ? 1 : 0;
        $this->viewData["anuSelected"] = ($this->ventaest === "ANU") ? 1 : 0;

        $this->viewData["readonly"] = "";
        $this->viewData["disabled"] = "";
        $this->viewData["showGuardar"] = true;
        if (in_array($this->mode, ["DSP", "DEL"])) {
            $this->viewData["readonly"] = "readonly";
            $this->viewData["disabled"] = "disabled";
            $this->viewData["showGuardar"] = ($this->mode !== "DSP");
        }

        $this->viewData["action"] = "index.php?page=Mnt-Ventas-VentaForm&mode=" . $this->mode;
        if ($this->mode !== "INS") {
            $this->viewData["action"] .= "&ventacod=" . $this->ventacod;
        }
        $this->generarXsfToken();
        $this->viewData["xsftoken"] = $this->xsfToken;
    }
}
