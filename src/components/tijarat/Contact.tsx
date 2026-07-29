import { motion } from "framer-motion";
import { Mail, MapPin, Linkedin, Twitter, Instagram } from "lucide-react";
import { useState } from "react";
import { toast } from "sonner";

const socialIcons = [
  { label: "LinkedIn", icon: Linkedin },
  { label: "Twitter", icon: Twitter },
  { label: "Instagram", icon: Instagram },
];

const submissionUnavailableMessage =
  "Online submissions are being configured. Please contact us directly by email.";

type ContactField = "name" | "business" | "email" | "phone" | "message";
type ContactFormValues = Record<ContactField, string>;
type ContactFormErrors = Partial<Record<ContactField, string>>;

function validateContactForm(values: ContactFormValues): ContactFormErrors {
  const errors: ContactFormErrors = {};

  if (values.name.trim().length < 2) errors.name = "Please enter your name.";
  if (values.business.length > 100)
    errors.business = "Business name must be 100 characters or less.";
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())) {
    errors.email = "Please enter a valid email address.";
  }
  if (values.phone && !/^[+()\d\s.-]{7,25}$/.test(values.phone.trim())) {
    errors.phone = "Please enter a valid phone number.";
  }
  if (values.message.trim().length < 10) {
    errors.message = "Please add at least 10 characters so we can understand your request.";
  }

  return errors;
}

async function submitContactForm(_values: ContactFormValues) {
  // TODO: Send the validated values to the real contact endpoint once it is available.
  return { submitted: false, message: submissionUnavailableMessage } as const;
}

export default function Contact() {
  const [errors, setErrors] = useState<ContactFormErrors>({});

  const onSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const form = e.currentTarget;
    const formData = new FormData(form);
    const values: ContactFormValues = {
      name: String(formData.get("name") ?? ""),
      business: String(formData.get("business") ?? ""),
      email: String(formData.get("email") ?? ""),
      phone: String(formData.get("phone") ?? ""),
      message: String(formData.get("message") ?? ""),
    };
    const nextErrors = validateContactForm(values);

    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) {
      const firstInvalidField = Object.keys(nextErrors)[0] as ContactField;
      const firstInvalidElement = form.elements.namedItem(firstInvalidField);
      if (firstInvalidElement instanceof HTMLElement) firstInvalidElement.focus();
      return;
    }

    const result = await submitContactForm(values);
    toast.info(result.message);
  };

  return (
    <section id="contact" className="bg-surface py-24">
      <div className="mx-auto grid max-w-7xl gap-12 px-5 sm:px-8 md:grid-cols-2">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
        >
          <span className="inline-block rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
            Contact
          </span>
          <h2 className="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl md:text-5xl">
            Ready To <span className="text-green">Automate Your Business?</span>
          </h2>
          <p className="mt-4 text-slate leading-relaxed">
            Book a free consultation. We'll audit your current workflows and map a clear automation
            plan tailored to your business.
          </p>

          <div className="mt-8 space-y-4 text-sm">
            <div className="flex items-center gap-3 text-navy">
              <span className="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-green-light">
                <Mail className="h-4 w-4 text-green" />
              </span>
              <a href="mailto:hello@tijarat.ai" className="transition-colors hover:text-green">
                hello@tijarat.ai
              </a>
            </div>
            <div className="flex items-center gap-3 text-navy">
              <span className="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-green-light">
                <MapPin className="h-4 w-4 text-green" />
              </span>
              Global · Remote-first
            </div>
          </div>

          <div className="mt-6 flex items-center gap-3">
            {socialIcons.map(({ label, icon: Icon }) => (
              <span
                key={label}
                role="img"
                aria-label={`${label} profile coming soon`}
                title={`${label} profile coming soon`}
                className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-border bg-white text-navy transition-all hover:border-green hover:text-green"
              >
                <Icon className="h-4 w-4" />
              </span>
            ))}
          </div>
        </motion.div>

        <motion.form
          onSubmit={onSubmit}
          noValidate
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
          className="rounded-2xl border border-border bg-white p-6 shadow-soft sm:p-8"
        >
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Name" name="name" required error={errors.name} />
            <Field label="Business Name" name="business" error={errors.business} maxLength={100} />
            <Field label="Email" name="email" type="email" required error={errors.email} />
            <Field label="Phone" name="phone" type="tel" error={errors.phone} />
          </div>
          <div className="mt-4">
            <label htmlFor="contact-message" className="block text-sm font-medium text-navy">
              Message
            </label>
            <textarea
              id="contact-message"
              name="message"
              rows={5}
              required
              minLength={10}
              maxLength={2000}
              aria-invalid={Boolean(errors.message)}
              aria-describedby={errors.message ? "contact-message-error" : undefined}
              className="mt-1.5 w-full rounded-xl border border-border bg-white px-4 py-3 text-sm text-navy outline-none transition-all focus:border-green focus:ring-2 focus:ring-green/20"
              placeholder="Tell us about your business and what you'd like to automate…"
            />
            {errors.message && (
              <p id="contact-message-error" className="mt-1.5 text-xs text-red-600">
                {errors.message}
              </p>
            )}
          </div>
          <button
            type="submit"
            className="mt-6 inline-flex w-full items-center justify-center rounded-full bg-green px-5 py-3 text-sm font-semibold text-white shadow-soft transition-all duration-200 hover:shadow-lift active:scale-[0.98] disabled:opacity-70"
          >
            Book Consultation
          </button>
        </motion.form>
      </div>
    </section>
  );
}

function Field({
  label,
  name,
  type = "text",
  required = false,
  error,
  maxLength,
}: {
  label: string;
  name: ContactField;
  type?: string;
  required?: boolean;
  error?: string;
  maxLength?: number;
}) {
  const inputId = `contact-${name}`;
  const errorId = `${inputId}-error`;

  return (
    <div>
      <label htmlFor={inputId} className="block text-sm font-medium text-navy">
        {label}
      </label>
      <input
        id={inputId}
        name={name}
        type={type}
        required={required}
        maxLength={maxLength}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? errorId : undefined}
        className="mt-1.5 w-full rounded-xl border border-border bg-white px-4 py-3 text-sm text-navy outline-none transition-all focus:border-green focus:ring-2 focus:ring-green/20"
      />
      {error && (
        <p id={errorId} className="mt-1.5 text-xs text-red-600">
          {error}
        </p>
      )}
    </div>
  );
}
