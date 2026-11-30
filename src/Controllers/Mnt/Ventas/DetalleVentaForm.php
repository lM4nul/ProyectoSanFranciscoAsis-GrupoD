<?php

namespace Controllers\Mnt\Ventas;

use Controllers\PublicController;
use Views\Renderer;
use Utilities\Site;
use Utilities\Validators;
use Dao\Store\Venta as VentaDao;
use Dao\Store\DetalleVenta as DetalleVentaDao;
use Dao\Store\Producto as ProductoDao;

const DETALLE_VENTA_FORM_VIEW = "mnt/ventas/detalleVentaForm";
const DETALLE_VENTA_FORM_XSF_SEED = "a7e4b2d9-6c1f-4a8b-9d3e-2f5c8b1a7e40";
const DETALLE_VENTA_LIST_URL = "index.php?page=Mnt-Ventas-DetalleVentaList";
const DETALLE_VENTA_FORM_VENTA_LIST_URL = "index.php?page=Mnt-Ventas-VentaList";

class DetalleVentaForm extends PublicController
{
    private $viewData = [];

    private $detallecod = 0;
    private $ventacod = 0;
    private $prodcod = 0;
    private $detallenombre = "";
    private $detallecantidad = 1;
    private $detalleprecio = 0;
    private $detallesubtotal = 0;

    private $mode = "NA";
    private $modeDscArr = [
        "DSP" => "Detalles del detalle %s - %s",
        "INS" => "Crear nuevo Detalle de Venta",
        "UPD" => "Actualizar detalle %s - %s",
        "DEL" => "Eliminar detalle %s - %s"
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
            DETALLE_VENTA_FORM_VIEW,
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
            $tmpUrl = $this->ventacod > 0
                ? DETALLE_VENTA_LIST_URL . "&ventacod=" . $this->ventacod
                : DETALLE_VENTA_FORM_VENTA_LIST_URL;
            Site::redirectToWithMsg($tmpUrl, implode("\n", $this->errors));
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

        $tmpVentacod = $_GET["ventacod"] ?? "NA";
        if ($tmpVentacod === "NA") {
            $this->registerError("El Código de la Venta no fue enviado a este formulario", true);
        }
        if (!is_numeric($tmpVentacod) || intval($tmpVentacod) <= 0) {
            $this->registerError("El Código de la Venta no es válido", true);
        }
        $this->ventacod = intval($tmpVentacod);
        $tmpVentaRow = VentaDao::getById($this->ventacod);
        if (!$tmpVentaRow) {
            $this->registerError("La venta no existe", true);
        }

        if ($this->mode === "INS") {
            return;
        }

        $tmpDetallecod = $_GET["detallecod"] ?? "NA";
        if ($tmpDetallecod === "NA") {
            $this->registerError("El Código del Detalle no fue enviado a este formulario", true);
        }
        if (!is_numeric($tmpDetallecod) || intval($tmpDetallecod) <= 0) {
            $this->registerError("El Código del Detalle no es válido", true);
        }
        $this->detallecod = intval($tmpDetallecod);
        $tmpDetalleRow = DetalleVentaDao::getById($this->detallecod);
        if (!$tmpDetalleRow) {
            $this->registerError("El Detalle de Venta no existe", true);
        }
        if (intval($tmpDetalleRow["ventacod"]) !== $this->ventacod) {
            $this->registerError("El Detalle no pertenece a la venta indicada", true);
        }

        $this->prodcod = intval($tmpDetalleRow["prodcod"]);
        $this->detallenombre = $this->xss($tmpDetalleRow["detallenombre"] ?? "");
        $this->detallecantidad = intval($tmpDetalleRow["detallecantidad"]);
        $this->detalleprecio = floatval($tmpDetalleRow["detalleprecio"]);
        $this->detallesubtotal = floatval($tmpDetalleRow["detallesubtotal"]);
    }

    private function getPostBody(): void
    {
        $this->validateXsfToken($_POST["xsftoken"] ?? "");
        $this->prodcod = intval($_POST["prodcod"] ?? "0");
        $this->detallenombre = $this->xss($_POST["detallenombre"] ?? "");
        $this->detallecantidad = intval($_POST["detallecantidad"] ?? "0");
        $this->detalleprecio = floatval($_POST["detalleprecio"] ?? "0");
        $this->detallesubtotal = floatval($_POST["detallesubtotal"] ?? "0");
    }

    private function validatePostBody(): bool
    {
        if ($this->mode === "DEL") {
            if ($this->detallecod <= 0) {
                $this->registerError("El Código del Detalle no es válido", true);
            }
            return !$this->hasErrors;
        }

        if ($this->prodcod <= 0) {
            $this->registerError("El Código del Producto es requerido", true);
        }

        $tmpProducto = ProductoDao::getById($this->prodcod);
        if (!$tmpProducto) {
            $this->registerError("El Producto indicado no existe", true);
        }

        if (Validators::IsEmpty($this->detallenombre)) {
            $this->detallenombre = $this->xss($tmpProducto["prodnombre"] ?? "");
        }
        if (Validators::IsEmpty($this->detallenombre)) {
            $this->registerError("El Nombre del producto en el detalle es requerido", true);
        }

        if (!is_numeric($_POST["detallecantidad"] ?? "") || $this->detallecantidad <= 0) {
            $this->registerError("La Cantidad debe ser un número mayor a cero", true);
        }

        $tmpStock = intval($tmpProducto["prodstock"] ?? 0);
        $tmpOtrasCantidades = DetalleVentaDao::sumCantidadByVenta(
            $this->ventacod,
            $this->mode === "UPD" ? $this->detallecod : 0
        );
        $tmpDisponible = $tmpStock - $tmpOtrasCantidades;
        if ($this->detallecantidad > $tmpDisponible) {
            $this->registerError(
                "Stock insuficiente: solo hay " . max(0, $tmpDisponible) . " unidades disponibles de este producto",
                true
            );
        }

        if (!is_numeric($_POST["detalleprecio"] ?? "") || $this->detalleprecio < 0) {
            $this->registerError("El Precio debe ser un número mayor o igual a cero", true);
        }

        return !$this->hasErrors;
    }

    private function processPostBody(): void
    {
        $tmpSubtotal = round($this->detallecantidad * $this->detalleprecio, 2);
        $tmpListUrl = DETALLE_VENTA_LIST_URL . "&ventacod=" . $this->ventacod;
        switch ($this->mode) {
            case "INS":
                if (DetalleVentaDao::new(
                    $this->ventacod,
                    $this->prodcod,
                    $this->detallenombre,
                    $this->detallecantidad,
                    $this->detalleprecio,
                    $tmpSubtotal
                )) {
                    VentaDao::recalcularTotal($this->ventacod);
                    Site::redirectToWithMsg($tmpListUrl, "Detalle de Venta Agregado Satisfactoriamente");
                }
                break;
            case "UPD":
                if (DetalleVentaDao::update(
                    $this->ventacod,
                    $this->prodcod,
                    $this->detallenombre,
                    $this->detallecantidad,
                    $this->detalleprecio,
                    $tmpSubtotal,
                    $this->detallecod
                )) {
                    VentaDao::recalcularTotal($this->ventacod);
                    Site::redirectToWithMsg($tmpListUrl, "Detalle de Venta Actualizado Satisfactoriamente");
                }
                break;
            case "DEL":
                if (DetalleVentaDao::delete(
                    $this->detallecod
                )) {
                    VentaDao::recalcularTotal($this->ventacod);
                    Site::redirectToWithMsg($tmpListUrl, "Detalle de Venta Eliminado Satisfactoriamente");
                }
                break;
        }
    }

    private function generarXsfToken()
    {
        $token =  hash("sha256", time() . rand(10000, 99999) . DETALLE_VENTA_FORM_XSF_SEED);
        $_SESSION["DETALLE_VENTA_FORM_XSF_T"] = $token;
        $this->xsfToken = $token;
    }

    private function validateXsfToken($token)
    {
        if (isset($_SESSION["DETALLE_VENTA_FORM_XSF_T"])) {
            if ($token !== $_SESSION["DETALLE_VENTA_FORM_XSF_T"]) {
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
            $this->detallecod,
            $this->detallenombre
        );

        $this->viewData["detallecod"] = $this->detallecod;
        $this->viewData["ventacod"] = $this->ventacod;
        $this->viewData["prodcod"] = $this->prodcod;
        $this->viewData["detallenombre"] = $this->detallenombre;
        $this->viewData["detallecantidad"] = $this->detallecantidad;
        $this->viewData["detalleprecio"] = $this->detalleprecio;
        $this->viewData["detallesubtotal"] = $this->detallesubtotal;

        $this->viewData["readonly"] = "";
        $this->viewData["disabled"] = "";
        $this->viewData["showGuardar"] = true;
        if (in_array($this->mode, ["DSP", "DEL"])) {
            $this->viewData["readonly"] = "readonly";
            $this->viewData["disabled"] = "disabled";
            $this->viewData["showGuardar"] = ($this->mode !== "DSP");
        }

        $productos = ProductoDao::getAll();
        foreach ($productos as $key => $producto) {
            $productos[$key]["selected"] = (intval($producto["prodcod"]) === intval($this->prodcod)) ? 1 : 0;
        }
        $this->viewData["productos"] = $productos;
        $this->viewData["otrasCantidad"] = DetalleVentaDao::sumCantidadByVenta(
            $this->ventacod,
            $this->mode === "UPD" ? $this->detallecod : 0
        );

        $this->viewData["action"] = "index.php?page=Mnt-Ventas-DetalleVentaForm&mode=" . $this->mode . "&ventacod=" . $this->ventacod;
        if ($this->mode !== "INS") {
            $this->viewData["action"] .= "&detallecod=" . $this->detallecod;
        }
        $this->generarXsfToken();
        $this->viewData["xsftoken"] = $this->xsfToken;
    }
}
