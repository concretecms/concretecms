<?php

declare(strict_types=1);

namespace Concrete\Tests\Health\Report\Finding;

use Concrete\Core\Entity\Health\Report\Result;
use Concrete\Core\Health\Report\Finding\CsvWriter;
use Concrete\Tests\TestCase;

defined('C5_EXECUTE') or die('Access Denied.');

class CsvWriterTest extends TestCase
{
    public function testDownloadFilenameHasOneCsvExtension(): void
    {
        $result = new Result();
        $result->setName('Sample report');

        $response = app(CsvWriter::class)->outputResultFindings($result);

        static::assertSame('attachment; filename=sample_report.csv', $response->headers->get('Content-Disposition'));
    }
}
