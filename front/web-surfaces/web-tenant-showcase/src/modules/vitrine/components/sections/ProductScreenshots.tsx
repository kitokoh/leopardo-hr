'use client';

import Image from 'next/image';
import { motion } from 'framer-motion';
import { Monitor, Smartphone, TabletSmartphone } from 'lucide-react';
import type { AppLocale } from '@/lib/i18n';
import { ZKTecoKioskMockup } from './ZKTecoKioskMockup';

type ProductScreen = {
  icon: React.ReactNode;
  title: string;
  description: string;
  features: string[];
  gradient: string;
  mockup: 'desktop' | 'mobile' | 'kiosk';
  /**
   * Real product screenshot served from `front/web-surfaces/web-tenant-showcase/public/screenshots`.
   * When omitted (e.g. the ZKTeco kiosk, which has no captured screenshot
   * asset yet), the abstract placeholder frame is rendered instead so we
   * never fake a screenshot that does not exist.
   */
  screenshotSrc?: string;
  screenshotAlt?: string;
};

const screensByLocale: Record<AppLocale, { badge: string; title: string; titleHighlight: string; screens: ProductScreen[] }> = {
  fr: {
    badge: 'Interfaces',
    title: 'Une plateforme,',
    titleHighlight: 'tous les ecrans',
    screens: [
      {
        icon: <Monitor className="w-6 h-6" />,
        title: 'Dashboard Admin',
        description: 'Cockpit complet pour piloter vos RH : KPI, pointage, paie, recrutement et analytics en temps reel.',
        features: ['KPI temps reel', 'Gestion paie multi-pays', 'Pipeline recrutement', 'Exports CSV/PDF'],
        gradient: 'from-emerald-500 to-cyan-500',
        mockup: 'desktop',
        screenshotSrc: '/screenshots/web-dashboard.png',
        screenshotAlt: 'Capture du dashboard admin Leopardo',
      },
      {
        icon: <Smartphone className="w-6 h-6" />,
        title: 'App Mobile',
        description: 'Vos employés pointent, consultent leurs bulletins et soumettent leurs demandes depuis leur téléphone.',
        features: ['Pointage GPS/biometrique', 'Bulletins de paie', 'Demandes de conges', 'Notifications push'],
        gradient: 'from-violet-500 to-purple-500',
        mockup: 'mobile',
        screenshotSrc: '/screenshots/mobile-attendance.png',
        screenshotAlt: "Capture de l'ecran de pointage de l'app mobile employe",
      },
      {
        icon: <TabletSmartphone className="w-6 h-6" />,
        title: 'Kiosque ZKTeco',
        description: "Terminal en libre-service pour le pointage sur site, les annonces et l'acces aux documents RH.",
        features: ['Pointage biometrique', 'Annonces entreprise', 'QR code employe', 'Mode hors ligne'],
        gradient: 'from-amber-500 to-orange-500',
        mockup: 'kiosk',
      },
    ],
  },
  en: {
    badge: 'Interfaces',
    title: 'One platform,',
    titleHighlight: 'every screen',
    screens: [
      {
        icon: <Monitor className="w-6 h-6" />,
        title: 'Admin Dashboard',
        description: 'Full cockpit to manage HR: KPIs, attendance, payroll, recruitment, and real-time analytics.',
        features: ['Real-time KPIs', 'Multi-country payroll', 'Recruitment pipeline', 'CSV/PDF exports'],
        gradient: 'from-emerald-500 to-cyan-500',
        mockup: 'desktop',
        screenshotSrc: '/screenshots/web-dashboard.png',
        screenshotAlt: 'Leopardo admin dashboard screenshot',
      },
      {
        icon: <Smartphone className="w-6 h-6" />,
        title: 'Mobile App',
        description: 'Employees clock in, view pay slips, and submit requests directly from their phone.',
        features: ['GPS/biometric check-in', 'Pay slips', 'Leave requests', 'Push notifications'],
        gradient: 'from-violet-500 to-purple-500',
        mockup: 'mobile',
        screenshotSrc: '/screenshots/mobile-attendance.png',
        screenshotAlt: 'Employee mobile app attendance screen screenshot',
      },
      {
        icon: <TabletSmartphone className="w-6 h-6" />,
        title: 'ZKTeco Kiosk',
        description: 'Self-service terminal for on-site attendance, announcements, and HR document access.',
        features: ['Biometric check-in', 'Company announcements', 'Employee QR code', 'Offline mode'],
        gradient: 'from-amber-500 to-orange-500',
        mockup: 'kiosk',
      },
    ],
  },
  tr: {
    badge: 'Arayuzler',
    title: 'Tek platform,',
    titleHighlight: 'her ekran',
    screens: [
      {
        icon: <Monitor className="w-6 h-6" />,
        title: 'Yonetici Paneli',
        description: 'IK yonetimi icin tam kokpit: KPI, devam, bordro, ise alim ve gercek zamanli analiz.',
        features: ['Gercek zamanli KPI', 'Cok ulkeli bordro', 'Ise alim hatti', 'CSV/PDF ihracat'],
        gradient: 'from-emerald-500 to-cyan-500',
        mockup: 'desktop',
        screenshotSrc: '/screenshots/web-dashboard.png',
        screenshotAlt: 'Leopardo IK yonetici paneli ekran goruntusu',
      },
      {
        icon: <Smartphone className="w-6 h-6" />,
        title: 'Mobil Uygulama',
        description: 'Calisanlar giris yapar, maas bordrolarini gorur ve taleplerini telefondan gonderir.',
        features: ['GPS/biyometrik giris', 'Maas bordrolari', 'Izin talepleri', 'Push bildirimler'],
        gradient: 'from-violet-500 to-purple-500',
        mockup: 'mobile',
        screenshotSrc: '/screenshots/mobile-attendance.png',
        screenshotAlt: 'Calisan mobil uygulamasi puantaj ekrani goruntusu',
      },
      {
        icon: <TabletSmartphone className="w-6 h-6" />,
        title: 'ZKTeco Kiosk',
        description: 'Sahada devam, duyurular ve IK belge erisimi icin self-servis terminal.',
        features: ['Biyometrik giris', 'Sirket duyurulari', 'Calisan QR kodu', 'Cevrimdisi mod'],
        gradient: 'from-amber-500 to-orange-500',
        mockup: 'kiosk',
      },
    ],
  },
  ar: {
    badge: 'الواجهات',
    title: 'منصة واحدة،',
    titleHighlight: 'كل الشاشات',
    screens: [
      {
        icon: <Monitor className="w-6 h-6" />,
        title: 'لوحة الإدارة',
        description: 'لوحة تحكم كاملة لإدارة الموارد البشرية: مؤشرات الأداء، الحضور، الرواتب، والتوظيف.',
        features: ['مؤشرات فورية', 'رواتب متعددة البلدان', 'خط أنابيب التوظيف', 'تصدير CSV/PDF'],
        gradient: 'from-emerald-500 to-cyan-500',
        mockup: 'desktop',
        screenshotSrc: '/screenshots/web-dashboard.png',
        screenshotAlt: 'لقطة شاشة للوحة تحكم الإدارة في ليوباردو للموارد البشرية',
      },
      {
        icon: <Smartphone className="w-6 h-6" />,
        title: 'تطبيق الجوال',
        description: 'الموظفون يسجلون الحضور، يراجعون كشوف الرواتب، ويقدمون الطلبات من هواتفهم.',
        features: ['تسجيل GPS/بيومتري', 'كشوف الرواتب', 'طلبات الإجازة', 'إشعارات فورية'],
        gradient: 'from-violet-500 to-purple-500',
        mockup: 'mobile',
        screenshotSrc: '/screenshots/mobile-attendance.png',
        screenshotAlt: 'لقطة شاشة لشاشة الحضور في تطبيق الموظف المحمول',
      },
      {
        icon: <TabletSmartphone className="w-6 h-6" />,
        title: 'كشك ZKTeco',
        description: 'محطة خدمة ذاتية للحضور في الموقع، الإعلانات، والوصول إلى مستندات الموارد البشرية.',
        features: ['تسجيل بيومتري', 'إعلانات الشركة', 'رمز QR الموظف', 'وضع دون اتصال'],
        gradient: 'from-amber-500 to-orange-500',
        mockup: 'kiosk',
      },
    ],
  },
};

function MockupFrame({
  type,
  gradient,
  screenshotSrc,
  screenshotAlt,
  locale = 'fr',
}: {
  type: 'desktop' | 'mobile' | 'kiosk';
  gradient: string;
  screenshotSrc?: string;
  screenshotAlt?: string;
  locale?: AppLocale;
}) {
  if (type === 'mobile') {
    return (
      <div className="relative mx-auto w-[180px] h-[320px]">
        <div className="absolute inset-0 rounded-[2rem] border-4 border-slate-800 dark:border-slate-600 bg-slate-900 shadow-2xl overflow-hidden">
          <div className="absolute top-0 left-1/2 -translate-x-1/2 w-20 h-5 bg-slate-800 dark:bg-slate-600 rounded-b-xl z-10" />
          {screenshotSrc ? (
            <>
              <Image
                src={screenshotSrc}
                alt={screenshotAlt ?? ''}
                fill
                sizes="180px"
                className="object-cover object-top"
              />
              <div className="absolute bottom-3 left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-full bg-slate-950/90 border border-violet-400/40 text-[9px] font-mono font-bold text-violet-300 shadow-lg backdrop-blur-md z-20 flex items-center gap-1.5 whitespace-nowrap">
                <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                <span>GPS LIVE</span>
              </div>
            </>
          ) : (
            <>
              <div className={`absolute inset-[3px] rounded-[1.7rem] bg-gradient-to-br ${gradient} opacity-20`} />
              <div className="absolute inset-[3px] rounded-[1.7rem] flex flex-col items-center justify-center gap-2 p-4">
                <div className="w-full h-3 bg-white/20 rounded" />
                <div className="w-3/4 h-3 bg-white/15 rounded" />
                <div className="w-full h-16 bg-white/10 rounded-lg mt-2" />
                <div className="w-full h-8 bg-white/10 rounded-lg" />
                <div className="w-full h-8 bg-white/10 rounded-lg" />
              </div>
            </>
          )}
        </div>
      </div>
    );
  }

  if (type === 'kiosk') {
    if (screenshotSrc) {
      return (
        <div className="relative mx-auto w-[220px] h-[280px]">
          <div className="absolute inset-0 rounded-2xl border-4 border-slate-700 dark:border-slate-600 bg-slate-900 shadow-2xl overflow-hidden">
            <Image
              src={screenshotSrc}
              alt={screenshotAlt ?? ''}
              fill
              sizes="220px"
              className="object-cover object-top"
            />
          </div>
          <div className="absolute -bottom-3 left-1/2 -translate-x-1/2 w-12 h-3 bg-slate-700 dark:bg-slate-600 rounded-b-lg" />
        </div>
      );
    }
    return <ZKTecoKioskMockup locale={locale} />;
  }

  return (
    <div className="relative mx-auto w-full max-w-[300px] h-[200px]">
      <div className="absolute inset-0 rounded-xl border-2 border-slate-700 dark:border-slate-600 bg-slate-900 shadow-2xl overflow-hidden">
        <div className="absolute top-0 left-0 right-0 h-6 bg-slate-800 dark:bg-slate-700 flex items-center gap-1.5 px-3 z-10">
          <span className="w-2 h-2 rounded-full bg-red-500/60" />
          <span className="w-2 h-2 rounded-full bg-amber-500/60" />
          <span className="w-2 h-2 rounded-full bg-green-500/60" />
        </div>
        {screenshotSrc ? (
          <>
            <Image
              src={screenshotSrc}
              alt={screenshotAlt ?? ''}
              fill
              sizes="300px"
              className="object-cover object-top pt-6"
            />
            <div className="absolute -bottom-1 -right-1 px-2.5 py-1 rounded-full bg-slate-950/90 border border-emerald-400/50 text-[9px] font-mono font-bold text-emerald-300 shadow-xl backdrop-blur-md z-20 flex items-center gap-1.5 whitespace-nowrap">
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_6px_rgba(52,211,153,0.9)]" />
              <span>COCKPIT TEMPS RÉEL</span>
            </div>
          </>
        ) : (
          <>
            <div className={`absolute inset-[2px] top-6 rounded-b-lg bg-gradient-to-br ${gradient} opacity-15`} />
            <div className="absolute inset-[2px] top-6 rounded-b-lg flex flex-col gap-2 p-3">
              <div className="flex gap-2">
                <div className="w-1/4 h-full bg-white/10 rounded-lg min-h-[130px]" />
                <div className="flex-1 flex flex-col gap-2">
                  <div className="flex gap-2">
                    <div className="flex-1 h-12 bg-white/10 rounded-lg" />
                    <div className="flex-1 h-12 bg-white/10 rounded-lg" />
                    <div className="flex-1 h-12 bg-white/10 rounded-lg" />
                  </div>
                  <div className="flex-1 bg-white/10 rounded-lg" />
                </div>
              </div>
            </div>
          </>
        )}
      </div>
    </div>
  );
}

export interface ProductScreenshotsProps {
  locale?: AppLocale;
}

export function ProductScreenshots({ locale = 'fr' }: ProductScreenshotsProps) {
  const data = screensByLocale[locale] ?? screensByLocale.fr;

  return (
    <section className="relative py-24 overflow-hidden">
      <div className="absolute inset-0 bg-gradient-to-b from-white via-slate-50/50 to-white dark:from-slate-950 dark:via-slate-900/50 dark:to-slate-950" />

      <div className="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <motion.div
          initial={{ y: 20 }}
          whileInView={{ y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6 }}
          className="text-center mb-16"
        >
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-violet-500/[0.08] border border-violet-500/15 text-violet-700 dark:text-violet-400 text-sm font-semibold mb-6">
            <span className="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse" />
            {data.badge}
          </div>
          <h2 className="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 dark:text-white tracking-tight">
            {data.title}{' '}
            <span className="bg-gradient-to-r from-violet-500 to-purple-500 bg-clip-text text-transparent">
              {data.titleHighlight}
            </span>
          </h2>
        </motion.div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
          {data.screens.map((screen, index) => (
            <motion.div
              key={screen.title}
              initial={{ y: 30 }}
              whileInView={{ y: 0 }}
              viewport={{ once: true }}
              transition={{ duration: 0.6, delay: index * 0.15 }}
              className="group"
            >
              <div className="group/card relative h-full rounded-3xl border border-slate-200/90 bg-white/90 p-6 shadow-sm backdrop-blur-xl transition-all duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-xl dark:border-slate-800/90 dark:bg-slate-900/90">
                <div className="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-slate-400/20 to-transparent opacity-0 transition-opacity duration-300 group-hover/card:opacity-100" />
                <div className="mb-6">
                  <MockupFrame
                    type={screen.mockup}
                    gradient={screen.gradient}
                    screenshotSrc={screen.screenshotSrc}
                    screenshotAlt={screen.screenshotAlt}
                    locale={locale}
                  />
                </div>

                <div className="flex items-center gap-3 mb-3">
                  <div className={`w-10 h-10 rounded-xl bg-gradient-to-br ${screen.gradient} flex items-center justify-center text-white`}>
                    {screen.icon}
                  </div>
                  <h3 className="text-lg font-bold text-slate-900 dark:text-white">{screen.title}</h3>
                </div>

                <p className="text-sm text-slate-600 dark:text-slate-300 mb-4 leading-relaxed">
                  {screen.description}
                </p>

                <ul className="space-y-1.5">
                  {screen.features.map((feature) => (
                    <li key={feature} className="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                      <span className={`w-1 h-1 rounded-full bg-gradient-to-r ${screen.gradient}`} />
                      {feature}
                    </li>
                  ))}
                </ul>
              </div>
            </motion.div>
          ))}
        </div>
      </div>
    </section>
  );
}
