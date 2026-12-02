<?php

namespace Core;

abstract class Model implements \ArrayAccess, \JsonSerializable
{
    protected static $table;
    protected static array $hidden   = [];
    protected static array $fillable = [];

    public $attributes = [];
    public $relations  = [];

    private const OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE'];

    public function __construct($attributes = [])
    {
        $this->attributes = $attributes;
    }

    // ------------------------------------------------------------------
    // Magic & ArrayAccess
    // ------------------------------------------------------------------
    protected function isRelation(string $key): bool
    {
        if (!method_exists($this, $key)) {
            return false;
        }
        $ref = new \ReflectionMethod($this, $key);

        return $ref->isPublic()
            && !$ref->isStatic()
            && $ref->getDeclaringClass()->getName() !== self::class;
    }

    public function __get($key)
    {
        if (array_key_exists($key, $this->attributes)) {
            return $this->attributes[$key];
        }

        if ($this->isRelation($key)) {
            if (!array_key_exists($key, $this->relations)) {
                $this->relations[$key] = $this->$key();
            }
            return $this->relations[$key];
        }

        return null;
    }

    public function __set($key, $value)    { $this->attributes[$key] = $value; }
    public function __isset($key): bool    { return isset($this->attributes[$key]); }
    public function __unset($key): void    { unset($this->attributes[$key]); }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->attributes[$offset]) || $this->isRelation((string) $offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->__get($offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (is_null($offset)) {
            $this->attributes[] = $value;
        } else {
            $this->attributes[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->attributes[$offset]);
    }

    public function toArray(): array
    {
        return array_diff_key($this->attributes, array_flip(static::$hidden));
    }

    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }

    // ------------------------------------------------------------------
    // Helper keamanan identifier SQL
    // ------------------------------------------------------------------
    protected static function assertIdentifier(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException("Nama kolom tidak valid: {$name}");
        }
        return $name;
    }

    // ------------------------------------------------------------------
    // Relasi
    // ------------------------------------------------------------------
    protected function hasMany($relatedModel, $foreignKey, $localKey = 'id')
    {
        $db         = App::resolve(Database::class);
        $localValue = $this->attributes[$localKey] ?? null;

        if (!$localValue) {
            return [];
        }

        $table = static::assertIdentifier($relatedModel::$table);
        $fk    = static::assertIdentifier($foreignKey);
        $rows  = $db->query("SELECT * FROM {$table} WHERE {$fk} = :id", ['id' => $localValue])->get();

        return array_map(fn($row) => new $relatedModel($row), $rows);
    }

    protected function belongsTo($relatedModel, $foreignKey, $ownerKey = 'id')
    {
        $db           = App::resolve(Database::class);
        $foreignValue = $this->attributes[$foreignKey] ?? null;

        if (!$foreignValue) {
            return null;
        }

        $table  = static::assertIdentifier($relatedModel::$table);
        $ok     = static::assertIdentifier($ownerKey);
        $result = $db->query("SELECT * FROM {$table} WHERE {$ok} = :id", ['id' => $foreignValue])->find();

        return $result ? new $relatedModel($result) : null;
    }

    // ------------------------------------------------------------------
    // Query dasar
    // ------------------------------------------------------------------
    public static function all()
    {
        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier(static::$table);
        $rows  = $db->query("SELECT * FROM {$table}")->get();

        return array_map(fn($row) => new static($row), $rows);
    }

    public static function find($id)
    {
        $db     = App::resolve(Database::class);
        $table  = static::assertIdentifier(static::$table);
        $result = $db->query("SELECT * FROM {$table} WHERE id = :id", ['id' => $id])->find();

        return $result ? new static($result) : null;
    }

    public static function where($column, $value, $operator = '=')
    {
        $operator = strtoupper(trim($operator));
        if (!in_array($operator, self::OPERATORS, true)) {
            throw new \InvalidArgumentException("Operator tidak diizinkan: {$operator}");
        }

        $db     = App::resolve(Database::class);
        $table  = static::assertIdentifier(static::$table);
        $column = static::assertIdentifier($column);

        $rows = $db->query("SELECT * FROM {$table} WHERE {$column} {$operator} :val", ['val' => $value])->get();

        return array_map(fn($row) => new static($row), $rows);
    }

    public static function with($models, $relationName, $relatedModel, $foreignKey, $type = 'hasMany', $localKey = 'id')
    {
        if (empty($models)) {
            return $models;
        }

        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier($relatedModel::$table);

        $ids = array_map(function ($model) use ($type, $localKey, $foreignKey) {
            return $type === 'hasMany' ? $model->attributes[$localKey] : $model->attributes[$foreignKey];
        }, $models);

        $ids = array_values(array_unique(array_filter($ids)));
        if (empty($ids)) {
            return $models;
        }

        $inClause   = implode(',', array_fill(0, count($ids), '?'));
        $keyToMatch = static::assertIdentifier($type === 'hasMany' ? $foreignKey : $localKey);

        $results = $db->query("SELECT * FROM {$table} WHERE {$keyToMatch} IN ({$inClause})", $ids)->get();

        $dictionary = [];
        foreach ($results as $row) {
            $obj = new $relatedModel($row);
            if ($type === 'hasMany') {
                $dictionary[$row[$keyToMatch]][] = $obj;
            } else {
                $dictionary[$row[$keyToMatch]] = $obj;
            }
        }

        foreach ($models as $model) {
            $matchId = $type === 'hasMany' ? $model->attributes[$localKey] : $model->attributes[$foreignKey];
            $model->relations[$relationName] = $dictionary[$matchId] ?? ($type === 'hasMany' ? [] : null);
        }

        return $models;
    }

    public function delete()
    {
        $id = $this->attributes['id'] ?? null;
        if (!$id) {
            return false;
        }

        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier(static::$table);
        $db->query("DELETE FROM {$table} WHERE id = :id", ['id' => $id]);

        return true;
    }

    public static function paginate($perPage = 10, $page = 1)
    {
        $perPage = max(1, (int) $perPage);
        $page    = max(1, (int) $page);

        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier(static::$table);

        $total  = (int) ($db->query("SELECT COUNT(*) as total FROM {$table}")->find()['total'] ?? 0);
        $offset = ($page - 1) * $perPage;

        $rows = $db->query(
            "SELECT * FROM {$table} LIMIT :per_page OFFSET :offset",
            ['per_page' => $perPage, 'offset' => $offset]
        )->get();

        return [
            'data'         => array_map(fn($row) => new static($row), $rows),
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) max(1, ceil($total / $perPage)),
        ];
    }

    /** Kolom diambil dari $fillable (jika diisi) dan divalidasi sebagai identifier. */
    public static function create($attributes)
    {
        if (!empty(static::$fillable)) {
            $attributes = array_intersect_key($attributes, array_flip(static::$fillable));
        }
        if (empty($attributes)) {
            throw new \InvalidArgumentException('Tidak ada atribut untuk disimpan.');
        }

        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier(static::$table);
        $cols  = array_map([static::class, 'assertIdentifier'], array_keys($attributes));

        $db->query(
            "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (:" . implode(', :', $cols) . ")",
            $attributes
        );

        return static::find($db->connection->lastInsertId());
    }

    public static function count()
    {
        $db    = App::resolve(Database::class);
        $table = static::assertIdentifier(static::$table);

        return (int) ($db->query("SELECT COUNT(*) as total FROM {$table}")->find()['total'] ?? 0);
    }

    public static function latest($limit = 5, $column = 'created_at')
    {
        $db     = App::resolve(Database::class);
        $table  = static::assertIdentifier(static::$table);
        $column = static::assertIdentifier($column);

        $rows = $db->query("SELECT * FROM {$table} ORDER BY {$column} DESC LIMIT :limit", ['limit' => (int) $limit])->get();

        return array_map(fn($row) => new static($row), $rows);
    }
}
