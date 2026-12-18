<?php

declare(strict_types=1);

/**
 * Modern Database Manager for TIPIcms
 * Optimized version with prepared statements, connection pooling, and enhanced security
 * 
 * @version 2.0
 * @author TIPIcms Team
 *
 * @phpstan-type DbConfig array{host: string, dbname: string, username: string, password: string, prefix: string, charset: string, port: int}
 * @phpstan-type WhereClause array{sql: string, params: array<int|string, mixed>}
 * @phpstan-type DbRow array<string, mixed>
 */
class Db
{
    private static ?PDO $connection = null;
    /** @var DbConfig */
    private static array $config = [
        'host' => '',
        'dbname' => '',
        'username' => '',
        'password' => '',
        'prefix' => '',
        'charset' => 'utf8mb4',
        'port' => 0,
    ];
    private static int $queryCounter = 0;
    /** @var array<string, PDOStatement> */
    private static array $preparedStatements = [];
    private static bool $transactionActive = false;
    private static ?self $instance = null;
    
    // Connection configuration
    /** @var array<int|string, mixed> */
    private static array $defaultOptions = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        \Pdo\Mysql::ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        PDO::ATTR_PERSISTENT => true,
        PDO::ATTR_TIMEOUT => 30,
    ];
    
    /**
     * Singleton pattern for global access
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load database configuration from XML file
     *
     * @return DbConfig
     */
    private static function loadConfig(): array
    {
        if (self::$config['host'] !== '') {
            return self::$config;
        }
        
        $configFile = (defined('ROOT_DIR') ? ROOT_DIR : '') . 'sky/core/xml/db.xml';
        
        if (!file_exists($configFile)) {
            throw new RuntimeException("Database configuration file not found: {$configFile}");
        }
        
        try {
            libxml_use_internal_errors(true);
            $xml = simplexml_load_file($configFile);
            
            if ($xml === false) {
                $errors = libxml_get_errors();
                $errorMsg = "XML parsing failed: " . implode(', ', array_map(fn($e) => $e->message, $errors));
                throw new RuntimeException($errorMsg);
            }
            
            self::$config = [
                'host' => (string)$xml->db->host,
                'dbname' => (string)$xml->db->dbname,
                'username' => (string)$xml->db->username,
                'password' => (string)$xml->db->password,
                'prefix' => (string)$xml->db->prefix,
                'charset' => 'utf8mb4',
                'port' => isset($xml->db->port) ? (int)$xml->db->port : 3306,
            ];
            
            return self::$config;
            
        } catch (Exception $e) {
            self::logError("Configuration loading failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Establish database connection with enhanced error handling
     */
    public static function connect(): PDO
    {
        if (self::$connection !== null) {
            try {
                // Test connection
                self::$connection->query('SELECT 1');
                return self::$connection;
            } catch (PDOException $e) {
                // Connection lost, reconnect
                self::$connection = null;
            }
        }
        
        $config = self::loadConfig();
        
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['dbname'],
                $config['charset']
            );
            
            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                self::$defaultOptions
            );
            
            // Set timezone
            self::$connection->exec("SET time_zone = '" . date('P') . "'");
            
            return self::$connection;
            
        } catch (PDOException $e) {
            $errorMsg = "Database connection failed: " . $e->getMessage();
            self::logError($errorMsg);
            throw new RuntimeException($errorMsg, 0, $e);
        }
    }
    
    /**
     * Close database connection and cleanup
     */
    public static function close(): void
    {
        self::$preparedStatements = [];
        self::$tableColumns = [];
        self::$connection = null;
        self::$queryCounter = 0;
        self::$transactionActive = false;
    }
    
    /**
     * Execute raw query with parameter binding
     */
    /**
     * Execute query with parameters
     *
     * @param array<int|string, mixed> $params
     */
    public static function query(string $query, array $params = []): PDOStatement|false
    {
        $startedAt = microtime(true);
        $success = false;

        try {
            $connection = self::connect();
            $config = self::loadConfig();
            
            // Replace prefix placeholder
            $query = str_replace('{prefix}', $config['prefix'], $query);
            
            if (empty($params)) {
                $statement = $connection->query(trim($query));
            } else {
                $statement = $connection->prepare(trim($query));
                $statement->execute($params);
            }
            
            self::$queryCounter++;
            $success = $statement !== false;
            
            return $statement;
            
        } catch (PDOException $e) {
            self::logError("Query execution failed: {$query} - " . $e->getMessage());
            return false;
        } finally {
            self::recordProfileQuery($query, $params, $startedAt, $success);
        }
    }
    
    /**
     * Prepare and cache prepared statement
     */
    public static function prepare(string $query): PDOStatement|false
    {
        try {
            $connection = self::connect();
            $config = self::loadConfig();
            
            // Replace prefix placeholder
            $query = str_replace('{prefix}', $config['prefix'], $query);
            $queryHash = md5($query);
            
            if (!isset(self::$preparedStatements[$queryHash])) {
                self::$preparedStatements[$queryHash] = $connection->prepare($query);
            }
            
            return self::$preparedStatements[$queryHash];
            
        } catch (PDOException $e) {
            self::logError("Statement preparation failed: {$query} - " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Execute prepared statement with parameters
     */
    /**
     * Execute prepared statement with parameters
     *
     * @param array<int|string, mixed> $params
     */
    public static function execute(PDOStatement $statement, array $params = []): bool
    {
        $startedAt = microtime(true);
        $success = false;

        try {
            $result = $statement->execute($params);
            self::$queryCounter++;
            $success = $result;
            return $result;
            
        } catch (PDOException $e) {
            self::logError("Statement execution failed: " . $e->getMessage());
            return false;
        } finally {
            self::recordProfileQuery('PDOStatement::execute', $params, $startedAt, $success);
        }
    }
    
    /**
     * Fetch data with multiple modes
     */
    /**
     * @return DbRow|false
     */
    public static function fetch(PDOStatement|false $statement, string $mode = 'ASSOC'): array|false
    {
        if ($statement === false) {
            self::logError("Cannot fetch from invalid statement");
            return false;
        }
        
        try {
            $fetchMode = strtoupper($mode);
            switch ($fetchMode) {
                case 'ASSOC':
                case 'ROW':
                    return $statement->fetch(PDO::FETCH_ASSOC);
                case 'NUM':
                    return $statement->fetch(PDO::FETCH_NUM);
                case 'BOTH':
                    return $statement->fetch(PDO::FETCH_BOTH);
                case 'OBJ':
                    return $statement->fetch(PDO::FETCH_OBJ);
                default:
                    return $statement->fetch(PDO::FETCH_ASSOC);
            }
            
        } catch (PDOException $e) {
            self::logError("Fetch failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Fetch all records
     */
    /**
     * @return list<DbRow>
     */
    public static function fetchAll(PDOStatement|false $statement, string $mode = 'ASSOC'): array
    {
        if ($statement === false) {
            self::logError("Cannot fetch all from invalid statement");
            return [];
        }
        
        try {
            $fetchMode = strtoupper($mode);
            switch ($fetchMode) {
                case 'ASSOC':
                case 'ROW':
                    return $statement->fetchAll(PDO::FETCH_ASSOC);
                case 'NUM':
                    return $statement->fetchAll(PDO::FETCH_NUM);
                case 'BOTH':
                    return $statement->fetchAll(PDO::FETCH_BOTH);
                case 'OBJ':
                    return $statement->fetchAll(PDO::FETCH_OBJ);
                default:
                    return $statement->fetchAll(PDO::FETCH_ASSOC);
            }
            
        } catch (PDOException $e) {
            self::logError("Fetch all failed: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get row count from statement
     */
    public static function rowCount(PDOStatement|false $statement): int
    {
        if ($statement === false) {
            return 0;
        }
        
        return $statement->rowCount();
    }
    
    /**
     * Get last inserted ID
     */
    public static function lastInsertId(): string|false
    {
        try {
            // Nie wywoluj connect() dla aktywnego polaczenia: jego ping SELECT 1
            // zeruje lastInsertId() w sterowniku MySQL przed odczytem wartosci.
            $connection = self::$connection ?? self::connect();
            return $connection->lastInsertId();
            
        } catch (PDOException $e) {
            self::logError("Failed to get last insert ID: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Escape string for safe SQL usage
     */
    public static function escape(string $value): string
    {
        $connection = self::connect();
        return trim($connection->quote($value), "'");
    }
    
    /**
     * Enhanced SELECT with prepared statements
     *
     * @param string|array<string, mixed>|list<mixed>|null $where
     * @param array<int|string, mixed> $params
     */
    public static function select(
        string $table, 
        string|array|null $where = null, 
        string $select = '*', 
        ?string $sort = null, 
        ?string $limit = null,
        array $params = []
    ): PDOStatement|false {
        $table = self::resolveTableName($table);
        
        $query = "SELECT {$select} FROM {$table}";
        
        $condition = self::normalizeWhereClause($where, $params, 'select_');
        if ($condition !== null) {
            $query .= " WHERE " . $condition['sql'];
            $params = $condition['params'];
        }
        
        if ($sort !== null && trim($sort) !== '') {
            $query .= " ORDER BY {$sort}";
        }
        
        if ($limit !== null && trim($limit) !== '') {
            $query .= " LIMIT {$limit}";
        }
        
        return self::query($query, $params);
    }
    
    /**
     * Enhanced INSERT with prepared statements and validation
     *
     * @param array<string, mixed> $data
     */
    public static function insert(string $table, array $data): PDOStatement|false
    {
        if (empty($data)) {
            self::logError("Cannot insert empty data");
            return false;
        }
        
        $table = self::resolveTableName($table);
        
        // Validate columns exist
        $validColumns = self::getTableColumns($table);
        $filteredData = array_intersect_key($data, array_flip($validColumns));
        
        if (empty($filteredData)) {
            self::logError("No valid columns for insert into {$table}");
            return false;
        }
        
        $columns = implode(', ', array_map([self::class, 'quoteIdentifier'], array_keys($filteredData)));
        $placeholders = ':' . implode(', :', array_keys($filteredData));
        
        $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        return self::query($query, $filteredData);
    }
    
    /**
     * Enhanced UPDATE with prepared statements
     *
     * @param array<string, mixed> $data
     * @param string|array<string, mixed> $where
     * @param array<int|string, mixed> $whereParams
     */
    public static function update(string $table, array $data, string|array $where = [], array $whereParams = []): PDOStatement|false
    {
        if (empty($data)) {
            self::logError("Cannot update with empty data");
            return false;
        }
        
        $table = self::resolveTableName($table);
        
        // Validate columns exist
        $validColumns = self::getTableColumns($table);
        $filteredData = array_intersect_key($data, array_flip($validColumns));
        
        if (empty($filteredData)) {
            self::logError("No valid columns for update in {$table}");
            return false;
        }
        
        $setParts = [];
        foreach (array_keys($filteredData) as $column) {
            $setParts[] = self::quoteIdentifier($column) . " = :{$column}";
        }
        
        $condition = self::normalizeWhereClause($where, $whereParams, 'where_');
        if ($condition === null) {
            self::logError("Cannot update without WHERE clause");
            return false;
        }

        $query = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . $condition['sql'];
        $params = array_merge($filteredData, $condition['params']);
        
        return self::query($query, $params);
    }
    
    /**
     * Enhanced DELETE with prepared statements
     *
     * @param string|array<string, mixed>|list<mixed>|null $where
     * @param array<int|string, mixed> $params
     */
    public static function delete(string $table, string|array|null $where = null, array $params = []): PDOStatement|false
    {
        $table = self::resolveTableName($table);
        
        $query = "DELETE FROM {$table}";
        
        if ($where !== null && $where !== []) {
            $condition = self::normalizeWhereClause($where, $params, 'where_');
            if ($condition === null) {
                self::logError("Invalid WHERE clause for delete on {$table}");
                return false;
            }

            $query .= " WHERE " . $condition['sql'];
            $params = $condition['params'];
        }
        
        return self::query($query, $params);
    }
    
    /**
     * Batch INSERT for multiple records
     *
     * @param list<array<string, mixed>> $data
     */
    public static function insertBatch(string $table, array $data): PDOStatement|false
    {
        if (empty($data)) {
            self::logError("Cannot insert empty batch data");
            return false;
        }
        
        $table = self::resolveTableName($table);
        
        // Get columns from first record
        $firstRecord = reset($data);
        $validColumns = self::getTableColumns($table);
        $columns = array_intersect(array_keys($firstRecord), $validColumns);
        
        if (empty($columns)) {
            self::logError("No valid columns for batch insert into {$table}");
            return false;
        }
        
        $columnsList = implode(', ', array_map([self::class, 'quoteIdentifier'], $columns));
        $placeholders = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $valuesList = implode(', ', array_fill(0, count($data), $placeholders));
        
        $query = "INSERT INTO {$table} ({$columnsList}) VALUES {$valuesList}";
        
        // Flatten data for parameters
        $params = [];
        foreach ($data as $record) {
            foreach ($columns as $column) {
                $params[] = $record[$column] ?? null;
            }
        }
        
        return self::query($query, $params);
    }
    
    /**
     * Get table columns with caching
     */
    /** @var array<string, list<string>> */
    private static array $tableColumns = [];
    
    /**
     * @return list<string>
     */
    public static function getTableColumns(string $table): array
    {
        if (!isset(self::$tableColumns[$table])) {
            try {
                $statement = self::query("SHOW COLUMNS FROM {$table}");
                $columns = [];
                
                if ($statement) {
                    while ($row = self::fetch($statement)) {
                        $columns[] = $row['Field'];
                    }
                }
                
                self::$tableColumns[$table] = $columns;
                
            } catch (Exception $e) {
                self::logError("Failed to get columns for table {$table}: " . $e->getMessage());
                return [];
            }
        }
        
        return self::$tableColumns[$table];
    }

    /**
     * Resolve logical table name to validated physical table name.
     */
    private static function resolveTableName(string $table): string
    {
        $table = trim($table);
        if (!self::isValidIdentifier($table)) {
            throw new InvalidArgumentException("Invalid table name: {$table}");
        }

        $config = self::loadConfig();
        return self::quoteIdentifier($config['prefix'] . $table);
    }

    /**
     * Normalize legacy string WHERE clauses and new associative array filters.
     */
    /**
     * @param string|array<string, mixed>|list<mixed>|null $where
     * @param array<int|string, mixed> $params
     *
     * @return ?WhereClause
     */
    private static function normalizeWhereClause(string|array|null $where, array $params = [], string $prefix = 'where_'): ?array
    {
        if ($where === null) {
            return null;
        }

        if (is_string($where)) {
            $where = trim($where);
            if ($where === '') {
                return null;
            }

            return [
                'sql' => $where,
                'params' => $params,
            ];
        }

        if ($where === []) {
            return null;
        }

        $normalizedParams = $params;
        $counter = 0;

        $sql = self::normalizeWhereArray($where, $normalizedParams, $prefix, $counter);
        if ($sql === null) {
            return null;
        }

        return [
            'sql' => $sql,
            'params' => $normalizedParams,
        ];
    }

    /**
     * Normalize recursive WHERE arrays with support for __or / __and groups.
     */
    /**
     * @param array<int|string, mixed> $where
     * @param array<int|string, mixed> $params
     */
    private static function normalizeWhereArray(array $where, array &$params, string $prefix, int &$counter, string $joiner = 'AND'): ?string
    {
        if ($where === []) {
            return null;
        }

        $clauses = [];

        foreach ($where as $column => $value) {
            if ($column === '__or' || $column === '__and') {
                if (!is_array($value) || $value === []) {
                    continue;
                }

                $groupClauses = [];
                foreach ($value as $nestedCondition) {
                    if (is_string($nestedCondition)) {
                        $nestedCondition = trim($nestedCondition);
                        if ($nestedCondition !== '') {
                            $groupClauses[] = '(' . $nestedCondition . ')';
                        }
                        continue;
                    }

                    if (!is_array($nestedCondition) || $nestedCondition === []) {
                        continue;
                    }

                    $nestedSql = self::normalizeWhereArray($nestedCondition, $params, $prefix, $counter);
                    if ($nestedSql !== null && $nestedSql !== '') {
                        $groupClauses[] = '(' . $nestedSql . ')';
                    }
                }

                if ($groupClauses !== []) {
                    $groupJoiner = $column === '__or' ? 'OR' : 'AND';
                    $clauses[] = '(' . implode(' ' . $groupJoiner . ' ', $groupClauses) . ')';
                }
                continue;
            }

            if (!is_string($column) || !self::isValidIdentifier($column)) {
                throw new InvalidArgumentException('Invalid WHERE column name');
            }

            $quotedColumn = self::quoteIdentifier($column);

            if ($value === null) {
                $clauses[] = $quotedColumn . ' IS NULL';
                continue;
            }

            if (is_array($value)) {
                if (self::isOperatorCondition($value)) {
                    $clauses[] = self::normalizeOperatorCondition($quotedColumn, $value, $params, $prefix, $counter);
                    continue;
                }

                if ($value === []) {
                    $clauses[] = '1 = 0';
                    continue;
                }

                $placeholders = [];
                foreach ($value as $item) {
                    $paramName = ':' . $prefix . $counter++;
                    $placeholders[] = $paramName;
                    $params[$paramName] = $item;
                }

                $clauses[] = $quotedColumn . ' IN (' . implode(', ', $placeholders) . ')';
                continue;
            }

            $paramName = ':' . $prefix . $counter++;
            $clauses[] = $quotedColumn . ' = ' . $paramName;
            $params[$paramName] = $value;
        }

        if ($clauses === []) {
            return null;
        }

        return implode(' ' . $joiner . ' ', $clauses);
    }

    /**
     * Detect structured operator condition, e.g. ['operator' => 'LIKE', 'value' => '%foo%'].
     */
    /** @param array<string, mixed> $value */
    private static function isOperatorCondition(array $value): bool
    {
        return array_key_exists('operator', $value) || array_key_exists('op', $value);
    }

    /**
     * Normalize operator-based associative condition definitions.
     */
    /**
     * @param array<string, mixed> $value
     * @param array<int|string, mixed> $params
     */
    private static function normalizeOperatorCondition(
        string $quotedColumn,
        array $value,
        array &$params,
        string $prefix,
        int &$counter
    ): string {
        $operator = strtoupper(trim((string) ($value['operator'] ?? $value['op'] ?? '')));
        $allowedOperators = array('=', '!=', '<>', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'IS NULL', 'IS NOT NULL', 'FIND_IN_SET');

        if (!in_array($operator, $allowedOperators, true)) {
            throw new InvalidArgumentException('Invalid WHERE operator');
        }

        if ($operator === 'IS NULL' || $operator === 'IS NOT NULL') {
            return $quotedColumn . ' ' . $operator;
        }

        $operand = $value['value'] ?? null;

        if ($operator === 'FIND_IN_SET') {
            $paramName = ':' . $prefix . $counter++;
            $params[$paramName] = $operand;

            return 'FIND_IN_SET(' . $paramName . ', ' . $quotedColumn . ')';
        }

        if ($operator === 'IN' || $operator === 'NOT IN') {
            if (!is_array($operand)) {
                throw new InvalidArgumentException('IN operator requires array value');
            }

            if ($operand === []) {
                return $operator === 'IN' ? '1 = 0' : '1 = 1';
            }

            $placeholders = array();
            foreach ($operand as $item) {
                $paramName = ':' . $prefix . $counter++;
                $placeholders[] = $paramName;
                $params[$paramName] = $item;
            }

            return $quotedColumn . ' ' . $operator . ' (' . implode(', ', $placeholders) . ')';
        }

        $paramName = ':' . $prefix . $counter++;
        $params[$paramName] = $operand;

        return $quotedColumn . ' ' . $operator . ' ' . $paramName;
    }

    /**
     * Validate table and column identifiers used in generated SQL.
     */
    private static function isValidIdentifier(string $identifier): bool
    {
        return (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier);
    }

    /**
     * Quote validated SQL identifiers for MySQL.
     */
    private static function quoteIdentifier(string $identifier): string
    {
        if (!self::isValidIdentifier($identifier)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }

        return '`' . $identifier . '`';
    }
    
    /**
     * Get single record
     *
     * @param array<int|string, mixed> $params
     *
     * @return ?DbRow
     */
    public static function getOne(string $query, array $params = []): ?array
    {
        $statement = self::query($query, $params);
        
        if ($statement) {
            $result = self::fetch($statement);
            return $result ?: null;
        }
        
        return null;
    }
    
    /**
     * Get single value
     *
     * @param array<int|string, mixed> $params
     */
    public static function getValue(string $query, array $params = []): mixed
    {
        $record = self::getOne($query, $params);
        
        if ($record && is_array($record)) {
            return reset($record);
        }
        
        return null;
    }
    
    /**
     * Transaction management
     */
    public static function beginTransaction(): bool
    {
        try {
            $connection = self::connect();
            $result = $connection->beginTransaction();
            self::$transactionActive = true;
            return $result;
            
        } catch (PDOException $e) {
            self::logError("Failed to begin transaction: " . $e->getMessage());
            return false;
        }
    }
    
    public static function commit(): bool
    {
        try {
            if (!self::$transactionActive) {
                return false;
            }
            
            $connection = self::connect();
            $result = $connection->commit();
            self::$transactionActive = false;
            return $result;
            
        } catch (PDOException $e) {
            self::logError("Failed to commit transaction: " . $e->getMessage());
            return false;
        }
    }
    
    public static function rollback(): bool
    {
        try {
            if (!self::$transactionActive) {
                return false;
            }
            
            $connection = self::connect();
            $result = $connection->rollback();
            self::$transactionActive = false;
            return $result;
            
        } catch (PDOException $e) {
            self::logError("Failed to rollback transaction: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Execute within transaction
     */
    public static function transaction(callable $callback): bool
    {
        if (self::beginTransaction()) {
            try {
                $result = $callback();
                
                if ($result !== false) {
                    return self::commit();
                } else {
                    self::rollback();
                    return false;
                }
                
            } catch (Exception $e) {
                self::rollback();
                self::logError("Transaction failed: " . $e->getMessage());
                return false;
            }
        }
        
        return false;
    }
    
    /**
     * Get database statistics
     *
     * @return array<string, mixed>
     */
    public static function getStats(): array
    {
        $stats = [
            'query_count' => self::$queryCounter,
            'prepared_statements' => count(self::$preparedStatements),
            'transaction_active' => self::$transactionActive,
            'connection_active' => self::$connection !== null,
            'config_loaded' => !empty(self::$config),
        ];

        if (class_exists('\Tipi\Core\Profiler', false)) {
            $profile = \Tipi\Core\Profiler::snapshot();
            $stats['sql_ms'] = $profile['sql_ms'] ?? 0.0;
        }

        return $stats;
    }
    
    /**
     * Clear cached data
     */
    public static function clearCache(): void
    {
        self::$preparedStatements = [];
        self::$tableColumns = [];
    }

    /** @param array<int|string, mixed> $params */
    private static function recordProfileQuery(string $query, array $params, float $startedAt, bool $success): void
    {
        if (!class_exists('\Tipi\Core\Profiler', false)) {
            return;
        }

        \Tipi\Core\Profiler::recordQuery($query, (microtime(true) - $startedAt) * 1000, $success, $params);
    }
    
    /**
     * Log error messages
     */
    private static function logError(string $message): void
    {
        $errorMsg = "Database Error: {$message}";
        
        if (class_exists('logger', false)) {
            \logger::addEvent(1, __FILE__, __LINE__, $errorMsg);
        } else {
            error_log($errorMsg);
        }
        
        if (defined('TIPI_DEBUG') && constant('TIPI_DEBUG')) {
            echo $errorMsg . "\n";
        }
    }
    
    /**
     * Legacy method aliases for backward compatibility
     *
     * @return DbConfig
     */
    public static function condane(): array
    {
        return self::loadConfig();
    }
    
    /** @return DbRow|false */
    public static function fetch_assoc(PDOStatement|false $statement): array|false
    {
        return self::fetch($statement, 'ASSOC');
    }
    
    public static function returnedRows(PDOStatement|false $statement): int
    {
        return self::rowCount($statement);
    }
    
    public static function modifiedRows(PDOStatement|false $statement): int
    {
        return self::rowCount($statement);
    }
    
    /** @param array<int|string, mixed> $params */
    public static function getOneRecord(string $query, array $params = []): mixed
    {
        return self::getValue($query, $params);
    }
    
    public static function updatePlus(string $table, string $column, string $operation, string $where): PDOStatement|false
    {
        $table = self::resolveTableName($table);
        $column = self::quoteIdentifier($column);
        
        $query = "UPDATE {$table} SET {$column} = {$column} {$operation} WHERE {$where}";
        
        return self::query($query);
    }
    
    public static function lastId(string $table, string $column): mixed
    {
        $table = self::resolveTableName($table);
        $column = self::quoteIdentifier($column);
        
        $query = "SELECT {$column} FROM {$table} ORDER BY {$column} DESC LIMIT 1";
        
        return self::getValue($query);
    }
    
    // Legacy property access
    public static function getQueriesCounter(): int
    {
        return self::$queryCounter;
    }
}

// Alias kompatybilności wstecznej - KRYTYCZNY dla działania systemu
if (!class_exists('db')) {
    class_alias('Db', 'db');
}
