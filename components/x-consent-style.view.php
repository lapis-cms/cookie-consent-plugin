<?php
/**
 * The look of the banner and of <x-consent>'s placeholder. Three ways to change it:
 *
 * 1. Variables, anywhere in the site's CSS (:root too):
 *      :root { --lapis-consent-background: #fff8ef; --lapis-consent-button-background: #8a4b16; }
 * 2. Plain rules: these sit in @layer lapis-consent behind :where(), so any
 *    rule of the site wins, whatever its specificity:
 *      .lapis-consent { inset: auto 0 0; max-width: none; }
 * 3. Replace it: a site's components/x-consent-style.view.php takes this
 *    one's place (an empty file: no styles from the plugin at all).
 *
 * The variables (with their defaults): background (Canvas), color (CanvasText),
 * border (1px solid), radius (.5rem), shadow, padding (1rem 1.25rem),
 * width (36rem), offset (1rem, from the window's edges), font (inherit),
 * gap (.5rem), button-background (CanvasText), button-color (Canvas),
 * button-border (1px solid CanvasText), button-radius (.25rem),
 * button-padding (.5rem 1rem).
 */
?>
<style>
@layer lapis-consent {
    :where(.lapis-consent) {
        position: fixed;
        inset: auto var(--lapis-consent-offset, 1rem) var(--lapis-consent-offset, 1rem);
        z-index: 2147482900;
        box-sizing: border-box;
        max-width: var(--lapis-consent-width, 36rem);
        margin-inline: auto;
        padding: var(--lapis-consent-padding, 1rem 1.25rem);
        background: var(--lapis-consent-background, Canvas);
        color: var(--lapis-consent-color, CanvasText);
        border: var(--lapis-consent-border, 1px solid);
        border-radius: var(--lapis-consent-radius, .5rem);
        box-shadow: var(--lapis-consent-shadow, 0 .5rem 2rem rgb(0 0 0 / .15));
        font: var(--lapis-consent-font, inherit);
    }
    :where(.lapis-consent-text) { margin: 0 0 .75rem; }
    :where(.lapis-consent-text a) { color: inherit; }
    :where(.lapis-consent-buttons) { display: flex; flex-wrap: wrap; gap: var(--lapis-consent-gap, .5rem); }
    /* Accept and decline look the same: declining is as easy as accepting. */
    :where(.lapis-consent-button, .lapis-consent-placeholder button) {
        padding: var(--lapis-consent-button-padding, .5rem 1rem);
        background: var(--lapis-consent-button-background, CanvasText);
        color: var(--lapis-consent-button-color, Canvas);
        border: var(--lapis-consent-button-border, 1px solid CanvasText);
        border-radius: var(--lapis-consent-button-radius, .25rem);
        font: inherit;
        cursor: pointer;
    }
    :where(.lapis-consent-button, .lapis-consent-placeholder button, .lapis-consent a):focus-visible {
        outline: 2px solid currentColor;
        outline-offset: 2px;
    }
    :where(.lapis-consent-settings) { margin-top: .75rem; }
    :where(.lapis-consent-settings summary) { cursor: pointer; }
    :where(.lapis-consent-category) { display: flex; align-items: center; gap: var(--lapis-consent-gap, .5rem); margin-block: .5rem; }
    :where(.lapis-consent-settings summary, .lapis-consent-category input):focus-visible {
        outline: 2px solid currentColor;
        outline-offset: 2px;
    }
    :where(.lapis-consent-placeholder) {
        padding: var(--lapis-consent-padding, 1rem 1.25rem);
        background: var(--lapis-consent-background, Canvas);
        color: var(--lapis-consent-color, CanvasText);
        border: var(--lapis-consent-border, 1px solid);
        border-radius: var(--lapis-consent-radius, .5rem);
    }
    :where(.cookie-list-table) {
        overflow-x: auto;
    }
}
/* Outside the layer: a site's display rule must not show a hidden banner. */
#lapis-consent[hidden] { display: none !important; }
</style>
