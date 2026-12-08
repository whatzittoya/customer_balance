<?php

/** Point Member's sync API, with the key from data/preset.php. */
final class Api
{
    /** @var string */
    private $url;

    /** @var string */
    private $key;

    /** @var bool */
    private $verifySsl;

    public function __construct()
    {
        $this->url = rtrim((string) Config::preset('api_url', ''), '/');
        $this->key = (string) Config::preset('key', '');
        $this->verifySsl = (bool) Config::get('verify_ssl', true);
        if ($this->url === '' || $this->key === '') {
            throw new RuntimeException('data/preset.php is missing. Download the sync app again from Point Member.');
        }
    }

    public function url(): string
    {
        return $this->url;
    }

    /** @return array<string,mixed> store, server_time, max_rows, columns */
    public function ping(): array
    {
        return $this->request('GET', '/ping');
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>
     */
    public function push(string $table, array $rows): array
    {
        return $this->request('POST', '/push', ['table' => $table, 'rows' => $rows]);
    }

    public function report(string $status, string $message): void
    {
        $this->request('POST', '/report', ['status' => $status, 'message' => $message]);
    }

    /**
     * @param array<string,mixed>|null $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $json = null;
        if ($body !== null) {
            $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($json === false) {
                throw new RuntimeException('Could not encode the data: ' . json_last_error_msg());
            }
        }
        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->key,
            'User-Agent: PointMemberSync/' . PMS_VERSION,
        ];
        if ($json !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        [$code, $raw] = function_exists('curl_init')
            ? $this->curl($method, $this->url . $path, $headers, $json)
            : $this->stream($method, $this->url . $path, $headers, $json);

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $snippet = trim(substr(strip_tags($raw), 0, 160));
            throw new RuntimeException("Point Member answered HTTP {$code} without data" . ($snippet !== '' ? ": {$snippet}" : '.'));
        }
        if ($code >= 400 || empty($data['ok'])) {
            $why = (string) ($data['error'] ?? $data['message'] ?? 'unknown error');
            throw new RuntimeException("Point Member refused (HTTP {$code}): {$why}");
        }

        return $data;
    }

    /**
     * @param array<int,string> $headers
     * @return array{0:int,1:string}
     */
    private function curl(string $method, string $url, array $headers, ?string $json): array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ];
        if ($json !== null) {
            $opts[CURLOPT_POSTFIELDS] = $json;
        }
        // XAMPP's curl often has no CA list: use the one that came in the zip.
        $ca = PMS_ROOT . '/lib/cacert.pem';
        if (is_file($ca)) {
            $opts[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            $no = curl_errno($ch);
            curl_close($ch);
            $hint = $no === 60 || $no === 77 ? ' (the HTTPS certificate could not be checked; see "Check HTTPS certificate" in Settings)' : '';
            throw new RuntimeException('Cannot reach Point Member: ' . $err . $hint);
        }
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [$code, (string) $raw];
    }

    /**
     * @param array<int,string> $headers
     * @return array{0:int,1:string}
     */
    private function stream(string $method, string $url, array $headers, ?string $json): array
    {
        $ssl = ['verify_peer' => $this->verifySsl, 'verify_peer_name' => $this->verifySsl];
        if (is_file(PMS_ROOT . '/lib/cacert.pem')) {
            $ssl['cafile'] = PMS_ROOT . '/lib/cacert.pem';
        }
        $ctx = stream_context_create([
            'http' => [
                'method' => $method, 'header' => implode("\r\n", $headers), 'content' => (string) $json,
                'timeout' => 120, 'ignore_errors' => true,
            ],
            'ssl' => $ssl,
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            $err = error_get_last();
            throw new RuntimeException('Cannot reach Point Member: ' . ($err['message'] ?? 'no answer'));
        }
        $code = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                $code = (int) $m[1];
            }
        }

        return [$code, (string) $raw];
    }
}
