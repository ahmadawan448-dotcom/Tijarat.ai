<?php

declare(strict_types=1);

namespace TijaratAI;

use TijaratAI\Automation\HumanHandoffPolicy;
use TijaratAI\Automation\ImplementationPlanner;
use TijaratAI\Automation\LeadIntentDetector;
use TijaratAI\Automation\ServiceRecommender;
use TijaratAI\Automation\TimelineEstimator;
use TijaratAI\Config\Config;
use TijaratAI\Conversation\ContextBuilder;
use TijaratAI\Conversation\ConversationOrchestrator;
use TijaratAI\Conversation\IntentRouter;
use TijaratAI\Conversation\LanguageDetector;
use TijaratAI\Conversation\ResponsePolicy;
use TijaratAI\Http\ChatController;
use TijaratAI\Http\HealthController;
use TijaratAI\Http\JsonRequest;
use TijaratAI\Http\LeadController;
use TijaratAI\Knowledge\KnowledgeRepository;
use TijaratAI\Knowledge\KnowledgeSelector;
use TijaratAI\Knowledge\KnowledgeValidator;
use TijaratAI\OpenAI\OpenAIClient;
use TijaratAI\OpenAI\OpenAIRequestBuilder;
use TijaratAI\OpenAI\OpenAIResponseParser;
use TijaratAI\Security\InputSanitizer;
use TijaratAI\Security\OriginGuard;
use TijaratAI\Security\PrivatePathGuard;
use TijaratAI\Security\PromptInjectionGuard;
use TijaratAI\Security\RateLimiter;
use TijaratAI\Security\SafeLogger;
use TijaratAI\Storage\AnalyticsStorage;
use TijaratAI\Storage\LeadStorage;

final class Application
{
    private InputSanitizer $sanitizer;
    private SafeLogger $logger;
    private Config $config;
    private JsonRequest $request;
    private OriginGuard $originGuard;
    private PrivatePathGuard $pathGuard;
    private KnowledgeRepository $knowledge;
    private AnalyticsStorage $analytics;

    public function __construct(
        string $configPath,
        private string $knowledgeDirectory,
        private string $schemaDirectory
    ) {
        $this->sanitizer = new InputSanitizer();
        $this->logger = new SafeLogger();
        $this->config = new Config($configPath, $this->sanitizer, $this->logger);
        $this->request = new JsonRequest($this->sanitizer);
        $this->originGuard = new OriginGuard();
        $this->pathGuard = new PrivatePathGuard($this->logger);
        $this->knowledge = new KnowledgeRepository($knowledgeDirectory, new KnowledgeValidator());
        $this->analytics = new AnalyticsStorage($this->config, $this->pathGuard, $this->logger);
    }

    public function chatController(): ChatController
    {
        return new ChatController(
            $this->request,
            $this->config,
            $this->originGuard,
            $this->sanitizer,
            new ContextBuilder($this->sanitizer),
            new PromptInjectionGuard(),
            $this->logger,
            fn (string $secret): RateLimiter => $this->rateLimiter($secret),
            fn (array $chatConfig): ConversationOrchestrator => $this->orchestrator($chatConfig)
        );
    }

    public function leadController(): LeadController
    {
        return new LeadController(
            $this->request,
            $this->config,
            $this->originGuard,
            $this->sanitizer,
            $this->logger,
            $this->knowledge,
            new LeadStorage($this->pathGuard, $this->logger),
            $this->analytics,
            fn (string $secret): RateLimiter => $this->rateLimiter($secret)
        );
    }

    public function healthController(): HealthController
    {
        return new HealthController(
            $this->request,
            $this->config,
            $this->pathGuard,
            $this->logger,
            $this->knowledge
        );
    }

    /** @param array<string, mixed> $chatConfig */
    private function orchestrator(array $chatConfig): ConversationOrchestrator
    {
        $policy = new ResponsePolicy();
        $contextBuilder = new ContextBuilder($this->sanitizer);
        return new ConversationOrchestrator(
            new LanguageDetector(),
            new IntentRouter(),
            $contextBuilder,
            new ServiceRecommender($this->knowledge),
            new TimelineEstimator($this->knowledge),
            new ImplementationPlanner(),
            new LeadIntentDetector(),
            new HumanHandoffPolicy(),
            new KnowledgeSelector($this->knowledge),
            $policy,
            new OpenAIClient((string) $chatConfig['OPENAI_API_KEY'], $this->logger),
            new OpenAIRequestBuilder($this->schemaDirectory . DIRECTORY_SEPARATOR . 'assistant-response.schema.json'),
            new OpenAIResponseParser($this->sanitizer, $policy, $this->logger),
            $this->analytics,
            (string) $chatConfig['OPENAI_MODEL'],
            (bool) $chatConfig['OPENAI_STRUCTURED_OUTPUTS']
        );
    }

    private function rateLimiter(string $secret): RateLimiter
    {
        return new RateLimiter(
            $this->config->privateDirectory(),
            $secret,
            $this->pathGuard,
            $this->logger
        );
    }
}
