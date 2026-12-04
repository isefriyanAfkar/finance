<?php

namespace Tests\Unit;

use App\Services\AmountParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AmountParserTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            ['25rb', 25000], ['25k', 25000], ['25ribu', 25000], ['1.5jt', 1500000], ['1,5jt', 1500000],
            ['2juta', 2000000], ['1.500.000', 1500000], ['Rp 50.000', 50000], ['Rp50000', 50000],
            ['300000', 300000], ['abc', null], ['1.5', null], ['', null],
        ];
    }

    #[DataProvider('amounts')]
    public function test_parse(string $in, ?int $out): void
    {
        $this->assertSame($out, AmountParser::parse($in));
    }

    public function test_extract_handles_separated_unit(): void
    {
        $this->assertSame([2000000, 'bonus proyek'], AmountParser::extract('bonus proyek 2 juta'));
        $this->assertSame([35000, 'kopi sama roti'], AmountParser::extract('kopi sama roti 35 ribu'));
        $this->assertSame([25000, 'makan siang'], AmountParser::extract('makan siang 25rb'));
        $this->assertNull(AmountParser::extract('halo'));
    }

    public function test_format(): void
    {
        $this->assertSame('Rp1.500.000', AmountParser::format(1500000));
    }
}
