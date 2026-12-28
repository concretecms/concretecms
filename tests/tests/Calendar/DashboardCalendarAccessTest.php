<?php

declare(strict_types=1);

namespace Concrete\Tests\Calendar;

use Concrete\Controller\SinglePage\Dashboard\Calendar\Add;
use Concrete\Controller\SinglePage\Dashboard\Calendar\Permissions;
use Concrete\Core\Cache\Level\RequestCache;
use Concrete\Core\Calendar\Calendar\CalendarService;
use Concrete\Core\Entity\Calendar\Calendar;
use Concrete\Core\Error\UserMessageHttpException;
use Concrete\Core\Page\Page;
use Concrete\Core\Permission\Key\Key;
use Concrete\Core\Permission\Response\Response as PermissionResponse;
use Concrete\Core\Support\Facade\Facade;
use Concrete\Tests\TestCase;
use Symfony\Component\HttpFoundation\Response;

defined('C5_EXECUTE') or die('Access Denied.');

class DashboardCalendarAccessTest extends TestCase
{
    /**
     * @dataProvider restrictedViews
     */
    public function testUnavailableCalendarIsForbidden(string $class, ?int $calendarID, ?string $deniedPermission): void
    {
        $cache = new RequestCache();
        $calendar = null;
        if ($deniedPermission !== null) {
            $calendar = $this->createMock(Calendar::class);
            $calendar->method('getPermissionObjectIdentifier')->willReturn($calendarID);
            $response = $this->createMock(PermissionResponse::class);
            $response->expects(static::once())->method('__call')->with($deniedPermission, [])->willReturn(false);
            $cache->save($cache->getItem('permission/response/' . get_class($calendar) . '/' . $calendarID)->set($response));
        } else {
            $key = $this->createMock(Key::class);
            $key->expects(static::never())->method('validate');
            $cache->save($cache->getItem('permission_keys')->set([
                'edit_calendar' => $key,
                'edit_calendar_permissions' => $key,
            ]));
        }
        $service = $this->createMock(CalendarService::class);
        $lookups = $calendarID === null ? static::never() : static::once();
        $service->expects($lookups)->method('getByID')->with($calendarID)->willReturn($calendar);
        $previousService = app(CalendarService::class);
        $cacheKey = app()->getAlias('cache/request');
        $previousCache = app($cacheKey);
        $controller = new $class($this->createMock(Page::class));
        try {
            app()->instance(CalendarService::class, $service);
            app()->instance($cacheKey, $cache);
            Facade::clearResolvedInstance(CalendarService::class);
            $controller->view($calendarID);
            static::fail('An unavailable calendar must not be displayed.');
        } catch (UserMessageHttpException $error) {
            static::assertSame(Response::HTTP_FORBIDDEN, $error->getStatusCode());
            static::assertSame(t('Access Denied.'), $error->getMessage());
            static::assertNull($controller->get('calendar'));
        } finally {
            app()->instance(CalendarService::class, $previousService);
            app()->instance($cacheKey, $previousCache);
            Facade::clearResolvedInstance(CalendarService::class);
        }
    }

    public static function restrictedViews(): array
    {
        return [
            'missing calendar on edit' => [Add::class, 6, null],
            'missing calendar on permissions' => [Permissions::class, 6, null],
            'no calendar selected on permissions' => [Permissions::class, null, null],
            'no edit permission' => [Add::class, 6, 'canEditCalendar'],
            'no permissions management' => [Permissions::class, 6, 'canEditCalendarPermissions'],
        ];
    }
}
