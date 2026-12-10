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

        $usercod = Security::getUserId();

        if (isset($_GET["token"]) && $_GET["token"] !== "") {
            $this->procesarRetornoPayPal($usercod, $_GET["token"]);
            return;
        }

        $ventacod = intval($_SESSION["checkout_last_ventacod"] ?? 0);
        if ($ventacod <= 0) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Catalogo", "No hay una orden confirmada para mostrar.");
            return;
        }

        $venta = VentaDao::getById($ventacod);
        if ($venta === false || $venta === null || (string) $venta["usercod"] !== $usercod) {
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
        Site::addLink("public/css/productos.css");
        Renderer::render("mnt/checkout/accept", $viewData);
    }

    private function procesarRetornoPayPal(string $usercod, string $token): void
    {
        $sessionOrderId = $_SESSION["orderid"] ?? "";
        if ($sessionOrderId === "" || $token !== $sessionOrderId) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Error", "Token de orden de PayPal inválido o expirado.");
            return;
        }

        try {
            $PayPalRestApi = new PayPalRestApi(
                Context::getContextByKey("PAYPAL_CLIENT_ID"),
                Context::getContextByKey("PAYPAL_CLIENT_SECRET")
            );
            $captureResult = $PayPalRestApi->captureOrder($sessionOrderId);

            if (!isset($captureResult->status) || $captureResult->status !== "COMPLETED") {
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Error", "El pago no fue aprobado o completado en PayPal.");
                return;
            }

            $conn = \Dao\Dao::getConn();
            $conn->beginTransaction();

            $items = CarretillaDao::getByUser($usercod);
            if (count($items) === 0) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "No se encontraron productos en la carretilla.");
                return;
            }

            $total = 0.0;
            $lineas = array();

            foreach ($items as $item) {
                $prodcod = (string) $item["prodcod"];
                $ctd = intval($item["crrctd"]);
                $precio = floatval($item["crrprc"]);
                $producto = CarretillaDao::getProductoForUpdate($prodcod, $conn);

                $subtotal = $ctd * $precio;
                $total += $subtotal;
                $lineas[] = array(
                    "prodcod" => $prodcod,
                    "nombre" => $producto["prodnombre"] ?? $item["prodnombre"],
                    "ctd" => $ctd,
                    "precio" => $precio,
                    "subtotal" => $subtotal
                );
            }

            $paypalJson = json_encode($captureResult);
            $ventacod = VentaDao::createVenta($usercod, $total, "Pago PayPal ID: " . $sessionOrderId, $paypalJson, $conn);

            if ($ventacod <= 0) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Error", "No se pudo registrar la venta en la base de datos.");
                return;
            }

            foreach ($lineas as $linea) {
                DetalleVentaDao::addDetalle(
                    $ventacod,
                    $linea["prodcod"],
                    $linea["nombre"],
                    $linea["ctd"],
                    $linea["precio"],
                    $linea["subtotal"],
                    $conn
                );
                CarretillaDao::decreaseStock($linea["prodcod"], $linea["ctd"], $conn);
            }

            CarretillaDao::markConfirmedByUser($usercod, $conn);
            self::clearConfirmed($usercod, $conn);

            $conn->commit();

            unset($_SESSION["orderid"]);
            $_SESSION["checkout_last_ventacod"] = $ventacod;

            Site::redirectTo("index.php?page=Mnt-Checkout-Accept");
        } catch (\Throwable $ex) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log("Error PayPal Accept: " . $ex->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Error", "Ocurrió un error al confirmar el pago con PayPal.");
        }
    }

    private static function clearConfirmed(string $usercod, &$conn = null): void
    {
        $sql = "DELETE FROM `carretilla` WHERE `usercod` = :usercod AND `crrest` = 'CNF';";
        $activeConn = ($conn !== null) ? $conn : \Dao\Dao::getConn();
        $stmt = $activeConn->prepare($sql);
        $stmt->bindValue(":usercod", $usercod, \PDO::PARAM_STR);
        $stmt->execute();
    }
}