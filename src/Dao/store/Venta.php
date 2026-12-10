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

const STORE_VENTA_REPORT = "SELECT v.`ventacod`, v.`ventafch`, v.`ventatotal`, v.`ventaest`,
    u.`usercod`, u.`useremail`, u.`username`,
    (SELECT GROUP_CONCAT(CONCAT(d.`detallenombre`, ' x', d.`detallecantidad`) SEPARATOR ', ')
       FROM `detalle_venta` d WHERE d.`ventacod` = v.`ventacod`) AS `productos`
    FROM `venta` v
    INNER JOIN `usuario` u ON u.`usercod` = CAST(v.`usercod` AS CHAR)
    WHERE (:desde = '' OR DATE(v.`ventafch`) >= :desde)
      AND (:hasta = '' OR DATE(v.`ventafch`) <= :hasta)
      AND (:estado = '' OR v.`ventaest` = :estado)
      AND (:usercod IN ('', '0') OR v.`usercod` = :usercod)
      AND (:prodcod IN ('', '0') OR EXISTS (
            SELECT 1 FROM `detalle_venta` d2
            WHERE d2.`ventacod` = v.`ventacod` AND d2.`prodcod` = :prodcod))
    ORDER BY v.`ventafch` DESC;";

const STORE_VENTA_REPORT_PRODUCTOS = "SELECT d.`prodcod`,
    COALESCE(p.`prodnombre`, d.`detallenombre`) AS `prodnombre`,
    SUM(d.`detallecantidad`) AS `unidades`,
    SUM(d.`detallesubtotal`) AS `subtotal`
    FROM `detalle_venta` d
    INNER JOIN `venta` v ON v.`ventacod` = d.`ventacod`
    LEFT JOIN `producto` p ON p.`prodcod` = CAST(d.`prodcod` AS CHAR)
    WHERE (:desde = '' OR DATE(v.`ventafch`) >= :desde)
      AND (:hasta = '' OR DATE(v.`ventafch`) <= :hasta)
      AND (:estado = '' OR v.`ventaest` = :estado)
      AND (:usercod IN ('', '0') OR v.`usercod` = :usercod)
      AND (:prodcod IN ('', '0') OR d.`prodcod` = :prodcod)
    GROUP BY d.`prodcod`, `prodnombre`
    ORDER BY `subtotal` DESC;";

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
        string $usercod,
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

    public static function getByUser(string $usercod): array
    {
        return self::obtenerRegistros(STORE_VENTA_SELECT_BY_USER, ["usercod" => $usercod]);
    }

    public static function getReporte(array $filtros): array
    {
        return self::obtenerRegistros(STORE_VENTA_REPORT, self::reportParams($filtros));
    }

    public static function getReportePorProducto(array $filtros): array
    {
        return self::obtenerRegistros(STORE_VENTA_REPORT_PRODUCTOS, self::reportParams($filtros));
    }

    private static function reportParams(array $filtros): array
    {
        return array(
            "desde" => (string)($filtros["desde"] ?? ""),
            "hasta" => (string)($filtros["hasta"] ?? ""),
            "estado" => (string)($filtros["estado"] ?? ""),
            "usercod" => (string) ($filtros["usercod"] ?? ""),
            "prodcod" => (string) ($filtros["prodcod"] ?? "")
        );
    }

    public static function markPagada(int $ventacod, ?string $pagoref = null, &$conn = null)
    {
        return self::executeNonQuery(STORE_VENTA_MARK_PAGADA, [
            "ventacod" => $ventacod,
            "ventapagoref" => $pagoref
        ], $conn);
    }
}
