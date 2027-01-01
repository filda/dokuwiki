<?php

namespace dokuwiki\Link;

use dokuwiki\Input\Input;

/**
 * Addresses of pages and media files
 */
class UrlBuilder
{
    public function __construct(
        private readonly int $rewrite,
        private readonly bool $useSlash,
        private readonly string $startPage,
        private readonly string $dateFormat,
        private readonly string $serverSoftware
    ) {
    }

    public static function fromConfig(): self
    {
        /** @var Input $INPUT */
        global $conf, $INPUT;

        return new self(
            (int)$conf['userewrite'],
            (bool)$conf['useslash'],
            $conf['start'],
            $conf['date_at_format'] ?? '',
            $INPUT->server->str('SERVER_SOFTWARE')
        );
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
    public static function buildParameters($params, $sep = '&amp;')
    {
        return http_build_query($params, '', $sep, PHP_QUERY_RFC3986);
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
    public function encodeId($id, $ue = true)
    {
        $id = (string)$id;

        if ($this->useSlash && $this->rewrite) {
            $id = strtr($id, ':', '/');
        } elseif (
            str_starts_with(strtoupper(PHP_OS), 'WIN') &&
            $this->rewrite &&
            !str_contains($this->serverSoftware, 'Microsoft-IIS')
        ) {
            $id = strtr($id, ':', ';');
        }
        if ($ue) {
            $id = rawurlencode($id);
            $id = str_replace('%3A', ':', $id); //keep as colon
            $id = str_replace('%3B', ';', $id); //keep as semicolon
            $id = str_replace('%2F', '/', $id); //keep as slash
        }
        return $id;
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
    public function getPageUrl($id = '', $urlParameters = '', $absolute = false, $separator = '&amp;')
    {
        if (is_array($urlParameters)) {
            if (isset($urlParameters['rev']) && !$urlParameters['rev']) unset($urlParameters['rev']);
            if (isset($urlParameters['at']) && $this->dateFormat) {
                $urlParameters['at'] = date($this->dateFormat, $urlParameters['at']);
            }
            $urlParameters = self::buildParameters($urlParameters, $separator);
        } else {
            $urlParameters = str_replace(',', $separator, $urlParameters);
        }
        if ($id === '') {
            $id = $this->startPage;
        }
        $id = $this->encodeId($id);
        if ($absolute) {
            $xlink = DOKU_URL;
        } else {
            $xlink = DOKU_BASE;
        }

        if ($this->rewrite == 2) {
            $xlink .= DOKU_SCRIPT . '/' . $id;
            if ($urlParameters) $xlink .= '?' . $urlParameters;
        } elseif ($this->rewrite) {
            $xlink .= $id;
            if ($urlParameters) $xlink .= '?' . $urlParameters;
        } elseif ($id !== '') {
            $xlink .= DOKU_SCRIPT . '?id=' . $id;
            if ($urlParameters) $xlink .= $separator . $urlParameters;
        } else {
            $xlink .= DOKU_SCRIPT;
            if ($urlParameters) $xlink .= '?' . $urlParameters;
        }

        return $xlink;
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
    public function getExportUrl($id = '', $format = 'raw', $urlParameters = '', $abs = false, $sep = '&amp;')
    {
        if (is_array($urlParameters)) {
            $urlParameters = self::buildParameters($urlParameters, $sep);
        } else {
            $urlParameters = str_replace(',', $sep, $urlParameters);
        }

        $format = rawurlencode($format);
        $id = $this->encodeId($id);
        if ($abs) {
            $xlink = DOKU_URL;
        } else {
            $xlink = DOKU_BASE;
        }

        if ($this->rewrite == 2) {
            $xlink .= DOKU_SCRIPT . '/' . $id . '?do=export_' . $format;
            if ($urlParameters) $xlink .= $sep . $urlParameters;
        } elseif ($this->rewrite == 1) {
            $xlink .= '_export/' . $format . '/' . $id;
            if ($urlParameters) $xlink .= '?' . $urlParameters;
        } else {
            $xlink .= DOKU_SCRIPT . '?do=export_' . $format . $sep . 'id=' . $id;
            if ($urlParameters) $xlink .= $sep . $urlParameters;
        }

        return $xlink;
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
    public function getMediaUrl($id = '', $more = '', $direct = true, $sep = '&amp;', $abs = false)
    {
        $isexternalimage = media_isexternal($id);
        if (!$isexternalimage) {
            $id = cleanID($id);
        }

        if (is_array($more)) {
            // add token for resized images
            $w = $more['w'] ?? null;
            $h = $more['h'] ?? null;
            if ($w || $h || $isexternalimage) {
                $more['tok'] = media_get_token($id, $w, $h);
            }
            // strip defaults for shorter URLs
            if (isset($more['cache']) && $more['cache'] == 'cache') unset($more['cache']);
            if (empty($more['w'])) unset($more['w']);
            if (empty($more['h'])) unset($more['h']);
            if (isset($more['id']) && $direct) unset($more['id']);
            if (isset($more['rev']) && !$more['rev']) unset($more['rev']);
            $more = self::buildParameters($more, $sep);
        } else {
            $matches = [];
            if (preg_match_all('/\b(w|h)=(\d*)\b/', $more, $matches, PREG_SET_ORDER) || $isexternalimage) {
                $resize = ['w' => 0, 'h' => 0];
                foreach ($matches as $match) {
                    $resize[$match[1]] = $match[2];
                }
                $more .= $more === '' ? '' : $sep;
                $more .= 'tok=' . media_get_token($id, $resize['w'], $resize['h']);
            }
            $more = str_replace('cache=cache', '', $more); //skip default
            $more = str_replace(',,', ',', $more);
            $more = str_replace(',', $sep, $more);
        }

        if ($abs) {
            $xlink = DOKU_URL;
        } else {
            $xlink = DOKU_BASE;
        }

        // external URLs are always direct without rewriting
        if ($isexternalimage) {
            $xlink .= 'lib/exe/fetch.php';
            $xlink .= '?' . $more;
            $xlink .= $sep . 'media=' . rawurlencode($id);
            return $xlink;
        }

        $id = $this->encodeId($id);

        // decide on scriptname
        if ($direct) {
            if ($this->rewrite == 1) {
                $script = '_media';
            } else {
                $script = 'lib/exe/fetch.php';
            }
        } elseif ($this->rewrite == 1) {
            $script = '_detail';
        } else {
            $script = 'lib/exe/detail.php';
        }

        // build URL based on rewrite mode
        if ($this->rewrite) {
            $xlink .= $script . '/' . $id;
            if ($more) $xlink .= '?' . $more;
        } elseif ($more) {
            $xlink .= $script . '?' . $more;
            $xlink .= $sep . 'media=' . $id;
        } else {
            $xlink .= $script . '?media=' . $id;
        }

        return $xlink;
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
    public static function getScript()
    {
        return DOKU_BASE . DOKU_SCRIPT;
    }

    /**
     * check if a given link is interwiki link
     *
     * @param string $link the link, e.g. "wiki>page"
     * @return bool
     */
    public static function isInterwiki($link)
    {
        if (preg_match('/^[a-zA-Z0-9\.]+>/u', $link)) return true;
        return false;
    }
}
