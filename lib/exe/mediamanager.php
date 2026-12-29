<?php

use dokuwiki\Media\MediaManager;

if (!defined('DOKU_INC')) define('DOKU_INC', __DIR__ . '/../../');
define('DOKU_MEDIAMANAGER', 1);

require_once(DOKU_INC . 'inc/init.php');

// If this page is directly opened it means we are in popup mode not fullscreen
// $fullscreen isn't defined by default it might lead to some PHP warnings
$fullscreen ??= false;

global $INPUT;
$AUTH = (new MediaManager($INPUT, $fullscreen))->handle();
if ($AUTH === null) {
    return;
}

// finished - start output
if (!$fullscreen) {
    header('Content-Type: text/html; charset=utf-8');
    include(template('mediamanager.php'));
}
