import Link from 'next/link';
import { BedDouble, BriefcaseBusiness, CarFront, Cross, PackageSearch, ShoppingBag, Ticket, Utensils, ArrowDown } from 'lucide-react';
import { getSurfaceDiscoveryCopy, SURFACE_LISTINGS_ID } from '../../copy/discovery-copy';
import type { SurfaceIdentity } from '../domain/surface-identity';
import styles from './SurfaceDiscoveryHero.module.css';

const icons = {
  restaurant: Utensils, travel: Ticket, retail: ShoppingBag, trade: PackageSearch,
  hospitality: BedDouble, pharmacy: Cross, vtc: CarFront, careers: BriefcaseBusiness,
};

export function SurfaceDiscoveryHero({ identity, locale }: { identity: SurfaceIdentity; locale?: string }) {
  const copy = getSurfaceDiscoveryCopy(identity.vertical, locale);
  const Icon = icons[identity.vertical];

  return (
    <section className={styles.hero} data-discovery-hero={identity.vertical} aria-labelledby="surface-discovery-title">
      <div className={styles.inner}>
        <div className={styles.content}>
          <p className={styles.brand}><Icon aria-hidden="true" size={17} /> {identity.displayName}</p>
          <h1 id="surface-discovery-title">{copy.title}</h1>
          <p className={styles.description}>{copy.description}</p>
          <div className={styles.actions}>
            <a className={styles.primary} href={`#${SURFACE_LISTINGS_ID}`}>
              {copy.action} <ArrowDown aria-hidden="true" size={17} />
            </a>
            {identity.vertical === 'careers' ? (
              <Link className={styles.secondary} href={`/emploi/suivi${locale ? `?lang=${encodeURIComponent(locale)}` : ''}`}>{copy.follow}</Link>
            ) : null}
          </div>
        </div>
        <div className={styles.art} aria-hidden="true">
          <span className={styles.artIcon}><Icon strokeWidth={1.55} /></span>
          <div className={styles.journey}>
            {copy.journey.map((step, index) => (
              <div className={styles.step} key={step}><span>0{index + 1}</span>{step}</div>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}
