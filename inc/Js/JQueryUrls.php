<?php

namespace dokuwiki\Js;

use dokuwiki\Extension\Event;

/**
 * Where the browser loads jQuery from
 */
class JQueryUrls
{
    /**
     * @param string $versionsFile the file with the versions of jQuery and jQuery UI
     * @param string $baseUrl the base URL of the wiki, with a trailing slash
     */
    public function __construct(protected readonly string $versionsFile, protected readonly string $baseUrl)
    {
    }

    public static function fromConfig(): self
    {
        return new self(DOKU_INC . 'lib/scripts/jquery/versions', DOKU_BASE);
    }

    /**
     * Returns the jquery script URLs
     *
     * @trigger CONFUTIL_CDN_SELECT
     * @return string[]
     */
    public function getUrls(): array
    {
        $versions = $this->readVersions();

        $src = [];
        $data = ['versions' => $versions, 'src' => &$src];
        $event = new Event('CONFUTIL_CDN_SELECT', $data);
        if ($event->advise_before()) {
            /** @var string[] $src the event handlers can change it */
            $src[] = $this->baseUrl . 'lib/exe/jquery.php?tseed=' . hash('sha256', implode('-', $versions));
        }
        $event->advise_after();

        /** @var string[] $src */
        return $src;
    }

    /**
     * @return array<string, string>
     */
    protected function readVersions(): array
    {
        $versions = [];
        foreach (file($this->versionsFile) ?: [] as $line) {
            $line = trim((string)preg_replace('/#.*$/', '', $line));
            if ($line === '') {
                continue;
            }
            [$key, $val] = sexplode('=', $line, 2, '');
            $versions[trim((string)$key)] = trim((string)$val);
        }
        return $versions;
    }
}
