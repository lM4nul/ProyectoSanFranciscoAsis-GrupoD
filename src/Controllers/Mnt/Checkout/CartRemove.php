<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Utilities\Security;
use Utilities\Site;

class CartRemove extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged()) {
            Site::redirectToWithMsg("index.php?page=Sec_Login", "Debe iniciar sesión para modificar la carretilla.");
            return;
        }
        if (!Security::canShop()) {
            throw new \Controllers\PrivateNoAuthException();
        }
        if (!$this->isPostBack()) {
            Site::redirectTo("index.php?page=Mnt-Checkout-Cart");
            return;
        }

        $token = $_POST["xsftoken"] ?? "";
        if (!isset($_SESSION["CHECKOUT_XSRF_TOKEN"]) || $token !== $_SESSION["CHECKOUT_XSRF_TOKEN"]) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Solicitud inválida. Intente de nuevo.");
            return;
        }

        $usercod = Security::getUserId();
        $prodcod = is_string($_POST["prodcod"] ?? null) ? $_POST["prodcod"] : "";
        if (!preg_match('/^(?:CODPRO-[0-9]{4,13}|[1-9][0-9]{0,18})$/D', $prodcod)) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Código de producto inválido.");
            return;
        }

        CarretillaDao::remove($usercod, $prodcod);
        Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Producto eliminado de la carretilla.");
    }
}
