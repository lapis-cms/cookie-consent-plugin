# Lapis cookie consent

Ask visitors to accept or decline cookies on your [Lapis CMS](https://lapis-cms.dev) site. One choice covers all listed services. Wrap each script or embed that requires consent in `<x-consent>` so it waits for approval.

```bash
composer require lapis/cookie-consent
```

## 1. List the services

Open **Settings → Cookie consent**. Add each external service, such as YouTube or Google Analytics. For each one, explain its purpose, list its cookies and link to its privacy policy.

Once you list a service, the banner applies to every page. You can edit the banner text and add a link to your privacy page in the same settings.

## 2. Hold back what needs consent

```html
<x-consent>
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXX"></script>
</x-consent>

<x-consent placeholder="The video needs cookies from YouTube.">
    <iframe src="https://www.youtube-nocookie.com/embed/…"></iframe>
</x-consent>
```

The content is a `<template>` until the visitor accepts, so nothing loads or runs before. With a `placeholder`, that text and an Accept button show in its place. A page with `<x-consent>` gets the banner even if the list is empty.

## 3. The privacy page

```html
<x-cookie-list />
```

A table of the services and their cookies, and a "Change my choice" button that opens the banner again.

## How it works

The choice is one cookie, `lapis_consent` (`1` or `0`, for a year), set and read in the browser, with no server call, so pages stay in the page cache. Declining is one click, like accepting. Withdrawing consent reloads the page, since loaded scripts cannot be taken back. Cookies an outside service has already set stay in the browser: they belong to its domain.

Its script is inline: a site with its own Content-Security-Policy needs `'unsafe-inline'` in `script-src` (or a hash of the script). The plugin includes English and Hungarian translations. To change the wording, override `cookie_consent.*` in `app/localization.<locale>.yml`.

## Its look

The banner has the site's font and the browser's default colours. Three ways to change it:

1. **Variables**, anywhere in the site's CSS, `:root` too:

   ```css
   :root {
       --lapis-consent-background: #fff8ef;
       --lapis-consent-button-background: #8a4b16;
       --lapis-consent-button-color: #fff;
   }
   ```

   `background`, `color`, `border`, `radius`, `shadow`, `padding`, `width`, `offset` (from the window's edges), `font`, `gap`, `button-background`, `button-color`, `button-border`, `button-radius`, `button-padding`, each as `--lapis-consent-…`.

2. **Plain rules.** The plugin's styles sit in `@layer lapis-consent` behind `:where()`, so any rule of the site wins, whatever its specificity: `.lapis-consent { inset: auto 0 0; max-width: none; }` makes it a full-width bar. The classes: `.lapis-consent`, `.lapis-consent-text`, `.lapis-consent-buttons`, `.lapis-consent-button`, `.lapis-consent-placeholder`.

3. **Replace the components.** Create `components/x-consent-style.view.php` for custom styles. Leave that file empty to remove the plugin styles. For custom HTML, create `components/x-consent-banner.view.php`. Keep `id="lapis-consent"` and `hidden` on the banner. The script needs two buttons with `data-lapis-consent="1"` and `data-lapis-consent="0"`.

There are no categories (statistics, marketing) to choose one by one: one choice covers every listed service.
