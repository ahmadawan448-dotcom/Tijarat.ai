export type ChatRole = "user" | "assistant";
export type ChatMode = "chat" | "business_analysis";

export const BUSINESS_CATEGORIES = [
  "Real Estate",
  "Ecommerce",
  "Restaurant",
  "Retail Store",
  "Professional Services",
  "Education",
  "Healthcare",
  "Logistics",
  "Other Business",
] as const;

export type BusinessCategory = (typeof BUSINESS_CATEGORIES)[number];

export interface ChatMessageData {
  id: string;
  role: ChatRole;
  content: string;
  createdAt: string;
  deliveryStatus?: "pending" | "sent" | "failed";
}

export interface ChatConversationMessage {
  role: ChatRole;
  content: string;
}

export interface BusinessContext {
  business_type?: string;
  location?: string;
  channels?: string[];
  problems?: string[];
  current_tools?: string[];
  inquiry_volume?: string;
  team_size?: string;
  urgency?: string;
}

export interface RecommendedService {
  id: string;
  name: string;
  reason: string;
  phase: "current" | "future";
}

export interface TimelineEstimate {
  range: string;
  basis: string;
  conditional: true;
  initial_estimate?: boolean;
  knowledge_status?: string;
  disclaimer?: string;
}

export interface ChatMeta {
  intent: string;
  conversation_stage: string;
  language: "english" | "urdu" | "roman_urdu" | "mixed";
  business_context: BusinessContext;
  recommended_services: RecommendedService[];
  timeline: TimelineEstimate | null;
  suggested_questions: string[];
  suggested_replies: string[];
  show_lead_form: boolean;
  handoff_recommended: boolean;
}

export interface ChatResponseResult {
  message: string;
  meta?: ChatMeta;
}

export interface ChatRetryState {
  userMessageId: string;
  message: string;
  conversation: ChatConversationMessage[];
  error: string;
}

export interface StoredChatbotState {
  messages: ChatMessageData[];
  analysisStarted: boolean;
  selectedBusinessCategory: BusinessCategory | null;
  businessContext: BusinessContext;
}

export interface ChatApiResponse {
  success: boolean;
  message?: unknown;
  error?: unknown;
  code?: unknown;
  request_id?: unknown;
  meta?: unknown;
}

export interface LeadFormValues {
  full_name: string;
  phone: string;
  email: string;
  business_name: string;
  business_type: string;
  interested_service: string;
  requirement: string;
  website: string;
}

export type LeadFieldName = Exclude<keyof LeadFormValues, "website">;

export interface LeadRequestPayload extends LeadFormValues {
  form_started_at: number;
}

export interface LeadApiResponse {
  success: boolean;
  error?: unknown;
  lead_id?: unknown;
  fields?: unknown;
}
