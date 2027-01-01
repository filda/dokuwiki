<?php

namespace dokuwiki\Edit;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;

/**
 * Checks texts for spam
 */
class WordBlock
{
    /**
     * @param array<string, mixed>|null $userInfo
     */
    public function __construct(
        private readonly bool $enabled,
        private readonly string $editedText,
        private readonly Input $input,
        private readonly ?array $userInfo
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $TEXT, $PRE, $SUF, $SUM, $conf, $INFO, $INPUT;

        return new self(
            (bool)$conf['usewordblock'],
            "$PRE $TEXT $SUF $SUM",
            $INPUT,
            $INFO['userinfo'] ?? null
        );
    }

    /**
     * Spamcheck against wordlist
     *
     * Checks the wikitext against a list of blocked expressions
     * returns true if the text contains any bad words
     *
     * Triggers COMMON_WORDBLOCK_BLOCKED
     *
     *  Action Plugins can use this event to inspect the blocked data
     *  and gain information about the user who was blocked.
     *
     *  Event data:
     *    data['matches']  - array of matches
     *    data['userinfo'] - information about the blocked user
     *      [ip]           - ip address
     *      [user]         - username (if logged in)
     *      [mail]         - mail address (if logged in)
     *      [name]         - real name (if logged in)
     *
     * @param string $text - optional text to check, if not given the globals are used
     * @return bool         - true if a spam word was found
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Michael Klier <chi@chimeric.de>
     *
     */
    public function isBlocked($text = '')
    {
        if (!$this->enabled) return false;

        if (!$text) $text = $this->editedText;

        // we prepare the text a tiny bit to prevent spammers circumventing URL checks
        // phpcs:disable Generic.Files.LineLength.TooLong
        $text = preg_replace(
            '!(\b)(www\.[\w.:?\-;,]+?\.[\w.:?\-;,]+?[\w/\#~:.?+=&%@\!\-.:?\-;,]+?)([.:?\-;,]*[^\w/\#~:.?+=&%@\!\-.:?\-;,])!i',
            '\1http://\2 \2\3',
            $text
        );
        // phpcs:enable

        $wordblocks = getWordblocks();
        // read file in chunks of 200 - this should work around the
        // MAX_PATTERN_SIZE in modern PCRE
        $chunksize = 200;

        while ($blocks = array_splice($wordblocks, 0, $chunksize)) {
            $re = [];
            // build regexp from blocks
            foreach ($blocks as $block) {
                $block = preg_replace('/#.*$/', '', $block);
                $block = trim((string)$block);
                if (empty($block)) continue;
                $re[] = $block;
            }
            if (count($re) && preg_match('#(' . implode('|', $re) . ')#si', $text, $matches)) {
                // prepare event data
                $data = [];
                $data['matches'] = $matches;
                $data['userinfo']['ip'] = $this->input->server->str('REMOTE_ADDR');
                if ($this->input->server->str('REMOTE_USER')) {
                    $data['userinfo']['user'] = $this->input->server->str('REMOTE_USER');
                    $data['userinfo']['name'] = $this->userInfo['name'];
                    $data['userinfo']['mail'] = $this->userInfo['mail'];
                }
                $callback = static fn() => true;
                return Event::createAndTrigger('COMMON_WORDBLOCK_BLOCKED', $data, $callback, true);
            }
        }
        return false;
    }
}
