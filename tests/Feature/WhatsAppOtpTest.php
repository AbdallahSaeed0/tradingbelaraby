<?php

namespace Tests\Feature;

use App\Services\VerificationSettingsService;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** WhatsApp code rules. Needs no database. */
class WhatsAppOtpTest extends TestCase
{
    private const PHONE = '+201001234567';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->mock(VerificationSettingsService::class, fn ($m) => $m->shouldReceive('getWhatsappConfig')->andReturn([
            'token' => 'test-token', 'phone_number_id' => '111', 'otp_template' => 'tba_verify_code', 'api_version' => 'v1.0',
        ]));
    }

    private function sentCode(): string
    {
        return Http::recorded()->last()[0]['template']['components'][0]['parameters'][0]['text'];
    }

    public function test_sends_the_approved_template_and_accepts_the_code_once(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'x']]])]);
        $service = new WhatsAppService();

        $this->assertSame('sent', $service->requestOtp(self::PHONE));
        Http::assertSent(fn ($r) => $r->url() === 'https://graph.facebook.com/v1.0/111/messages'
            && $r['to'] === '201001234567'
            && $r['template']['name'] === 'tba_verify_code'
            && $r['template']['language']['code'] === 'ar'
            && $r['template']['components'][1]['parameters'][0]['text'] === $r['template']['components'][0]['parameters'][0]['text']);

        $code = $this->sentCode();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue($service->verifyOtp('01001234567', $code));
        $this->assertFalse($service->verifyOtp(self::PHONE, $code));
    }

    public function test_code_dies_after_five_wrong_tries_and_after_ten_minutes(): void
    {
        Http::fake(['*' => Http::response([])]);
        $service = new WhatsAppService();

        $service->requestOtp(self::PHONE);
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($service->hasActiveOtp(self::PHONE));
            $this->assertFalse($service->verifyOtp(self::PHONE, '000000'));
        }
        $this->assertFalse($service->verifyOtp(self::PHONE, $this->sentCode()));

        $service->requestOtp(self::PHONE);
        $this->travel(11)->minutes();
        $this->assertFalse($service->verifyOtp(self::PHONE, $this->sentCode()));
    }

    public function test_three_codes_per_hour_and_failed_sends_do_not_count(): void
    {
        $down = true;
        Http::fake(function () use (&$down) {
            return $down ? Http::response(['error' => ['code' => 190]], 401) : Http::response([]);
        });
        $service = new WhatsAppService();

        for ($i = 0; $i < 4; $i++) {
            $this->assertSame('unavailable', $service->requestOtp(self::PHONE));
        }
        $down = false;
        for ($i = 0; $i < 3; $i++) {
            $this->assertSame('sent', $service->requestOtp(self::PHONE));
        }
        $this->assertSame('limited', $service->requestOtp(self::PHONE));
        $this->travel(61)->minutes();
        $this->assertSame('sent', $service->requestOtp(self::PHONE));
    }

    public function test_ten_codes_per_day_from_one_ip(): void
    {
        Http::fake(['*' => Http::response([])]);
        $service = new WhatsAppService();

        for ($i = 0; $i < 10; $i++) {
            $this->assertSame('sent', $service->requestOtp('+20100123450' . $i));
        }
        $this->travel(2)->hours();
        $this->assertSame('limited', $service->requestOtp('+201001234599'));
        $this->travel(23)->hours();
        $this->assertSame('sent', $service->requestOtp('+201001234599'));
    }

    public function test_webhook_failure_marks_the_number_as_not_on_whatsapp(): void
    {
        Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        $service = new WhatsAppService();
        $service->requestOtp(self::PHONE);
        $this->assertNull($service->deliveryFailure(self::PHONE));

        $this->postJson('/api/whatsapp/webhook', ['entry' => [['changes' => [['value' => ['statuses' => [
            ['id' => 'wamid.other', 'status' => 'failed', 'errors' => [['code' => 131026]]],
            ['id' => 'wamid.1', 'status' => 'failed', 'errors' => [['code' => 131026, 'title' => 'Message undeliverable']]],
        ]]]]]]])->assertOk();

        $this->assertSame('invalid', $service->deliveryFailure(self::PHONE));
    }

    public function test_undeliverable_number_is_reported_as_invalid(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 131026]], 400)]);
        $this->assertSame('invalid', (new WhatsAppService())->requestOtp(self::PHONE));
    }

    public function test_phone_rule_checks_the_length_for_known_countries(): void
    {
        foreach (['+201001234567', '+966512345678', '+971501234567', '+14155552671'] as $ok) {
            $this->assertTrue(\App\Rules\InternationalPhone::isValid($ok), $ok);
        }
        foreach (['+201515643513215', '+20100123456', '+96651234567', '01001234567', ''] as $bad) {
            $this->assertFalse(\App\Rules\InternationalPhone::isValid($bad), $bad);
        }
    }

    public function test_arabic_digits_are_read_as_numbers(): void
    {
        $this->assertSame('+20 1234567890', WhatsAppService::latinDigits('+۲۰ ١٢٣٤٥٦٧٨٩٠'));
    }
}
