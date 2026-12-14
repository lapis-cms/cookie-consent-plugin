<?php

declare(strict_types=1);

use Lapis\CookieConsent\Consent;

use function Tempest\Container\get;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('cookie-consent');
});

it('shows no banner while the site lists no services', function () {
    expect($this->visit('/')->assertOk()->body)->not->toContain('lapis-consent');
});

it('adds a hidden banner before </body> once a service is listed', function () {
    $this->settings([
        'consent_services' => [['name' => 'Google Analytics', 'purpose' => 'Statistics', 'cookies' => '_ga', 'policy' => 'https://policies.google.com/privacy']],
        'consent_text' => 'We use <b>cookies</b>.',
        'consent_page' => '/privacy',
    ]);

    $body = $this->visit('/')->assertOk()->body;

    expect($body)
        ->toMatch('#<section id="lapis-consent" class="lapis-consent"(?= [^>]*\bhidden\b)(?= [^>]*aria-label="Cookies")[^>]*>#')
        ->toMatch('#We use &lt;b&gt;cookies&lt;/b&gt;.\s+<a href="/privacy">More</a>#')
        ->toContain('data-lapis-consent="1">Accept</button>')
        ->toContain('data-lapis-consent="0">Decline</button>')
        ->toContain('@layer lapis-consent')
        ->toMatch('#</script>\s*</body>#');
});

it('holds content back until consent, with a banner even without services', function () {
    $body = $this->visit('/privacy')->assertOk()->body;

    expect($body)
        ->toMatch('#<template data-lapis-consent-content>\s*<script>window.analyticsLoaded = true;</script>\s*</template>#')
        ->toContain('The video needs cookies. <button type="button" data-lapis-consent="1">Accept</button>')
        ->toContain('id="lapis-consent"')
        ->toContain('This site uses no cookies from outside services.');
});

it('lists the services and their cookies', function () {
    $this->settings([
        'consent_services' => [
            ['name' => 'YouTube <i>', 'purpose' => 'Videos', 'cookies' => 'VISITOR_INFO1_LIVE, YSC', 'policy' => 'https://policies.google.com/privacy'],
            ['name' => 'Plausible', 'purpose' => 'Statistics', 'cookies' => 'none', 'policy' => ''],
            ['name' => '', 'purpose' => 'an empty row', 'cookies' => '', 'policy' => ''],
        ],
    ]);

    $body = $this->visit('/privacy')->assertOk()->body;

    expect($body)
        ->toContain('<a href="https://policies.google.com/privacy">YouTube &lt;i&gt;</a>')
        ->toContain('<span>Plausible</span>')
        ->toContain('VISITOR_INFO1_LIVE, YSC')
        ->not
        ->toContain('an empty row')
        ->toContain('data-lapis-consent-change>Change my choice</button>');
});

it('asks once, without a choice per category, while one category is in use', function () {
    $this->settings(['consent_services' => [['name' => 'Plausible', 'category' => 'analytics', 'purpose' => '', 'cookies' => '', 'policy' => '']]]);

    expect($this->visit('/')->assertOk()->body)
        ->toContain('data-lapis-consent="1">Accept</button>')
        ->not->toContain('<details class="lapis-consent-settings">')
        ->not->toContain('data-lapis-consent-save>');
});

it('offers a choice per category once two are in use', function () {
    $this->settings([
        'consent_services' => [
            ['name' => 'Plausible', 'category' => 'analytics', 'purpose' => '', 'cookies' => '', 'policy' => ''],
            ['name' => 'Meta Pixel', 'category' => 'marketing', 'purpose' => '', 'cookies' => '', 'policy' => ''],
        ],
    ]);

    expect($this->visit('/')->assertOk()->body)
        ->toMatch('#<details class="lapis-consent-settings">\s*<summary>Settings</summary>#')
        ->toMatch('#<label class="lapis-consent-category"><input type="checkbox" data-lapis-consent-category="analytics"> Analytics</label>#')
        ->toMatch('#<label class="lapis-consent-category"><input type="checkbox" data-lapis-consent-category="marketing"> Marketing</label>#')
        ->toContain('<button type="button" class="lapis-consent-button" data-lapis-consent-save>Save my choice</button>')
        ->toContain(':where(.lapis-consent-settings)')
        ->not->toContain('data-lapis-consent-category="external"');
});

it('holds content back per category, and finds what other plugins hold back', function () {
    $body = $this->visit('/categories')->assertOk()->body;

    expect($body)
        ->toMatch('#<template data-lapis-consent-content data-lapis-consent-category="analytics">\s*<script>window.statsLoaded = true;</script>\s*</template>#')
        ->toMatch(
            '#<p class="lapis-consent-placeholder" data-lapis-consent-placeholder data-lapis-consent-category="analytics">The statistics need cookies. <button type="button" data-lapis-consent="1">Accept</button>#',
        )
        // An unknown category is no category: external content.
        ->toMatch('#<template data-lapis-consent-content>\s*<script>window.externalLoaded = true;</script>\s*</template>#')
        ->toContain('<input type="checkbox" data-lapis-consent-category="analytics">')
        ->toContain('<input type="checkbox" data-lapis-consent-category="marketing">')
        ->toContain('<input type="checkbox" data-lapis-consent-category="external">');
});

it('knows the categories in use, in their order', function () {
    $this->settings([
        'consent_services' => [
            ['name' => 'YouTube', 'category' => 'nonsense', 'purpose' => '', 'cookies' => '', 'policy' => ''],
            ['name' => 'Plausible', 'category' => 'analytics', 'purpose' => '', 'cookies' => '', 'policy' => ''],
        ],
    ]);
    $consent = get(Consent::class);

    expect($consent->services()[0]['category'])
        ->toBe('external')
        ->and($consent->activeCategories('<template data-lapis-consent-content data-lapis-consent-category="marketing"></template>'))
        ->toBe(['analytics', 'marketing', 'external']);

    $this->settings(['consent_services' => []]);

    expect($consent->activeCategories(''))
        ->toBeEmpty()
        ->and($consent->activeCategories(
            '<template data-lapis-consent-content></template><template data-lapis-consent-content data-lapis-consent-category="analytics"></template>',
        ))
        ->toBe(['analytics', 'external']);
});

it('tells the page about the choice with a lapis:consent event', function () {
    expect($this->visit('/privacy')->assertOk()->body)
        ->toContain("new CustomEvent('lapis:consent'")
        ->toContain('accepted: !!(state.analytics || state.marketing || state.external)')
        ->toContain('[data-lapis-consent-save]');
});

it('lists the category of each service', function () {
    $this->settings([
        'consent_services' => [
            ['name' => 'Plausible', 'category' => 'analytics', 'purpose' => 'Statistics', 'cookies' => 'none', 'policy' => ''],
            ['name' => 'YouTube', 'purpose' => 'Videos', 'cookies' => 'YSC', 'policy' => ''],
        ],
    ]);

    expect($this->visit('/privacy')->assertOk()->body)
        ->toContain('<th scope="col">Category</th>')
        ->toMatch('#<span>Plausible</span>\s*</td>\s*<td>Analytics</td>#')
        ->toMatch('#<span>YouTube</span>\s*</td>\s*<td>External content</td>#');
});

it('leaves the More link out without a privacy page', function () {
    $this->settings(['consent_services' => [['name' => 'Analytics', 'purpose' => '', 'cookies' => '', 'policy' => '']]]);

    expect($this->visit('/')->assertOk()->body)->toContain('only if you accept them.')->not->toContain('>More</a>');
});
