<?php

namespace dokuwiki\Config;

/**
 * The lists from the config files, such as acronyms or smileys
 */
class ConfigLists
{
    /**
     * @param string $wikiUrl the absolute URL of this wiki, with a trailing slash
     */
    public function __construct(protected readonly ConfigCascade $cascade, protected readonly string $wikiUrl)
    {
    }

    public static function fromConfig(): self
    {
        return new self(ConfigCascade::fromConfig(), DOKU_URL);
    }

    /**
     * returns a hash of acronyms
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     *
     * @return string[]
     */
    public function acronyms(): array
    {
        return $this->readHash('acronyms');
    }

    /**
     * returns a hash of smileys
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     *
     * @return string[]
     */
    public function smileys(): array
    {
        return $this->readHash('smileys');
    }

    /**
     * returns a hash of entities
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     *
     * @return string[]
     */
    public function entities(): array
    {
        return $this->readHash('entities');
    }

    /**
     * returns a hash of interwikilinks
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     *
     * @return string[]
     */
    public function interwiki(): array
    {
        $wikis = $this->readHash('interwiki', true);

        //add sepecial case 'this'
        $wikis['this'] = $this->wikiUrl . '{NAME}';
        return $wikis;
    }

    /**
     * returns array of wordblock patterns
     *
     * @return string[]
     */
    public function wordblocks(): array
    {
        return $this->readLines('wordblock');
    }

    /**
     * Gets the list of configured schemes
     *
     * @return string[] the schemes
     */
    public function schemes(): array
    {
        return array_filter(
            $this->readLines('scheme'),
            static fn(string $line): bool => $line && !str_starts_with($line, '#')
        );
    }

    /**
     * @return string[]
     */
    protected function readHash(string $type, bool $lower = false): array
    {
        return array_filter(
            $this->cascade->retrieve($type, ConfigReader::readHash(...), [$lower]),
            static fn(string $value): bool => $value !== ''
        );
    }

    /**
     * @return string[]
     */
    protected function readLines(string $type): array
    {
        return $this->cascade->retrieve(
            $type,
            static fn(string $file): array => file($file) ?: [],
            [],
            ConfigReader::mergeWithRemoval(...)
        );
    }
}
