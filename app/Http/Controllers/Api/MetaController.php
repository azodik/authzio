<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\BuildInfo;
use Illuminate\Http\JsonResponse;
use Dedoc\Scramble\Attributes\Group;

#[Group('Meta', description: 'Public release and deployment metadata.', weight: 200)]
class MetaController extends Controller
{
    /**
     * Get release metadata.
     *
     * Public endpoint returning the application name, version, and deployment metadata.
     */
    public function show(): JsonResponse
    {
        return response()->json(BuildInfo::toArray());
    }
}
