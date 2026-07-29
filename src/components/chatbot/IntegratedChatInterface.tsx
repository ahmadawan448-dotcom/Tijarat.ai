import { AlertCircle, LoaderCircle, RefreshCw, RotateCcw, Send, Sparkles } from "lucide-react";
import { useEffect, useRef, type FormEvent, type KeyboardEvent, type RefObject } from "react";
import { useReducedMotion } from "framer-motion";

import ChatMessage, { TypingIndicator } from "./ChatMessage";
import LeadCaptureForm from "./LeadCaptureForm";
import QuickQuestions from "./QuickQuestions";
import type { ChatMessageData, ChatRetryState } from "./chatbot.types";
import { getCharacterCount, MAX_MESSAGE_LENGTH } from "./chatbot.utils";

interface IntegratedChatInterfaceProps {
  messages: ChatMessageData[];
  draft: string;
  draftError: string | null;
  isLoading: boolean;
  retryState: ChatRetryState | null;
  showLeadCapture: boolean;
  leadFormKey: number;
  suggestedReplies: string[];
  recommendedService?: string;
  inputRef: RefObject<HTMLTextAreaElement | null>;
  onDraftChange: (value: string) => void;
  onSend: (value: string) => void;
  onRetry: () => void;
  onReset: () => void;
  onDismissLead: () => void;
}

export default function IntegratedChatInterface({
  messages,
  draft,
  draftError,
  isLoading,
  retryState,
  showLeadCapture,
  leadFormKey,
  suggestedReplies,
  recommendedService,
  inputRef,
  onDraftChange,
  onSend,
  onRetry,
  onReset,
  onDismissLead,
}: IntegratedChatInterfaceProps) {
  const messageListRef = useRef<HTMLDivElement>(null);
  const shouldReduceMotion = useReducedMotion();
  const draftCharacterCount = getCharacterCount(draft);
  const isDraftInvalid = draftCharacterCount > MAX_MESSAGE_LENGTH;
  const sendDisabled = isLoading || !draft.trim() || isDraftInvalid;
  const userMessageCount = messages.filter((message) => message.role === "user").length;
  const showAnalysisFollowUps =
    userMessageCount > 0 && !isLoading && !retryState && suggestedReplies.length > 0;

  useEffect(() => {
    const list = messageListRef.current;
    if (!list) return;

    const frame = window.requestAnimationFrame(() => {
      list.scrollTo({
        top: list.scrollHeight,
        behavior: shouldReduceMotion ? "auto" : "smooth",
      });
    });

    return () => window.cancelAnimationFrame(frame);
  }, [isLoading, messages, retryState, shouldReduceMotion, showLeadCapture]);

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    onSend(draft);
  };

  const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>) => {
    if (event.key !== "Enter" || event.shiftKey || event.nativeEvent.isComposing) return;
    event.preventDefault();
    onSend(draft);
  };

  return (
    <div className="tijarat-ai-surface flex min-w-0 flex-col overflow-hidden rounded-[23px] border border-[rgba(12,27,51,0.14)] bg-white shadow-[0_26px_75px_rgba(12,27,51,0.09),0_3px_12px_rgba(12,27,51,0.04)]">
      <header className="flex shrink-0 items-center gap-3 border-b border-[#edf0f2] bg-white px-4 py-4 sm:px-5">
        <span className="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#eaf9f0] text-[#166534]">
          <Sparkles aria-hidden="true" className="h-5 w-5" />
          <span
            aria-hidden="true"
            className="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white bg-[#15803d]"
          />
        </span>

        <div className="min-w-0 flex-1">
          <p className="text-[9px] font-extrabold uppercase tracking-[0.12em] text-[#166534]">
            Your automation plan
          </p>
          <h2 className="mt-0.5 truncate text-sm font-semibold text-[#0c1b33] sm:text-base">
            Tijarat AI Assistant
          </h2>
          <p className="mt-0.5 flex items-center gap-1.5 text-[11px] text-[#667384]">
            <span
              aria-hidden="true"
              className="h-1.5 w-1.5 animate-pulse-dot rounded-full bg-[#15803d] motion-reduce:animate-none"
            />
            Online · AI assistant
          </p>
        </div>

        <button
          type="button"
          onClick={onReset}
          aria-label="Clear conversation and return to business analyser"
          className="inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-full px-2 text-xs font-semibold text-[#667384] transition-colors hover:bg-[#f2f7f4] hover:text-[#0c1b33] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] motion-reduce:transition-none sm:px-3"
        >
          <RotateCcw aria-hidden="true" className="h-4 w-4" />
          <span className="hidden sm:inline">Start over</span>
        </button>
      </header>

      <div
        ref={messageListRef}
        role="log"
        aria-label="Tijarat AI conversation"
        aria-live="polite"
        aria-relevant="additions text"
        aria-busy={isLoading}
        className="min-h-80 max-h-[34rem] flex-1 space-y-3 overflow-x-hidden overflow-y-auto overscroll-contain bg-[#f8fbf9] p-4 sm:min-h-96 sm:p-5"
      >
        {messages.map((message) => (
          <ChatMessage key={message.id} message={message} />
        ))}

        {showAnalysisFollowUps && (
          <QuickQuestions
            questions={suggestedReplies}
            title="Quick reply"
            disabled={isLoading}
            onSelect={onSend}
          />
        )}

        {isLoading && <TypingIndicator />}

        {retryState && !isLoading && (
          <div
            role="alert"
            className="rounded-2xl border border-red-200 bg-red-50 p-3 text-red-700"
          >
            <div className="flex items-start gap-2">
              <AlertCircle aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0" />
              <div className="min-w-0 flex-1">
                <p className="text-xs leading-relaxed">{retryState.error}</p>
                <button
                  type="button"
                  onClick={onRetry}
                  className="mt-2 inline-flex items-center gap-1.5 rounded-full border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold transition-colors hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 motion-reduce:transition-none"
                >
                  <RefreshCw aria-hidden="true" className="h-3.5 w-3.5" />
                  Retry
                </button>
              </div>
            </div>
          </div>
        )}

        {showLeadCapture && (
          <LeadCaptureForm
            key={leadFormKey}
            recommendedService={recommendedService}
            onDismiss={onDismissLead}
          />
        )}
      </div>

      <form
        onSubmit={handleSubmit}
        aria-label="Send a message"
        className="shrink-0 border-t border-[#edf0f2] bg-white p-3 sm:p-4"
      >
        <label htmlFor="tijarat-integrated-chat-message" className="sr-only">
          Message Tijarat AI Assistant
        </label>
        <div
          className={`flex min-w-0 items-end gap-2 rounded-2xl border bg-white p-2 transition-colors focus-within:ring-2 motion-reduce:transition-none ${
            draftError || isDraftInvalid
              ? "border-red-400 focus-within:ring-red-100"
              : "border-[#dde3e7] focus-within:border-[#15803d] focus-within:ring-[#15803d]/20"
          }`}
        >
          <textarea
            ref={inputRef}
            id="tijarat-integrated-chat-message"
            value={draft}
            rows={2}
            disabled={isLoading}
            aria-invalid={Boolean(draftError) || isDraftInvalid}
            aria-describedby="tijarat-integrated-chat-help tijarat-integrated-chat-count"
            placeholder="Apna sawal likhein…"
            onChange={(event) => onDraftChange(event.target.value)}
            onKeyDown={handleKeyDown}
            className="max-h-28 min-h-11 min-w-0 flex-1 resize-none bg-transparent px-1 py-1.5 text-sm leading-relaxed text-navy outline-none placeholder:text-slate/70 disabled:cursor-not-allowed disabled:opacity-60"
          />
          <button
            type="submit"
            disabled={sendDisabled}
            aria-label={isLoading ? "Sending message" : "Send message"}
            className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#15803d] text-white shadow-[0_9px_23px_rgba(21,128,61,0.24)] transition-all hover:bg-[#166534] hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
          >
            {isLoading ? (
              <LoaderCircle
                aria-hidden="true"
                className="h-4 w-4 animate-spin motion-reduce:animate-none"
              />
            ) : (
              <Send aria-hidden="true" className="h-4 w-4" />
            )}
          </button>
        </div>

        <div className="mt-1.5 flex items-start justify-between gap-3 px-1 text-[10px] text-slate">
          <span id="tijarat-integrated-chat-help">
            Enter to send · Shift+Enter for a new line · Avoid sharing sensitive details
          </span>
          <span
            id="tijarat-integrated-chat-count"
            className={`shrink-0 ${isDraftInvalid ? "font-semibold text-red-600" : ""}`}
          >
            {draftCharacterCount}/{MAX_MESSAGE_LENGTH}
          </span>
        </div>

        {draftError && (
          <p role="alert" className="mt-1 px-1 text-xs text-red-600">
            {draftError}
          </p>
        )}
      </form>
    </div>
  );
}
