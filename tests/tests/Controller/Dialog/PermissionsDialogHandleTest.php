<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Dialog;

use Concrete\Controller\Dialog\Board\Permissions as BoardPermissions;
use Concrete\Controller\Dialog\Calendar\Permissions as CalendarPermissions;
use Concrete\Core\Error\UserMessageException;
use Concrete\Core\Http\Request;
use Concrete\Tests\TestCase;

class PermissionsDialogHandleTest extends TestCase
{
    public static function invalidHandles(): iterable
    {
        yield ['..\\file\\import'];
        yield ['../file/import'];
        yield ['..%5Cfile%5Cimport'];
        yield ['file'];
        yield ['user'];
        yield ['miscellaneous'];
        yield ['calendar/../../file/import'];
        yield [''];
    }

    /**
     * @dataProvider invalidHandles
     */
    public function testCalendarDialogRejectsUnknownHandles(string $handle)
    {
        $controller = new CalendarPermissions();
        $controller->setRequest(Request::create('/ccm/calendar/dialogs/permissions/x'));
        $this->expectException(UserMessageException::class);
        $controller->view($handle);
    }

    /**
     * @dataProvider invalidHandles
     */
    public function testBoardDialogRejectsUnknownHandles(string $handle)
    {
        $controller = new BoardPermissions();
        $controller->setRequest(Request::create('/ccm/system/dialogs/boards/permissions/x'));
        $this->expectException(UserMessageException::class);
        $controller->view($handle);
    }

    public function testCalendarDialogRequiresCalendar()
    {
        $controller = new CalendarPermissions();
        $controller->setRequest(Request::create('/ccm/calendar/dialogs/permissions/calendar'));
        $this->expectException(UserMessageException::class);
        $controller->view('calendar');
    }

    public function testBoardDialogRequiresBoard()
    {
        $controller = new BoardPermissions();
        $controller->setRequest(Request::create('/ccm/system/dialogs/boards/permissions/board'));
        $this->expectException(UserMessageException::class);
        $controller->view('board');
    }
}