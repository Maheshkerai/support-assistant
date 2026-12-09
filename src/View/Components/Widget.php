<?php

namespace MaheshKerai\SupportAssistant\View\Components;

use Illuminate\Support\Facades\Log;
use Illuminate\View\Component;
use MaheshKerai\SupportAssistant\Services\ProductResolver;
use MaheshKerai\SupportAssistant\Services\RecaptchaService;
use MaheshKerai\SupportAssistant\Services\SecuritySettings;
use MaheshKerai\SupportAssistant\Services\SetupGuideAccess;
use MaheshKerai\SupportAssistant\Services\SetupStatus;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\TenantResolver;
use MaheshKerai\SupportAssistant\Services\WidgetTemplates;

class Widget extends Component
{
    protected ?string $templateOverride = null;

    // Not a public property: public properties are re-merged into the view data and would
    // overwrite the product resolved in render().
    protected ?string $productOverride = null;

    public function __construct(
        ?string $product = null,
        ?string $template = null,
    ) {
        $this->productOverride = $product;
        $this->templateOverride = $template;
    }

    public function render()
    {
        $settings = app(Settings::class);
        $security = app(SecuritySettings::class);
        $recaptcha = app(RecaptchaService::class);
        $enabled = (bool) $settings->get('enabled', config('ai-support.enabled'));
        $widgetEnabled = (bool) $settings->get('widget_enabled', config('ai-support.widget.enabled'));
        $appKey = (string) config('app.key');
        $color = (string) $settings->get('primary_color', config('ai-support.widget.primary_color', '#2563eb'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#2563eb';
        }

        // Skip product lookup when the widget is hidden anyway.
        $visible = $enabled && $widgetEnabled;
        $resolved = $visible
            ? app(ProductResolver::class)->resolve($this->productOverride)
            : ['slug' => null, 'problem' => null];
        $product = $resolved['slug'];

        // While required settings are missing (or no product can be determined), authorised viewers get a
        // setup guide in place of the chat and everyone else gets no widget, rather than a chat that cannot answer.
        $setupGuide = null;
        $setupClaim = '';
        $guideAccess = app(SetupGuideAccess::class);
        $guideOn = $visible && $guideAccess->enabled();
        if ($guideOn) {
            $setup = app(SetupStatus::class);
            $status = $product !== null ? $setup->evaluate($product) : $setup->evaluateUnresolved((string) $resolved['problem']);
            if (!$status['ready']) {
                if ($guideAccess->allows(request())) {
                    $setupGuide = $status;
                    $setupClaim = $guideAccess->claimFor((string) $product);
                } else {
                    $visible = false;
                }
            }
        }

        if ($visible && $product === null && $setupGuide === null) {
            Log::warning(
                $resolved['problem'] === ProductResolver::AMBIGUOUS
                    ? 'AI Support widget not rendered: several active products exist, so the product is ambiguous. Set AI_SUPPORT_PRODUCT_ID or pass product="your-slug".'
                    : 'AI Support widget not rendered: no product could be determined. Add a product in the admin panel, set AI_SUPPORT_PRODUCT_ID, or pass product="your-slug".'
            );
            $visible = false;
        }

        $rawTemplate = (is_string($this->templateOverride) && trim($this->templateOverride) !== '')
            ? $this->templateOverride
            : $settings->get('widget_template', config('ai-support.widget.template', WidgetTemplates::DEFAULT));
        $resolvedTemplate = WidgetTemplates::resolve($rawTemplate);
        $recaptchaActive = $recaptcha->shouldEnforce(request());

        return view('ai-support::widget', [
            'visible' => $visible,
            'title' => $settings->get('widget_title', config('ai-support.widget.title')),
            'welcome' => $settings->get('welcome_message', config('ai-support.widget.welcome_message')),
            'color' => $color,
            'onBrandColor' => WidgetTemplates::contrastTextColor($color),
            'position' => $settings->get('widget_position', config('ai-support.widget.position', 'bottom-right')),
            'showLabel' => (bool) $settings->get('widget_show_label', config('ai-support.widget.show_label', true)),
            'template' => $resolvedTemplate,
            'widgetTemplate' => $resolvedTemplate,
            'widgetToken' => $product !== null && $appKey !== '' ? hash_hmac('sha256', 'widget:' . $product, $appKey) : '',
            'product' => (string) $product,
            // Resolved here, where the host application's session and tenant database are active.
            'setupGuide' => $setupGuide,
            'setupClaim' => $setupClaim,
            'setupEndpoint' => url('/' . trim((string) config('ai-support.api_prefix', 'api/ai-support'), '/') . '/widget/setup-status'),
            'tenantClaim' => $visible && $product !== null ? app(TenantResolver::class)->claim($product, request()) : '',
            'feedbackEnabled' => (bool) config('ai-support.feedback.enabled', true),
            'recaptchaEnabled' => $recaptchaActive,
            'recaptchaVersion' => $security->recaptchaVersion(),
            'recaptchaSiteKey' => $recaptchaActive ? $security->recaptchaSiteKey() : '',
        ]);
    }
}
