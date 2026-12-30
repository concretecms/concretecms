<?php

declare(strict_types=1);

namespace Concrete\Tests\Health;

use Concrete\Controller\SinglePage\Dashboard\Reports\Health\Details;
use Concrete\Core\Application\Application;
use Concrete\Core\Entity\Health\Report\Result;
use Concrete\Core\Error\ErrorList\ErrorList;
use Concrete\Core\Error\UserMessageHttpException;
use Concrete\Core\Health\Report\Command\DeleteReportResultCommand;
use Concrete\Core\Health\Report\Finding\CsvWriter;
use Concrete\Core\Http\Request;
use Concrete\Core\Navigation\Breadcrumb\Dashboard\DashboardBreadcrumb;
use Concrete\Core\Validation\CSRF\Token;
use Concrete\Tests\TestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

defined('C5_EXECUTE') or die('Access Denied.');

class ReportDetailsControllerTest extends TestCase
{
    private const RESULT_ID = 'existing-result';

    /**
     * @dataProvider missingResults
     */
    public function testMissingResultReturnsNotFound(string $action, $id): void
    {
        $controller = $this->createController($id);
        $controller->token->expects(static::never())->method('validate');
        $arguments = $action === 'delete' ? [] : [$id];

        try {
            $controller->{$action}(...$arguments);
            static::fail('A missing report must stop the action.');
        } catch (UserMessageHttpException $error) {
            static::assertSame(404, $error->getStatusCode());
            static::assertSame('Invalid result ID.', $error->getMessage());
        }
    }

    public static function missingResults(): iterable
    {
        $ids = [null, '', 0, '0', -1, 'not-an-id', 2147483647, '00000000-0000-0000-0000-000000000000'];
        foreach (['view', 'export', 'delete'] as $action) {
            foreach ($ids as $id) {
                yield $action . ' with ' . var_export($id, true) => [$action, $id];
            }
        }
    }

    public function testExistingResultDisplaysReport(): void
    {
        $result = $this->createMock(Result::class);
        $controller = $this->createViewController($result);

        static::assertNull($controller->view(self::RESULT_ID));
        static::assertSame($result, $controller->get('result'));
    }

    public function testExistingResultCanBeExported(): void
    {
        $result = $this->createMock(Result::class);
        $controller = $this->createController(self::RESULT_ID, $result);
        $controller->token->expects(static::once())->method('validate')->with('export', 'valid-token')->willReturn(true);
        $response = new StreamedResponse();
        $writer = $this->createMock(CsvWriter::class);
        $writer->expects(static::once())->method('outputResultFindings')->with($result)->willReturn($response);
        $app = $this->createMock(Application::class);
        $app->expects(static::once())->method('make')->with(CsvWriter::class)->willReturn($writer);
        $controller->setApplication($app);

        static::assertSame($response, $controller->export(self::RESULT_ID, 'valid-token'));
    }

    public function testDeleteDispatchesCommandForExistingResult(): void
    {
        $result = $this->createConfiguredMock(Result::class, ['getId' => self::RESULT_ID]);
        $controller = $this->createViewController($result);
        $controller->token->expects(static::once())->method('validate')->with('delete')->willReturn(true);
        self::setNonPublicPropertyValue($controller, 'error', new ErrorList());
        $app = $this->createMock(Application::class);
        $app->expects(static::once())->method('executeCommand')->with(new DeleteReportResultCommand(self::RESULT_ID));
        $controller->setApplication($app);
        $response = new RedirectResponse('/dashboard/reports/health');
        $controller->expects(static::once())->method('buildRedirect')->with(['/dashboard/reports/health'])->willReturn($response);

        static::assertSame($response, $controller->delete());
    }

    private function createViewController(Result $result): Details
    {
        $controller = $this->createController(self::RESULT_ID, $result);
        $result->method('getName')->willReturn('Test report');
        $result->method('getWeightedFindings')->willReturn([]);
        $breadcrumb = new DashboardBreadcrumb();
        $controller->expects(static::once())->method('createBreadcrumb')->willReturn($breadcrumb);
        $controller->expects(static::once())->method('setBreadcrumb')->with($breadcrumb);

        return $controller;
    }

    private function createController($id, ?Result $result = null): Details
    {
        $controller = $this->createPartialMock(Details::class, ['createBreadcrumb', 'setBreadcrumb', 'flash', 'buildRedirect']);
        $controller->token = $this->createMock(Token::class);
        $controller->setRequest(new Request([], $id === null ? [] : ['resultID' => $id]));
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($id ? static::once() : static::never())->method('find')->with(Result::class, $id)->willReturn($result);
        self::setNonPublicPropertyValue($controller, 'entityManager', $entityManager);

        return $controller;
    }
}
