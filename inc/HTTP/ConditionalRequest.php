<?php

namespace dokuwiki\HTTP;

/**
 * Answers conditional requests, the browser asks if its copy is still current
 */
class ConditionalRequest
{
    /**
     * Checks and sets HTTP headers for conditional HTTP requests
     *
     * @param int $timestamp lastmodified time of the cache file
     * @returns  void or exits with previously header() commands executed
     * @link     http://simonwillison.net/2003/Apr/23/conditionalGet/
     *
     * @author   Simon Willison <swillison@gmail.com>
     */
    public static function send($timestamp)
    {
        global $INPUT;

        // A PHP implementation of conditional get, see
        //   http://fishbowl.pastiche.org/2002/10/21/http_conditional_get_for_rss_hackers/
        $last_modified = substr(gmdate('r', $timestamp), 0, -5) . 'GMT';
        $etag = '"' . md5($last_modified) . '"';
        // Send the headers
        header("Last-Modified: $last_modified");
        header("ETag: $etag");
        // See if the client has provided the required headers
        $if_modified_since = $INPUT->server->filter('stripslashes')->str('HTTP_IF_MODIFIED_SINCE', false);
        $if_none_match = $INPUT->server->filter('stripslashes')->str('HTTP_IF_NONE_MATCH', false);

        if (!$if_modified_since && !$if_none_match) {
            return;
        }

        // At least one of the headers is there - check them
        if ($if_none_match && $if_none_match != $etag) {
            return; // etag is there but doesn't match
        }

        if ($if_modified_since && $if_modified_since != $last_modified) {
            return; // if-modified-since is there but doesn't match
        }

        // Nothing has changed since their last request - serve a 304 and exit
        Response::status(304);

        // don't produce output, even if compression is on
        @ob_end_clean();
        exit;
    }
}
