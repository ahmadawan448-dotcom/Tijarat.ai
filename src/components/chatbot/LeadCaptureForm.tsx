import { zodResolver } from "@hookform/resolvers/zod";
import { AlertCircle, CheckCircle2, LoaderCircle, X } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { useForm } from "react-hook-form";
import { z } from "zod";

import type { LeadFieldName, LeadFormValues } from "./chatbot.types";
import {
  getCharacterCount,
  getRequestErrorMessage,
  isRequestAbortError,
  LeadRequestError,
  isValidPhoneNumber,
  MAX_REQUIREMENT_LENGTH,
  submitLeadRequest,
} from "./chatbot.utils";

const businessTypes = [
  "Real Estate",
  "Restaurant / Hospitality",
  "Healthcare / Clinic",
  "E-commerce / Retail",
  "Professional Services",
  "Other",
] as const;

const serviceOptions = [
  "WhatsApp Automation",
  "Lead Management and CRM",
  "AI Customer Support",
  "Sales Follow-up Automation",
  "Real Estate Automation",
  "Workflow Automation",
  "Dashboard and Reporting",
  "AI Security Audit",
  "CCTV Intelligence",
  "Custom AI Solution",
] as const;

const leadSchema = z.object({
  full_name: z
    .string()
    .trim()
    .min(2, "Please enter your full name.")
    .max(100, "Full name must be 100 characters or less."),
  phone: z
    .string()
    .trim()
    .min(1, "Please enter your phone or WhatsApp number.")
    .max(25, "Phone number must be 25 characters or less.")
    .refine(isValidPhoneNumber, "Enter a valid Pakistani or international phone number."),
  email: z
    .string()
    .trim()
    .max(254, "Email must be 254 characters or less.")
    .refine(
      (value) => value.length === 0 || z.string().email().safeParse(value).success,
      "Please enter a valid email address.",
    ),
  business_name: z.string().trim().max(100, "Business name must be 100 characters or less."),
  business_type: z
    .string()
    .trim()
    .min(1, "Please select a business type.")
    .max(80, "Business type is too long."),
  interested_service: z
    .string()
    .trim()
    .min(1, "Please select a service.")
    .max(100, "Service selection is too long."),
  requirement: z
    .string()
    .trim()
    .refine(
      (value) => getCharacterCount(value) <= MAX_REQUIREMENT_LENGTH,
      `Requirement must be ${MAX_REQUIREMENT_LENGTH} characters or less.`,
    ),
  website: z.string().max(200),
});

interface LeadCaptureFormProps {
  onDismiss: () => void;
  recommendedService?: string;
}

export default function LeadCaptureForm({ onDismiss, recommendedService }: LeadCaptureFormProps) {
  const [status, setStatus] = useState<"idle" | "submitting" | "success">("idle");
  const [serverError, setServerError] = useState<string | null>(null);
  const formStartedAtRef = useRef(Date.now());
  const submittingRef = useRef(false);
  const requestControllerRef = useRef<AbortController | null>(null);
  const mountedRef = useRef(true);

  const {
    register,
    handleSubmit,
    setError,
    watch,
    formState: { errors },
  } = useForm<LeadFormValues>({
    resolver: zodResolver(leadSchema),
    defaultValues: {
      full_name: "",
      phone: "",
      email: "",
      business_name: "",
      business_type: "",
      interested_service: serviceOptions.includes(
        recommendedService as (typeof serviceOptions)[number],
      )
        ? (recommendedService ?? "")
        : "",
      requirement: "",
      website: "",
    },
    mode: "onBlur",
  });

  useEffect(() => {
    mountedRef.current = true;
    return () => {
      mountedRef.current = false;
      requestControllerRef.current?.abort();
    };
  }, []);

  const requirementLength = getCharacterCount(watch("requirement") ?? "");
  const isSubmitting = status === "submitting";

  const submitLead = handleSubmit(async (values) => {
    if (submittingRef.current || status === "success") return;

    submittingRef.current = true;
    setStatus("submitting");
    setServerError(null);
    const controller = new AbortController();
    requestControllerRef.current = controller;

    try {
      await submitLeadRequest(
        {
          ...values,
          full_name: values.full_name.trim(),
          phone: values.phone.trim(),
          email: values.email.trim(),
          business_name: values.business_name.trim(),
          business_type: values.business_type.trim(),
          interested_service: values.interested_service.trim(),
          requirement: values.requirement.trim(),
          website: values.website,
          form_started_at: formStartedAtRef.current,
        },
        controller.signal,
      );

      if (mountedRef.current) setStatus("success");
    } catch (error) {
      if (!isRequestAbortError(error) && mountedRef.current) {
        setStatus("idle");

        if (error instanceof LeadRequestError) {
          const fieldErrors = Object.entries(error.fieldErrors) as [LeadFieldName, string][];
          fieldErrors.forEach(([fieldName, message], index) => {
            setError(fieldName, { type: "server", message }, { shouldFocus: index === 0 });
          });
        }

        setServerError(
          getRequestErrorMessage(
            error,
            "We couldn't save your request right now. Please try again.",
          ),
        );
      }
    } finally {
      if (requestControllerRef.current === controller) requestControllerRef.current = null;
      submittingRef.current = false;
    }
  });

  if (status === "success") {
    return (
      <section
        aria-live="polite"
        aria-label="Consultation request received"
        className="rounded-2xl border border-green/30 bg-green-light p-4 text-navy"
      >
        <div className="flex items-start gap-3">
          <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-green" aria-hidden="true" />
          <div>
            <h3 className="text-sm font-semibold">Request received</h3>
            <p className="mt-1 text-sm leading-relaxed">
              Shukriya! Aapki request receive ho gayi hai. Tijarat AI team aapse contact karegi.
            </p>
          </div>
        </div>
      </section>
    );
  }

  return (
    <section
      aria-labelledby="chatbot-lead-form-title"
      className="relative rounded-2xl border border-green/30 bg-white p-4 shadow-sm"
    >
      <div className="flex items-start justify-between gap-3">
        <div>
          <h3 id="chatbot-lead-form-title" className="text-sm font-semibold text-navy">
            Book a free consultation
          </h3>
          <p className="mt-1 text-xs leading-relaxed text-slate">
            Share a few details and our team can discuss the right solution with you.
          </p>
        </div>
        <button
          type="button"
          onClick={onDismiss}
          aria-label="Dismiss consultation form"
          className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-slate transition-colors hover:bg-surface hover:text-navy focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green motion-reduce:transition-none"
        >
          <X className="h-4 w-4" />
        </button>
      </div>

      {serverError && (
        <div
          role="alert"
          className="mt-3 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-3 text-xs leading-relaxed text-red-700"
        >
          <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
          <span>{serverError}</span>
        </div>
      )}

      <form onSubmit={submitLead} noValidate className="mt-4">
        <fieldset disabled={isSubmitting} className="space-y-3 disabled:opacity-70">
          <div
            className="absolute left-[-10000px] top-auto h-px w-px overflow-hidden"
            aria-hidden="true"
          >
            <label htmlFor="chatbot-website">Website</label>
            <input
              id="chatbot-website"
              type="text"
              tabIndex={-1}
              autoComplete="off"
              {...register("website")}
            />
          </div>

          <LeadField label="Full name" required error={errors.full_name?.message}>
            <input
              id="chatbot-full-name"
              type="text"
              autoComplete="name"
              maxLength={100}
              aria-invalid={Boolean(errors.full_name)}
              aria-describedby={errors.full_name ? "chatbot-full-name-error" : undefined}
              className={fieldClass(Boolean(errors.full_name))}
              {...register("full_name")}
            />
          </LeadField>

          <LeadField label="Phone / WhatsApp" required error={errors.phone?.message}>
            <input
              id="chatbot-phone"
              type="tel"
              inputMode="tel"
              autoComplete="tel"
              maxLength={25}
              placeholder="e.g. +92 300 1234567"
              aria-invalid={Boolean(errors.phone)}
              aria-describedby={errors.phone ? "chatbot-phone-error" : undefined}
              className={fieldClass(Boolean(errors.phone))}
              {...register("phone")}
            />
          </LeadField>

          <LeadField label="Email (optional)" error={errors.email?.message}>
            <input
              id="chatbot-email"
              type="email"
              inputMode="email"
              autoComplete="email"
              maxLength={254}
              aria-invalid={Boolean(errors.email)}
              aria-describedby={errors.email ? "chatbot-email-error" : undefined}
              className={fieldClass(Boolean(errors.email))}
              {...register("email")}
            />
          </LeadField>

          <LeadField label="Business name (optional)" error={errors.business_name?.message}>
            <input
              id="chatbot-business-name"
              type="text"
              autoComplete="organization"
              maxLength={100}
              aria-invalid={Boolean(errors.business_name)}
              aria-describedby={errors.business_name ? "chatbot-business-name-error" : undefined}
              className={fieldClass(Boolean(errors.business_name))}
              {...register("business_name")}
            />
          </LeadField>

          <LeadField label="Business type" required error={errors.business_type?.message}>
            <select
              id="chatbot-business-type"
              aria-invalid={Boolean(errors.business_type)}
              aria-describedby={errors.business_type ? "chatbot-business-type-error" : undefined}
              className={fieldClass(Boolean(errors.business_type))}
              {...register("business_type")}
            >
              <option value="">Select business type</option>
              {businessTypes.map((businessType) => (
                <option key={businessType} value={businessType}>
                  {businessType}
                </option>
              ))}
            </select>
          </LeadField>

          <LeadField label="Interested service" required error={errors.interested_service?.message}>
            <select
              id="chatbot-interested-service"
              aria-invalid={Boolean(errors.interested_service)}
              aria-describedby={
                errors.interested_service ? "chatbot-interested-service-error" : undefined
              }
              className={fieldClass(Boolean(errors.interested_service))}
              {...register("interested_service")}
            >
              <option value="">Select a service</option>
              {serviceOptions.map((service) => (
                <option key={service} value={service}>
                  {service}
                </option>
              ))}
            </select>
          </LeadField>

          <LeadField label="Short requirement (optional)" error={errors.requirement?.message}>
            <textarea
              id="chatbot-requirement"
              rows={3}
              maxLength={MAX_REQUIREMENT_LENGTH * 2}
              aria-invalid={Boolean(errors.requirement)}
              aria-describedby={
                errors.requirement
                  ? "chatbot-requirement-error chatbot-requirement-count"
                  : "chatbot-requirement-count"
              }
              className={`${fieldClass(Boolean(errors.requirement))} resize-none`}
              {...register("requirement")}
            />
            <span
              id="chatbot-requirement-count"
              className="mt-1 block text-right text-[11px] text-slate"
            >
              {requirementLength}/{MAX_REQUIREMENT_LENGTH}
            </span>
          </LeadField>

          <button
            type="submit"
            disabled={isSubmitting}
            className="inline-flex w-full items-center justify-center gap-2 rounded-full bg-green px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition-all hover:shadow-lift focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none"
          >
            {isSubmitting && (
              <LoaderCircle
                className="h-4 w-4 animate-spin motion-reduce:animate-none"
                aria-hidden="true"
              />
            )}
            {isSubmitting ? "Sending request…" : "Send consultation request"}
          </button>
        </fieldset>
      </form>
    </section>
  );
}

function LeadField({
  label,
  required = false,
  error,
  children,
}: {
  label: string;
  required?: boolean;
  error?: string;
  children: ReactNode;
}) {
  const inputId = getInputId(label);

  return (
    <div>
      <label htmlFor={inputId} className="mb-1.5 block text-xs font-medium text-navy">
        {label}
        {required && <span className="ml-0.5 text-red-600">*</span>}
      </label>
      {children}
      {error && (
        <p id={`${inputId}-error`} role="alert" className="mt-1 text-xs text-red-600">
          {error}
        </p>
      )}
    </div>
  );
}

function getInputId(label: string): string {
  if (label.startsWith("Full name")) return "chatbot-full-name";
  if (label.startsWith("Phone")) return "chatbot-phone";
  if (label.startsWith("Email")) return "chatbot-email";
  if (label.startsWith("Business name")) return "chatbot-business-name";
  if (label.startsWith("Business type")) return "chatbot-business-type";
  if (label.startsWith("Interested service")) return "chatbot-interested-service";
  return "chatbot-requirement";
}

function fieldClass(hasError: boolean): string {
  return `w-full rounded-xl border bg-white px-3 py-2 text-sm text-navy outline-none transition-colors placeholder:text-slate/70 focus:ring-2 motion-reduce:transition-none ${
    hasError
      ? "border-red-400 focus:border-red-500 focus:ring-red-100"
      : "border-border focus:border-green focus:ring-green/20"
  }`;
}
