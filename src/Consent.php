<?php

declare(strict_types=1);

namespace Lapis\CookieConsent;

use Lapis\Settings\Settings;
use Tempest\View\GenericView;
use Tempest\View\ViewRenderer;

use function array_column;
use function array_intersect;
use function array_map;
use function array_values;
use function in_array;
use function is_array;
use function is_string;
use function preg_match_all;
use function str_contains;
use function Tempest\Intl\translate;
use function trim;

/**
 * The banner and what it knows. The choice is a cookie, lapis_consent=1|0 or
 * the accepted categories (analytics,external), set and read in the browser
 * only, so pages stay in the page cache.
 */
final readonly class Consent
{
    /** The attribute <x-consent> puts on the content it holds back. */
    public const string HELD = 'data-lapis-consent-content';

    /** The categories a service or held content belongs to, in the banner's order. */
    public const array CATEGORIES = ['analytics', 'marketing', 'external'];

    /** The category of a service or held content that names none (or an unknown one). */
    public const string DEFAULT_CATEGORY = 'external';

    /** The settings the services and texts are in, and the views the banner is rendered with. */
    public function __construct(
        private Settings $settings,
        private ViewRenderer $views,
    ) {}

    /** @return list<array{name: string, category: string, purpose: string, cookies: string, policy: string}> the services with a name */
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
                'category' => self::category($row['category'] ?? null),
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

    /**
     * The categories in use: the services', and those of the content the page holds back.
     *
     * @return list<string> in the order of self::CATEGORIES
     */
    public function activeCategories(string $html): array
    {
        // Each held <template>'s category, '' (the default) where it names none.
        $held = [];
        preg_match_all('/<template\b(?=[^>]*\b' . self::HELD . '\b)(?=(?:[^>]*\bdata-lapis-consent-category="([^"]*)")?)/i', $html, $held);
        $used = [...array_column($this->services(), 'category'), ...array_map(self::category(...), $held[1] ?? [])];

        return array_values(array_intersect(self::CATEGORIES, $used));
    }

    /**
     * The banner (<x-consent-banner />, which a site's own component replaces) and the script that drives it.
     * The banner sees $activeCategories: with two or more, it offers a choice per category.
     */
    public function banner(string $html = ''): string
    {
        $view = new GenericView(__DIR__ . '/../components/banner.view.php', ['activeCategories' => $this->activeCategories($html)]);

        return $this->views->render($view) . '<script>' . self::JS . '</script>' . "\n";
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

    /** A category, or self::DEFAULT_CATEGORY for anything else. */
    private static function category(mixed $value): string
    {
        $category = self::string($value);

        return in_array($category, self::CATEGORIES, strict: true) ? $category : self::DEFAULT_CATEGORY;
    }

    /** A setting as trimmed text ('' for anything else). */
    private static function string(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * Shows the banner until a choice is made; puts the accepted categories'
     * <x-consent> content into the page (its scripts made anew, so they run)
     * and tells the page with a lapis:consent event. Withdrawing a category
     * reloads the page, as loaded scripts cannot be taken back.
     */
    private const string JS = <<<'JS'
    (() => {
        const banner = document.getElementById('lapis-consent');
        if (!banner) return;
        const categories = ['analytics', 'marketing', 'external'];
        let trigger = null;
        const all = (value) => Object.fromEntries(categories.map((category) => [category, value]));
        const choice = () => {
            const value = (document.cookie.match(/(?:^|; )lapis_consent=([^;]*)/) || [])[1];
            if (value === undefined) return null;
            if (value === '1' || value === '0') return all(value === '1');
            const accepted = decodeURIComponent(value).split(',');
            return Object.fromEntries(categories.map((category) => [category, accepted.includes(category)]));
        };
        const save = (state) => {
            const accepted = categories.filter((category) => state[category]);
            const value = accepted.length === categories.length ? '1' : (accepted.length === 0 ? '0' : accepted.join(','));
            document.cookie = 'lapis_consent=' + value + '; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        };
        const category = (element) => element.dataset.lapisConsentCategory || 'external';
        const release = (state) => {
            document.querySelectorAll('template[data-lapis-consent-content]').forEach((held) => {
                if (!state[category(held)]) return;
                const content = held.content.cloneNode(true);
                content.querySelectorAll('script').forEach((old) => {
                    const script = document.createElement('script');
                    for (const attribute of old.attributes) script.setAttribute(attribute.name, attribute.value);
                    script.textContent = old.textContent;
                    old.replaceWith(script);
                });
                held.replaceWith(content);
            });
            document.querySelectorAll('[data-lapis-consent-placeholder]').forEach((placeholder) => {
                if (state[category(placeholder)]) placeholder.remove();
            });
        };
        const notify = (state, initial) => window.dispatchEvent(new CustomEvent('lapis:consent', { detail: {
            analytics: !!state.analytics,
            marketing: !!state.marketing,
            external: !!state.external,
            accepted: !!(state.analytics || state.marketing || state.external),
            initial,
        } }));
        const boxes = () => banner.querySelectorAll('input[data-lapis-consent-category]');
        const hideBanner = () => {
            banner.hidden = true;
            if (trigger && trigger.isConnected) trigger.focus();
            trigger = null;
        };
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-lapis-consent], [data-lapis-consent-change], [data-lapis-consent-save]');
            if (!button) return;
            if (button.hasAttribute('data-lapis-consent-change')) {
                const state = choice() || all(false);
                boxes().forEach((box) => { box.checked = !!state[category(box)]; });
                trigger = button;
                banner.tabIndex = -1;
                banner.hidden = false;
                (banner.querySelector('button') || banner).focus();
                return;
            }
            const before = choice() || all(false);
            let next = all(button.dataset.lapisConsent === '1');
            if (button.hasAttribute('data-lapis-consent-save')) {
                // Categories this page has no box for keep their earlier choice.
                next = { ...before };
                boxes().forEach((box) => { next[category(box)] = box.checked; });
            }
            save(next);
            hideBanner();
            if (categories.some((name) => before[name] && !next[name])) return location.reload();
            release(next);
            notify(next, false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !banner.hidden && choice() !== null) hideBanner();
        });
        const state = choice();
        if (state) {
            release(state);
            notify(state, true);
        } else banner.hidden = false;
    })();
    JS;
}
