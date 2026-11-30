<?php

/**
 * DokuWiki media passthrough file
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Input\Input;
use dokuwiki\Media\Fetch;
use dokuwiki\Session;

if (!defined('DOKU_INC')) define('DOKU_INC', __DIR__ . '/../../');
if (!defined('DOKU_DISABLE_GZIP_OUTPUT')) define('DOKU_DISABLE_GZIP_OUTPUT', 1);
require_once(DOKU_INC . 'inc/init.php');
Session::getInstance()->close();

require_once(DOKU_INC . 'inc/fetch.functions.php'); // for plugins

if (defined('SIMPLE_TEST')) {
    $INPUT = new Input();
}

Fetch::fromRequest()->out();
