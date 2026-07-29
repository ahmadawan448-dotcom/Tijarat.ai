export const DEFAULT_CHAT_QUESTIONS = [
  "Tijarat AI kya karta hai?",
  "WhatsApp automation kya hai?",
  "Real estate solution kaise kaam karta hai?",
  "CRM mein leads kaise manage hoti hain?",
  "Pricing aur setup time kya hai?",
  "Free consultation book karni hai",
] as const;

export const ANALYSIS_FOLLOW_UP_QUESTIONS = [
  "Is automation ko kaise implement karein?",
  "Mere business ke liye best service konsi hai?",
  "Setup ka next step kya hai?",
  "Free consultation book karni hai",
] as const;

interface QuickQuestionsProps {
  disabled?: boolean;
  questions?: readonly string[];
  title?: string;
  onSelect: (question: string) => void;
}

export default function QuickQuestions({
  disabled = false,
  questions = DEFAULT_CHAT_QUESTIONS,
  title = "Aap kya jaanna chahenge?",
  onSelect,
}: QuickQuestionsProps) {
  return (
    <div aria-labelledby="chatbot-quick-questions-title" className="mt-3">
      <p id="chatbot-quick-questions-title" className="mb-2 text-xs font-semibold text-slate">
        {title}
      </p>
      <ul className="flex flex-wrap gap-2">
        {questions.map((question) => {
          const isConsultation = question === "Free consultation book karni hai";

          return (
            <li key={question}>
              <button
                type="button"
                disabled={disabled}
                onClick={() => onSelect(question)}
                className={`rounded-full border px-3 py-2 text-left text-xs font-medium leading-snug transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none ${
                  isConsultation
                    ? "border-green bg-green-light text-navy hover:bg-green hover:text-white"
                    : "border-border bg-white text-navy hover:border-green hover:bg-green-light"
                }`}
              >
                {question}
              </button>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
