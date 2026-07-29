import { Bot, UserRound } from "lucide-react";

import type { ChatMessageData } from "./chatbot.types";

interface ChatMessageProps {
  message: ChatMessageData;
}

export default function ChatMessage({ message }: ChatMessageProps) {
  const isAssistant = message.role === "assistant";

  return (
    <article
      aria-label={isAssistant ? "Message from Tijarat AI Assistant" : "Your message"}
      className={`flex items-end gap-2 ${isAssistant ? "justify-start" : "justify-end"}`}
    >
      {isAssistant && (
        <span
          aria-hidden="true"
          className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-light"
        >
          <Bot className="h-3.5 w-3.5 text-green" />
        </span>
      )}

      <div
        dir="auto"
        className={`max-w-[84%] whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed ${
          isAssistant
            ? "rounded-bl-md border border-border bg-white text-navy shadow-sm"
            : "rounded-br-md bg-navy text-white"
        }`}
      >
        {message.content}
      </div>

      {!isAssistant && (
        <span
          aria-hidden="true"
          className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-navy/10"
        >
          <UserRound className="h-3.5 w-3.5 text-navy" />
        </span>
      )}
    </article>
  );
}

export function TypingIndicator() {
  return (
    <div role="status" aria-label="Tijarat AI Assistant is typing" className="flex items-end gap-2">
      <span
        aria-hidden="true"
        className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-light"
      >
        <Bot className="h-3.5 w-3.5 text-green" />
      </span>
      <span className="flex items-center gap-2 rounded-2xl rounded-bl-md border border-border bg-white px-4 py-3 text-xs text-slate shadow-sm">
        <span>Finding the best starting automation</span>
        <span className="flex items-center gap-1" aria-hidden="true">
          {[0, 1, 2].map((index) => (
            <span
              key={index}
              className="h-1.5 w-1.5 animate-bounce rounded-full bg-slate motion-reduce:animate-none"
              style={{ animationDelay: `${index * 120}ms` }}
            />
          ))}
        </span>
        <span className="sr-only">Tijarat AI Assistant is typing</span>
      </span>
    </div>
  );
}
