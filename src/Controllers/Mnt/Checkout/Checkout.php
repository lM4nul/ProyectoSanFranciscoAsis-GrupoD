<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Utilities\Context;
use Utilities\PayPal\PayPalOrder;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Checkout extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged()) {
            Site::redirectToWithMsg("index.php?page=Sec_Login", "Debe iniciar sesión para confirmar la compra.");
            return;
        }

        if (!Security::canShop()) {
            throw new \Controllers\PrivateNoAuthException();
        }
        $usercod = Security::getUserId();
        CarretillaDao::expireForUser($usercod);

        if ($this->isPostBack()) {
            $this->procesarConfirmacion($usercod);
            return;
        }

        $items = CarretillaDao::getByUser($usercod);
        $tmp = array();
        $total = 0.0;
        foreach ($items as $item) {
            $item["crrctd"] = intval($item["crrctd"]);
            $item["crrprc"] = floatval($item["crrprc"]);
            $item["subtotal"] = $item["crrctd"] * $item["crrprc"];
            $total += $item["subtotal"];
            $tmp[] = $item;
        }

        $viewData = array();
        $viewData["items"] = $tmp;
        $viewData["hasItems"] = count($tmp) > 0;
        $viewData["total"] = number_format($total, 2, ".", "");
        $viewData["xsftoken"] = $this->generarXsrfToken();
        Renderer::render("mnt/checkout/checkout", $viewData);
    }

    private function procesarConfirmacion(string $usercod): void
    {
        $token = $_POST["xsftoken"] ?? "";
        if (!isset($_SESSION["CHECKOUT_XSRF_TOKEN"]) || $token !== $_SESSION["CHECKOUT_XSRF_TOKEN"]) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "Solicitud inválida. Intente de nuevo.");
            return;
        }

        try {
            $clientId = Context::getContextByKey("PAYPAL_CLIENT_ID");
            $clientSecret = Context::getContextByKey("PAYPAL_CLIENT_SECRET");
            if ($clientId === "" || $clientSecret === "") {
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "El pago en línea aún no está configurado.");
            }

            $conn = \Dao\Dao::getConn();
            CarretillaDao::expireForUser($usercod, $conn);
            $items = CarretillaDao::getByUser($usercod);

            if (count($items) === 0) {
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "La carretilla está vacía o las reservas expiraron.");
                return;
            }

            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
            $host = $_SERVER["SERVER_NAME"];
            $port = (int) ($_SERVER["SERVER_PORT"] ?? 0);
            if ($port > 0 && $port !== ($protocol === "https" ? 443 : 80)) {
                $host .= ":" . $port;
            }
            $baseDir = str_replace("\\", "/", Context::getContextByKey("BASE_DIR"));
            $baseUrl = rtrim($protocol . "://" . $host . "/" . ltrim($baseDir, "/"), "/");

            $returnUrl = $baseUrl . "/index.php?page=Mnt-Checkout-Accept";
            $cancelUrl = $baseUrl . "/index.php?page=Mnt-Checkout-Error";

            $PayPalOrder = new PayPalOrder(
                "ORD-" . $usercod . "-" . time(),
                $cancelUrl,
                $returnUrl
            );

            foreach ($items as $item) {
                $prodcod = (string) $item["prodcod"];
                $ctd = intval($item["crrctd"]);
                $precio = floatval($item["crrprc"]);

                $producto = CarretillaDao::getProducto($prodcod, $conn);
                if ($producto === false || $producto === null || $producto["prodest"] !== "ACT") {
                    Site::redirectToWithMsg(
                        "index.php?page=Mnt-Checkout-Cart",
                        "El producto '" . $item["prodnombre"] . "' ya no está disponible."
                    );
                    return;
                }

                $reservedTotal = CarretillaDao::getReservedQty($prodcod, $conn);
                $stockReal = intval($producto["prodstock"]);
                $disponible = $stockReal - $reservedTotal + $ctd;

                if ($ctd > $disponible) {
                    Site::redirectToWithMsg(
                        "index.php?page=Mnt-Checkout-Cart",
                        "No hay stock suficiente para '" . $producto["prodnombre"] . "'. Disponible: " . max(0, $disponible) . "."
                    );
                    return;
                }

                $PayPalOrder->addItem(
                    $producto["prodnombre"],
                    $producto["proddescripcion"] ?? $producto["prodnombre"],
                    (string)$prodcod,
                    $precio,
                    0,
                    $ctd,
                    "PHYSICAL_GOODS"
                );
            }

            $PayPalRestApi = new PayPalRestApi(
                Context::getContextByKey("PAYPAL_CLIENT_ID"),
                Context::getContextByKey("PAYPAL_CLIENT_SECRET")
            );
            $PayPalRestApi->getAccessToken();
            $response = $PayPalRestApi->createOrder($PayPalOrder);

            if (!isset($response->id, $response->links)) {
                $detail = $response->details[0]->description ?? ($response->message ?? "Respuesta inválida de PayPal");
                error_log("PayPal createOrder rechazó la orden: " . json_encode($response));
                Site::redirectToWithMsg(
                    "index.php?page=Mnt-Checkout-Checkout",
                    "PayPal rechazó la orden: " . $detail
                );
                return;
            }

            foreach ($response->links as $link) {
                if ($link->rel === "approve" && parse_url($link->href, PHP_URL_SCHEME) === "https"
                    && in_array(parse_url($link->href, PHP_URL_HOST), ["www.paypal.com", "www.sandbox.paypal.com"], true)) {
                    $_SESSION["checkout_order"] = [
                        "id" => $response->id,
                        "usuario" => $usercod,
                        "lineas" => CarretillaDao::orderLines($items),
                        "importe" => $PayPalOrder->getOrder()["purchase_units"][0]["amount"]["value"]
                    ];
                    Site::redirectTo($link->href);
                    die();
                }
            }

            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "No se recibió enlace de aprobación de PayPal.");
        } catch (\Throwable $ex) {
            error_log("Error PayPal Checkout: " . $ex->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "No se pudo conectar con PayPal. Intenta nuevamente.");
        }
    }

    private function generarXsrfToken(): string
    {
        return $_SESSION["CHECKOUT_XSRF_TOKEN"] ??= bin2hex(random_bytes(16));
    }
}