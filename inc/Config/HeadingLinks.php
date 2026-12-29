<?php

namespace dokuwiki\Config;

/**
 * Where links use the first heading as their text
 */
class HeadingLinks
{
    /**
     * @param mixed $setting the option useheading: 'content', 'navigation', 1 for both or 0 for none
     */
    public function __construct(protected readonly mixed $setting)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self($conf['useheading'] ?? 0);
    }

    /**
     * check if headings should be used as link text for the specified link type
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param string $linkType 'content' applies to links in wiki text, 'navigation' applies to all other links
     */
    public function isEnabled(string $linkType): bool
    {
        if (empty($this->setting)) {
            return false;
        }
        if ($this->setting == 'content' || $this->setting == 'navigation') {
            // true is equal to both strings and has always meant content only
            return $linkType === ($this->setting == 'content' ? 'content' : 'navigation');
        }
        return $linkType === 'content' || $linkType === 'navigation';
    }
}
