<?php

namespace Dao\Store;

use Dao\Table;

const CATEGORIA_SELECT_ALL = "SELECT `catcod`,`catnombre` FROM `categoria`";
const CATEGORIA_SELECT_BY_ID = "SELECT `catcod`,`catnombre` FROM `categoria` where `catcod` = :catcod;";
const CATEGORIA_INSERT = "insert into `categoria` ( `catnombre`) values (:catnombre);";
const CATEGORIA_UPDATE = "update `categoria` set `catnombre` = :catnombre where `catcod` = :catcod;";
const CATEGORIA_DELETE = "delete from `categoria` where `catcod` = :catcod;";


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
    public static function getById(int $catcod)
    {
        return self::obtenerUnRegistro(
            CATEGORIA_SELECT_BY_ID,
            [
                "catcod" => $catcod
            ]
        );
    }
    public static function new(
        string $catnombre
    ) {
        return self::executeNonQuery(
            CATEGORIA_INSERT,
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
            CATEGORIA_UPDATE,
            [
                "catnombre" => $catnombre,
                "catcod" => $catcod
            ]
        );
    }

    public static function delete(int $catcod)
    {
        return self::executeNonQuery(
            CATEGORIA_DELETE,
            [
                "catcod" => $catcod
            ]
        );
    }
}
