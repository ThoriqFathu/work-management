<?php
namespace Tests\Unit\Antrol;

use App\Services\Antrol\AntrolCommandParser;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

final class AntrolCommandParserTest extends TestCase
{
    public function test_defaults_and_aliases(): void
    {
        $parser = new AntrolCommandParser();
        $this->assertSame(['tanggal'=>'2026-12-19','targets'=>['rsud','rsia']], $parser->parse('/info-antrol', '2026-12-19'));
        $this->assertSame(['tanggal'=>'2026-12-16','targets'=>['rsud']], $parser->parse('/INFO-ANTROL 2026-12-16 rsudk', '2026-12-19'));
    }
    public function test_invalid_parameters(): void
    {
        foreach (['2026-02-30','2026-12-20','rsia rsud','foo','2026-12-16 2026-12-17'] as $suffix) {
            try {
                (new AntrolCommandParser())->parse('/info-antrol '.$suffix, '2026-12-19');
                $this->fail('Invalid parameter accepted: '.$suffix);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
