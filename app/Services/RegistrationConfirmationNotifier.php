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
        $config = config('services.google_gmail');
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        $refreshToken = trim((string) ($config['refresh_token'] ?? ''));
        $senderEmail = trim((string) ($config['sender_email'] ?? ''));

        if (!$clientId || !$clientSecret || !$refreshToken || !$senderEmail) {
            Log::warning('Customer registration confirmation email skipped because Gmail API OAuth settings are incomplete.', [
                'customer_id' => $customer->id,
            ]);
            return;
        }

        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->withOptions(['connect_timeout' => 5, 'timeout' => 15])
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'refresh_token' => $refreshToken,
                    'grant_type' => 'refresh_token',
                ]);

            if ($tokenResponse->failed() || !$tokenResponse->json('access_token')) {
                Log::error('Gmail API access token refresh failed.', [
                    'customer_id' => $customer->id,
                    'http_status' => $tokenResponse->status(),
                    'oauth_error' => $tokenResponse->json('error'),
                    'oauth_error_description' => $tokenResponse->json('error_description'),
                ]);
                return;
            }

            $plainText = 'Hello ' . $customer->name . ",\n\n"
                . 'You have successfully registered with ' . config('company.name') . ".\n"
                . 'Thank you for choosing Maan Multi Skill Education Institute. Our team will complete your final registration shortly.';
            $html = view('emails.customer-entry-confirmation', ['customer' => $customer])->render();
            $boundary = '=_msei_' . bin2hex(random_bytes(18));
            $subject = 'Registration received - ' . config('company.crm_name');

            $mimeMessage = implode("\r\n", [
                'To: ' . $customer->email,
                'From: ' . $senderEmail,
                'Subject: ' . $subject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ]) . "\r\n\r\n"
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plainText), 76, "\r\n")
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html), 76, "\r\n")
                . '--' . $boundary . "--\r\n";

            $rawMessage = rtrim(strtr(base64_encode($mimeMessage), '+/', '-_'), '=');
            $response = Http::withToken($tokenResponse->json('access_token'))
                ->acceptJson()
                ->asJson()
                ->withOptions(['connect_timeout' => 5, 'timeout' => 15])
                ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                    'raw' => $rawMessage,
                ]);

            if ($response->failed()) {
                $error = $response->json('error') ?: [];
                Log::error('Gmail API registration confirmation send failed.', [
                    'customer_id' => $customer->id,
                    'http_status' => $response->status(),
                    'api_error_code' => $error['code'] ?? null,
                    'api_error_status' => $error['status'] ?? null,
                    'api_error_message' => $error['message'] ?? null,
                ]);
                return;
            }

            Log::info('Gmail API accepted the registration confirmation email.', [
                'customer_id' => $customer->id,
                'message_id' => $response->json('id'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Gmail API registration confirmation request failed.', [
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
