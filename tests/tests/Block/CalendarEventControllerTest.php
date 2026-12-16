<?php

namespace Concrete\Tests\Block;

use Concrete\Block\CalendarEvent\Controller;
use Concrete\Core\Calendar\Event\EventOccurrenceService;
use Concrete\Core\Entity\Calendar\Calendar;
use Concrete\Core\Entity\Calendar\CalendarEvent;
use Concrete\Core\Entity\Calendar\CalendarEventVersionOccurrence;
use Concrete\Core\Http\Request;
use Concrete\Core\Permission\Response\Response as PermissionResponse;
use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Support\Facade\Facade;
use Concrete\Tests\TestCase;
use Mockery as M;

/**
 * Regression test for H1-4228145: a Calendar Event block in Request mode displayed any occurrence
 * named by the occurrenceID query parameter, without checking that the visitor may view its calendar.
 */
class CalendarEventControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        $app = Application::getFacadeApplication();
        $app->forgetInstance(EventOccurrenceService::class);
        Facade::clearResolvedInstance(EventOccurrenceService::class);
        parent::tearDown();
    }

    public function testRequestModeHidesOccurrenceFromCalendarVisitorCannotView(): void
    {
        $occurrence = $this->mockOccurrence(true, $this->mockCalendar(false));
        $controller = $this->createRequestModeController($occurrence);

        $this->assertNull($controller->getOccurrence());
    }

    public function testRequestModeShowsOccurrenceFromCalendarVisitorCanView(): void
    {
        $occurrence = $this->mockOccurrence(true, $this->mockCalendar(true));
        $controller = $this->createRequestModeController($occurrence);

        $this->assertSame($occurrence, $controller->getOccurrence());
    }

    public function testRequestModeHidesOccurrenceWithoutCalendar(): void
    {
        $occurrence = $this->mockOccurrence(true, null);
        $controller = $this->createRequestModeController($occurrence);

        $this->assertNull($controller->getOccurrence());
    }

    public function testRequestModeHidesUnapprovedOccurrence(): void
    {
        $occurrence = $this->mockOccurrence(false, $this->mockCalendar(true));
        $controller = $this->createRequestModeController($occurrence);

        $this->assertNull($controller->getOccurrence());
    }

    private function createRequestModeController($occurrence): Controller
    {
        $service = M::mock(EventOccurrenceService::class);
        $service->shouldReceive('getByID')->with(15)->andReturn($occurrence);
        $app = Application::getFacadeApplication();
        $app->instance(EventOccurrenceService::class, $service);
        Facade::clearResolvedInstance(EventOccurrenceService::class);

        $controller = new Controller();
        $controller->setRequest(new Request(['occurrenceID' => 15]));
        $mode = new \ReflectionProperty(Controller::class, 'mode');
        $mode->setAccessible(true);
        $mode->setValue($controller, 'R');

        return $controller;
    }

    private function mockOccurrence(bool $approved, $calendar)
    {
        $event = M::mock(CalendarEvent::class);
        $event->shouldReceive('isApproved')->andReturn($approved);
        $event->shouldReceive('getCalendar')->andReturn($calendar);

        $occurrence = M::mock(CalendarEventVersionOccurrence::class);
        $occurrence->shouldReceive('getEvent')->andReturn($event);

        return $occurrence;
    }

    private function mockCalendar(bool $canView)
    {
        $binding = 'test/calendar-event-block/permission-response/' . uniqid('', true);

        $response = M::mock(PermissionResponse::class)->shouldIgnoreMissing();
        $response->shouldReceive('testForErrors')->andReturn(false);
        $response->shouldReceive('canViewCalendar')->andReturn($canView);

        $app = Application::getFacadeApplication();
        $app->bind($binding, function () use ($response) {
            return $response;
        });

        $calendar = M::mock(Calendar::class);
        $calendar->shouldReceive('getPermissionObjectIdentifier')->andReturn(uniqid('calendar', true));
        $calendar->shouldReceive('getPermissionResponseClassName')->andReturn($binding);
        $calendar->shouldReceive('getPermissionObjectKeyCategoryHandle')->andReturn(null);

        return $calendar;
    }
}