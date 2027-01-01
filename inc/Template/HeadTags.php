<?php

namespace dokuwiki\Template;

/**
 * Prints the tags for the head of the page
 */
class HeadTags
{
    /**
     * prints the array build by tpl_metaheaders
     *
     * $data is an array of different header tags. Each tag can have multiple
     * instances. Attributes are given as key value pairs. Values will be HTML
     * encoded automatically so they should be provided as is in the $data array.
     *
     * For tags having a body attribute specify the body data in the special
     * attribute '_data'. This field will NOT BE ESCAPED automatically.
     *
     * Inline scripts will use any nonce provided in the environment variable 'NONCE'.
     *
     * @param array $data
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function show($data)
    {
        $nonce = getenv('NONCE');
        foreach ($data as $tag => $inst) {
            foreach ($inst as $attr) {
                if (empty($attr)) {
                    continue;
                }
                if ($nonce && $tag == 'script' && !empty($attr['_data'])) {
                    $attr['nonce'] = $nonce; // add nonce to inline script tags
                }
                echo '<', $tag, ' ', buildAttributes($attr);
                if (isset($attr['_data']) || $tag == 'script') {
                    echo '>', $attr['_data'] ?? '', '</', $tag, '>';
                } else {
                    echo '/>';
                }
                echo "\n";
            }
        }
    }

    /**
     * Output the given script as inline script tag
     *
     * This function will add the nonce attribute if a nonce is available.
     *
     * The script is NOT automatically escaped!
     *
     * @param string $script
     * @param bool $return Return or print directly?
     * @return string|void
     */
    public static function showScript($script, $return = false)
    {
        $nonce = getenv('NONCE');
        if ($nonce) {
            $script = '<script nonce="' . $nonce . '">' . $script . '</script>';
        } else {
            $script = '<script>' . $script . '</script>';
        }

        if ($return) return $script;
        echo $script;
    }
}
