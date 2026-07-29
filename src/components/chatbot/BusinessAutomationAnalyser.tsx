import { ArrowUp, Languages, LoaderCircle, ShieldCheck, Sparkles } from "lucide-react";
import type { FormEvent, KeyboardEvent, RefObject } from "react";

import { getCharacterCount, MAX_ANALYSIS_LENGTH, MIN_ANALYSIS_LENGTH } from "./chatbot.utils";

interface BusinessAutomationAnalyserProps {
  value: string;
  error: string | null;
  isAnalysing: boolean;
  inputRef: RefObject<HTMLTextAreaElement | null>;
  onValueChange: (value: string) => void;
  onSubmit: (event: FormEvent<HTMLFormElement>) => void;
}

export default function BusinessAutomationAnalyser({
  value,
  error,
  isAnalysing,
  inputRef,
  onValueChange,
  onSubmit,
}: BusinessAutomationAnalyserProps) {
  const characterCount = getCharacterCount(value);
  const isOverLimit = characterCount > MAX_ANALYSIS_LENGTH;
  const submitDisabled = isAnalysing || isOverLimit;

  const handleKeyDown = (event: KeyboardEvent<HTMLTextAreaElement>) => {
    if (event.key !== "Enter" || event.shiftKey || event.nativeEvent.isComposing) return;
    event.preventDefault();
    event.currentTarget.form?.requestSubmit();
  };

  return (
    <div>
      <form
        onSubmit={onSubmit}
        noValidate
        aria-busy={isAnalysing}
        className="tijarat-ai-surface overflow-hidden rounded-[23px] border border-[rgba(12,27,51,0.14)] bg-white/95 shadow-[0_26px_75px_rgba(12,27,51,0.09),0_3px_12px_rgba(12,27,51,0.04)] backdrop-blur"
      >
        {isAnalysing ? (
          <div
            role="status"
            aria-live="polite"
            className="flex min-h-[194px] flex-col items-center justify-center px-5 py-6 text-center"
          >
            <span className="flex h-10 w-10 items-center justify-center rounded-full bg-[#eaf9f0]">
              <LoaderCircle
                aria-hidden="true"
                className="h-6 w-6 animate-spin text-[#15803d] motion-reduce:animate-none"
              />
            </span>
            <strong className="mt-3.5 text-sm font-semibold text-[#0c1b33]">
              Understanding your business...
            </strong>
            <p className="mt-1.5 text-xs text-[#5d6879]">Finding useful automation opportunities</p>
          </div>
        ) : (
          <>
            <label
              htmlFor="tijarat-business-description"
              className="flex items-center gap-2 px-[23px] pb-[7px] pt-5 text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#166534]"
            >
              <Sparkles aria-hidden="true" className="h-4 w-4" strokeWidth={1.9} />
              Describe your business
            </label>
            <textarea
              ref={inputRef}
              id="tijarat-business-description"
              value={value}
              rows={3}
              maxLength={MAX_ANALYSIS_LENGTH * 2}
              disabled={isAnalysing}
              aria-invalid={Boolean(error) || isOverLimit}
              aria-describedby={`tijarat-business-description-help tijarat-business-description-count${error ? " tijarat-business-description-error" : ""}`}
              placeholder="e.g. Main Lahore mein real estate business chalata hoon. Leads WhatsApp se aati hain aur follow-ups manual hain..."
              onChange={(event) => onValueChange(event.target.value)}
              onKeyDown={handleKeyDown}
              className="block h-[98px] w-full resize-none border-0 bg-transparent px-[23px] pb-[18px] pt-[13px] text-sm leading-[1.55] text-[#0c1b33] outline-none placeholder:text-[#8b96a5] disabled:cursor-not-allowed disabled:opacity-60 sm:text-base"
            />

            <div className="flex items-center justify-between gap-4 border-t border-[#edf0f2] bg-[#fdfefe] px-3.5 py-3 sm:px-[18px]">
              <div
                id="tijarat-business-description-help"
                className="flex min-w-0 flex-col items-start gap-1.5 text-[10px] text-[#667384] sm:flex-row sm:items-center sm:gap-[18px] sm:text-[11px]"
              >
                <span className="flex items-center gap-1.5 rounded-lg bg-[#f2f7f4] px-2.5 py-1.5 font-bold text-[#264533]">
                  <Languages aria-hidden="true" className="h-3.5 w-3.5 text-[#166534]" />
                  English / Roman Urdu
                </span>
                <span className="flex items-center gap-1.5">
                  <ShieldCheck aria-hidden="true" className="h-3.5 w-3.5 text-[#166534]" />
                  <span className="hidden min-[430px]:inline">
                    Don&apos;t share sensitive details
                  </span>
                  <span className="min-[430px]:hidden">No sensitive details</span>
                </span>
              </div>

              <button
                type="submit"
                disabled={submitDisabled}
                className="group inline-flex h-12 shrink-0 items-center justify-center gap-2.5 rounded-[13px] bg-[#15803d] p-2 text-[13px] font-extrabold text-white shadow-[0_9px_23px_rgba(21,128,61,0.24)] transition-[transform,background-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:bg-[#166534] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-[#b5d9c4] disabled:shadow-none motion-reduce:transform-none motion-reduce:transition-none sm:h-auto sm:px-2 sm:py-2 sm:pl-4"
              >
                <span className="hidden sm:inline">Analyse business</span>
                <span className="grid h-[30px] w-[30px] place-items-center rounded-[9px] bg-white/15">
                  <ArrowUp aria-hidden="true" className="h-[17px] w-[17px]" strokeWidth={2} />
                </span>
              </button>
            </div>

            {error && (
              <p
                id="tijarat-business-description-error"
                role="alert"
                aria-live="polite"
                className="border-t border-red-100 bg-red-50/80 px-[23px] py-2.5 text-xs text-red-700"
              >
                {error}
              </p>
            )}
          </>
        )}
      </form>

      {!isAnalysing && (
        <div className="mt-2.5 flex flex-wrap items-center justify-center gap-2 text-[11px] text-[#7a8594]">
          <span className="font-bold text-[#2a4636]">Free</span>
          <i aria-hidden="true" className="h-[3px] w-[3px] rounded-full bg-[#aab3bd]" />
          <span>No signup</span>
          <i aria-hidden="true" className="h-[3px] w-[3px] rounded-full bg-[#aab3bd]" />
          <span>Minimum {MIN_ANALYSIS_LENGTH} characters</span>
          <i aria-hidden="true" className="h-[3px] w-[3px] rounded-full bg-[#aab3bd]" />
          <span
            id="tijarat-business-description-count"
            className={isOverLimit ? "font-semibold text-red-600" : ""}
          >
            {characterCount}/{MAX_ANALYSIS_LENGTH}
          </span>
        </div>
      )}
    </div>
  );
}
