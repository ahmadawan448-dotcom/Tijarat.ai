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
    private TransportValidator $validator;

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
        $this->validator = new TransportValidator($sanitizer);
    }

    public function handle(): never
    {
        try {
            $payload = $this->request->readPost(ApiContract::LEAD_REQUEST_MAX_BYTES);
            $config = $this->config->lead();
            $this->originGuard->enforce($config['ALLOWED_ORIGIN']);
            $this->validateAntispam($payload);

            /** @var RateLimiter $rateLimiter */
            $rateLimiter = ($this->rateLimiterFactory)($config['RATE_LIMIT_SECRET']);
            $rateLimiter->enforce(
                'lead',
                ApiContract::LEAD_RATE_LIMIT,
                ApiContract::LEAD_RATE_WINDOW_SECONDS
            );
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

            JsonResponse::success(201, [
                'message' => 'Shukriya! Aapki request receive ho gayi hai. Tijarat AI team aapse contact karegi.',
                'lead_id' => $leadId,
            ]);
        } catch (ApiException $exception) {
            foreach ($exception->responseHeaders() as $name => $value) header($name . ': ' . $value);
            $extra = $exception->fieldErrors() !== []
                ? ['fields' => $exception->fieldErrors()]
                : [];
            JsonResponse::error(
                $exception->statusCode(),
                $exception->publicMessage(),
                'INVALID_REQUEST',
                $extra
            );
        } catch (ConfigException $exception) {
            JsonResponse::error(
                503,
                'The service is temporarily unavailable because its server configuration is incomplete.',
                'CONFIGURATION_ERROR'
            );
        } catch (Throwable $exception) {
            $this->logger->log('unexpected lead failure', [
                'reason' => 'unexpected',
                'request_id' => RequestId::current(),
            ]);
            JsonResponse::error(
                500,
                'The request could not be saved. Please try again later.',
                'INTERNAL_ERROR'
            );
        }
    }

    /** @param array<string, mixed> $payload */
    private function validateAntispam(array $payload): void
    {
        $this->validator->assertKnownFields(
            $payload,
            ApiContract::LEAD_FIELDS,
            'The lead request contains an unknown field.'
        );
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
            'full_name' => $this->textField($payload, 'full_name', 'Please enter your full name.', $errors),
            'phone' => $this->textField($payload, 'phone', 'Please enter your phone or WhatsApp number.', $errors),
            'email' => $this->textField($payload, 'email', 'Enter a valid email address.', $errors),
            'business_name' => $this->textField($payload, 'business_name', 'Business name must be 150 characters or less.', $errors),
            'business_type' => $this->textField($payload, 'business_type', 'Please select or enter your business type.', $errors),
            'interested_service' => $this->textField($payload, 'interested_service', 'Please select an interested service.', $errors),
            'requirement' => $this->textField($payload, 'requirement', 'Requirement must be 500 characters or less.', $errors),
        ];

        if ($fields['phone'] !== '' && !$this->validator->isValidPhone($fields['phone'])) $errors['phone'] = 'Enter a valid Pakistani or international phone number.';
        if ($fields['email'] !== '' && filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false) $errors['email'] = 'Enter a valid email address.';
        $allowedServices = array_map(static fn (array $service): string => (string) $service['name'], $this->knowledge->services(false));
        if ($fields['interested_service'] !== '' && !in_array($fields['interested_service'], $allowedServices, true)) {
            $errors['interested_service'] = 'Please select a valid service.';
        }
        return [$fields, $errors];
    }

    /** @param array<string, mixed> $payload @param array<string, string> $errors */
    private function textField(
        array $payload,
        string $field,
        string $message,
        array &$errors
    ): string
    {
        $rules = ApiContract::LEAD_TEXT_FIELDS[$field];
        $value = $this->validator->normalizedText(
            $payload[$field] ?? '',
            $rules['maximum'],
            $rules['required'],
            $rules['minimum'] ?? 0
        );
        if ($value === null) {
            $errors[$field] = $message;
            return '';
        }
        return $value;
    }
}
