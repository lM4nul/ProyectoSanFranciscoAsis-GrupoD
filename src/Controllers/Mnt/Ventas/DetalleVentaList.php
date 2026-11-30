<?php

namespace Controllers\Mnt\Ventas;

use Controllers\PublicController;
use Dao\Store\Venta as VentaDao;
use Dao\Store\DetalleVenta as DetalleVentaDao;
use Views\Renderer;
use Utilities\Site;

const DETALLE_VENTA_LIST_VIEW = "mnt/ventas/detalleVentaList";
const DETALLE_VENTA_VENTA_LIST_URL = "index.php?page=Mnt-Ventas-VentaList";

class DetalleVentaList extends PublicController
{
    public function run(): void
    {
        $tmpVentacod = $_GET["ventacod"] ?? "NA";
        if ($tmpVentacod === "NA") {
            Site::redirectToWithMsg(DETALLE_VENTA_VENTA_LIST_URL, "El Código de la Venta no fue enviado a este listado");
        }
        if (!is_numeric($tmpVentacod) || intval($tmpVentacod) <= 0) {
            Site::redirectToWithMsg(DETALLE_VENTA_VENTA_LIST_URL, "El Código de la Venta no es válido");
        }
        $ventacod = intval($tmpVentacod);
        $tmpVentaRow = VentaDao::getById($ventacod);
        if (!$tmpVentaRow) {
            Site::redirectToWithMsg(DETALLE_VENTA_VENTA_LIST_URL, "La venta no existe");
        }

        $viewData = [
            "ventacod" => $ventacod,
            "username" => $tmpVentaRow["username"] ?? "",
            "ventafch" => $tmpVentaRow["ventafch"] ?? "",
            "ventatotal" => $tmpVentaRow["ventatotal"] ?? "",
            "ventaest" => $tmpVentaRow["ventaest"] ?? "",
            "detalles" => DetalleVentaDao::getByVenta($ventacod)
        ];
        Renderer::render(
            DETALLE_VENTA_LIST_VIEW,
            $viewData
        );
    }
}
