<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
        $config = config('services.cloudflare_email');
        $accountId = trim((string) ($config['account_id'] ?? ''));
        $apiToken = trim((string) ($config['api_token'] ?? ''));
        $fromAddress = trim((string) ($config['from_address'] ?? ''));

        if (!$accountId || !$apiToken || !$fromAddress) {
            Log::warning('Customer registration confirmation email skipped because Cloudflare Email Sending is not fully configured.', [
                'customer_id' => $customer->id,
            ]);
            return;
        }

        $subject = 'Registration received - ' . config('company.crm_name');

        try {
            $response = Http::withToken($apiToken)
                ->acceptJson()
                ->asJson()
                ->withOptions(['connect_timeout' => 5, 'timeout' => 15])
                ->post(sprintf(
                    'https://api.cloudflare.com/client/v4/accounts/%s/email/sending/send',
                    rawurlencode($accountId)
                ), [
                    'to' => $customer->email,
                    'from' => $fromAddress,
                    'subject' => $subject,
                    'html' => view('emails.customer-entry-confirmation', ['customer' => $customer])->render(),
                    'text' => 'Hello ' . $customer->name . ",\n\n"
                        . 'You have successfully registered with ' . config('company.name') . ".\n"
                        . 'Thank you for choosing Maan Multi Skill Education Institute. Our team will complete your final registration shortly.',
                ]);

            $errors = $response->json('errors') ?: [];
            if ($response->failed() || !$response->json('success')) {
                $firstError = $errors[0] ?? [];
                Log::error('Customer registration confirmation email failed through Cloudflare Email Sending.', [
                    'customer_id' => $customer->id,
                    'http_status' => $response->status(),
                    'api_error_code' => $firstError['code'] ?? null,
                    'api_error_message' => $firstError['message'] ?? null,
                ]);
                return;
            }

            Log::info('Customer registration confirmation email accepted by Cloudflare Email Sending.', [
                'customer_id' => $customer->id,
                'message_id' => $response->json('result.message_id'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Customer registration confirmation email request failed.', [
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
