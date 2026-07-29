import { motion } from "framer-motion";
import {
  Building2,
  Briefcase,
  CheckCircle2,
  ShoppingBag,
  Stethoscope,
  UtensilsCrossed,
  type LucideIcon,
} from "lucide-react";

import ecommerceImage from "@/assets/industry-ecommerce.jpg";
import healthcareImage from "@/assets/industry-healthcare.jpg";
import professionalImage from "@/assets/industry-professional.jpg";
import realEstateImage from "@/assets/industry-realestate.jpg";
import restaurantsImage from "@/assets/industry-restaurants.jpg";

interface Industry {
  icon: LucideIcon;
  name: string;
  description: string;
  examples: string[];
  image: string;
  alt: string;
}

const industries: Industry[] = [
  {
    icon: UtensilsCrossed,
    name: "Restaurants",
    description: "Selected reservation, order, and customer communication workflows.",
    examples: ["Reservation requests", "Order notifications"],
    image: restaurantsImage,
    alt: "Restaurant dining room",
  },
  {
    icon: Building2,
    name: "Real Estate",
    description: "Structured lead capture, qualification, and follow-up workflows.",
    examples: ["Property inquiries", "Follow-up routing"],
    image: realEstateImage,
    alt: "Modern residential property",
  },
  {
    icon: Stethoscope,
    name: "Healthcare & Clinics",
    description: "Administrative appointment and patient communication support.",
    examples: ["Appointment requests", "Approved reminders"],
    image: healthcareImage,
    alt: "Clinic reception area",
  },
  {
    icon: ShoppingBag,
    name: "E-commerce",
    description: "Customer support, order status, and sales operations workflows.",
    examples: ["Order updates", "Support triage"],
    image: ecommerceImage,
    alt: "Customer browsing an online store on a phone",
  },
  {
    icon: Briefcase,
    name: "Professional Services",
    description: "Client intake, internal tasks, and communication workflows.",
    examples: ["Client intake", "Task routing"],
    image: professionalImage,
    alt: "Professional team collaborating at a table",
  },
];

export default function Industries() {
  return (
    <section id="industries" className="relative bg-surface py-16 lg:py-20">
      <div className="relative mx-auto max-w-7xl px-5 sm:px-8">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true, margin: "-80px" }}
          transition={{ duration: 0.5 }}
          className="mx-auto max-w-2xl text-center"
        >
          <span className="inline-block rounded-full bg-green-light px-4 py-1.5 text-xs font-semibold tracking-wide text-navy">
            Industries
          </span>
          <h2 className="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">
            Adaptable Automation For <span className="text-green">Different Operations</span>
          </h2>
          <p className="mt-3 text-sm leading-relaxed text-slate sm:text-base">
            Each implementation is tailored after the business process, systems, and constraints are
            reviewed.
          </p>
        </motion.div>

        <div className="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-5">
          {industries.map((industry, index) => {
            const Icon = industry.icon;
            const tabletSpan = index < 3 ? "md:col-span-2" : "md:col-span-3 lg:col-span-1";

            return (
              <motion.article
                key={industry.name}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true, margin: "-60px" }}
                transition={{ duration: 0.5, delay: index * 0.05 }}
                className={`group relative flex min-h-[340px] flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-soft transition-all duration-300 hover:-translate-y-1 hover:border-green/40 hover:shadow-lift motion-reduce:transform-none motion-reduce:transition-none ${tabletSpan}`}
              >
                <div className="relative h-[120px] w-full overflow-hidden">
                  <img
                    src={industry.image}
                    alt={industry.alt}
                    width={1024}
                    height={768}
                    loading="lazy"
                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03] motion-reduce:transform-none motion-reduce:transition-none"
                  />
                  <div
                    aria-hidden="true"
                    className="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-white via-white/70 to-transparent"
                  />
                </div>

                <div className="relative -mt-6 flex flex-1 flex-col px-5 pb-5">
                  <span className="mb-2.5 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-green-light ring-[3px] ring-white">
                    <Icon className="h-4 w-4 text-green" strokeWidth={1.9} aria-hidden="true" />
                  </span>
                  <h3 className="text-base font-semibold text-navy">{industry.name}</h3>
                  <p className="mt-1 text-sm leading-snug text-slate">{industry.description}</p>
                  <ul className="mt-3 space-y-1.5 border-t border-border/60 pt-3">
                    {industry.examples.map((example) => (
                      <li key={example} className="flex items-start gap-2 text-sm text-navy/85">
                        <CheckCircle2
                          className="mt-0.5 h-3.5 w-3.5 shrink-0 text-green"
                          strokeWidth={2.5}
                          aria-hidden="true"
                        />
                        <span className="leading-snug">{example}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              </motion.article>
            );
          })}
        </div>
      </div>
    </section>
  );
}
