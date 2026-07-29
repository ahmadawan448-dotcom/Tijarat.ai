import { Menu, X } from "lucide-react";
import { useState } from "react";

import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet";

import AnimatedNavPill from "./AnimatedNavPill";

const links = [
  { label: "Home", href: "/#top" },
  { label: "Solutions", href: "/#services" },
  { label: "Pricing", href: "/#pricing" },
  { label: "Industries", href: "/#industries" },
  { label: "Process", href: "/#how" },
  { label: "About", href: "/#about" },
] as const;

export default function Navbar() {
  const [open, setOpen] = useState(false);

  return (
    <header className="tijarat-header-shell relative z-30 border-b border-[#e1e6eb] bg-white">
      <nav
        aria-label="Main navigation"
        className="relative mx-auto flex h-16 w-full max-w-[1440px] items-center gap-4 px-4 sm:px-6 lg:h-[76px] lg:px-8"
      >
        <a
          href="/#top"
          aria-label="Tijarat AI — home"
          className="flex shrink-0 items-center gap-2.5 rounded-md font-semibold text-[#0c1b33] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-4"
        >
          <img
            src="/tijarat-mark.png"
            alt=""
            aria-hidden="true"
            className="h-auto w-8 object-contain lg:w-9"
          />
          <span className="flex items-baseline whitespace-nowrap text-[19px] font-bold tracking-[-0.045em] lg:text-[21px]">
            Tijarat <strong className="ml-1 font-inherit text-[#15803d]">AI</strong>
          </span>
        </a>

        <div className="absolute left-1/2 hidden -translate-x-1/2 lg:block">
          <AnimatedNavPill items={links} />
        </div>

        <div className="ml-auto hidden lg:block">
          <a
            href="/#tijarat-ai-analyser"
            className="inline-flex items-center justify-center rounded-xl bg-[#15803d] px-[18px] py-[11px] text-[13px] font-bold text-white shadow-[0_10px_26px_rgba(21,128,61,0.2)] transition-[transform,background-color,box-shadow] duration-200 hover:-translate-y-0.5 hover:bg-[#166534] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2 active:translate-y-0 motion-reduce:transform-none motion-reduce:transition-none"
          >
            Analyse your business
          </a>
        </div>

        <Sheet open={open} onOpenChange={setOpen}>
          <SheetTrigger asChild>
            <button
              type="button"
              aria-label={open ? "Close menu" : "Open menu"}
              className="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#dce2e7] bg-white text-[#0c1b33] shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2 lg:hidden"
            >
              {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
            </button>
          </SheetTrigger>
          <SheetContent side="right" className="w-[min(19rem,88vw)] border-l-[#e1e6eb] bg-white">
            <div className="mt-10 flex items-center gap-2.5 text-[#0c1b33]">
              <img src="/tijarat-mark.png" alt="" aria-hidden="true" className="h-auto w-8" />
              <span className="text-xl font-bold tracking-[-0.045em]">
                Tijarat <strong className="text-[#15803d]">AI</strong>
              </span>
            </div>
            <nav aria-label="Mobile navigation" className="mt-8 flex flex-col gap-1">
              {links.map((link) => (
                <a
                  key={link.href}
                  href={link.href}
                  onClick={() => setOpen(false)}
                  className="rounded-xl px-3 py-3 text-base font-semibold text-[#0c1b33] transition-colors hover:bg-[#edf9f2] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] motion-reduce:transition-none"
                >
                  {link.label}
                </a>
              ))}
              <a
                href="/#tijarat-ai-analyser"
                onClick={() => setOpen(false)}
                className="mt-5 inline-flex items-center justify-center rounded-xl bg-[#15803d] px-5 py-3 text-sm font-bold text-white shadow-[0_10px_26px_rgba(21,128,61,0.2)] hover:bg-[#166534] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2"
              >
                Analyse your business
              </a>
            </nav>
          </SheetContent>
        </Sheet>
      </nav>
    </header>
  );
}
