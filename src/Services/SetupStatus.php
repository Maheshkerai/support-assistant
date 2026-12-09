<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Support\Facades\Route;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;
use Throwable;

/**
 * Works out which settings the chat still needs before it can answer questions for a product.
 *
 * Every check looks at the real value (a key that can be read, a product with indexed pages),
 * not at whether a row exists. The result holds no secrets, only step names, states and links,
 * so it can be shown in the widget.
 */
class SetupStatus
{
    public const COMPLETE = 'complete';
    public const PENDING = 'pending';

    private const SUPPORTED_PROVIDERS = ['gemini'];

    public function __construct(
        private ?Settings $settings = null,
        private ?GeminiProvider $gemini = null,
        private ?SecuritySettings $security = null,
    ) {}

    /**
     * @return array{
     *   ready: bool,
     *   product: string,
     *   completed: int,
     *   total: int,
     *   steps: list<array{key: string, title: string, status: string, detail: string, action: ?array{label: string, url: string}}>
     * }
     */
    public function evaluate(string $productSlug): array
    {
        return $this->build($productSlug, $this->documentationStep($productSlug));
    }

    /**
     * Status for a widget that cannot tell which product it belongs to.
     * $problem is one of the ProductResolver constants.
     */
    public function evaluateUnresolved(string $problem): array
    {
        return $this->build('', $this->unresolvedProductStep($problem));
    }

    private function build(string $productSlug, array $productStep): array
    {
        $steps = [
            $this->providerStep(),
            $this->modelStep(),
            $productStep,
        ];

        $recaptcha = $this->recaptchaStep();
        if ($recaptcha !== null) {
            $steps[] = $recaptcha;
        }

        $completed = count(array_filter($steps, fn (array $step): bool => $step['status'] === self::COMPLETE));

        return [
            'ready' => $completed === count($steps),
            'product' => $productSlug,
            'completed' => $completed,
            'total' => count($steps),
            'steps' => $steps,
        ];
    }

    public function isReady(string $productSlug): bool
    {
        return $this->evaluate($productSlug)['ready'];
    }

    private function providerStep(): array
    {
        $saved = (string) $this->guard(fn () => $this->settings()->get('provider'), '');
        $provider = strtolower(trim($saved !== '' ? $saved : (string) config('ai-support.provider', 'gemini')));

        $key = $this->guard(fn () => $this->gemini()->apiKeyStatus(), 'missing');

        if (!in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            return $this->step('provider', 'Choose an AI provider', self::PENDING, 'The selected provider is not supported. Choose Google Gemini.', 'Choose provider', 'provider');
        }

        $detail = match ($key) {
            'ok' => 'Google Gemini is connected with a saved API key.',
            'unreadable' => 'The saved API key can no longer be read (the application key changed). Enter it again.',
            'invalid' => 'The API key looks like a placeholder or is malformed. Enter a real Gemini API key.',
            default => 'Select Google Gemini and save your Gemini API key.',
        };

        return $this->step('provider', 'Connect your AI provider', $key === 'ok' ? self::COMPLETE : self::PENDING, $detail, 'Open AI provider settings', 'provider');
    }

    private function modelStep(): array
    {
        $model = $this->guard(fn () => $this->gemini()->configuredModel(), '');
        $valid = preg_match('/^[A-Za-z0-9][A-Za-z0-9._\-]*$/', $model) === 1;

        return $this->step(
            'model',
            'Select an AI model',
            $valid ? self::COMPLETE : self::PENDING,
            $valid ? 'Answers are generated with ' . $model . '.' : 'No AI model is selected. Pick one from the list.',
            'Choose a model',
            'provider'
        );
    }

    private function unresolvedProductStep(string $problem): array
    {
        return match ($problem) {
            ProductResolver::AMBIGUOUS => $this->step('product', 'Choose the product for this widget', self::PENDING, 'Several products are registered, so the widget cannot tell which one to use. Set AI_SUPPORT_PRODUCT_ID, or add product="your-slug" to the widget tag.', 'Open products', null, 'products'),
            ProductResolver::UNAVAILABLE => $this->step('documentation', 'Add product documentation', self::PENDING, 'The documentation tables could not be read. Run the package migrations.', 'Open products', null, 'products'),
            default => $this->step('documentation', 'Add product documentation', self::PENDING, 'No product is registered yet. Add your product with its documentation sitemap, then sync it.', 'Add the product', null, 'products'),
        };
    }

    private function documentationStep(string $slug): array
    {
        $title = 'Add product documentation';

        try {
            $product = Product::query()->where('slug', $slug)->first();

            if ($product === null) {
                return $this->step('documentation', $title, self::PENDING, 'No product with the slug "' . $slug . '" is registered yet. Add it with its documentation sitemap.', 'Add the product', null, 'products');
            }

            if (!$product->is_active) {
                return $this->step('documentation', $title, self::PENDING, 'The product "' . $slug . '" is inactive. Save it again to activate it.', 'Open products', null, 'products');
            }

            if (trim((string) $product->docs_base_url) === '' || trim((string) $product->docs_sitemap_url) === '') {
                return $this->step('documentation', $title, self::PENDING, 'Add the documentation URL and sitemap URL for "' . $slug . '".', 'Edit the product', null, 'products');
            }

            $pages = Document::query()->where('product_id', $product->id)->count();

            if ($pages === 0) {
                $detail = trim((string) $product->last_sync_error) !== ''
                    ? 'The last documentation sync failed. Check the sitemap URL and sync again.'
                    : 'No documentation pages are indexed for "' . $slug . '" yet. Run a sync.';

                return $this->step('documentation', $title, self::PENDING, $detail, 'Sync documentation', null, 'products');
            }

            return $this->step('documentation', $title, self::COMPLETE, $pages . ' documentation ' . ($pages === 1 ? 'page is' : 'pages are') . ' indexed for "' . $slug . '".', 'Manage documentation', null, 'products');
        } catch (Throwable) {
            return $this->step('documentation', $title, self::PENDING, 'The documentation tables could not be read. Run the package migrations.', 'Open products', null, 'products');
        }
    }

    /**
     * Only a requirement when bot protection is switched on, and the only place it can break chat.
     */
    private function recaptchaStep(): ?array
    {
        $security = $this->security();

        try {
            if (!$security->recaptchaEnabled()) {
                return null;
            }

            $missing = [];
            if ($security->recaptchaSiteKey() === '') {
                $missing[] = 'site key';
            }
            if (!$security->hasRecaptchaSecretKey()) {
                $missing[] = 'secret key';
            }
        } catch (Throwable) {
            return null;
        }

        return $this->step(
            'recaptcha',
            'Finish bot protection',
            $missing === [] ? self::COMPLETE : self::PENDING,
            $missing === []
                ? 'Google reCAPTCHA is configured.'
                : 'reCAPTCHA is turned on but the ' . implode(' and ', $missing) . ' ' . (count($missing) > 1 ? 'are' : 'is') . ' missing. Add ' . (count($missing) > 1 ? 'them' : 'it') . ' or turn bot protection off.',
            'Open bot protection',
            'bot-protection'
        );
    }

    private function step(string $key, string $title, string $status, string $detail, string $actionLabel, ?string $section = null, ?string $tab = null): array
    {
        // Only unfinished steps need somewhere to go.
        $url = $status === self::COMPLETE ? null : $this->url($section, $tab);

        return [
            'key' => $key,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'action' => $url === null ? null : ['label' => $actionLabel, 'url' => $url],
        ];
    }

    /**
     * Link to an existing admin page: a settings section, or the products tab.
     */
    private function url(?string $section, ?string $tab): ?string
    {
        try {
            if ($tab === 'products' && Route::has('ai-support.admin.index')) {
                return route('ai-support.admin.index', ['tab' => 'products']);
            }
            if ($section !== null && Route::has('ai-support.admin.settings.index')) {
                return route('ai-support.admin.settings.index') . '#settings-' . $section;
            }
        } catch (Throwable) {
            // No usable admin route: the step is still listed, just without a link.
        }

        return null;
    }

    private function guard(callable $callback, mixed $default): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            return $default;
        }
    }

    private function settings(): Settings
    {
        return $this->settings ?? app(Settings::class);
    }

    private function gemini(): GeminiProvider
    {
        return $this->gemini ?? app(GeminiProvider::class);
    }

    private function security(): SecuritySettings
    {
        return $this->security ?? app(SecuritySettings::class);
    }
}
