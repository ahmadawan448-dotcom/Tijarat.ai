<?php

declare(strict_types=1);

namespace TijaratAI\Conversation;

use TijaratAI\Automation\HumanHandoffPolicy;
use TijaratAI\Automation\ImplementationPlanner;
use TijaratAI\Automation\LeadIntentDetector;
use TijaratAI\Automation\ServiceRecommender;
use TijaratAI\Automation\TimelineEstimator;
use TijaratAI\Knowledge\KnowledgeSelector;
use TijaratAI\OpenAI\OpenAIClientInterface;
use TijaratAI\OpenAI\OpenAIRequestBuilder;
use TijaratAI\OpenAI\OpenAIResponseParser;
use TijaratAI\Storage\AnalyticsStorage;

final class ConversationOrchestrator
{
    public function __construct(
        private LanguageDetector $languageDetector,
        private IntentRouter $intentRouter,
        private ContextBuilder $contextBuilder,
        private ServiceRecommender $serviceRecommender,
        private TimelineEstimator $timelineEstimator,
        private ImplementationPlanner $implementationPlanner,
        private LeadIntentDetector $leadIntentDetector,
        private HumanHandoffPolicy $handoffPolicy,
        private KnowledgeSelector $knowledgeSelector,
        private ResponsePolicy $responsePolicy,
        private OpenAIClientInterface $openAI,
        private OpenAIRequestBuilder $requestBuilder,
        private OpenAIResponseParser $responseParser,
        private AnalyticsStorage $analytics,
        private string $model,
        private bool $structuredOutputs
    ) {
    }

    /**
     * @param list<array{role:string,content:string}> $conversation
     * @param array<string, string|list<string>> $submittedContext
     * @return array{message:string,meta:array<string,mixed>}
     */
    public function respond(
        string $mode,
        string $message,
        array $conversation,
        array $submittedContext,
        ?string $legacyCategory
    ): array {
        $language = $this->languageDetector->detect($message);
        $intent = $this->intentRouter->route($message, $mode);
        $context = $this->contextBuilder->enrich($submittedContext, $message, $legacyCategory);
        $allRecommendations = $intent === 'unsupported_or_offtopic'
            ? []
            : $this->serviceRecommender->recommend($message, $context);
        $detailedResponse = $this->requestsDetailedResponse($message, $intent);
        $recommendations = $detailedResponse ? $allRecommendations : array_slice($allRecommendations, 0, 1);
        $timeline = $this->shouldEstimateTimeline($message, $intent, $context)
            ? $this->timelineEstimator->estimate($message, $context, $recommendations)
            : null;
        $implementationPlan = $detailedResponse
            ? $this->implementationPlanner->plan($recommendations)
            : [];
        $lead = $this->leadIntentDetector->detect($message, $intent, $context);

        $unverifiedServiceRequested = $this->unverifiedServiceRequested($message);
        $handoff = $this->handoffPolicy->evaluate($message, $intent, !$unverifiedServiceRequested);
        if ($handoff && in_array($intent, ['human_handoff', 'consultation_request'], true)) {
            $lead['show_lead_form'] = true;
        }

        $question = $this->nextQuestion($context, $intent, $language);
        $conversationStage = $this->conversationStage(
            $mode, $intent, $context, $conversation, $detailedResponse, $handoff
        );
        $selectedKnowledge = $this->compactKnowledge($this->knowledgeSelector->select($intent));
        $deterministic = [
            'intent' => $intent,
            'language' => $language,
            'conversation_stage' => $conversationStage,
            'business_context' => $context,
            'recommended_services' => $recommendations,
            'primary_recommendation' => $recommendations[0] ?? null,
            'timeline' => $timeline,
            'implementation_plan' => $implementationPlan,
            'next_question' => $question['question'] ?? null,
            'suggested_replies' => $question['replies'] ?? [],
            'detailed_response_requested' => $detailedResponse,
            'show_lead_form' => $lead['show_lead_form'],
            'handoff_recommended' => $handoff,
            'selected_knowledge' => $selectedKnowledge,
        ];

        $browserData = [
            'mode' => $mode,
            'current_message' => $message,
            'conversation' => array_slice($conversation, -10),
            'business_context' => $context,
        ];
        $request = $this->requestBuilder->build(
            $this->model,
            $this->responsePolicy->instructions($deterministic),
            $browserData,
            $mode === 'business_analysis',
            $this->structuredOutputs
        );
        $parsed = $this->responseParser->parse(
            $this->openAI->createResponse($request),
            $detailedResponse,
            [
                'intent' => $intent,
                'language' => $language,
                'conversation_stage' => $conversationStage,
                'show_lead_form' => (bool) $lead['show_lead_form'],
                'handoff_recommended' => $handoff,
            ]
        );
        $context = $this->contextBuilder->mergeValidatedUpdates($context, $parsed['context_updates']);

        $meta = [
            'intent' => $intent,
            'conversation_stage' => $conversationStage,
            'language' => $language,
            'business_context' => $context,
            'recommended_services' => $recommendations,
            'timeline' => $timeline,
            'suggested_questions' => isset($question['question']) ? [$question['question']] : [],
            'suggested_replies' => $question['replies'] ?? [],
            'show_lead_form' => (bool) $lead['show_lead_form'],
            'handoff_recommended' => $handoff,
        ];

        $this->recordAnalytics($mode, $meta);
        return ['message' => $parsed['answer'], 'meta' => $meta];
    }

    /** @param array<string, string|list<string>> $context */
    private function shouldEstimateTimeline(string $message, string $intent, array $context): bool
    {
        return $intent === 'timeline_question'
            || preg_match('/\b(timeline|how long|setup time|kitna time|kitni dair)\b/i', $message) === 1
            || ($this->requestsDetailedResponse($message, $intent) && count($context) >= 4);
    }

    private function requestsDetailedResponse(string $message, string $intent): bool
    {
        return in_array($intent, ['implementation_question', 'workflow_design'], true)
            || preg_match('/\b(full|complete|detailed|detail|end[- ]to[- ]end|step[- ]by[- ]step)\s+(plan|roadmap|workflow|analysis)\b/i', $message) === 1;
    }

    private function unverifiedServiceRequested(string $message): bool
    {
        return preg_match('/\b(ai security audit|cctv intelligence|custom ai solution|video analytics)\b/i', $message) === 1;
    }

    /** @param array<string, string|list<string>> $context */
    private function nextQuestion(array $context, string $intent, string $language): ?array
    {
        if (in_array($intent, ['human_handoff', 'consultation_request', 'unsupported_or_offtopic'], true)) return null;
        $field = null;
        if (!isset($context['business_type'])) $field = 'business_type';
        elseif (!isset($context['problems'])) $field = 'problems';
        elseif (!isset($context['channels'])) $field = 'channels';
        elseif (!isset($context['inquiry_volume'])) $field = 'inquiry_volume';
        elseif (!isset($context['current_tools']) && in_array($intent, ['integration_question', 'implementation_question', 'business_analysis'], true)) $field = 'current_tools';
        if ($field === null) return null;

        $questions = [
            'english' => [
                'business_type' => 'What type of business are you operating?',
                'problems' => 'Which recurring manual step causes the most delay or missed opportunities?',
                'channels' => 'Which customer channel currently brings most of your inquiries?',
                'inquiry_volume' => 'Roughly how many customer inquiries do you receive each day?',
                'current_tools' => 'Which CRM, spreadsheet, or other tool does your team currently use?',
            ],
            'roman_urdu' => [
                'business_type' => 'Aap kis type ka business operate karte hain?',
                'problems' => 'Kaunsa repeat hone wala manual kaam sab se zyada delay ya missed opportunities create karta hai?',
                'channels' => 'Aapki zyada customer inquiries kis channel se aati hain?',
                'inquiry_volume' => 'Aapko rozana taqreeban kitni customer inquiries milti hain?',
                'current_tools' => 'Aapki team abhi kaunsa CRM, spreadsheet ya doosra tool use karti hai?',
            ],
            'urdu' => [
                'business_type' => 'آپ کس نوعیت کا کاروبار چلا رہے ہیں؟',
                'problems' => 'کون سا بار بار ہونے والا دستی کام سب سے زیادہ تاخیر یا مواقع ضائع کرتا ہے؟',
                'channels' => 'آپ کے زیادہ تر کسٹمر سوالات کس چینل سے آتے ہیں؟',
                'current_tools' => 'آپ کی ٹیم اس وقت کون سا CRM، اسپریڈشیٹ یا دوسرا ٹول استعمال کرتی ہے؟',
            ],
        ];
        $set = $language === 'mixed' ? $questions['roman_urdu'] : ($questions[$language] ?? $questions['english']);
        $question = $set[$field] ?? $questions['roman_urdu'][$field] ?? $questions['english'][$field];
        return ['question' => $question, 'replies' => $this->suggestedReplies($field, $language)];
    }

    /** @return list<string> */
    private function suggestedReplies(string $field, string $language): array
    {
        $romanUrdu = in_array($language, ['roman_urdu', 'mixed'], true);
        $replies = [
            'channels' => $romanUrdu
                ? ['WhatsApp', 'Phone calls', 'Website ya social media']
                : ['WhatsApp', 'Phone calls', 'Website or social media'],
            'inquiry_volume' => $romanUrdu
                ? ['1-10 rozana', '10-30 rozana', '30+ rozana']
                : ['1-10 per day', '10-30 per day', '30+ per day'],
            'current_tools' => $romanUrdu
                ? ['Sirf WhatsApp', 'Excel ya Google Sheets', 'CRM']
                : ['WhatsApp only', 'Excel or Google Sheets', 'CRM'],
        ];
        return array_slice($replies[$field] ?? [], 0, 3);
    }

    /**
     * @param array<string, string|list<string>> $context
     * @param list<array{role:string,content:string}> $conversation
     */
    private function conversationStage(
        string $mode,
        string $intent,
        array $context,
        array $conversation,
        bool $detailedResponse,
        bool $handoff
    ): string {
        if ($handoff || in_array($intent, ['human_handoff', 'consultation_request'], true)) return 'lead_handoff';
        if ($detailedResponse || $intent === 'timeline_question') return 'implementation_options';
        if (!isset($context['business_type'])) return 'business_discovery';
        if ($mode === 'business_analysis' && count($conversation) === 0) return 'priority_recommendation';
        if (!isset($context['problems'])) return 'problem_confirmation';
        if (!isset($context['inquiry_volume']) || !isset($context['current_tools'])) return 'workflow_clarification';
        return 'solution_summary';
    }

    /** @param list<array<string, mixed>> $documents */
    private function compactKnowledge(array $documents): array
    {
        $result = [];
        foreach ($documents as $document) {
            $metadata = is_array($document['metadata'] ?? null) ? $document['metadata'] : [];
            $entry = [
                'title' => $metadata['title'] ?? '',
                'status' => $metadata['status'] ?? 'needs_review',
                'permitted_claims' => $metadata['permitted_claims'] ?? [],
                'prohibited_claims' => $metadata['prohibited_claims'] ?? [],
            ];
            if (isset($document['content'])) $entry['content'] = $document['content'];
            foreach (['services', 'industries', 'patterns'] as $key) {
                if (isset($document[$key])) $entry[$key] = $document[$key];
            }
            $result[] = $entry;
        }
        return $result;
    }

    /** @param array<string, mixed> $meta */
    private function recordAnalytics(string $mode, array $meta): void
    {
        $event = $mode === 'business_analysis' ? 'business_analysis_completed' : 'chat_started';
        if ($meta['intent'] === 'pricing_question') $event = 'pricing_intent';
        elseif ($meta['intent'] === 'timeline_question') $event = 'timeline_intent';
        elseif ($meta['intent'] === 'consultation_request') $event = 'consultation_requested';
        elseif ($meta['handoff_recommended']) $event = 'human_handoff';
        elseif ($meta['show_lead_form']) $event = 'lead_form_requested';
        elseif (($meta['recommended_services'] ?? []) !== []) $event = 'service_recommended';

        $this->analytics->record($event, [
            'intent' => (string) $meta['intent'],
            'business_category' => (string) ($meta['business_context']['business_type'] ?? ''),
            'recommended_service' => (string) ($meta['recommended_services'][0]['name'] ?? ''),
            'conversation_stage' => (string) $meta['conversation_stage'],
        ]);
    }
}
