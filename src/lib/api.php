<?php

declare(strict_types=1);

/**
 * Backend URL for the Rust API.
 *
 * The path segment `vaf5e681-dev` in the original was a hardcoded dev prefix.
 * If your Rust API does not actually serve under that prefix, remove it —
 * there is no such segment in a typical axum setup:
 *
 *     http://127.0.0.1:3002/api/vaf5e681-dev
 *                       ^^^^^^^^^^^^^^^^^  not a real axum prefix
 *
 * For production, read this from the environment instead of hardcoding:
 *     define('API_BASE_URL', getenv('API_BASE_URL') ?: 'http://127.0.0.1:3002');
 */
const API_BASE_URL = 'http://127.0.0.1:3002/api/vaf5e681-dev';

/**
 * Send an HTTP request to the Rust backend and return a structured result.
 *
 * This is a BFF bridge: it hides cURL, JSON encoding, header assembly, and
 * error classification behind a single call. Callers receive a stable shape
 * — `['status' => int, 'body' => array]` — regardless of whether the backend
 * responded with success, HTTP error, connection failure, or invalid JSON.
 *
 * Design choice: this function **never throws**. Transport and decoding
 * failures are mapped to a non-2xx `status` with an `error.message` field, so
 * the calling PHP code can branch on `status` uniformly. If you prefer
 * exceptions, replace the return statements with `throw` and let the caller
 * catch a custom `ApiException`.
 *
 * @param string               $method        HTTP verb: GET, POST, PUT, PATCH, DELETE.
 *                                            Case-insensitive; uppercased internally.
 * @param string               $endpoint      Path appended to API_BASE_URL, including the
 *                                            leading slash (e.g., '/auth/login').
 * @param array<string, mixed> $data          Request payload. Only serialized for POST,
 *                                            PUT, PATCH, DELETE. Ignored for GET.
 * @param string|null          $token         Optional JWT. Sent as `Authorization: Bearer`.
 * @param int                  $timeoutSeconds Total request timeout. Defaults to 10.
 *
 * @return array{status: int, body: array<string, mixed>}
 *     `status` is the HTTP status returned by the backend, or one of:
 *     - 500: cURL init failed, or JSON encoding of the payload failed.
 *     - 502: transport error (timeout, DNS failure, connection refused).
 *     `body` is the decoded JSON object. On success it is the backend's response.
 *     On failure it is `['error' => ['message' => string, ...]]`.
 */
function api_request(
    string $method,
    string $endpoint,
    array $data = [],
    ?string $token = null,
    int $timeoutSeconds = 10
): array {
    $method = strtoupper($method);
    $url = API_BASE_URL . $endpoint;

    $ch = curl_init($url);
    if ($ch === false) {
        return [
            'status' => 500,
            'body'   => ['error' => ['message' => 'Failed to initialize cURL.']],
        ];
    }

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    if ($token !== null && $token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $opts = [
        CURLOPT_CUSTOMREQUEST    => $method,
        CURLOPT_RETURNTRANSFER   => true,
        CURLOPT_HTTPHEADER       => $headers,
        CURLOPT_TIMEOUT          => $timeoutSeconds,
        CURLOPT_CONNECTTIMEOUT   => min(5, $timeoutSeconds),
        CURLOPT_FOLLOWLOCATION   => false, // Explicit: never follow backend redirects.
        CURLOPT_USERAGENT        => 'GalonKu-BFF/1.0',
    ];

    // Body is only meaningful for methods that semantically carry one.
    // DELETE is included because some REST APIs (and GraphQL) require a body.
    $bodyMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
    if ($data !== [] && in_array($method, $bodyMethods, true)) {
        $encoded = json_encode($data);
        if ($encoded === false) {
            curl_close($ch);
            return [
                'status' => 500,
                'body'   => ['error' => [
                    'message' => 'Failed to encode request payload: ' . json_last_error_msg(),
                ]],
            ];
        }
        $opts[CURLOPT_POSTFIELDS] = $encoded;
    }

    curl_setopt_array($ch, $opts);

    $response  = curl_exec($ch);
    $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErrno = curl_errno($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        $kind = match ($curlErrno) {
            CURLE_OPERATION_TIMEDOUT                        => 'timeout',
            CURLE_COULDNT_CONNECT, CURLE_COULDNT_RESOLVE_HOST => 'connection',
            default                                          => 'transport',
        };
        return [
            'status' => 502,
            'body'   => ['error' => [
                'message' => "Backend {$kind} error: {$curlError}",
                'code'    => $curlErrno,
            ]],
        ];
    }

    // Empty body is valid for 204 No Content and some 201 responses.
    if ($response === '') {
        return ['status' => $httpCode, 'body' => []];
    }

    $decoded = json_decode((string) $response, true);
    if (!is_array($decoded)) {
        return [
            'status' => $httpCode,
            'body'   => ['error' => [
                'message' => 'Backend returned non-object JSON.',
                'raw'     => substr((string) $response, 0, 500),
            ]],
        ];
    }

    return ['status' => $httpCode, 'body' => $decoded];
}
