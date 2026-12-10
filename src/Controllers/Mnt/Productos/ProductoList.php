<?php

namespace Controllers\Mnt\Productos;

use Controllers\PrivateController;
use Dao\Store\Carretilla as CarretillaDao;
use Dao\Store\Producto as ProductoDao;
use Views\Renderer;


const PRODUCTO_LIST_VIEW = "mnt/productos/productoList";
class ProductoList extends PrivateController
{
    public function run(): void
    {
        $productos = ProductoDao::getAll();
        $tmp = array();
        foreach ($productos as $producto) {
            $prodcod = (string) $producto["prodcod"];
            $reservado = CarretillaDao::getReservedQty($prodcod);
            $stockReal = intval($producto["prodstock"]);
            $disponible = $stockReal - $reservado;
            if ($disponible < 0) {
                $disponible = 0;
            }
            $producto["stockReal"] = $stockReal;
            $producto["stockReservado"] = $reservado;
            $producto["stockDisponible"] = $disponible;
            $tmp[] = $producto;
        }

        $viewData = [
            "productos" => $tmp,
            "canEdit" => $this->isFeatureAutorized("INV_EDIT")
        ];
        Renderer::render(
            PRODUCTO_LIST_VIEW,
            $viewData
        );
    }
}
