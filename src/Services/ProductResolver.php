<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Models\Product;
use Throwable;

/**
 * Finds the product slug the widget talks to when its tag does not name one.
 */
class ProductResolver
{
    public const NONE = 'none';
    public const AMBIGUOUS = 'ambiguous';
    public const UNAVAILABLE = 'unavailable';

    /** Shipped default of `ai-support.product_id`; means "not configured". */
    private const PLACEHOLDER = 'your-product';

    /**
     * In order of priority:
     *  1. the explicit slug, when given (the `product` attribute of the widget tag);
     *  2. `ai-support.product_id` (AI_SUPPORT_PRODUCT_ID), unless it is still the shipped placeholder;
     *  3. the only active product registered in Admin > Products & Documentation.
     *
     * @return array{slug: ?string, problem: ?string} $problem is none, ambiguous or unavailable when $slug is null.
     */
    public function resolve(?string $explicit = null): array
    {
        $explicit = trim((string) $explicit);
        if ($explicit !== '') {
            return ['slug' => $explicit, 'problem' => null];
        }

        $configured = trim((string) config('ai-support.product_id', ''));
        if (
            $configured !== ''
            && $configured !== self::PLACEHOLDER
            && preg_match('/^[A-Za-z0-9_-]+$/', $configured) === 1
        ) {
            return ['slug' => $configured, 'problem' => null];
        }

        try {
            $slugs = Product::query()->where('is_active', true)->limit(2)->pluck('slug');
        } catch (Throwable $e) {
            Log::warning('AI Support: could not look up products to resolve the product slug.', ['error' => $e->getMessage()]);

            return ['slug' => null, 'problem' => self::UNAVAILABLE];
        }

        return match ($slugs->count()) {
            1 => ['slug' => (string) $slugs->first(), 'problem' => null],
            0 => ['slug' => null, 'problem' => self::NONE],
            default => ['slug' => null, 'problem' => self::AMBIGUOUS],
        };
    }
}
