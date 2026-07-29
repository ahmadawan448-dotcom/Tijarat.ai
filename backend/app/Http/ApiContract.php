<?php

declare(strict_types=1);

namespace TijaratAI\Http;

final class ApiContract
{
    public const CHAT_REQUEST_MAX_BYTES = 65536;
    public const LEAD_REQUEST_MAX_BYTES = 16384;
    public const MAX_CONVERSATION_MESSAGES = 10;
    public const CHAT_MESSAGE_MAX_CHARACTERS = 1000;
    public const ANALYSIS_MIN_CHARACTERS = 20;
    public const ANALYSIS_MAX_CHARACTERS = 1500;
    public const CHAT_RATE_LIMIT = 20;
    public const CHAT_RATE_WINDOW_SECONDS = 300;
    public const LEAD_RATE_LIMIT = 5;
    public const LEAD_RATE_WINDOW_SECONDS = 3600;

    public const CHAT_MODES = ['chat', 'business_analysis'];
    public const CONVERSATION_ROLES = ['user', 'assistant'];
    public const BUSINESS_CATEGORIES = [
        'Real Estate',
        'Ecommerce',
        'Restaurant',
        'Retail Store',
        'Professional Services',
        'Education',
        'Healthcare',
        'Logistics',
        'Other Business',
    ];
    public const CHAT_FIELDS = [
        'message',
        'conversation',
        'mode',
        'business_category',
        'business_context',
    ];
    public const CONVERSATION_FIELDS = ['role', 'content'];
    public const LEAD_FIELDS = [
        'full_name',
        'phone',
        'email',
        'business_name',
        'business_type',
        'interested_service',
        'requirement',
        'website',
        'form_started_at',
    ];

    /** @var array<string, array{maximum:int,required:bool,minimum?:int}> */
    public const LEAD_TEXT_FIELDS = [
        'full_name' => ['maximum' => 100, 'required' => true, 'minimum' => 2],
        'phone' => ['maximum' => 30, 'required' => true],
        'email' => ['maximum' => 254, 'required' => false],
        'business_name' => ['maximum' => 150, 'required' => false],
        'business_type' => ['maximum' => 100, 'required' => true],
        'interested_service' => ['maximum' => 100, 'required' => true],
        'requirement' => ['maximum' => 500, 'required' => false],
    ];

    private function __construct()
    {
    }
}
