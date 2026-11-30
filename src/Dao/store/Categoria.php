<?php

namespace Dao\Store;

use Dao\Table;

const STORE_CATEGORIA_SELECT_ALL = "SELECT `catcod`,`catnombre` FROM `categoria`";
const STORE_CATEGORIA_SELECT_BY_ID = "SELECT `catcod`,`catnombre` FROM `categoria` where `catcod` = :catcod;";
const STORE_CATEGORIA_INSERT = "insert into `categoria` ( `catnombre`) values (:catnombre);";
const STORE_CATEGORIA_UPDATE = "update `categoria` set `catnombre` = :catnombre where `catcod` = :catcod;";
const STORE_CATEGORIA_DELETE = "delete from `categoria` where `catcod` = :catcod;";
const STORE_CATEGORIA_SELECT_PRODUCTOS_COUNT = "SELECT COUNT(`p`.`prodcod`) AS `total` FROM `producto` `p` WHERE `p`.`catcod` = :catcod;";


class Categoria extends Table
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
            STORE_CATEGORIA_SELECT_ALL,
            []
        );
    }
    public static function getById(int $catcod)
    {
        return self::obtenerUnRegistro(
            STORE_CATEGORIA_SELECT_BY_ID,
            [
                "catcod" => $catcod
            ]
        );
    }
    public static function new(
        string $catnombre
    ) {
        return self::executeNonQuery(
            STORE_CATEGORIA_INSERT,
            [
                "catnombre" => $catnombre
            ]
        );
    }

    public static function update(
        string $catnombre,
        int $catcod
    ) {
        return self::executeNonQuery(
            STORE_CATEGORIA_UPDATE,
            [
                "catnombre" => $catnombre,
                "catcod" => $catcod
            ]
        );
    }

    public static function delete(int $catcod)
    {
        return self::executeNonQuery(
            STORE_CATEGORIA_DELETE,
            [
                "catcod" => $catcod
            ]
        );
    }

    public static function tieneProductos(int $catcod): bool
    {
        $tmpCount = self::obtenerUnRegistro(
            STORE_CATEGORIA_SELECT_PRODUCTOS_COUNT,
            [
                "catcod" => $catcod
            ]
        );
        return $tmpCount !== false && $tmpCount !== null && intval($tmpCount["total"]) > 0;
    }
}
