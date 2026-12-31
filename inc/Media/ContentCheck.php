<?php

namespace dokuwiki\Media;

/**
 * Checks the content of uploaded files
 */
class ContentCheck
{
    /**
     * @param bool $rejectHtml true to reject files that look like HTML to a browser
     */
    public function __construct(private readonly bool $rejectHtml)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((bool)$conf['iexssprotect']);
    }

    /**
     * This function checks if the uploaded content is really what the
     * mimetype says it is. We also do spam checking for text types here.
     *
     * We need to do this stuff because we can not rely on the browser
     * to do this check correctly. Yes, IE is broken as usual.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @link   http://www.splitbrain.org/blog/2007-02/12-internet_explorer_facilitates_cross_site_scripting
     * @fixme  check all 26 magic IE filetypes here?
     *
     * @param string $file path to file
     * @param string $mime mimetype
     * @return int
     */
    public function check($file, $mime)
    {
        if ($this->rejectHtml) {
            $fh = @fopen($file, 'rb');
            if ($fh) {
                $bytes = fread($fh, 256);
                fclose($fh);
                if (preg_match('/<(script|a|img|html|body|iframe)[\s>]/i', $bytes)) {
                    return -3; //XSS: possibly malicious content
                }
            }
        }
        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($file);
            if ($mime == 'image/gif' && $info[2] != 1) {
                return -1; // uploaded content did not match the file extension
            } elseif ($mime == 'image/jpeg' && $info[2] != 2) {
                return -1;
            } elseif ($mime == 'image/png' && $info[2] != 3) {
                return -1;
            }
            # fixme maybe check other images types as well
        } elseif (str_starts_with($mime, 'text/')) {
            global $TEXT;
            $TEXT = io_readFile($file);
            if (checkwordblock()) {
                return -2; //blocked by the spam blacklist
            }
        }
        return 0;
    }
}
