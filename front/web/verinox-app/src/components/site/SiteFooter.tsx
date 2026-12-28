import Link from 'next/link';
import { footerGroups } from '@/content/siteNavigation';
import styles from './SiteChrome.module.css';

export default function SiteFooter() {
  return (
    <footer className={styles.footer} data-verinox-site-footer="true">
      <div className={styles.footerMain}>
        <div className={styles.footerIdentity}>
          <Link className={styles.wordmark} href="/" aria-label="Verinox ana sayfa">
            <span className={styles.brandMark} aria-hidden="true">V</span>
            <span>verinox<span className={styles.brandDot}>.</span></span>
          </Link>
          <p>Alan adı, web barındırma ve sunucu hizmetleri.</p>
          <a href="mailto:info@verinox.com.tr">info@verinox.com.tr</a>
          <a href="tel:+908503351104">0850 335 11 04</a>
        </div>

        {footerGroups.map((group) => (
          <nav aria-label={group.title} className={styles.footerGroup} key={group.title}>
            <h2>{group.title}</h2>
            {group.links.map((item) => item.href === '/panel' || item.href.startsWith('https://') ? (
              <a href={item.href} key={item.href}>{item.label}</a>
            ) : (
              <Link href={item.href} key={item.href}>{item.label}</Link>
            ))}
          </nav>
        ))}
      </div>

      <div className={styles.footerBottom}>
        <span>© {new Date().getFullYear()} Verinox</span>
        <span>Yayınlanan fiyatlar ve hizmet koşulları sipariş öncesi teyit edilir.</span>
      </div>
    </footer>
  );
}
