<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Cart extends PublicController
{
    public function run(): void
    {
        $isLogged = Security::isLogged();
        $usercod = Security::getUserId();
        $tmp = array();
        $total = 0.0;

        if ($isLogged) {
            CarretillaDao::expireForUser($usercod);
            $items = CarretillaDao::getByUser($usercod);
            foreach ($items as $item) {
                $item["crrctd"] = intval($item["crrctd"]);
                $item["crrprc"] = floatval($item["crrprc"]);
                $item["subtotal"] = $item["crrctd"] * $item["crrprc"];
                $total += $item["subtotal"];
                $tmp[] = $item;
            }
        }

        $viewData = array();
        $viewData["items"] = $tmp;
        $viewData["hasItems"] = count($tmp) > 0;
        $viewData["total"] = number_format($total, 2, ".", "");
        $viewData["xsftoken"] = $this->generarXsrfToken();
        $viewData["isLogged"] = $isLogged;
        $viewData["showLoginMsg"] = !$isLogged;
        Site::addLink("public/css/productos.css");
        Renderer::render("mnt/checkout/cart", $viewData);
    }

    private function generarXsrfToken(): string
    {
        $token = bin2hex(random_bytes(16));
        $_SESSION["CHECKOUT_XSRF_TOKEN"] = $token;
        return $token;
    }
}
