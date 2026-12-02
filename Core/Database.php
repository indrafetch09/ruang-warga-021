<?php

namespace Core;

use PDO;

class Database
{
    public $connection;
    public $statement;

    public function __construct($config, $username = 'root', $password = '')
    {
        $options = [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => true, // eksplisit: nama parameter boleh dipakai berulang
        ];

        if (isset($config['driver']) && $config['driver'] === 'sqlite') {
            $this->connection = new PDO('sqlite:' . ($config['database'] ?? ':memory:'), null, null, $options);
            return;
        }

        $dsn = 'mysql:' . http_build_query($config, '', ';');
        $this->connection = new PDO($dsn, $username, $password, $options);
    }

    public function query($query, $params = [])
    {
        $this->statement = $this->connection->prepare($query);

        foreach ($params as $key => $value) {
            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $type = PDO::PARAM_BOOL;
            } elseif (is_null($value)) {
                $type = PDO::PARAM_NULL;
            } else {
                $type = PDO::PARAM_STR;
            }

            $paramKey = is_int($key)
                ? $key + 1
                : (str_starts_with($key, ':') ? $key : ':' . $key);

            $this->statement->bindValue($paramKey, $value, $type);
        }

        $this->statement->execute();

        return $this;
    }

    public function get()
    {
        return $this->statement->fetchAll();
    }

    public function find()
    {
        return $this->statement->fetch();
    }

    public function findOrFail()
    {
        $result = $this->find();

        if (!$result) {
            abort();
        }

        return $result;
    }

    public function lastInsertId()
    {
        return $this->connection->lastInsertId();
    }
}
