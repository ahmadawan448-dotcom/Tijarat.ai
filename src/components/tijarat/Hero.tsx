import { motion, useReducedMotion } from "framer-motion";
import { useEffect, useState } from "react";

import IntegratedAIExperience from "@/components/chatbot/IntegratedAIExperience";

const rotatingWords = ["WhatsApp", "Leads", "Follow-ups"] as const;

export default function Hero() {
  const shouldReduceMotion = useReducedMotion();

  return (
    <section
      id="top"
      className="tijarat-hero relative overflow-hidden pb-14 pt-12 sm:pb-16 sm:pt-16 lg:pt-20"
    >
      <div className="tijarat-hero-grid pointer-events-none absolute inset-0" />
      <div className="tijarat-hero-orb pointer-events-none absolute left-1/2 top-4 -translate-x-1/2" />

      <div className="relative mx-auto w-full max-w-[1040px] px-4 text-center sm:px-6">
        <motion.div
          initial={shouldReduceMotion ? false : { opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: shouldReduceMotion ? 0 : 0.7, ease: "easeOut" }}
          className="mx-auto"
        >
          <motion.span
            initial={shouldReduceMotion ? false : { opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{
              delay: shouldReduceMotion ? 0 : 0.1,
              duration: shouldReduceMotion ? 0 : 0.5,
            }}
            className="inline-flex items-center gap-2.5 rounded-full border border-[#d7f2e2] bg-[#edfbf3]/90 px-[13px] py-2 text-[11px] font-extrabold uppercase tracking-[0.085em] text-[#244533]"
          >
            <span className="h-[7px] w-[7px] rounded-full bg-[#15803d] shadow-[0_0_0_4px_rgba(21,128,61,0.11)]" />
            AI automation for Pakistani businesses
          </motion.span>

          <motion.h1
            initial={shouldReduceMotion ? false : { opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{
              delay: shouldReduceMotion ? 0 : 0.2,
              duration: shouldReduceMotion ? 0 : 0.7,
            }}
            className="tijarat-hero-heading mx-auto mt-[19px] max-w-[900px] text-[clamp(2.625rem,6.1vw,4.875rem)] font-bold leading-[0.98] tracking-[-0.064em] text-[#0c1b33]"
          >
            <span className="tijarat-automate-line">
              <span>Automate</span>
              <RotatingProcessWord />
            </span>
            <span className="tijarat-grow-line">Grow Faster.</span>
          </motion.h1>

          <motion.p
            initial={shouldReduceMotion ? false : { opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{
              delay: shouldReduceMotion ? 0 : 0.35,
              duration: shouldReduceMotion ? 0 : 0.6,
            }}
            className="mx-auto mt-3 max-w-[620px] text-[15px] leading-[1.6] text-[#5d6879] sm:text-[17px]"
          >
            Describe your business and get a practical automation plan in under a minute.
          </motion.p>
        </motion.div>

        <IntegratedAIExperience />

        <div className="tijarat-trust-line mx-auto mt-7 flex items-center justify-center gap-4 text-[11px] text-[#798493]">
          <span>Built for real business workflows</span>
          <i aria-hidden="true" />
          <span>Human handover when needed</span>
          <i aria-hidden="true" />
          <span>Works with your existing tools</span>
        </div>
      </div>
    </section>
  );
}

function RotatingProcessWord() {
  const shouldReduceMotion = useReducedMotion();
  const [wordIndex, setWordIndex] = useState(0);
  const [characterCount, setCharacterCount] = useState(
    shouldReduceMotion ? rotatingWords[0].length : 0,
  );
  const [isDeleting, setIsDeleting] = useState(false);

  useEffect(() => {
    if (shouldReduceMotion) {
      setWordIndex(0);
      setCharacterCount(rotatingWords[0].length);
      setIsDeleting(false);
      return;
    }

    const currentWord = rotatingWords[wordIndex];
    const isComplete = characterCount === currentWord.length;
    const isEmpty = characterCount === 0;
    const delay =
      isComplete && !isDeleting ? 1450 : isEmpty && isDeleting ? 260 : isDeleting ? 55 : 88;

    const timer = window.setTimeout(() => {
      if (isComplete && !isDeleting) {
        setIsDeleting(true);
        return;
      }
      if (isEmpty && isDeleting) {
        setIsDeleting(false);
        setWordIndex((current) => (current + 1) % rotatingWords.length);
        return;
      }
      setCharacterCount((current) => current + (isDeleting ? -1 : 1));
    }, delay);

    return () => window.clearTimeout(timer);
  }, [characterCount, isDeleting, shouldReduceMotion, wordIndex]);

  return (
    <>
      <span className="tijarat-typewriter-slot" aria-hidden="true">
        <span>{rotatingWords[wordIndex].slice(0, characterCount)}</span>
        {!shouldReduceMotion && <span className="tijarat-typewriter-caret" />}
      </span>
      <span className="sr-only">WhatsApp, leads, and follow-ups</span>
    </>
  );
}
