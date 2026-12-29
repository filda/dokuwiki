#!/usr/bin/env php
<?php

use dokuwiki\Cli\GitToolCommand;

if (!defined('DOKU_INC')) define('DOKU_INC', realpath(__DIR__ . '/../') . '/');
define('NOSESSION', 1);
require_once(DOKU_INC . 'inc/init.php');

(new GitToolCommand(DOKU_INC, DOKU_PLUGIN, DOKU_INC . 'lib/tpl/'))->run();
