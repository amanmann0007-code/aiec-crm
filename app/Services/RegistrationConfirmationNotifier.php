<?php

namespace App\Services;

use App\Mail\CustomerEntryConfirmationMail;
use App\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RegistrationConfirmationNotifier
{
    public function send(Customer $customer): void
    {
        $this->sendEmail($customer);

        if ($customer->whatsapp_opt_in_at) {
            $this->sendWhatsApp($customer);
        }
    }

    private function sendEmail(Customer $customer): void
    {
        try {
            Mail::to($customer->email)->send(new CustomerEntryConfirmationMail($customer));
        } catch (\Throwable $e) {
            Log::error('Customer registration confirmation email failed.', [
                'customer_id' => $customer->id,
                'exception' => get_class($e),
            ]);
        }
    }

    private function sendWhatsApp(Customer $customer): void
    {
        $config = config('services.whatsapp');
        $phoneNumberId = trim((string) ($config['phone_number_id'] ?? ''));
        $accessToken = trim((string) ($config['access_token'] ?? ''));
        $graphVersion = trim((string) ($config['graph_api_version'] ?? ''));
        $templateName = trim((string) ($config['registration_template'] ?? ''));

        if (empty($config['enabled']) || !$phoneNumberId || !$accessToken || !$graphVersion || !$templateName) {
            Log::warning('WhatsApp registration confirmation skipped because the Cloud API is not fully configured.', [
                'customer_id' => $customer->id,
            ]);
            return;
        }

        $phone = trim((string) $customer->phone);
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            Log::warning('WhatsApp registration confirmation skipped because the customer phone is not in international format.', [
                'customer_id' => $customer->id,
            ]);
            return;
        }

        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $graphVersion, $phoneNumberId);

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->asJson()
                ->withOptions(['connect_timeout' => 5, 'timeout' => 15])
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => preg_replace('/\D+/', '', $phone),
                    'type' => 'template',
                    'template' => [
                        'name' => $templateName,
                        'language' => ['code' => $config['template_language'] ?? 'en_US'],
                        'components' => [[
                            'type' => 'body',
                            'parameters' => [[
                                'type' => 'text',
                                'text' => $customer->name,
                            ]],
                        ]],
                    ],
                ]);

            if ($response->failed()) {
                $error = $response->json('error') ?: [];
                Log::error('WhatsApp registration confirmation failed.', [
                    'customer_id' => $customer->id,
                    'http_status' => $response->status(),
                    'api_error_code' => $error['code'] ?? null,
                    'api_error_type' => $error['type'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('WhatsApp registration confirmation request failed.', [
                'customer_id' => $customer->id,
                'exception' => get_class($e),
            ]);
        }
    }
}
