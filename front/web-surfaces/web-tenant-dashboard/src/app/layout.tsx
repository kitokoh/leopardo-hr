import type { Metadata } from "next";
import { headers } from "next/headers";
import { cache } from "react";

import "./globals.css";
import { inter } from "@/lib/fonts";
import { LocaleSync } from "@/components/locale-sync";
import { MotionProvider } from "@/components/MotionProvider";
import { t } from "@/lib/i18n/locale-catalog";
import type { AppLocale } from "@/lib/i18n";

/**
 * Layout racine de l'application DASHBOARD (`app.leopardo-rh.com`).
 *
 * ADR-0039 §3 étape 1 — « frontière de confiance ». Cet espace authentifié
 * (RH, paie, comptabilité, santé, CRM, POS) ne partage plus le build, le
 * `package.json` ni l'origine des surfaces publiques et marketing. Il n'a donc
 * AUCUNE notion de vitrine : pas de résolution de surface par hôte, pas de
 * manifeste PWA par verticale, pas de traceur marketing, pas de bannière de
 * consentement. Ce qui restait ici du modèle « un seul site avec des routes »
 * (metadata de surface, `x-surface-*`, `surfaceRegistry`) a disparu avec
 * l'extraction : une requête sur ce domaine ne peut plus être interprétée
 * comme une vitrine.
 */

const APP_NAME = "Leopardo";

const getSsrLocale = cache(async (): Promise<AppLocale> => {
  const headerList = await headers();
  const urlLang = headerList.get("x-vitrine-lang");
  return ((urlLang as AppLocale | null) ?? resolveSsrLang(headerList.get("accept-language"))) as AppLocale;
});

function resolveSsrLang(acceptLanguage: string | null): string {
  const base = (acceptLanguage ?? "").split(",")[0].trim().toLowerCase().slice(0, 2);
  return ["fr", "en", "ar", "tr"].includes(base) ? base : "fr";
}

function resolveSsrDir(lang: string): "rtl" | "ltr" {
  return lang === "ar" ? "rtl" : "ltr";
}

export async function generateMetadata(): Promise<Metadata> {
  const locale = await getSsrLocale();
  const title = String(t(locale, "seoRoot.rootTitle") ?? APP_NAME);
  const description = String(t(locale, "seoRoot.rootDescription") ?? "");

  return {
    title: { default: title, template: `%s | ${APP_NAME}` },
    description,
    // L'espace authentifié n'est jamais indexé : aucune page de ce domaine ne
    // doit apparaître dans un moteur de recherche.
    robots: { index: false, follow: false, nocache: true },
    icons: {
      icon: [{ url: "/favicon.svg", type: "image/svg+xml" }],
      apple: [{ url: "/apple-touch-icon.png", type: "image/png" }],
    },
    formatDetection: { telephone: false },
  };
}

export default async function RootLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  const ssrLang = await getSsrLocale();

  return (
    <html lang={ssrLang} dir={resolveSsrDir(ssrLang)} className={inter.variable} suppressHydrationWarning>
      <head>
        <meta name="theme-color" content="#10b981" />
        <meta name="robots" content="noindex, nofollow" />
      </head>
      <body className="font-sans antialiased">
        <a
          href="#main-content"
          className="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-[100] focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-indigo-600 focus:shadow-lg"
        >
          {t(ssrLang, "a11y.skip_to_content", "Aller au contenu principal")}
        </a>
        <MotionProvider>
          <LocaleSync />
          <main id="main-content" className="flex min-h-screen flex-col">
            {children}
          </main>
        </MotionProvider>
      </body>
    </html>
  );
}
