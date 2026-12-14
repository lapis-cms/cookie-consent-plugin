<x-layout title="Categories">
    <h1>Categories</h1>
    <x-consent category="analytics" placeholder="The statistics need cookies.">
        <script>window.statsLoaded = true;</script>
    </x-consent>
    <x-consent category="nonsense">
        <script>window.externalLoaded = true;</script>
    </x-consent>
    <!-- As another plugin (lapis/marketing) puts it into the page. -->
    <template data-lapis-consent-content data-lapis-consent-category="marketing"><script>window.pixelLoaded = true;</script></template>
</x-layout>
