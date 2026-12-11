<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Dao\Store\DetalleVenta as DetalleVentaDao;
use Dao\Store\Venta as VentaDao;
use Utilities\Context;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Accept extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged()) {
            Site::redirectToWithMsg("index.php?page=Sec_Login", "Debe iniciar sesión para ver la orden.");
            return;
        }

        if (!Security::canShop()) {
            throw new \Controllers\PrivateNoAuthException();
        }
        $usercod = Security::getUserId();

        if (is_string($_GET["token"] ?? null) && $_GET["token"] !== "") {
            if (isset($_GET["reintento"])) {
                Renderer::render("mnt/checkout/error", [
                    "errorMsg" => "No se pudo confirmar el pago con PayPal.",
                    "retryUrl" => "index.php?page=Mnt-Checkout-Accept&amp;token=" . rawurlencode($_GET["token"])
                ]);
                return;
            }
            $this->procesarRetornoPayPal($usercod, $_GET["token"]);
            return;
        }

        $ventacod = intval($_SESSION["checkout_last_ventacod"] ?? 0);
        if ($ventacod <= 0) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "No hay una orden confirmada para mostrar.");
            return;
        }

        $venta = VentaDao::getById($ventacod);
        if ($venta === false || $venta === null || (string) $venta["usercod"] !== (string) $usercod) {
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
        Renderer::render("mnt/checkout/accept", $viewData);
    }

    private function procesarRetornoPayPal(string $usercod, string $token): void
    {
        $order = $_SESSION["checkout_order"] ?? null;
        if (!$order || $token !== $order["id"] || $usercod !== $order["usuario"]) {
            if (!empty($_SESSION["checkout_last_ventacod"])) {
                Site::redirectTo("index.php?page=Mnt-Checkout-Accept");
            }
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "La orden de PayPal no está activa.");
        }

        try {
            $conn = \Dao\Dao::getConn();
            $conn->beginTransaction();
            $items = CarretillaDao::getByUser($usercod, $conn);
            if (CarretillaDao::orderLines($items) !== $order["lineas"]) {
                $conn->rollBack();
                unset($_SESSION["checkout_order"]);
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "La carretilla cambió o venció. Revisa tu pedido antes de pagar.");
            }

            $saleId = VentaDao::createVenta($usercod, (float) $order["importe"], "Pago PayPal", $token, $conn);
            if ($saleId <= 0) {
                throw new \RuntimeException("No se creó la venta.");
            }
            foreach ($items as $item) {
                $code = $item["prodcod"];
                $quantity = (int) $item["crrctd"];
                $price = (float) $item["crrprc"];
                $product = CarretillaDao::getProductoForUpdate($code, $conn);
                if (!$product || $product["prodest"] !== "ACT" ||
                    $quantity > (int) $product["prodstock"] - CarretillaDao::getReservedQty($code, $conn) + $quantity ||
                    !CarretillaDao::decreaseStock($code, $quantity, $conn)) {
                    $conn->rollBack();
                    unset($_SESSION["checkout_order"]);
                    Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "Cambió la disponibilidad de un producto. Revisa tu carretilla.");
                }
                DetalleVentaDao::addDetalle($saleId, $code, $item["prodnombre"], $quantity, $price, $price * $quantity, $conn);
            }

            $paypal = new PayPalRestApi(
                Context::getContextByKey("PAYPAL_CLIENT_ID"),
                Context::getContextByKey("PAYPAL_CLIENT_SECRET")
            );
            $response = $paypal->captureOrder($token);
            $capture = $response->purchase_units[0]->payments->captures[0] ?? null;
            if (($response->id ?? null) !== $token || ($capture->status ?? null) !== "COMPLETED" ||
                ($capture->amount->currency_code ?? null) !== "USD" ||
                ($capture->amount->value ?? null) !== $order["importe"]) {
                throw new \RuntimeException("PayPal no confirmó el importe de la venta.");
            }

            VentaDao::markPagada($saleId, $capture->id, $conn);
            CarretillaDao::clear($usercod, $conn);
            $conn->commit();

            unset($_SESSION["checkout_order"]);
            $_SESSION["checkout_last_ventacod"] = $saleId;
            Site::redirectTo("index.php?page=Mnt-Checkout-Accept");
        } catch (\Throwable $error) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log("Error al confirmar la orden " . $token . ": " . $error->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Accept&token=" . rawurlencode($token) . "&reintento=1",
                "No se pudo confirmar el pago. Revisa la respuesta antes de generar otro pedido.");
        }
    }
}
