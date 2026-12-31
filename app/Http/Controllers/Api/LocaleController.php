<?php

namespace App\Http\Controllers\Api;

use App\Enums\SupportedLocale;
use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

#[Group('Locales', description: 'Public translation catalogues.', weight: 210)]
class LocaleController extends Controller
{
    /**
     * Get a locale catalog.
     *
     * Public endpoint returning translation strings for the requested locale.
     */
    public function show(string $locale): JsonResponse
    {
        $validated = validator(
            ['locale' => $locale],
            ['locale' => ['required', 'string', Rule::enum(SupportedLocale::class)]],
        )->validate();

        $path = lang_path($validated['locale'].'.json');

        if (! File::exists($path)) {
            abort(404, 'Locale file not found.');
        }

        /** @var array{locale: string, messages: array<string, string>} $payload */
        $payload = Cache::remember(
            'authzio:locale:'.$validated['locale'],
            3600,
            function () use ($path, $validated): array {
                /** @var array<string, string> $messages */
                $messages = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

                return [
                    'locale' => $validated['locale'],
                    'messages' => $messages,
                ];
            },
        );

        return response()
            ->json($payload)
            ->setCache(['public' => true, 'max_age' => 3600, 's_maxage' => 86400])
            ->setEtag(md5((string) json_encode($payload)));
    }
}
