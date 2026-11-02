<?php
require_once __DIR__ . '/../config/config.php';

// BaseDao: the database connection and the CRUD methods that every DAO inherits.
// A child DAO only passes its table name and the columns that may be written.
class BaseDao
{
    private static $connection = null; // one PDO connection shared by all DAOs
    protected $table_name;
    protected $columns;                 // writable columns (whitelist)

    public function __construct($table_name, $columns = [])
    {
        $this->table_name = $table_name;
        $this->columns = $columns;
    }

    // Connect on first use, then reuse the same connection.
    public static function connection()
    {
        if (self::$connection === null) {
            self::$connection = new PDO(
                "mysql:host=" . Config::DB_HOST() . ";port=" . Config::DB_PORT()
                    . ";dbname=" . Config::DB_NAME() . ";charset=utf8mb4",
                Config::DB_USER(),
                Config::DB_PASSWORD(),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // errors throw PDOException
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // rows as ["column" => value]
                    PDO::ATTR_EMULATE_PREPARES => false,               // real prepared statements: MySQL gets
                                                                       // the SQL first, the values separately
                ]
            );
        }
        return self::$connection;
    }

    // ===== Helpers for child DAOs (always prepared statements) =====

    // SELECT: all rows, or [] if there are none
    protected function query($query, $params = [])
    {
        $stmt = self::connection()->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // SELECT: the first row, or null (fetch() alone would return false)
    protected function query_unique($query, $params = [])
    {
        return $this->query($query, $params)[0] ?? null;
    }

    // INSERT / UPDATE / DELETE: the number of changed rows
    protected function execute($query, $params = [])
    {
        $stmt = self::connection()->prepare($query);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    // Column names are glued into the SQL text (they can't be placeholders),
    // so only columns from the whitelist may pass; unknown keys are dropped.
    protected function only_columns($entity)
    {
        return array_intersect_key($entity, array_flip($this->columns));
    }

    // ===== CRUD methods for services =====

    public function get_all()
    {
        return $this->query("SELECT * FROM {$this->table_name} ORDER BY id");
    }

    public function get_by_id($id)
    {
        return $this->query_unique("SELECT * FROM {$this->table_name} WHERE id = :id", ["id" => $id]);
    }

    public function count_all()
    {
        return (int) $this->query_unique("SELECT COUNT(*) AS total FROM {$this->table_name}")["total"];
    }

    // ["name" => "Bihać"] -> INSERT INTO cities (name) VALUES (:name)
    // Returns the saved entity with its new id.
    public function add($entity)
    {
        $entity = $this->only_columns($entity);
        if (empty($entity)) {
            throw new InvalidArgumentException("No valid columns to insert into {$this->table_name}");
        }

        $columns = array_keys($entity);
        $query = "INSERT INTO {$this->table_name} (" . implode(", ", $columns) . ")"
               . " VALUES (:" . implode(", :", $columns) . ")";
        $this->execute($query, $entity);

        $entity["id"] = (int) self::connection()->lastInsertId();
        return $entity;
    }

    // Updates only the given fields, so it works for PUT (all fields) and PATCH (some):
    // ["status" => "sold"] -> UPDATE apartments SET status = :status WHERE id = :id
    // Returns the number of changed rows (0 if the id doesn't exist or nothing changed).
    public function update($entity, $id)
    {
        $entity = $this->only_columns($entity);
        if (empty($entity)) {
            throw new InvalidArgumentException("No valid columns to update in {$this->table_name}");
        }

        $sets = [];
        foreach (array_keys($entity) as $column) {
            $sets[] = "$column = :$column";
        }
        $query = "UPDATE {$this->table_name} SET " . implode(", ", $sets) . " WHERE id = :id";

        $entity["id"] = $id;
        return $this->execute($query, $entity);
    }

    // Returns the number of deleted rows (0 if the id doesn't exist).
    public function delete($id)
    {
        return $this->execute("DELETE FROM {$this->table_name} WHERE id = :id", ["id" => $id]);
    }

    // ===== Transactions: the service decides which changes belong together =====

    public function begin_transaction()
    {
        self::connection()->beginTransaction();
    }

    public function commit()
    {
        self::connection()->commit();
    }

    public function rollback()
    {
        self::connection()->rollBack();
    }
}
