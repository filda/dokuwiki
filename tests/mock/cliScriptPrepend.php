<?php

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols

/**
 * Loaded through auto_prepend_file by dokuwiki\test\mock\CliScript, points the script to the test wiki
 */

$tmp = (string)getenv('DOKU_TEST_TMP');
define('DOKU_CONF', $tmp . '/conf/');
define('DOKU_TMP_DATA', $tmp . '/data/');
unset($tmp);
