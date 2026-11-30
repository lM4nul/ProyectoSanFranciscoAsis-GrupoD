<?php

namespace Dao\Store;

use Dao\Table;

const STORE_DETALLE_VENTA_SELECT_ALL = "SELECT `d`.`detallecod`,`d`.`ventacod`,`d`.`prodcod`,`d`.`detallenombre`,`d`.`detallecantidad`,`d`.`detalleprecio`,`d`.`detallesubtotal`, `p`.`prodnombre` FROM `detalle_venta` `d` LEFT JOIN `producto` `p` ON `d`.`prodcod` = `p`.`prodcod` ORDER BY `d`.`detallecod`;";
const STORE_DETALLE_VENTA_SELECT_BY_VENTA = "SELECT `d`.`detallecod`,`d`.`ventacod`,`d`.`prodcod`,`d`.`detallenombre`,`d`.`detallecantidad`,`d`.`detalleprecio`,`d`.`detallesubtotal`, `p`.`prodnombre` FROM `detalle_venta` `d` LEFT JOIN `producto` `p` ON `d`.`prodcod` = `p`.`prodcod` WHERE `d`.`ventacod` = :ventacod ORDER BY `d`.`detallecod`;";
const STORE_DETALLE_VENTA_SELECT_BY_ID = "SELECT `d`.`detallecod`,`d`.`ventacod`,`d`.`prodcod`,`d`.`detallenombre`,`d`.`detallecantidad`,`d`.`detalleprecio`,`d`.`detallesubtotal`, `p`.`prodnombre` FROM `detalle_venta` `d` LEFT JOIN `producto` `p` ON `d`.`prodcod` = `p`.`prodcod` WHERE `d`.`detallecod` = :detallecod;";
const STORE_DETALLE_VENTA_INSERT = "insert into `detalle_venta` ( `ventacod`, `prodcod`, `detallenombre`, `detallecantidad`, `detalleprecio`, `detallesubtotal`) values (:ventacod, :prodcod, :detallenombre, :detallecantidad, :detalleprecio, :detallesubtotal);";
const STORE_DETALLE_VENTA_UPDATE = "update `detalle_venta` set `ventacod` = :ventacod, `prodcod` = :prodcod, `detallenombre` = :detallenombre, `detallecantidad` = :detallecantidad, `detalleprecio` = :detalleprecio, `detallesubtotal` = :detallesubtotal where `detallecod` = :detallecod;";
const STORE_DETALLE_VENTA_DELETE = "delete from `detalle_venta` where `detallecod` = :detallecod;";
const STORE_DETALLE_VENTA_SELECT_PRODUCTO_COUNT = "SELECT COUNT(`d`.`detallecod`) AS `total` FROM `detalle_venta` `d` WHERE `d`.`prodcod` = :prodcod;";
const STORE_DETALLE_VENTA_SUM_CANTIDAD_BY_VENTA = "SELECT COALESCE(SUM(`detallecantidad`),0) AS `total` FROM `detalle_venta` WHERE `ventacod` = :ventacod;";
const STORE_DETALLE_VENTA_SUM_CANTIDAD_BY_VENTA_EXCLUDE = "SELECT COALESCE(SUM(`detallecantidad`),0) AS `total` FROM `detalle_venta` WHERE `ventacod` = :ventacod AND `detallecod` <> :detallecod;";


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

    public static function getAll(): array
    {
        return self::obtenerRegistros(
            STORE_DETALLE_VENTA_SELECT_ALL,
            []
        );
    }

    public static function getByVenta(int $ventacod): array
    {
        return self::obtenerRegistros(
            STORE_DETALLE_VENTA_SELECT_BY_VENTA,
            [
                "ventacod" => $ventacod
            ]
        );
    }

    public static function getById(int $detallecod)
    {
        return self::obtenerUnRegistro(
            STORE_DETALLE_VENTA_SELECT_BY_ID,
            [
                "detallecod" => $detallecod
            ]
        );
    }

    public static function new(
        int $ventacod,
        int $prodcod,
        string $detallenombre,
        int $detallecantidad,
        float $detalleprecio,
        float $detallesubtotal
    ) {
        return self::executeNonQuery(
            STORE_DETALLE_VENTA_INSERT,
            [
                "ventacod" => $ventacod,
                "prodcod" => $prodcod,
                "detallenombre" => $detallenombre,
                "detallecantidad" => $detallecantidad,
                "detalleprecio" => $detalleprecio,
                "detallesubtotal" => $detallesubtotal
            ]
        );
    }

    public static function update(
        int $ventacod,
        int $prodcod,
        string $detallenombre,
        int $detallecantidad,
        float $detalleprecio,
        float $detallesubtotal,
        int $detallecod
    ) {
        return self::executeNonQuery(
            STORE_DETALLE_VENTA_UPDATE,
            [
                "ventacod" => $ventacod,
                "prodcod" => $prodcod,
                "detallenombre" => $detallenombre,
                "detallecantidad" => $detallecantidad,
                "detalleprecio" => $detalleprecio,
                "detallesubtotal" => $detallesubtotal,
                "detallecod" => $detallecod
            ]
        );
    }

    public static function delete(int $detallecod)
    {
        return self::executeNonQuery(
            STORE_DETALLE_VENTA_DELETE,
            [
                "detallecod" => $detallecod
            ]
        );
    }

    public static function productoEnUso(int $prodcod): bool
    {
        $tmpCount = self::obtenerUnRegistro(
            STORE_DETALLE_VENTA_SELECT_PRODUCTO_COUNT,
            [
                "prodcod" => $prodcod
            ]
        );
        return $tmpCount !== false && $tmpCount !== null && intval($tmpCount["total"]) > 0;
    }

    public static function sumCantidadByVenta(int $ventacod, int $excluirDetallecod = 0): int
    {
        if ($excluirDetallecod > 0) {
            $tmpRow = self::obtenerUnRegistro(
                STORE_DETALLE_VENTA_SUM_CANTIDAD_BY_VENTA_EXCLUDE,
                [
                    "ventacod" => $ventacod,
                    "detallecod" => $excluirDetallecod
                ]
            );
        } else {
            $tmpRow = self::obtenerUnRegistro(
                STORE_DETALLE_VENTA_SUM_CANTIDAD_BY_VENTA,
                [
                    "ventacod" => $ventacod
                ]
            );
        }
        return ($tmpRow !== false && $tmpRow !== null) ? intval($tmpRow["total"]) : 0;
    }
}
