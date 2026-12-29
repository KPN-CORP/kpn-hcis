<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\Response;

class HttpClient {
    protected function request(
        string $method,
        string $url,
        array $headers = [],
        array|object $payload = []
    ) {
        try {
            $payload = $this->normalizePayload($payload);

            Log::info('HTTP Client Request', [
                'url' => $url,
                'payload' => $payload,
            ]);

            $http = Http::connectTimeout(10)
                ->timeout(60)
                ->acceptJson()
                ->withHeaders($headers);

            $httpResp = $http->{$method}($url, $payload);

            Log::info('HTTP Client Response', [
                'url' => $url,
                'status' => $httpResp->status(),
                'body' => $httpResp->body(),
            ]);

            return $httpResp;
        } catch (\Throwable $e) {
            Log::error('HTTP Client Error', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function normalizePayload(array|object $payload): array {
        if (is_object($payload)) {
            if (method_exists($payload, 'toArray')) {
                return $payload->toArray();
            }

            if (method_exists($payload, 'toJSON')) {
                return json_decode($payload->toJSON(), true) ?? [];
            }
        }

        return $payload ?? [];
    }

    protected function formatResponse(Response|null $response): array {
        if (!$response) {
            return [
                'status' => false,
                'http_status' => 400,
                'data' => [],
                'error' => null,
            ];
        }

        $status = $response->status();
        $body = $response->json();

        if (in_array($status, [200, 201])) {
            return [
                'status' => true,
                'http_status' => $status,
                'data' => $body ?? [],
                'error' => null,
            ];
        }

        return [
            'status' => false,
            'http_status' => $status,
            'data' => $body ?? [],
            'error' => $body ?? $response->body(),
        ];
    }

    public function getJSON(string $url, array|object $payload = [], array $headers = []): array {
        $response = $this->request('get', $url, $headers, $payload);

        return $this->formatResponse($response);
    }

    public function postJSON(string $url, array|object $payload = [], array $headers = []): array {
        $headers['Content-Type'] = 'application/json';
        $response = $this->request('post', $url, $headers, $payload);

        return $this->formatResponse($response);
    }

    public function putJSON(string $url, array|object $payload = [], array $headers = []): array {
        $headers['Content-Type'] = 'application/json';
        $response = $this->request('put', $url, $headers, $payload);

        return $this->formatResponse($response);
    }

    public function deleteJSON(string $url, array $headers = []): array {
        $headers['Content-Type'] = 'application/json';
        $response = $this->request('delete', $url, $headers);

        return $this->formatResponse($response);
    }
}
