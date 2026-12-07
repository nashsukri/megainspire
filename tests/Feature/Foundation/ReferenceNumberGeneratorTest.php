<?php

namespace Tests\Feature\Foundation;

use App\Modules\Core\Services\ReferenceNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReferenceNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_references_follow_the_required_format_and_increment(): void
    {
        Carbon::setTestNow('2026-03-01 10:00:00');
        $generator = app(ReferenceNumberGenerator::class);

        $this->assertSame('MI-LD-2026-00001', $generator->nextInquiryReference());
        $this->assertSame('MI-LD-2026-00002', $generator->nextInquiryReference());
    }

    public function test_partner_references_have_an_independent_sequence(): void
    {
        Carbon::setTestNow('2026-03-01 10:00:00');
        $generator = app(ReferenceNumberGenerator::class);

        $generator->nextInquiryReference();

        $this->assertSame('MI-PTN-2026-00001', $generator->nextPartnerReference());
    }

    public function test_sequence_restarts_each_year(): void
    {
        $generator = app(ReferenceNumberGenerator::class);

        Carbon::setTestNow('2026-12-31 23:00:00');
        $generator->nextInquiryReference();
        $generator->nextInquiryReference();

        Carbon::setTestNow('2027-01-01 08:00:00');
        $this->assertSame('MI-LD-2027-00001', $generator->nextInquiryReference());
    }

    public function test_many_sequential_calls_never_duplicate(): void
    {
        $generator = app(ReferenceNumberGenerator::class);
        $refs = collect(range(1, 50))->map(fn () => $generator->next('MI-TEST'));

        $this->assertCount(50, $refs->unique());
    }
}
