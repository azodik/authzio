<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Support\BuildInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'authzio',
            'version' => BuildInfo::version(),
            'time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function ready(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
        ];

        $ready = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $ready ? 'ready' : 'degraded',
            'checks' => $checks,
        ], $ready ? 200 : 503)->header('Cache-Control', 'no-store');
    }

    private function checkDatabase(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkCache(): bool
    {
        try {
            $key = 'authzio:health:'.uniqid('', true);
            Cache::put($key, 'ok', 10);

            return Cache::get($key) === 'ok';
        } catch (Throwable) {
            return false;
        }
    }

    private function checkStorage(): bool
    {
        try {
            $path = 'health/.authzio-ready-'.uniqid('', true);
            Storage::disk()->put($path, 'ok');
            $exists = Storage::disk()->exists($path);
            Storage::disk()->delete($path);

            return $exists;
        } catch (Throwable) {
            return false;
        }
    }
}
