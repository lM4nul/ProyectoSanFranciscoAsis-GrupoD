<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Utilities\Site;
use Views\Renderer;

class Error extends PublicController
{
    public function run(): void
    {
        unset($_SESSION["checkout_order"], $_SESSION["orderid"]);
        $viewData = array();
        $viewData["errorMsg"] = $_SESSION["checkout_error_msg"] ?? "Ocurrió un error durante el proceso de compra.";
        unset($_SESSION["checkout_error_msg"]);
        Renderer::render("mnt/checkout/error", $viewData);
    }
}
