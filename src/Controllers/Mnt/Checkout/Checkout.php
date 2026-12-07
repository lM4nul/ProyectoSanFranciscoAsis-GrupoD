<?php

namespace Controllers\Mnt\Checkout;

use Controllers\PublicController;
use Dao\Store\Carretilla as CarretillaDao;
use Dao\Store\DetalleVenta as DetalleVentaDao;
use Dao\Store\Venta as VentaDao;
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
        Site::addLink("public/css/productos.css");
        Renderer::render("mnt/checkout/checkout", $viewData);
    }

    private function procesarConfirmacion(int $usercod): void
    {
        $token = $_POST["xsftoken"] ?? "";
        if (!isset($_SESSION["CHECKOUT_XSRF_TOKEN"]) || $token !== $_SESSION["CHECKOUT_XSRF_TOKEN"]) {
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "Solicitud inválida. Intente de nuevo.");
            return;
        }

        try {
            $conn = \Dao\Dao::getConn();
            $conn->beginTransaction();

            CarretillaDao::expireForUser($usercod, $conn);
            $items = CarretillaDao::getByUser($usercod);

            if (count($items) === 0) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Cart", "La carretilla está vacía o las reservas expiraron.");
                return;
            }

            $total = 0.0;
            $lineas = array();

            foreach ($items as $item) {
                $prodcod = intval($item["prodcod"]);
                $ctd = intval($item["crrctd"]);
                $precio = floatval($item["crrprc"]);

                $producto = CarretillaDao::getProductoForUpdate($prodcod, $conn);
                if ($producto === false || $producto === null || $producto["prodest"] !== "ACT") {
                    $conn->rollBack();
                    Site::redirectToWithMsg(
                        "index.php?page=Mnt-Checkout-Cart",
                        "El producto '" . $item["prodnombre"] . "' ya no está disponible."
                    );
                    return;
                }

                $reservedTotal = CarretillaDao::getReservedQty($prodcod, $conn);
                $stockReal = intval($producto["prodstock"]);
                $disponible = $stockReal - $reservedTotal + $ctd; // disponible considerando la reserva propia

                if ($ctd > $disponible) {
                    $conn->rollBack();
                    Site::redirectToWithMsg(
                        "index.php?page=Mnt-Checkout-Cart",
                        "No hay stock suficiente para '" . $producto["prodnombre"] . "'. Disponible: " . max(0, $disponible) . "."
                    );
                    return;
                }

                $subtotal = $ctd * $precio;
                $total += $subtotal;
                $lineas[] = array(
                    "prodcod" => $prodcod,
                    "nombre" => $producto["prodnombre"],
                    "ctd" => $ctd,
                    "precio" => $precio,
                    "subtotal" => $subtotal
                );
            }

            $ventacod = VentaDao::createVenta($usercod, $total, "Compra desde carretilla", null, $conn);
            if ($ventacod <= 0) {
                $conn->rollBack();
                Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "No se pudo crear la orden.");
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

                $actualizado = CarretillaDao::decreaseStock($linea["prodcod"], $linea["ctd"], $conn);
                if (!$actualizado) {
                    $conn->rollBack();
                    Site::redirectToWithMsg(
                        "index.php?page=Mnt-Checkout-Cart",
                        "No se pudo confirmar el stock para '" . $linea["nombre"] . "'. Intente nuevamente."
                    );
                    return;
                }
            }

            CarretillaDao::markConfirmedByUser($usercod, $conn);
            // Limpia confirmados para mantener la carretilla limpia
            self::clearConfirmed($usercod, $conn);

            $conn->commit();
            $_SESSION["checkout_last_ventacod"] = $ventacod;
            Site::redirectTo("index.php?page=Mnt-Checkout-Accept");
        } catch (\Throwable $ex) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            Site::redirectToWithMsg("index.php?page=Mnt-Checkout-Checkout", "Ocurrió un error al confirmar la compra.");
        }
    }

    private static function clearConfirmed(int $usercod, &$conn = null): void
    {
        $sql = "DELETE FROM `carretilla` WHERE `usercod` = :usercod AND `crrest` = 'CNF';";
        $params = ["usercod" => $usercod];
        $activeConn = ($conn !== null) ? $conn : \Dao\Dao::getConn();
        $stmt = $activeConn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(":" . $key, $value, \PDO::PARAM_INT);
        }
        $stmt->execute();
    }

    private function generarXsrfToken(): string
    {
        $token = bin2hex(random_bytes(16));
        $_SESSION["CHECKOUT_XSRF_TOKEN"] = $token;
        return $token;
    }
}
