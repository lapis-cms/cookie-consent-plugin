<?php

declare(strict_types=1);

namespace Lapis\CookieConsent;

use Lapis\Events\PageRendered;
use Tempest\EventBus\EventHandler;
use Tempest\Support\Priority;

/** Late, so the content other plugins hold back (<template data-lapis-consent-content>) is in the page first. */
#[Priority(Priority::LOW)]
final readonly class AddConsentBanner
{
    /** What the banner shows, and whether a page needs it. */
    public function __construct(
        private Consent $consent,
    ) {}

    /** Adds the banner before the page's </body> when it needs one, after other plugins have held their content back. */
    #[EventHandler]
    public function __invoke(PageRendered $event): void
    {
        $wanted = $this->consent->wanted($event->html);

        if (! $wanted) {
            return;
        }

        $event->addToBody($this->consent->banner($event->html));
    }
}
