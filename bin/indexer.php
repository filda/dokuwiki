#!/usr/bin/env php
<?php

use dokuwiki\Cli\IndexerCommand;
use dokuwiki\Search\Indexer;

if (!defined('DOKU_INC')) define('DOKU_INC', realpath(__DIR__ . '/../') . '/');
define('NOSESSION', 1);
require_once(DOKU_INC . 'inc/init.php');

global $conf;
(new IndexerCommand(new Indexer(), $conf['datadir']))->run();
