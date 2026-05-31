<?php
declare(strict_types=1);

/**
 * Immutable HTTP Request wrapper using PHP 8.1+ readonly properties.
 * Provides safe, typed access to superglobals.
 */
final readonly class Request
{
    public string $method;
    public string $uri;

    private array $postData;
    private array $getData;
    private array $filesData;

    public function __construct()
    {
        $this->method    = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri       = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $this->postData  = $_POST;
        $this->getData   = $_GET;
        $this->filesData = $_FILES;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isGet(): bool
    {
        return $this->method === 'GET';
    }

    /** Get trimmed string from POST or GET */
    public function string(string $key, string $default = ''): string
    {
        $val = $this->postData[$key] ?? $this->getData[$key] ?? $default;
        return trim((string) $val);
    }

    /** Get integer from POST or GET */
    public function int(string $key, int $default = 0): int
    {
        $val = $this->postData[$key] ?? $this->getData[$key] ?? $default;
        return (int) $val;
    }

    /** Check if checkbox is set in POST */
    public function bool(string $key): bool
    {
        return isset($this->postData[$key]);
    }

    /** Check if key exists in POST or GET */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->postData) || array_key_exists($key, $this->getData);
    }

    /** Get raw POST value (may be null) */
    public function post(string $key, mixed $default = null): mixed
    {
        return $this->postData[$key] ?? $default;
    }

    /** Get raw GET value (may be null) */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->getData[$key] ?? $default;
    }

    /** Check if a file was uploaded successfully */
    public function hasFile(string $key): bool
    {
        return isset($this->filesData[$key])
            && $this->filesData[$key]['error'] === UPLOAD_ERR_OK;
    }

    /** Get uploaded file info */
    public function file(string $key): ?array
    {
        if (!$this->hasFile($key)) {
            return null;
        }
        return $this->filesData[$key];
    }

    /** Get CSRF token from POST */
    public function csrf(): string
    {
        return $this->string('csrf_token');
    }
}
