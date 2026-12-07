<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\DetalleVenta as DetalleVentaDao;
use Dao\Store\Venta as VentaDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Accept extends PublicController
{
    public function run(): void
    {
        $ventacod = intval($_SESSION["checkout_last_ventacod"] ?? 0);
        if ($ventacod <= 0) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "No hay una orden confirmada para mostrar.");
            return;
        }

        $venta = VentaDao::getById($ventacod);
        $usercod = Security::getUserId();
        if ($venta === false || $venta === null || intval($venta["usercod"]) !== $usercod) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "La orden no existe o no pertenece al usuario.");
            return;
        }

        $detalle = DetalleVentaDao::getByVenta($ventacod);
        $viewData = array();
        $viewData["ventacod"] = $venta["ventacod"];
        $viewData["ventafch"] = $venta["ventafch"];
        $viewData["ventatotal"] = number_format(floatval($venta["ventatotal"]), 2, ".", "");
        $viewData["ventaest"] = $venta["ventaest"];
        $viewData["ventadsc"] = $venta["ventadsc"];
        $viewData["detalle"] = $detalle;
        $viewData["hasDetalle"] = count($detalle) > 0;
        Site::addLink("public/css/productos.css");
        Renderer::render("mnt/checkout/accept", $viewData);
    }
}
