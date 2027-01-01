<?php

/**
 * Common DokuWiki functions
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Auth\SecurityToken;
use dokuwiki\Edit\PageLock;
use dokuwiki\Edit\PageNotification;
use dokuwiki\Edit\PageSaver;
use dokuwiki\Edit\PageTemplate;
use dokuwiki\Edit\PageText;
use dokuwiki\Edit\WordBlock;
use dokuwiki\Extension\Event;
use dokuwiki\HTTP\Redirect;
use dokuwiki\Info\Breadcrumbs;
use dokuwiki\Info\HostNames;
use dokuwiki\Info\MediaInfo;
use dokuwiki\Info\PageInfo;
use dokuwiki\Info\ScriptInfo;
use dokuwiki\Info\UserInfo;
use dokuwiki\Ip;
use dokuwiki\Link\LicenseImage;
use dokuwiki\Link\UrlBuilder;
use dokuwiki\Link\UserLink;
use dokuwiki\PrefCookie;
use dokuwiki\Text\ByteSize;
use dokuwiki\Text\DateFormat;
use dokuwiki\Text\Markup;
use dokuwiki\Text\Strings;
use dokuwiki\Utf8\PhpString;

/**
 * Wrapper around htmlspecialchars()
 *
 * @param string $string the string being converted
 * @return string converted string
 * @author Andreas Gohr <andi@splitbrain.org>
 * @see    htmlspecialchars()
 *
 */
function hsc($string)
{
    return Strings::escape($string);
}

/**
 * A safer explode for fixed length lists
 *
 * This works just like explode(), but will always return the wanted number of elements.
 * If the $input string does not contain enough elements, the missing elements will be
 * filled up with the $default value. If the input string contains more elements, the last
 * one will NOT be split up and will still contain $separator
 *
 * @param string $separator The boundary string
 * @param string $string The input string
 * @param int $limit The number of expected elements
 * @param mixed $default The value to use when filling up missing elements
 * @return array
 * @see explode
 */
function sexplode($separator, $string, $limit, $default = null)
{
    return Strings::explode($separator, $string, $limit, $default);
}

/**
 * Checks if the given input is blank
 *
 * This is similar to empty() but will return false for "0".
 *
 * Please note: when you pass uninitialized variables, they will implicitly be created
 * with a NULL value without warning.
 *
 * To avoid this it's recommended to guard the call with isset like this:
 *
 * (isset($foo) && !blank($foo))
 * (!isset($foo) || blank($foo))
 *
 * @param $in
 * @param bool $trim Consider a string of whitespace to be blank
 * @return bool
 */
function blank(&$in, $trim = false)
{
    return Strings::isBlank($in, $trim);
}

/**
 * strips control characters (<32) from the given string
 *
 * @param string $string being stripped
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function stripctl($string)
{
    return Strings::stripControl($string);
}

/**
 * Return a secret token to be used for CSRF attack prevention
 *
 * @return  string empty when no user is logged in or the request has no session
 * @link    http://en.wikipedia.org/wiki/Cross-site_request_forgery
 * @link    http://christ1an.blogspot.com/2007/04/preventing-csrf-efficiently.html
 *
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
function getSecurityToken()
{
    return SecurityToken::fromRequest()->get();
}

/**
 * Check the secret CSRF token
 *
 * @param null|string $token security token or null to read it from request variable
 * @return bool success if the token matched
 */
function checkSecurityToken($token = null)
{
    return SecurityToken::fromRequest()->check($token);
}

/**
 * Print a hidden form field with a secret CSRF token
 *
 * @param bool $print if true print the field, otherwise html of the field is returned
 * @return string html of hidden form field
 * @author  Andreas Gohr <andi@splitbrain.org>
 *
 */
function formSecurityToken($print = true)
{
    return SecurityToken::fromRequest()->showField($print);
}

/**
 * Determine basic information for a request of $id
 *
 * @param string $id pageid
 * @param bool $htmlClient add info about whether is mobile browser
 * @return array with info for a request of $id
 *
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function basicinfo($id, $htmlClient = true)
{
    return UserInfo::fromRequest()->get($id, $htmlClient);
}

/**
 * Return info about the current document as associative
 * array.
 *
 * @return array with info about current document
 * @throws Exception
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function pageinfo()
{
    return PageInfo::fromRequest()->get();
}

/**
 * Initialize and/or fill global $JSINFO with some basic info to be given to javascript
 */
function jsinfo()
{
    ScriptInfo::fromRequest()->fill();
}

/**
 * Return information about the current media item as an associative array.
 *
 * @return array with info about current media item
 */
function mediainfo()
{
    return MediaInfo::fromRequest()->get();
}

/**
 * Build an string of URL parameters
 *
 * @see http_build_query()
 * @param array|object $params the data to encode
 * @param string $sep series of pairs are separated by this character
 * @return string query string
 *
 */
function buildURLparams($params, $sep = '&amp;')
{
    return UrlBuilder::buildParameters($params, $sep);
}

/**
 * Build an string of html tag attributes
 *
 * Skips keys starting with '_', values get HTML encoded
 *
 * @param array $params array with (attribute name-attribute value) pairs
 * @param bool $skipEmptyStrings skip empty string values?
 * @return string
 * @author Andreas Gohr
 *
 */
function buildAttributes($params, $skipEmptyStrings = false)
{
    return Markup::buildAttributes($params, $skipEmptyStrings);
}

/**
 * This builds the breadcrumb trail and returns it as array
 *
 * @return string[] with the data: array(pageid=>name, ... )
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function breadcrumbs()
{
    // we prepare the breadcrumbs early for quick session closing
    static $crumbs = null;
    if ($crumbs != null) return $crumbs;

    return $crumbs = Breadcrumbs::fromRequest()->get();
}

/**
 * Filter for page IDs
 *
 * This is run on a ID before it is outputted somewhere
 * currently used to replace the colon with something else
 * on Windows (non-IIS) systems and to have proper URL encoding
 *
 * See discussions at https://github.com/dokuwiki/dokuwiki/pull/84 and
 * https://github.com/dokuwiki/dokuwiki/pull/173 why we use a whitelist of
 * unaffected servers instead of blacklisting affected servers here.
 *
 * Urlencoding is ommitted when the second parameter is false
 *
 * @param string $id pageid being filtered
 * @param bool $ue apply urlencoding?
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function idfilter($id, $ue = true)
{
    return UrlBuilder::fromConfig()->encodeId($id, $ue);
}

/**
 * This builds a link to a wikipage
 *
 * It handles URL rewriting and adds additional parameters
 *
 * @param string $id page id, defaults to start page
 * @param string|array $urlParameters URL parameters, associative array recommended
 * @param bool $absolute request an absolute URL instead of relative
 * @param string $separator parameter separator
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function wl($id = '', $urlParameters = '', $absolute = false, $separator = '&amp;')
{
    return UrlBuilder::fromConfig()->getPageUrl($id, $urlParameters, $absolute, $separator);
}

/**
 * This builds a link to an alternate page format
 *
 * Handles URL rewriting if enabled. Follows the style of wl().
 *
 * @param string $id page id, defaults to start page
 * @param string $format the export renderer to use
 * @param string|array $urlParameters URL parameters, associative array recommended
 * @param bool $abs request an absolute URL instead of relative
 * @param string $sep parameter separator
 * @return string
 * @author Ben Coburn <btcoburn@silicodon.net>
 */
function exportlink($id = '', $format = 'raw', $urlParameters = '', $abs = false, $sep = '&amp;')
{
    return UrlBuilder::fromConfig()->getExportUrl($id, $format, $urlParameters, $abs, $sep);
}

/**
 * Build a link to a media file
 *
 * Will return a link to the detail page if $direct is false
 *
 * The $more parameter should always be given as array, the function then
 * will strip default parameters to produce even cleaner URLs
 *
 * @param string $id the media file id or URL
 * @param mixed $more string or array with additional parameters
 * @param bool $direct link to detail page if false
 * @param string $sep URL parameter separator
 * @param bool $abs Create an absolute URL
 * @return string
 */
function ml($id = '', $more = '', $direct = true, $sep = '&amp;', $abs = false)
{
    return UrlBuilder::fromConfig()->getMediaUrl($id, $more, $direct, $sep, $abs);
}

/**
 * Returns the URL to the DokuWiki base script
 *
 * Consider using wl() instead, unless you absoutely need the doku.php endpoint
 *
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function script()
{
    return UrlBuilder::getScript();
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
function checkwordblock($text = '')
{
    return WordBlock::fromRequest()->isBlocked($text);
}

/**
 * Return the IP of the client.
 *
 * The IP is sourced from, in order of preference:
 *
 *   - The custom IP header if $conf[client_ip_header] is set.
 *   - The X-Forwarded-For header if all the proxies are trusted by $conf[trustedproxies].
 *   - The TCP/IP connection remote address.
 *   - 0.0.0.0 if all else fails.
 *
 * The 'client_ip_header' config value should only be set if the header
 * is being added by the web server, otherwise it may be spoofed by the client.
 *
 * The 'trustedproxies' setting must not allow any IP, otherwise the X-Forwarded-For
 * may be spoofed by the client.
 *
 * @param bool $single If set only a single IP is returned.
 *
 * @return string Returns an IP address if 'single' is true, or a comma-separated list
 *                of IP addresses otherwise.
 * @author Zebra North <mrzebra@mrzebra.co.uk>
 *
 */
function clientIP($single = false)
{
    // Return the first IP in single mode, or all the IPs.
    return $single ? Ip::clientIp() : implode(',', Ip::clientIps());
}

/**
 * Check if the browser is on a mobile device
 *
 * Adapted from the example code at url below
 *
 * @link http://www.brainhandles.com/2007/10/15/detecting-mobile-browsers/#code
 *
 * @deprecated 2018-04-27 you probably want media queries instead anyway
 * @return bool if true, client is mobile browser; otherwise false
 */
function clientismobile()
{
    /* @var Input $INPUT */
    global $INPUT;

    if ($INPUT->server->has('HTTP_X_WAP_PROFILE')) return true;

    if (preg_match('/wap\.|\.wap/i', $INPUT->server->str('HTTP_ACCEPT'))) return true;

    if (!$INPUT->server->has('HTTP_USER_AGENT')) return false;

    $uamatches = implode(
        '|',
        [
            'midp', 'j2me', 'avantg', 'docomo', 'novarra', 'palmos', 'palmsource', '240x320', 'opwv',
            'chtml', 'pda', 'windows ce', 'mmp\/', 'blackberry', 'mib\/', 'symbian', 'wireless', 'nokia',
            'hand', 'mobi', 'phone', 'cdm', 'up\.b', 'audio', 'SIE\-', 'SEC\-', 'samsung', 'HTC', 'mot\-',
            'mitsu', 'sagem', 'sony', 'alcatel', 'lg', 'erics', 'vx', 'NEC', 'philips', 'mmm', 'xx',
            'panasonic', 'sharp', 'wap', 'sch', 'rover', 'pocket', 'benq', 'java', 'pt', 'pg', 'vox',
            'amoi', 'bird', 'compal', 'kg', 'voda', 'sany', 'kdd', 'dbt', 'sendo', 'sgh', 'gradi', 'jb',
            '\d\d\di', 'moto'
        ]
    );

    if (preg_match("/$uamatches/i", $INPUT->server->str('HTTP_USER_AGENT'))) return true;

    return false;
}

/**
 * check if a given link is interwiki link
 *
 * @param string $link the link, e.g. "wiki>page"
 * @return bool
 */
function link_isinterwiki($link)
{
    return UrlBuilder::isInterwiki($link);
}

/**
 * Convert one or more comma separated IPs to hostnames
 *
 * If $conf['dnslookups'] is disabled it simply returns the input string
 *
 * @param string $ips comma separated list of IP addresses
 * @return string a comma separated list of hostnames
 * @author Glen Harris <astfgl@iamnota.org>
 *
 */
function gethostsbyaddrs($ips)
{
    return HostNames::fromConfig()->get($ips);
}

/**
 * Checks if a given page is currently locked.
 *
 * removes stale lockfiles
 *
 * @param string $id page id
 * @return bool page is locked?
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function checklock($id)
{
    return PageLock::fromRequest()->getOwner($id);
}

/**
 * Lock a page for editing
 *
 * @param string $id page id to lock
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function lock($id)
{
    PageLock::fromRequest()->lock($id);
}

/**
 * Unlock a page if it was locked by the user
 *
 * @param string $id page id to unlock
 * @return bool true if a lock was removed
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function unlock($id)
{
    return PageLock::fromRequest()->unlock($id);
}

/**
 * convert line ending to unix format
 *
 * also makes sure the given text is valid UTF-8
 *
 * @param string $text
 * @return string
 * @see    formText() for 2crlf conversion
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function cleanText($text)
{
    return Strings::clean($text);
}

/**
 * Prepares text for print in Webforms by encoding special chars.
 * It also converts line endings to Windows format which is
 * pseudo standard for webforms.
 *
 * @param string $text
 * @return string
 * @see    cleanText() for 2unix conversion
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function formText($text)
{
    return Strings::forForm($text);
}

/**
 * Returns the specified local text in raw format
 *
 * @param string $id page id
 * @param string $ext extension of file being read, default 'txt'
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function rawLocale($id, $ext = 'txt')
{
    return io_readFile(localeFN($id, $ext));
}

/**
 * Returns the raw WikiText
 *
 * @param string $id page id
 * @param string|int $rev timestamp when a revision of wikitext is desired
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function rawWiki($id, $rev = '')
{
    return io_readWikiPage(wikiFN($id, $rev), $id, $rev);
}

/**
 * Returns the pagetemplate contents for the ID's namespace
 *
 * @triggers COMMON_PAGETPL_LOAD
 * @param string $id the id of the page to be created
 * @return string parsed pagetemplate content
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function pageTemplate($id)
{
    return PageTemplate::fromRequest()->get($id);
}

/**
 * Performs common page template replacements
 * This works on data from COMMON_PAGETPL_LOAD
 *
 * @param array $data array with event data
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function parsePageTemplate(&$data)
{
    return PageTemplate::fromRequest()->parse($data);
}

/**
 * Returns the raw Wiki Text in three slices.
 *
 * The range parameter needs to have the form "from-to"
 * and gives the range of the section in bytes - no
 * UTF-8 awareness is needed.
 * The returned order is prefix, section and suffix.
 *
 * @param string $range in form "from-to"
 * @param string $id page id
 * @param string $rev optional, the revision timestamp
 * @return string[] with three slices
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function rawWikiSlices($range, $id, $rev = '')
{
    return PageText::getSlices($range, $id, $rev);
}

/**
 * Joins wiki text slices
 *
 * function to join the text slices.
 * When the pretty parameter is set to true it adds additional empty
 * lines between sections if needed (used on saving).
 *
 * @param string $pre prefix
 * @param string $text text in the middle
 * @param string $suf suffix
 * @param bool $pretty add additional empty lines between sections
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function con($pre, $text, $suf, $pretty = false)
{
    return PageText::join($pre, $text, $suf, $pretty);
}

/**
 * Saves a wikitext by calling io_writeWikiPage.
 * Also directs changelog and attic updates.
 *
 * @param string $id page id
 * @param string $text wikitext being saved
 * @param string $summary summary of text update
 * @param bool $minor mark this saved version as minor update
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Ben Coburn <btcoburn@silicodon.net>
 *
 */
function saveWikiText($id, $text, $summary, $minor = false)
{
    PageSaver::save($id, $text, $summary, $minor);
}

/**
 * Sends a notify mail on page change or registration
 *
 * @param string $id The changed page
 * @param string $who Who to notify (admin|subscribers|register)
 * @param int|string $rev Old page revision
 * @param string $summary What changed
 * @param boolean $minor Is this a minor edit?
 * @param string[] $replace Additional string substitutions, @KEY@ to be replaced by value
 * @param int|string $current_rev New page revision
 * @return bool
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function notify($id, $who, $rev = '', $summary = '', $minor = false, $replace = [], $current_rev = false)
{
    return PageNotification::fromRequest()->send($id, $who, $rev, $summary, $minor, $replace, $current_rev);
}

/**
 * extracts the query from a search engine referrer
 *
 * @return array|string
 * @author Todd Augsburger <todd@rollerorgans.com>
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function getGoogleQuery()
{
    /* @var Input $INPUT */
    global $INPUT;

    if (!$INPUT->server->has('HTTP_REFERER')) {
        return '';
    }
    $url = parse_url($INPUT->server->str('HTTP_REFERER'));

    // only handle common SEs
    if (!array_key_exists('host', $url)) return '';
    if (!preg_match('/(google|bing|yahoo|ask|duckduckgo|babylon|aol|yandex)/', $url['host'])) return '';

    $query = [];
    if (!array_key_exists('query', $url)) return '';
    parse_str($url['query'], $query);

    $q = '';
    if (isset($query['q'])) {
        $q = $query['q'];
    } elseif (isset($query['p'])) {
        $q = $query['p'];
    } elseif (isset($query['query'])) {
        $q = $query['query'];
    }
    $q = trim($q);

    if (!$q) return '';
    // ignore if query includes a full URL
    if (str_contains($q, '//')) return '';
    $q = preg_split('/[\s\'"\\\\`()\]\[?:!\.{};,#+*<>\\/]+/', $q, -1, PREG_SPLIT_NO_EMPTY);
    return $q;
}

/**
 * Return the human readable size of a file
 *
 * @param int $size A file size
 * @param int $dec A number of decimal places
 * @return string human readable size
 *
 * @author      Martin Benjamin <b.martin@cybernet.ch>
 * @author      Aidan Lister <aidan@php.net>
 * @version     1.0.0
 */
function filesize_h($size, $dec = 1)
{
    return ByteSize::format($size, $dec);
}

/**
 * Return the given timestamp as human readable, fuzzy age
 *
 * @param int $dt timestamp
 * @return string
 * @author Andreas Gohr <gohr@cosmocode.de>
 *
 */
function datetime_h($dt)
{
    return DateFormat::getAge($dt);
}

/**
 * Wraps around strftime but provides support for fuzzy dates
 *
 * The format default to $conf['dformat']. It is passed to
 * strftime - %f can be used to get the value from datetime_h()
 *
 * @param int|null $dt timestamp when given, null will take current timestamp
 * @param string $format empty default to $conf['dformat'], or provide format as recognized by strftime()
 * @return string
 * @author Andreas Gohr <gohr@cosmocode.de>
 *
 * @see datetime_h
 */
function dformat($dt = null, $format = '')
{
    return DateFormat::fromConfig()->format($dt, $format);
}

/**
 * Formats a timestamp as ISO 8601 date
 *
 * @param int $int_date current date in UNIX timestamp
 * @return string
 * @author <ungu at terong dot com>
 * @link http://php.net/manual/en/function.date.php#54072
 *
 */
function date_iso8601($int_date)
{
    return DateFormat::toIso8601($int_date);
}

/**
 * Removes quoting backslashes
 *
 * @param string $string
 * @param string $char backslashed character
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function unslash($string, $char = "'")
{
    return Strings::unslash($string, $char);
}

/**
 * Convert php.ini shorthands to byte
 *
 * On 32 bit systems values >= 2GB will fail!
 *
 * -1 (infinite size) will be reported as -1
 *
 * @link   https://www.php.net/manual/en/faq.using.php#faq.using.shorthandbytes
 * @param string $value PHP size shorthand
 * @return int
 */
function php_to_byte($value)
{
    return ByteSize::parse($value);
}

/**
 * Wrapper around preg_quote adding the default delimiter
 *
 * @param string $string
 * @return string
 */
function preg_quote_cb($string)
{
    return Strings::quotePattern($string);
}

/**
 * Shorten a given string by removing data from the middle
 *
 * You can give the string in two parts, the first part $keep
 * will never be shortened. The second part $short will be cut
 * in the middle to shorten but only if at least $min chars are
 * left to display it. Otherwise it will be left off.
 *
 * @param string $keep the part to keep
 * @param string $short the part to shorten
 * @param int $max maximum chars you want for the whole string
 * @param int $min minimum number of chars to have left for middle shortening
 * @param string $char the shortening character to use
 * @return string
 */
function shorten($keep, $short, $max, $min = 9, $char = '…')
{
    return Strings::shorten($keep, $short, $max, $min, $char);
}

/**
 * Return the users real name or e-mail address for use
 * in page footer and recent changes pages
 *
 * @param string|null $username or null when currently logged-in user should be used
 * @param bool $textonly true returns only plain text, true allows returning html
 * @return string html or plain text(not escaped) of formatted user name
 *
 * @author Andy Webber <dokuwiki AT andywebber DOT com>
 */
function editorinfo($username, $textonly = false)
{
    return UserLink::fromRequest()->getEditor($username, $textonly);
}

/**
 * Returns users realname w/o link
 *
 * @param string|null $username or null when currently logged-in user should be used
 * @param bool $textonly true returns only plain text, true allows returning html
 * @return string html or plain text(not escaped) of formatted user name
 *
 * @triggers COMMON_USER_LINK
 */
function userlink($username = null, $textonly = false)
{
    return UserLink::fromRequest()->get($username, $textonly);
}

/**
 * Returns the path to a image file for the currently chosen license.
 * When no image exists, returns an empty string
 *
 * @param string $type - type of image 'badge' or 'button'
 * @return string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function license_img($type)
{
    return LicenseImage::fromConfig()->getPath($type);
}

/**
 * Checks if the given amount of memory is available
 *
 * If the memory_get_usage() function is not available the
 * function just assumes $bytes of already allocated memory
 *
 * @param int $mem Size of memory you want to allocate in bytes
 * @param int $bytes already allocated memory (see above)
 * @return bool
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @author Filip Oscadal <webmaster@illusionsoftworks.cz>
 */
function is_mem_available($mem, $bytes = 1_048_576)
{
    $limit = trim(ini_get('memory_limit'));
    if (empty($limit)) return true; // no limit set!
    if ($limit == -1) return true; // unlimited

    // parse limit to bytes
    $limit = php_to_byte($limit);

    // get used memory if possible
    if (function_exists('memory_get_usage')) {
        $used = memory_get_usage();
    } else {
        $used = $bytes;
    }

    if ($used + $mem > $limit) {
        return false;
    }

    return true;
}

/**
 * Send a HTTP redirect to the browser
 *
 * Works arround Microsoft IIS cookie sending bug. Exits the script.
 *
 * @link   http://support.microsoft.com/kb/q176113/
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @param string $url url being directed to
 */
function send_redirect($url)
{
    Redirect::fromRequest()->send($url);
}

/**
 * Read a preference from the DokuWiki cookie
 *
 * Consider using PrefCookie directly
 *
 * @param string $pref preference key
 * @param mixed $default value returned when preference not found
 * @return mixed preference value
 */
function get_doku_pref($pref, $default)
{
    return (new PrefCookie())->get($pref, $default);
}

/**
 * Add a preference to the DokuWiki cookie
 *
 * Remove it by setting $val to false.
 * Consider using PrefCookie directly
 *
 * @param string $pref preference key
 * @param string|false $val preference value
 */
function set_doku_pref($pref, $val)
{
    if ($val === false) {
        $val = null;
    } else {
        $val = (string) $val;
    }

    (new PrefCookie())->set($pref, $val);
}

/**
 * Strips source mapping declarations from given text #601
 *
 * @param string &$text reference to the CSS or JavaScript code to clean
 */
function stripsourcemaps(&$text)
{
    Markup::stripSourceMaps($text);
}

/**
 * Returns the contents of a given SVG file for embedding
 *
 * Inlining SVGs saves on HTTP requests and more importantly allows for styling them through
 * CSS. However it should used with small SVGs only. The $maxsize setting ensures only small
 * files are embedded.
 *
 * This strips unneeded headers, comments and newline. The result is not a vaild standalone SVG!
 *
 * @param string $file full path to the SVG file
 * @param int $maxsize maximum allowed size for the SVG to be embedded
 * @return string|false the SVG content, false if the file couldn't be loaded
 */
function inlineSVG($file, $maxsize = 2048)
{
    return Markup::inlineSvg($file, $maxsize);
}

//Setup VIM: ex: et ts=2 :
