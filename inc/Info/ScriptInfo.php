<?php

namespace dokuwiki\Info;

/**
 * State of the page for the scripts in the browser
 */
class ScriptInfo
{
    /**
     * @param array<string, mixed>|null $info
     */
    public function __construct(
        private readonly ?string $page,
        private readonly ?array $info,
        private readonly mixed $action
    ) {
    }

    public static function fromRequest(): self
    {
        global $ID, $INFO, $ACT;

        return new self($ID, $INFO, $ACT);
    }

    /**
     * Initialize and/or fill global $JSINFO with some basic info to be given to javascript
     */
    public function fill()
    {
        global $JSINFO;

        if (!is_array($JSINFO)) {
            $JSINFO = [];
        }
        //export minimal info to JS, plugins can add more
        $JSINFO['id'] = $this->page;
        $JSINFO['namespace'] = isset($this->info) ? (string)$this->info['namespace'] : '';
        $JSINFO['ACT'] = act_clean($this->action);
        $JSINFO['useHeadingNavigation'] = (int)useHeading('navigation');
        $JSINFO['useHeadingContent'] = (int)useHeading('content');
    }
}
