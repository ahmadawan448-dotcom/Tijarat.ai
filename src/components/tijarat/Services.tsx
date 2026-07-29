import { motion } from "framer-motion";
import {
  BarChart3,
  Database,
  Globe2,
  Headphones,
  MessageCircle,
  PhoneCall,
  Workflow,
} from "lucide-react";

const services = [
  {
    icon: Headphones,
    title: "AI Customer Support Agents",
    desc: "Support common customer questions with approved knowledge and clear escalation paths.",
  },
  {
    icon: MessageCircle,
    title: "WhatsApp Automation",
    desc: "Structure customer conversations, inquiries, and lead collection.",
  },
  {
    icon: PhoneCall,
    title: "AI Calling Agents",
    desc: "Support selected call, appointment, and inquiry workflows after requirements review.",
  },
  {
    icon: Database,
    title: "CRM Automation",
    desc: "Organize customer data and route leads through agreed workflow stages.",
  },
  {
    icon: Workflow,
    title: "Workflow Automation",
    desc: "Connect business processes and reduce repetitive operational steps.",
  },
  {
    icon: BarChart3,
    title: "Business Dashboards",
    desc: "Present selected lead, activity, and performance data from connected systems.",
  },
  {
    icon: Globe2,
    title: "Automation Add-on: Website Automation",
    desc: "Add approved forms, lead routing, or assistant workflows to an existing website scope.",
  },
];

export default function Services() {
  return (
    <section id="services" className="bg-white py-24">
      <div className="mx-auto max-w-7xl px-5 sm:px-8">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true, amount: 0.4 }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="mx-auto max-w-2xl text-center"
        >
          <span className="inline-block rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
            Solutions overview
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl md:text-5xl">
            Automation Shaped Around <span className="text-green">Your Operations</span>
          </h2>
          <p className="mt-4 text-slate">
            Capabilities are selected and scoped for the workflows that matter to your team.
          </p>
        </motion.div>

        <div className="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {services.map((service, index) => (
            <motion.article
              key={service.title}
              initial={{ opacity: 0, y: 24 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true, amount: 0.3 }}
              transition={{ duration: 0.5, delay: index * 0.05, ease: "easeOut" }}
              className="group rounded-2xl border border-border bg-white p-6 shadow-soft transition-all duration-200 hover:-translate-y-1 hover:border-green/40 hover:shadow-lift motion-reduce:transform-none motion-reduce:transition-none"
            >
              <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-green-light">
                <service.icon className="h-6 w-6 text-green" aria-hidden="true" />
              </span>
              <h3 className="mt-5 text-lg font-semibold text-navy">{service.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-slate">{service.desc}</p>
            </motion.article>
          ))}
        </div>
      </div>
    </section>
  );
}
