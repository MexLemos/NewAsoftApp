<?php

namespace Tests\Unit;

use App\Services\RegistrationSecurityService;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class RegistrationSecurityAndSmsTest extends TestCase
{
    public function test_disposable_and_suspicious_emails_are_rejected(): void
    {
        $service = new RegistrationSecurityService();
        $request = Request::create('/register', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);

        $this->assertNotNull($service->inspectSuspiciousInput('Bot User', 'spam@mailinator.com', $request));
        $this->assertNotNull($service->inspectSuspiciousInput('Bot User', 'temp@10minutemail.com', $request));
        $this->assertNotNull($service->inspectSuspiciousInput('Bot User', 'bad@domain.tk', $request));
        $this->assertNotNull($service->inspectSuspiciousInput('Bot User', 'a.b.c.d.e@gmail.com', $request));
        $this->assertNotNull($service->inspectSuspiciousInput('Visit https://spam.com', 'valid@gmail.com', $request));

        // Legitimate Angolan / regular email passes
        $this->assertNull($service->inspectSuspiciousInput('João Manuel', 'joao.manuel@softmedia-ao.com', $request));
        $this->assertNull($service->inspectSuspiciousInput('Maria Silva', 'mariasilva92@gmail.com', $request));
    }

    public function test_bot_traps_block_honeypot_and_fast_submission(): void
    {
        $service = new RegistrationSecurityService();

        // Honeypot filled
        $hpReq = Request::create('/register', 'POST', [
            'website_reg_hp' => 'http://bot.example',
            '_reg_ts' => Crypt::encryptString((string) (now()->timestamp - 10)),
        ]);
        $this->assertTrue($service->verifyBotTraps($hpReq)['blocked']);

        // Too fast (< 3s)
        $fastReq = Request::create('/register', 'POST', [
            '_reg_ts' => Crypt::encryptString((string) now()->timestamp),
        ]);
        $this->assertTrue($service->verifyBotTraps($fastReq)['blocked']);

        // Normal human timing (>= 3s)
        $okReq = Request::create('/register', 'POST', [
            '_reg_ts' => Crypt::encryptString((string) (now()->timestamp - 15)),
        ]);
        $this->assertFalse($service->verifyBotTraps($okReq)['blocked']);
    }

    public function test_email_normalization(): void
    {
        $service = new RegistrationSecurityService();

        $this->assertSame('aluno@example.com', $service->normalizeEmail('  ALUNO@Example.COM '));
        $this->assertNull($service->normalizeEmail('   '));
        $this->assertNull($service->normalizeEmail(null));
    }

    public function test_sms_angolan_phone_normalization(): void
    {
        $sms = new SmsService();

        $res1 = $sms->normalizePhone('923 456 789');
        $this->assertSame('+244923456789', $res1['e164']);
        $this->assertSame('923456789', $res1['local']);

        $res2 = $sms->normalizePhone('+244 912-345-678');
        $this->assertSame('+244912345678', $res2['e164']);
        $this->assertSame('912345678', $res2['local']);

        $this->assertNull($sms->normalizePhone('123'));
    }
}
