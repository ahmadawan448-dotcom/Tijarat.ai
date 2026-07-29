import { motion, useScroll, useTransform } from "framer-motion";
import { useRef } from "react";
import { MessageSquare, Bot, UserCheck, Database, TrendingUp } from "lucide-react";

const steps = [
  {
    icon: MessageSquare,
    title: "Customer Contacts Your Business",
    desc: "WhatsApp, website, social media, calls.",
  },
  { icon: Bot, title: "AI Understands & Responds", desc: "Instant intelligent communication." },
  {
    icon: UserCheck,
    title: "AI Qualifies Leads",
    desc: "Collect customer requirements automatically.",
  },
  { icon: Database, title: "Information Goes Into CRM", desc: "Organized customer management." },
  { icon: TrendingUp, title: "Automated Follow-up & Growth", desc: "Convert more customers." },
];

export default function HowItWorks() {
  const ref = useRef<HTMLDivElement>(null);
  const { scrollYProgress } = useScroll({ target: ref, offset: ["start 80%", "end 20%"] });
  const scaleX = useTransform(scrollYProgress, [0, 1], [0, 1]);
  const scaleY = useTransform(scrollYProgress, [0, 1], [0, 1]);

  return (
    <section id="how" className="bg-white py-24">
      <div ref={ref} className="mx-auto max-w-7xl px-5 sm:px-8">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
          className="mx-auto max-w-2xl text-center"
        >
          <span className="inline-block rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
            How it works
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl md:text-5xl">
            From Customer Message To <span className="text-green">Business Growth</span>
          </h2>
        </motion.div>

        {/* Desktop horizontal stepper */}
        <div className="relative mt-16 hidden lg:block">
          <div className="absolute left-0 right-0 top-8 h-0.5 bg-border" />
          <motion.div
            style={{ scaleX, transformOrigin: "left" }}
            className="absolute left-0 right-0 top-8 h-0.5 bg-green"
          />
          <div className="relative grid grid-cols-5 gap-4">
            {steps.map((s, i) => (
              <motion.div
                key={s.title}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true }}
                transition={{ duration: 0.5, delay: i * 0.08 }}
                className="text-center"
              >
                <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-border bg-white shadow-soft">
                  <s.icon className="h-6 w-6 text-green" />
                </div>
                <h3 className="mt-5 text-sm font-semibold text-navy">{s.title}</h3>
                <p className="mt-2 text-xs leading-relaxed text-slate">{s.desc}</p>
              </motion.div>
            ))}
          </div>
        </div>

        {/* Mobile vertical timeline */}
        <div className="relative mt-12 lg:hidden">
          <div className="absolute left-6 top-0 bottom-0 w-0.5 bg-border" />
          <motion.div
            style={{ scaleY, transformOrigin: "top" }}
            className="absolute left-6 top-0 bottom-0 w-0.5 bg-green"
          />
          <ul className="space-y-8">
            {steps.map((s, i) => (
              <motion.li
                key={s.title}
                initial={{ opacity: 0, x: -20 }}
                whileInView={{ opacity: 1, x: 0 }}
                viewport={{ once: true }}
                transition={{ duration: 0.5, delay: i * 0.06 }}
                className="relative pl-16"
              >
                <span className="absolute left-0 top-0 flex h-12 w-12 items-center justify-center rounded-full border border-border bg-white shadow-soft">
                  <s.icon className="h-5 w-5 text-green" />
                </span>
                <h3 className="text-base font-semibold text-navy">{s.title}</h3>
                <p className="mt-1 text-sm text-slate">{s.desc}</p>
              </motion.li>
            ))}
          </ul>
        </div>
      </div>
    </section>
  );
}
