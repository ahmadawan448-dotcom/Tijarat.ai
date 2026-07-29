import Footer from "./Footer";
import Navbar from "./Navbar";

interface LegalPageProps {
  type: "privacy" | "terms";
}

const content = {
  privacy: {
    title: "Privacy Policy",
    description:
      "This canonical route is ready for the organization’s approved privacy-policy copy.",
  },
  terms: {
    title: "Terms of Service",
    description:
      "This canonical route is ready for the organization’s approved terms-of-service copy.",
  },
} as const;

export default function LegalPage({ type }: LegalPageProps) {
  const page = content[type];

  return (
    <div className="min-h-screen bg-white">
      <Navbar />
      <main className="mx-auto min-h-[60vh] max-w-4xl px-5 py-20 sm:px-8">
        <span className="inline-flex rounded-full bg-green-light px-3 py-1 text-xs font-semibold text-navy">
          Legal
        </span>
        <h1 className="mt-4 text-4xl font-semibold tracking-tight text-navy sm:text-5xl">
          {page.title}
        </h1>
        <div className="mt-8 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-950">
          <h2 className="text-lg font-semibold text-amber-950">
            Approved copy required before deployment
          </h2>
          <p className="mt-2 leading-relaxed">{page.description}</p>
          <p className="mt-3 text-sm leading-relaxed">
            The merge does not invent legal commitments. Replace this notice with counsel-approved
            content and record that approval before publishing the website.
          </p>
        </div>
        <a
          href="/"
          className="mt-8 inline-flex rounded-full bg-[#15803d] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#166534] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#15803d] focus-visible:ring-offset-2"
        >
          Return to home
        </a>
      </main>
      <Footer />
    </div>
  );
}
