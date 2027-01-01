<?php

namespace dokuwiki\Template;

use dokuwiki\Form\Form;

/**
 * Search form of the template
 */
class SearchForm
{
    public function __construct(
        private readonly ?string $page,
        private readonly mixed $action,
        private readonly string $query
    ) {
    }

    public static function fromRequest(): self
    {
        global $ACT, $QUERY, $ID;

        return new self($ID, $ACT, (string)$QUERY);
    }

    /**
     * Print the search form
     *
     * If the first parameter is given a div with the ID 'qsearch_out' will
     * be added which instructs the ajax pagequicksearch to kick in and place
     * its output into this div. The second parameter controls the propritary
     * attribute autocomplete. If set to false this attribute will be set with an
     * value of "off" to instruct the browser to disable it's own built in
     * autocompletion feature (MSIE and Firefox)
     *
     * @param bool $ajax
     * @param bool $autocomplete
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function show($ajax = true, $autocomplete = true)
    {
        global $lang;

        // don't print the search form if search action has been disabled
        if (!actionOK('search')) return false;

        $searchForm = new Form([
            'action' => wl(),
            'method' => 'get',
            'role' => 'search',
            'class' => 'search',
            'id' => 'dw__search',
        ], true);
        $searchForm->addTagOpen('div')->addClass('no');
        $searchForm->setHiddenField('do', 'search');
        $searchForm->setHiddenField('id', $this->page);
        $searchForm->addTextInput('q')
            ->addClass('edit')
            ->attrs([
                'title' => '[F]',
                'accesskey' => 'f',
                'placeholder' => $lang['btn_search'],
                'autocomplete' => $autocomplete ? 'on' : 'off',
            ])
            ->id('qsearch__in')
            ->val($this->action === 'search' ? $this->query : '')
            ->useInput(false);
        $searchForm->addButton('', $lang['btn_search'])->attrs([
            'type' => 'submit',
            'title' => $lang['btn_search'],
        ]);
        if ($ajax) {
            $searchForm->addTagOpen('div')->id('qsearch__out')->addClass('ajax_qsearch JSpopup');
            $searchForm->addTagClose('div');
        }
        $searchForm->addTagClose('div');

        echo $searchForm->toHTML('QuickSearch');

        return true;
    }
}
