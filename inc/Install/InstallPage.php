<?php

namespace dokuwiki\Install;

use Exception;

/**
 * Shows the page of the installer, see install.php
 */
class InstallPage
{
    /**
     * @param Installer $installer
     * @param string $language
     * @param array<string, string> $lang
     * @param array<mixed> $data the submitted entry 'd' of the request
     * @param bool $submitted
     */
    public function __construct(
        protected readonly Installer $installer,
        protected readonly string $language,
        protected readonly array $lang,
        protected readonly array $data = [],
        protected readonly bool $submitted = false
    ) {
    }

    /**
     * The page for the current request
     *
     * @param string $configDirectory where to write the configuration, with a trailing slash
     */
    public static function fromRequest(string $configDirectory): self
    {
        global $INPUT;

        $language = (string)preg_replace('/[^a-z\-]+/', '', $INPUT->str('l'));
        if ($language === '' || !file_exists(DOKU_INC . "inc/lang/$language/lang.php")) {
            $language = 'en';
        }
        $lang = self::loadStrings($language);

        return new self(
            new Installer(DOKU_INC, $configDirectory, $lang, $INPUT->server->str('DOCUMENT_ROOT')),
            $language,
            $lang,
            $INPUT->arr('d'),
            $INPUT->has('submit')
        );
    }

    /**
     * @return array<string, string>
     */
    protected static function loadStrings(string $language): array
    {
        /** @var array<string, mixed> $lang */
        $lang = [];
        foreach (array_unique(['en', $language]) as $code) {
            include DOKU_INC . "inc/lang/$code/lang.php";
        }
        return array_filter($lang, is_string(...));
    }

    /**
     * Run the installer and print the page
     */
    public function out(): void
    {
        ?>
    <!DOCTYPE html>
    <html lang="<?php echo $this->language ?>" dir="<?php echo $this->lang['direction'] ?>">
    <head>
        <meta charset="utf-8"/>
        <title><?php echo $this->lang['i_installer'] ?></title>
        <style>
            body {
                width: 90%;
                margin: 0 auto;
                font: 84% Verdana, Helvetica, Arial, sans-serif;
            }

            img {
                border: none
            }

            br.cl {
                clear: both;
            }

            code {
                font-size: 110%;
                color: #800000;
            }

            fieldset {
                border: none
            }

            label {
                display: block;
                margin-top: 0.5em;
            }

            select.text, input.text {
                width: 30em;
                margin: 0 0.5em;
            }

            a {
                text-decoration: none
            }
        </style>
        <script>
            function acltoggle() {
                var cb = document.getElementById('acl');
                var fs = document.getElementById('acldep');
                if (!cb || !fs) return;
                if (cb.checked) {
                    fs.style.display = '';
                } else {
                    fs.style.display = 'none';
                }
            }

            window.onload = function () {
                acltoggle();
                var cb = document.getElementById('acl');
                if (cb) cb.onchange = acltoggle;
            };
        </script>
    </head>
    <body style="">
    <h1 style="float:left">
        <img src="lib/exe/fetch.php?media=wiki:dokuwiki-128.png"
             style="vertical-align: middle;" alt="" height="64" width="64"/>
        <?php echo $this->lang['i_installer'] ?>
    </h1>
    <div style="float:right; margin: 1em;">
        <?php $this->printLanguages() ?>
    </div>
    <br class="cl"/>

    <div style="float: right; width: 34%;">
        <?php
        if (file_exists(DOKU_INC . 'inc/lang/' . $this->language . '/install.html')) {
            include(DOKU_INC . 'inc/lang/' . $this->language . '/install.html');
        } else {
            echo "<div lang=\"en\" dir=\"ltr\">\n";
            include(DOKU_INC . 'inc/lang/en/install.html');
            echo "</div>\n";
        }
        ?>
        <a style="
                background: transparent
                url(data/dont-panic-if-you-see-this-in-your-logs-it-means-your-directory-permissions-are-correct.png)
                left top no-repeat;
                display: block; width:380px; height:73px; border:none; clear:both;"
           target="_blank"
           href="https://www.dokuwiki.org/security#web_access_security"></a>
    </div>

    <div style="float: left; width: 58%;">
        <?php
        try {
            $this->install();
        } catch (Exception $e) {
            echo 'Caught exception: ', $e->getMessage(), "\n";
        }
        ?>
    </div>


    <div style="clear: both">
        <a href="https://dokuwiki.org/"><img src="lib/tpl/dokuwiki/images/button-dw.png" alt="driven by DokuWiki"/></a>
        <a href="https://php.net"><img src="lib/tpl/dokuwiki/images/button-php.gif" alt="powered by PHP"/></a>
    </div>
    </body>
    </html>
        <?php
    }

    /**
     * Do the checks and the installation and print the result
     *
     * @throws Exception
     */
    protected function install(): void
    {
        if (!$this->installer->checkFunctions() || !$this->installer->checkPermissions()) {
            echo '<p>' . $this->lang['i_problems'] . '</p>';
            $this->printErrors();
            $this->printRetry();
            return;
        }
        if (!$this->installer->checkConfigs()) {
            echo '<p>' . $this->lang['i_modified'] . '</p>';
            $this->printErrors();
            return;
        }

        $data = $this->installer->normalizeData($this->data, $this->submitted);
        if (!$this->submitted || !$this->installer->checkData($data)) {
            $this->printErrors();
            $this->printForm($data);
        } elseif ($this->installer->storeData($data, $this->language)) {
            echo '<p>' . $this->lang['i_success'] . '</p>';
        } else {
            echo '<p>' . $this->lang['i_failure'] . '</p>';
            $this->printErrors();
        }
    }

    /**
     * Print language selection
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function printLanguages(): void
    {
        $langs = [];
        foreach (glob(DOKU_INC . 'inc/lang/*/lang.php') ?: [] as $file) {
            $langs[] = basename(dirname($file));
        }
        sort($langs);

        echo '<form action="">';
        echo $this->lang['i_chooselang'];
        echo ': <select name="l" onchange="submit()">';
        foreach ($langs as $l) {
            $sel = ($l === $this->language) ? 'selected="selected"' : '';
            echo '<option value="' . $l . '" ' . $sel . '>' . $l . '</option>';
        }
        echo '</select> ';
        echo '<button type="submit">' . $this->lang['btn_update'] . '</button>';
        echo '</form>';
    }

    /**
     * Print the input form
     *
     * @param array<string, string> $data from Installer::normalizeData()
     */
    protected function printForm(array $data): void
    {
        $d = array_map(hsc(...), $data);

        ?>
        <form action="" method="post">
            <input type="hidden" name="l" value="<?php echo $this->language ?>"/>
            <fieldset>
                <label for="title"><?php echo $this->lang['i_wikiname'] ?>
                    <input type="text" name="d[title]" id="title"
                           value="<?php echo $d['title'] ?>" style="width: 20em;"/>
                </label>

                <fieldset style="margin-top: 1em;">
                    <label for="acl">
                        <input type="checkbox" name="d[acl]"
                               id="acl" <?php echo(($d['acl'] ? ' checked="checked"' : '')); ?> />
                        <?php echo $this->lang['i_enableacl'] ?></label>

                    <fieldset id="acldep">
                        <label for="superuser"><?php echo $this->lang['i_superuser'] ?></label>
                        <input class="text" type="text" name="d[superuser]" id="superuser"
                               value="<?php echo $d['superuser'] ?>"/>

                        <label for="fullname"><?php echo $this->lang['fullname'] ?></label>
                        <input class="text" type="text" name="d[fullname]" id="fullname"
                               value="<?php echo $d['fullname'] ?>"/>

                        <label for="email"><?php echo $this->lang['email'] ?></label>
                        <input class="text" type="text" name="d[email]" id="email" value="<?php echo $d['email'] ?>"/>

                        <label for="password"><?php echo $this->lang['pass'] ?></label>
                        <input class="text" type="password" name="d[password]" id="password"/>

                        <label for="confirm"><?php echo $this->lang['passchk'] ?></label>
                        <input class="text" type="password" name="d[confirm]" id="confirm"/>

                        <label for="policy"><?php echo $this->lang['i_policy'] ?></label>
                        <select class="text" name="d[policy]" id="policy">
                            <option value="0" <?php echo ($d['policy'] == 0) ? 'selected="selected"' : '' ?>><?php
                                echo $this->lang['i_pol0'] ?></option>
                            <option value="1" <?php echo ($d['policy'] == 1) ? 'selected="selected"' : '' ?>><?php
                                echo $this->lang['i_pol1'] ?></option>
                            <option value="2" <?php echo ($d['policy'] == 2) ? 'selected="selected"' : '' ?>><?php
                                echo $this->lang['i_pol2'] ?></option>
                        </select>

                        <label for="allowreg">
                            <input type="checkbox" name="d[allowreg]" id="allowreg" <?php
                            echo(($d['allowreg'] ? ' checked="checked"' : '')); ?> />
                            <?php echo $this->lang['i_allowreg'] ?>
                        </label>
                    </fieldset>
                </fieldset>

                <fieldset>
                    <p><?php echo $this->lang['i_license'] ?></p>
                    <?php
                    if (empty($d['license'])) {
                        $d['license'] = 'cc-by-sa';
                    }
                    foreach ($this->licenses() as $key => $lic) {
                        echo '<label for="lic_' . $key . '">';
                        echo '<input type="radio" name="d[license]" value="' . hsc($key) . '" id="lic_' . $key . '"' .
                            (($d['license'] === $key) ? ' checked="checked"' : '') . '>';
                        echo hsc($lic['name']);
                        if ($lic['url']) {
                            echo ' <a href="' . $lic['url'] . '" target="_blank"><sup>[?]</sup></a>';
                        }
                        echo '</label>';
                    }
                    ?>
                </fieldset>

            </fieldset>
            <fieldset id="process">
                <button type="submit" name="submit"><?php echo $this->lang['btn_save'] ?></button>
            </fieldset>
        </form>
        <?php
    }

    /**
     * @return array<array{name: string, url: string}>
     */
    protected function licenses(): array
    {
        /** @var array<array{name: string, url: string}> $license */
        $license = [];
        $LC = $this->language; // used in the URLs
        include DOKU_CONF . 'license.php';
        $license[] = ['name' => $this->lang['i_license_none'], 'url' => ''];
        return $license;
    }

    protected function printRetry(): void
    {
        ?>
        <form action="" method="get">
            <fieldset>
                <input type="hidden" name="l" value="<?php echo $this->language ?>"/>
                <button type="submit"><?php echo $this->lang['i_retry']; ?></button>
            </fieldset>
        </form>
        <?php
    }

    /**
     * Print the messages of the failed checks
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function printErrors(): void
    {
        $errors = $this->installer->getErrors();
        if ($errors !== []) {
            echo '<ul><li>' . implode('</li><li>', $errors) . '</li></ul>';
        }
    }
}
