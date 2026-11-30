<?php

namespace Controllers\Mnt\Ventas;

use Controllers\PublicController;
use Dao\Store\Venta as VentaDao;
use Views\Renderer;


const VENTA_LIST_VIEW = "mnt/ventas/ventaList";
class VentaList extends PublicController
{
    public function run(): void
    {
        $viewData = [
            "ventas" => VentaDao::getAll()
        ];
        Renderer::render(
            VENTA_LIST_VIEW,
            $viewData
        );
    }
}
