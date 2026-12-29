<?php

namespace dokuwiki\Install;

use Exception;

/**
 * Shows the page of the installer, see install.php
 */
class InstallPage
{
    /**
     * Run the installer and print the page
     */
    public function out()
    {
        global $lang;
        global $LC;

        $installer = new Installer();
        ?>
    <!DOCTYPE html>
    <html lang="<?php echo $LC ?>" dir="<?php echo $lang['direction'] ?>">
    <head>
        <meta charset="utf-8"/>
        <title><?php echo $lang['i_installer'] ?></title>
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
        <?php echo $lang['i_installer'] ?>
    </h1>
    <div style="float:right; margin: 1em;">
        <?php $this->langsel() ?>
    </div>
    <br class="cl"/>

    <div style="float: right; width: 34%;">
        <?php
        if (file_exists(DOKU_INC . 'inc/lang/' . $LC . '/install.html')) {
            include(DOKU_INC . 'inc/lang/' . $LC . '/install.html');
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
            if (!$installer->checkFunctions() || !$installer->checkPermissions()) {
                echo '<p>' . $lang['i_problems'] . '</p>';
                $this->printErrors();
                $this->printRetry();
            } elseif (!$installer->checkConfigs()) {
                echo '<p>' . $lang['i_modified'] . '</p>';
                $this->printErrors();
            } elseif ($installer->checkData($_REQUEST['d'])) {
                // checkData() has sanitized all input parameters
                if (!$installer->storeData($_REQUEST['d'])) {
                    echo '<p>' . $lang['i_failure'] . '</p>';
                    $this->printErrors();
                } else {
                    echo '<p>' . $lang['i_success'] . '</p>';
                }
            } else {
                $this->printErrors();
                $this->printForm($_REQUEST['d']);
            }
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
     * Print language selection
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function langsel()
    {
        global $lang;
        global $LC;

        $dir = DOKU_INC . 'inc/lang';
        $dh = opendir($dir);
        if (!$dh) return;

        $langs = [];
        while (($file = readdir($dh)) !== false) {
            if (preg_match('/^[._]/', $file)) continue;
            if (is_dir($dir . '/' . $file) && file_exists($dir . '/' . $file . '/lang.php')) {
                $langs[] = $file;
            }
        }
        closedir($dh);
        sort($langs);

        echo '<form action="">';
        echo $lang['i_chooselang'];
        echo ': <select name="l" onchange="submit()">';
        foreach ($langs as $l) {
            $sel = ($l == $LC) ? 'selected="selected"' : '';
            echo '<option value="' . $l . '" ' . $sel . '>' . $l . '</option>';
        }
        echo '</select> ';
        echo '<button type="submit">' . $lang['btn_update'] . '</button>';
        echo '</form>';
    }

    /**
     * Print the input form
     *
     * @param array $d submitted entry 'd' of request data
     */
    protected function printForm($d)
    {
        global $lang;
        global $LC;

        include(DOKU_CONF . 'license.php');

        if (!is_array($d)) $d = [];
        $d = array_map(hsc(...), $d);

        if (!isset($d['acl'])) $d['acl'] = 1;

        ?>
        <form action="" method="post">
            <input type="hidden" name="l" value="<?php echo $LC ?>"/>
            <fieldset>
                <label for="title"><?php echo $lang['i_wikiname'] ?>
                    <input type="text" name="d[title]" id="title"
                           value="<?php echo $d['title'] ?>" style="width: 20em;"/>
                </label>

                <fieldset style="margin-top: 1em;">
                    <label for="acl">
                        <input type="checkbox" name="d[acl]"
                               id="acl" <?php echo(($d['acl'] ? ' checked="checked"' : '')); ?> />
                        <?php echo $lang['i_enableacl'] ?></label>

                    <fieldset id="acldep">
                        <label for="superuser"><?php echo $lang['i_superuser'] ?></label>
                        <input class="text" type="text" name="d[superuser]" id="superuser"
                               value="<?php echo $d['superuser'] ?>"/>

                        <label for="fullname"><?php echo $lang['fullname'] ?></label>
                        <input class="text" type="text" name="d[fullname]" id="fullname"
                               value="<?php echo $d['fullname'] ?>"/>

                        <label for="email"><?php echo $lang['email'] ?></label>
                        <input class="text" type="text" name="d[email]" id="email" value="<?php echo $d['email'] ?>"/>

                        <label for="password"><?php echo $lang['pass'] ?></label>
                        <input class="text" type="password" name="d[password]" id="password"/>

                        <label for="confirm"><?php echo $lang['passchk'] ?></label>
                        <input class="text" type="password" name="d[confirm]" id="confirm"/>

                        <label for="policy"><?php echo $lang['i_policy'] ?></label>
                        <select class="text" name="d[policy]" id="policy">
                            <option value="0" <?php echo ($d['policy'] == 0) ? 'selected="selected"' : '' ?>><?php
                                echo $lang['i_pol0'] ?></option>
                            <option value="1" <?php echo ($d['policy'] == 1) ? 'selected="selected"' : '' ?>><?php
                                echo $lang['i_pol1'] ?></option>
                            <option value="2" <?php echo ($d['policy'] == 2) ? 'selected="selected"' : '' ?>><?php
                                echo $lang['i_pol2'] ?></option>
                        </select>

                        <label for="allowreg">
                            <input type="checkbox" name="d[allowreg]" id="allowreg" <?php
                            echo(($d['allowreg'] ? ' checked="checked"' : '')); ?> />
                            <?php echo $lang['i_allowreg'] ?>
                        </label>
                    </fieldset>
                </fieldset>

                <fieldset>
                    <p><?php echo $lang['i_license'] ?></p>
                    <?php
                    $license[] = ['name' => $lang['i_license_none'], 'url' => ''];
                    if (empty($d['license'])) $d['license'] = 'cc-by-sa';
                    foreach ($license as $key => $lic) {
                        echo '<label for="lic_' . $key . '">';
                        echo '<input type="radio" name="d[license]" value="' . hsc($key) . '" id="lic_' . $key . '"' .
                            (($d['license'] === $key) ? ' checked="checked"' : '') . '>';
                        echo hsc($lic['name']);
                        if ($lic['url']) echo ' <a href="' . $lic['url'] . '" target="_blank"><sup>[?]</sup></a>';
                        echo '</label>';
                    }
                    ?>
                </fieldset>

            </fieldset>
            <fieldset id="process">
                <button type="submit" name="submit"><?php echo $lang['btn_save'] ?></button>
            </fieldset>
        </form>
        <?php
    }

    protected function printRetry()
    {
        global $lang;
        global $LC;
        ?>
        <form action="" method="get">
            <fieldset>
                <input type="hidden" name="l" value="<?php echo $LC ?>"/>
                <button type="submit"><?php echo $lang['i_retry']; ?></button>
            </fieldset>
        </form>
        <?php
    }

    /**
     * Print global error array
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function printErrors()
    {
        global $error;
        if (!empty($error)) {
            echo '<ul>';
            foreach ($error as $err) {
                echo "<li>$err</li>";
            }
            echo '</ul>';
        }
    }
}
