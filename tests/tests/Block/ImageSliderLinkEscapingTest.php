<?php

namespace Concrete\Tests\Block;

use Concrete\Tests\TestCase;

/**
 * Regression tests for #13304: the Image Slider link URL must be HTML-escaped
 * in the edit dialog's underscore template and in every front-end view template.
 *
 * These are source-level checks: rendering the underscore template needs a browser,
 * and rendering the view templates needs a current page.
 */
class ImageSliderLinkEscapingTest extends TestCase
{
    public function testEditDialogEscapesLinkUrl(): void
    {
        $source = $this->readCoreFile('blocks/image_slider/form_setup_html.php');

        // "<%=" interpolates raw in underscore templates; "<%-" HTML-escapes.
        $this->assertDoesNotMatchRegularExpression('/<%=\s*link_url\s*%>/', $source);
        $this->assertMatchesRegularExpression('/value="<%-\s*link_url\s*%>"/', $source);
    }

    public static function provideViewTemplates(): array
    {
        return [
            ['blocks/image_slider/view.php'],
            ['themes/atomik/blocks/image_slider/view.php'],
            ['themes/atomik/blocks/image_slider/templates/hero_slider.php'],
        ];
    }

    /**
     * @dataProvider provideViewTemplates
     */
    public function testViewTemplateEscapesLinkUrl(string $relativePath): void
    {
        $source = $this->readCoreFile($relativePath);

        $this->assertStringContainsString('linkURL', $source);
        // No raw "echo $row['linkURL']" / "<?= $row['linkURL']" output.
        $this->assertDoesNotMatchRegularExpression(
            '/(?:echo|<\?=)\s*\$row\[\s*[\'"]linkURL[\'"]\s*\]/',
            $source
        );
        $this->assertMatchesRegularExpression(
            '/href="<\?(?:php\s+echo|=)\s*h\(\s*\$row\[\s*[\'"]linkURL[\'"]\s*\]\s*\)/',
            $source
        );
    }

    private function readCoreFile(string $relativePath): string
    {
        $path = DIR_BASE_CORE . '/' . $relativePath;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}