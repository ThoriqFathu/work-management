<?php

namespace App\Services\Antrol;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

final class AntrolRunDailyService
{
    public const ENDPOINTS = [
        'run' => '/api/antrol/automation/run-daily',
    ];

    public function execute(array $targets, string $date): array
    {
        $results = [];
        $requests = [];
        foreach ($targets as $target) {
            $base = config("services.antrol.{$target}");
            $token = config("services.antrol.{$target}_token");
            foreach (self::ENDPOINTS as $kind => $path) {
                $key = "{$target}_{$kind}";
                $results[$key] = ['ok' => false, 'message' => 'Konfigurasi URL HTTPS/token belum valid'];
                if (!is_string($base) || !filter_var($base, FILTER_VALIDATE_URL) || parse_url($base, PHP_URL_SCHEME) !== 'https' || parse_url($base, PHP_URL_USER) !== null || parse_url($base, PHP_URL_QUERY) !== null || parse_url($base, PHP_URL_FRAGMENT) !== null || !is_string($token) || trim($token) === '') {
                    continue;
                }
                $requests[$key] = ['url' => rtrim($base, '/').$path, 'token' => $token, 'kind' => $kind];
            }
        }
        // Start all async requests before waiting. Resolve each independently,
        // including rejected promises, without retrying side-effecting POSTs.
        if (!$requests) {
            return $results;
        }
        $pool = new Pool(Http::getFacadeRoot());
        $promises = [];
        foreach ($requests as $key => $request) {
            try {
                $promises[$key] = $pool->as($key)->acceptJson()->asJson()
                    ->withToken($request['token'])->withoutRedirecting()
                    ->connectTimeout(3)->timeout(20)
                    ->post($request['url'], ['tanggal' => $date, 'dry_run' => false, 'prepare_only' => false]);
            } catch (Throwable) {
                $results[$key]['message'] = 'Request gagal dimulai';
            }
        }
        foreach ($promises as $key => $promise) {
            try {
                $response = $promise->wait();
                if (!$response instanceof Response) {
                    $results[$key]['message'] = 'Status tidak diketahui (koneksi gagal)';
                    continue;
                }
                $id = $response->json('execution_id');
                $ok = $response->status() === 202
                    && $response->json('status') === 'queued'
                    && $response->json('tanggal') === $date
                    && is_int($id) && $id > 0;
                $results[$key] = ['ok' => $ok, 'message' => $ok ? 'Queued' : 'HTTP '.$response->status().' (trigger tidak terkonfirmasi)', 'execution_id' => $ok ? $id : null];
            } catch (Throwable) {
                $results[$key]['message'] = 'Status tidak diketahui (koneksi/timeout)';
            }
        }
        return $results;
    }
}
