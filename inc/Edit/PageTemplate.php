<?php

namespace dokuwiki\Edit;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\Utf8\PhpString;

/**
 * Text for new pages
 */
class PageTemplate
{
    public function __construct(
        private readonly string $dataDir,
        private readonly string $sepChar,
        private readonly string $dateFormat,
        private readonly string $user,
        private readonly mixed $userInfo
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $USERINFO, $INPUT;

        return new self(
            $conf['datadir'],
            $conf['sepchar'],
            $conf['dformat'],
            $INPUT->server->str('REMOTE_USER'),
            $USERINFO
        );
    }

    /**
     * Returns the pagetemplate contents for the ID's namespace
     *
     * @triggers COMMON_PAGETPL_LOAD
     * @param string $id the id of the page to be created
     * @return string parsed pagetemplate content
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public function get($id)
    {
        if (is_array($id)) $id = $id[0];

        // prepare initial event data
        $data = [
            'id' => $id, // the id of the page to be created
            'tpl' => '', // the text used as template
            'tplfile' => '', // the file above text was/should be loaded from
            'doreplace' => true,
        ];

        $evt = new Event('COMMON_PAGETPL_LOAD', $data);
        if ($evt->advise_before(true)) {
            // the before event might have loaded the content already
            if (empty($data['tpl'])) {
                // if the before event did not set a template file, try to find one
                if (empty($data['tplfile'])) {
                    $path = dirname(wikiFN($id));
                    if (file_exists($path . '/_template.txt')) {
                        $data['tplfile'] = $path . '/_template.txt';
                    } else {
                        // search upper namespaces for templates
                        $len = strlen(rtrim($this->dataDir, '/'));
                        while (strlen($path) >= $len) {
                            if (file_exists($path . '/__template.txt')) {
                                $data['tplfile'] = $path . '/__template.txt';
                                break;
                            }
                            $path = substr($path, 0, strrpos($path, '/'));
                        }
                    }
                }
                // load the content
                $data['tpl'] = io_readFile($data['tplfile']);
            }
            if ($data['doreplace']) $this->parse($data);
        }
        $evt->advise_after();
        unset($evt);

        return $data['tpl'];
    }

    /**
     * Performs common page template replacements
     * This works on data from COMMON_PAGETPL_LOAD
     *
     * @param array $data array with event data
     * @return string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public function parse(&$data)
    {
        /**
         * @var string $id the id of the page to be created
         * @var string $tpl the text used as template
         * @var string $tplfile the file above text was/should be loaded from
         * @var bool $doreplace should wildcard replacements be done on the text?
         */
        extract($data);


        // replace placeholders
        $file = noNS($id);
        $page = strtr($file, $this->sepChar, ' ');

        $tpl = str_replace(
            [
                '@ID@',
                '@NS@',
                '@CURNS@',
                '@!CURNS@',
                '@!!CURNS@',
                '@!CURNS!@',
                '@FILE@',
                '@!FILE@',
                '@!FILE!@',
                '@PAGE@',
                '@!PAGE@',
                '@!!PAGE@',
                '@!PAGE!@',
                '@USER@',
                '@NAME@',
                '@MAIL@',
                '@DATE@'
            ],
            [
                $id,
                getNS($id),
                curNS($id),
                PhpString::ucfirst(curNS($id)),
                PhpString::ucwords(curNS($id)),
                PhpString::strtoupper(curNS($id)),
                $file,
                PhpString::ucfirst($file),
                PhpString::strtoupper($file),
                $page,
                PhpString::ucfirst($page),
                PhpString::ucwords($page),
                PhpString::strtoupper($page),
                $this->user,
                $this->userInfo ? $this->userInfo['name'] : '',
                $this->userInfo ? $this->userInfo['mail'] : '',
                $this->dateFormat
            ],
            $tpl
        );

        // we need the callback to work around strftime's char limit
        $tpl = preg_replace_callback(
            '/%./',
            static fn($m) => dformat(null, $m[0]),
            $tpl
        );
        $data['tpl'] = $tpl;
        return $tpl;
    }
}
