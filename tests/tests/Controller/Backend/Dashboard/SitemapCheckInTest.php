<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Backend\Dashboard;

use Concrete\Controller\Backend\Dashboard\SitemapCheckIn;
use Concrete\Core\Page\Page;
use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Validation\CSRF\Token;
use Concrete\Tests\TestCase;

class SitemapCheckInTest extends TestCase
{
    private $originalToken;

    public function setUp(): void
    {
        parent::setUp();
        $app = Application::getFacadeApplication();
        $this->originalToken = $app->make(Token::class);
        $token = $this->createMock(Token::class);
        $token->method('validate')->willReturn(true);
        $app->instance(Token::class, $token);
    }

    public function tearDown(): void
    {
        Application::getFacadeApplication()->instance(Token::class, $this->originalToken);
        parent::tearDown();
    }

    public function testCheckInDeniedWithoutPermission()
    {
        $page = $this->createMock(Page::class);
        $page->expects($this->never())->method('forceCheckIn');

        $response = $this->createController($page, false)->view();

        $this->assertNotSame('true', $response->getContent());
    }

    public function testCheckInAllowedWithPermission()
    {
        $page = $this->createMock(Page::class);
        $page->expects($this->once())->method('forceCheckIn');

        $response = $this->createController($page, true)->view();

        $this->assertSame('true', $response->getContent());
    }

    private function createController(Page $page, bool $allowed): SitemapCheckIn
    {
        $controller = new class($page, $allowed) extends SitemapCheckIn {
            private $testPage;
            private $testAllowed;

            public function __construct(Page $page, bool $allowed)
            {
                parent::__construct();
                $this->testPage = $page;
                $this->testAllowed = $allowed;
            }

            protected function getPage(): ?Page
            {
                return $this->testPage;
            }

            protected function canCheckIn(Page $page): bool
            {
                return $this->testAllowed;
            }
        };
        $controller->setApplication(Application::getFacadeApplication());

        return $controller;
    }
}