<?php declare(strict_types=1);

namespace AgentRs\Support;

final class HttpClient
{
    /**
     * @param array<string, string> $headers
     */
    public function request(
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        float $timeout = 30.0,
    ): HttpResponse {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headerLines),
                'content' => $body ?? '',
                'ignore_errors' => true,
                'timeout' => $timeout,
            ],
        ]);

        $result = @file_get_contents($url, false, $context);
        $responseHeaders = $http_response_header ?? [];

        if ($result === false && $responseHeaders === []) {
            throw new \RuntimeException(sprintf('HTTP request failed for %s', $url));
        }

        return new HttpResponse(
            statusCode: self::parseStatusCode($responseHeaders),
            headers: self::normalizeHeaders($responseHeaders),
            body: $result === false ? '' : $result,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    public function postJson(
        string $url,
        array $payload,
        array $headers = [],
        float $timeout = 30.0,
    ): HttpResponse {
        return $this->request(
            method: 'POST',
            url: $url,
            headers: array_merge([
                'Content-Type' => 'application/json',
            ], $headers),
            body: json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            timeout: $timeout,
        );
    }

    /**
     * @param list<string> $responseHeaders
     * @return array<string, list<string>>
     */
    private static function normalizeHeaders(array $responseHeaders): array
    {
        $headers = [];

        foreach ($responseHeaders as $index => $header) {
            if ($index === 0 || !str_contains($header, ':')) {
                continue;
            }

            [$name, $value] = array_map('trim', explode(':', $header, 2));
            $headers[strtolower($name)][] = $value;
        }

        return $headers;
    }

    /**
     * @param list<string> $responseHeaders
     */
    private static function parseStatusCode(array $responseHeaders): int
    {
        $statusLine = $responseHeaders[0] ?? 'HTTP/1.1 500';

        if (preg_match('/\s(\d{3})\s?/', $statusLine, $matches) === 1) {
            return (int) $matches[1];
        }

        return 500;
    }
}
