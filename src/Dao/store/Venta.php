<?php

namespace Dao\Store;

use Dao\Table;

const STORE_VENTA_SELECT_ALL = "SELECT `v`.`ventacod`,`v`.`usercod`,`v`.`ventafch`,`v`.`ventatotal`,`v`.`ventaest`,`v`.`ventapagoref`,`v`.`ventadsc`, COALESCE(`u`.`username`, `u`.`useremail`) AS `username` FROM `venta` `v` LEFT JOIN `usuario` `u` ON `v`.`usercod` = `u`.`usercod` ORDER BY `v`.`ventafch` DESC;";
const STORE_VENTA_SELECT_BY_ID = "SELECT `v`.`ventacod`,`v`.`usercod`,`v`.`ventafch`,`v`.`ventatotal`,`v`.`ventaest`,`v`.`ventapagoref`,`v`.`ventadsc`, COALESCE(`u`.`username`, `u`.`useremail`) AS `username` FROM `venta` `v` LEFT JOIN `usuario` `u` ON `v`.`usercod` = `u`.`usercod` WHERE `v`.`ventacod` = :ventacod;";
const STORE_VENTA_INSERT = "insert into `venta` ( `usercod`, `ventafch`, `ventatotal`, `ventaest`, `ventapagoref`, `ventadsc`) values (:usercod, :ventafch, :ventatotal, :ventaest, :ventapagoref, :ventadsc);";
const STORE_VENTA_UPDATE = "update `venta` set `usercod` = :usercod, `ventafch` = :ventafch, `ventatotal` = :ventatotal, `ventaest` = :ventaest, `ventapagoref` = :ventapagoref, `ventadsc` = :ventadsc where `ventacod` = :ventacod;";
const STORE_VENTA_DELETE = "delete from `venta` where `ventacod` = :ventacod;";
const STORE_VENTA_UPDATE_TOTAL = "update `venta` set `ventatotal` = COALESCE((SELECT SUM(`detallesubtotal`) FROM `detalle_venta` WHERE `ventacod` = :ventacod), 0) where `ventacod` = :ventacod;";
const STORE_VENTA_SELECT_USUARIO_EXISTS = "SELECT `usercod` FROM `usuario` WHERE `usercod` = :usercod;";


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

    public static function getAll(): array
    {
        return self::obtenerRegistros(
            STORE_VENTA_SELECT_ALL,
            []
        );
    }

    public static function getById(int $ventacod)
    {
        return self::obtenerUnRegistro(
            STORE_VENTA_SELECT_BY_ID,
            [
                "ventacod" => $ventacod
            ]
        );
    }

    public static function new(
        int $usercod,
        string $ventafch,
        float $ventatotal,
        string $ventaest,
        ?string $ventapagoref,
        ?string $ventadsc
    ) {
        return self::executeNonQuery(
            STORE_VENTA_INSERT,
            [
                "usercod" => $usercod,
                "ventafch" => $ventafch,
                "ventatotal" => $ventatotal,
                "ventaest" => $ventaest,
                "ventapagoref" => $ventapagoref,
                "ventadsc" => $ventadsc
            ]
        );
    }

    public static function update(
        int $usercod,
        string $ventafch,
        float $ventatotal,
        string $ventaest,
        ?string $ventapagoref,
        ?string $ventadsc,
        int $ventacod
    ) {
        return self::executeNonQuery(
            STORE_VENTA_UPDATE,
            [
                "usercod" => $usercod,
                "ventafch" => $ventafch,
                "ventatotal" => $ventatotal,
                "ventaest" => $ventaest,
                "ventapagoref" => $ventapagoref,
                "ventadsc" => $ventadsc,
                "ventacod" => $ventacod
            ]
        );
    }

    public static function delete(int $ventacod)
    {
        return self::executeNonQuery(
            STORE_VENTA_DELETE,
            [
                "ventacod" => $ventacod
            ]
        );
    }

    public static function usuarioExiste(int $usercod): bool
    {
        $tmpUsuario = self::obtenerUnRegistro(
            STORE_VENTA_SELECT_USUARIO_EXISTS,
            [
                "usercod" => $usercod
            ]
        );
        return $tmpUsuario !== false && $tmpUsuario !== null;
    }

    public static function recalcularTotal(int $ventacod): bool
    {
        return self::executeNonQuery(
            STORE_VENTA_UPDATE_TOTAL,
            [
                "ventacod" => $ventacod
            ]
        );
    }
}
