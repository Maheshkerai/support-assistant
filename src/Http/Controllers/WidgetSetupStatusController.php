<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use MaheshKerai\SupportAssistant\Services\OriginValidator;
use MaheshKerai\SupportAssistant\Services\ProductResolver;
use MaheshKerai\SupportAssistant\Services\SecurityLogger;
use MaheshKerai\SupportAssistant\Services\SetupGuideAccess;
use MaheshKerai\SupportAssistant\Services\SetupStatus;
use MaheshKerai\SupportAssistant\Services\Settings;

/**
 * Lets the widget's setup guide refresh itself after an administrator changes settings in another tab.
 * Only a widget that was rendered for an authorised viewer holds the claim this endpoint requires,
 * so the list of missing settings is never handed to anonymous callers.
 */
class WidgetSetupStatusController extends Controller
{
    public function __invoke(
        Request $request,
        Settings $settings,
        OriginValidator $origins,
        SecurityLogger $logger,
        SetupGuideAccess $access,
        SetupStatus $status,
        ProductResolver $products
    ) {
        // Empty when the widget tag named no product and none could be resolved when the page rendered.
        $data = $request->validate([
            'product' => ['nullable', 'alpha_dash', 'max:100'],
        ]);
        $product = (string) ($data['product'] ?? '');

        if (
            !(bool) $settings->get('enabled', config('ai-support.enabled', true))
            || !(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))
            || !$access->enabled()
        ) {
            return response()->json(['message' => 'The setup guide is not available.', 'code' => 'setup_guide_unavailable'], 403);
        }

        $blockedSeconds = $logger->isBlocked($request);
        if ($blockedSeconds !== null) {
            return response()->json([
                'message' => 'Too many suspicious requests. Please try again later.',
                'code' => 'temporarily_blocked',
                'retry_after' => $blockedSeconds,
            ], 429)->header('Retry-After', (string) $blockedSeconds);
        }

        if (!$origins->isAllowedWidgetRequest($request)) {
            $logger->recordSuspicious('setup_origin_rejected', $request, 3, ['product' => $product]);

            return response()->json(['message' => 'Requests from this origin are not authorized.', 'code' => 'invalid_origin'], 403);
        }

        if (!$access->verifyClaim($product, $request->header('X-AI-Support-Setup'))) {
            // One point only: a stale page held open after APP_KEY rotation must not get its own IP blocked.
            $logger->recordSuspicious('setup_claim_rejected', $request, 1, ['product' => $product]);

            return response()->json(['message' => 'Invalid setup authorization.', 'code' => 'invalid_setup_claim'], 403);
        }

        if ($product === '') {
            // The product may have been added since the page rendered.
            $resolved = $products->resolve(null);
            if ($resolved['slug'] === null) {
                return response()->json(['ok' => true] + $status->evaluateUnresolved((string) $resolved['problem']));
            }
            $product = $resolved['slug'];
        }

        return response()->json(['ok' => true] + $status->evaluate($product));
    }
}
