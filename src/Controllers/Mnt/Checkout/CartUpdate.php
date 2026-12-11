<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Utilities\Cart\CartFns;
use Utilities\Security;
use Utilities\Site;

class CartUpdate extends PublicController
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
        $ctd = filter_var($_POST["crrctd"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 2147483647]]);

        if (!preg_match('/^(?:CODPRO-[0-9]{4,13}|[1-9][0-9]{0,18})$/D', $prodcod)) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Producto inválido.");
            return;
        }

        if ($ctd === false) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Ingresa una cantidad entera mayor que cero.");
            return;
        }

        try {
            $conn = \Dao\Dao::getConn();
            $conn->beginTransaction();

            CarretillaDao::expireForUser($usercod, $conn);

            $producto = CarretillaDao::getProductoForUpdate($prodcod, $conn);
            $item = CarretillaDao::getItem($usercod, $prodcod, $conn);
            if ($producto === false || $producto === null || $item === false || $item === null) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "El producto no está en la carretilla.");
                return;
            }
            if ($item["crrest"] !== "ACT") {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "La reserva de este producto expiró. Vuelva a agregarlo.");
                return;
            }
            if ($producto["prodest"] !== "ACT") {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "El producto no está disponible.");
                return;
            }

            $reserved = CarretillaDao::getReservedQty($prodcod, $conn);
            $currentQty = intval($item["crrctd"]);
            $disponibleParaUsuario = intval($producto["prodstock"]) - $reserved + $currentQty;

            if ($ctd > $disponibleParaUsuario) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "No hay stock suficiente. Disponible: " . $disponibleParaUsuario . ".");
                return;
            }

            $expira = date("Y-m-d H:i:s", time() + CartFns::getAuthTimeDelta());
            CarretillaDao::updateQty($usercod, $prodcod, $ctd, $expira, $conn);
            $conn->commit();

            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Carretilla actualizada.");
        } catch (\Throwable $ex) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Ocurrió un error al actualizar la carretilla.");
        }
    }
}
