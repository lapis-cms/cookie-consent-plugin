<?php
/**
 * The cookie banner. A site's own components/x-consent-banner.view.php
 * replaces it; keep id="lapis-consent", hidden, and the two buttons with
 * data-lapis-consent="1" and "0": the plugin's script drives those.
 * The look alone: components/x-consent-style.view.php (see that file).
 */
$__consent = \Tempest\Container\get(\Lapis\CookieConsent\Consent::class);
?>
<section id="lapis-consent" class="lapis-consent" :aria-label="\Tempest\Intl\translate('cookie_consent.banner_label')" hidden>
    <p class="lapis-consent-text">{{ $__consent->text() }} <a :if="'' !== $__consent->page()" :href="$__consent->page()">{{ \Tempest\Intl\translate('cookie_consent.more') }}</a></p>
    <div class="lapis-consent-buttons">
        <button type="button" class="lapis-consent-button" data-lapis-consent="1">{{ \Tempest\Intl\translate('cookie_consent.accept') }}</button>
        <button type="button" class="lapis-consent-button" data-lapis-consent="0">{{ \Tempest\Intl\translate('cookie_consent.decline') }}</button>
    </div>
</section>
<x-consent-style />
