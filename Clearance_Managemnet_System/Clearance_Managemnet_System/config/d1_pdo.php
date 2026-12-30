<?php

/**
 * Lightweight PDO-compatible adapter for Cloudflare D1 REST API.
 * Supports prepare(), bindParam(), bindValue(), execute(), fetch(), fetchAll(),
 * fetchColumn(), rowCount(), query(), exec(), and lastInsertId().
 */
class D1Env
{
    private static $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $candidates = [
            dirname(__DIR__) . '/.env',
            dirname(__DIR__, 3) . '/.env',
        ];

        foreach ($candidates as $envFile) {
            if (!is_file($envFile) || !is_readable($envFile)) {
                continue;
            }
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                continue;
            }
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
                    continue;
                }
                [$name, $value] = explode('=', $trimmed, 2);
                $name = trim($name);
                $value = trim($value);
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }
                if (getenv($name) === false && !isset($_ENV[$name])) {
                    putenv("$name=$value");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::load();
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return trim($val);
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return trim((string) $_ENV[$key]);
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return trim((string) $_SERVER[$key]);
        }
        return $default;
    }
}

class D1PDO
{
    private $accountId;
    private $databaseId;
    private $apiToken;
    private $lastInsertId = '0';

    public function __construct(?string $accountId = null, ?string $databaseId = null, ?string $apiToken = null)
    {
        $this->accountId = $accountId ?: D1Env::get('CF_ACCOUNT_ID');
        $this->databaseId = $databaseId ?: D1Env::get('CF_D1_DATABASE_ID');
        $this->apiToken = $apiToken ?: D1Env::get('CF_API_TOKEN');

        if (!$this->accountId || !$this->databaseId || !$this->apiToken) {
            throw new RuntimeException(
                'Cloudflare D1 credentials missing. Set CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and CF_API_TOKEN.'
            );
        }
    }

    public function prepare(string $sql): D1PDOStatement
    {
        return new D1PDOStatement($this, $sql);
    }

    public function query(string $sql): D1PDOStatement
    {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        return $stmt;
    }

    public function exec(string $sql): int
    {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function lastInsertId(): string
    {
        return $this->lastInsertId;
    }

    /**
     * Executes a single SQL statement against Cloudflare D1 /query API.
     *
     * @return array{ok:bool, results:array<int,array<string,mixed>>, meta:array<string,mixed>}
     */
    public function executeD1(string $sql, array $params = []): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required for Cloudflare D1.');
        }

        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );

        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            error_log('Cloudflare D1 cURL error: ' . $curlErr);
            return ['ok' => false, 'results' => [], 'meta' => []];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['success']) || $statusCode >= 400) {
            error_log('Cloudflare D1 API error (' . $statusCode . '): ' . $raw);
            return ['ok' => false, 'results' => [], 'meta' => []];
        }

        $first = $decoded['result'][0] ?? [];
        $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];
        if (isset($meta['last_row_id']) && (int) $meta['last_row_id'] > 0) {
            $this->lastInsertId = (string) $meta['last_row_id'];
        }

        return [
            'ok' => true,
            'results' => is_array($first['results'] ?? null) ? $first['results'] : [],
            'meta' => $meta,
        ];
    }
}

class D1PDOStatement
{
    private $connection;
    private $sql;
    private $boundRefs = [];
    private $boundValues = [];
    private $boundTypes = [];
    private $rows = [];
    private $meta = [];
    private $cursor = 0;

    public function __construct(D1PDO $connection, string $sql)
    {
        $this->connection = $connection;
        $this->sql = $sql;
    }

    public function bindParam($param, &$variable, int $type = PDO::PARAM_STR): bool
    {
        $key = $this->normalizeParamKey($param);
        $this->boundRefs[$key] = &$variable;
        $this->boundTypes[$key] = $type;
        unset($this->boundValues[$key]);
        return true;
    }

    public function bindValue($param, $value, int $type = PDO::PARAM_STR): bool
    {
        $key = $this->normalizeParamKey($param);
        $this->boundValues[$key] = $value;
        $this->boundTypes[$key] = $type;
        unset($this->boundRefs[$key]);
        return true;
    }

    public function execute(?array $inputParams = null): bool
    {
        [$compiledSql, $positionalParams] = $this->compileSqlAndParams($inputParams);
        $response = $this->connection->executeD1($compiledSql, $positionalParams);
        if (!$response['ok']) {
            $this->rows = [];
            $this->meta = [];
            $this->cursor = 0;
            return false;
        }

        $this->rows = $response['results'];
        $this->meta = $response['meta'];
        $this->cursor = 0;
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_BOTH)
    {
        if ($this->cursor >= count($this->rows)) {
            return false;
        }
        $row = $this->rows[$this->cursor++];
        return $this->formatRow($row, $mode);
    }

    public function fetchAll(int $mode = PDO::FETCH_BOTH): array
    {
        $out = [];
        while ($this->cursor < count($this->rows)) {
            $out[] = $this->formatRow($this->rows[$this->cursor++], $mode);
        }
        return $out;
    }

    public function fetchColumn(int $column = 0)
    {
        $row = $this->fetch(PDO::FETCH_NUM);
        if ($row === false) {
            return false;
        }
        return array_key_exists($column, $row) ? $row[$column] : false;
    }

    public function rowCount(): int
    {
        if (preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $this->sql)) {
            return (int) ($this->meta['changes'] ?? 0);
        }
        return count($this->rows);
    }

    private function normalizeParamKey($param)
    {
        if (is_int($param)) {
            return $param;
        }
        $key = (string) $param;
        return ($key !== '' && $key[0] !== ':') ? ':' . $key : $key;
    }

    private function castBoundValue($value, int $type)
    {
        if ($value === null || $type === PDO::PARAM_NULL) {
            return null;
        }
        if ($type === PDO::PARAM_INT) {
            return is_numeric($value) ? (int) $value : $value;
        }
        if ($type === PDO::PARAM_BOOL) {
            return (int) (bool) $value;
        }
        return (string) $value;
    }

    private function resolveBoundParam(string $name)
    {
        $type = $this->boundTypes[$name] ?? PDO::PARAM_STR;
        if (array_key_exists($name, $this->boundRefs)) {
            return $this->castBoundValue($this->boundRefs[$name], $type);
        }
        if (array_key_exists($name, $this->boundValues)) {
            return $this->castBoundValue($this->boundValues[$name], $type);
        }
        throw new InvalidArgumentException("Missing bound parameter: $name");
    }

    /**
     * Converts named :param placeholders into ? placeholders for D1 REST API,
     * preserving string literals and supporting positional ? parameters as well.
     *
     * @return array{0:string, 1:array<int,mixed>}
     */
    private function compileSqlAndParams(?array $inputParams): array
    {
        if ($inputParams !== null && !empty($inputParams)) {
            $isList = array_keys($inputParams) === range(0, count($inputParams) - 1);
            if ($isList) {
                return [$this->sql, array_values($inputParams)];
            }
            foreach ($inputParams as $k => $v) {
                $this->bindValue($k, $v);
            }
        }

        $sql = $this->sql;
        $len = strlen($sql);
        $compiled = '';
        $positional = [];
        $posIndex = 1;
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($ch === "'" && !$inDouble) {
                $compiled .= $ch;
                if ($inSingle && $i + 1 < $len && $sql[$i + 1] === "'") {
                    $compiled .= "'";
                    $i++;
                } else {
                    $inSingle = !$inSingle;
                }
                continue;
            }
            if ($ch === '"' && !$inSingle) {
                $compiled .= $ch;
                $inDouble = !$inDouble;
                continue;
            }
            if (!$inSingle && !$inDouble) {
                if ($ch === '?') {
                    $compiled .= '?';
                    if (array_key_exists($posIndex, $this->boundRefs)) {
                        $positional[] = $this->castBoundValue(
                            $this->boundRefs[$posIndex],
                            $this->boundTypes[$posIndex] ?? PDO::PARAM_STR
                        );
                    } elseif (array_key_exists($posIndex, $this->boundValues)) {
                        $positional[] = $this->castBoundValue(
                            $this->boundValues[$posIndex],
                            $this->boundTypes[$posIndex] ?? PDO::PARAM_STR
                        );
                    }
                    $posIndex++;
                    continue;
                }
                if ($ch === ':' && $i + 1 < $len && preg_match('/[A-Za-z_]/', $sql[$i + 1])) {
                    $j = $i + 1;
                    while ($j < $len && preg_match('/[A-Za-z0-9_]/', $sql[$j])) {
                        $j++;
                    }
                    $paramName = substr($sql, $i, $j - $i);
                    $compiled .= '?';
                    $positional[] = $this->resolveBoundParam($paramName);
                    $i = $j - 1;
                    continue;
                }
            }
            $compiled .= $ch;
        }

        return [$compiled, $positional];
    }

    private function formatRow(array $row, int $mode)
    {
        switch ($mode) {
            case PDO::FETCH_OBJ:
                return (object) $row;
            case PDO::FETCH_ASSOC:
                return $row;
            case PDO::FETCH_NUM:
                return array_values($row);
            case PDO::FETCH_BOTH:
            default:
                return array_merge($row, array_values($row));
        }
    }
}
