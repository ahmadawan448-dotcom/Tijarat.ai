import { Toaster } from "sonner";

import About from "@/components/tijarat/About";
import Contact from "@/components/tijarat/Contact";
import Footer from "@/components/tijarat/Footer";
import Hero from "@/components/tijarat/Hero";
import HowItWorks from "@/components/tijarat/HowItWorks";
import Industries from "@/components/tijarat/Industries";
import LegalPage from "@/components/tijarat/LegalPage";
import Navbar from "@/components/tijarat/Navbar";
import Pricing from "@/components/tijarat/Pricing";
import ProductShowcase from "@/components/tijarat/ProductShowcase";
import Services from "@/components/tijarat/Services";

export default function App() {
  const pathname = window.location.pathname.replace(/\/+$/, "") || "/";

  if (pathname === "/privacy-policy") {
    return <LegalPage type="privacy" />;
  }

  if (pathname === "/terms-of-service") {
    return <LegalPage type="terms" />;
  }

  return (
    <div className="min-h-screen bg-white">
      <Navbar />
      <main>
        <Hero />
        <ProductShowcase />
        <Services />
        <Industries />
        <HowItWorks />
        <Pricing />
        <About />
        <Contact />
      </main>
      <Footer />
      <Toaster position="top-right" richColors />
    </div>
  );
}
