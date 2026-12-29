<?php

use dokuwiki\Remote\OpenApiDoc\ApiExplorer;

if (!defined('DOKU_INC')) define('DOKU_INC', __DIR__ . '/../../');
require_once(DOKU_INC . 'inc/init.php');

global $INPUT;
(new ApiExplorer($INPUT))->out();
