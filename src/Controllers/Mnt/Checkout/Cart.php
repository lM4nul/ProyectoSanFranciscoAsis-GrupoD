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
            if (!Security::canShop()) {
                throw new \Controllers\PrivateNoAuthException();
            }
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
        Renderer::render("mnt/checkout/cart", $viewData);
    }

    private function generarXsrfToken(): string
    {
        return $_SESSION["CHECKOUT_XSRF_TOKEN"] ??= bin2hex(random_bytes(16));
    }
}
