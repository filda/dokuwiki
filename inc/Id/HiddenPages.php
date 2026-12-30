<?php

namespace dokuwiki\Id;

use dokuwiki\Extension\Event;

/**
 * Pages hidden by the option hidepages
 */
class HiddenPages
{
    /**
     * @param string $pattern matches the IDs of the hidden pages, no page is hidden when it is empty
     */
    public function __construct(protected readonly string $pattern)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;
        global $ACT;

        return new self($ACT == 'admin' || empty($conf['hidepages']) ? '' : (string)$conf['hidepages']);
    }

    /**
     * Checks a pageid against $conf['hidepages']
     *
     * @author Andreas Gohr <gohr@cosmocode.de>
     *
     * @trigger PAGEUTILS_ID_HIDEPAGE
     */
    public function isHidden(string $id): bool
    {
        $data = ['id' => $id, 'hidden' => false];
        Event::createAndTrigger('PAGEUTILS_ID_HIDEPAGE', $data, $this->check(...));
        /** @var array{id: string, hidden: bool} $data the event handlers can change it */
        return (bool)$data['hidden'];
    }

    /**
     * callback checks if page is hidden
     *
     * @param array{id: string, hidden: bool} $data event data
     */
    public function check(array &$data): void
    {
        if (!$data['hidden'] && $this->pattern && preg_match('/' . $this->pattern . '/ui', ':' . $data['id'])) {
            $data['hidden'] = true;
        }
    }
}
