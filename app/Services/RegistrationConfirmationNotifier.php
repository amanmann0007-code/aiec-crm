<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Customer;
use App\Models\CustomerFee;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RegistrationConfirmationNotifier
{
    public function send(Customer $customer): void
    {
        $this->sendWelcomeEmail($customer);

        if ($customer->whatsapp_opt_in_at) {
            $this->sendWhatsApp($customer);
        }
    }

    public function sendWelcomeEmail(Customer $customer): void
    {
        $customer->loadMissing('discountCodeRecord');
        $fees = $customer->total_fees === null
            ? 'Your team will confirm the course fees after reviewing your registration.'
            : 'Total course fees: ' . $this->money($customer->total_fees)
                . '. Discount: ' . $this->money($customer->discountAmount())
                . '. Net fees: ' . $this->money($customer->netFees()) . '.';

        $this->sendTemplatedEmail(
            $customer,
            'registration welcome',
            'Registration received | ' . config('company.name'),
            'emails.customer-entry-confirmation',
            [
                'discountAmount' => $customer->discountAmount(),
                'netFees' => $customer->netFees(),
            ],
            'Hello ' . $customer->name . ",\n\n"
                . 'Thank you for choosing ' . config('company.name') . '. We have received your registration and our team will complete your final registration shortly.' . "\n\n"
                . 'Course: ' . ($customer->visa_type ?: 'To be confirmed') . "\n"
                . 'Duration: ' . ($customer->duration_label ?: 'To be confirmed') . "\n"
                . 'Father / spouse name: ' . ($customer->father_spouse_name ?: 'Not provided') . "\n"
                . $fees . "\n\n"
                . 'Regards, ' . config('company.name')
        );
    }

    public function sendFeeUpdateEmail(Customer $customer, CustomerFee $fee): void
    {
        $customer->loadMissing(['fees', 'discountCodeRecord']);
        $isRefund = $fee->isRefund();
        $this->sendTemplatedEmail(
            $customer,
            $isRefund ? 'fee refund' : 'fee payment',
            ($isRefund ? 'Refund processed' : 'Payment received') . ' | ' . config('company.name'),
            'emails.fee-update',
            [
                'fee' => $fee,
                'isRefund' => $isRefund,
                'amount' => (float) $fee->amount,
                'totalFees' => (float) $customer->total_fees,
                'discountAmount' => $customer->discountAmount(),
                'netFees' => $customer->netFees(),
                'paidTotal' => $customer->feesPaidTotal(),
                'feesDue' => $customer->feesDue(),
            ],
            'Hello ' . $customer->name . ",\n\n"
                . ($isRefund ? 'A refund has been recorded.' : 'A payment has been recorded.') . "\n"
                . 'Amount: ' . $this->money($fee->amount) . "\n"
                . 'Purpose: ' . $fee->purpose . "\n"
                . 'Payment method: ' . ucfirst($fee->payment_method ?: 'not specified') . "\n"
                . 'Remaining balance: ' . $this->money($customer->feesDue()) . "\n\n"
                . 'Regards, ' . config('company.name')
        );
    }

    public function sendCourseDatesEmail(Customer $customer): void
    {
        $this->sendTemplatedEmail(
            $customer,
            'course dates',
            'Your course dates are confirmed | ' . config('company.name'),
            'emails.course-dates',
            [],
            'Hello ' . $customer->name . ",\n\n"
                . 'Your course dates have been added or updated.' . "\n"
                . 'Course: ' . ($customer->visa_type ?: 'To be confirmed') . "\n"
                . 'Duration: ' . ($customer->duration_label ?: 'To be confirmed') . "\n"
                . 'Start date: ' . optional($customer->course_start_date)->format('d M Y') . "\n"
                . 'End date: ' . optional($customer->course_end_date)->format('d M Y') . "\n\n"
                . 'Regards, ' . config('company.name')
        );
    }

    public function sendScheduledCourseEmail(Customer $customer, string $stage): bool
    {
        $customer->load(['fees', 'discountCodeRecord']);
        $netFees = $customer->netFees();
        $paid = $customer->feesPaidTotal();
        $balance = $customer->feesDue();
        $subjects = [
            'early' => 'Course fee reminder',
            'midpoint' => 'Course midpoint update',
            'final' => 'Course completion and fee reminder',
        ];
        return $this->sendTemplatedEmail(
            $customer,
            'scheduled ' . $stage,
            $subjects[$stage] . ' | ' . config('company.name'),
            'emails.course-reminder',
            compact('stage', 'netFees', 'paid', 'balance'),
            'Hello ' . $customer->name . ",\n\n"
                . ($stage === 'midpoint' ? 'Congratulations on reaching your course midpoint.' : ($stage === 'final' ? 'Your course is nearing completion.' : 'This is a reminder about your outstanding course fees.')) . "\n"
                . 'Course: ' . $customer->visa_type . "\n"
                . 'Net fees: ' . $this->money($netFees) . "\n"
                . 'Paid: ' . $this->money($paid) . "\n"
                . 'Remaining balance: ' . $this->money($balance) . "\n\n"
                . ($balance > 0 ? 'Please pay online or in cash at the institute. Reply to this email if you need assistance.' : 'Your fees are paid in full. Thank you.')
        );
    }

    public function sendCourseCompletionEmail(Customer $customer, Certificate $certificate): void
    {
        $certificateUrl = route('certificates.show', $certificate->certificate_number);
        $verificationUrl = route('certificates.verify', $certificate->certificate_number);

        $this->sendTemplatedEmail(
            $customer,
            'course completion',
            'Congratulations on completing your course | ' . config('company.name'),
            'emails.course-completion',
            [
                'certificate' => $certificate,
                'certificateUrl' => $certificateUrl,
                'verificationUrl' => $verificationUrl,
            ],
            'Congratulations ' . $certificate->candidate_name . ",\n\n"
                . 'You have successfully completed ' . $certificate->course_name . ' with grade ' . $certificate->grade . ".\n"
                . 'Certificate number: ' . $certificate->certificate_number . "\n"
                . 'View and save your digital certificate: ' . $certificateUrl . "\n"
                . 'Verify the certificate: ' . $verificationUrl . "\n\n"
                . 'With best wishes, ' . config('company.name')
        );
    }

    private function sendTemplatedEmail(
        Customer $customer,
        string $emailType,
        string $subject,
        string $view,
        array $viewData,
        string $plainText
    ): bool {
        $config = config('services.google_gmail');
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        $refreshToken = trim((string) ($config['refresh_token'] ?? ''));
        $senderEmail = trim((string) ($config['sender_email'] ?? ''));

        if (!$clientId || !$clientSecret || !$refreshToken || !$senderEmail) {
            Log::warning('Customer notification email skipped because Gmail API OAuth settings are incomplete.', [
                'customer_id' => $customer->id,
                'email_type' => $emailType,
            ]);
            return false;
        }

        if (!$customer->email) {
            Log::warning('Customer notification email skipped because the customer has no email address.', [
                'customer_id' => $customer->id,
                'email_type' => $emailType,
            ]);
            return false;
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
                    'email_type' => $emailType,
                    'http_status' => $tokenResponse->status(),
                    'oauth_error' => $tokenResponse->json('error'),
                    'oauth_error_description' => $tokenResponse->json('error_description'),
                ]);
                return false;
            }

            $html = view($view, array_merge(['customer' => $customer], $viewData))->render();
            $relatedBoundary = '=_msei_related_' . bin2hex(random_bytes(12));
            $alternativeBoundary = '=_msei_alternative_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $mimeMessage = implode("\r\n", [
                'To: ' . $customer->email,
                'From: ' . config('company.name') . ' <' . $senderEmail . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/related; boundary="' . $relatedBoundary . '"; type="multipart/alternative"',
            ]) . "\r\n\r\n"
                . '--' . $relatedBoundary . "\r\n"
                . 'Content-Type: multipart/alternative; boundary="' . $alternativeBoundary . '"' . "\r\n\r\n"
                . '--' . $alternativeBoundary . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plainText), 76, "\r\n")
                . '--' . $alternativeBoundary . "\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html), 76, "\r\n")
                . '--' . $alternativeBoundary . "--\r\n";

            $logoPath = public_path(config('company.logo_path', 'images/Logo.png'));
            if (is_file($logoPath) && is_readable($logoPath)) {
                $logoContent = file_get_contents($logoPath);
                if ($logoContent !== false) {
                    $mimeMessage .= '--' . $relatedBoundary . "\r\n"
                        . "Content-Type: image/png; name=\"msei-logo.png\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\n"
                        . "Content-ID: <msei-logo>\r\n"
                        . "Content-Disposition: inline; filename=\"msei-logo.png\"\r\n\r\n"
                        . chunk_split(base64_encode($logoContent), 76, "\r\n");
                }
            }

            $mimeMessage .= '--' . $relatedBoundary . "--\r\n";

            $response = Http::withToken($tokenResponse->json('access_token'))
                ->acceptJson()
                ->asJson()
                ->withOptions(['connect_timeout' => 5, 'timeout' => 15])
                ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                    'raw' => rtrim(strtr(base64_encode($mimeMessage), '+/', '-_'), '='),
                ]);

            if ($response->failed()) {
                $error = $response->json('error') ?: [];
                Log::error('Gmail API customer notification send failed.', [
                    'customer_id' => $customer->id,
                    'email_type' => $emailType,
                    'http_status' => $response->status(),
                    'api_error_code' => $error['code'] ?? null,
                    'api_error_status' => $error['status'] ?? null,
                    'api_error_message' => $error['message'] ?? null,
                ]);
                return false;
            }

            Log::info('Gmail API accepted the customer notification email.', [
                'customer_id' => $customer->id,
                'email_type' => $emailType,
                'message_id' => $response->json('id'),
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::error('Gmail API customer notification request failed.', [
                'customer_id' => $customer->id,
                'email_type' => $emailType,
                'exception' => get_class($e),
            ]);
        }
        return false;
    }

    private function money($amount): string
    {
        return 'INR ' . number_format((float) $amount, 2);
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
