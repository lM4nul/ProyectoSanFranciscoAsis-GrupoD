<?php

namespace Dao\Store;

use Dao\Table;

const STORE_DETALLE_VENTA_INSERT = "INSERT INTO `detalle_venta`
    (`ventacod`, `prodcod`, `detallenombre`, `detallecantidad`, `detalleprecio`, `detallesubtotal`)
    VALUES (:ventacod, :prodcod, :detallenombre, :detallecantidad, :detalleprecio, :detallesubtotal);";

const STORE_DETALLE_VENTA_SELECT_BY_VENTA = "SELECT `detallecod`, `ventacod`, `prodcod`, `detallenombre`, `detallecantidad`, `detalleprecio`, `detallesubtotal`
    FROM `detalle_venta`
    WHERE `ventacod` = :ventacod;";

class DetalleVenta extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }

    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function addDetalle(
        int $ventacod,
        string $prodcod,
        string $nombre,
        int $cantidad,
        float $precio,
        float $subtotal,
        &$conn = null
    ) {
        return self::executeNonQuery(STORE_DETALLE_VENTA_INSERT, [
            "ventacod" => $ventacod,
            "prodcod" => $prodcod,
            "detallenombre" => $nombre,
            "detallecantidad" => $cantidad,
            "detalleprecio" => $precio,
            "detallesubtotal" => $subtotal
        ], $conn);
    }

    public static function getByVenta(int $ventacod): array
    {
        return self::obtenerRegistros(STORE_DETALLE_VENTA_SELECT_BY_VENTA, ["ventacod" => $ventacod]);
    }
}
