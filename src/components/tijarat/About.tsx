import { motion } from "framer-motion";
import { MessagesSquare, Route, ShieldCheck, Users } from "lucide-react";

const principles = [
  {
    icon: MessagesSquare,
    title: "Clear communication",
    detail: "English and Roman Urdu experiences",
  },
  { icon: Route, title: "Practical workflows", detail: "Designed around real operating steps" },
  {
    icon: ShieldCheck,
    title: "Responsible handling",
    detail: "Privacy and validation built into the process",
  },
  { icon: Users, title: "Human handover", detail: "Teams stay in control when judgment is needed" },
];

export default function About() {
  return (
    <section id="about" className="bg-white py-24">
      <div className="mx-auto grid max-w-7xl gap-14 px-5 sm:px-8 md:grid-cols-2 md:items-center">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
        >
          <span className="inline-block rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
            About
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl md:text-5xl">
            Building Practical <span className="text-green">Business Automation</span>
          </h2>
          <p className="mt-5 leading-relaxed text-slate">
            Tijarat AI helps businesses reduce repetitive work with tailored assistants, connected
            workflows, and structured lead management. Each engagement starts with the existing
            process and identifies where automation can support the team.
          </p>
          <p className="mt-4 leading-relaxed text-slate">
            Solutions are scoped around approved requirements, available integrations, and clear
            human handover points.
          </p>
        </motion.div>

        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
          {principles.map((item, index) => (
            <motion.article
              key={item.title}
              initial={{ opacity: 0, y: 20 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ duration: 0.5, delay: index * 0.08 }}
              className="rounded-2xl border border-border bg-white p-6 shadow-soft"
            >
              <span className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-green-light">
                <item.icon className="h-5 w-5 text-green" aria-hidden="true" />
              </span>
              <h3 className="mt-4 text-base font-semibold text-navy">{item.title}</h3>
              <p className="mt-1 text-sm leading-relaxed text-slate">{item.detail}</p>
            </motion.article>
          ))}
        </div>
      </div>
    </section>
  );
}
