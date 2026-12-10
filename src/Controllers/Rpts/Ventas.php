<?php

namespace Controllers\Rpts;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Dao\Store\Producto as ProductoDao;
use Dao\Store\Venta as VentaDao;
use Views\Renderer;

const VENTAS_RPT_VIEW = "rpts/ventas";

class Ventas extends PrivateController
{
    public function run(): void
    {
        $filtros = array(
            "desde" => $_GET["desde"] ?? "",
            "hasta" => $_GET["hasta"] ?? "",
            "estado" => $_GET["estado"] ?? "",
            "prodcod" => intval($_GET["prodcod"] ?? 0),
            "usercod" => intval($_GET["usercod"] ?? 0)
        );

        $ventas = VentaDao::getReporte($filtros);
        $porProducto = VentaDao::getReportePorProducto($filtros);

        $estados = array(
            array("cod" => "", "dsc" => "Todos"),
            array("cod" => "PEN", "dsc" => "Pendiente"),
            array("cod" => "PAG", "dsc" => "Pagada"),
            array("cod" => "ANU", "dsc" => "Anulada")
        );
        $estadoOptions = array();
        foreach ($estados as $estado) {
            $estadoOptions[] = array(
                "cod" => $estado["cod"],
                "dsc" => $estado["dsc"],
                "selectedAttr" => $estado["cod"] === $filtros["estado"] ? "selected" : ""
            );
        }

        $productoOptions = array();
        foreach (ProductoDao::getAll() as $producto) {
            $productoOptions[] = array(
                "prodcod" => $producto["prodcod"],
                "prodnombre" => $producto["prodnombre"],
                "selectedAttr" => intval($producto["prodcod"]) === $filtros["prodcod"] ? "selected" : ""
            );
        }

        $usuarioOptions = array();
        foreach (SecurityDao::getUsuarios() as $usuario) {
            $usuarioOptions[] = array(
                "usercod" => $usuario["usercod"],
                "useremail" => $usuario["useremail"],
                "selectedAttr" => intval($usuario["usercod"]) === $filtros["usercod"] ? "selected" : ""
            );
        }

        Renderer::render(VENTAS_RPT_VIEW, array_merge($filtros, array(
            "filtros" => $filtros,
            "estados" => $estadoOptions,
            "productos" => $productoOptions,
            "usuarios" => $usuarioOptions,
            "ventas" => $ventas,
            "hasVentas" => count($ventas) > 0,
            "porProducto" => $porProducto,
            "hasPorProducto" => count($porProducto) > 0,
            "totalVentas" => number_format(array_sum(array_column($ventas, "ventatotal")), 2, ".", ""),
            "totalProductos" => number_format(array_sum(array_column($porProducto, "subtotal")), 2, ".", "")
        )));
    }
}
