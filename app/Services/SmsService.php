<?php

namespace App\Services;

use App\Models\CrmPayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Envia confirmação de pagamento por SMS ao cliente/aluno.
     */
    public function sendPaymentConfirmation(CrmPayment $payment): array
    {
        $payment->loadMissing('client');
        $client = $payment->client;

        if (!$client || empty(trim((string) $client->phone))) {
            return [
                'sent'    => false,
                'mode'    => 'skipped',
                'message' => 'Cliente sem número de telefone registado.',
            ];
        }

        $company = $this->getSetting('company_name', config('app.name', 'ASoftMedia'));
        $template = $this->getSetting(
            'sms_payment_template',
            '{empresa}: Ola {nome}, confirmamos o seu pagamento de {valor} Kz referente a {item} (Ref: {referencia}). Obrigado!'
        );

        $valorFormatado = number_format((float) $payment->amount, 2, ',', '.');
        $text = strtr($template, [
            '{empresa}'    => $company,
            '{nome}'       => $client->name,
            '{valor}'      => $valorFormatado,
            '{item}'       => $payment->item_consumed ?: 'Serviço/Curso',
            '{referencia}' => $payment->reference,
            '{data}'       => \Carbon\Carbon::parse($payment->date)->format('d/m/Y'),
        ]);

        return $this->send($client->phone, $text, [
            'payment_id' => $payment->id,
            'reference'  => $payment->reference,
            'client_id'  => $client->id,
            'client'     => $client->name,
        ]);
    }

    /**
     * Envia SMS genérico usando o provedor configurado (TelcoSMS, Twilio, HTTP personalizado ou Log).
     */
    public function send(string $phone, string $message, array $context = []): array
    {
        $normalized = $this->normalizePhone($phone);
        if (!$normalized) {
            return [
                'sent'    => false,
                'mode'    => 'invalid_phone',
                'message' => 'Número de telefone inválido para envio de SMS.',
            ];
        }

        $provider  = strtolower((string) $this->getSetting('sms_provider', config('services.sms.provider', 'log')));
        $apiKey    = (string) $this->getSetting('sms_api_key', config('services.sms.api_key', ''));
        $apiSecret = (string) $this->getSetting('sms_api_secret', config('services.sms.api_secret', ''));
        $sender    = (string) $this->getSetting('sms_sender', config('services.sms.sender', 'ASoftMedia'));
        $apiUrl    = (string) $this->getSetting('sms_api_url', config('services.sms.api_url', ''));

        $result = [
            'sent'    => false,
            'mode'    => $provider ?: 'log',
            'message' => '',
        ];

        try {
            if ($provider === 'smsgate' && $apiKey !== '' && $apiSecret !== '') {
                // SMSGate (Android SMS Gateway — Cloud Grátis via telemóvel Android)
                $endpoint = $apiUrl !== '' ? $apiUrl : 'https://api.sms-gate.app/3rdparty/v1/message';

                $response = Http::timeout(12)
                    ->withBasicAuth($apiKey, $apiSecret)
                    ->acceptJson()
                    ->post($endpoint, [
                        'textMessage'  => ['text' => $message],
                        'message'      => $message,
                        'phoneNumbers' => [$normalized['e164']],
                    ]);

                $result['sent'] = $response->successful();
                $result['message'] = $response->successful()
                    ? 'SMS enviado via SMSGate (Android) para ' . $normalized['e164']
                    : 'Falha ao enviar SMS via SMSGate (HTTP ' . $response->status() . ')';
            } elseif ($provider === 'traccar' && $apiKey !== '') {
                // Traccar SMS Gateway (Android — Cloud ou IP local)
                $endpoint = $apiUrl !== '' ? $apiUrl : 'https://www.traccar.org/sms/';

                $response = Http::timeout(12)
                    ->withHeaders(['Authorization' => $apiKey])
                    ->acceptJson()
                    ->post($endpoint, [
                        'to'      => $normalized['e164'],
                        'message' => $message,
                    ]);

                $result['sent'] = $response->successful();
                $result['message'] = $response->successful()
                    ? 'SMS enviado via Traccar SMS Gateway para ' . $normalized['e164']
                    : 'Falha ao enviar SMS via Traccar (HTTP ' . $response->status() . ')';
            } elseif ($provider === 'telcosms' && $apiKey !== '') {
                $localNumber = preg_replace('/^\+?244/', '', $normalized['e164']);
                $endpoint = $apiUrl !== '' ? $apiUrl : 'https://www.telcosms.co.ao/send_message';

                $response = Http::timeout(10)->post($endpoint, [
                    'message' => [
                        'api_key_app'  => $apiKey,
                        'phone_number' => $localNumber,
                        'message_body' => $message,
                    ],
                ]);

                $result['sent'] = $response->successful();
                $result['message'] = $response->successful()
                    ? 'SMS enviado via TelcoSMS para ' . $normalized['e164']
                    : 'Falha ao enviar SMS via TelcoSMS (HTTP ' . $response->status() . ')';
            } elseif ($provider === 'twilio' && $apiKey !== '' && $apiSecret !== '' && $sender !== '') {
                $endpoint = "https://api.twilio.com/2010-04-01/Accounts/{$apiKey}/Messages.json";
                $response = Http::timeout(10)
                    ->withBasicAuth($apiKey, $apiSecret)
                    ->asForm()
                    ->post($endpoint, [
                        'From' => $sender,
                        'To'   => $normalized['e164'],
                        'Body' => $message,
                    ]);

                $result['sent'] = $response->successful();
                $result['message'] = $response->successful()
                    ? 'SMS enviado via Twilio para ' . $normalized['e164']
                    : 'Falha ao enviar SMS via Twilio (HTTP ' . $response->status() . ')';
            } elseif ($provider === 'custom_http' && $apiUrl !== '') {
                $http = Http::timeout(10);
                if ($apiKey !== '') {
                    $http = $http->withToken($apiKey);
                }

                $response = $http->post($apiUrl, [
                    'to'      => $normalized['e164'],
                    'phone'   => $normalized['e164'],
                    'sender'  => $sender,
                    'message' => $message,
                ]);

                $result['sent'] = $response->successful();
                $result['message'] = $response->successful()
                    ? 'SMS enviado via Gateway HTTP para ' . $normalized['e164']
                    : 'Falha ao enviar SMS via Gateway HTTP (HTTP ' . $response->status() . ')';
            } else {
                // Modo simulação / log (quando provedor SMS ainda não está configurado com credenciais)
                $result['sent'] = false;
                $result['mode'] = 'log';
                $result['message'] = 'SMS registado no log para ' . $normalized['e164'] . ' (configure o gateway SMS em Configurações para envio real).';
            }
        } catch (\Throwable $e) {
            $result['sent'] = false;
            $result['message'] = 'Erro ao contactar provedor SMS: ' . $e->getMessage();
            Log::error('SmsService exception: ' . $e->getMessage(), [
                'phone'    => $normalized['e164'],
                'provider' => $provider,
            ]);
        }

        Log::info('SMS dispatch', array_merge($context, [
            'phone'    => $normalized['e164'],
            'provider' => $result['mode'],
            'sent'     => $result['sent'],
            'body'     => $message,
            'status'   => $result['message'],
        ]));

        try {
            $activity = activity('sms')->withProperties(array_merge($context, [
                'phone'    => $normalized['e164'],
                'provider' => $result['mode'],
                'sent'     => $result['sent'],
                'body'     => $message,
            ]));

            if (auth()->check()) {
                $activity->causedBy(auth()->user());
            }

            $activity->log(($result['sent'] ? 'SMS enviado: ' : 'SMS registado: ') . $normalized['e164'] . ' — ' . $result['message']);
        } catch (\Throwable $e) {
            // Não interrompe o fluxo se o log de atividade falhar
        }

        return $result;
    }

    /**
     * Normaliza número angolano (+244) ou internacional E.164.
     */
    public function normalizePhone(string $phone): ?array
    {
        $digits = preg_replace('/[^\d+]/', '', trim($phone));
        if ($digits === '' || strlen(preg_replace('/\D/', '', $digits)) < 9) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = '+' . substr($digits, 2);
        }

        $onlyDigits = preg_replace('/\D/', '', $digits);

        // Número local de Angola (9 dígitos começando em 9)
        if (!str_starts_with($digits, '+')) {
            if (strlen($onlyDigits) === 9 && str_starts_with($onlyDigits, '9')) {
                $e164 = '+244' . $onlyDigits;
            } elseif (str_starts_with($onlyDigits, '244') && strlen($onlyDigits) === 12) {
                $e164 = '+' . $onlyDigits;
            } else {
                $e164 = '+' . $onlyDigits;
            }
        } else {
            $e164 = '+' . $onlyDigits;
        }

        return [
            'e164'  => $e164,
            'local' => preg_replace('/^\+244/', '', $e164),
        ];
    }

    protected function getSetting(string $key, $default = null)
    {
        try {
            $value = Setting::where('key', $key)->value('value');
            if ($value !== null && $value !== '') {
                return $value;
            }
        } catch (\Throwable $e) {
            // Fallback para config()
        }

        return $default;
    }
}
