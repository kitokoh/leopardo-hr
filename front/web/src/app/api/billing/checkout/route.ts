import { NextRequest, NextResponse } from "next/server";
import { resolveBackendBaseUrl } from "@/lib/backend-url";
import { z } from "zod";
import { t as i18nT } from "@/lib/i18n/locale-catalog";
import { normalizeLocale } from "@/lib/i18n";

const checkoutSchema = z.object({
  plan: z.enum(["free", "pilot", "operations", "enterprise"]),
  billing: z.enum(["monthly", "annual"]).default("monthly"),
  success_url: z.string().url().max(500),
  cancel_url: z.string().url().max(500),
});

const LEOPARDO_API_URL =
  process.env.LEOPARDO_API_URL ||
  resolveBackendBaseUrl().replace(/\/api\/v1$/, "");

/**
 * Sandbox checkout is an explicit opt-in (dev/staging only):
 * SANDBOX_CHECKOUT=true. It is NEVER inferred from a missing Stripe key,
 * otherwise production would silently simulate payments (see #2628).
 */
const SANDBOX_CHECKOUT = process.env.SANDBOX_CHECKOUT === "true";

function isAllowedRedirectUrl(value: string, request: NextRequest): boolean {
  try {
    const target = new URL(value);
    const configuredSiteUrl = process.env.NEXT_PUBLIC_SITE_URL;
    const allowedOrigin = configuredSiteUrl
      ? new URL(configuredSiteUrl).origin
      : new URL(request.url).origin;

    const allowedProtocol =
      process.env.NODE_ENV === "production"
        ? target.protocol === "https:"
        : target.protocol === "https:" || target.protocol === "http:";

    return target.origin === allowedOrigin && allowedProtocol;
  } catch {
    return false;
  }
}

/** Sandbox plan prices (EUR cents), used only when sandbox is explicitly enabled. */
const SANDBOX_PRICES: Record<string, Record<string, number>> = {
  free: { monthly: 0, annual: 0 },
  // Values are the amount charged today in cents, not the annual monthly
  // equivalent shown on the pricing cards.
  pilot: { monthly: 2900, annual: 29000 },
  operations: { monthly: 7900, annual: 79000 },
  enterprise: { monthly: 0, annual: 0 },
};

const PLAN_LABELS: Record<string, string> = {
  free: "Free",
  pilot: "Pilot",
  operations: "Operations",
  enterprise: "Enterprise",
};

/**
 * POST /api/billing/checkout
 *
 * Flow:
 *   1. If sandbox is not explicitly enabled → create real checkout via the backend
 *   2. If not → return a sandbox mock response simulating Stripe
 *      (redirects to /business/checkout/success?sandbox=1&session_id=sandbox_xxx)
 */
export async function POST(request: NextRequest): Promise<NextResponse> {
  const locale = normalizeLocale(request.headers.get("Accept-Language"));
  try {
    const body = await request.json();
    const data = checkoutSchema.parse(body);

    if (
      !isAllowedRedirectUrl(data.success_url, request) ||
      !isAllowedRedirectUrl(data.cancel_url, request)
    ) {
      return NextResponse.json(
        {
          success: false,
          error: "VALIDATION_ERROR",
          message: i18nT(locale, "billing.redirect_url_invalid"),
        },
        { status: 400 },
      );
    }

    // Sandbox ONLY when explicitly enabled (dev/staging). In production, a
    // missing/live-invalid Stripe key must fail loudly, never fake a payment.
    const isSandbox = SANDBOX_CHECKOUT;

    /* ── SANDBOX MODE ──────────────────────────────── */
    if (isSandbox) {
      const sandboxSessionId = `sandbox_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
      const priceAmount = SANDBOX_PRICES[data.plan]?.[data.billing] ?? 0;
      const planLabel = PLAN_LABELS[data.plan] ?? data.plan;

      const successUrl = new URL(data.success_url);
      successUrl.searchParams.set("sandbox", "1");
      successUrl.searchParams.set("session_id", sandboxSessionId);
      successUrl.searchParams.set("plan", planLabel);
      successUrl.searchParams.set("billing", data.billing);
      successUrl.searchParams.set("amount", String(priceAmount));

      return NextResponse.json({
        success: true,
        sandbox: true,
        mode: "sandbox",
        checkout_url: successUrl.toString(),
        session_id: sandboxSessionId,
        plan: planLabel,
        amount: priceAmount,
        provisioned: false,
        message: i18nT(
          locale,
          "billing.checkout_sandbox_message",
          "Paiement simulé (mode sandbox). Aucune carte débitée.",
        ),
      });
    }

    /* ── REAL STRIPE MODE (via backend) ──────────── */
    // Checkout is tenant-scoped: the backend derives the company from the
    // authenticated principal. Never use a shared server token here, because
    // it could create a subscription for the wrong tenant.
    const sessionToken = request.cookies.get("leopardo_token")?.value;
    if (!sessionToken) {
      return NextResponse.json(
        {
          success: false,
          error: "AUTHENTICATION_REQUIRED",
          message: i18nT(
            locale,
            "billing.checkout_auth_required",
            "Connectez-vous à votre espace avant de souscrire un abonnement.",
          ),
        },
        { status: 401 },
      );
    }

    const response = await fetch(
      `${LEOPARDO_API_URL}/api/v1/billing/checkout`,
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          Authorization: `Bearer ${sessionToken}`,
        },
        body: JSON.stringify({
          plan: data.plan,
          success_url: data.success_url,
          cancel_url: data.cancel_url,
          billing: data.billing,
        }),
        signal: AbortSignal.timeout(15000),
      },
    );

    const json = await response.json();

    if (!response.ok || !json.data?.checkout_url) {
      return NextResponse.json(
        {
          success: false,
          error:
            ["STRIPE_NOT_CONFIGURED", "STRIPE_PRICE_NOT_CONFIGURED"].includes(json.error)
              ? "CHECKOUT_UNAVAILABLE"
              : json.error || "CHECKOUT_FAILED",
          message:
            json.message ||
            i18nT(
              locale,
              "billing.checkout_failed",
              "Impossible de créer la session de paiement.",
            ),
        },
        { status: response.status || 500 },
      );
    }

    return NextResponse.json({
      success: true,
      sandbox: false,
      checkout_url: json.data.checkout_url,
      session_id: json.data.session_id,
    });
  } catch (err) {
    if (err instanceof z.ZodError) {
      return NextResponse.json(
        { success: false, error: "VALIDATION_ERROR", details: err.issues },
        { status: 400 },
      );
    }
    return NextResponse.json(
      { success: false, error: "INTERNAL_ERROR", message: "Erreur serveur" },
      { status: 500 },
    );
  }
}
