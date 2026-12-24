@if ($visible)
    @php
        $launcherShowLabel = (bool) ($showLabel ?? true);
        $launcherAriaLabel = trim((string) ($title ?? '')) !== '' ? (string) $title : 'Open support chat';
        $resolvedTemplate = \MaheshKerai\SupportAssistant\Services\WidgetTemplates::resolve($widgetTemplate ?? $template ?? null);
        $resolvedOnBrand = $onBrandColor ?? \MaheshKerai\SupportAssistant\Services\WidgetTemplates::contrastTextColor((string) ($color ?? '#2563eb'));
        $apiPrefix = trim((string) config('ai-support.api_prefix', 'api/ai-support'), '/');
    @endphp
    <div id="mk-ai-support" data-product="{{ $product }}" data-position="{{ $position ?? 'bottom-right' }}"
        data-launcher="{{ $launcherShowLabel ? 'icon-text' : 'icon' }}" data-template="{{ $resolvedTemplate }}"
        data-widget-token="{{ $widgetToken ?? '' }}"
        data-session-endpoint="{{ url('/' . $apiPrefix . '/widget/session') }}"
        data-endpoint="{{ url('/' . $apiPrefix . '/widget/chat') }}"
        data-feedback-endpoint="{{ ($feedbackEnabled ?? false) ? url('/' . $apiPrefix . '/widget/feedback') : '' }}"
        data-tenant-claim="{{ $tenantClaim ?? '' }}"
        @if (!empty($setupGuide))
        data-setup-guide="{{ json_encode($setupGuide, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
        data-setup-endpoint="{{ $setupEndpoint ?? '' }}"
        data-setup-claim="{{ $setupClaim ?? '' }}"
        @endif
        data-recaptcha-enabled="{{ !empty($recaptchaEnabled) ? '1' : '0' }}"
        data-recaptcha-version="{{ ($recaptchaVersion ?? 'v3') === 'v2' ? 'v2' : 'v3' }}"
        data-recaptcha-site-key="{{ $recaptchaSiteKey ?? '' }}"
        style="--mk-ai-color:{{ $color }};--mk-on-brand:{{ $resolvedOnBrand }}" {{ $attributes }}>
        <style>
            @include('ai-support::partials.widget-theme-tokens', ['scope' => '#mk-ai-support'])

            #mk-ai-support {
                --mk-pos-bottom: 22px;
                --mk-pos-inline: 22px;
                --mk-panel-max-h: calc(100dvh - 100px);
                --mk-panel-max-w: calc(100vw - 44px);
                position: fixed;
                right: calc(var(--mk-pos-inline) + env(safe-area-inset-right, 0px));
                bottom: calc(var(--mk-pos-bottom) + env(safe-area-inset-bottom, 0px));
                left: auto;
                z-index: 99999;
                font: 14px system-ui, -apple-system, sans-serif;
                color: var(--mk-text);
                display: flex;
                flex-direction: column;
                align-items: flex-end
            }

            #mk-ai-support[data-pos-ready="1"]:not([data-manual-position="1"]) {
                transition: bottom .2s ease, left .2s ease, right .2s ease
            }

            #mk-ai-support[data-manual-position="1"] {
                transition: none
            }

            #mk-ai-support[data-manual-position="1"][data-h-side="left"] {
                left: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-left, 0px)), var(--mk-pos-x, 22px), calc(100vw - var(--mk-toggle-w, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-right, 0px)));
                right: auto;
                align-items: flex-start
            }

            #mk-ai-support[data-manual-position="1"][data-h-side="right"] {
                right: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-right, 0px)), var(--mk-pos-x, 22px), calc(100vw - var(--mk-toggle-w, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-left, 0px)));
                left: auto;
                align-items: flex-end
            }

            #mk-ai-support[data-manual-position="1"][data-v-side="bottom"] {
                bottom: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-bottom, 0px)), var(--mk-pos-y, 22px), calc(100vh - var(--mk-toggle-h, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-top, 0px)));
                bottom: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-bottom, 0px)), var(--mk-pos-y, 22px), calc(100dvh - var(--mk-toggle-h, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-top, 0px)));
                top: auto;
                flex-direction: column
            }

            #mk-ai-support[data-manual-position="1"][data-v-side="top"] {
                top: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-top, 0px)), var(--mk-pos-y, 22px), calc(100vh - var(--mk-toggle-h, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-bottom, 0px)));
                top: clamp(calc(var(--mk-drag-pad, 12px) + env(safe-area-inset-top, 0px)), var(--mk-pos-y, 22px), calc(100dvh - var(--mk-toggle-h, 52px) - var(--mk-drag-pad, 12px) - env(safe-area-inset-bottom, 0px)));
                bottom: auto;
                flex-direction: column-reverse
            }

            #mk-ai-support[data-manual-position="1"][data-v-side="top"] .mk-panel {
                margin-top: 10px;
                margin-bottom: 0
            }

            #mk-ai-support[data-manual-position="1"][data-panel-fit="viewport"] .mk-panel {
                position: fixed;
                left: 14px;
                right: 14px;
                width: auto;
                max-width: none;
                margin: 0
            }

            #mk-ai-support[data-manual-position="1"][data-panel-fit="viewport"][data-v-side="bottom"] .mk-panel {
                bottom: var(--mk-panel-anchor-offset, 74px);
                top: auto
            }

            #mk-ai-support[data-manual-position="1"][data-panel-fit="viewport"][data-v-side="top"] .mk-panel {
                top: var(--mk-panel-anchor-offset, 74px);
                bottom: auto
            }

            #mk-ai-support[data-dragging="1"] {
                transition: none !important;
                will-change: transform;
                z-index: 2147483000
            }

            #mk-ai-support[data-position="bottom-left"]:not([data-resolved-side="right"]):not([data-manual-position="1"]),
            #mk-ai-support[data-resolved-side="left"]:not([data-manual-position="1"]) {
                right: auto;
                left: calc(var(--mk-pos-inline) + env(safe-area-inset-left, 0px));
                align-items: flex-start
            }

            #mk-ai-support .mk-toggle {
                position: relative;
                background: var(--mk-ai-color);
                color: var(--mk-on-brand, #fff);
                border: 1px solid var(--mk-toggle-ring);
                border-radius: 28px;
                min-inline-size: 44px;
                min-block-size: 44px;
                padding: 10px 18px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                cursor: pointer;
                box-shadow: var(--mk-toggle-shadow);
                font: inherit;
                font-weight: 600;
                touch-action: none;
                -webkit-user-select: none;
                user-select: none;
                -webkit-touch-callout: none;
                -webkit-tap-highlight-color: transparent;
                transition: transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease
            }

            #mk-ai-support .mk-toggle::after {
                content: "";
                position: absolute;
                inset: -5px;
                border-radius: inherit;
                border: 2px solid var(--mk-ai-color);
                opacity: 0;
                transform: scale(.88);
                pointer-events: none;
                transition: opacity .2s ease, transform .2s cubic-bezier(.22, 1, .36, 1), box-shadow .2s ease
            }

            @media (hover: hover) {
                #mk-ai-support:not([data-dragging="1"]):not([data-hold-pending="1"]) .mk-toggle:hover {
                    transform: scale(1.03);
                    box-shadow: 0 10px 24px rgba(0, 0, 0, .2), 0 3px 8px rgba(0, 0, 0, .12)
                }
            }

            #mk-ai-support[data-hold-pending="1"] .mk-toggle {
                transform: scale(.94);
                transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .2s ease
            }

            #mk-ai-support[data-hold-pending="1"] .mk-toggle::after {
                opacity: .8;
                transform: scale(1);
                transition: opacity .35s ease, transform .35s cubic-bezier(.2, .8, .2, 1)
            }

            #mk-ai-support[data-dragging="1"] .mk-toggle {
                cursor: grabbing;
                transform: scale(1.08);
                box-shadow: 0 16px 34px rgba(0, 0, 0, .28), 0 6px 14px rgba(0, 0, 0, .16);
                transition: transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease
            }

            #mk-ai-support[data-dragging="1"] .mk-toggle::after {
                opacity: .95;
                transform: scale(1.06);
                box-shadow: 0 0 0 4px rgba(37, 99, 235, .18);
                box-shadow: 0 0 0 4px color-mix(in srgb, var(--mk-ai-color) 24%, transparent)
            }

            #mk-ai-support[data-drag-settling="1"] .mk-toggle {
                transition: transform .24s cubic-bezier(.22, 1, .36, 1), box-shadow .24s ease
            }

            #mk-ai-support .mk-toggle-label {
                pointer-events: none
            }

            #mk-ai-support .mk-toggle-icon {
                width: 22px;
                height: 22px;
                flex: none;
                display: block;
                pointer-events: none
            }

            #mk-ai-support[data-launcher="icon"] .mk-toggle {
                inline-size: 52px;
                block-size: 52px;
                min-inline-size: 52px;
                min-block-size: 52px;
                padding: 0;
                border-radius: 50%
            }

            #mk-ai-support[data-launcher="icon"] .mk-toggle-icon {
                width: 26px;
                height: 26px
            }

            #mk-ai-support .mk-panel {
                box-sizing: border-box;
                color-scheme: var(--mk-scheme);
                width: var(--mk-panel-w, 360px);
                height: var(--mk-panel-h, 480px);
                max-width: var(--mk-panel-max-w);
                max-height: var(--mk-panel-max-h);
                background: var(--mk-panel-bg);
                color: var(--mk-text);
                border: 1px solid var(--mk-panel-border);
                border-radius: var(--mk-panel-radius, 14px);
                box-shadow: var(--mk-shadow);
                display: none;
                flex-direction: column;
                overflow: hidden;
                margin-bottom: 10px;
                transition: width .18s ease, height .18s ease
            }

            #mk-ai-support.open .mk-panel {
                display: flex
            }

            #mk-ai-support.expanded .mk-panel {
                width: min(760px, var(--mk-panel-max-w));
                height: min(82dvh, var(--mk-panel-max-h))
            }

            #mk-ai-support .mk-head {
                box-sizing: border-box;
                background: var(--mk-head-bg);
                color: var(--mk-head-text);
                border-bottom: var(--mk-head-border-w, 1px) solid var(--mk-head-border);
                box-shadow: var(--mk-head-top-accent);
                padding: var(--mk-head-pad, 10px 12px 10px 14px);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px
            }

            #mk-ai-support .mk-head-brand {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                min-width: 0
            }

            #mk-ai-support .mk-head-brand strong {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap
            }

            #mk-ai-support .mk-head-icon-wrap {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex: none;
                padding: var(--mk-head-icon-pad, 0);
                border-radius: var(--mk-head-icon-radius, 0);
                background: var(--mk-head-icon-bg, transparent);
                color: var(--mk-head-icon-color, currentColor)
            }

            #mk-ai-support .mk-head-icon {
                width: 20px;
                height: 20px;
                flex: none;
                display: block;
                pointer-events: none
            }

            #mk-ai-support .mk-head-actions {
                display: flex;
                align-items: center;
                gap: 4px;
                flex-shrink: 0
            }

            #mk-ai-support .mk-head-btn {
                background: transparent;
                color: var(--mk-head-text);
                border: 0;
                border-radius: 8px;
                min-inline-size: 32px;
                min-block-size: 32px;
                padding: 4px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                opacity: .88
            }

            #mk-ai-support .mk-head-btn:hover {
                background: var(--mk-head-btn-hover);
                opacity: 1
            }

            #mk-ai-support .mk-head-btn:focus-visible {
                outline: 2px solid currentColor;
                outline-offset: 2px
            }

            #mk-ai-support :where(.mk-head-btn svg) {
                width: 17px;
                height: 17px;
                display: block
            }

            #mk-ai-support:not(.expanded) .mk-icon-shrink,
            #mk-ai-support.expanded .mk-icon-expand {
                display: none
            }

            #mk-ai-support .mk-messages {
                box-sizing: border-box;
                padding: var(--mk-messages-pad, 12px);
                overflow: auto;
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                gap: var(--mk-messages-gap, 8px);
                scroll-padding-bottom: 12px;
                background: var(--mk-canvas-bg)
            }

            #mk-ai-support .mk-msg {
                box-sizing: border-box;
                width: fit-content;
                max-width: var(--mk-msg-max-w, 85%);
                min-width: 0;
                margin: 0;
                padding: var(--mk-msg-pad, 9px 13px);
                border-radius: var(--mk-msg-radius, 12px);
                border: 1px solid var(--mk-msg-border, transparent);
                box-shadow: var(--mk-msg-shadow, none);
                overflow-wrap: break-word;
                line-height: 1.55;
                background: var(--mk-msg-bg);
                color: var(--mk-msg-text)
            }

            #mk-ai-support .mk-msg.assistant {
                align-self: flex-start;
                border-inline-start: var(--mk-assistant-accent-w, 1px) solid var(--mk-msg-accent-color, var(--mk-msg-border, transparent));
                border-end-start-radius: var(--mk-assistant-tail-radius, var(--mk-msg-radius, 12px))
            }

            #mk-ai-support .mk-msg.user {
                align-self: flex-end;
                background: var(--mk-user-bg);
                color: var(--mk-user-text);
                border-color: var(--mk-user-border, transparent);
                box-shadow: var(--mk-user-shadow, none);
                border-end-end-radius: var(--mk-user-tail-radius, var(--mk-msg-radius, 12px));
                text-align: start;
                white-space: pre-wrap
            }

            #mk-ai-support .mk-msg a,
            #mk-ai-support .mk-inline-code {
                overflow-wrap: anywhere
            }

            #mk-ai-support .mk-msg.mk-loading {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-block-size: 38px;
                padding: var(--mk-loading-pad, 10px 14px)
            }

            #mk-ai-support .mk-dots {
                display: inline-flex;
                align-items: center;
                gap: 5px
            }

            #mk-ai-support .mk-dots span {
                display: block;
                inline-size: 7px;
                block-size: 7px;
                border-radius: 50%;
                background: var(--mk-dot-color);
                opacity: .42
            }

            @media (prefers-reduced-motion: no-preference) {
                #mk-ai-support .mk-dots span {
                    animation: mk-dot-wave 1.15s cubic-bezier(.4, 0, .2, 1) infinite
                }

                #mk-ai-support .mk-dots span:nth-child(2) {
                    animation-delay: .16s
                }

                #mk-ai-support .mk-dots span:nth-child(3) {
                    animation-delay: .32s
                }

                #mk-ai-support .mk-msg:not(:first-child) {
                    animation: mk-msg-in .18s cubic-bezier(.2, .8, .2, 1) both
                }
            }

            @media (prefers-reduced-motion: reduce) {
                #mk-ai-support .mk-dots span {
                    animation: mk-dot-pulse 2.4s ease-in-out infinite
                }

                #mk-ai-support .mk-dots span:nth-child(2) {
                    animation-delay: .4s
                }

                #mk-ai-support .mk-dots span:nth-child(3) {
                    animation-delay: .8s
                }
            }

            @keyframes mk-dot-wave {
                0%,
                60%,
                100% {
                    opacity: .35;
                    transform: translateY(0) scale(.9)
                }

                30% {
                    opacity: 1;
                    transform: translateY(-4px) scale(1.12)
                }
            }

            @keyframes mk-dot-pulse {
                0%,
                100% {
                    opacity: .35
                }

                50% {
                    opacity: .95
                }
            }

            @keyframes mk-msg-in {
                from {
                    opacity: 0;
                    transform: translateY(6px)
                }

                to {
                    opacity: 1;
                    transform: none
                }
            }

            #mk-ai-support .mk-msg.assistant p {
                margin: 0 0 8px
            }

            #mk-ai-support .mk-msg.assistant p:last-child {
                margin-bottom: 0
            }

            #mk-ai-support .mk-heading {
                font-weight: 700;
                margin: 10px 0 6px
            }

            #mk-ai-support .mk-heading:first-child {
                margin-top: 0
            }

            #mk-ai-support .mk-msg.assistant ul,
            #mk-ai-support .mk-msg.assistant ol {
                margin: 4px 0 8px;
                padding-inline-start: 20px
            }

            #mk-ai-support .mk-msg.assistant li {
                margin: 3px 0
            }

            #mk-ai-support .mk-inline-code {
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-size: .88em;
                background: var(--mk-inline-code-bg);
                color: var(--mk-inline-code-text);
                padding: 1px 5px;
                border-radius: 4px
            }

            #mk-ai-support .mk-code-block {
                margin: 8px 0;
                max-width: 100%;
                border-radius: 8px;
                overflow: hidden;
                background: var(--mk-code-bg);
                color: #e2e8f0;
                border: 1px solid var(--mk-code-border);
                color-scheme: only dark
            }

            #mk-ai-support .mk-code-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 6px 10px;
                background: var(--mk-code-head);
                color: #cbd5e1;
                font-size: 12px
            }

            #mk-ai-support .mk-code-lang {
                text-transform: lowercase;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-weight: 600
            }

            #mk-ai-support .mk-copy {
                position: relative;
                display: inline-flex;
                align-items: center
            }

            #mk-ai-support .mk-copy-btn {
                display: inline-grid;
                place-items: center;
                min-inline-size: 28px;
                min-block-size: 28px;
                padding: 3px 9px;
                border: 1px solid #475569;
                border-radius: 6px;
                background: var(--mk-code-bg);
                color: #e2e8f0;
                font: inherit;
                font-size: 12px;
                font-weight: 500;
                cursor: pointer;
                transition: background-color .15s ease, border-color .15s ease
            }

            #mk-ai-support .mk-copy-btn:hover {
                background: #334155;
                border-color: #64748b
            }

            #mk-ai-support .mk-copy-btn:focus-visible {
                outline: 2px solid #93c5fd;
                outline-offset: 2px
            }

            #mk-ai-support :where(.mk-copy-btn svg) {
                width: 14px;
                height: 14px;
                display: block;
                flex: none
            }

            #mk-ai-support .mk-copy-state {
                grid-area: 1 / 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
                white-space: nowrap;
                transition: opacity .15s ease, transform .15s ease
            }

            #mk-ai-support .mk-copy-done,
            #mk-ai-support .mk-copy-err {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-done {
                color: #86efac
            }

            #mk-ai-support .mk-copy-err {
                color: #fca5a5
            }

            #mk-ai-support .mk-copy-btn[data-copied] {
                border-color: #22c55e;
                background: rgba(34, 197, 94, .12)
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-copy-idle {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-copy-done {
                opacity: 1;
                transform: none
            }

            #mk-ai-support .mk-copy-btn[data-failed] {
                border-color: #ef4444;
                background: rgba(239, 68, 68, .12)
            }

            #mk-ai-support .mk-copy-btn[data-failed] .mk-copy-idle {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-btn[data-failed] .mk-copy-err {
                opacity: 1;
                transform: none
            }

            #mk-ai-support .mk-sr-only:where(:not(:focus-within, :active)) {
                position: absolute !important;
                clip-path: inset(50%) !important;
                overflow: hidden !important;
                width: 1px !important;
                height: 1px !important;
                margin: -1px !important;
                padding: 0 !important;
                border: 0 !important;
                white-space: nowrap !important
            }

            #mk-ai-support .mk-code-block pre {
                margin: 0;
                padding: 10px 12px;
                overflow-x: auto;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-size: 12.5px;
                line-height: 1.45;
                white-space: pre;
                color: #e2e8f0;
                background: transparent
            }

            #mk-ai-support .mk-code-block code {
                color: inherit;
                background: transparent;
                padding: 0;
                font-size: inherit;
                font-family: inherit
            }

            #mk-ai-support .mk-code-block pre:focus-visible {
                outline: 2px solid #93c5fd;
                outline-offset: -2px
            }

            #mk-ai-support .mk-msg a.mk-link-btn {
                box-sizing: border-box;
                border-radius: var(--mk-link-radius, 8px);
                border: 1px solid var(--mk-link-border);
                background: var(--mk-link-bg);
                color: var(--mk-link);
                font-weight: 600;
                text-decoration: none;
                overflow-wrap: anywhere;
                transition: background-color .15s ease, border-color .15s ease, color .15s ease
            }

            #mk-ai-support .mk-msg a.mk-link-btn:hover {
                background: var(--mk-link-hover-bg);
                border-color: var(--mk-link-hover-border)
            }

            #mk-ai-support .mk-msg a.mk-link-btn:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px
            }

            #mk-ai-support .mk-msg a.mk-link-inline {
                display: inline;
                padding: 0 6px;
                margin-inline: 2px;
                font-size: .9em;
                line-height: 1.35;
                box-decoration-break: clone;
                -webkit-box-decoration-break: clone
            }

            #mk-ai-support .mk-msg a.mk-link-inline .mk-link-icon {
                display: inline-block;
                width: 11px;
                height: 11px;
                vertical-align: -0.1em;
                margin-inline-start: 3px;
                opacity: .8
            }

            #mk-ai-support .mk-msg a.mk-link-standalone {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                max-width: 100%;
                min-width: 0;
                padding: 5px 10px;
                font-size: 12px;
                line-height: 1.35;
                text-align: start
            }

            #mk-ai-support .mk-msg a.mk-link-standalone .mk-link-icon {
                width: 12px;
                height: 12px;
                display: block;
                flex: none;
                opacity: .8
            }

            #mk-ai-support .mk-sources {
                font-size: 12px;
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 10px;
                padding-top: 8px;
                border-top: 1px solid var(--mk-sources-border)
            }

            #mk-ai-support .mk-sources a {
                margin: 0
            }

            #mk-ai-support .mk-feedback {
                display: flex;
                align-items: center;
                gap: 4px;
                margin-top: 8px
            }

            #mk-ai-support .mk-feedback-btn {
                box-sizing: border-box;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                inline-size: 30px;
                block-size: 30px;
                padding: 0;
                border: 1px solid transparent;
                border-radius: 8px;
                background: transparent;
                color: inherit;
                opacity: .65;
                cursor: pointer
            }

            #mk-ai-support .mk-feedback-btn:hover {
                border-color: var(--mk-link-border);
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn[aria-pressed="true"] {
                background: var(--mk-link-bg);
                border-color: var(--mk-link-border);
                color: var(--mk-link);
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn[aria-pressed="true"] svg {
                fill: currentColor;
                fill-opacity: .22
            }

            #mk-ai-support .mk-feedback-btn:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px;
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn svg {
                width: 16px;
                height: 16px;
                display: block;
                pointer-events: none
            }

            @media(pointer:coarse) {
                #mk-ai-support .mk-feedback-btn {
                    inline-size: 44px;
                    block-size: 44px
                }
            }

            @media(forced-colors:active) {
                #mk-ai-support .mk-feedback-btn[aria-pressed="true"] {
                    border: 2px solid Highlight
                }
            }

            #mk-ai-support form {
                box-sizing: border-box;
                display: flex;
                gap: var(--mk-footer-gap, 6px);
                padding: var(--mk-footer-pad, 10px);
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg)
            }

            #mk-ai-support input {
                box-sizing: border-box;
                min-width: 0;
                flex: 1;
                padding: var(--mk-input-pad, 10px);
                border: 1px solid var(--mk-input-border);
                border-radius: var(--mk-input-radius, 8px);
                font: inherit;
                background: var(--mk-input-bg);
                color: var(--mk-input-text)
            }

            #mk-ai-support input::placeholder {
                color: var(--mk-text-muted);
                opacity: 1
            }

            #mk-ai-support form button {
                box-sizing: border-box;
                background: var(--mk-ai-color);
                color: var(--mk-on-brand, #fff);
                border: 0;
                border-radius: var(--mk-send-radius, 8px);
                min-inline-size: 44px;
                min-block-size: 40px;
                padding: var(--mk-send-pad, 0 14px);
                cursor: pointer;
                font: inherit;
                font-weight: 600
            }

            #mk-ai-support button:disabled {
                opacity: .5;
                cursor: wait
            }

            #mk-ai-support .mk-notice {
                box-sizing: border-box;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 8px 12px;
                font-size: 12.5px;
                line-height: 1.4;
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-assistant-bg);
                color: var(--mk-text)
            }

            #mk-ai-support .mk-notice[hidden],
            #mk-ai-support .mk-captcha-wrap[hidden] {
                display: none
            }

            #mk-ai-support .mk-notice[data-kind="error"] {
                color: #b91c1c;
                background: #fef2f2
            }

            #mk-ai-support .mk-notice[data-kind="warn"] {
                color: #92400e;
                background: #fffbeb
            }

            @media(prefers-color-scheme:dark) {
                #mk-ai-support:not([data-theme="light"]) .mk-notice[data-kind="error"] {
                    color: #fca5a5;
                    background: #2b1418
                }

                #mk-ai-support:not([data-theme="light"]) .mk-notice[data-kind="warn"] {
                    color: #fcd34d;
                    background: #292010
                }
            }

            #mk-ai-support[data-theme="dark"] .mk-notice[data-kind="error"] {
                color: #fca5a5;
                background: #2b1418
            }

            #mk-ai-support[data-theme="dark"] .mk-notice[data-kind="warn"] {
                color: #fcd34d;
                background: #292010
            }

            #mk-ai-support .mk-captcha-wrap {
                box-sizing: border-box;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 8px 10px 4px;
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg);
                min-height: 82px;
                overflow-x: auto
            }

            #mk-ai-support .mk-toggle:focus-visible,
            #mk-ai-support input:focus-visible,
            #mk-ai-support form button:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px
            }

            @media(forced-colors:active) {
                #mk-ai-support .mk-toggle {
                    background: ButtonFace;
                    color: ButtonText;
                    border: 2px solid ButtonText;
                    box-shadow: none
                }

                #mk-ai-support[data-dragging="1"] .mk-toggle::after,
                #mk-ai-support[data-hold-pending="1"] .mk-toggle::after {
                    border-color: Highlight;
                    box-shadow: none
                }

                #mk-ai-support .mk-head {
                    border-bottom: 1px solid CanvasText
                }

                #mk-ai-support .mk-head-btn {
                    border: 1px solid ButtonText
                }

                #mk-ai-support .mk-msg,
                #mk-ai-support .mk-msg.assistant,
                #mk-ai-support .mk-msg.user {
                    border: 1px solid CanvasText
                }

                #mk-ai-support .mk-dots span {
                    forced-color-adjust: none;
                    background: CanvasText
                }

                #mk-ai-support .mk-msg a.mk-link-btn {
                    border: 1px solid LinkText;
                    color: LinkText;
                    background: Canvas
                }
            }

            @media(prefers-reduced-motion:reduce) {

                #mk-ai-support,
                #mk-ai-support .mk-panel,
                #mk-ai-support .mk-toggle,
                #mk-ai-support .mk-toggle::after,
                #mk-ai-support .mk-copy-btn,
                #mk-ai-support .mk-copy-state,
                #mk-ai-support .mk-msg a.mk-link-btn {
                    transition: none;
                    transform: none
                }
            }

            @media(max-width:480px) {
                #mk-ai-support {
                    --mk-pos-bottom: 10px;
                    --mk-pos-inline: 10px;
                    --mk-panel-max-w: calc(100vw - 20px)
                }

                #mk-ai-support .mk-panel,
                #mk-ai-support.expanded .mk-panel {
                    width: calc(100vw - 20px);
                    height: min(75dvh, var(--mk-panel-max-h))
                }

                #mk-ai-support[data-manual-position="1"][data-panel-fit="viewport"] .mk-panel,
                #mk-ai-support[data-manual-position="1"][data-panel-fit="viewport"].expanded .mk-panel {
                    left: 10px;
                    right: 10px;
                    width: auto;
                    max-width: none
                }

                #mk-ai-support input {
                    font-size: 16px
                }
            }
            @if (!empty($setupGuide))
            /* Setup guide: replaces the chat while required settings are missing */
            #mk-ai-support .mk-setup {
                --mk-ok: #15803d;
                --mk-ok-bg: #dcfce7;
                --mk-todo: #92400e;
                --mk-todo-bg: #fef3c7;
                box-sizing: border-box;
                flex: 1;
                min-height: 0;
                display: flex;
                flex-direction: column;
                background: var(--mk-canvas-bg);
                color: var(--mk-text)
            }

            @supports (color: light-dark(white, black)) {
                #mk-ai-support .mk-setup {
                    --mk-ok: light-dark(#15803d, #86efac);
                    --mk-ok-bg: light-dark(#dcfce7, #0f2a1c);
                    --mk-todo: light-dark(#92400e, #fcd34d);
                    --mk-todo-bg: light-dark(#fef3c7, #292010)
                }
            }

            #mk-ai-support .mk-setup[hidden] {
                display: none
            }

            #mk-ai-support.mk-setup-active .mk-messages,
            #mk-ai-support.mk-setup-active .mk-notice,
            #mk-ai-support.mk-setup-active .mk-captcha-wrap,
            #mk-ai-support.mk-setup-active form {
                display: none
            }

            #mk-ai-support .mk-setup-scroll {
                box-sizing: border-box;
                flex: 1;
                min-height: 0;
                overflow: auto;
                padding: var(--mk-messages-pad, 12px);
                display: flex;
                flex-direction: column;
                gap: 12px
            }

            #mk-ai-support .mk-setup-title {
                margin: 0;
                font-size: 15px;
                line-height: 1.3;
                font-weight: 700
            }

            #mk-ai-support .mk-setup-title:focus {
                outline: none
            }

            #mk-ai-support .mk-setup-intro {
                margin: 0;
                font-size: 13px;
                line-height: 1.45;
                color: var(--mk-text-muted)
            }

            #mk-ai-support .mk-setup-progress {
                display: flex;
                align-items: center;
                gap: 10px
            }

            #mk-ai-support .mk-setup-bar {
                flex: 1;
                block-size: 6px;
                border-radius: 99px;
                background: var(--mk-msg-bg);
                box-shadow: inset 0 0 0 1px var(--mk-panel-border);
                overflow: hidden
            }

            #mk-ai-support .mk-setup-bar span {
                display: block;
                block-size: 100%;
                inline-size: 0;
                border-radius: inherit;
                background: var(--mk-ai-color);
                transition: inline-size .25s ease
            }

            #mk-ai-support .mk-setup-count {
                font-size: 12px;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
                color: var(--mk-text-muted)
            }

            #mk-ai-support .mk-setup-steps {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: var(--mk-messages-gap, 8px)
            }

            #mk-ai-support .mk-step {
                box-sizing: border-box;
                display: flex;
                gap: 10px;
                padding: var(--mk-msg-pad, 10px 12px);
                border-radius: var(--mk-msg-radius, 12px);
                border: 1px solid var(--mk-panel-border);
                background: var(--mk-msg-bg);
                color: var(--mk-msg-text)
            }

            #mk-ai-support .mk-step[data-current="true"] {
                border-color: var(--mk-ai-color);
                box-shadow: 0 0 0 1px var(--mk-ai-color)
            }

            #mk-ai-support .mk-step-icon {
                flex: none;
                display: grid;
                place-items: center;
                inline-size: 24px;
                block-size: 24px;
                border-radius: 50%;
                font-size: 12px;
                font-weight: 700;
                background: var(--mk-todo-bg);
                color: var(--mk-todo)
            }

            #mk-ai-support .mk-step[data-status="complete"] .mk-step-icon {
                background: var(--mk-ok-bg);
                color: var(--mk-ok)
            }

            #mk-ai-support .mk-step-icon svg {
                inline-size: 14px;
                block-size: 14px;
                display: block
            }

            #mk-ai-support .mk-step-body {
                flex: 1;
                min-width: 0;
                display: flex;
                flex-direction: column;
                gap: 4px
            }

            #mk-ai-support .mk-step-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 4px 8px
            }

            #mk-ai-support .mk-step-title {
                font-size: 13.5px;
                line-height: 1.35
            }

            #mk-ai-support .mk-step-badge {
                font-size: 11px;
                font-weight: 700;
                line-height: 1.4;
                padding: 1px 8px;
                border-radius: 99px;
                background: var(--mk-todo-bg);
                color: var(--mk-todo)
            }

            #mk-ai-support .mk-step[data-status="complete"] .mk-step-badge {
                background: var(--mk-ok-bg);
                color: var(--mk-ok)
            }

            #mk-ai-support .mk-step-detail {
                margin: 0;
                font-size: 12.5px;
                line-height: 1.45;
                overflow-wrap: anywhere
            }

            #mk-ai-support .mk-step-action {
                align-self: flex-start;
                display: inline-flex;
                align-items: center;
                min-block-size: 32px;
                box-sizing: border-box;
                margin-top: 2px;
                padding: 4px 12px;
                border-radius: var(--mk-link-radius, 8px);
                border: 1px solid var(--mk-link-border);
                background: var(--mk-link-bg);
                color: var(--mk-link);
                font-size: 12.5px;
                font-weight: 600;
                text-decoration: none
            }

            #mk-ai-support .mk-step-action:hover {
                background: var(--mk-link-hover-bg, var(--mk-link-bg));
                border-color: var(--mk-link-hover-border, var(--mk-link-border))
            }

            #mk-ai-support .mk-step[data-current="true"] .mk-step-action {
                background: var(--mk-ai-color);
                border-color: transparent;
                color: var(--mk-on-brand, #fff)
            }

            #mk-ai-support .mk-step[data-current="true"] .mk-step-action:hover {
                filter: brightness(1.08)
            }

            #mk-ai-support .mk-step-action:focus-visible,
            #mk-ai-support .mk-setup-refresh:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px
            }

            #mk-ai-support .mk-setup-foot {
                box-sizing: border-box;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: var(--mk-footer-pad, 10px);
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg)
            }

            #mk-ai-support .mk-setup-status {
                min-width: 0;
                font-size: 12px;
                line-height: 1.35;
                color: var(--mk-text-muted)
            }

            #mk-ai-support .mk-setup-refresh {
                flex: none;
                min-inline-size: 44px;
                min-block-size: 36px;
                padding: 0 14px;
                border-radius: var(--mk-send-radius, 8px);
                border: 1px solid var(--mk-input-border);
                background: var(--mk-input-bg);
                color: var(--mk-input-text);
                font: inherit;
                font-weight: 600;
                cursor: pointer
            }

            @media(forced-colors:active) {
                #mk-ai-support .mk-step {
                    border: 1px solid CanvasText
                }

                #mk-ai-support .mk-step-action {
                    border: 1px solid LinkText;
                    color: LinkText
                }
            }

            @media(prefers-reduced-motion:reduce) {
                #mk-ai-support .mk-setup-bar span {
                    transition: none
                }
            }
            @endif
        </style>
        <svg aria-hidden="true" width="0" height="0"
            style="position:absolute;width:0;height:0;overflow:hidden">
            <symbol id="mk-ai-support-icon" viewBox="0 0 48 48">
                <path d="M8 21.5A16 16 0 0 1 40 21.5" fill="none" stroke="currentColor" stroke-width="3.6"
                    stroke-linecap="round" />
                <path fill="currentColor"
                    d="M10 18H11.2C11.8 18 12.2 18.4 12.2 19V29C12.2 29.6 11.8 30 11.2 30H10C6.2 30 4 27.6 4 24C4 20.4 6.2 18 10 18ZM38 18H36.8C36.2 18 35.8 18.4 35.8 19V29C35.8 29.6 36.2 30 36.8 30H38C41.8 30 44 27.6 44 24C44 20.4 41.8 18 38 18Z" />
                <path d="M40.2 29C40.2 36.6 36.8 40.5 31.5 40.5" fill="none" stroke="currentColor" stroke-width="3.2"
                    stroke-linecap="round" />
                <rect x="26" y="38" width="8.5" height="5" rx="2.5" fill="currentColor" />
                <path fill="currentColor" fill-rule="evenodd"
                    d="M20 13.5H28A5.8 5.8 0 0 1 33.8 19.3V24.5A5.8 5.8 0 0 1 28 30.3H26.8L24 34.1L21.2 30.3H20A5.8 5.8 0 0 1 14.2 24.5V19.3A5.8 5.8 0 0 1 20 13.5ZM17.35 21.9A1.65 1.65 0 1 0 20.65 21.9A1.65 1.65 0 1 0 17.35 21.9ZM22.35 21.9A1.65 1.65 0 1 0 25.65 21.9A1.65 1.65 0 1 0 22.35 21.9ZM27.35 21.9A1.65 1.65 0 1 0 30.65 21.9A1.65 1.65 0 1 0 27.35 21.9Z" />
            </symbol>
        </svg>
        <div class="mk-panel" role="dialog" aria-label="AI support chat">
            <div class="mk-head">
                <span class="mk-head-brand"><span class="mk-head-icon-wrap" aria-hidden="true"><svg class="mk-head-icon" aria-hidden="true">
                        <use href="#mk-ai-support-icon" />
                    </svg></span><strong>{{ $title }}</strong></span>
                <div class="mk-head-actions">
                    <button type="button" class="mk-head-btn mk-resize" aria-label="Increase chat size"
                        aria-pressed="false">
                        <svg class="mk-icon-expand" aria-hidden="true" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 3 21 3 21 9" />
                            <polyline points="9 21 3 21 3 15" />
                            <line x1="21" y1="3" x2="14" y2="10" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </svg>
                        <svg class="mk-icon-shrink" aria-hidden="true" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="4 14 10 14 10 20" />
                            <polyline points="20 10 14 10 14 4" />
                            <line x1="14" y1="10" x2="21" y2="3" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </svg>
                    </button>
                    <button type="button" class="mk-head-btn mk-close" aria-label="Close chat">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>
            </div>
            @if (!empty($setupGuide))
                <section class="mk-setup" aria-labelledby="mk-setup-title" hidden>
                    <div class="mk-setup-scroll">
                        <h2 class="mk-setup-title" id="mk-setup-title" tabindex="-1">Finish setting up AI Support</h2>
                        <p class="mk-setup-intro">Chat starts working as soon as the steps below are done.</p>
                        <div class="mk-setup-progress">
                            <div class="mk-setup-bar" role="progressbar" aria-label="Setup progress" aria-valuemin="0"
                                aria-valuemax="100" aria-valuenow="0"><span></span></div>
                            <span class="mk-setup-count"></span>
                        </div>
                        <ol class="mk-setup-steps"></ol>
                    </div>
                    <div class="mk-setup-foot">
                        <span class="mk-setup-status" role="status" aria-live="polite"></span>
                        <button type="button" class="mk-setup-refresh">Check again</button>
                    </div>
                </section>
            @endif
            <div class="mk-messages" aria-live="polite" aria-busy="false">
                <div class="mk-msg assistant">
                    <p>{{ $welcome }}</p>
                </div>
            </div>
            <div class="mk-notice" role="alert" aria-live="assertive" hidden>
                <span class="mk-notice-text"></span>
            </div>
            <div class="mk-captcha-wrap" hidden>
                <div class="mk-captcha-slot"></div>
            </div>
            <form><input maxlength="{{ (int) config('ai-support.chat.max_message_length', 2000) }}"
                    placeholder="Type your question..." aria-label="Type your question" required><button
                    type="submit">Send</button></form>
        </div><button type="button" class="mk-toggle" draggable="false"
            aria-expanded="false" aria-description="Press and hold to drag and reposition, or press Alt with arrow keys."@if (!$launcherShowLabel) aria-label="{{ $launcherAriaLabel }}" @endif>
            <svg class="mk-toggle-icon" aria-hidden="true">
                <use href="#mk-ai-support-icon" />
            </svg>
            @if ($launcherShowLabel)
                <span class="mk-toggle-label">{{ $title }}</span>
            @endif
        </button>
        <span class="mk-sr-only mk-pos-live" aria-live="polite"></span>
    </div>
    <script>
        (function() {
            const root = document.getElementById('mk-ai-support');
            if (!root || root.dataset.initialized) return;
            root.dataset.initialized = '1';
            const toggle = root.querySelector('.mk-toggle'),
                resize = root.querySelector('.mk-resize'),
                close = root.querySelector('.mk-close'),
                form = root.querySelector('form'),
                input = form.querySelector('input'),
                messages = root.querySelector('.mk-messages'),
                noticeEl = root.querySelector('.mk-notice'),
                noticeTextEl = root.querySelector('.mk-notice-text'),
                captchaWrap = root.querySelector('.mk-captcha-wrap'),
                captchaSlot = root.querySelector('.mk-captcha-slot');
            const initialWelcomeNode = messages.querySelector('.mk-msg.assistant');
            // The response a follow-up question may refer to. Held in memory only, for this open chat.
            let previousExchange = null;
            const ratings = new Map();
            let chatRun = 0;
            let activeRequest = null;
            let codeSeq = 0;
            let lastAnnouncement = '';
            const copyTimers = new WeakMap();

            const sessionEndpoint = (root.dataset.sessionEndpoint || '').trim();
            const chatEndpoint = (root.dataset.endpoint || '').trim();
            const widgetToken = (root.dataset.widgetToken || '').trim();
            const feedbackEndpoint = (root.dataset.feedbackEndpoint || '').trim();
            const tenantClaim = (root.dataset.tenantClaim || '').trim();
            const recaptchaEnabled = root.dataset.recaptchaEnabled === '1';
            const recaptchaVersion = root.dataset.recaptchaVersion === 'v2' ? 'v2' : 'v3';
            const recaptchaSiteKey = (root.dataset.recaptchaSiteKey || '').trim();

            // Setup guide: shown instead of the chat until the server reports every required setting is done.
            const setupEl = root.querySelector('.mk-setup');
            const setupSteps = setupEl ? setupEl.querySelector('.mk-setup-steps') : null;
            const setupTitle = setupEl ? setupEl.querySelector('.mk-setup-title') : null;
            const setupBar = setupEl ? setupEl.querySelector('.mk-setup-bar') : null;
            const setupCount = setupEl ? setupEl.querySelector('.mk-setup-count') : null;
            const setupStatusEl = setupEl ? setupEl.querySelector('.mk-setup-status') : null;
            const setupRefresh = setupEl ? setupEl.querySelector('.mk-setup-refresh') : null;
            const setupEndpoint = (root.dataset.setupEndpoint || '').trim();
            const setupClaim = (root.dataset.setupClaim || '').trim();
            const SETUP_POLL_MS = 8000;
            let setupMode = false;
            let setupTimer = null;
            let setupChecking = false;
            let setupNeedsReload = false;

            let sessionToken = '';
            let sessionExpiresAt = 0;
            let sessionPromise = null;
            let recaptchaScriptPromise = null;
            let recaptchaWidgetId = null;
            let noticeTimer = null;

            function resolveCredentialsMode(targetUrl) {
                try {
                    const parsed = new URL(targetUrl, window.location.href);
                    return parsed.origin === window.location.origin ? 'same-origin' : 'include';
                } catch {
                    return 'same-origin';
                }
            }

            function parseJsonSafe(rawText) {
                try {
                    return rawText ? JSON.parse(rawText) : null;
                } catch {
                    return null;
                }
            }

            function clearNotice() {
                if (noticeTimer) {
                    clearInterval(noticeTimer);
                    noticeTimer = null;
                }
                if (!noticeEl || !noticeTextEl) return;
                noticeEl.hidden = true;
                noticeEl.removeAttribute('data-kind');
                noticeTextEl.textContent = '';
            }

            function showNotice(message, kind = 'error', options = {}) {
                if (!noticeEl || !noticeTextEl) return;
                clearNotice();
                const baseMessage = String(message || 'Something went wrong. Please try again.');
                noticeEl.dataset.kind = kind;
                noticeEl.hidden = false;

                const retrySeconds = Number(options.retryAfter || 0);
                if (retrySeconds > 0 && Number.isFinite(retrySeconds)) {
                    let remaining = Math.ceil(retrySeconds);
                    const updateText = () => {
                        noticeTextEl.textContent = baseMessage + ' (' + remaining + 's)';
                    };
                    updateText();
                    noticeTimer = setInterval(() => {
                        remaining -= 1;
                        if (remaining <= 0) {
                            clearNotice();
                        } else {
                            updateText();
                        }
                    }, 1000);
                } else {
                    noticeTextEl.textContent = baseMessage;
                }
            }

            function buildRequestError(response, data, fallbackMessage) {
                const retryHeader = response ? Number(response.headers.get('Retry-After') || 0) : 0;
                const retryAfter = Number((data && data.retry_after) || retryHeader || 0);
                return {
                    status: response ? response.status : 0,
                    code: (data && data.code) || 'request_failed',
                    message: (data && data.message) || fallbackMessage || 'Request failed.',
                    retryAfter: Number.isFinite(retryAfter) ? retryAfter : 0,
                };
            }

            async function ensureWidgetSession(forceRefresh = false) {
                if (!sessionEndpoint) return '';
                if (!forceRefresh && sessionToken && Date.now() < (sessionExpiresAt - 60000)) {
                    return sessionToken;
                }
                if (sessionPromise && !forceRefresh) {
                    return sessionPromise;
                }

                sessionPromise = (async () => {
                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    };
                    if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;

                    const response = await fetch(sessionEndpoint, {
                        method: 'POST',
                        credentials: resolveCredentialsMode(sessionEndpoint),
                        headers,
                        body: JSON.stringify({
                            product: root.dataset.product || '',
                        }),
                    });
                    const rawText = await response.text();
                    const data = parseJsonSafe(rawText);
                    if (!response.ok || !data || !data.ok || !data.session_token) {
                        sessionToken = '';
                        sessionExpiresAt = 0;
                        throw buildRequestError(response, data, 'Unable to initialize secure chat session.');
                    }

                    sessionToken = String(data.session_token);
                    const ttlSeconds = Number(data.expires_in || 3600);
                    sessionExpiresAt = Date.now() + (Math.max(60, ttlSeconds) * 1000);
                    return sessionToken;
                })().finally(() => {
                    sessionPromise = null;
                });

                return sessionPromise;
            }

            function resolveRecaptchaTheme() {
                const explicit = root.getAttribute('data-theme');
                if (explicit === 'dark' || explicit === 'light') return explicit;
                if (typeof window.matchMedia === 'function' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    return 'dark';
                }
                return 'light';
            }

            function loadRecaptchaScript() {
                if (!recaptchaEnabled) return Promise.resolve(null);
                if (!recaptchaSiteKey) {
                    return Promise.reject({
                        status: 503,
                        code: 'recaptcha_not_configured',
                        message: 'Security verification is not configured. Please contact support.',
                        retryAfter: 0,
                    });
                }

                const hasExpectedApi = recaptchaVersion === 'v2'
                    ? Boolean(window.grecaptcha && typeof window.grecaptcha.render === 'function')
                    : Boolean(window.grecaptcha && typeof window.grecaptcha.execute === 'function');
                if (hasExpectedApi) {
                    return Promise.resolve(window.grecaptcha);
                }

                if (recaptchaScriptPromise) {
                    return recaptchaScriptPromise;
                }

                recaptchaScriptPromise = new Promise((resolve, reject) => {
                    let settled = false;
                    const finish = (err) => {
                        if (settled) return;
                        settled = true;
                        clearTimeout(timer);
                        if (err) {
                            recaptchaScriptPromise = null;
                            reject(err);
                            return;
                        }
                        if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
                            window.grecaptcha.ready(() => resolve(window.grecaptcha));
                        } else if (window.grecaptcha) {
                            resolve(window.grecaptcha);
                        } else {
                            recaptchaScriptPromise = null;
                            reject({
                                status: 503,
                                code: 'recaptcha_load_failed',
                                message: 'Google reCAPTCHA could not load. Please allow Google reCAPTCHA and try again.',
                                retryAfter: 0,
                            });
                        }
                    };

                    const timer = setTimeout(() => {
                        finish({
                            status: 503,
                            code: 'recaptcha_load_timeout',
                            message: 'Security verification timed out while loading. Please try again.',
                            retryAfter: 0,
                        });
                    }, 12000);

                    const renderParam = recaptchaVersion === 'v2'
                        ? 'explicit'
                        : encodeURIComponent(recaptchaSiteKey);
                    const script = document.createElement('script');
                    script.src = 'https://www.google.com/recaptcha/api.js?render=' + renderParam;
                    script.async = true;
                    script.defer = true;
                    script.dataset.mkRecaptcha = recaptchaVersion;
                    script.onload = () => finish(null);
                    script.onerror = () => finish({
                        status: 503,
                        code: 'recaptcha_load_failed',
                        message: 'Google reCAPTCHA could not load. Check your connection or script blockers.',
                        retryAfter: 0,
                    });
                    document.head.appendChild(script);
                });

                return recaptchaScriptPromise;
            }

            async function ensureV2CheckboxRendered() {
                if (!recaptchaEnabled || recaptchaVersion !== 'v2' || !captchaWrap || !captchaSlot) return;
                const grecaptcha = await loadRecaptchaScript();
                captchaWrap.hidden = false;
                if (recaptchaWidgetId === null && grecaptcha && typeof grecaptcha.render === 'function') {
                    recaptchaWidgetId = grecaptcha.render(captchaSlot, {
                        sitekey: recaptchaSiteKey,
                        theme: resolveRecaptchaTheme(),
                        callback: () => clearNotice(),
                        'expired-callback': () => {
                            showNotice('Verification expired. Please verify again before sending.', 'warn');
                        },
                    });
                }
            }

            async function acquireRecaptchaToken() {
                if (!recaptchaEnabled) return null;
                if (recaptchaVersion === 'v2') {
                    await ensureV2CheckboxRendered();
                    const token = (window.grecaptcha && typeof window.grecaptcha.getResponse === 'function' && recaptchaWidgetId !== null)
                        ? window.grecaptcha.getResponse(recaptchaWidgetId)
                        : '';
                    if (!token) {
                        throw {
                            status: 422,
                            code: 'recaptcha_required',
                            message: 'Please complete the "I\'m not a robot" verification before sending.',
                            retryAfter: 0,
                        };
                    }
                    return token;
                }

                const grecaptcha = await loadRecaptchaScript();
                if (!grecaptcha || typeof grecaptcha.execute !== 'function') {
                    throw {
                        status: 503,
                        code: 'recaptcha_load_failed',
                        message: 'Security verification is not ready yet. Please try again.',
                        retryAfter: 0,
                    };
                }

                return new Promise((resolve, reject) => {
                    grecaptcha.ready(() => {
                        Promise.resolve(grecaptcha.execute(recaptchaSiteKey, { action: 'ai_support_chat' }))
                            .then((token) => {
                                if (!token) {
                                    reject({
                                        status: 403,
                                        code: 'recaptcha_missing',
                                        message: 'Could not obtain security verification token. Please try again.',
                                        retryAfter: 0,
                                    });
                                } else {
                                    resolve(String(token));
                                }
                            })
                            .catch(() => {
                                reject({
                                    status: 503,
                                    code: 'recaptcha_failed',
                                    message: 'Security verification failed to run. Please try again.',
                                    retryAfter: 0,
                                });
                            });
                    });
                });
            }

            function resetRecaptchaV2() {
                if (recaptchaEnabled && recaptchaVersion === 'v2' && recaptchaWidgetId !== null && window.grecaptcha && typeof window.grecaptcha.reset === 'function') {
                    try {
                        window.grecaptcha.reset(recaptchaWidgetId);
                    } catch {}
                }
            }

            // Closing the chat empties it. Questions and answers stay stored on the server.
            function resetChat() {
                chatRun += 1;
                if (activeRequest) {
                    activeRequest.abort();
                    activeRequest = null;
                }
                previousExchange = null;
                ratings.clear();
                clearNotice();
                Array.from(messages.children).forEach((child) => {
                    if (child !== initialWelcomeNode) {
                        child.remove();
                    }
                });
                messages.setAttribute('aria-busy', 'false');
                input.value = '';
                setSending(false);
            }

            function setupSafeUrl(value) {
                try {
                    const parsed = new URL(String(value || ''), window.location.href);
                    return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed.href : '';
                } catch {
                    return '';
                }
            }

            function setupCheckIcon() {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '3');
                svg.setAttribute('stroke-linecap', 'round');
                svg.setAttribute('stroke-linejoin', 'round');
                svg.setAttribute('aria-hidden', 'true');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                path.setAttribute('points', '20 6 9 17 4 12');
                svg.appendChild(path);
                return svg;
            }

            function setupText(tag, className, text) {
                const node = document.createElement(tag);
                node.className = className;
                node.textContent = text;
                return node;
            }

            function renderSetup(data) {
                if (!setupEl || !setupSteps || !data || !Array.isArray(data.steps)) return;
                const steps = data.steps;
                const done = steps.filter((step) => step && step.status === 'complete').length;
                const percent = steps.length ? Math.round((done / steps.length) * 100) : 0;
                let currentMarked = false;

                setupSteps.replaceChildren(...steps.map((step, index) => {
                    const complete = step.status === 'complete';
                    const item = document.createElement('li');
                    item.className = 'mk-step';
                    item.dataset.status = complete ? 'complete' : 'pending';
                    // The first unfinished step is the one to do next.
                    if (!complete && !currentMarked) {
                        currentMarked = true;
                        item.dataset.current = 'true';
                    }

                    const icon = document.createElement('span');
                    icon.className = 'mk-step-icon';
                    icon.setAttribute('aria-hidden', 'true');
                    if (complete) {
                        icon.appendChild(setupCheckIcon());
                    } else {
                        icon.textContent = String(index + 1);
                    }

                    const head = document.createElement('div');
                    head.className = 'mk-step-head';
                    head.appendChild(setupText('strong', 'mk-step-title', String(step.title || '')));
                    head.appendChild(setupText('span', 'mk-step-badge', complete ? 'Done' : 'Required'));

                    const body = document.createElement('div');
                    body.className = 'mk-step-body';
                    body.appendChild(head);
                    body.appendChild(setupText('p', 'mk-step-detail', String(step.detail || '')));

                    const href = step.action ? setupSafeUrl(step.action.url) : '';
                    if (!complete && href) {
                        const link = setupText('a', 'mk-step-action', String(step.action.label || 'Open settings'));
                        link.href = href;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        body.appendChild(link);
                    }

                    item.appendChild(icon);
                    item.appendChild(body);
                    return item;
                }));

                if (setupCount) setupCount.textContent = done + ' of ' + steps.length + ' done';
                if (setupBar) {
                    setupBar.setAttribute('aria-valuenow', String(percent));
                    const fill = setupBar.querySelector('span');
                    if (fill) fill.style.inlineSize = percent + '%';
                }
            }

            function setSetupStatus(message) {
                if (setupStatusEl) setupStatusEl.textContent = message;
            }

            function scheduleSetupPoll() {
                if (setupTimer) {
                    clearTimeout(setupTimer);
                    setupTimer = null;
                }
                if (!setupMode) return;
                setupTimer = setTimeout(async () => {
                    setupTimer = null;
                    // Nobody is looking while the chat is closed or the tab is in the background.
                    if (root.classList.contains('open') && document.visibilityState === 'visible') {
                        await checkSetup(false);
                    }
                    scheduleSetupPoll();
                }, SETUP_POLL_MS);
            }

            function enterSetup(data) {
                setupMode = true;
                root.classList.add('mk-setup-active');
                if (setupEl) setupEl.hidden = false;
                renderSetup(data);
                setSetupStatus('');
                scheduleSetupPoll();
            }

            function leaveSetup() {
                setupMode = false;
                if (setupTimer) {
                    clearTimeout(setupTimer);
                    setupTimer = null;
                }
                root.classList.remove('mk-setup-active');
                if (setupEl) setupEl.hidden = true;
                if (root.classList.contains('open')) {
                    prepareChat();
                    showNotice('Setup is complete. You can start chatting now.', 'info');
                    setTimeout(() => {
                        if (noticeEl && noticeEl.dataset.kind === 'info') clearNotice();
                    }, 6000);
                }
            }

            async function checkSetup(manual) {
                if (!setupMode || setupChecking || !setupEndpoint || !setupClaim) return;
                setupChecking = true;
                if (setupRefresh) setupRefresh.disabled = true;
                if (manual) setSetupStatus('Checking...');

                try {
                    const response = await fetch(setupEndpoint, {
                        method: 'POST',
                        credentials: resolveCredentialsMode(setupEndpoint),
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-AI-Support-Setup': setupClaim,
                        },
                        body: JSON.stringify({ product: root.dataset.product || '' }),
                    });
                    const data = parseJsonSafe(await response.text());

                    if (response.status === 429) {
                        setSetupStatus('Too many checks. Trying again shortly.');
                        return;
                    }
                    if (!response.ok || !data || !data.ok) {
                        // The page was rendered with a claim that no longer works; polling again cannot fix that.
                        if (response.status === 403 && setupTimer) {
                            clearTimeout(setupTimer);
                            setupTimer = null;
                        }
                        setSetupStatus(response.status === 403
                            ? 'This guide can no longer refresh itself. Reload the page to check again.'
                            : 'Could not check the setup status. Trying again shortly.');
                        return;
                    }

                    renderSetup(data);
                    if (!data.ready) {
                        setSetupStatus('Checked just now.');
                        return;
                    }
                    if (root.dataset.product) {
                        leaveSetup();
                        return;
                    }
                    // The page rendered without knowing its product, so the chat needs a fresh page to learn it.
                    setupNeedsReload = true;
                    if (setupTimer) {
                        clearTimeout(setupTimer);
                        setupTimer = null;
                    }
                    setSetupStatus('Setup is complete. Reload the page to start chatting.');
                    if (setupRefresh) setupRefresh.textContent = 'Reload page';
                } catch {
                    setSetupStatus('Could not reach the server. Trying again shortly.');
                } finally {
                    setupChecking = false;
                    if (setupRefresh) setupRefresh.disabled = false;
                }
            }

            if (setupRefresh) {
                setupRefresh.addEventListener('click', () => {
                    if (setupNeedsReload) {
                        window.location.reload();
                        return;
                    }
                    checkSetup(true);
                });
            }
            // An administrator finishing a step in another tab comes back to this one.
            const recheckSetup = () => {
                if (setupMode && root.classList.contains('open') && document.visibilityState === 'visible') {
                    checkSetup(false);
                }
            };
            document.addEventListener('visibilitychange', recheckSetup);
            window.addEventListener('focus', recheckSetup);

            function prepareChat() {
                input.focus();
                ensureWidgetSession(false).catch(() => {});
                if (recaptchaEnabled) {
                    if (recaptchaVersion === 'v2') {
                        ensureV2CheckboxRendered().catch((err) => {
                            showNotice((err && err.message) || 'Verification could not load.', 'warn');
                        });
                    } else {
                        loadRecaptchaScript().catch(() => {});
                    }
                }
            }

            function setOpen(open) {
                if (!open && root.classList.contains('open')) {
                    resetChat();
                }
                root.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    updatePanelBounds();
                    if (setupMode) {
                        // No chat session or reCAPTCHA yet: the product may not even exist, and a failed
                        // session request would count as suspicious activity.
                        if (setupTitle) setupTitle.focus();
                        checkSetup(false);
                        return;
                    }
                    prepareChat();
                }
            }
            toggle.addEventListener('click', () => {
                if (suppressNextClick) {
                    clearTimeout(suppressClickTimer);
                    suppressClickTimer = 0;
                    suppressNextClick = false;
                    return;
                }
                setOpen(!root.classList.contains('open'));
            });
            close.addEventListener('click', () => setOpen(false));
            resize.addEventListener('click', () => {
                const expanded = root.classList.toggle('expanded');
                resize.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                resize.setAttribute('aria-label', expanded ? 'Decrease chat size' : 'Increase chat size');
                updatePanelBounds();
            });

            // --- Positioning: default automatic positioning + manual long-press-and-drag with persistence ---
            const LONG_PRESS_MS = 350;
            const CANCEL_MOVE_PX = 8;
            const COMMIT_MOVE_PX = 6;
            const productKey = (root.dataset.product || 'default').trim().toLowerCase().replace(/[^a-z0-9_-]/g, '_');
            const POS_STORAGE_KEY = 'mk_ai_support_pos_v1:' + productKey;
            const posLiveEl = root.querySelector('.mk-pos-live');

            let currentBottom = 22,
                currentEdge = 22,
                currentTopSafe = 16,
                repositionRaf = 0,
                repositionTimer = 0,
                isManualPosition = false,
                savedPos = null,
                liveAnnounceTimer = 0,
                holdTimer = 0,
                activePointerId = null,
                dragPhase = 'idle',
                startPointerX = 0,
                startPointerY = 0,
                startToggleRect = null,
                currentDeltaX = 0,
                currentDeltaY = 0,
                hasMovedDuringDrag = false,
                suppressNextClick = false,
                suppressClickTimer = 0,
                suppressContextMenu = false,
                suppressContextTimer = 0,
                settleTimer = 0,
                resizeRaf = 0;

            function announcePosition(message) {
                if (!posLiveEl) return;
                clearTimeout(liveAnnounceTimer);
                posLiveEl.textContent = '';
                requestAnimationFrame(() => {
                    posLiveEl.textContent = message;
                });
                liveAnnounceTimer = setTimeout(() => {
                    posLiveEl.textContent = '';
                }, 1200);
            }

            function getViewportSize() {
                const vw = document.documentElement.clientWidth || window.innerWidth || 1280;
                const vh = window.innerHeight || document.documentElement.clientHeight || 800;
                return { vw, vh };
            }

            function getDragPadding(vw) {
                return vw <= 480 ? 10 : 12;
            }

            function measureToggleSize() {
                const tr = toggle.getBoundingClientRect();
                const tw = Math.max(44, Math.ceil(tr.width) || (root.dataset.launcher === 'icon' ? 52 : 104));
                const th = Math.max(44, Math.ceil(tr.height) || (root.dataset.launcher === 'icon' ? 52 : 44));
                return { tw, th, rect: tr };
            }

            function clampToggleCoords(left, top, tw, th, vw, vh) {
                const pad = getDragPadding(vw);
                const maxLeft = Math.max(pad, vw - tw - pad);
                const maxTop = Math.max(pad, vh - th - pad);
                return {
                    left: Math.round(Math.max(pad, Math.min(left, maxLeft))),
                    top: Math.round(Math.max(pad, Math.min(top, maxTop))),
                    pad,
                };
            }

            function computePosState(left, top, tw, th, vw, vh) {
                const clamped = clampToggleCoords(left, top, tw, th, vw, vh);
                const centerX = clamped.left + tw / 2;
                const centerY = clamped.top + th / 2;
                const hSide = centerX < vw / 2 ? 'left' : 'right';
                const vSide = centerY < vh / 2 ? 'top' : 'bottom';
                const offsetX = hSide === 'left'
                    ? clamped.left
                    : Math.max(clamped.pad, Math.round(vw - (clamped.left + tw)));
                const offsetY = vSide === 'top'
                    ? clamped.top
                    : Math.max(clamped.pad, Math.round(vh - (clamped.top + th)));
                const availX = Math.max(1, vw - tw);
                const availY = Math.max(1, vh - th);
                return {
                    v: 1,
                    manual: true,
                    hSide,
                    vSide,
                    offsetX,
                    offsetY,
                    ratioX: Number((offsetX / availX).toFixed(4)),
                    ratioY: Number((offsetY / availY).toFixed(4)),
                    refW: vw,
                    refH: vh,
                };
            }

            function loadManualPosition() {
                try {
                    const raw = window.localStorage.getItem(POS_STORAGE_KEY);
                    if (!raw) return null;
                    const parsed = JSON.parse(raw);
                    if (!parsed || parsed.v !== 1 || parsed.manual !== true) return null;
                    if (parsed.hSide !== 'left' && parsed.hSide !== 'right') return null;
                    if (parsed.vSide !== 'top' && parsed.vSide !== 'bottom') return null;
                    const offsetX = Number(parsed.offsetX);
                    const offsetY = Number(parsed.offsetY);
                    const ratioX = Number(parsed.ratioX);
                    const ratioY = Number(parsed.ratioY);
                    if (!Number.isFinite(offsetX) || !Number.isFinite(offsetY) || offsetX < 0 || offsetY < 0) {
                        return null;
                    }
                    return {
                        v: 1,
                        manual: true,
                        hSide: parsed.hSide,
                        vSide: parsed.vSide,
                        offsetX,
                        offsetY,
                        ratioX: Number.isFinite(ratioX) ? Math.max(0, Math.min(1, ratioX)) : 0,
                        ratioY: Number.isFinite(ratioY) ? Math.max(0, Math.min(1, ratioY)) : 0,
                        refW: Number.isFinite(Number(parsed.refW)) ? Number(parsed.refW) : 0,
                        refH: Number.isFinite(Number(parsed.refH)) ? Number(parsed.refH) : 0,
                    };
                } catch {
                    return null;
                }
            }

            function saveManualPosition(pos) {
                try {
                    window.localStorage.setItem(POS_STORAGE_KEY, JSON.stringify(pos));
                } catch {
                    // Storage unavailable or full; keep manual position for this page session.
                }
            }

            function clearManualPosition() {
                try {
                    window.localStorage.removeItem(POS_STORAGE_KEY);
                } catch {
                    // Ignore storage errors.
                }
                isManualPosition = false;
                savedPos = null;
                root.removeAttribute('data-manual-position');
                root.removeAttribute('data-h-side');
                root.removeAttribute('data-v-side');
                root.removeAttribute('data-panel-fit');
                root.style.removeProperty('--mk-drag-pad');
                root.style.removeProperty('--mk-toggle-w');
                root.style.removeProperty('--mk-toggle-h');
                root.style.removeProperty('--mk-pos-x');
                root.style.removeProperty('--mk-pos-y');
                root.style.removeProperty('--mk-panel-anchor-offset');
            }

            function resolveManualOffsets(pos, tw, th, vw, vh) {
                const pad = getDragPadding(vw);
                const maxOffsetX = Math.max(pad, vw - tw - pad);
                const maxOffsetY = Math.max(pad, vh - th - pad);
                const EDGE_SNAP = 140;

                let x = pos.offsetX;
                if (pos.refW && Math.abs(vw - pos.refW) > 1 && pos.offsetX > EDGE_SNAP) {
                    x = Math.round(pos.ratioX * Math.max(0, vw - tw));
                }
                let y = pos.offsetY;
                if (pos.refH && Math.abs(vh - pos.refH) > 1 && pos.offsetY > EDGE_SNAP) {
                    y = Math.round(pos.ratioY * Math.max(0, vh - th));
                }

                x = Math.round(Math.max(pad, Math.min(x, maxOffsetX)));
                y = Math.round(Math.max(pad, Math.min(y, maxOffsetY)));
                return { x, y, pad };
            }

            function applyManualPosition(pos, options = {}) {
                if (!pos) return;
                const { vw, vh } = getViewportSize();
                const { tw, th } = measureToggleSize();
                const { x, y, pad } = resolveManualOffsets(pos, tw, th, vw, vh);

                isManualPosition = true;
                savedPos = pos;
                cancelAnimationFrame(repositionRaf);
                clearTimeout(repositionTimer);

                root.setAttribute('data-manual-position', '1');
                root.setAttribute('data-h-side', pos.hSide);
                root.setAttribute('data-v-side', pos.vSide);
                root.setAttribute('data-resolved-side', pos.hSide);
                root.style.setProperty('--mk-drag-pad', pad + 'px');
                root.style.setProperty('--mk-toggle-w', tw + 'px');
                root.style.setProperty('--mk-toggle-h', th + 'px');
                root.style.setProperty('--mk-pos-x', x + 'px');
                root.style.setProperty('--mk-pos-y', y + 'px');
                root.style.setProperty('--mk-pos-bottom', (pos.vSide === 'bottom' ? y : Math.max(pad, vh - y - th)) + 'px');
                root.style.setProperty('--mk-pos-inline', x + 'px');

                currentEdge = x;
                currentBottom = pos.vSide === 'bottom' ? y : Math.max(pad, vh - y - th);

                if (options.persist) {
                    saveManualPosition(pos);
                }
                updatePanelBounds();
            }

            function clearHoldTimer() {
                if (holdTimer) {
                    clearTimeout(holdTimer);
                    holdTimer = 0;
                }
            }

            function triggerSettleAnimation() {
                clearTimeout(settleTimer);
                root.setAttribute('data-drag-settling', '1');
                settleTimer = setTimeout(() => {
                    root.removeAttribute('data-drag-settling');
                }, 260);
            }

            function armContextSuppression() {
                suppressContextMenu = true;
                clearTimeout(suppressContextTimer);
                suppressContextTimer = setTimeout(() => {
                    suppressContextMenu = false;
                }, 400);
            }

            function releaseCaptureSafe(pointerId) {
                if (pointerId === null || typeof toggle.hasPointerCapture !== 'function') return;
                try {
                    if (toggle.hasPointerCapture(pointerId)) {
                        toggle.releasePointerCapture(pointerId);
                    }
                } catch {}
            }

            function activateDrag() {
                holdTimer = 0;
                if (activePointerId === null || !startToggleRect) return;
                dragPhase = 'dragging';
                hasMovedDuringDrag = false;
                currentDeltaX = 0;
                currentDeltaY = 0;
                root.removeAttribute('data-hold-pending');
                root.setAttribute('data-dragging', '1');
                armContextSuppression();
                if (navigator.vibrate) {
                    try { navigator.vibrate(20); } catch {}
                }
            }

            function updateDragTransform(clientX, clientY) {
                if (!startToggleRect) return;
                const { vw, vh } = getViewportSize();
                const rawLeft = startToggleRect.left + (clientX - startPointerX);
                const rawTop = startToggleRect.top + (clientY - startPointerY);
                const clamped = clampToggleCoords(rawLeft, rawTop, startToggleRect.width, startToggleRect.height, vw, vh);
                currentDeltaX = clamped.left - startToggleRect.left;
                currentDeltaY = clamped.top - startToggleRect.top;
                if (Math.hypot(currentDeltaX, currentDeltaY) >= COMMIT_MOVE_PX) {
                    hasMovedDuringDrag = true;
                }
                root.style.transform = 'translate3d(' + currentDeltaX + 'px, ' + currentDeltaY + 'px, 0)';
            }

            function finishDrag(shouldCommit) {
                const pid = activePointerId;
                const wasDragging = dragPhase === 'dragging';
                const moved = hasMovedDuringDrag;
                const rect = startToggleRect;
                const dx = currentDeltaX;
                const dy = currentDeltaY;

                clearHoldTimer();
                activePointerId = null;
                dragPhase = 'idle';
                startToggleRect = null;
                currentDeltaX = 0;
                currentDeltaY = 0;
                hasMovedDuringDrag = false;
                root.removeAttribute('data-hold-pending');
                releaseCaptureSafe(pid);

                if (!wasDragging) return;

                suppressNextClick = true;
                clearTimeout(suppressClickTimer);
                suppressClickTimer = setTimeout(() => {
                    suppressNextClick = false;
                    suppressClickTimer = 0;
                }, 350);
                armContextSuppression();
                root.style.transform = '';
                root.removeAttribute('data-dragging');
                triggerSettleAnimation();

                if (shouldCommit && moved && rect) {
                    const { vw, vh } = getViewportSize();
                    const finalLeft = rect.left + dx;
                    const finalTop = rect.top + dy;
                    const nextPos = computePosState(finalLeft, finalTop, rect.width, rect.height, vw, vh);
                    applyManualPosition(nextPos, { persist: true });
                    announcePosition('Support assistant moved to ' + nextPos.vSide + ' ' + nextPos.hSide + '.');
                }
            }

            toggle.addEventListener('pointerdown', (event) => {
                if (event.pointerType === 'mouse' && event.button !== 0) return;
                if (activePointerId !== null) return;
                clearTimeout(suppressClickTimer);
                suppressClickTimer = 0;
                suppressNextClick = false;
                activePointerId = event.pointerId;
                dragPhase = 'holding';
                startPointerX = event.clientX;
                startPointerY = event.clientY;
                startToggleRect = toggle.getBoundingClientRect();
                currentDeltaX = 0;
                currentDeltaY = 0;
                hasMovedDuringDrag = false;
                root.setAttribute('data-hold-pending', '1');
                try { toggle.setPointerCapture(event.pointerId); } catch {}
                clearHoldTimer();
                holdTimer = setTimeout(activateDrag, LONG_PRESS_MS);
            });

            toggle.addEventListener('pointermove', (event) => {
                if (event.pointerId !== activePointerId) return;
                if (dragPhase === 'holding') {
                    const dist = Math.hypot(event.clientX - startPointerX, event.clientY - startPointerY);
                    if (dist > CANCEL_MOVE_PX) {
                        finishDrag(false);
                    }
                    return;
                }
                if (dragPhase === 'dragging') {
                    event.preventDefault();
                    updateDragTransform(event.clientX, event.clientY);
                }
            });

            toggle.addEventListener('pointerup', (event) => {
                if (event.pointerId !== activePointerId) return;
                finishDrag(true);
            });

            toggle.addEventListener('pointercancel', (event) => {
                if (event.pointerId !== activePointerId) return;
                finishDrag(false);
            });

            toggle.addEventListener('lostpointercapture', (event) => {
                if (event.pointerId !== activePointerId) return;
                finishDrag(false);
            });

            toggle.addEventListener('contextmenu', (event) => {
                if (suppressContextMenu || dragPhase !== 'idle') {
                    event.preventDefault();
                }
            });

            toggle.addEventListener('dragstart', (event) => {
                event.preventDefault();
            });

            // Keyboard repositioning: Alt + Arrow keys (Shift for larger step), Alt + Home to reset.
            toggle.addEventListener('keydown', (event) => {
                if (!event.altKey || event.ctrlKey || event.metaKey) return;
                if (event.key === 'Home') {
                    if (!isManualPosition) return;
                    event.preventDefault();
                    clearManualPosition();
                    if (root.dataset.autoPosition !== '0') {
                        reposition();
                    }
                    announcePosition('Support assistant reset to automatic position.');
                    return;
                }
                const directions = {
                    ArrowLeft: [-1, 0, 'left'],
                    ArrowRight: [1, 0, 'right'],
                    ArrowUp: [0, -1, 'up'],
                    ArrowDown: [0, 1, 'down'],
                };
                const dir = directions[event.key];
                if (!dir) return;
                event.preventDefault();
                const step = event.shiftKey ? 60 : 24;
                const { vw, vh } = getViewportSize();
                const { tw, th, rect } = measureToggleSize();
                const nextPos = computePosState(rect.left + dir[0] * step, rect.top + dir[1] * step, tw, th, vw, vh);
                applyManualPosition(nextPos, { persist: true });
                announcePosition('Support assistant moved ' + dir[2] + '.');
            });

            window.addEventListener('blur', () => {
                if (activePointerId !== null) finishDrag(false);
            });

            function getFixedOrStickyContainer(el, rect, vh) {
                let node = el;
                while (node && node !== document.body && node !== document.documentElement) {
                    const pos = getComputedStyle(node).position;
                    if (pos === 'fixed') return node;
                    if (pos === 'sticky' && (rect.bottom > vh * 0.55 || rect.top < 140)) return node;
                    node = node.parentElement;
                }
                return null;
            }

            function isVisibleElement(el) {
                let node = el;
                while (node && node !== document.documentElement) {
                    const st = getComputedStyle(node);
                    if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) === 0)
                    return false;
                    node = node.parentElement;
                }
                return true;
            }

            function collectObstacles(vw, vh) {
                const seen = new Set();
                const obstacles = [];
                let topSafe = 16;
                const nodes = new Set();

                if (document.body) {
                    Array.from(document.body.children).forEach((el) => {
                        if (!/^(SCRIPT|STYLE|LINK|META|NOSCRIPT|TEMPLATE)$/i.test(el.tagName)) nodes.add(el);
                    });
                }
                document.querySelectorAll(
                    'a,button,[role="button"],[role="dialog"],[class*="float" i],[class*="fab" i],[class*="buy" i],[class*="chat" i],[class*="support" i],[class*="whatsapp" i],[class*="cookie" i],[class*="banner" i],[class*="sticky" i],[class*="fixed" i]'
                    ).forEach((el) => nodes.add(el));

                const baseEdge = vw <= 480 ? 10 : 22;
                const baseBottom = vw <= 480 ? 10 : 22;
                if (typeof document.elementsFromPoint === 'function') {
                    [
                        [vw - baseEdge - 24, vh - baseBottom - 20],
                        [baseEdge + 24, vh - baseBottom - 20],
                        [vw - baseEdge - 90, vh - baseBottom - 20],
                        [baseEdge + 90, vh - baseBottom - 20],
                    ].forEach(([px, py]) => {
                        if (px >= 0 && px <= vw && py >= 0 && py <= vh) {
                            document.elementsFromPoint(px, py).forEach((el) => {
                                if (el && el !== document.body && el !== document.documentElement) nodes
                                    .add(el);
                            });
                        }
                    });
                }

                nodes.forEach((el) => {
                    if (!el || el === root || root.contains(el) || el.contains(root) || seen.has(el)) return;
                    seen.add(el);
                    const rect = el.getBoundingClientRect();
                    if (rect.width < 8 || rect.height < 8) return;
                    if (rect.right <= 0 || rect.left >= vw || rect.bottom <= 0 || rect.top >= vh) return;
                    if (rect.width >= vw * 0.9 && rect.height >= vh * 0.9) return;
                    if (getComputedStyle(el).pointerEvents === 'none') return;
                    const anchor = getFixedOrStickyContainer(el, rect, vh);
                    if (!anchor || !isVisibleElement(el)) return;

                    if (rect.top <= 16 && rect.bottom <= 140 && rect.width >= vw * 0.45) {
                        topSafe = Math.max(topSafe, Math.ceil(rect.bottom) + 12);
                        return;
                    }
                    obstacles.push({
                        left: rect.left,
                        right: rect.right,
                        top: rect.top,
                        bottom: rect.bottom
                    });
                });

                return {
                    obstacles,
                    topSafe
                };
            }

            function updatePanelBounds() {
                const { vw, vh } = getViewportSize();
                const { tw, th, rect: tr } = measureToggleSize();
                const pad = getDragPadding(vw);

                if (isManualPosition && savedPos) {
                    const isTop = savedPos.vSide === 'top';
                    const isLeft = savedPos.hSide === 'left';
                    const toggleTop = Number.isFinite(tr.top) ? tr.top : (isTop ? currentBottom : vh - currentBottom - th);
                    const toggleBottom = toggleTop + th;
                    const toggleLeft = Number.isFinite(tr.left) ? tr.left : (isLeft ? currentEdge : vw - currentEdge - tw);
                    const toggleRight = toggleLeft + tw;

                    const spaceVertical = isTop ? (vh - toggleBottom - 10 - pad) : (toggleTop - 10 - pad);
                    const spaceHorizontal = isLeft ? (vw - toggleLeft - pad) : (toggleRight - pad);

                    // Keep the panel readable inside the viewport on narrow screens or near center.
                    if (vw <= 520 || spaceHorizontal < 300) {
                        root.setAttribute('data-panel-fit', 'viewport');
                        const panelMargin = vw <= 480 ? 10 : 14;
                        const panelAnchorOffset = isTop
                            ? Math.max(panelMargin, Math.round(toggleBottom + 10))
                            : Math.max(panelMargin, Math.round(vh - toggleTop + 10));
                        const maxH = Math.max(180, Math.floor(vh - panelAnchorOffset - panelMargin));
                        root.style.setProperty('--mk-panel-anchor-offset', panelAnchorOffset + 'px');
                        root.style.setProperty('--mk-panel-max-h', maxH + 'px');
                        root.style.setProperty('--mk-panel-max-w', Math.max(240, vw - panelMargin * 2) + 'px');
                    } else {
                        root.removeAttribute('data-panel-fit');
                        root.style.removeProperty('--mk-panel-anchor-offset');
                        const maxH = Math.max(220, Math.floor(spaceVertical));
                        const maxW = Math.max(280, Math.floor(spaceHorizontal));
                        root.style.setProperty('--mk-panel-max-h', maxH + 'px');
                        root.style.setProperty('--mk-panel-max-w', maxW + 'px');
                    }
                    return;
                }

                root.removeAttribute('data-panel-fit');
                root.style.removeProperty('--mk-panel-anchor-offset');
                const maxH = Math.max(220, Math.floor(vh - currentBottom - th - 16 - currentTopSafe));
                const maxW = Math.max(260, Math.floor(vw - currentEdge - (vw <= 480 ? 20 : 22)));
                root.style.setProperty('--mk-panel-max-h', maxH + 'px');
                root.style.setProperty('--mk-panel-max-w', maxW + 'px');
            }

            function reposition() {
                if (isManualPosition || root.dataset.autoPosition === '0') return;
                const vw = window.innerWidth || document.documentElement.clientWidth;
                const vh = window.innerHeight || document.documentElement.clientHeight;
                if (!vw || !vh) return;
                const tr = toggle.getBoundingClientRect();
                if (tr.width === 0 && tr.height === 0) return;

                const tw = Math.max(44, Math.ceil(tr.width) || 104);
                const th = Math.max(44, Math.ceil(tr.height) || 44);
                const baseEdge = vw <= 480 ? 10 : 22;
                const baseBottom = vw <= 480 ? 10 : 22;
                const gap = 12;
                const preferred = root.dataset.position === 'bottom-left' ? 'left' : 'right';
                const other = preferred === 'right' ? 'left' : 'right';
                const {
                    obstacles,
                    topSafe
                } = collectObstacles(vw, vh);
                currentTopSafe = topSafe;

                function buildSlot(side, edgeOffset, bottomOffset) {
                    const e = Math.round(edgeOffset);
                    const b = Math.round(bottomOffset);
                    const top = vh - b - th;
                    const bottom = vh - b;
                    const left = side === 'left' ? e : vw - e - tw;
                    const right = left + tw;
                    if (top < topSafe + 16 || left < 8 || right > vw - 8) return null;
                    return {
                        side,
                        edgeOffset: e,
                        bottomOffset: b,
                        left,
                        right,
                        top,
                        bottom
                    };
                }

                function evaluate(slot) {
                    const conflicts = [];
                    let overlapArea = 0;
                    obstacles.forEach((o) => {
                        const x1 = Math.max(slot.left, o.left - gap);
                        const x2 = Math.min(slot.right, o.right + gap);
                        const y1 = Math.max(slot.top, o.top - gap);
                        const y2 = Math.min(slot.bottom, o.bottom + gap);
                        if (x2 > x1 && y2 > y1) {
                            conflicts.push(o);
                            overlapArea += (x2 - x1) * (y2 - y1);
                        }
                    });
                    return {
                        slot,
                        conflicts,
                        overlapArea
                    };
                }

                const candidates = [];

                function addSideCandidates(side) {
                    const base = buildSlot(side, baseEdge, baseBottom);
                    if (!base) return;
                    candidates.push(base);

                    // 1) Stack vertically above obstacles along this edge
                    let curBottom = baseBottom;
                    for (let i = 0; i < 4; i++) {
                        const s = buildSlot(side, baseEdge, curBottom);
                        if (!s) break;
                        const {
                            conflicts
                        } = evaluate(s);
                        if (!conflicts.length) break;
                        const minTop = Math.min(...conflicts.map((o) => o.top));
                        const nextBottom = Math.ceil(vh - minTop + gap);
                        if (nextBottom <= curBottom || nextBottom > Math.min(260, vh * 0.36)) break;
                        const stepped = buildSlot(side, baseEdge, nextBottom);
                        if (stepped) candidates.push(stepped);
                        curBottom = nextBottom;
                    }

                    // 2) Shift horizontally inward along the bottom edge
                    let curEdge = baseEdge;
                    for (let i = 0; i < 3; i++) {
                        const s = buildSlot(side, curEdge, baseBottom);
                        if (!s) break;
                        const {
                            conflicts
                        } = evaluate(s);
                        if (!conflicts.length) break;
                        const nextEdge = side === 'right' ?
                            Math.ceil(vw - Math.min(...conflicts.map((o) => o.left)) + gap) :
                            Math.ceil(Math.max(...conflicts.map((o) => o.right)) + gap);
                        if (nextEdge <= curEdge || nextEdge > Math.min(320, vw * 0.45)) break;
                        const shifted = buildSlot(side, nextEdge, baseBottom);
                        if (shifted) candidates.push(shifted);
                        curEdge = nextEdge;
                    }
                }

                addSideCandidates(preferred);
                addSideCandidates(other);

                let best = null;
                let bestArea = Infinity;
                for (const slot of candidates) {
                    const {
                        overlapArea
                    } = evaluate(slot);
                    if (overlapArea === 0) {
                        best = slot;
                        bestArea = 0;
                        break;
                    }
                    if (overlapArea < bestArea) {
                        bestArea = overlapArea;
                        best = slot;
                    }
                }

                if (!best) best = {
                    side: preferred,
                    edgeOffset: baseEdge,
                    bottomOffset: baseBottom
                };
                currentBottom = best.bottomOffset;
                currentEdge = best.edgeOffset;
                root.style.setProperty('--mk-pos-bottom', best.bottomOffset + 'px');
                root.style.setProperty('--mk-pos-inline', best.edgeOffset + 'px');
                root.setAttribute('data-resolved-side', best.side);
                updatePanelBounds();
            }

            function scheduleReposition(delay = 0) {
                if (isManualPosition || root.dataset.autoPosition === '0' || root.classList.contains('open')) return;
                if (delay > 0) {
                    clearTimeout(repositionTimer);
                    repositionTimer = setTimeout(() => scheduleReposition(0), delay);
                    return;
                }
                cancelAnimationFrame(repositionRaf);
                repositionRaf = requestAnimationFrame(reposition);
            }

            function handleViewportChange() {
                cancelAnimationFrame(resizeRaf);
                resizeRaf = requestAnimationFrame(() => {
                    if (dragPhase === 'dragging') return;
                    if (isManualPosition && savedPos) {
                        applyManualPosition(savedPos, { persist: false });
                    } else if (root.classList.contains('open')) {
                        updatePanelBounds();
                    } else {
                        scheduleReposition(0);
                    }
                });
            }

            const restoredPos = loadManualPosition();
            if (restoredPos) {
                applyManualPosition(restoredPos, { persist: false });
            } else {
                reposition();
            }
            requestAnimationFrame(() => {
                if (isManualPosition && savedPos) {
                    applyManualPosition(savedPos, { persist: false });
                } else {
                    reposition();
                }
                root.setAttribute('data-pos-ready', '1');
            });
            window.addEventListener('load', () => {
                if (isManualPosition && savedPos) {
                    applyManualPosition(savedPos, { persist: false });
                } else {
                    scheduleReposition(0);
                }
            }, {
                once: true
            });
            window.addEventListener('resize', handleViewportChange);
            window.addEventListener('orientationchange', handleViewportChange);
            if (typeof MutationObserver !== 'undefined' && document.body) {
                const observer = new MutationObserver((mutations) => {
                    if (isManualPosition || root.dataset.autoPosition === '0') return;
                    for (const m of mutations) {
                        if (m.target && m.target !== root && !root.contains(m.target)) {
                            scheduleReposition(120);
                            break;
                        }
                    }
                });
                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['class', 'style', 'hidden']
                });
            }

            function reportCopy(button, ok) {
                const tip = button.nextElementSibling;
                if (!tip) return;
                clearTimeout(copyTimers.get(button));
                button.removeAttribute('data-copied');
                button.removeAttribute('data-failed');
                let message = ok ? 'Copied' : 'Copy failed';
                if (message === lastAnnouncement) message += '\u00A0';
                lastAnnouncement = message;
                tip.textContent = '';
                void button.offsetWidth;
                button.setAttribute(ok ? 'data-copied' : 'data-failed', '');
                requestAnimationFrame(() => {
                    tip.textContent = message;
                });
                copyTimers.set(button, setTimeout(() => {
                    button.removeAttribute('data-copied');
                    button.removeAttribute('data-failed');
                    tip.textContent = '';
                }, 1800));
            }

            function legacyCopy(text) {
                const prev = document.activeElement;
                const field = Object.assign(document.createElement('textarea'), {
                    value: text
                });
                field.setAttribute('readonly', '');
                field.style.cssText = 'position:fixed;inset-block-start:0;opacity:0';
                document.body.append(field);
                field.select();
                try {
                    return typeof document.execCommand === 'function' && document.execCommand('copy');
                } catch {
                    return false;
                } finally {
                    field.remove();
                    prev?.focus({
                        preventScroll: true
                    });
                }
            }

            async function copyTarget(button, target) {
                const text = (target.innerText || target.textContent || '').trim();
                if (!text) return;
                try {
                    await navigator.clipboard.writeText(text);
                    reportCopy(button, true);
                } catch {
                    reportCopy(button, legacyCopy(text));
                }
            }

            document.addEventListener('command', (event) => {
                if (event.command === '--copy' && event.source && root.contains(event.source) && event.target) {
                    copyTarget(event.source, event.target);
                }
            }, true);
            if (!('CommandEvent' in window)) {
                root.addEventListener('click', (event) => {
                    if (event.defaultPrevented) return;
                    const button = event.target.closest('button[command="--copy"]');
                    if (!button) return;
                    const target = document.getElementById(button.getAttribute('commandfor') || '');
                    if (target) copyTarget(button, target);
                });
            }

            function safeHref(href) {
                try {
                    const u = new URL(href, window.location.origin);
                    return (u.protocol === 'https:' || u.protocol === 'http:') ? u.href : null;
                } catch {
                    return null;
                }
            }

            function createExternalLinkIcon() {
                return createSvgIcon('mk-link-icon', [
                    ['path', {
                        d: 'M7 17 17 7'
                    }],
                    ['path', {
                        d: 'M8 7h9v9'
                    }],
                ]);
            }

            function appendInline(parent, text) {
                const parts = text.split(/(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\([^)\s]+\))/g);
            parts.forEach(part => {
                if (!part) return;
                if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
                    const s = document.createElement('strong');
                    s.textContent = part.slice(2, -2);
                    parent.appendChild(s);
                } else if (part.startsWith('`') && part.endsWith('`') && part.length > 2) {
                    const c = document.createElement('code');
                    c.className = 'mk-inline-code';
                    c.textContent = part.slice(1, -1);
                    parent.appendChild(c);
                } else {
                    const m = part.match(/^\[([^\]]+)\]\(([^)\s]+)\)$/);
                    const url = m ? safeHref(m[2]) : null;
                    if (m && url) {
                        const a = document.createElement('a');
                        a.href = url;
                        a.className = 'mk-link-btn mk-link-inline';
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        const label = document.createElement('span');
                        label.textContent = m[1];
                        a.append(label, createExternalLinkIcon());
                        parent.appendChild(a);
                    } else {
                        parent.appendChild(document.createTextNode(part));
                    }
                }
            });
        }

        function createSvgIcon(cls, paths) {
            const ns = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(ns, 'svg');
            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            if (cls) svg.setAttribute('class', cls);
            paths.forEach(([tag, attrs]) => {
                const node = document.createElementNS(ns, tag);
                Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
                svg.appendChild(node);
            });
            return svg;
        }

        function dedentCode(raw) {
            const trimmed = String(raw || '').replace(/^[ \t]*\n/, '').replace(/\n[ \t]*$/, '');
            const lines = trimmed.split('\n');
            const indents = lines.filter(l => l.trim().length > 0).map(l => l.match(/^[ \t]*/)[0].length);
            const minIndent = indents.length ? Math.min(...indents) : 0;
            return (minIndent > 0 ? lines.map(l => l.slice(minIndent)) : lines).join('\n').trimEnd();
        }

        function renderCodeBlock(container, lang, code) {
            const cleanLang = (lang || 'code').replace(/[^a-z0-9_-]/gi, '').toLowerCase() || 'code';
            const id = 'mk-code-' + (++codeSeq);
            const wrap = document.createElement('div');
            wrap.className = 'mk-code-block';

            const head = document.createElement('div');
            head.className = 'mk-code-head';
            const langEl = document.createElement('span');
            langEl.className = 'mk-code-lang';
            langEl.textContent = cleanLang;

            const copyBox = document.createElement('span');
            copyBox.className = 'mk-copy';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mk-copy-btn';
            btn.setAttribute('command', '--copy');
            btn.setAttribute('commandfor', id);
            const isShell = /^(ba)?sh$|^shell$|^zsh$|^console$|^cmd$/.test(cleanLang);
            btn.setAttribute('aria-label', isShell ? 'Copy ' + cleanLang + ' command' : 'Copy ' + cleanLang +
                ' snippet');

            const idleState = document.createElement('span');
            idleState.className = 'mk-copy-state mk-copy-idle';
            idleState.appendChild(createSvgIcon('mk-copy-icon', [
                ['rect', {
                    x: '9',
                    y: '9',
                    width: '13',
                    height: '13',
                    rx: '2',
                    ry: '2'
                }],
                ['path', {
                    d: 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1'
                }],
            ]));
            const btnLabel = document.createElement('span');
            btnLabel.textContent = 'Copy';
            idleState.appendChild(btnLabel);

            const doneState = document.createElement('span');
            doneState.className = 'mk-copy-state mk-copy-done';
            doneState.setAttribute('aria-hidden', 'true');
            doneState.appendChild(createSvgIcon('mk-check-icon', [
                ['polyline', {
                    points: '20 6 9 17 4 12'
                }],
            ]));
            const doneLabel = document.createElement('span');
            doneLabel.textContent = 'Copied';
            doneState.appendChild(doneLabel);

            const errState = document.createElement('span');
            errState.className = 'mk-copy-state mk-copy-err';
            errState.setAttribute('aria-hidden', 'true');
            const errLabel = document.createElement('span');
            errLabel.textContent = 'Failed';
            errState.appendChild(errLabel);

            btn.append(idleState, doneState, errState);

            const tip = document.createElement('span');
            tip.className = 'mk-copy-tip mk-sr-only';
            tip.setAttribute('role', 'status');

            copyBox.append(btn, tip);
            head.append(langEl, copyBox);

            const pre = document.createElement('pre');
            pre.setAttribute('tabindex', '0');
            const codeEl = document.createElement('code');
            codeEl.id = id;
            codeEl.textContent = dedentCode(code);
            pre.appendChild(codeEl);

            wrap.append(head, pre);
            container.appendChild(wrap);
        }

        function renderTextSegment(container, segment) {
            const lines = segment.replace(/\r\n?/g, '\n').split('\n');
            let list = null,
                listType = null,
                para = [];

            function flushPara() {
                if (!para.length) return;
                const p = document.createElement('p');
                para.forEach((line, idx) => {
                    if (idx > 0) p.appendChild(document.createElement('br'));
                    appendInline(p, line);
                });
                if (p.childNodes.length === 1 && p.firstElementChild?.classList.contains('mk-link-btn')) {
                    p.firstElementChild.classList.remove('mk-link-inline');
                    p.firstElementChild.classList.add('mk-link-standalone');
                }
                container.appendChild(p);
                para = [];
            }

            function flushList() {
                list = null;
                listType = null;
            }

            lines.forEach(rawLine => {
                const line = rawLine.trimEnd();
                const trimmed = line.trim();
                if (!trimmed) {
                    flushPara();
                    flushList();
                    return;
                }
                if (/^---+$/.test(trimmed)) {
                    flushPara();
                    flushList();
                    return;
                }
                const heading = trimmed.match(/^#{1,6}\s+(.+)$/);
                if (heading) {
                    flushPara();
                    flushList();
                    const h = document.createElement('p');
                    h.className = 'mk-heading';
                    appendInline(h, heading[1]);
                    container.appendChild(h);
                    return;
                }
                const ol = trimmed.match(/^(\d+)\.\s+(.+)$/);
                const ul = trimmed.match(/^[-*]\s+(.+)$/);
                if (ol || ul) {
                    flushPara();
                    const type = ol ? 'ol' : 'ul';
                    if (!list || listType !== type) {
                        list = document.createElement(type);
                        if (ol && Number(ol[1]) > 1) list.start = Number(ol[1]);
                        listType = type;
                        container.appendChild(list);
                    }
                    const li = document.createElement('li');
                    appendInline(li, (ol ? ol[2] : ul[1]));
                    list.appendChild(li);
                    return;
                }
                flushList();
                para.push(trimmed);
            });
            flushPara();
        }

        function renderAssistantMarkdown(container, text) {
            const norm = String(text || '').replace(/\r\n?/g, '\n');
            const fence = /```([a-z0-9_-]*)[ \t]*\n([\s\S]*?)```/gi;
                let lastIndex = 0,
                    match;
                while ((match = fence.exec(norm)) !== null) {
                    if (match.index > lastIndex) {
                        renderTextSegment(container, norm.slice(lastIndex, match.index));
                    }
                    renderCodeBlock(container, match[1], match[2]);
                    lastIndex = fence.lastIndex;
                }
                if (lastIndex < norm.length) {
                    renderTextSegment(container, norm.slice(lastIndex));
                }
            }

            async function sendFeedback(messageId, token, rating) {
                const attempt = async (forceRefresh) => {
                    const activeSession = await ensureWidgetSession(forceRefresh);
                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    };
                    if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;
                    if (activeSession) headers['X-AI-Support-Session'] = activeSession;
                    if (tenantClaim) headers['X-AI-Support-Tenant'] = tenantClaim;
                    const response = await fetch(feedbackEndpoint, {
                        method: 'POST',
                        credentials: resolveCredentialsMode(feedbackEndpoint),
                        headers,
                        body: JSON.stringify({
                            product: root.dataset.product || '',
                            message_id: messageId,
                            message_token: token,
                            rating,
                        }),
                    });
                    return { response, data: parseJsonSafe(await response.text()) };
                };

                let { response, data } = await attempt(false);
                if (response.status === 403 && data && data.code === 'invalid_session') {
                    ({ response, data } = await attempt(true));
                }
                if (!response.ok || !data || !data.ok) {
                    throw buildRequestError(response, data, 'Your feedback could not be saved. Please try again.');
                }
            }

            function createFeedbackControls(messageId, token) {
                const box = document.createElement('div');
                box.className = 'mk-feedback';
                box.setAttribute('role', 'group');
                box.setAttribute('aria-label', 'Was this answer helpful?');
                box.dataset.messageId = String(messageId);

                const status = document.createElement('span');
                status.className = 'mk-sr-only';
                status.setAttribute('role', 'status');

                const thumb = 'M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z';
                let current = null;
                let busy = false;

                const buttons = [['like', 'Like'], ['dislike', 'Dislike']].map(([value, label]) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'mk-feedback-btn';
                    button.dataset.rating = value;
                    button.title = label;
                    button.setAttribute('aria-label', label);
                    button.setAttribute('aria-pressed', 'false');
                    const icon = createSvgIcon('', [['path', { d: thumb }]]);
                    if (value === 'dislike') icon.style.transform = 'rotate(180deg)';
                    button.appendChild(icon);
                    button.addEventListener('click', async () => {
                        if (busy) return;
                        busy = true;
                        const previous = current;
                        // Pressing the active choice again withdraws it.
                        show(current === value ? null : value);
                        status.textContent = '';
                        clearNotice();
                        try {
                            await sendFeedback(messageId, token, current);
                            ratings.set(messageId, current);
                            // The same stored answer can appear twice; it has one rating.
                            messages.querySelectorAll('.mk-feedback').forEach((other) => {
                                if (other !== box && other.dataset.messageId === box.dataset.messageId) {
                                    other.showRating(current);
                                }
                            });
                            status.textContent = current ? 'Thanks for your feedback.' : 'Feedback removed.';
                        } catch (err) {
                            show(previous);
                            showNotice((err && err.message) || 'Your feedback could not be saved. Please try again.', 'warn', {
                                retryAfter: err && err.retryAfter ? err.retryAfter : 0,
                            });
                        } finally {
                            busy = false;
                        }
                    });
                    return button;
                });

                function show(value) {
                    current = value;
                    buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.rating === value ? 'true' : 'false'));
                }

                box.append(...buttons, status);
                box.showRating = show;
                show(ratings.get(messageId) || null);
                return box;
            }

            function add(text, role, sources = [], rateable = null) {
                const el = document.createElement('div');
                el.className = 'mk-msg ' + role;
                if (role === 'assistant') {
                    renderAssistantMarkdown(el, text);
                } else {
                    el.textContent = text;
                }
                if (sources.length) {
                    const box = document.createElement('span');
                    box.className = 'mk-sources';
                    sources.forEach(s => {
                        const url = safeHref(s.url);
                        if (!url) return;
                        const a = document.createElement('a');
                        a.href = url;
                        a.className = 'mk-link-btn mk-link-standalone';
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        const label = document.createElement('span');
                        label.textContent = s.title;
                        a.append(label, createExternalLinkIcon());
                        box.appendChild(a)
                    });
                    if (box.childNodes.length) el.appendChild(box)
                }
                if (feedbackEndpoint && rateable && rateable.messageId && rateable.token) {
                    el.appendChild(createFeedbackControls(rateable.messageId, rateable.token));
                }
                messages.appendChild(el);
                messages.scrollTop = messages.scrollHeight;
                return el;
            }
            function createLoadingBubble() {
                const el = document.createElement('div');
                el.className = 'mk-msg assistant mk-loading';
                el.setAttribute('role', 'progressbar');
                el.setAttribute('aria-label', 'Preparing an answer');

                const dots = document.createElement('span');
                dots.className = 'mk-dots';
                dots.setAttribute('aria-hidden', 'true');
                for (let i = 0; i < 3; i++) {
                    dots.appendChild(document.createElement('span'));
                }
                el.appendChild(dots);

                return el;
            }

            let isSending = false;
            const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');

            function setSending(sending) {
                isSending = sending;
                input.disabled = sending;
                if (submitBtn) submitBtn.disabled = sending;
            }

            async function sendWidgetChatRequest(question, activeSessionToken, recaptchaToken, signal) {
                const headers = {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                };
                if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;
                if (activeSessionToken) headers['X-AI-Support-Session'] = activeSessionToken;
                if (tenantClaim) headers['X-AI-Support-Tenant'] = tenantClaim;

                const payload = {
                    product: root.dataset.product || '',
                    message: question,
                };
                if (previousExchange) {
                    payload.previous_message_id = previousExchange.messageId;
                    payload.previous_message_token = previousExchange.token;
                }
                if (recaptchaToken) {
                    payload.recaptcha_token = recaptchaToken;
                }

                const fetchOptions = {
                    method: 'POST',
                    credentials: resolveCredentialsMode(chatEndpoint),
                    headers,
                    body: JSON.stringify(payload),
                };
                if (signal) fetchOptions.signal = signal;

                const response = await fetch(chatEndpoint, fetchOptions);
                const rawText = await response.text();
                const data = parseJsonSafe(rawText);

                return { response, data };
            }

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (isSending || setupMode) return;
                const question = input.value.trim();
                if (!question) return;

                clearNotice();
                setSending(true);
                const run = chatRun;

                let userBubble = null;
                let pending = null;
                const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                const timeoutId = controller ? setTimeout(() => controller.abort(), 90000) : null;
                activeRequest = controller;

                try {
                    let activeSession = await ensureWidgetSession(false);
                    let recaptchaToken = await acquireRecaptchaToken();
                    // The chat was closed while waiting: send nothing.
                    if (run !== chatRun) return;

                    userBubble = add(question, 'user');
                    input.value = '';
                    messages.setAttribute('aria-busy', 'true');
                    pending = createLoadingBubble();
                    messages.appendChild(pending);
                    messages.scrollTop = messages.scrollHeight;

                    let { response, data } = await sendWidgetChatRequest(
                        question,
                        activeSession,
                        recaptchaToken,
                        controller ? controller.signal : null
                    );

                    // Transparently refresh expired anonymous session once without disturbing user
                    if (response.status === 403 && data && data.code === 'invalid_session') {
                        activeSession = await ensureWidgetSession(true);
                        if (recaptchaEnabled && recaptchaVersion === 'v3') {
                            recaptchaToken = await acquireRecaptchaToken();
                        }
                        ({ response, data } = await sendWidgetChatRequest(
                            question,
                            activeSession,
                            recaptchaToken,
                            controller ? controller.signal : null
                        ));
                    }

                    if (run !== chatRun) return;

                    if (!response.ok || !data || typeof data.answer !== 'string') {
                        throw buildRequestError(response, data, 'Sorry, support is temporarily unavailable. Please try again.');
                    }

                    const rateable = { messageId: data.message_id, token: data.message_token };
                    previousExchange = rateable.messageId && rateable.token ? rateable : null;
                    if (pending) pending.remove();
                    messages.setAttribute('aria-busy', 'false');
                    add(data.answer, 'assistant', Array.isArray(data.sources) ? data.sources : [], rateable);
                    resetRecaptchaV2();
                } catch (err) {
                    if (run !== chatRun) return;
                    if (pending) pending.remove();
                    if (userBubble && userBubble.isConnected) {
                        userBubble.remove();
                    }
                    messages.setAttribute('aria-busy', 'false');

                    const code = err && err.code ? String(err.code) : '';
                    const isTimeout = err && err.name === 'AbortError';
                    const message = isTimeout
                        ? 'Request timed out. Please try again.'
                        : ((err && err.message) || 'Sorry, support is temporarily unavailable. Please try again.');

                    if (!input.value.trim()) {
                        input.value = question;
                    }

                    const kind = (err && (err.status === 429 || code === 'recaptcha_required'))
                        ? 'warn'
                        : 'error';
                    showNotice(message, kind, {
                        retryAfter: err && err.retryAfter ? err.retryAfter : 0,
                    });

                    if (code.startsWith('recaptcha_') && code !== 'recaptcha_required') {
                        resetRecaptchaV2();
                    }
                } finally {
                    if (timeoutId) clearTimeout(timeoutId);
                    // A closed chat has already been reset; leave its successor alone.
                    if (run === chatRun) {
                        activeRequest = null;
                        if (pending && pending.isConnected) pending.remove();
                        messages.querySelectorAll('.mk-loading').forEach((node) => node.remove());
                        messages.setAttribute('aria-busy', 'false');
                        setSending(false);
                        if (root.classList.contains('open')) {
                            input.focus();
                        }
                    }
                }
            });

            const initialSetup = parseJsonSafe(root.dataset.setupGuide || '');
            if (setupEl && initialSetup && Array.isArray(initialSetup.steps) && !initialSetup.ready) {
                enterSetup(initialSetup);
            }
        })();
    </script>
@endif
