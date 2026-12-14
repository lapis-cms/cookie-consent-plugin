<?php
/**
 * Holds back scripts and embeds until the visitor accepts cookies:
 *
 *   <x-consent category="analytics">
 *       <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXX"></script>
 *   </x-consent>
 *
 *   <x-consent placeholder="The map needs cookies from Google.">
 *       <iframe src="https://www.google.com/maps/embed?…"></iframe>
 *   </x-consent>
 *
 * With a placeholder, that text and an accept button show until then.
 * The category (analytics, marketing, external) is what the visitor accepts;
 * without one, it is external content.
 */

// Only real attributes: Tempest also exposes the page's variables.
$__placeholder = null;
$__category = null;
foreach ($attributes ?? [] as $__key => $__value) {
    if ('placeholder' === $__key) {
        $__placeholder = (string) $__value;
    }
    if ('category' === $__key && in_array((string) $__value, \Lapis\CookieConsent\Consent::CATEGORIES, true)) {
        $__category = (string) $__value;
    }
}
?>
<template :if="null !== $__category" data-lapis-consent-content :data-lapis-consent-category="$__category"><x-slot /></template>
<template :else data-lapis-consent-content><x-slot /></template>
<p :if="null !== $__placeholder" class="lapis-consent-placeholder" data-lapis-consent-placeholder :data-lapis-consent-category="$__category">{{ $__placeholder }} <button type="button" data-lapis-consent="1">{{ \Tempest\Intl\translate('cookie_consent.accept') }}</button></p>
