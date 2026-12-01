<?php
declare(strict_types=1);
// ---------- tiny HTTP client with a cookie jar per user ----------
final class Browser
{
    private string $jar;
    public int $status = 0;
    public string $body = '';
    public string $location = '';
    public float $ms = 0;
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'jar'); }
    public function get(string $path): self { return $this->req('GET', $path); }
    public function post(string $path, array $fields, bool $withToken = true, array $files = []): self
    {
        if ($withToken) {
            $page = (new self($this->base))->useJar($this->jar)->req('GET', $path);
            preg_match('/name="csrf" value="([a-f0-9]+)"/', $page->body, $m);
            $fields['csrf'] = $m[1] ?? '';
        }
        foreach ($files as $k => $f) $fields[$k] = $f;
        return $this->req('POST', $path, $fields);
    }
    public function useJar(string $jar): self { $this->jar = $jar; return $this; }
    public function req(string $method, string $path, array $fields = []): self
    {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false]);
        if ($method === 'POST') {
            $hasFile = (bool)array_filter($fields, fn($v) => $v instanceof CURLFile);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields));
        }
        $t = microtime(true);
        $raw = curl_exec($ch);
        $this->ms = (microtime(true) - $t) * 1000;
        $this->status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $hs);
        $this->body = substr($raw, $hs);
        $this->location = preg_match('/^Location:\s*(.+)$/mi', $headers, $m) ? trim($m[1]) : '';
        return clone $this;   // snapshot of this response; the cookie jar is shared
    }
    /** follow one redirect */
    public function follow(): self { return $this->location ? $this->get($this->location) : $this; }
    public function login(string $email, string $pw, string $role): self
    {
        return $this->post('login.php', ['email' => $email, 'password' => $pw, 'role' => $role]);
    }
}
