<?php

namespace dokuwiki\Config;

/**
 * The lists from the config files, such as acronyms or smileys
 */
class ConfigLists
{
    /**
     * returns a hash of acronyms
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     */
    public static function acronyms()
    {
        static $acronyms = null;
        if (!$acronyms) {
            $acronyms = ConfigCascade::retrieve('acronyms', 'confToHash');
            $acronyms = array_filter($acronyms, strlen(...));
        }
        return $acronyms;
    }

    /**
     * returns a hash of smileys
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     */
    public static function smileys()
    {
        static $smileys = null;
        if (!$smileys) {
            $smileys = ConfigCascade::retrieve('smileys', 'confToHash');
            $smileys = array_filter($smileys, strlen(...));
        }
        return $smileys;
    }

    /**
     * returns a hash of entities
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     */
    public static function entities()
    {
        static $entities = null;
        if (!$entities) {
            $entities = ConfigCascade::retrieve('entities', 'confToHash');
            $entities = array_filter($entities, strlen(...));
        }
        return $entities;
    }

    /**
     * returns a hash of interwikilinks
     *
     * @author Harry Fuecks <hfuecks@gmail.com>
     */
    public static function interwiki()
    {
        static $wikis = null;
        if (!$wikis) {
            $wikis = ConfigCascade::retrieve('interwiki', 'confToHash', [true]);
            $wikis = array_filter($wikis, strlen(...));

            //add sepecial case 'this'
            $wikis['this'] = DOKU_URL . '{NAME}';
        }
        return $wikis;
    }

    /**
     * returns array of wordblock patterns
     *
     */
    public static function wordblocks()
    {
        static $wordblocks = null;
        if (!$wordblocks) {
            $wordblocks = ConfigCascade::retrieve('wordblock', 'file', null, 'array_merge_with_removal');
        }
        return $wordblocks;
    }

    /**
     * Gets the list of configured schemes
     *
     * @return array the schemes
     */
    public static function schemes()
    {
        static $schemes = null;
        if (!$schemes) {
            $schemes = ConfigCascade::retrieve('scheme', 'file', null, 'array_merge_with_removal');
            $schemes = array_map(trim(...), $schemes);
            $schemes = preg_replace('/^#.*/', '', $schemes);
            $schemes = array_filter($schemes);
        }
        return $schemes;
    }
}
