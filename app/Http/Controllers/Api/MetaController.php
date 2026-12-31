<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\BuildInfo;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

#[Group('Meta', description: 'Public release and deployment metadata.', weight: 200)]
class MetaController extends Controller
{
    /**
     * Get release metadata.
     *
     * Public endpoint returning the application name, version, and deployment metadata.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var array<string, mixed> $meta */
        $meta = Cache::remember('authzio:meta:release', 60, fn (): array => BuildInfo::toArray());

        return response()
            ->json($meta)
            ->setCache(['public' => true, 'max_age' => 60, 's_maxage' => 300])
            ->setEtag(md5((string) json_encode($meta)));
    }
}
