#!/usr/bin/env php
<?php

use dokuwiki\Cli\PageCommand;

if (!defined('DOKU_INC')) define('DOKU_INC', realpath(__DIR__ . '/../') . '/');
define('NOSESSION', 1);
require_once(DOKU_INC . 'inc/init.php');

global $conf;
(new PageCommand($conf['datadir']))->run();
