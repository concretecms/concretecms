<?php

declare(strict_types=1);

namespace Concrete\Tests\Calendar\Event;

use Concrete\Controller\Dialog\Frontend\Event as FrontendEventDialog;
use Concrete\Core\Entity\Calendar\Calendar;
use Concrete\Core\Entity\Calendar\CalendarEvent;
use Concrete\Core\Entity\Calendar\CalendarEventVersion;
use Concrete\Core\Entity\Calendar\CalendarEventVersionOccurrence;
use Concrete\Tests\TestCase;
use ReflectionClass;

class FrontendEventDialogTest extends TestCase
{
    public function testApprovedOccurrenceInSameCalendarIsViewable(): void
    {
        $calendar = $this->makeCalendar(1);
        $occurrence = $this->makeOccurrence($calendar, true);

        $this->assertTrue($this->callGuard($occurrence, $calendar));
    }

    public function testUnapprovedOccurrenceIsNotViewable(): void
    {
        // Covers both drafts and withdrawn (unapproved) events.
        $calendar = $this->makeCalendar(1);
        $occurrence = $this->makeOccurrence($calendar, false);

        $this->assertFalse($this->callGuard($occurrence, $calendar));
    }

    public function testOccurrenceFromOtherCalendarIsNotViewable(): void
    {
        $calendar = $this->makeCalendar(1);
        $other = $this->makeCalendar(2);
        $occurrence = $this->makeOccurrence($other, true);

        $this->assertFalse($this->callGuard($occurrence, $calendar));
    }

    public function testMissingOccurrenceIsNotViewable(): void
    {
        $this->assertFalse($this->callGuard(null, $this->makeCalendar(1)));
    }

    private function callGuard($occurrence, $calendar): bool
    {
        $class = new ReflectionClass(FrontendEventDialog::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('isOccurrenceViewable');
        $method->setAccessible(true);

        return $method->invoke($controller, $occurrence, $calendar);
    }

    private function makeCalendar(int $id): Calendar
    {
        $calendar = $this->createMock(Calendar::class);
        $calendar->method('getID')->willReturn($id);

        return $calendar;
    }

    private function makeOccurrence(Calendar $calendar, bool $approved): CalendarEventVersionOccurrence
    {
        $event = $this->createMock(CalendarEvent::class);
        $event->method('getCalendar')->willReturn($calendar);

        $version = $this->createMock(CalendarEventVersion::class);
        $version->method('isApproved')->willReturn($approved);
        $version->method('getEvent')->willReturn($event);

        $occurrence = $this->createMock(CalendarEventVersionOccurrence::class);
        $occurrence->method('getEvent')->willReturn($event);
        $occurrence->method('getVersion')->willReturn($version);

        return $occurrence;
    }
}