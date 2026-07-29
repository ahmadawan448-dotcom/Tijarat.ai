import type {
  BusinessCategory,
  BusinessContext,
  ChatApiResponse,
  ChatConversationMessage,
  ChatMeta,
  ChatMode,
  ChatMessageData,
  ChatResponseResult,
  LeadApiResponse,
  LeadFieldName,
  LeadRequestPayload,
  StoredChatbotState,
} from "./chatbot.types";
import { BUSINESS_CATEGORIES } from "./chatbot.types";

export const CHATBOT_API_BASE_PATH = "/api";
export const MAX_MESSAGE_LENGTH = 1000;
export const MIN_ANALYSIS_LENGTH = 20;
export const MAX_ANALYSIS_LENGTH = 1500;
export const MAX_REQUIREMENT_LENGTH = 500;

const CHAT_API_URL = `${CHATBOT_API_BASE_PATH}/chat.php`;
const LEAD_API_URL = `${CHATBOT_API_BASE_PATH}/lead.php`;
const STORAGE_KEY = "tijarat-ai-chatbot:v1";
const STORAGE_VERSION = 3;
const MAX_STORED_MESSAGES = 30;
const MAX_ASSISTANT_RESPONSE_LENGTH = 4000;
const LOCAL_PHP_API_UNAVAILABLE_MESSAGE =
  "The local PHP API is unavailable. Start the documented PHP server and make sure the Vite API proxy is running.";
const LEAD_FIELD_NAMES = [
  "full_name",
  "phone",
  "email",
  "business_name",
  "business_type",
  "interested_service",
  "requirement",
] as const satisfies readonly LeadFieldName[];

interface StoredConversation {
  version: number;
  messages: ChatMessageData[];
  analysisStarted: boolean;
  selectedBusinessCategory: BusinessCategory | null;
  businessContext: BusinessContext;
}

interface ChatRequestOptions {
  mode?: ChatMode;
  businessCategory?: BusinessCategory | null;
  businessContext?: BusinessContext;
  signal?: AbortSignal;
}

export class ChatbotRequestError extends Error {
  constructor(
    message: string,
    readonly code?: string,
  ) {
    super(message);
    this.name = "ChatbotRequestError";
  }
}

export class LeadRequestError extends ChatbotRequestError {
  constructor(
    message: string,
    readonly fieldErrors: Partial<Record<LeadFieldName, string>>,
  ) {
    super(message);
    this.name = "LeadRequestError";
  }
}

export function createMessage(role: ChatMessageData["role"], content: string): ChatMessageData {
  return {
    id: createId(),
    role,
    content,
    createdAt: new Date().toISOString(),
    ...(role === "user" ? { deliveryStatus: "pending" as const } : {}),
  };
}

export function loadStoredChatbotState(): StoredChatbotState {
  const emptyState: StoredChatbotState = {
    messages: [],
    analysisStarted: false,
    selectedBusinessCategory: null,
    businessContext: {},
  };

  if (typeof window === "undefined") return emptyState;

  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) return emptyState;

    const parsed = JSON.parse(raw) as unknown;
    if (
      !isRecord(parsed) ||
      (parsed.version !== 2 && parsed.version !== STORAGE_VERSION) ||
      !Array.isArray(parsed.messages)
    ) {
      clearStoredConversation();
      return emptyState;
    }

    const messages = parsed.messages
      .map(parseStoredMessage)
      .filter((message): message is ChatMessageData => message !== null)
      .slice(-MAX_STORED_MESSAGES);

    const analysisStarted =
      parsed.analysisStarted === true &&
      messages.some((message) => message.role === "user") &&
      messages.some((message) => message.role === "assistant");
    const selectedBusinessCategory = isBusinessCategory(parsed.selectedBusinessCategory)
      ? parsed.selectedBusinessCategory
      : null;
    const businessContext = parseBusinessContext(parsed.businessContext);

    return {
      messages: analysisStarted ? messages : [],
      analysisStarted,
      selectedBusinessCategory,
      businessContext,
    };
  } catch {
    clearStoredConversation();
    return emptyState;
  }
}

export function persistChatbotState(state: StoredChatbotState): void {
  if (typeof window === "undefined") return;

  try {
    if (
      !state.analysisStarted &&
      state.messages.length === 0 &&
      state.selectedBusinessCategory === null
    ) {
      window.localStorage.removeItem(STORAGE_KEY);
      return;
    }

    const safeMessages = state.messages
      .filter(
        (message) =>
          message.role === "assistant" ||
          message.deliveryStatus === undefined ||
          message.deliveryStatus === "sent",
      )
      .slice(-MAX_STORED_MESSAGES)
      .map((message) => ({
        id: message.id,
        role: message.role,
        content: truncateText(redactSensitiveText(message.content), MAX_ASSISTANT_RESPONSE_LENGTH),
        createdAt: message.createdAt,
        ...(message.role === "user" ? { deliveryStatus: "sent" as const } : {}),
      }));

    const hasCompleteAnalysis =
      state.analysisStarted &&
      safeMessages.some((message) => message.role === "user") &&
      safeMessages.some((message) => message.role === "assistant");
    const stored: StoredConversation = {
      version: STORAGE_VERSION,
      messages: hasCompleteAnalysis ? safeMessages : [],
      analysisStarted: hasCompleteAnalysis,
      selectedBusinessCategory: state.selectedBusinessCategory,
      businessContext: parseBusinessContext(state.businessContext),
    };
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(stored));
  } catch {
    // Storage can be blocked or full. Chat remains usable for the current page session.
  }
}

export function clearStoredConversation(): void {
  if (typeof window === "undefined") return;

  try {
    window.localStorage.removeItem(STORAGE_KEY);
  } catch {
    // The in-memory reset still succeeds when storage is unavailable.
  }
}

export function buildConversationContext(messages: ChatMessageData[]): ChatConversationMessage[] {
  return messages
    .filter(
      (message) =>
        message.role === "assistant" ||
        message.deliveryStatus === undefined ||
        message.deliveryStatus === "sent",
    )
    .slice(-10)
    .map((message) => ({
      role: message.role,
      content: truncateText(message.content.trim(), MAX_MESSAGE_LENGTH),
    }))
    .filter((message) => message.content.length > 0);
}

export async function requestChatResponse(
  message: string,
  conversation: ChatConversationMessage[],
  options: ChatRequestOptions = {},
): Promise<ChatResponseResult> {
  const mode = options.mode ?? "chat";
  const result = await postJson<ChatApiResponse>(
    CHAT_API_URL,
    {
      message,
      conversation: conversation.slice(-10),
      mode,
      ...(mode === "business_analysis" && options.businessCategory
        ? { business_category: options.businessCategory }
        : {}),
      ...(options.businessContext && Object.keys(options.businessContext).length > 0
        ? { business_context: options.businessContext }
        : {}),
    },
    35_000,
    options.signal,
  );

  if (!result.response.ok || !isRecord(result.payload) || result.payload.success !== true) {
    const code =
      isRecord(result.payload) && typeof result.payload.code === "string"
        ? result.payload.code
        : undefined;
    throw new ChatbotRequestError(
      getChatErrorMessage(
        code,
        getApiErrorMessage(
          result.payload,
          result.response.status,
          "The assistant is temporarily unavailable. Please try again.",
        ),
      ),
      code,
    );
  }

  if (typeof result.payload.message !== "string" || !result.payload.message.trim()) {
    throw new ChatbotRequestError(
      "The assistant returned an unexpected response. Please try again.",
    );
  }

  const meta = parseChatMeta(result.payload.meta);
  return { message: result.payload.message.trim(), ...(meta ? { meta } : {}) };
}

export async function submitLeadRequest(
  payload: LeadRequestPayload,
  signal?: AbortSignal,
): Promise<void> {
  const result = await postJson<LeadApiResponse>(LEAD_API_URL, payload, 20_000, signal);

  if (!result.response.ok || !isRecord(result.payload) || result.payload.success !== true) {
    throw new LeadRequestError(
      getApiErrorMessage(
        result.payload,
        result.response.status,
        "We couldn't save your request right now. Please try again.",
      ),
      getLeadFieldErrors(result.payload),
    );
  }
}

export function getRequestErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof ChatbotRequestError) return error.message;

  if (error instanceof TypeError) {
    return import.meta.env.DEV ? LOCAL_PHP_API_UNAVAILABLE_MESSAGE : fallback;
  }

  return fallback;
}

export function isRequestAbortError(error: unknown): boolean {
  return error instanceof DOMException && error.name === "AbortError";
}

export function validateChatMessage(value: string): string | null {
  if (!value.trim()) return "Please type a message before sending.";
  if (getCharacterCount(value) > MAX_MESSAGE_LENGTH) {
    return `Messages can be up to ${MAX_MESSAGE_LENGTH} characters.`;
  }
  return null;
}

export function validateBusinessAnalysis(value: string): string | null {
  const characterCount = getCharacterCount(value.trim());
  if (characterCount === 0) return "Please describe your business before analysing.";
  if (characterCount < MIN_ANALYSIS_LENGTH) {
    return `Please describe your business in at least ${MIN_ANALYSIS_LENGTH} characters.`;
  }
  if (characterCount > MAX_ANALYSIS_LENGTH) {
    return `Business descriptions can be up to ${MAX_ANALYSIS_LENGTH} characters.`;
  }
  return null;
}

export function getCharacterCount(value: string): number {
  return Array.from(value).length;
}

export function shouldOfferLeadCapture(message: string): boolean {
  const normalized = message.toLocaleLowerCase("en").replace(/\s+/g, " ").trim();
  if (!normalized) return false;

  const leadPatterns = [
    /\b(price|pricing|cost|charges?|quote|quotation|package|budget|setup time|timeline)\b/,
    /\b(consultation|book|contact|call|demo|sales team|talk to|speak to|get started|start automation)\b/,
    /\b(i am interested|i'm interested|we are interested|ready to proceed|want to buy|want this)\b/,
    /\b(i['’]?m|i am|we are|we['’]?re)?\s*(?:interested in|looking for|need|require)\b.{0,80}\b(?:automation|crm|chatbot|ai|whatsapp|solution|system)\b/,
    /\b(?:i|we)\s+want\s+to\s+(?:automate|implement|set up|setup|build)\b/,
    /\b(?:can|could|would)\s+you\s+(?:build|implement|automate|set up|setup)\b/,
    /\b(?:build|implement|automate|set up|setup)\b.{0,50}\b(?:for me|for us|my business|our business)\b/,
    /\b(qeemat|keemat|kitna|kitni|charges|rabta|raabta|baat kar|book kar|shuru kar|lagwana|chahiye|chahta|chahti)\b/,
    /(قیمت|رابطہ|مشورہ|بک کرنا|خریدنا|بات کرنی)/,
  ];

  return leadPatterns.some((pattern) => pattern.test(normalized));
}

export function isValidPhoneNumber(value: string): boolean {
  if (!/^[+0-9() .-]+$/.test(value)) return false;

  const compact = value.replace(/[\s().-]/g, "");

  if (/^\+[1-9]\d{7,14}$/.test(compact)) return true;
  if (/^00[1-9]\d{7,14}$/.test(compact)) return true;
  if (/^92[1-9]\d{8,10}$/.test(compact)) return true;
  if (/^3\d{9}$/.test(compact)) return true;
  return /^0[1-9]\d{8,9}$/.test(compact);
}

function createId(): string {
  if (typeof globalThis.crypto?.randomUUID === "function") return globalThis.crypto.randomUUID();
  return `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

function isBusinessCategory(value: unknown): value is BusinessCategory {
  return typeof value === "string" && (BUSINESS_CATEGORIES as readonly string[]).includes(value);
}

function parseStoredMessage(value: unknown): ChatMessageData | null {
  if (!isRecord(value)) return null;
  if (value.role !== "user" && value.role !== "assistant") return null;
  if (typeof value.id !== "string" || value.id.length > 100) return null;
  if (typeof value.content !== "string" || !value.content.trim()) return null;
  if (typeof value.createdAt !== "string" || Number.isNaN(Date.parse(value.createdAt))) return null;

  return {
    id: value.id,
    role: value.role,
    content: truncateText(value.content, MAX_ASSISTANT_RESPONSE_LENGTH),
    createdAt: value.createdAt,
    ...(value.role === "user" ? { deliveryStatus: "sent" as const } : {}),
  };
}

function redactSensitiveText(value: string): string {
  return value
    .replace(
      /((?:password|passcode|pin|otp|api[- ]?key|secret|access token|auth token)\s*(?:is|:|=)\s*)\S+/gi,
      "$1[sensitive value removed]",
    )
    .replace(/-----BEGIN[\s\S]*?PRIVATE KEY-----/gi, "[private key removed]")
    .replace(/\b\d{5}-\d{7}-\d\b/g, "[identity number removed]")
    .replace(/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/gi, "[email removed]")
    .replace(/(?:\+|00)?\d[\d\s().-]{6,}\d/g, "[phone removed]")
    .replace(/\bsk-[A-Za-z0-9_-]{10,}\b/g, "[secret removed]")
    .replace(/\b[A-Za-z0-9_-]{24,}\b/g, "[secret-like value removed]");
}

function truncateText(value: string, maximumCharacters: number): string {
  return Array.from(value).slice(0, maximumCharacters).join("");
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function parseBusinessContext(value: unknown): BusinessContext {
  if (!isRecord(value)) return {};
  const context: BusinessContext = {};
  const stringFields = [
    "business_type",
    "location",
    "inquiry_volume",
    "team_size",
    "urgency",
  ] as const;
  const listFields = ["channels", "problems", "current_tools"] as const;

  for (const field of stringFields) {
    const candidate = value[field];
    if (typeof candidate === "string" && candidate.trim() && candidate.length <= 160) {
      context[field] = candidate.trim();
    }
  }
  for (const field of listFields) {
    const candidate = value[field];
    if (!Array.isArray(candidate)) continue;
    const items = candidate
      .filter((item): item is string => typeof item === "string" && item.trim().length > 0)
      .slice(0, 8)
      .map((item) => item.trim().slice(0, 160));
    if (items.length > 0) context[field] = items;
  }
  return context;
}

function parseChatMeta(value: unknown): ChatMeta | undefined {
  if (!isRecord(value)) return undefined;
  if (
    typeof value.intent !== "string" ||
    typeof value.conversation_stage !== "string" ||
    !["english", "urdu", "roman_urdu", "mixed"].includes(String(value.language)) ||
    typeof value.show_lead_form !== "boolean" ||
    typeof value.handoff_recommended !== "boolean"
  ) {
    return undefined;
  }

  const recommendedServices = Array.isArray(value.recommended_services)
    ? value.recommended_services
        .filter(isRecord)
        .filter(
          (service) =>
            typeof service.id === "string" &&
            typeof service.name === "string" &&
            typeof service.reason === "string" &&
            (service.phase === "current" || service.phase === "future"),
        )
        .slice(0, 3)
        .map((service) => ({
          id: String(service.id),
          name: String(service.name),
          reason: String(service.reason),
          phase: service.phase as "current" | "future",
        }))
    : [];
  const suggestedQuestions = Array.isArray(value.suggested_questions)
    ? value.suggested_questions
        .filter((question): question is string => typeof question === "string")
        .slice(0, 3)
    : [];
  const suggestedReplies = Array.isArray(value.suggested_replies)
    ? value.suggested_replies
        .filter((reply): reply is string => typeof reply === "string" && reply.trim().length > 0)
        .slice(0, 3)
        .map((reply) => reply.trim().slice(0, 100))
    : [];
  const timeline =
    isRecord(value.timeline) &&
    typeof value.timeline.range === "string" &&
    typeof value.timeline.basis === "string" &&
    value.timeline.conditional === true
      ? {
          range: value.timeline.range,
          basis: value.timeline.basis,
          conditional: true as const,
          ...(typeof value.timeline.initial_estimate === "boolean"
            ? { initial_estimate: value.timeline.initial_estimate }
            : {}),
          ...(typeof value.timeline.knowledge_status === "string"
            ? { knowledge_status: value.timeline.knowledge_status }
            : {}),
          ...(typeof value.timeline.disclaimer === "string"
            ? { disclaimer: value.timeline.disclaimer }
            : {}),
        }
      : null;

  return {
    intent: value.intent,
    conversation_stage: value.conversation_stage,
    language: value.language as ChatMeta["language"],
    business_context: parseBusinessContext(value.business_context),
    recommended_services: recommendedServices,
    timeline,
    suggested_questions: suggestedQuestions,
    suggested_replies: suggestedReplies,
    show_lead_form: value.show_lead_form,
    handoff_recommended: value.handoff_recommended,
  };
}

function getApiErrorMessage(payload: unknown, status: number, fallback: string): string {
  if (isRecord(payload) && typeof payload.error === "string") {
    const safeMessage = payload.error.trim();
    if (safeMessage && safeMessage.length <= 300) return safeMessage;
  }

  if (status === 429) return "Too many requests. Please wait a moment and try again.";
  if (status === 503) return "This service is temporarily unavailable. Please try again shortly.";
  return fallback;
}

function getChatErrorMessage(code: string | undefined, fallback: string): string {
  if (code === "AI_PROVIDER_TIMEOUT") {
    return "Analysis is taking longer than expected. Please try again.";
  }
  if (code === "AI_PROVIDER_BUSY") {
    return "The analyser is busy right now. Please wait a moment and try again.";
  }
  return fallback;
}

function getLeadFieldErrors(payload: unknown): Partial<Record<LeadFieldName, string>> {
  if (!isRecord(payload) || !isRecord(payload.fields)) return {};

  const fieldErrors: Partial<Record<LeadFieldName, string>> = {};
  for (const fieldName of LEAD_FIELD_NAMES) {
    const value = payload.fields[fieldName];
    if (typeof value !== "string") continue;

    const message = value.trim();
    if (message && message.length <= 300) fieldErrors[fieldName] = message;
  }

  return fieldErrors;
}

async function postJson<T>(
  url: string,
  body: unknown,
  timeoutMs: number,
  parentSignal?: AbortSignal,
): Promise<{ response: Response; payload: T }> {
  const controller = new AbortController();
  let timedOut = false;
  const abortFromParent = () => controller.abort();

  if (parentSignal?.aborted) controller.abort();
  else parentSignal?.addEventListener("abort", abortFromParent, { once: true });

  const timeoutId = window.setTimeout(() => {
    timedOut = true;
    controller.abort();
  }, timeoutMs);

  try {
    const response = await fetch(url, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify(body),
      signal: controller.signal,
    });

    let payload: T;
    try {
      payload = (await response.json()) as T;
    } catch {
      if (import.meta.env.DEV && response.status >= 500) {
        throw new ChatbotRequestError(LOCAL_PHP_API_UNAVAILABLE_MESSAGE);
      }

      throw new ChatbotRequestError(
        "The server returned an unexpected response. Please try again.",
      );
    }

    return { response, payload };
  } catch (error) {
    if (parentSignal?.aborted) throw error;
    if (timedOut) {
      throw new ChatbotRequestError("The request took too long. Please try again.");
    }
    throw error;
  } finally {
    window.clearTimeout(timeoutId);
    parentSignal?.removeEventListener("abort", abortFromParent);
  }
}
