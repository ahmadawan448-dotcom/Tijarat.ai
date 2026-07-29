import { Instagram, Linkedin, Twitter } from "lucide-react";

const socialIcons = [
  { label: "LinkedIn", icon: Linkedin },
  { label: "Twitter", icon: Twitter },
  { label: "Instagram", icon: Instagram },
];

const columns = [
  {
    title: "Solutions",
    links: [
      { label: "Services", href: "/#services" },
      { label: "Industries", href: "/#industries" },
      { label: "Pricing approach", href: "/#pricing" },
    ],
  },
  {
    title: "Company",
    links: [
      { label: "About", href: "/#about" },
      { label: "Contact", href: "/#contact" },
      { label: "Privacy policy", href: "/privacy-policy" },
      { label: "Terms of service", href: "/terms-of-service" },
    ],
  },
];

export default function Footer() {
  return (
    <footer className="bg-navy text-white/80">
      <div className="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-4">
        <div className="md:col-span-2">
          <div className="flex items-center gap-2 text-xl font-semibold text-white">
            Tijarat <span className="text-green">AI</span>
          </div>
          <p className="mt-3 max-w-sm text-sm leading-relaxed text-white/60">
            Tailored automation systems for business conversations, leads, and operational
            workflows.
          </p>
          <div className="mt-5 flex gap-3">
            {socialIcons.map(({ label, icon: Icon }) => (
              <span
                key={label}
                role="img"
                aria-label={`${label} profile coming soon`}
                title={`${label} profile coming soon`}
                className="inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/10 text-white/70"
              >
                <Icon className="h-4 w-4" aria-hidden="true" />
              </span>
            ))}
          </div>
        </div>
        {columns.map((column) => (
          <div key={column.title}>
            <div className="text-sm font-semibold text-white">{column.title}</div>
            <ul className="mt-4 space-y-2 text-sm">
              {column.links.map((link) => (
                <li key={link.href}>
                  <a href={link.href} className="text-white/60 transition-colors hover:text-white">
                    {link.label}
                  </a>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
      <div className="border-t border-white/10">
        <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-5 py-6 text-xs text-white/50 sm:flex-row sm:px-8">
          <div>© {new Date().getFullYear()} Tijarat AI. All rights reserved.</div>
          <div>Business automation shaped around real workflows.</div>
        </div>
      </div>
    </footer>
  );
}
