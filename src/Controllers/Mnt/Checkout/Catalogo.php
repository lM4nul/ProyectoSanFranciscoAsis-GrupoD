<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Security\Security as SecurityDao;
use Dao\Store\Carretilla as CarretillaDao;
use Dao\Store\Producto as ProductoDao;
use Views\Renderer;

class Catalogo extends PublicController
{
    public function run(): void
    {
        $usercod = \Utilities\Security::getUserId();
        $isLogged = \Utilities\Security::isLogged();

        // Determinar si el usuario tiene rol INV (solo ver, no agregar al carrito)
        $isInventario = false;
        if ($isLogged) {
            $isInventario = SecurityDao::isUsuarioInRol($usercod, "INV");
        }

        if ($isLogged) {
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
            // INV solo ve información, no puede agregar al carrito
            $producto["canAdd"] = $disponible > 0 && $isLogged && !$isInventario;
            $producto["loginToBuy"] = $disponible > 0 && !$isLogged;
            $producto["requiereReceta"] = intval($producto["prodrequiereceta"]) === 1;
            $producto["requiereRecetaTxt"] = $producto["requiereReceta"] ? "Sí" : "No";
            $tmp[] = $producto;
        }

        $viewData = array();
        $viewData["productos"] = $tmp;
        $viewData["hasProductos"] = count($tmp) > 0;
        $viewData["cartItemCount"] = $isLogged ? count(CarretillaDao::getByUser($usercod)) : 0;
        $viewData["xsftoken"] = $this->generarXsrfToken();
        $viewData["isLogged"] = $isLogged;
        $viewData["showLoginMsg"] = !$isLogged;
        // La columna "Agregar a carretilla" se desactiva para todos los usuarios
        // (admin y sin sesión). El carrito se gestiona desde el menú/Carretilla.
        $viewData["showAgregarColumna"] = false;
        \Utilities\Site::addLink("public/css/productos.css");
        Renderer::render("mnt/checkout/catalogo", $viewData);
    }

    private function generarXsrfToken(): string
    {
        $token = bin2hex(random_bytes(16));
        $_SESSION["CHECKOUT_XSRF_TOKEN"] = $token;
        return $token;
    }
}
