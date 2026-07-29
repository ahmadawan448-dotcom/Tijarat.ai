import { motion, useReducedMotion } from "framer-motion";
import { MessageCircle } from "lucide-react";

interface FloatingAssistantButtonProps {
  onActivate: () => void;
}

export default function FloatingAssistantButton({ onActivate }: FloatingAssistantButtonProps) {
  const shouldReduceMotion = useReducedMotion();

  return (
    <motion.button
      type="button"
      aria-label="Go to the Tijarat AI business analyser"
      onClick={onActivate}
      initial={shouldReduceMotion ? false : { opacity: 0, scale: 0.88 }}
      animate={{ opacity: 1, scale: 1 }}
      transition={{ duration: shouldReduceMotion ? 0 : 0.2 }}
      className="tijarat-floating-assistant fixed right-4 z-40 inline-flex h-11 w-11 items-center justify-center rounded-full bg-[#15803d] text-white shadow-[0_12px_28px_rgba(21,128,61,0.3)] transition-[transform,box-shadow,background-color] hover:-translate-y-0.5 hover:bg-[#166534] hover:shadow-[0_15px_32px_rgba(21,128,61,0.38)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-4 motion-reduce:transform-none motion-reduce:transition-none sm:right-5 sm:h-12 sm:w-12"
    >
      <MessageCircle aria-hidden="true" className="h-5 w-5" />
    </motion.button>
  );
}
