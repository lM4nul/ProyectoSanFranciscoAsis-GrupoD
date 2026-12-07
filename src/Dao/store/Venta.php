<?php

namespace Dao\Store;

use Dao\Table;

const STORE_VENTA_INSERT = "INSERT INTO `venta`
    (`usercod`, `ventafch`, `ventatotal`, `ventaest`, `ventapagoref`, `ventadsc`)
    VALUES (:usercod, :ventafch, :ventatotal, 'PEN', :ventapagoref, :ventadsc);";

const STORE_VENTA_SELECT_BY_ID = "SELECT `ventacod`, `usercod`, `ventafch`, `ventatotal`, `ventaest`, `ventapagoref`, `ventadsc`
    FROM `venta`
    WHERE `ventacod` = :ventacod;";

const STORE_VENTA_SELECT_BY_USER = "SELECT `ventacod`, `usercod`, `ventafch`, `ventatotal`, `ventaest`, `ventapagoref`, `ventadsc`
    FROM `venta`
    WHERE `usercod` = :usercod
    ORDER BY `ventafch` DESC;";

const STORE_VENTA_MARK_PAGADA = "UPDATE `venta`
    SET `ventaest` = 'PAG', `ventapagoref` = :ventapagoref
    WHERE `ventacod` = :ventacod;";

class Venta extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }

    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function createVenta(
        int $usercod,
        float $total,
        ?string $dsc = null,
        ?string $pagoref = null,
        &$conn = null
    ): int {
        self::executeNonQuery(STORE_VENTA_INSERT, [
            "usercod" => $usercod,
            "ventafch" => date("Y-m-d H:i:s"),
            "ventatotal" => $total,
            "ventapagoref" => $pagoref,
            "ventadsc" => $dsc
        ], $conn);

        $activeConn = ($conn !== null) ? $conn : self::getConn();
        return intval($activeConn->lastInsertId());
    }

    public static function getById(int $ventacod)
    {
        return self::obtenerUnRegistro(STORE_VENTA_SELECT_BY_ID, ["ventacod" => $ventacod]);
    }

    public static function getByUser(int $usercod): array
    {
        return self::obtenerRegistros(STORE_VENTA_SELECT_BY_USER, ["usercod" => $usercod]);
    }

    public static function markPagada(int $ventacod, ?string $pagoref = null, &$conn = null)
    {
        return self::executeNonQuery(STORE_VENTA_MARK_PAGADA, [
            "ventacod" => $ventacod,
            "ventapagoref" => $pagoref
        ], $conn);
    }
}
