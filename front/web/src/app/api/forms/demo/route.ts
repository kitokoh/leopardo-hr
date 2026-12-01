import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { areFormsEnabled, captureMarketingLead, formsDisabledResponse, getClientIp } from '../_lib/lead-capture';
import { evaluateSpam, forbiddenOriginResponse, readSpamSignals, spamResponse } from '../_lib/antispam';
import { RateLimiter, sanitizeEmail, sanitizeInput } from '@/modules/vitrine/lib/validation';

const rateLimiter = new RateLimiter(5, 15 * 60 * 1000);

const demoSchema = z.object({
  name: z.string().min(2).max(100),
  email: z.string().email().max(255),
  company: z.string().min(2).max(100),
  phone: z.string().max(30).optional().or(z.literal('')),
  employees: z.enum(['1-10', '11-50', '51-200', '201-500', '501-1000', '1001-5000', '5000+']).optional().or(z.literal('')),
  // #10066 — champs de qualification (voir LeadQualificationScorer côté API).
  legalEntities: z.enum(['1', '2-5', '6-20', '20+']).optional().or(z.literal('')),
  role: z.enum(['founder', 'manager', 'hr', 'operations', 'cfo', 'daf', 'other']).optional().or(z.literal('')),
  sector: z
    .enum([
      'travel',
      'restaurant',
      'retail',
      'hospitality',
      'trade',
      'pharmacy',
      'mobility',
      'education',
      'healthcare',
      'construction',
      'logistics',
      'other',
    ])
    .optional()
    .or(z.literal('')),
  currentTool: z
    .enum(['legacy_onprem', 'competitor_ending', 'competitor', 'spreadsheets', 'none'])
    .optional()
    .or(z.literal('')),
  deadline: z.enum(['immediate', 'quarter', 'year', 'none']).optional().or(z.literal('')),
  preferredDate: z.string().max(40).optional().or(z.literal('')),
  message: z.string().max(5000).optional().or(z.literal('')),
  locale: z.enum(['fr', 'en', 'ar', 'tr']).optional(),
  page: z.string().max(300).optional(),
  source: z.string().max(120).optional(),
  timestamp: z.string().optional(),
});

export async function POST(request: NextRequest) {
  if (!areFormsEnabled()) {
    return formsDisabledResponse();
  }

  try {
    const ip = getClientIp(request);

    if (!rateLimiter.isAllowed(ip)) {
      return NextResponse.json(
        {
          success: false,
          message: 'Trop de tentatives. Veuillez réessayer plus tard.',
          error: 'RATE_LIMIT_EXCEEDED',
        },
        { status: 429 }
      );
    }

    // #7594 — barrières anti-bot AVANT toute validation et toute persistance.
    // Une seule lecture du corps : les signaux sont lus sur le BRUT, car les
    // schémas zod ne déclarent ni le honeypot ni l'horodatage de rendu (zod
    // supprime les clés inconnues). Rejet silencieux : même réponse qu'un
    // succès, mais rien n'est persisté.
    const rawBody: unknown = await request.json();
    const verdict = evaluateSpam(readSpamSignals(rawBody), request);
    if (verdict.spam) {
      return verdict.reason === 'bad-origin' ? forbiddenOriginResponse() : spamResponse();
    }

    const validatedData = demoSchema.parse(rawBody);
    const sanitizedData = {
      name: sanitizeInput(validatedData.name),
      email: sanitizeEmail(validatedData.email),
      company: sanitizeInput(validatedData.company),
      phone: validatedData.phone ? sanitizeInput(validatedData.phone) : undefined,
      employees: validatedData.employees || undefined,
      // #10066 — qualification : ces champs alimentent le score 0-100 côté
      // API. Les noms sont en camelCase côté formulaire et snake_case dans le
      // `payload` persisté (voir LeadQualificationScorer).
      legal_entities: validatedData.legalEntities || undefined,
      role: validatedData.role || undefined,
      sector: validatedData.sector || undefined,
      current_tool: validatedData.currentTool || undefined,
      deadline: validatedData.deadline || undefined,
      preferredDate: validatedData.preferredDate || undefined,
      message: validatedData.message ? sanitizeInput(validatedData.message) : undefined,
    };

    const lead = await captureMarketingLead(request, {
      type: 'demo_request',
      email: sanitizedData.email,
      locale: validatedData.locale,
      page: validatedData.page || '/demo',
      source: validatedData.source || 'demo_form',
      timestamp: validatedData.timestamp,
      data: sanitizedData,
    });

    return NextResponse.json(
      {
        success: true,
        message: 'Demande de demo envoyee. Nous vous contacterons bientot.',
        data: {
          id: lead.id,
          email: sanitizedData.email,
          name: sanitizedData.name,
          company: sanitizedData.company,
          confirmationSent: lead.emailForwarded,
          crmForwarded: lead.crmForwarded,
        },
      },
      { status: 201 }
    );
  } catch (error) {
    if (error instanceof z.ZodError) {
      return NextResponse.json(
        {
          success: false,
          message: 'Donnees invalides',
          error: 'VALIDATION_ERROR',
          details: error.issues,
        },
        { status: 400 }
      );
    }

    return NextResponse.json(
      {
        success: false,
        message: 'Erreur lors de la demande de demo',
        error: 'INTERNAL_SERVER_ERROR',
      },
      { status: 500 }
    );
  }
}
