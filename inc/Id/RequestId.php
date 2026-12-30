<?php

namespace dokuwiki\Id;

use dokuwiki\File\Existence;
use dokuwiki\Input\Input;
use dokuwiki\Utf8\PhpString;

/**
 * Finds the ID in the request
 */
class RequestId
{
    /**
     * @param bool $isInPath the ID can be in the path of the URL, userewrite is 2
     * @param string $baseDir the option basedir
     * @param bool $useSlash the option useslash
     * @param string $start the name of the start pages
     * @param bool $redirect redirect links to namespaces to the page they show
     */
    public function __construct(
        protected readonly Input $input,
        protected readonly bool $isInPath,
        protected readonly string $baseDir,
        protected readonly bool $useSlash,
        protected readonly string $start,
        protected readonly bool $redirect = false
    ) {
    }

    public static function fromRequest(): self
    {
        global $INPUT;
        global $conf;
        global $ACT;

        return new self(
            $INPUT,
            $conf['userewrite'] == 2,
            (string)$conf['basedir'],
            (bool)$conf['useslash'],
            (string)$conf['start'],
            isset($ACT) && $ACT === 'show'
        );
    }

    /**
     * Fetch the an ID from request
     *
     * Uses either standard $_REQUEST variable or extracts it from
     * the full request URI when userewrite is set to 2
     *
     * For $param='id' the start page is returned if no id was found.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $param the $_REQUEST variable name
     * @param bool $clean if true, ID is cleaned
     */
    public function get(string $param = 'id', bool $clean = true): string
    {
        $id = $this->input->str($param);
        if (empty($id) && $this->isInPath) {
            $id = $this->readPath($param === 'id' ? '' : 'lib/exe/', $id);
        }

        // Namespace autolinking from URL
        if (str_ends_with($id, ':') || ($this->useSlash && str_ends_with($id, '/'))) {
            $id = $this->resolveNamespace($id);
            if ($this->redirect) {
                $urlParameters = $_GET;
                unset($urlParameters['id']);
                send_redirect(wl($id, $urlParameters, true, '&'));
            }
        }

        if ($clean) {
            $id = cleanID($id);
        }
        return $id === '' && $param === 'id' ? $this->start : $id;
    }

    /**
     * construct page id from request URI
     *
     * @param string $directory the directory of the script below the basedir
     * @param string $default returned when the URI does not belong to the script
     */
    protected function readPath(string $directory, string $default): string
    {
        $server = $this->input->server;
        $request = $server->str('REQUEST_URI');
        $script = '';

        //get the script URL
        if ($this->baseDir) {
            $script = $this->baseDir . $directory . PhpString::basename($server->str('SCRIPT_FILENAME'));
        } elseif ($server->str('PATH_INFO')) {
            $request = $server->str('PATH_INFO');
        } elseif ($server->str('SCRIPT_NAME')) {
            $script = $server->str('SCRIPT_NAME');
        } elseif ($server->str('DOCUMENT_ROOT') && $server->str('SCRIPT_FILENAME')) {
            $root = '/^' . preg_quote($server->str('DOCUMENT_ROOT'), '/') . '/';
            $script = '/' . preg_replace($root, '', $server->str('SCRIPT_FILENAME'));
        }

        //clean script and request (fixes a windows problem)
        $script = (string)preg_replace('/\/\/+/', '/', $script);
        $request = (string)preg_replace('/\/\/+/', '/', $request);

        //remove script URL and Querystring to gain the id
        $id = $default;
        if (preg_match('/^' . preg_quote($script, '/') . '(.*)/', $request, $match)) {
            $id = (string)preg_replace('/\?.*/', '', $match[1]);
        }
        return ltrim(urldecode($id), '/');
    }

    /**
     * @param string $id an ID with a trailing separator
     */
    protected function resolveNamespace(string $id): string
    {
        // start page inside namespace
        if (Existence::page($id . $this->start)) {
            return $id . $this->start;
        }
        // page named like the NS inside the NS
        $name = IdParts::getName(cleanID($id));
        if (Existence::page($id . $name)) {
            return $id . $name;
        }
        // page like namespace exists
        if (Existence::page($id)) {
            return substr($id, 0, -1);
        }
        return $id . $this->start;
    }
}
