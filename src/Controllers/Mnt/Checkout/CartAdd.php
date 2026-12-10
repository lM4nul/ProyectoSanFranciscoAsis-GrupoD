<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Utilities\Cart\CartFns;
use Utilities\Security;
use Utilities\Site;

class CartAdd extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged()) {
            Site::redirectToWithMsg("index.php?page=Sec_Login", "Debe iniciar sesión para agregar productos a la carretilla.");
            return;
        }
        if (!$this->isPostBack()) {
            Site::redirectTo("index.php?page=Mnt-Checkout-Catalogo");
            return;
        }

        $token = $_POST["xsftoken"] ?? "";
        if (!isset($_SESSION["CHECKOUT_XSRF_TOKEN"]) || $token !== $_SESSION["CHECKOUT_XSRF_TOKEN"]) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "Solicitud inválida. Intente de nuevo.");
            return;
        }

        $usercod = Security::getUserId();
        $prodcod = (string) ($_POST["prodcod"] ?? "");
        $ctd = intval($_POST["crrctd"] ?? 1);

        if (!preg_match('/^CODPRO-[0-9]{4,13}$/D', $prodcod) || $ctd <= 0) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "Datos inválidos para agregar al carrito.");
            return;
        }

        try {
            if (!CarretillaDao::hasTextCodes()) {
                Site::redirectToWithMsg(
                    "index.php?page=Mnt-Checkout-Catalogo",
                    "La carretilla requiere la migración 07 de códigos antes de agregar productos."
                );
                return;
            }
            $conn = \Dao\Dao::getConn();
            $conn->beginTransaction();

            CarretillaDao::expireForUser($usercod, $conn);

            $producto = CarretillaDao::getProductoForUpdate($prodcod, $conn);
            if ($producto === false || $producto === null) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "El producto no existe.");
                return;
            }
            if ($producto["prodest"] !== "ACT") {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "El producto no está disponible.");
                return;
            }

            $reserved = CarretillaDao::getReservedQty($prodcod, $conn);
            $currentItem = CarretillaDao::getItem($usercod, $prodcod, $conn);
            $currentQty = 0;
            if ($currentItem !== false && $currentItem !== null && $currentItem["crrest"] === "ACT") {
                $currentQty = intval($currentItem["crrctd"]);
            }

            $disponibleParaUsuario = intval($producto["prodstock"]) - $reserved + $currentQty;
            $nuevaCantidad = $currentQty + $ctd;

            if ($nuevaCantidad > $disponibleParaUsuario) {
                $conn->rollBack();
                $max = $disponibleParaUsuario - $currentQty;
                if ($max < 0) {
                    $max = 0;
                }
                Site::redirectToWithMsg(
                    "index.php?page=Mnt-Checkout-Catalogo",
                    "No hay stock suficiente. Disponible para agregar: " . $max . "."
                );
                return;
            }

            $now = date("Y-m-d H:i:s");
            $expira = date("Y-m-d H:i:s", time() + CartFns::getAuthTimeDelta());
            $precio = floatval($producto["prodprecio"]);

            CarretillaDao::addOrUpdate($usercod, $prodcod, $nuevaCantidad, $precio, $now, $expira, $conn);
            $conn->commit();

            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "Producto agregado a la carretilla.");
        } catch (\Throwable $ex) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "Ocurrió un error al agregar el producto.");
        }
    }
}
