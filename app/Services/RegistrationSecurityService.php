<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class RegistrationSecurityService
{
    /**
     * Domínios de e-mail descartáveis / temporários frequentemente usados por bots e spam.
     */
    protected array $disposableDomains = [
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org',
        'guerrillamailblock.com', 'grr.la', 'sharklasers.com', 'pokemail.net',
        '10minutemail.com', '10minutemail.net', '10minmail.com',
        'tempmail.com', 'tempmail.net', 'tempmail.org', 'temp-mail.org', 'temp-mail.io',
        'tmpmail.org', 'tmpmail.net', 'yopmail.com', 'yopmail.fr', 'yopmail.net',
        'throwawaymail.com', 'trashmail.com', 'trashmail.net', 'trashmail.org',
        'getnada.com', 'nada.email', 'dispostable.com', 'fakeinbox.com',
        'maildrop.cc', 'mohmal.com', 'emailondeck.com', 'mintemail.com',
        'mytemp.email', 'burnermail.io', 'mailnesia.com', 'mailcatch.com',
        'discard.email', 'tempr.email', 'dropmail.me', 'harakirimail.com',
        'spam4.me', 'inboxkitten.com', 'emailfake.com', 'generator.email',
        'crazymailing.com', 'moakt.com', 'tmail.ws', 'anonbox.net',
        'fakemailgenerator.com', 'tempinbox.com', 'mailtemp.info', '1secmail.com',
        '1secmail.org', '1secmail.net', 'mail.tm', 'spambog.com', 'spambog.de',
        'spambog.ru', 'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org',
        'bccto.me', 'chacuo.net', '0-mail.com', 'deadaddress.com', 'jetable.org',
        'meltmail.com', 'binkmail.com', 'bobmail.info', 'tempmailo.com',
        'emailtemp.org', 'getairmail.com', 'mailtothis.com', 'luxusmail.org',
    ];

    /**
     * TLDs gratuitos/descartáveis de altíssimo abuso por bots automatizados.
     */
    protected array $suspiciousTlds = [
        'tk', 'ml', 'ga', 'cf', 'gq', 'click', 'loan', 'zip', 'mov', 'xin', 'top',
    ];

    /**
     * Gera um desafio matemático simples + token de tempo para validar submissão humana.
     */
    public function generateChallenge(Request $request): array
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);

        $request->session()->put('reg_captcha_answer', $a + $b);
        $request->session()->put('reg_captcha_question', "{$a} + {$b}");

        return [
            'question' => "{$a} + {$b}",
            'token'    => Crypt::encryptString((string) now()->timestamp),
        ];
    }

    /**
     * Normaliza o e-mail para minúsculas sem espaços extras.
     */
    public function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $trimmed = trim($email);
        return $trimmed === '' ? null : mb_strtolower($trimmed, 'UTF-8');
    }

    /**
     * Verifica armadilhas anti-bot (honeypots e tempo mínimo de preenchimento).
     */
    public function verifyBotTraps(Request $request): array
    {
        if ($request->filled('website_reg_hp') || $request->filled('company_fax_hp')) {
            $this->logSecurityEvent('Registo bloqueado por honeypot (bot)', $request);
            return ['blocked' => true, 'reason' => 'honeypot'];
        }

        $token = $request->input('_reg_ts');
        if (empty($token)) {
            $this->logSecurityEvent('Registo bloqueado: token de tempo em falta (bot)', $request);
            return ['blocked' => true, 'reason' => 'missing_timestamp'];
        }

        try {
            $issuedAt = (int) Crypt::decryptString($token);
            $elapsed = now()->timestamp - $issuedAt;

            // Menos de 3 segundos indica submissão automatizada por script/bot
            if ($elapsed < 3) {
                $this->logSecurityEvent('Registo bloqueado: preenchimento demasiado rápido (' . $elapsed . 's)', $request);
                return ['blocked' => true, 'reason' => 'too_fast'];
            }

            // Token com mais de 2 horas expirado
            if ($elapsed > 7200) {
                return ['blocked' => false, 'expired' => true, 'reason' => 'expired'];
            }
        } catch (\Throwable $e) {
            $this->logSecurityEvent('Registo bloqueado: token de segurança adulterado', $request);
            return ['blocked' => true, 'reason' => 'invalid_token'];
        }

        return ['blocked' => false, 'reason' => null];
    }

    /**
     * Valida a resposta do desafio matemático anti-bot.
     */
    public function verifyMathChallenge(Request $request): bool
    {
        $expected = $request->session()->pull('reg_captcha_answer');
        $request->session()->forget('reg_captcha_question');

        if ($expected === null) {
            return false;
        }

        $given = trim((string) $request->input('security_answer', ''));
        return $given !== '' && ctype_digit($given) && (int) $given === (int) $expected;
    }

    /**
     * Inspeciona nome e e-mail para detetar padrões de spam, bots e e-mails descartáveis/suspeitos.
     *
     * @return string|null Mensagem de erro se suspeito, ou null se válido.
     */
    public function inspectSuspiciousInput(string $name, string $normalizedEmail, Request $request): ?string
    {
        // 1. Nome contendo links, URLs ou tags HTML/scripts
        if (preg_match('/(https?:\/\/|www\.|<[^>]+>|javascript:|\.[a-z]{2,4}\/)/i', $name)) {
            $this->logSecurityEvent('Registo rejeitado: nome suspeito com URL/HTML', $request, ['name' => $name]);
            return 'O nome informado contém caracteres ou links não permitidos.';
        }

        // 2. Estrutura do e-mail
        if (!str_contains($normalizedEmail, '@')) {
            return 'Endereço de e-mail inválido.';
        }

        [$localPart, $domain] = explode('@', $normalizedEmail, 2);
        $domain = rtrim($domain, '.');

        // 3. Domínios descartáveis / temporários
        if ($this->isDisposableDomain($domain)) {
            $this->logSecurityEvent('Registo rejeitado: e-mail temporário/descartável (' . $domain . ')', $request, ['email' => $normalizedEmail]);
            return 'Não são permitidos e-mails temporários ou descartáveis. Utilize um e-mail pessoal ou institucional válido.';
        }

        // 4. TLDs de alto abuso por bots
        $domainParts = explode('.', $domain);
        $tld = end($domainParts);
        if (in_array($tld, $this->suspiciousTlds, true)) {
            $this->logSecurityEvent('Registo rejeitado: domínio de e-mail suspeito (.' . $tld . ')', $request, ['email' => $normalizedEmail]);
            return 'O domínio de e-mail informado foi sinalizado como suspeito. Utilize outro endereço de e-mail.';
        }

        // 5. Truque excessivo de pontos no local-part (ex: a.b.c.d.e@gmail.com usado por bots)
        if (substr_count($localPart, '.') >= 4) {
            $this->logSecurityEvent('Registo rejeitado: padrão de e-mail suspeito (excesso de pontos)', $request, ['email' => $normalizedEmail]);
            return 'O formato deste endereço de e-mail foi sinalizado como suspeito. Utilize um e-mail regular.';
        }

        // 6. Excesso de sinais '+' ou caracteres repetitivos suspeitos
        if (substr_count($localPart, '+') >= 2 || strlen($localPart) < 2) {
            $this->logSecurityEvent('Registo rejeitado: formato de e-mail suspeito', $request, ['email' => $normalizedEmail]);
            return 'O endereço de e-mail informado não é permitido.';
        }

        return null;
    }

    /**
     * Verifica se já existe um utilizador com o mesmo e-mail (case-insensitive).
     */
    public function isEmailAlreadyRegistered(string $normalizedEmail, ?int $ignoreUserId = null): bool
    {
        $query = User::whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail]);

        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }

        return $query->exists();
    }

    protected function isDisposableDomain(string $domain): bool
    {
        if (in_array($domain, $this->disposableDomains, true)) {
            return true;
        }

        foreach ($this->disposableDomains as $blocked) {
            if (str_ends_with($domain, '.' . $blocked)) {
                return true;
            }
        }

        return false;
    }

    protected function logSecurityEvent(string $description, Request $request, array $extra = []): void
    {
        $properties = array_merge([
            'ip'         => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 200),
            'email'      => $request->input('email'),
            'name'       => $request->input('name'),
        ], $extra);

        Log::warning($description, $properties);

        try {
            activity('seguranca')
                ->withProperties($properties)
                ->log($description);
        } catch (\Throwable $e) {
            // Não interrompe o fluxo caso a tabela de auditoria falhe
        }
    }
}
