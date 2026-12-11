<?php

namespace Dao\Store;

use Dao\Table;

const STORE_CARRETILLA_SELECT_BY_USER = "SELECT c.`usercod`, c.`prodcod`, c.`crrctd`, c.`crrprc`, c.`crrfching`, c.`crrexpira`, c.`crrest`,
    p.`prodnombre`, p.`prodimagen`, p.`prodstock`, p.`prodprecio` AS `prodprecioactual`, p.`prodest`
    FROM `carretilla` c
    INNER JOIN `producto` p ON CAST(c.`prodcod` AS CHAR) = p.`prodcod`
    WHERE CAST(c.`usercod` AS CHAR) = :usercod AND c.`crrest` = 'ACT' AND c.`crrexpira` > NOW()
    ORDER BY c.`prodcod`";

const STORE_CARRETILLA_SELECT_ITEM = "SELECT `usercod`, `prodcod`, `crrctd`, `crrprc`, `crrfching`, `crrexpira`, `crrest`
    FROM `carretilla`
    WHERE CAST(`usercod` AS CHAR) = :usercod AND CAST(`prodcod` AS CHAR) = :prodcod;";

const STORE_CARRETILLA_RESERVED_QTY = "SELECT IFNULL(SUM(`crrctd`), 0) AS `reserved`
    FROM `carretilla`
    WHERE CAST(`prodcod` AS CHAR) = :prodcod AND `crrest` = 'ACT' AND `crrexpira` > NOW();";

const STORE_CARRETILLA_PRODUCTO_FOR_UPDATE = "SELECT `prodcod`, `prodnombre`, `prodprecio`, `prodstock`, `prodest`, `proddescripcion`
    FROM `producto`
    WHERE `prodcod` = :prodcod
    FOR UPDATE;";

const STORE_CARRETILLA_PRODUCTO = "SELECT `prodcod`, `prodnombre`, `prodprecio`, `prodstock`, `prodest`
    FROM `producto`
    WHERE `prodcod` = :prodcod;";

const STORE_CARRETILLA_INSERT = "INSERT INTO `carretilla`
    (`usercod`, `prodcod`, `crrctd`, `crrprc`, `crrfching`, `crrexpira`, `crrest`)
    VALUES (:usercod, :prodcod, :crrctd, :crrprc, :crrfching, :crrexpira, 'ACT')
    ON DUPLICATE KEY UPDATE
        `crrctd` = :crrctd_u,
        `crrprc` = :crrprc_u,
        `crrfching` = :crrfching_u,
        `crrexpira` = :crrexpira_u,
        `crrest` = 'ACT';";

const STORE_CARRETILLA_UPDATE_QTY = "UPDATE `carretilla`
    SET `crrctd` = :crrctd, `crrexpira` = :crrexpira, `crrest` = 'ACT'
    WHERE CAST(`usercod` AS CHAR) = :usercod AND CAST(`prodcod` AS CHAR) = :prodcod;";

const STORE_CARRETILLA_DELETE = "DELETE FROM `carretilla`
    WHERE CAST(`usercod` AS CHAR) = :usercod AND CAST(`prodcod` AS CHAR) = :prodcod;";

const STORE_CARRETILLA_CLEAR = "DELETE FROM `carretilla`
    WHERE CAST(`usercod` AS CHAR) = :usercod;";

const STORE_CARRETILLA_EXPIRE_USER = "UPDATE `carretilla`
    SET `crrest` = 'EXP'
    WHERE CAST(`usercod` AS CHAR) = :usercod AND `crrest` = 'ACT' AND `crrexpira` <= NOW();";

const STORE_CARRETILLA_CONFIRM_USER = "UPDATE `carretilla`
    SET `crrest` = 'CNF'
    WHERE CAST(`usercod` AS CHAR) = :usercod AND `crrest` = 'ACT' AND `crrexpira` > NOW();";

const STORE_CARRETILLA_TOTAL = "SELECT IFNULL(SUM(`crrctd` * `crrprc`), 0) AS `total`
    FROM `carretilla`
    WHERE CAST(`usercod` AS CHAR) = :usercod AND `crrest` = 'ACT' AND `crrexpira` > NOW();";

const STORE_CARRETILLA_DECREASE_STOCK = "UPDATE `producto`
    SET `prodstock` = `prodstock` - :crrctd
    WHERE `prodcod` = :prodcod AND `prodstock` >= :crrctd_chk;";

class Carretilla extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }

    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function getByUser(string $usercod, &$conn = null): array
    {
        $sql = STORE_CARRETILLA_SELECT_BY_USER . ($conn !== null ? " FOR UPDATE" : "");
        return self::obtenerRegistros($sql, ["usercod" => $usercod], $conn);
    }

    public static function orderLines(array $items): array
    {
        return array_map(static function (array $item): array {
            return [
                "prodcod" => (string) $item["prodcod"],
                "cantidad" => (int) $item["crrctd"],
                "precio" => number_format((float) $item["crrprc"], 2, ".", "")
            ];
        }, $items);
    }

    public static function getItem(string $usercod, string $prodcod, &$conn = null)
    {
        return self::obtenerUnRegistro(STORE_CARRETILLA_SELECT_ITEM, [
            "usercod" => $usercod,
            "prodcod" => $prodcod
        ], $conn);
    }

    public static function getReservedQty(string $prodcod, &$conn = null): int
    {
        $row = self::obtenerUnRegistro(STORE_CARRETILLA_RESERVED_QTY, ["prodcod" => $prodcod], $conn);
        return ($row !== false && $row !== null) ? intval($row["reserved"]) : 0;
    }

    public static function getProducto(string $prodcod, &$conn = null)
    {
        return self::obtenerUnRegistro(STORE_CARRETILLA_PRODUCTO, ["prodcod" => $prodcod], $conn);
    }

    public static function getProductoForUpdate(string $prodcod, &$conn = null)
    {
        return self::obtenerUnRegistro(STORE_CARRETILLA_PRODUCTO_FOR_UPDATE, ["prodcod" => $prodcod], $conn);
    }

    public static function getDisponible(string $prodcod, &$conn = null): int
    {
        $producto = self::getProducto($prodcod, $conn);
        if ($producto === false || $producto === null) {
            return 0;
        }
        $reserved = self::getReservedQty($prodcod, $conn);
        $disponible = intval($producto["prodstock"]) - $reserved;
        return $disponible > 0 ? $disponible : 0;
    }

    public static function addOrUpdate(
        string $usercod,
        string $prodcod,
        int $ctd,
        float $prc,
        string $fching,
        string $expira,
        &$conn = null
    ) {
        return self::executeNonQuery(STORE_CARRETILLA_INSERT, [
            "usercod" => $usercod,
            "prodcod" => $prodcod,
            "crrctd" => $ctd,
            "crrprc" => $prc,
            "crrfching" => $fching,
            "crrexpira" => $expira,
            "crrctd_u" => $ctd,
            "crrprc_u" => $prc,
            "crrfching_u" => $fching,
            "crrexpira_u" => $expira
        ], $conn);
    }

    public static function updateQty(string $usercod, string $prodcod, int $ctd, string $expira, &$conn = null)
    {
        return self::executeNonQuery(STORE_CARRETILLA_UPDATE_QTY, [
            "usercod" => $usercod,
            "prodcod" => $prodcod,
            "crrctd" => $ctd,
            "crrexpira" => $expira
        ], $conn);
    }

    public static function remove(string $usercod, string $prodcod, &$conn = null)
    {
        return self::executeNonQuery(STORE_CARRETILLA_DELETE, [
            "usercod" => $usercod,
            "prodcod" => $prodcod
        ], $conn);
    }

    public static function clear(string $usercod, &$conn = null)
    {
        return self::executeNonQuery(STORE_CARRETILLA_CLEAR, ["usercod" => $usercod], $conn);
    }

    public static function expireForUser(string $usercod, &$conn = null)
    {
        return self::executeNonQuery(STORE_CARRETILLA_EXPIRE_USER, ["usercod" => $usercod], $conn);
    }

    public static function markConfirmedByUser(string $usercod, &$conn = null)
    {
        return self::executeNonQuery(STORE_CARRETILLA_CONFIRM_USER, ["usercod" => $usercod], $conn);
    }

    public static function getTotal(string $usercod): float
    {
        $row = self::obtenerUnRegistro(STORE_CARRETILLA_TOTAL, ["usercod" => $usercod]);
        return ($row !== false && $row !== null) ? floatval($row["total"]) : 0.0;
    }

    public static function decreaseStock(string $prodcod, int $ctd, &$conn = null): bool
    {
        $activeConn = ($conn !== null) ? $conn : self::getConn();
        $stmt = $activeConn->prepare(STORE_CARRETILLA_DECREASE_STOCK);
        $stmt->bindValue(":prodcod", $prodcod, \PDO::PARAM_STR);
        $stmt->bindValue(":crrctd", $ctd, \PDO::PARAM_INT);
        $stmt->bindValue(":crrctd_chk", $ctd, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
