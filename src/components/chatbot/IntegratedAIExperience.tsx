import { AnimatePresence, motion, useReducedMotion } from "framer-motion";
import { useCallback, useEffect, useRef, useState, type FormEvent } from "react";

import BusinessAutomationAnalyser from "./BusinessAutomationAnalyser";
import FloatingAssistantButton from "./FloatingAssistantButton";
import IntegratedChatInterface from "./IntegratedChatInterface";
import type {
  BusinessCategory,
  BusinessContext,
  ChatConversationMessage,
  ChatMessageData,
  ChatRetryState,
  StoredChatbotState,
} from "./chatbot.types";
import {
  buildConversationContext,
  clearStoredConversation,
  createMessage,
  getRequestErrorMessage,
  isRequestAbortError,
  loadStoredChatbotState,
  MAX_ANALYSIS_LENGTH,
  persistChatbotState,
  requestChatResponse,
  validateBusinessAnalysis,
  validateChatMessage,
} from "./chatbot.utils";

export const TIJARAT_AI_ANALYSER_ID = "tijarat-ai-analyser";

export default function IntegratedAIExperience() {
  const [initialState] = useState<StoredChatbotState>(() => loadStoredChatbotState());
  const [messages, setMessages] = useState<ChatMessageData[]>(initialState.messages);
  const [analysisStarted, setAnalysisStarted] = useState(initialState.analysisStarted);
  const [selectedCategory, setSelectedCategory] = useState<BusinessCategory | null>(
    initialState.selectedBusinessCategory,
  );
  const [businessContext, setBusinessContext] = useState<BusinessContext>(
    initialState.businessContext,
  );
  const [businessDescription, setBusinessDescription] = useState("");
  const [analysisError, setAnalysisError] = useState<string | null>(null);
  const [isAnalysing, setIsAnalysing] = useState(false);
  const [draft, setDraft] = useState("");
  const [draftError, setDraftError] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [retryState, setRetryState] = useState<ChatRetryState | null>(null);
  const [showLeadCapture, setShowLeadCapture] = useState(false);
  const [leadFormKey, setLeadFormKey] = useState(0);
  const [suggestedReplies, setSuggestedReplies] = useState<string[]>([]);
  const [recommendedService, setRecommendedService] = useState<string | undefined>();
  const [isHighlighted, setIsHighlighted] = useState(false);

  const shouldReduceMotion = useReducedMotion();
  const cardRef = useRef<HTMLElement>(null);
  const analyserInputRef = useRef<HTMLTextAreaElement>(null);
  const chatInputRef = useRef<HTMLTextAreaElement>(null);
  const requestControllerRef = useRef<AbortController | null>(null);
  const requestSequenceRef = useRef(0);
  const inFlightRef = useRef(false);
  const mountedRef = useRef(true);
  const highlightTimerRef = useRef<number | null>(null);
  const focusTimerRef = useRef<number | null>(null);

  useEffect(() => {
    mountedRef.current = true;
    return () => {
      mountedRef.current = false;
      requestControllerRef.current?.abort();
      if (highlightTimerRef.current !== null) window.clearTimeout(highlightTimerRef.current);
      if (focusTimerRef.current !== null) window.clearTimeout(focusTimerRef.current);
    };
  }, []);

  useEffect(() => {
    persistChatbotState({
      messages,
      analysisStarted,
      selectedBusinessCategory: selectedCategory,
      businessContext,
    });
  }, [analysisStarted, businessContext, messages, selectedCategory]);

  const cancelActiveRequest = useCallback(() => {
    requestSequenceRef.current += 1;
    requestControllerRef.current?.abort();
    requestControllerRef.current = null;
    inFlightRef.current = false;
    setIsAnalysing(false);
    setIsLoading(false);
  }, []);

  const resetExperience = useCallback(() => {
    cancelActiveRequest();
    clearStoredConversation();
    setMessages([]);
    setAnalysisStarted(false);
    setSelectedCategory(null);
    setBusinessContext({});
    setBusinessDescription("");
    setAnalysisError(null);
    setDraft("");
    setDraftError(null);
    setRetryState(null);
    setShowLeadCapture(false);
    setLeadFormKey((current) => current + 1);
    setSuggestedReplies([]);
    setRecommendedService(undefined);

    if (focusTimerRef.current !== null) window.clearTimeout(focusTimerRef.current);
    focusTimerRef.current = window.setTimeout(
      () => analyserInputRef.current?.focus(),
      shouldReduceMotion ? 0 : 180,
    );
  }, [cancelActiveRequest, shouldReduceMotion]);

  const runChatRequest = useCallback(
    async (userMessageId: string, message: string, conversation: ChatConversationMessage[]) => {
      if (inFlightRef.current) return;

      inFlightRef.current = true;
      setIsLoading(true);
      setRetryState(null);
      setMessages((current) =>
        current.map((item) =>
          item.id === userMessageId ? { ...item, deliveryStatus: "pending" } : item,
        ),
      );

      const controller = new AbortController();
      requestControllerRef.current = controller;
      const requestSequence = ++requestSequenceRef.current;

      try {
        const response = await requestChatResponse(message, conversation, {
          mode: "chat",
          businessContext,
          signal: controller.signal,
        });
        if (!mountedRef.current || requestSequenceRef.current !== requestSequence) return;

        setMessages((current) => [
          ...current.map((item) =>
            item.id === userMessageId ? { ...item, deliveryStatus: "sent" as const } : item,
          ),
          createMessage("assistant", response.message),
        ]);
        if (response.meta) {
          setBusinessContext(response.meta.business_context);
          setSuggestedReplies(response.meta.suggested_replies);
          setRecommendedService(response.meta.recommended_services[0]?.name);
          setShowLeadCapture(response.meta.show_lead_form || response.meta.handoff_recommended);
        }
      } catch (error) {
        if (
          isRequestAbortError(error) ||
          !mountedRef.current ||
          requestSequenceRef.current !== requestSequence
        ) {
          return;
        }

        const errorMessage = getRequestErrorMessage(
          error,
          "The assistant is temporarily unavailable. Please try again.",
        );
        setMessages((current) =>
          current.map((item) =>
            item.id === userMessageId ? { ...item, deliveryStatus: "failed" as const } : item,
          ),
        );
        setRetryState({ userMessageId, message, conversation, error: errorMessage });
      } finally {
        if (requestSequenceRef.current === requestSequence) {
          requestControllerRef.current = null;
          inFlightRef.current = false;
          if (mountedRef.current) setIsLoading(false);
        }
      }
    },
    [businessContext],
  );

  const sendMessage = useCallback(
    (value: string) => {
      if (inFlightRef.current) return;

      const validationError = validateChatMessage(value);
      if (validationError) {
        setDraftError(validationError);
        return;
      }

      const messageText = value.trim();
      const conversation = buildConversationContext(messages);
      const userMessage = createMessage("user", messageText);

      setMessages((current) => [...current, userMessage]);
      setDraft("");
      setDraftError(null);
      setRetryState(null);

      void runChatRequest(userMessage.id, messageText, conversation);
    },
    [messages, runChatRequest],
  );

  const retryLastRequest = useCallback(() => {
    if (!retryState || inFlightRef.current) return;
    void runChatRequest(retryState.userMessageId, retryState.message, retryState.conversation);
  }, [retryState, runChatRequest]);

  const analyseBusiness = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (inFlightRef.current) return;

    const validationError = validateBusinessAnalysis(businessDescription);
    if (validationError) {
      setAnalysisError(validationError);
      analyserInputRef.current?.focus();
      return;
    }

    const description = businessDescription.trim();
    inFlightRef.current = true;
    setIsAnalysing(true);
    setAnalysisError(null);

    const controller = new AbortController();
    requestControllerRef.current = controller;
    const requestSequence = ++requestSequenceRef.current;

    try {
      const response = await requestChatResponse(description, [], {
        mode: "business_analysis",
        businessCategory: selectedCategory,
        businessContext,
        signal: controller.signal,
      });
      if (!mountedRef.current || requestSequenceRef.current !== requestSequence) return;

      const userMessage = {
        ...createMessage("user", description),
        deliveryStatus: "sent" as const,
      };
      setMessages([userMessage, createMessage("assistant", response.message)]);
      setAnalysisStarted(true);
      if (response.meta) {
        setBusinessContext(response.meta.business_context);
        setSuggestedReplies(response.meta.suggested_replies);
        setRecommendedService(response.meta.recommended_services[0]?.name);
        setShowLeadCapture(response.meta.show_lead_form || response.meta.handoff_recommended);
      }
      setBusinessDescription("");
      if (focusTimerRef.current !== null) window.clearTimeout(focusTimerRef.current);
      focusTimerRef.current = window.setTimeout(
        () => chatInputRef.current?.focus(),
        shouldReduceMotion ? 0 : 320,
      );
    } catch (error) {
      if (
        isRequestAbortError(error) ||
        !mountedRef.current ||
        requestSequenceRef.current !== requestSequence
      ) {
        return;
      }

      setAnalysisError(
        getRequestErrorMessage(
          error,
          "The business analysis is temporarily unavailable. Please try again.",
        ),
      );
    } finally {
      if (requestSequenceRef.current === requestSequence) {
        requestControllerRef.current = null;
        inFlightRef.current = false;
        if (mountedRef.current) setIsAnalysing(false);
      }
    }
  };

  const activateAssistant = () => {
    cardRef.current?.scrollIntoView({
      behavior: shouldReduceMotion ? "auto" : "smooth",
      block: "center",
    });
    setIsHighlighted(true);

    if (highlightTimerRef.current !== null) window.clearTimeout(highlightTimerRef.current);
    if (focusTimerRef.current !== null) window.clearTimeout(focusTimerRef.current);

    highlightTimerRef.current = window.setTimeout(() => setIsHighlighted(false), 1400);
    focusTimerRef.current = window.setTimeout(
      () => (analysisStarted ? chatInputRef.current : analyserInputRef.current)?.focus(),
      shouldReduceMotion ? 0 : 450,
    );
  };

  return (
    <>
      <motion.section
        ref={cardRef}
        id={TIJARAT_AI_ANALYSER_ID}
        aria-label="Tijarat AI business automation analyser and assistant"
        initial={{ opacity: 0, y: 22 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ delay: 0.78, duration: shouldReduceMotion ? 0 : 0.6, ease: "easeOut" }}
        className={`mx-auto mt-7 w-full min-w-0 scroll-mt-24 text-left transition-[max-width] duration-500 motion-reduce:transition-none sm:mt-8 ${
          analysisStarted ? "max-w-5xl" : "max-w-[53.75rem]"
        } ${isHighlighted ? "tijarat-ai-highlight" : ""}`}
      >
        <AnimatePresence mode="wait" initial={false}>
          {analysisStarted ? (
            <motion.div
              key="integrated-chat"
              initial={shouldReduceMotion ? false : { opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              exit={shouldReduceMotion ? { opacity: 0 } : { opacity: 0, y: -8 }}
              transition={{ duration: shouldReduceMotion ? 0 : 0.25 }}
            >
              <IntegratedChatInterface
                messages={messages}
                draft={draft}
                draftError={draftError}
                isLoading={isLoading}
                retryState={retryState}
                showLeadCapture={showLeadCapture}
                leadFormKey={leadFormKey}
                suggestedReplies={suggestedReplies}
                recommendedService={recommendedService}
                inputRef={chatInputRef}
                onDraftChange={(value) => {
                  setDraft(value);
                  setDraftError(value ? validateChatMessage(value) : null);
                }}
                onSend={sendMessage}
                onRetry={retryLastRequest}
                onReset={resetExperience}
                onDismissLead={() => setShowLeadCapture(false)}
              />
            </motion.div>
          ) : (
            <motion.div
              key="business-analyser"
              initial={shouldReduceMotion ? false : { opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              exit={shouldReduceMotion ? { opacity: 0 } : { opacity: 0, y: -8 }}
              transition={{ duration: shouldReduceMotion ? 0 : 0.25 }}
            >
              <BusinessAutomationAnalyser
                value={businessDescription}
                error={analysisError}
                isAnalysing={isAnalysing}
                inputRef={analyserInputRef}
                onValueChange={(value) => {
                  setBusinessDescription(value);
                  setAnalysisError(
                    value && Array.from(value).length > MAX_ANALYSIS_LENGTH
                      ? validateBusinessAnalysis(value)
                      : null,
                  );
                }}
                onSubmit={analyseBusiness}
              />
            </motion.div>
          )}
        </AnimatePresence>
      </motion.section>

      <FloatingAssistantButton onActivate={activateAssistant} />
    </>
  );
}
