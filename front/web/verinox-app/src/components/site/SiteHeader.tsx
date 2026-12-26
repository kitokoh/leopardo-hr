import Link from 'next/link';
import { ArrowUpRight } from 'lucide-react';
import { primaryNavigation } from '@/content/siteNavigation';
import styles from './SiteChrome.module.css';

const consoleUrl = process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr';

export default function SiteHeader() {
  return (
    <header className={styles.header} data-verinox-site-header="true">
      <div className={styles.utilityBar}>
        <span>Hizmetler ve destek, tek noktadan.</span>
        <a href="tel:+908503351104">0850 335 11 04</a>
      </div>

      <div className={styles.mainRow}>
        <Link className={styles.wordmark} href="/" aria-label="Verinox ana sayfa">
          <span className={styles.brandMark} aria-hidden="true">V</span>
          <span>verinox<span className={styles.brandDot}>.</span></span>
        </Link>

        <nav className={styles.navigation} aria-label="Ana gezinme">
          {primaryNavigation.map((item) => (
            <Link href={item.href} key={item.href}>{item.label}</Link>
          ))}
        </nav>

        <a className={styles.accountLink} href={consoleUrl}>
          Müşteri paneli <ArrowUpRight aria-hidden="true" size={16} strokeWidth={1.8} />
        </a>
      </div>
    </header>
  );
}
