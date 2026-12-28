import { getOwnerWorkspace, type CustomerAccount } from '@/lib/session';
import type { Section } from '@/lib/workspace';
import styles from './workspace.module.css';

const headings = {
  services: 'Hizmetler',
  mailboxes: 'E-posta kutuları',
  invoices: 'Faturalar',
};
type Kind = keyof typeof headings;

function WorkspaceSection({ kind, section }: { kind: Kind; section: Section }) {
  return <section id={kind} className={styles.section} aria-labelledby={`${kind}-title`}>
    <h3 id={`${kind}-title`}>{headings[kind]}
      {section.state === 'available' && <span className={styles.count}>{section.items.length}</span>}
    </h3>
    {section.state === 'error' ? <p>Bilgiler şu anda alınamıyor. Lütfen daha sonra tekrar deneyin.</p>
      : section.state === 'unavailable' ? <p>{kind === 'invoices'
        ? 'Faturalama bağlantısı henüz kurulmadı.'
        : 'Bu hizmet için sağlayıcı bağlantısı henüz kurulmadı.'}</p>
      : section.state === 'available' && (section.items.length === 0 ? <p>Bu hesapta henüz kayıt yok.</p>
        : <ul>{section.items.map((item, i) => <li key={i}>
          <div>
            <strong>{item.title}</strong>
            {item.detail.map(line => <small key={line}>{line}</small>)}
          </div>
          <div className={styles.meta}>
            {item.amount && <strong>{item.amount}</strong>}
            <span>{item.status}</span>
          </div>
        </li>)}</ul>)}
  </section>;
}

export default async function CustomerWorkspace({ account }: { account: CustomerAccount }) {
  const workspace = await getOwnerWorkspace(account);
  return <section className="card" aria-labelledby="workspace-title">
    <div className="card-heading">
      <h2 id="workspace-title">Hizmetler ve faturalar</h2>
      <a className={styles.help} href="#support-heading">Destek al</a>
    </div>
    {workspace ? <>
      <WorkspaceSection kind="services" section={workspace.services} />
      <WorkspaceSection kind="mailboxes" section={workspace.mailboxes} />
      <WorkspaceSection kind="invoices" section={workspace.invoices} />
    </> : <p role="status">Hesap kayıtları alınamadı. <a className={styles.help} href={`/hesap/${account.id}`}>Tekrar dene</a></p>}
  </section>;
}
