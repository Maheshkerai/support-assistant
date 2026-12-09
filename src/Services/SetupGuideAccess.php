<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\MiddlewareNameResolver;
use Throwable;

/**
 * Decides who may see the widget's setup guide.
 *
 * The guide names missing settings and links into the admin area, so by default it is shown only
 * to people who could open those admin pages: the request must pass the same `admin_middleware`
 * that protects them. Other visitors get no widget until setup is finished.
 */
class SetupGuideAccess
{
    public function enabled(): bool
    {
        return (bool) config('ai-support.setup_guide.enabled', true);
    }

    /**
     * Proof, issued only to viewers who may see the guide, that the widget may poll the setup status.
     */
    public function claimFor(string $product): string
    {
        $appKey = (string) config('app.key');

        return $appKey === '' ? '' : hash_hmac('sha256', 'setup-guide:' . $product, $appKey);
    }

    public function verifyClaim(string $product, ?string $claim): bool
    {
        $expected = $this->claimFor($product);

        return $expected !== '' && is_string($claim) && $claim !== '' && hash_equals($expected, $claim);
    }

    public function allows(Request $request): bool
    {
        if (config('ai-support.setup_guide.audience', 'admins') === 'everyone') {
            return true;
        }

        return $this->passesAdminMiddleware($request);
    }

    private function passesAdminMiddleware(Request $request): bool
    {
        $router = app('router');
        $groups = $router->getMiddlewareGroups();
        $pipes = [];

        foreach ((array) config('ai-support.admin_middleware', ['web', 'auth']) as $name) {
            // Groups such as "web" already ran for this page; throttles would count a widget view as a hit.
            if (!is_string($name) || isset($groups[$name]) || str_starts_with($name, 'throttle')) {
                continue;
            }

            $resolved = MiddlewareNameResolver::resolve($name, $router->getMiddleware(), $groups);
            array_push($pipes, ...(array) $resolved);
        }

        if ($pipes === []) {
            return true;
        }

        try {
            // A middleware that rejects either throws (auth, role checks) or returns a response instead of passing on.
            return (new Pipeline(app()))
                ->send($request)
                ->through($pipes)
                ->then(fn (): bool => true) === true;
        } catch (Throwable) {
            return false;
        }
    }
}
