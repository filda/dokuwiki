#!/usr/bin/env php
<?php

use dokuwiki\Cli\PluginCommand;

if (!defined('DOKU_INC')) define('DOKU_INC', realpath(__DIR__ . '/../') . '/');
define('NOSESSION', 1);
require_once(DOKU_INC . 'inc/init.php');

global $plugin_controller;
(new PluginCommand($plugin_controller))->run();
