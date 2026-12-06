<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;

class ApiClient
{
    /**
     * Dapatkan base URL layanan berdasarkan nama layanan
     */
    protected static function getBaseUrl(string $service): string
    {
        $urls = config('app.services');
        $url = $urls[$service] ?? null;

        if (!$url) {
            throw new \InvalidArgumentException("Layanan [{$service}] tidak terdaftar di konfigurasi.");
        }

        return rtrim($url, '/');
    }

    /**
     * Siapkan HTTP client request dengan token jika ada di session
     */
    protected static function request(int $timeout = 5)
    {
        $http = Http::timeout($timeout)
            ->withHeaders([
                'Accept' => 'application/json',
            ]);

        $token = session('jwt_token');
        if ($token) {
            $http = $http->withToken($token);
        }

        return $http;
    }

    /**
     * GET request
     */
    public static function get(string $service, string $endpoint, array $query = [], bool $abortOnError = true): ?Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request()->get($url, $query);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            if ($abortOnError) {
                abort(503, "Layanan {$service} sedang tidak tersedia.");
            }
            return null;
        }
    }

    /**
     * POST request
     */
    public static function post(string $service, string $endpoint, array $data = []): Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request()->post($url, $data);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            abort(503, "Layanan {$service} sedang tidak tersedia.");
        }
    }

    /**
     * POST multipart file upload
     */
    public static function postFile(string $service, string $endpoint, string $field, UploadedFile $file, array $data = []): Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request(15)
                ->attach($field, file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post($url, $data);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            abort(503, "Layanan {$service} sedang tidak tersedia.");
        }
    }

    /**
     * PUT request
     */
    public static function put(string $service, string $endpoint, array $data = []): Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request()->put($url, $data);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            abort(503, "Layanan {$service} sedang tidak tersedia.");
        }
    }

    /**
     * PATCH request
     */
    public static function patch(string $service, string $endpoint, array $data = []): Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request()->patch($url, $data);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            abort(503, "Layanan {$service} sedang tidak tersedia.");
        }
    }

    /**
     * DELETE request
     */
    public static function delete(string $service, string $endpoint): Response
    {
        $url = self::getBaseUrl($service) . '/' . ltrim($endpoint, '/');

        try {
            $response = self::request()->delete($url);
            self::handleUnauthenticated($response);
            return $response;
        } catch (ConnectionException $e) {
            abort(503, "Layanan {$service} sedang tidak tersedia.");
        }
    }

    /**
     * Handle 401 Unauthorized
     */
    protected static function handleUnauthenticated(Response $response): void
    {
        if ($response->status() === 401 && session()->has('jwt_token')) {
            session()->forget(['jwt_token', 'user']);
            abort(redirect()->route('login')->with('error', 'Sesi Anda telah kedaluwarsa. Silakan login kembali.'));
        }
    }
}
