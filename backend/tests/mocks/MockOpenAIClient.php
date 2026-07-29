<?php

declare(strict_types=1);

namespace TijaratAI\Tests\Mocks;

use TijaratAI\OpenAI\OpenAIClientInterface;
use TijaratAI\OpenAI\OpenAIException;

final class MockOpenAIClient implements OpenAIClientInterface
{
    /** @var list<array<string, mixed>> */
    public array $requests = [];

    /** @param array<string, mixed> $structuredOutput */
    public function __construct(
        private array $structuredOutput = [],
        private ?OpenAIException $failure = null,
        private bool $malformed = false
    ) {
    }

    public function createResponse(array $request): array
    {
        $this->requests[] = $request;
        if ($this->failure !== null) throw $this->failure;
        if ($this->malformed) return ['status' => 'completed', 'output_text' => '{invalid'];

        $output = $this->structuredOutput !== [] ? $this->structuredOutput : self::validOutput();
        return [
            'status' => 'completed',
            'output_text' => json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
    }

    /** @return array<string, mixed> */
    public static function validOutput(string $answer = 'A focused automation workflow can reduce repetitive handling while keeping uncertain cases with your team.'): array
    {
        return [
            'answer' => $answer,
            'intent' => 'general_automation_question',
            'language' => 'english',
            'conversation_stage' => 'business_discovery',
            'context_updates' => [
                'business_type' => null,
                'location' => null,
                'channels' => [],
                'problems' => [],
                'current_tools' => [],
                'inquiry_volume' => null,
                'team_size' => null,
                'urgency' => null,
            ],
            'recommended_services' => [],
            'timeline' => null,
            'suggested_questions' => [],
            'show_lead_form' => false,
            'handoff_recommended' => false,
        ];
    }
}
