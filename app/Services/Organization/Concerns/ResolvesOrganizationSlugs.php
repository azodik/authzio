<?php

namespace App\Services\Organization\Concerns;

use App\Models\Organization;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ResolvesOrganizationSlugs
{
    private function resolveSlug(string $name, ?string $slug): string
    {
        if ($slug !== null && trim($slug) !== '') {
            $normalized = Str::slug(trim($slug));

            if ($normalized === '' || strlen($normalized) < 2) {
                throw ValidationException::withMessages([
                    'slug' => [__('Slug must be at least 2 characters.')],
                ]);
            }

            if (in_array($normalized, $this->reservedSlugs(), true)) {
                throw ValidationException::withMessages([
                    'slug' => [__('That slug is reserved. Choose another.')],
                ]);
            }

            if (Organization::query()->where('slug', $normalized)->exists()) {
                throw ValidationException::withMessages([
                    'slug' => [__('That slug is already taken.')],
                ]);
            }

            return $normalized;
        }

        return $this->uniqueSlug($name);
    }

    /**
     * @return list<string>
     */
    private function reservedSlugs(): array
    {
        return ['www', 'api', 'app', 'console', 'mail', 'admin', 'status', 'docs', 'support'];
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug !== '' ? $baseSlug : 'org';
        $counter = 1;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
