<?php
/**
 * The outside services and their cookies (Settings → Cookie consent), and a
 * button to change the choice. For the privacy page:
 *
 *   <x-cookie-list />
 */
$__services = \Tempest\Container\get(\Lapis\CookieConsent\Consent::class)->services();
?>
<div class="cookie-list">
    <div class="cookie-list-table" :if="[] !== $__services">
        <table>
            <thead><tr>
                <th scope="col">{{ \Tempest\Intl\translate('cookie_consent.service') }}</th>
                <th scope="col">{{ \Tempest\Intl\translate('cookie_consent.category') }}</th>
                <th scope="col">{{ \Tempest\Intl\translate('cookie_consent.purpose') }}</th>
                <th scope="col">{{ \Tempest\Intl\translate('cookie_consent.cookies') }}</th>
            </tr></thead>
            <tbody>
                <tr :foreach="$__services as $__service">
                    <td><a :if="'' !== $__service['policy']" :href="$__service['policy']">{{ $__service['name'] }}</a><span :else>{{ $__service['name'] }}</span></td>
                    <td>{{ \Tempest\Intl\translate('cookie_consent.category_' . $__service['category']) }}</td>
                    <td>{{ $__service['purpose'] }}</td>
                    <td>{{ $__service['cookies'] }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p :else>{{ \Tempest\Intl\translate('cookie_consent.none') }}</p>
    <p>{{ \Tempest\Intl\translate('cookie_consent.own_cookie') }}</p>
    <button type="button" data-lapis-consent-change>{{ \Tempest\Intl\translate('cookie_consent.change') }}</button>
</div>
