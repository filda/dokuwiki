<?php

/**
 * Utilities for collecting data from config files
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Harry Fuecks <hfuecks@gmail.com>
 */

/*
 * line prefix used to negate single value config items
 * (scheme.conf & stopwords.conf), e.g.
 * !gopher
 */

use dokuwiki\Config\ActionCheck;
use dokuwiki\Config\ConfigCascade;
use dokuwiki\Config\ConfigLists;
use dokuwiki\Config\ConfigReader;
use dokuwiki\Config\HeadingLinks;
use dokuwiki\Config\MimeTypes;
use dokuwiki\Config\Obfuscation;
use dokuwiki\Js\JQueryUrls;

const DOKU_CONF_NEGATION = '!';

/**
 * Returns the (known) extension and mimetype of a given filename
 *
 * If $knownonly is true (the default), then only known extensions
 * are returned.
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $file file name
 * @param bool   $knownonly
 * @return array with extension, mimetype and if it should be downloaded
 */
function mimetype($file, $knownonly = true)
{
    return (new MimeTypes(getMimeTypes()))->detect((string)$file, (bool)$knownonly);
}

/**
 * returns a hash of mimetypes
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @return string[]
 */
function getMimeTypes()
{
    static $mime = null;
    if (!$mime) {
        $mime = MimeTypes::fromConfig()->getAll();
    }
    return $mime;
}

/**
 * returns a hash of acronyms
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 *
 * @return string[]
 */
function getAcronyms()
{
    static $acronyms = null;
    if (!$acronyms) {
        $acronyms = ConfigLists::fromConfig()->acronyms();
    }
    return $acronyms;
}

/**
 * returns a hash of smileys
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 *
 * @return string[]
 */
function getSmileys()
{
    static $smileys = null;
    if (!$smileys) {
        $smileys = ConfigLists::fromConfig()->smileys();
    }
    return $smileys;
}

/**
 * returns a hash of entities
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 *
 * @return string[]
 */
function getEntities()
{
    static $entities = null;
    if (!$entities) {
        $entities = ConfigLists::fromConfig()->entities();
    }
    return $entities;
}

/**
 * returns a hash of interwikilinks
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 *
 * @return string[]
 */
function getInterwiki()
{
    static $wikis = null;
    if (!$wikis) {
        $wikis = ConfigLists::fromConfig()->interwiki();
    }
    return $wikis;
}

/**
 * Returns the jquery script URLs for the versions defined in lib/scripts/jquery/versions
 *
 * @trigger CONFUTIL_CDN_SELECT
 * @return string[]
 */
function getCdnUrls()
{
    return JQueryUrls::fromConfig()->getUrls();
}

/**
 * returns array of wordblock patterns
 *
 * @return string[]
 */
function getWordblocks()
{
    static $wordblocks = null;
    if (!$wordblocks) {
        $wordblocks = ConfigLists::fromConfig()->wordblocks();
    }
    return $wordblocks;
}

/**
 * Gets the list of configured schemes
 *
 * @return string[] the schemes
 */
function getSchemes()
{
    static $schemes = null;
    if (!$schemes) {
        $schemes = ConfigLists::fromConfig()->schemes();
    }
    return $schemes;
}

/**
 * Builds a hash from an array of lines
 *
 * If $lower is set to true all hash keys are converted to
 * lower case.
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Gina Haeussge <gina@foosel.net>
 *
 * @param string[]|null $lines
 * @param bool $lower
 *
 * @return string[]
 */
function linesToHash($lines, $lower = false)
{
    return ConfigReader::parseLines(is_array($lines) ? $lines : [], (bool)$lower);
}

/**
 * Builds a hash from a configfile
 *
 * If $lower is set to true all hash keys are converted to
 * lower case.
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Gina Haeussge <gina@foosel.net>
 *
 * @param string $file
 * @param bool $lower
 *
 * @return string[]
 */
function confToHash($file, $lower = false)
{
    return ConfigReader::readHash((string)$file, (bool)$lower);
}

/**
 * Read a json config file into an array
 *
 * @param string $file
 * @return mixed[]
 * @throws JsonException
 */
function jsonToArray($file)
{
    return ConfigReader::readJson((string)$file);
}

/**
 * Retrieve the requested configuration information
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 * @param  string   $type     the configuration settings to be read, must correspond to a key/array in $config_cascade
 * @param  callable $fn       the function used to process the configuration file into an array
 * @param  mixed[]|null $params optional additional params to pass to the callback
 * @param  callable $combine  the function used to combine arrays of values read from different configuration files;
 *                            the function takes two parameters,
 *                               $combined - the already read & merged configuration values
 *                               $new - array of config values from the config cascade file being currently processed
 *                            and returns an array of the merged configuration values.
 * @return mixed[]  configuration values
 */
function retrieveConfig($type, $fn, $params = null, $combine = 'array_merge')
{
    /** @var callable(string): mixed[] $fn */
    return ConfigCascade::fromConfig()->retrieve((string)$type, $fn, is_array($params) ? $params : [], $combine);
}

/**
 * Include the requested configuration information
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 * @param  string   $type     the configuration settings to be read, must correspond to a key/array in $config_cascade
 * @return string[]           list of files, default before local before protected
 */
function getConfigFiles($type)
{
    return ConfigCascade::fromConfig()->getFiles((string)$type);
}

/**
 * check if the given action was disabled in config
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @param string $action
 * @return bool true if enabled, false if disabled
 */
function actionOK($action)
{
    static $actions = null;
    if ($actions === null || defined('SIMPLE_TEST')) {
        $actions = ActionCheck::fromConfig();
    }
    return $actions->isEnabled((string)$action);
}

/**
 * check if headings should be used as link text for the specified link type
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 * @param   string|null  $linktype 'content'|'navigation', content applies to links in wiki text
 *                                                      navigation applies to all other links
 * @return  boolean             true if headings should be used for $linktype, false otherwise
 */
function useHeading($linktype)
{
    static $headingLinks = null;
    if ($headingLinks === null || defined('DOKU_UNITTEST')) {
        $headingLinks = HeadingLinks::fromConfig();
    }
    return $headingLinks->isEnabled((string)$linktype);
}

/**
 * obscure config data so information isn't plain text
 *
 * @param string       $str     data to be encoded
 * @param string|null  $code    encoding method, values: plain, base64, uuencode.
 * @return string               the encoded value
 */
function conf_encodeString($str, $code)
{
    return Obfuscation::encode((string)$str, (string)$code);
}

/**
 * return obscured data as plain text
 *
 * @param  string|null  $str   encoded data
 * @return string|false       plain text
 */
function conf_decodeString($str)
{
    return Obfuscation::decode((string)$str);
}

/**
 * array combination function to remove negated values (prefixed by !)
 *
 * @param  string[] $current
 * @param  string[] $new
 *
 * @return string[] the combined array, numeric keys reset
 */
function array_merge_with_removal($current, $new)
{
    return ConfigReader::mergeWithRemoval($current, $new);
}
//Setup VIM: ex: et ts=4 :
