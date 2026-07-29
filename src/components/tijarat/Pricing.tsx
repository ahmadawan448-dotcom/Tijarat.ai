import { motion } from "framer-motion";
import { Check } from "lucide-react";

const scopes = [
  {
    name: "Focused Workflow",
    description: "A defined automation opportunity with a clear handover point.",
    examples: ["Process discovery", "One selected workflow", "Testing and team handover"],
  },
  {
    name: "Connected Operations",
    description: "Multiple agreed steps connected across selected business tools.",
    examples: ["Workflow mapping", "Selected integrations", "Monitoring and iteration plan"],
  },
  {
    name: "Tailored System",
    description: "A broader implementation shaped around approved operational requirements.",
    examples: ["Phased solution design", "Custom integration scope", "Support plan by agreement"],
  },
];

export default function Pricing() {
  return (
    <section id="pricing" className="bg-surface py-24">
      <div className="mx-auto max-w-7xl px-5 sm:px-8">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
          className="mx-auto max-w-2xl text-center"
        >
          <span className="inline-block rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
            Pricing approach
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl md:text-5xl">
            Scope First. <span className="text-green">Quote Second.</span>
          </h2>
          <p className="mt-4 leading-relaxed text-slate">
            Pricing depends on workflow complexity, integrations, implementation effort, and support
            needs. A consultation is used to confirm scope before any commercial proposal.
          </p>
        </motion.div>

        <div className="mt-14 grid gap-6 md:grid-cols-3">
          {scopes.map((scope, index) => (
            <motion.article
              key={scope.name}
              initial={{ opacity: 0, y: 24 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ duration: 0.5, delay: index * 0.08 }}
              className="flex rounded-2xl border border-border bg-white p-7 shadow-soft"
            >
              <div className="flex w-full flex-col">
                <h3 className="text-xl font-semibold text-navy">{scope.name}</h3>
                <p className="mt-2 text-sm leading-relaxed text-slate">{scope.description}</p>
                <ul className="mt-6 flex-1 space-y-3">
                  {scope.examples.map((example) => (
                    <li key={example} className="flex items-start gap-2 text-sm text-navy">
                      <span className="mt-0.5 inline-flex h-5 w-5 flex-none items-center justify-center rounded-full bg-green-light">
                        <Check className="h-3 w-3 text-green" aria-hidden="true" />
                      </span>
                      {example}
                    </li>
                  ))}
                </ul>
                <a
                  href="#contact"
                  className="mt-8 inline-flex w-full items-center justify-center rounded-full bg-[#15803d] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#166534] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2"
                >
                  Discuss your scope
                </a>
              </div>
            </motion.article>
          ))}
        </div>
      </div>
    </section>
  );
}
