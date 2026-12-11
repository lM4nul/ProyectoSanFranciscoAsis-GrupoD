<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Dao\Store\Producto as ProductoDao;
use Views\Renderer;

class Catalogo extends PublicController
{
    public function run(): void
    {
        $usercod = \Utilities\Security::getUserId();
        $isLogged = \Utilities\Security::isLogged();

        $canShop = \Utilities\Security::canShop();

        if ($canShop) {
            CarretillaDao::expireForUser($usercod);
        }

        $productos = ProductoDao::getAll();
        $tmp = array();
        foreach ($productos as $producto) {
            if (isset($producto["prodest"]) && $producto["prodest"] !== "ACT") {
                continue;
            }
            $prodcod = (string) $producto["prodcod"];
            $reservado = CarretillaDao::getReservedQty($prodcod);
            $disponible = intval($producto["prodstock"]) - $reservado;
            if ($disponible < 0) {
                $disponible = 0;
            }
            $producto["reservado"] = $reservado;
            $producto["disponible"] = $disponible;
            $producto["hayStock"] = $disponible > 0;
            $producto["canAdd"] = $disponible > 0 && $canShop;
            $producto["loginToBuy"] = $disponible > 0 && !$isLogged;
            $producto["requiereReceta"] = intval($producto["prodrequiereceta"]) === 1;
            $producto["requiereRecetaTxt"] = $producto["requiereReceta"] ? "Sí" : "No";
            $tmp[] = $producto;
        }

        $viewData = array();
        $viewData["productos"] = $tmp;
        $viewData["hasProductos"] = count($tmp) > 0;
        $viewData["cartItemCount"] = $canShop ? count(CarretillaDao::getByUser($usercod)) : 0;
        $viewData["xsftoken"] = $this->generarXsrfToken();
        $viewData["isLogged"] = $isLogged;
        $viewData["showLoginMsg"] = !$isLogged;
        $viewData["showAgregarColumna"] = !$isLogged || $canShop;
        $viewData["showCart"] = $canShop;
        $viewData["columnasCatalogo"] = $viewData["showAgregarColumna"] ? 7 : 6;
        Renderer::render("mnt/checkout/catalogo", $viewData);
    }

    private function generarXsrfToken(): string
    {
        return $_SESSION["CHECKOUT_XSRF_TOKEN"] ??= bin2hex(random_bytes(16));
    }
}
