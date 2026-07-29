import { motion, AnimatePresence } from "framer-motion";
import { useState, type ReactElement } from "react";
import {
  MessageSquare,
  Instagram,
  LayoutDashboard,
  Workflow,
  Check,
  CheckCheck,
  Heart,
  Send,
  ArrowRight,
  Users,
  Briefcase,
  Bell,
  ShoppingBag,
  UserCheck,
  ClipboardList,
  Database,
  BarChart3,
} from "lucide-react";

type TabKey = "whatsapp" | "social" | "crm" | "workflow";

const tabs: { key: TabKey; label: string; icon: typeof MessageSquare }[] = [
  { key: "whatsapp", label: "WhatsApp AI", icon: MessageSquare },
  { key: "social", label: "Social Media AI", icon: Instagram },
  { key: "crm", label: "CRM Workflow Preview", icon: LayoutDashboard },
  { key: "workflow", label: "Workflow Automation", icon: Workflow },
];

const copy: Record<TabKey, { title: string; description: string; features: string[] }> = {
  whatsapp: {
    title: "Every WhatsApp Conversation, Managed Automatically",
    description:
      "Tijarat AI replies instantly, understands customer requirements, captures leads and starts the right follow-up automatically.",
    features: [
      "Instant AI responses",
      "Voice-note understanding",
      "Lead qualification",
      "Appointment and site-visit booking",
      "Automated follow-ups",
      "CRM lead capture",
      "Team notifications",
      "Urdu, Roman Urdu and English support",
    ],
  },
  social: {
    title: "Turn Social Media Messages into Qualified Leads",
    description:
      "Automate Instagram and Facebook DMs, comments, story replies and campaign inquiries without losing potential customers.",
    features: [
      "Instagram DM automation",
      "Facebook Messenger automation",
      "Comment-to-DM workflows",
      "Story-reply handling",
      "Instant price and service responses",
      "Lead capture and tagging",
      "Campaign-source tracking",
      "Automated re-engagement",
    ],
  },
  crm: {
    title: "Selected Operations in One Workspace",
    description:
      "A tailored workspace can organize approved lead, task, order, and follow-up information from connected systems.",
    features: [
      "Centralized lead management",
      "Customer records",
      "Sales pipeline",
      "Deal and order tracking",
      "Team task management",
      "Follow-up reminders",
      "Lead-source tracking",
      "Selected reports and analytics",
    ],
  },
  workflow: {
    title: "Routine Business Work, Completed Automatically",
    description:
      "Connect customer inquiries with internal actions, task assignments, notifications and reports.",
    features: [
      "Automatic lead routing",
      "Task assignment",
      "Follow-up workflows",
      "Appointment reminders",
      "Order-status updates",
      "Team notifications",
      "Daily management reports",
      "Google Sheets and software integrations",
    ],
  },
};

function WhatsAppVisual() {
  const msgs: { from: "them" | "me"; text: string }[] = [
    { from: "them", text: "DHA Phase 6 mein 10 marla house available hai?" },
    {
      from: "me",
      text: "Yes. Aap apna budget aur preferred block share kar dein.",
    },
    { from: "them", text: "5 crore tak." },
    {
      from: "me",
      text: "Relevant options shortlist kar di gayi hain. Sales consultant ko bhi notify kar diya gaya hai.",
    },
  ];
  return (
    <div className="overflow-hidden rounded-2xl border border-border bg-white shadow-soft">
      <div className="flex items-center gap-3 border-b border-border bg-[#075E54] px-4 py-3 text-white">
        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-bold">
          T
        </div>
        <div className="min-w-0">
          <div className="truncate text-sm font-semibold">Tijarat AI</div>
          <div className="text-[11px] text-white/80">online</div>
        </div>
      </div>
      <div
        className="space-y-2 px-4 py-5"
        style={{
          backgroundImage: "radial-gradient(#e5e7eb 1px, transparent 1px)",
          backgroundSize: "16px 16px",
          backgroundColor: "#ECE5DD",
        }}
      >
        {msgs.map((m, i) => (
          <div key={i} className={`flex ${m.from === "me" ? "justify-end" : "justify-start"}`}>
            <div
              className={`max-w-[85%] rounded-2xl px-3 py-2 text-sm shadow-sm ${
                m.from === "me"
                  ? "rounded-br-sm bg-[#DCF8C6] text-navy"
                  : "rounded-bl-sm bg-white text-navy"
              }`}
            >
              {m.text}
              <div className="mt-1 flex items-center justify-end gap-1 text-[10px] text-slate">
                <span>10:24</span>
                {m.from === "me" && <CheckCheck className="h-3 w-3 text-[#34B7F1]" />}
              </div>
            </div>
          </div>
        ))}
      </div>
      <div className="flex flex-wrap items-center gap-2 border-t border-border bg-white px-4 py-3 text-[11px] font-medium text-slate">
        <span className="inline-flex items-center gap-1 rounded-full bg-green-light px-2 py-0.5 text-navy">
          <Check className="h-3 w-3 text-green" /> Lead captured
        </span>
        <span className="inline-flex items-center gap-1 rounded-full bg-green-light px-2 py-0.5 text-navy">
          <Check className="h-3 w-3 text-green" /> CRM updated
        </span>
        <span className="inline-flex items-center gap-1 rounded-full bg-green-light px-2 py-0.5 text-navy">
          <Check className="h-3 w-3 text-green" /> Team notified
        </span>
      </div>
    </div>
  );
}

function SocialVisual() {
  const msgs: { from: "them" | "me"; text: string }[] = [
    { from: "them", text: "Price?" },
    {
      from: "me",
      text: "I can share the approved property information. Would you like the payment plan or location details?",
    },
    { from: "them", text: "Payment plan." },
    {
      from: "me",
      text: "Sent. Your inquiry has also been assigned to our sales team.",
    },
  ];
  return (
    <div className="overflow-hidden rounded-2xl border border-border bg-white shadow-soft">
      <div className="flex items-center gap-3 border-b border-border px-4 py-3">
        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-tr from-[#feda75] via-[#d62976] to-[#4f5bd5] text-sm font-bold text-white">
          T
        </div>
        <div className="min-w-0 flex-1">
          <div className="truncate text-sm font-semibold text-navy">tijarat.ai</div>
          <div className="text-[11px] text-slate">Active now</div>
        </div>
        <Instagram className="h-4 w-4 text-slate" />
      </div>
      <div className="space-y-2 bg-white px-4 py-5">
        {msgs.map((m, i) => (
          <div key={i} className={`flex ${m.from === "me" ? "justify-end" : "justify-start"}`}>
            <div
              className={`max-w-[85%] rounded-3xl px-3.5 py-2 text-sm ${
                m.from === "me" ? "bg-navy text-white" : "bg-surface text-navy"
              }`}
            >
              {m.text}
            </div>
          </div>
        ))}
        <div className="flex items-center gap-3 pt-2 text-slate">
          <Heart className="h-4 w-4" />
          <Send className="h-4 w-4" />
        </div>
      </div>
      <div className="flex flex-wrap items-center gap-2 border-t border-border bg-surface px-4 py-3 text-[11px] font-medium">
        <span className="rounded-full bg-green-light px-2 py-0.5 text-navy">Qualified Lead</span>
        <span className="rounded-full border border-border bg-white px-2 py-0.5 text-slate">
          Source: Instagram
        </span>
        <span className="rounded-full border border-border bg-white px-2 py-0.5 text-slate">
          Assigned to Sales
        </span>
      </div>
    </div>
  );
}

function CRMVisual() {
  const areas = [
    { label: "Lead inbox", detail: "Example queue", icon: Users },
    { label: "Opportunities", detail: "Example stages", icon: Briefcase },
    { label: "Follow-ups", detail: "Example reminders", icon: Bell },
    { label: "Orders", detail: "Example statuses", icon: ShoppingBag },
  ];
  const sources = ["WhatsApp", "Instagram", "Facebook", "Website"];
  const activity = ["New inquiry received", "Follow-up task created", "Workflow stage updated"];
  return (
    <div className="overflow-hidden rounded-2xl border border-border bg-white shadow-soft">
      <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3">
        <div className="flex items-center gap-2 text-sm font-semibold text-navy">
          <LayoutDashboard className="h-4 w-4 text-green" />
          Workflow workspace
        </div>
        <span className="rounded-full bg-green-light px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-navy">
          Illustrative Dashboard Preview
        </span>
      </div>
      <div className="grid grid-cols-2 gap-3 p-4">
        {areas.map((area) => {
          const Icon = area.icon;
          return (
            <div key={area.label} className="rounded-xl border border-border bg-surface p-3">
              <div className="flex items-center gap-2 text-slate">
                <Icon className="h-4 w-4" />
                <span className="text-xs font-semibold text-navy">{area.label}</span>
              </div>
              <div className="mt-2 text-[11px] text-slate">{area.detail}</div>
            </div>
          );
        })}
      </div>
      <div className="grid grid-cols-1 gap-3 px-4 pb-4 md:grid-cols-2">
        <div className="rounded-xl border border-border p-3">
          <div className="mb-2 flex items-center justify-between text-xs font-semibold text-navy">
            <span className="flex items-center gap-1.5">
              <BarChart3 className="h-3.5 w-3.5 text-green" /> Example lead sources
            </span>
          </div>
          <div className="flex flex-wrap gap-2">
            {sources.map((source) => (
              <span
                key={source}
                className="rounded-full bg-surface px-2.5 py-1 text-[11px] text-slate"
              >
                {source}
              </span>
            ))}
          </div>
        </div>
        <div className="rounded-xl border border-border p-3">
          <div className="mb-2 text-xs font-semibold text-navy">Recent Activity</div>
          <ul className="space-y-2">
            {activity.map((item) => (
              <li key={item} className="flex items-start gap-2 text-[11px]">
                <span className="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-green" />
                <span className="flex-1 text-navy">{item}</span>
              </li>
            ))}
          </ul>
          <p className="mt-3 rounded-lg bg-green-light p-2 text-[11px] text-navy">
            Fields and reports depend on the approved implementation scope.
          </p>
        </div>
      </div>
    </div>
  );
}

function WorkflowVisual() {
  const steps = [
    { label: "New Inquiry", icon: MessageSquare },
    { label: "AI Qualification", icon: UserCheck },
    { label: "CRM Entry", icon: Database },
    { label: "Team Assignment", icon: ClipboardList },
    { label: "Follow-Up", icon: Bell },
    { label: "Dashboard Update", icon: BarChart3 },
  ];
  return (
    <div className="overflow-hidden rounded-2xl border border-border bg-white p-5 shadow-soft">
      <div className="mb-4 flex items-center gap-2 text-sm font-semibold text-navy">
        <Workflow className="h-4 w-4 text-green" />
        Automation Flow
      </div>
      <div className="grid grid-cols-1 gap-3">
        {steps.map((s, i) => {
          const Icon = s.icon;
          return (
            <div key={s.label} className="flex flex-col items-stretch">
              <div className="flex items-center gap-3 rounded-xl border border-border bg-surface px-3 py-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-green-light">
                  <Icon className="h-4 w-4 text-green" />
                </span>
                <span className="min-w-0 flex-1 truncate text-sm font-medium text-navy">
                  {s.label}
                </span>
                <span className="text-[10px] font-semibold text-slate">Step {i + 1}</span>
              </div>
              {i < steps.length - 1 && (
                <div className="flex justify-center py-1 text-green">
                  <ArrowRight className="h-4 w-4 rotate-90" />
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}

const visuals: Record<TabKey, () => ReactElement> = {
  whatsapp: WhatsAppVisual,
  social: SocialVisual,
  crm: CRMVisual,
  workflow: WorkflowVisual,
};

export default function ProductShowcase() {
  const [active, setActive] = useState<TabKey>("whatsapp");
  const content = copy[active];
  const Visual = visuals[active];

  return (
    <section id="product" className="relative bg-white py-20 md:py-28">
      <div className="mx-auto max-w-7xl px-5 sm:px-8">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.5, ease: "easeOut" }}
          className="mx-auto max-w-3xl text-center"
        >
          <span className="inline-flex items-center rounded-full bg-green-light px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-navy">
            Product
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight text-navy sm:text-4xl md:text-5xl">
            Everything Your Business Needs to Automate and Grow
          </h2>
          <p className="mx-auto mt-4 max-w-2xl text-base text-slate md:text-lg">
            Customer conversations, leads, workflows and performance — connected in one intelligent
            platform.
          </p>
        </motion.div>

        {/* Tabs */}
        <div role="tablist" aria-label="Product capabilities" className="mt-10 flex justify-center">
          <div className="flex w-full max-w-full gap-2 overflow-x-auto pb-2 md:w-auto md:justify-center md:overflow-visible md:pb-0">
            {tabs.map((t) => {
              const Icon = t.icon;
              const isActive = active === t.key;
              return (
                <button
                  key={t.key}
                  role="tab"
                  aria-selected={isActive}
                  aria-controls={`panel-${t.key}`}
                  id={`tab-${t.key}`}
                  onClick={() => setActive(t.key)}
                  className={`inline-flex shrink-0 items-center gap-2 rounded-full border px-4 py-2.5 text-sm font-semibold transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-green focus-visible:ring-offset-2 ${
                    isActive
                      ? "border-navy bg-navy text-white shadow-soft"
                      : "border-border bg-white text-slate hover:border-navy/30 hover:text-navy"
                  }`}
                >
                  <Icon className="h-4 w-4" />
                  {t.label}
                </button>
              );
            })}
          </div>
        </div>

        {/* Panel */}
        <div className="mt-8 rounded-3xl border border-border bg-white p-6 shadow-soft md:p-10">
          <AnimatePresence mode="wait">
            <motion.div
              key={active}
              role="tabpanel"
              id={`panel-${active}`}
              aria-labelledby={`tab-${active}`}
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -6 }}
              transition={{ duration: 0.3, ease: "easeOut" }}
              className="grid items-center gap-10 md:grid-cols-[45fr_55fr] md:gap-12"
            >
              <div>
                <h3 className="text-2xl font-semibold tracking-tight text-navy md:text-3xl">
                  {content.title}
                </h3>
                <p className="mt-3 text-slate">{content.description}</p>
                <ul className="mt-6 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                  {content.features.map((f) => (
                    <li key={f} className="flex items-start gap-2.5 text-sm font-medium text-navy">
                      <span className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-green-light">
                        <Check className="h-3 w-3 text-green" />
                      </span>
                      {f}
                    </li>
                  ))}
                </ul>
              </div>
              <div className="min-w-0">
                <Visual />
              </div>
            </motion.div>
          </AnimatePresence>
        </div>
      </div>
    </section>
  );
}
