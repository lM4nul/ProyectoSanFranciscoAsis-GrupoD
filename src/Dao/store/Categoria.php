<?php

namespace Dao\Store;

use Dao\Table;

const CATEGORIA_SELECT_ALL = "SELECT `catcod`,`catnombre` FROM `categoria`";
const CATEGORIA_SELECT_BY_ID = "SELECT `catcod`,`catnombre` FROM `categoria` where `catcod` = :catcod;";
const CATEGORIA_INSERT = "insert into `categoria` ( `catcod`, `catnombre`) values (:catcod, :catnombre);";
const CATEGORIA_UPDATE = "update `categoria` set `catnombre` = :catnombre where `catcod` = :catcod;";
const CATEGORIA_DELETE = "delete from `categoria` where `catcod` = :catcod;";
const CATEGORIA_SELECT_PRODUCTOS_COUNT = "SELECT COUNT(`p`.`prodcod`) AS `total` FROM `producto` `p` WHERE `p`.`catcod` = :catcod;";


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
           CATEGORIA_SELECT_ALL,[]     
        );
    }
    public static function getById(string $catcod)
    {
        return self::obtenerUnRegistro(
            CATEGORIA_SELECT_BY_ID,
            [
                "catcod" => $catcod
            ]
        );
    }
    public static function hasAutomaticCode(): bool
    {
        return self::hasAutoCode("categoria", "catcod");
    }

    public static function new(
        string $catcod,
        string $catnombre
    ) {
        return self::executeNonQuery(
            CATEGORIA_INSERT,
            [
                "catcod" => self::hasAutomaticCode() ? null : $catcod,
                "catnombre" => $catnombre
            ]
        );
    }

    public static function update(
        string $catnombre,
        string $catcod
    ) {
        return self::executeNonQuery(
            CATEGORIA_UPDATE,
            [
                "catnombre" => $catnombre,
                "catcod" => $catcod
            ]
        );
    }

    public static function delete(string $catcod)
    {
        return self::executeNonQuery(
            CATEGORIA_DELETE,
            [
                "catcod" => $catcod
            ]
        );
    }

    public static function tieneProductos(string $catcod): bool
    {
        $tmpCount = self::obtenerUnRegistro(
            CATEGORIA_SELECT_PRODUCTOS_COUNT,
            [
                "catcod" => $catcod
            ]
        );
        return $tmpCount !== false && $tmpCount !== null && intval($tmpCount["total"]) > 0;
    }
}
