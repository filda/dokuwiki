<?php

namespace dokuwiki\test\Rendering;

use Doku_Renderer;
use Doku_Renderer_xhtml;
use Doku_Renderer_xhtmlsummary;
use dokuwiki\Rendering\RendererFactory;
use dokuwiki\test\mock\MessageCollector;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\DataProvider;

class RendererFactoryTest extends DokuWikiTest
{
    use MessageCollector;

    public function setUp(): void
    {
        parent::setUp();
        $this->collectMessages();
    }

    private function plugin(string $format): Doku_Renderer
    {
        return new class ($format) extends Doku_Renderer {
            public function __construct(private readonly string $format)
            {
            }

            public function getFormat(): string
            {
                return $this->format;
            }
        };
    }

    private function create(?object $plugin, string $mode, string $name): ?Doku_Renderer
    {
        return (new RendererFactory(static fn(): ?object => $plugin))->create($mode, $name);
    }

    public function testBundledRenderer(): void
    {
        $this->assertInstanceOf(Doku_Renderer_xhtmlsummary::class, $this->create(null, 'xhtml', 'xhtmlsummary'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideFormats(): array
    {
        return ['xhtml' => ['xhtml', 'xhtml'], 'the format matters only for xhtml' => ['odt', 'other']];
    }

    #[DataProvider('provideFormats')]
    public function testPlugin(string $mode, string $format): void
    {
        $plugin = $this->plugin($format);

        $this->assertSame($plugin, $this->create($plugin, $mode, 'my'));
    }

    public function testPluginWithTheWrongFormatIsReplaced(): void
    {
        $renderer = $this->create($this->plugin('other'), 'xhtml', 'my');

        $this->assertInstanceOf(Doku_Renderer_xhtml::class, $renderer);
        $this->assertFalse($renderer->info['cache']);
    }

    /**
     * @return array<string, array{string, bool, string}>
     */
    public static function provideMissing(): array
    {
        return [
            'xhtml' => [
                'xhtml',
                true,
                "No renderer 'my' found for mode 'xhtml', check your plugins and the 'renderer_xhtml' config setting."
                . '<br/>Attempting to fallback to the bundled renderer.',
            ],
            'other bundled format' => [
                'metadata',
                true,
                "No renderer 'my' found for mode 'metadata', check your plugins."
                . '<br/>Attempting to fallback to the bundled renderer.',
            ],
            'unknown format' => ['odt', false, "No renderer 'my' found for mode 'odt'"],
        ];
    }

    #[DataProvider('provideMissing')]
    public function testMissingRenderer(string $mode, bool $hasFallback, string $message): void
    {
        $this->assertSame($hasFallback, $this->create(null, $mode, 'my') !== null);
        $this->assertSame([$message], $this->messages);
    }
}
