<?php

namespace dokuwiki\test\Install;

use dokuwiki\Input\Input;
use dokuwiki\Install\Installer;
use dokuwiki\Install\InstallPage;

class InstallPageTest extends InstallerTestCase
{
    /**
     * @param array<string, mixed>|null $data null when the form was not sent
     */
    private function getPage(?array $data = null): string
    {
        $page = new InstallPage(
            new Installer($this->dir, $this->dir . 'conf/', $this->strings()),
            'en',
            $this->strings(),
            $data ?? [],
            $data !== null
        );
        return $this->render($page);
    }

    private function render(InstallPage $page): string
    {
        ob_start();
        $page->out();
        return (string)ob_get_clean();
    }

    /**
     * @param array<string, mixed> $request
     */
    private function getRequestedPage(array $request): string
    {
        global $INPUT;
        $_GET = $request;
        $_REQUEST = $request;
        $INPUT = new Input();
        return $this->render(InstallPage::fromRequest($this->dir . 'conf/'));
    }

    public function testForm(): void
    {
        $html = $this->getPage();

        $this->assertStringContainsString('<html lang="en" dir="ltr">', $html);
        $this->assertMatchesRegularExpression('/id="acl"\s+checked="checked"/', $html);
        $this->assertStringContainsString('value="cc-by-sa" id="lic_cc-by-sa" checked="checked"', $html);
        $this->assertStringContainsString('<option value="0" selected="selected">', $html);
        $this->assertStringNotContainsString('<li>', substr($html, (int)strpos($html, 'width: 58%')));
    }

    public function testFormKeepsTheData(): void
    {
        global $lang;
        $data = ['title' => '<b>"Wiki"', 'policy' => '2', 'allowreg' => 'on', 'license' => 'cc-by', 'email' => 'x'];
        $html = $this->getPage($data + self::DATA);

        $this->assertStringContainsString('<li>' . sprintf($lang['i_badval'], $lang['email']) . '</li>', $html);
        $this->assertStringContainsString('value="&lt;b&gt;&quot;Wiki&quot;"', $html);
        $this->assertStringContainsString('<option value="2" selected="selected">', $html);
        $this->assertMatchesRegularExpression('/id="allowreg"\s+checked="checked"/', $html);
        $this->assertStringContainsString('id="lic_cc-by" checked="checked"', $html);
        $this->assertStringNotContainsString('secret', $html);
        $this->assertFileDoesNotExist($this->dir . 'conf/local.php');
    }

    public function testInstall(): void
    {
        global $lang;

        $this->assertStringContainsString('<p>' . $lang['i_success'] . '</p>', $this->getPage(self::DATA));
        $this->assertStringContainsString("'My Wiki'", $this->config('local.php'));
        $this->assertStringContainsString('<p>' . $lang['i_modified'] . '</p>', $this->getPage(self::DATA));
    }

    public function testWriteError(): void
    {
        global $lang;
        mkdir($this->dir . 'conf/plugins.local.php', 0700);
        $html = $this->getPage(self::DATA);

        $this->assertStringContainsString('<p>' . $lang['i_failure'] . '</p>', $html);
        $this->assertStringContainsString('conf/plugins.local.php', $html);
    }

    public function testFailedCheck(): void
    {
        global $lang;
        rmdir($this->dir . 'data/tmp');
        $html = $this->getPage(self::DATA);

        $this->assertStringContainsString('<p>' . $lang['i_problems'] . '</p>', $html);
        $this->assertStringContainsString($lang['i_retry'], $html);
        $this->assertFileDoesNotExist($this->dir . 'conf/local.php');
    }

    public function testLanguageOfTheRequest(): void
    {
        /** @var array<string, string> $lang */
        $lang = [];
        include DOKU_INC . 'inc/lang/cs/lang.php';
        $html = $this->getRequestedPage(['l' => 'cs', 'd' => ['title' => 'My Wiki', 'policy' => '1']]);

        $this->assertStringContainsString('<html lang="cs"', $html);
        $this->assertStringContainsString('<title>' . $lang['i_installer'] . '</title>', $html);
        $this->assertStringContainsString('<option value="cs" selected="selected">', $html);
        $this->assertStringContainsString('value="My Wiki"', $html);
        $this->assertStringContainsString('publicdomain/zero/1.0/deed.cs"', $html);
    }

    public function testUnknownLanguage(): void
    {
        $this->assertStringContainsString('<html lang="en"', $this->getRequestedPage(['l' => '../nope']));
    }

    public function testHelpIsEnglishWithoutTranslation(): void
    {
        $this->assertFileDoesNotExist(DOKU_INC . 'inc/lang/uz/install.html');
        $this->assertStringContainsString('<div lang="en" dir="ltr">', $this->getRequestedPage(['l' => 'uz']));
    }
}
