<?php

namespace dokuwiki\Id;

use dokuwiki\File\Existence;
use dokuwiki\Utf8\PhpString;

/**
 * Finds the ID in the request
 */
class RequestId
{
    /**
     * Fetch the an ID from request
     *
     * Uses either standard $_REQUEST variable or extracts it from
     * the full request URI when userewrite is set to 2
     *
     * For $param='id' $conf['start'] is returned if no id was found.
     * If the second parameter is true (default) the ID is cleaned.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $param  the $_REQUEST variable name, default 'id'
     * @param bool   $clean  if true, ID is cleaned
     * @return string
     */
    public static function get($param = 'id', $clean = true)
    {
        /** @var Input $INPUT */
        global $INPUT;
        global $conf;
        global $ACT;

        $id = $INPUT->str($param);

        //construct page id from request URI
        if (empty($id) && $conf['userewrite'] == 2) {
            $request = $INPUT->server->str('REQUEST_URI');
            $script = '';

            //get the script URL
            if ($conf['basedir']) {
                $relpath = '';
                if ($param != 'id') {
                    $relpath = 'lib/exe/';
                }
                $script = $conf['basedir'] . $relpath .
                    PhpString::basename($INPUT->server->str('SCRIPT_FILENAME'));
            } elseif ($INPUT->server->str('PATH_INFO')) {
                $request = $INPUT->server->str('PATH_INFO');
            } elseif ($INPUT->server->str('SCRIPT_NAME')) {
                $script = $INPUT->server->str('SCRIPT_NAME');
            } elseif ($INPUT->server->str('DOCUMENT_ROOT') && $INPUT->server->str('SCRIPT_FILENAME')) {
                $script = preg_replace(
                    '/^' . preg_quote($INPUT->server->str('DOCUMENT_ROOT'), '/') . '/',
                    '',
                    $INPUT->server->str('SCRIPT_FILENAME')
                );
                $script = '/' . $script;
            }

            //clean script and request (fixes a windows problem)
            $script  = preg_replace('/\/\/+/', '/', $script);
            $request = preg_replace('/\/\/+/', '/', $request);

            //remove script URL and Querystring to gain the id
            if (preg_match('/^' . preg_quote($script, '/') . '(.*)/', $request, $match)) {
                $id = preg_replace('/\?.*/', '', $match[1]);
            }
            $id = urldecode($id);
            //strip leading slashes
            $id = preg_replace('!^/+!', '', $id);
        }

        // Namespace autolinking from URL
        if (str_ends_with($id, ':') || ($conf['useslash'] && str_ends_with($id, '/'))) {
            if (Existence::page($id . $conf['start'])) {
                // start page inside namespace
                $id .= $conf['start'];
            } elseif (Existence::page($id . IdParts::getName(IdCleaner::clean($id)))) {
                // page named like the NS inside the NS
                $id .= IdParts::getName(IdCleaner::clean($id));
            } elseif (Existence::page($id)) {
                // page like namespace exists
                $id = substr($id, 0, -1);
            } else {
                // fall back to default
                $id .= $conf['start'];
            }
            if (isset($ACT) && $ACT === 'show') {
                $urlParameters = $_GET;
                if (isset($urlParameters['id'])) {
                    unset($urlParameters['id']);
                }
                send_redirect(wl($id, $urlParameters, true, '&'));
            }
        }
        if ($clean) $id = IdCleaner::clean($id);
        if ($id === '' && $param == 'id') return $conf['start'];

        return $id;
    }
}
