<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SemaphoreService
{
    public function isConfigured(): bool
    {
        return filled(config('services.semaphore.api_key'));
    }

    public function isEnabled(): bool
    {
        return (bool) config('services.semaphore.enabled', false);
    }

    public function senderName(): ?string
    {
        $sender = trim((string) config('services.semaphore.sender_name', ''));

        return $sender !== '' ? $sender : null;
    }

    /**
     * Normalize Philippine mobile numbers to Semaphore's standard 09XXXXXXXXX format.
     */
    public function normalizePhoneNumber(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('/[A-Za-z]/', $trimmed)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (preg_match('/^09\d{9}$/', $digits)) {
            return $digits;
        }

        if (preg_match('/^639\d{9}$/', $digits)) {
            return '0' . substr($digits, 2);
        }

        if (preg_match('/^9\d{9}$/', $digits)) {
            return '0' . $digits;
        }

        return null;
    }

    /**
     * Send a single SMS via Semaphore API v4 (POST https://api.semaphore.co/api/v4/messages).
     */
    public function sendMessage(string $number, string $message): array
    {
        $normalized = $this->normalizePhoneNumber($number);
        if ($normalized === null) {
            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => 'Invalid recipient mobile number.',
                'insufficient_credits' => false,
                'provider_response' => null,
            ];
        }

        if (!$this->isEnabled()) {
            return [
                'success' => false,
                'status' => 'skipped',
                'semaphore_message_id' => null,
                'error_message' => 'Live SMS sending is disabled (SEMAPHORE_SMS_ENABLED=false). Recorded in safe testing mode.',
                'insufficient_credits' => false,
                'provider_response' => null,
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => 'Semaphore API key is missing in environment configuration.',
                'insufficient_credits' => false,
                'provider_response' => null,
            ];
        }

        $payload = [
            'apikey' => (string) config('services.semaphore.api_key'),
            'number' => $normalized,
            'message' => $message,
        ];

        $senderName = $this->senderName();
        if ($senderName !== null) {
            $payload['sendername'] = $senderName;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.semaphore.timeout', 15))
                ->post((string) config('services.semaphore.endpoint', 'https://api.semaphore.co/api/v4/messages'), $payload);

            return $this->parseSendResponse($response);
        } catch (ConnectionException $e) {
            Log::warning('Semaphore API connection failure', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => 'Connection timeout or network error while contacting Semaphore API.',
                'insufficient_credits' => false,
                'provider_response' => null,
            ];
        } catch (\Throwable $e) {
            Log::error('Unexpected Semaphore API error', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => 'Unexpected error while sending SMS: ' . $e->getMessage(),
                'insufficient_credits' => false,
                'provider_response' => null,
            ];
        }
    }

    /**
     * Query Semaphore API v4 for the latest status of an accepted message ID.
     */
    public function checkMessageStatus(string $messageId): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'status' => null,
                'error_message' => 'Semaphore API key is not configured.',
            ];
        }

        $baseUrl = rtrim((string) config('services.semaphore.endpoint', 'https://api.semaphore.co/api/v4/messages'), '/');

        try {
            $response = Http::timeout((int) config('services.semaphore.timeout', 15))
                ->get("{$baseUrl}/{$messageId}", [
                    'apikey' => (string) config('services.semaphore.api_key'),
                ]);

            $json = $response->json();
            if (!$response->successful() || !is_array($json)) {
                return [
                    'success' => false,
                    'status' => null,
                    'error_message' => $this->extractErrorMessage($response, is_array($json) ? $json : []),
                ];
            }

            $record = isset($json[0]) && is_array($json[0]) ? $json[0] : $json;
            $mappedStatus = $this->mapProviderStatus((string) ($record['status'] ?? 'pending'));

            return [
                'success' => true,
                'status' => $mappedStatus,
                'provider_response' => $this->sanitizePayload($record),
                'error_message' => $mappedStatus === 'failed' ? 'Carrier reported message delivery failure.' : null,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => null,
                'error_message' => 'Unable to check Semaphore message status: ' . $e->getMessage(),
            ];
        }
    }

    private function parseSendResponse(Response $response): array
    {
        $json = $response->json();
        $statusCode = $response->status();
        $sanitized = is_array($json) ? $this->sanitizePayload($json) : null;

        if ($statusCode === 401 || $statusCode === 403) {
            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => 'Semaphore authentication failed: invalid API key.',
                'insufficient_credits' => false,
                'provider_response' => $sanitized,
            ];
        }

        if (!$response->successful()) {
            $errorText = $this->extractErrorMessage($response, is_array($json) ? $json : []);
            $insufficient = $this->looksLikeInsufficientCredits($statusCode, $errorText);

            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => $insufficient
                    ? 'Insufficient Semaphore SMS credits: ' . $errorText
                    : $errorText,
                'insufficient_credits' => $insufficient,
                'provider_response' => $sanitized,
            ];
        }

        // Semaphore returns a JSON list of message objects on 200 OK
        $record = null;
        if (is_array($json)) {
            $record = isset($json[0]) && is_array($json[0]) ? $json[0] : (isset($json['message_id']) ? $json : null);
        }

        if (!$record || empty($record['message_id'])) {
            $errorText = $this->extractErrorMessage($response, is_array($json) ? $json : []);
            $insufficient = $this->looksLikeInsufficientCredits($statusCode, $errorText);

            return [
                'success' => false,
                'status' => 'failed',
                'semaphore_message_id' => null,
                'error_message' => $insufficient
                    ? 'Insufficient Semaphore SMS credits: ' . $errorText
                    : $errorText,
                'insufficient_credits' => $insufficient,
                'provider_response' => $sanitized,
            ];
        }

        // Do not assume HTTP 200 means delivered; map Semaphore's actual initial status (usually Queued or Pending)
        $mappedStatus = $this->mapProviderStatus((string) ($record['status'] ?? 'queued'));

        return [
            'success' => $mappedStatus !== 'failed',
            'status' => $mappedStatus,
            'semaphore_message_id' => (string) $record['message_id'],
            'error_message' => $mappedStatus === 'failed' ? 'Semaphore marked the message as Failed.' : null,
            'insufficient_credits' => false,
            'provider_response' => $this->sanitizePayload($record),
        ];
    }

    public function mapProviderStatus(string $providerStatus): string
    {
        return match (strtolower(trim($providerStatus))) {
            'queued' => 'queued',
            'pending' => 'pending',
            'sent', 'success' => 'sent',
            'failed' => 'failed',
            'refunded' => 'refunded',
            default => 'queued',
        };
    }

    private function extractErrorMessage(Response $response, array $json): string
    {
        $candidate = null;
        if (isset($json['message']) && is_string($json['message'])) {
            $candidate = $json['message'];
        } elseif (isset($json['error']) && is_string($json['error'])) {
            $candidate = $json['error'];
        } elseif (isset($json[0]) && is_string($json[0])) {
            $candidate = $json[0];
        } elseif (!empty($json)) {
            $candidate = json_encode($json);
        } else {
            $candidate = $response->body();
        }

        $text = trim((string) $candidate);

        return $text !== '' ? $text : 'Semaphore API error (HTTP ' . $response->status() . ').';
    }

    private function looksLikeInsufficientCredits(int $statusCode, string $errorText): bool
    {
        if ($statusCode === 402) {
            return true;
        }

        return (bool) preg_match('/balance|credit|credits|insufficient|load/i', $errorText);
    }

    private function sanitizePayload(array $payload): array
    {
        unset($payload['apikey']);

        return $payload;
    }
}
