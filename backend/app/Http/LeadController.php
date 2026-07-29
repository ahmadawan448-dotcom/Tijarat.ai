<?php

declare(strict_types=1);

namespace TijaratAI\Http;

use Throwable;
use TijaratAI\Config\Config;
use TijaratAI\Config\ConfigException;
use TijaratAI\Knowledge\KnowledgeRepository;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\OriginGuard;
use TijaratAI\Security\RateLimiter;
use TijaratAI\Security\SafeLogger;
use TijaratAI\Storage\AnalyticsStorage;
use TijaratAI\Storage\LeadStorage;

final class LeadController
{
    public function __construct(
        private JsonRequest $request,
        private Config $config,
        private OriginGuard $originGuard,
        private InputSanitizer $sanitizer,
        private SafeLogger $logger,
        private KnowledgeRepository $knowledge,
        private LeadStorage $storage,
        private AnalyticsStorage $analytics,
        private \Closure $rateLimiterFactory
    ) {
    }

    public function handle(): never
    {
        try {
            $payload = $this->request->readPost(16384);
            $config = $this->config->lead();
            $this->originGuard->enforce($config['ALLOWED_ORIGIN']);
            $this->validateAntispam($payload);

            /** @var RateLimiter $rateLimiter */
            $rateLimiter = ($this->rateLimiterFactory)($config['RATE_LIMIT_SECRET']);
            $rateLimiter->enforce('lead', 5, 3600);
            [$fields, $errors] = $this->validateFields($payload);
            if ($errors !== []) {
                throw new ApiException(422, 'Please correct the highlighted fields and try again.', [], $errors);
            }

            try {
                $leadId = 'lead_' . bin2hex(random_bytes(12));
            } catch (Throwable $exception) {
                throw new ApiException(500, 'The request could not be saved. Please try again.');
            }
            $lead = [
                'lead_id' => $leadId,
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
                'full_name' => $fields['full_name'],
                'phone' => $fields['phone'],
                'email' => $fields['email'],
                'business_name' => $fields['business_name'],
                'business_type' => $fields['business_type'],
                'interested_service' => $fields['interested_service'],
                'requirement' => $fields['requirement'],
                'source' => 'website-chatbot',
            ];
            $this->storage->save($lead, $config['LEAD_STORAGE_PATH']);
            $this->analytics->record('lead_submitted', ['recommended_service' => $fields['interested_service']]);

            JsonResponse::send(201, [
                'success' => true,
                'message' => 'Shukriya! Aapki request receive ho gayi hai. Tijarat AI team aapse contact karegi.',
                'lead_id' => $leadId,
            ]);
        } catch (ApiException $exception) {
            foreach ($exception->responseHeaders() as $name => $value) header($name . ': ' . $value);
            $response = ['success' => false, 'error' => $exception->publicMessage()];
            if ($exception->fieldErrors() !== []) $response['fields'] = $exception->fieldErrors();
            JsonResponse::send($exception->statusCode(), $response);
        } catch (ConfigException $exception) {
            JsonResponse::send(503, [
                'success' => false,
                'error' => 'The service is temporarily unavailable because its server configuration is incomplete.',
            ]);
        } catch (Throwable $exception) {
            $this->logger->log('unexpected lead failure', ['reason' => 'unexpected']);
            JsonResponse::send(500, ['success' => false, 'error' => 'The request could not be saved. Please try again later.']);
        }
    }

    /** @param array<string, mixed> $payload */
    private function validateAntispam(array $payload): void
    {
        $allowed = ['full_name', 'phone', 'email', 'business_name', 'business_type', 'interested_service', 'requirement', 'website', 'form_started_at'];
        $this->sanitizer->assertKnownFields($payload, $allowed, 'The lead request contains an unknown field.');
        $honeypot = $payload['website'] ?? '';
        if (!is_string($honeypot) || !$this->sanitizer->isValidUtf8($honeypot) || $this->sanitizer->normalize($honeypot) !== '') {
            throw new ApiException(422, 'The submission could not be validated. Please try again.');
        }
        $startedAt = $payload['form_started_at'] ?? null;
        if (!is_int($startedAt) && !is_float($startedAt)) {
            throw new ApiException(422, 'The form session is invalid. Please reopen the form and try again.');
        }
        $started = (int) floor((float) $startedAt);
        $now = (int) floor(microtime(true) * 1000);
        $elapsed = $now - $started;
        if ($started <= 0 || $started > $now + 60000 || $elapsed < 3000 || $elapsed > 86400000) {
            throw new ApiException(422, 'The form session expired or was completed too quickly. Please reopen it and try again.');
        }
    }

    /** @param array<string, mixed> $payload */
    private function validateFields(array $payload): array
    {
        $errors = [];
        $fields = [
            'full_name' => $this->textField($payload, 'full_name', 100, true, 'Please enter your full name.', $errors),
            'phone' => $this->textField($payload, 'phone', 30, true, 'Please enter your phone or WhatsApp number.', $errors),
            'email' => $this->textField($payload, 'email', 254, false, 'Enter a valid email address.', $errors),
            'business_name' => $this->textField($payload, 'business_name', 150, false, 'Business name must be 150 characters or less.', $errors),
            'business_type' => $this->textField($payload, 'business_type', 100, true, 'Please select or enter your business type.', $errors),
            'interested_service' => $this->textField($payload, 'interested_service', 100, true, 'Please select an interested service.', $errors),
            'requirement' => $this->textField($payload, 'requirement', 500, false, 'Requirement must be 500 characters or less.', $errors),
        ];

        if ($fields['full_name'] !== '' && $this->sanitizer->length($fields['full_name']) < 2) $errors['full_name'] = 'Please enter your full name.';
        if ($fields['phone'] !== '' && !$this->validPhone($fields['phone'])) $errors['phone'] = 'Enter a valid Pakistani or international phone number.';
        if ($fields['email'] !== '' && filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false) $errors['email'] = 'Enter a valid email address.';
        $allowedServices = array_map(static fn (array $service): string => (string) $service['name'], $this->knowledge->services(false));
        if ($fields['interested_service'] !== '' && !in_array($fields['interested_service'], $allowedServices, true)) {
            $errors['interested_service'] = 'Please select a valid service.';
        }
        return [$fields, $errors];
    }

    /** @param array<string, mixed> $payload @param array<string, string> $errors */
    private function textField(array $payload, string $field, int $maximum, bool $required, string $message, array &$errors): string
    {
        $value = $payload[$field] ?? '';
        if (!is_string($value) || !$this->sanitizer->isValidUtf8($value)) {
            $errors[$field] = $message;
            return '';
        }
        $value = $this->sanitizer->normalize($value);
        if (($required && $value === '') || $this->sanitizer->length($value) > $maximum) {
            $errors[$field] = $message;
            return '';
        }
        return $value;
    }

    private function validPhone(string $phone): bool
    {
        if (preg_match('/^[+0-9() .-]+$/', $phone) !== 1) return false;
        $compact = preg_replace('/[() .-]/', '', $phone);
        if (!is_string($compact)) return false;
        if (str_starts_with($compact, '+')) return preg_match('/^\+[1-9]\d{7,14}$/', $compact) === 1;
        if (str_starts_with($compact, '00')) return preg_match('/^00[1-9]\d{7,14}$/', $compact) === 1;
        if (str_starts_with($compact, '92')) return preg_match('/^92[1-9]\d{8,10}$/', $compact) === 1;
        if (str_starts_with($compact, '3')) return preg_match('/^3\d{9}$/', $compact) === 1;
        return preg_match('/^0[1-9]\d{8,9}$/', $compact) === 1;
    }
}
