<?php

declare(strict_types=1);

namespace Lapis\CookieConsent;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Lapis\Settings\Fields\Rows;
use Lapis\Settings\Fields\Select;
use Lapis\Settings\Fields\Text;
use Lapis\Settings\Fields\Textarea;
use Lapis\Settings\Fields\Url;
use Override;

/**
 * Cookie consent, as simple as it gets: the site's outside services are
 * listed once (Settings → Cookie consent), each in a category (analytics,
 * marketing, external content), the banner asks once, accept or decline
 * (or per category, when a page has two or more), and <x-consent> holds back
 * scripts and embeds until accepted.
 * <x-cookie-list /> lists the services, for the privacy page.
 */
final class CookieConsentPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'cookie-consent';
    }

    /** Its name in `./lapis plugins`, and the group of its settings. */
    #[Override]
    public function title(): string
    {
        return 'Cookie consent';
    }

    /** The settings: the services, the banner's text and the privacy page. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->settings([
            'consent_services' => new Rows('cookie_consent.services', help: 'cookie_consent.services_help', fields: [
                'name' => new Text('cookie_consent.service'),
                'category' => new Select('cookie_consent.category', default: Consent::DEFAULT_CATEGORY, options: [
                    'analytics' => 'Analytics',
                    'marketing' => 'Marketing',
                    'external' => 'External content',
                ]),
                'purpose' => new Text('cookie_consent.purpose'),
                'cookies' => new Text('cookie_consent.cookies'),
                'policy' => new Url('cookie_consent.policy'),
            ]),
            'consent_text' => new Textarea('cookie_consent.text_label', help: 'cookie_consent.text_help'),
            'consent_page' => new Url('cookie_consent.page_label', help: 'cookie_consent.page_help'),
        ]);
    }
}
