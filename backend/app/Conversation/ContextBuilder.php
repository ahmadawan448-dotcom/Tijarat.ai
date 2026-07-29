<?php

declare(strict_types=1);

namespace TijaratAI\Conversation;

use TijaratAI\Http\ApiException;
use TijaratAI\Security\InputSanitizer;

final class ContextBuilder
{
    private const FIELDS = [
        'business_type', 'location', 'channels', 'problems', 'current_tools',
        'inquiry_volume', 'team_size', 'urgency',
    ];
    private const LIST_FIELDS = ['channels', 'problems', 'current_tools'];

    public function __construct(private InputSanitizer $sanitizer)
    {
    }

    /**
     * @param mixed $submitted
     * @return array<string, string|list<string>>
     */
    public function validate($submitted): array
    {
        if ($submitted === null) return [];
        if ($submitted instanceof \stdClass) $submitted = get_object_vars($submitted);
        if (!is_array($submitted)) {
            throw new ApiException(422, 'The business context is invalid.');
        }
        $this->sanitizer->assertKnownFields($submitted, self::FIELDS, 'The business context contains an unknown field.');

        $result = [];
        foreach ($submitted as $field => $value) {
            if (in_array($field, self::LIST_FIELDS, true)) {
                if (!is_array($value) || count($value) > 8) {
                    throw new ApiException(422, 'The business context is invalid.');
                }
                $items = [];
                foreach ($value as $item) {
                    if (!is_string($item) || !$this->sanitizer->isValidUtf8($item)) {
                        throw new ApiException(422, 'The business context is invalid.');
                    }
                    $item = $this->sanitizer->normalize($item);
                    $limit = $field === 'problems' ? 160 : 100;
                    if ($item === '' || $this->sanitizer->length($item) > $limit) {
                        throw new ApiException(422, 'The business context is invalid.');
                    }
                    if (!in_array($item, $items, true)) $items[] = $item;
                }
                if ($items !== []) $result[$field] = $items;
                continue;
            }

            if (!is_string($value) || !$this->sanitizer->isValidUtf8($value)) {
                throw new ApiException(422, 'The business context is invalid.');
            }
            $value = $this->sanitizer->normalize($value);
            if ($value === '' || $this->sanitizer->length($value) > 100) {
                throw new ApiException(422, 'The business context is invalid.');
            }
            $result[$field] = $value;
        }

        return $result;
    }

    /** @param array<string, string|list<string>> $context */
    public function enrich(array $context, string $message, ?string $legacyCategory = null): array
    {
        if ($legacyCategory !== null && !isset($context['business_type'])) {
            $context['business_type'] = $legacyCategory;
        }
        $lower = strtolower($message);
        $businesses = [
            'real estate' => 'Real Estate', 'property dealer' => 'Real Estate',
            'restaurant' => 'Restaurant', 'clinic' => 'Healthcare / Clinic',
            'healthcare' => 'Healthcare / Clinic', 'ecommerce' => 'Ecommerce',
            'e-commerce' => 'Ecommerce', 'retail' => 'Retail', 'school' => 'Education',
            'logistics' => 'Logistics', 'agency' => 'Agency',
        ];
        if (!isset($context['business_type'])) {
            foreach ($businesses as $signal => $label) {
                if (str_contains($lower, $signal)) {
                    $context['business_type'] = $label;
                    break;
                }
            }
        }

        $channels = is_array($context['channels'] ?? null) ? $context['channels'] : [];
        foreach (['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'website' => 'Website', 'phone' => 'Phone calls', 'email' => 'Email'] as $signal => $label) {
            if (str_contains($lower, $signal) && !in_array($label, $channels, true)) $channels[] = $label;
        }
        if ($channels !== []) $context['channels'] = array_slice($channels, 0, 8);

        $problems = is_array($context['problems'] ?? null) ? $context['problems'] : [];
        $problemSignals = [
            'late repl' => 'Late customer replies', 'missed follow' => 'Missed follow-ups',
            'scattered lead' => 'Scattered lead records', 'manual report' => 'Manual reporting',
            'repetitive' => 'Repetitive manual work', 'no visibility' => 'Limited owner visibility',
        ];
        foreach ($problemSignals as $signal => $label) {
            if (str_contains($lower, $signal) && !in_array($label, $problems, true)) $problems[] = $label;
        }
        if ($problems !== []) $context['problems'] = array_slice($problems, 0, 8);

        return $context;
    }

    /**
     * @param array<string, string|list<string>> $base
     * @param array<string, mixed> $updates
     * @return array<string, string|list<string>>
     */
    public function mergeValidatedUpdates(array $base, array $updates): array
    {
        $validated = $this->validate($updates);
        foreach ($validated as $key => $value) {
            if (in_array($key, self::LIST_FIELDS, true)) {
                $existing = is_array($base[$key] ?? null) ? $base[$key] : [];
                $base[$key] = array_slice(array_values(array_unique(array_merge($existing, $value))), 0, 8);
            } elseif (!isset($base[$key]) || $base[$key] === '') {
                $base[$key] = $value;
            }
        }
        return $base;
    }
}
