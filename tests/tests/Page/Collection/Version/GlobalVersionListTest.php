<?php

declare(strict_types=1);

namespace Concrete\Tests\Page\Collection\Version;

use Concrete\Core\Page\Collection\Version\GlobalVersionList;
use Concrete\Tests\TestCase;

defined('C5_EXECUTE') or die('Access Denied.');

class GlobalVersionListTest extends TestCase
{
    public function testApprovalDateFiltersBindBothTimesWithSeconds(): void
    {
        $start = '2026-03-01 09:12:34';
        $end = '2026-03-02 18:25:46';
        $list = new GlobalVersionList();
        $list->filterByApprovedAfter(new \DateTime($start));
        $list->filterByApprovedBefore(new \DateTime($end));

        static::assertSame([$start, $end], array_values($list->getQueryObject()->getParameters()));
    }
}
