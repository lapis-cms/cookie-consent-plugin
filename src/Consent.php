<?php

declare(strict_types=1);

namespace Lapis\CookieConsent;

use Lapis\Settings\Settings;
use Tempest\View\GenericView;
use Tempest\View\ViewRenderer;

use function is_array;
use function is_string;
use function str_contains;
use function Tempest\Intl\translate;
use function trim;

/**
 * The banner and what it knows. The choice is a cookie, lapis_consent=1|0,
 * set and read in the browser only, so pages stay in the page cache.
 */
final readonly class Consent
{
    /** The attribute <x-consent> puts on the content it holds back. */
    public const string HELD = 'data-lapis-consent-content';

    /** The settings the services and texts are in, and the views the banner is rendered with. */
    public function __construct(
        private Settings $settings,
        private ViewRenderer $views,
    ) {}

    /** @return list<array{name: string, purpose: string, cookies: string, policy: string}> the services with a name */
    public function services(): array
    {
        /** @var mixed $rows a setting: rows, or whatever the database holds */
        $rows = $this->settings->get('consent_services');
        $services = [];

        /** @var mixed $row */
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $service = [
                'name' => self::string($row['name'] ?? null),
                'purpose' => self::string($row['purpose'] ?? null),
                'cookies' => self::string($row['cookies'] ?? null),
                'policy' => self::string($row['policy'] ?? null),
            ];

            if ('' !== $service['name']) {
                $services[] = $service;
            }
        }

        return $services;
    }

    /** Whether a page gets the banner: the site lists services, or the page holds content back. */
    public function wanted(string $html): bool
    {
        $services = $this->services();

        return [] !== $services || str_contains($html, self::HELD);
    }

    /** The banner (<x-consent-banner />, which a site's own component replaces) and the script that drives it. */
    public function banner(): string
    {
        return $this->views->render(new GenericView(__DIR__ . '/../components/banner.view.php')) . '<script>' . self::JS . '</script>' . "\n";
    }

    /** The banner's text: the setting, or the default. */
    public function text(): string
    {
        $text = self::string($this->settings->get('consent_text'));

        return '' === $text ? translate('cookie_consent.text') : $text;
    }

    /** The privacy page the banner links to, or ''. */
    public function page(): string
    {
        return self::string($this->settings->get('consent_page'));
    }

    /** A setting as trimmed text ('' for anything else). */
    private static function string(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Shows the banner until a choice is made; on yes, puts <x-consent>'s
     * content into the page (its scripts made anew, so they run). Withdrawing
     * reloads the page, as loaded scripts cannot be taken back.
     */
    private const string JS = <<<'JS'
    (() => {
        const banner = document.getElementById('lapis-consent');
        if (!banner) return;
        let trigger = null;
        const choice = () => (document.cookie.match(/(?:^|; )lapis_consent=([01])/) || [])[1];
        const release = () => {
            document.querySelectorAll('template[data-lapis-consent-content]').forEach((held) => {
                const content = held.content.cloneNode(true);
                content.querySelectorAll('script').forEach((old) => {
                    const script = document.createElement('script');
                    for (const attribute of old.attributes) script.setAttribute(attribute.name, attribute.value);
                    script.textContent = old.textContent;
                    old.replaceWith(script);
                });
                held.replaceWith(content);
            });
            document.querySelectorAll('[data-lapis-consent-placeholder]').forEach((placeholder) => placeholder.remove());
        };
        const hideBanner = () => {
            banner.hidden = true;
            if (trigger && trigger.isConnected) trigger.focus();
            trigger = null;
        };
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-lapis-consent], [data-lapis-consent-change]');
            if (!button) return;
            if (button.hasAttribute('data-lapis-consent-change')) {
                trigger = button;
                banner.tabIndex = -1;
                banner.hidden = false;
                (banner.querySelector('button') || banner).focus();
                return;
            }
            const before = choice();
            const yes = button.dataset.lapisConsent === '1';
            document.cookie = 'lapis_consent=' + (yes ? 1 : 0) + '; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            hideBanner();
            if (yes) release(); else if (before === '1') location.reload();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !banner.hidden && choice() !== undefined) hideBanner();
        });
        if (choice() === '1') release(); else if (choice() === undefined) banner.hidden = false;
    })();
    JS;
}
