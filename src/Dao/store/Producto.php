<?php

namespace Dao\Store;

use Dao\Table;

const STORE_PRODUCTO_SELECT_ALL = "SELECT `prodcod`,`catcod`,`prodnombre`,`proddescripcion`,`prodprincipio`,`prodpresentacion`,`prodrequiereceta`,`prodprecio`,`prodstock`,`prodimagen`,`prodest` FROM `producto`";
const STORE_PRODUCTO_SELECT_BY_ID = "SELECT `prodcod`,`catcod`,`prodnombre`,`proddescripcion`,`prodprincipio`,`prodpresentacion`,`prodrequiereceta`,`prodprecio`,`prodstock`,`prodimagen`,`prodest` FROM `producto` where `prodcod` = :prodcod;";
const STORE_PRODUCTO_INSERT = "insert into `producto` (`prodcod`, `catcod`, `prodnombre`, `proddescripcion`, `prodprincipio`, `prodpresentacion`, `prodrequiereceta`, `prodprecio`, `prodstock`, `prodimagen`, `prodest`) values (:prodcod, :catcod, :prodnombre, :proddescripcion, :prodprincipio, :prodpresentacion, :prodrequiereceta, :prodprecio, :prodstock, :prodimagen, :prodest);";
const STORE_PRODUCTO_UPDATE = "update `producto` set `catcod` = :catcod, `prodnombre` = :prodnombre, `proddescripcion` = :proddescripcion, `prodprincipio` = :prodprincipio, `prodpresentacion` = :prodpresentacion, `prodrequiereceta` = :prodrequiereceta, `prodprecio` = :prodprecio, `prodstock` = :prodstock, `prodimagen` = :prodimagen, `prodest` = :prodest where `prodcod` = :prodcod;";
const STORE_PRODUCTO_DELETE = "delete from `producto` where `prodcod` = :prodcod;";
const STORE_PRODUCTO_SELECT_EN_USO = "SELECT (SELECT COUNT(*) FROM detalle_venta WHERE prodcod = :prodcod)
    + (SELECT COUNT(*) FROM carretilla WHERE CAST(prodcod AS CHAR) = :prodcod) AS total;";


class Producto extends Table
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
           STORE_PRODUCTO_SELECT_ALL,[]     
        );
    }
    public static function getById(string $prodcod)
    {
        return self::obtenerUnRegistro(
            STORE_PRODUCTO_SELECT_BY_ID,
            [
                "prodcod" => $prodcod
            ]
        );
    }
    public static function new(
        string $catcod,
        string $prodnombre,
        ?string $proddescripcion,
        ?string $prodprincipio,
        ?string $prodpresentacion,
        bool $prodrequiereceta,
        float $prodprecio,
        int $prodstock,
        ?string $prodimagen,
        string $prodest
    ) {
        return self::insertWithSequentialCode(
            "producto",
            "prodcod",
            "CODPRO",
            STORE_PRODUCTO_INSERT,
            [
                "catcod" => $catcod,
                "prodnombre" => $prodnombre,
                "proddescripcion" => $proddescripcion,
                "prodprincipio" => $prodprincipio,
                "prodpresentacion" => $prodpresentacion,
                "prodrequiereceta" => $prodrequiereceta,
                "prodprecio" => $prodprecio,
                "prodstock" => $prodstock,
                "prodimagen" => $prodimagen,
                "prodest" => $prodest
            ]
        );
    }

    public static function update(
        string $catcod,
        string $prodnombre,
        ?string $proddescripcion,
        ?string $prodprincipio,
        ?string $prodpresentacion,
        bool $prodrequiereceta,
        float $prodprecio,
        int $prodstock,
        ?string $prodimagen,
        string $prodest,
        string $prodcod
    ) {
        return self::executeNonQuery(
            STORE_PRODUCTO_UPDATE,
            [
                "catcod" => $catcod,
                "prodnombre" => $prodnombre,
                "proddescripcion" => $proddescripcion,
                "prodprincipio" => $prodprincipio,
                "prodpresentacion" => $prodpresentacion,
                "prodrequiereceta" => $prodrequiereceta,
                "prodprecio" => $prodprecio,
                "prodstock" => $prodstock,
                "prodimagen" => $prodimagen,
                "prodest" => $prodest,
                "prodcod" => $prodcod
            ]
        );
    }

    public static function delete(string $prodcod)
    {
        return self::executeNonQuery(
            STORE_PRODUCTO_DELETE,
            [
                "prodcod" => $prodcod
            ]
        );
    }

    public static function enUso(string $prodcod): bool
    {
        $tmpCount = self::obtenerUnRegistro(
            STORE_PRODUCTO_SELECT_EN_USO,
            [
                "prodcod" => $prodcod
            ]
        );
        return $tmpCount !== false && $tmpCount !== null && intval($tmpCount["total"]) > 0;
    }
}
