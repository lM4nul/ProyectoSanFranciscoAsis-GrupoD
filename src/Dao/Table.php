<?php

namespace Dao;

abstract class Table
{
    private static $_conn = null;
    protected static function getConn()
    {
        if (self::$_conn == null) {
            self::$_conn = Dao::getConn();
        }
        return self::$_conn;
    }
    private static $_bindMapping = array(
        "boolean" => \PDO::PARAM_BOOL,
        "integer" => \PDO::PARAM_INT,
        "double"  => \PDO::PARAM_STR,
        "string" => \PDO::PARAM_STR,
        "array" => \PDO::PARAM_STR,
        "object" => \PDO::PARAM_STR,
        "resource" => \PDO::PARAM_STR,
        "NULL" => \PDO::PARAM_NULL,
        "unknown type" => \PDO::PARAM_STR
    );
    protected static function getBindType($value)
    {
        $valueType = gettype($value);

        return self::$_bindMapping[$valueType];

    }

    protected static function obtenerRegistros($sqlstr, $params, &$conn = null)
    {
        $pConn = null;
        if ($conn != null) {
            $pConn = $conn;
        } else {
            $pConn = self::getConn();
        }
        $query = $pConn->prepare($sqlstr);
        foreach ($params as $key=>&$value) {
            $query->bindParam(":".$key, $value, self::getBindType($value));
        }
        $query->execute();
        $query->setFetchMode(\PDO::FETCH_ASSOC);
        return $query->fetchAll();
    }

    protected static function obtenerUnRegistro($sqlstr, $params, &$conn = null)
    {
        $pConn = null;
        if ($conn != null) {
            $pConn = $conn;
        } else {
            $pConn = self::getConn();
        }
        $query = $pConn->prepare($sqlstr);
        foreach ($params as $key => &$value) {
            $query->bindParam(":" . $key, $value, self::getBindType($value));
        }
        $query->execute();
        $query->setFetchMode(\PDO::FETCH_ASSOC);

        return $query->fetch();
    }

    protected static function executeNonQuery($sqlstr, $params,  &$conn = null)
    {
        $pConn = null;
        if ($conn != null) {
            $pConn = $conn;
        } else {
            $pConn = self::getConn();
        }
        $query = $pConn->prepare($sqlstr);
        foreach ($params as $key => &$value) {
            $query->bindParam(":" . $key, $value, self::getBindType($value));
        }
        return $query->execute();
    }

    protected static function _getStructFrom($structure, $data)
    {
        if (is_array($data) && is_array($structure)) {
            $newData = $structure;
            foreach ($data as $itemKey => $itemVal) {
                if (isset($newData[$itemKey])) {
                    $newData[$itemKey] = $itemVal;
                }
            }
            return $newData;
        } else {
            return array();
        }
    }

    protected static function hasAutoCode(string $table, string $column): bool
    {
        $conn = self::getConn();
        $columnInfo = self::obtenerUnRegistro(
            "SELECT EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column",
            ["table" => $table, "column" => $column],
            $conn
        );
        return $columnInfo && strpos($columnInfo["EXTRA"], "auto_increment") !== false;
    }

    protected static function insertWithSequentialCode(
        string $table,
        string $column,
        string $prefix,
        string $sql,
        array $params
    ): bool {
        $conn = self::getConn();
        if (self::hasAutoCode($table, $column)) {
            $params[$column] = null;
            return self::executeNonQuery($sql, $params, $conn);
        }

        $lockName = $conn->query("SELECT DATABASE()")->fetchColumn() . "." . $column;
        $lockParams = ["lockName" => $lockName];
        $lock = self::obtenerUnRegistro("SELECT GET_LOCK(:lockName, 5) AS acquired", $lockParams, $conn);
        if ((int) $lock["acquired"] !== 1) {
            throw new \RuntimeException("No se pudo reservar un código para " . $table);
        }

        try {
            $last = self::obtenerUnRegistro(
                "SELECT COALESCE(MAX(CAST(SUBSTRING(`$column`, 8) AS UNSIGNED)), 0) AS lastCode
                 FROM `$table` WHERE `$column` REGEXP :pattern",
                ["pattern" => "^" . $prefix . "-[0-9]{4,13}$"],
                $conn
            );
            $next = (int) $last["lastCode"] + 1;
            if ($next > 9999999999999) {
                throw new \OverflowException("Se agotaron los códigos para " . $table);
            }
            $params[$column] = $prefix . "-" . str_pad((string) $next, 4, "0", STR_PAD_LEFT);
            return self::executeNonQuery($sql, $params, $conn);
        } finally {
            self::obtenerUnRegistro("SELECT RELEASE_LOCK(:lockName)", $lockParams, $conn);
        }
    }
}

?>
