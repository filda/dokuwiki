<?php

namespace dokuwiki\Ui;

use Doku_Form;

/**
 * How much a change has added or removed
 */
class SizeChange
{
    /**
     * Display size change
     *
     * @param int $sizechange - size of change in Bytes
     * @param Doku_Form $form - (optional) form to add elements to
     * @return void|string
     */
    public static function get($sizechange, $form = null)
    {
        if (isset($sizechange)) {
            $class = 'sizechange';
            $value = filesize_h(abs($sizechange));
            if ($sizechange > 0) {
                $class .= ' positive';
                $value = '+' . $value;
            } elseif ($sizechange < 0) {
                $class .= ' negative';
                $value = '-' . $value;
            } else {
                $value = '±' . $value;
            }
            if (!isset($form)) {
                return '<span class="' . $class . '">' . $value . '</span>';
            }
            // Doku_Form
            $form->addElement(form_makeOpenTag('span', ['class' => $class]));
            $form->addElement($value);
            $form->addElement(form_makeCloseTag('span'));
        }
    }
}
