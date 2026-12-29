<?php

namespace dokuwiki\Css;

/**
 * The styles could not be compiled
 */
class LessException extends \RuntimeException
{
    /**
     * CSS that shows the error on top of the page
     */
    public function toCss(): string
    {
        $error = 'A fatal error occured during compilation of the CSS files. ' .
            'If you recently installed a new plugin or template it ' .
            'might be broken and you should try disabling it again. [' . $this->getMessage() . ']';

        return ".dokuwiki:before {
            content: '$error';
            background-color: red;
            display: block;
            background-color: #fcc;
            border-color: #ebb;
            color: #000;
            padding: 0.5em;
        }";
    }
}
