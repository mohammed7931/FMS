<?php
namespace Tests\Unit;
use App\Support\NameKey;
use PHPUnit\Framework\TestCase;
class NameKeyTest extends TestCase {
    public function test_plate_keeps_leading_zeros(): void { $this->assertSame('001a',NameKey::make(' ۰۰١A ')); }
}
