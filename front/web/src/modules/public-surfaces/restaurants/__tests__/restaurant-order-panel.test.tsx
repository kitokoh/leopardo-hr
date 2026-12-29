import { act, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import RestaurantOrderPanel from '../components/RestaurantOrderPanel';
import type {
  PublicDeliveryZone,
  PublicMenuCategory,
  PublicReview,
} from '@/lib/restaurants-public-api';

/**
 * RESTO-903 (#7748) — page publique /restaurants/{slug} : menu → panier →
 * commande idempotente (mockée) → paiement + formulaire d'avis post-commande
 * (order_ref pré-rempli, statut pending côté serveur).
 */

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
  ApiError: class ApiError extends Error {},
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(payload: unknown, status = 200): Response {
  return { json: async () => payload, ok: true, status } as unknown as Response;
}

const menu: PublicMenuCategory[] = [
  {
    name: 'Plats',
    products: [
      {
        code: 'BURGER-XL',
        name: 'Burger XL',
        description: 'Double steak',
        price_minor: 3500,
        currency: 'XAF',
      },
      {
        code: 'SALADE',
        name: 'Salade César',
        description: null,
        price_minor: 2500,
        currency: 'XAF',
      },
    ],
  },
  {
    name: 'Boissons',
    products: [
      { code: 'JUS', name: 'Jus de bissap', description: null, price_minor: 1000, currency: 'XAF' },
    ],
  },
];

const reviews: PublicReview[] = [
  { author_name: 'Awa', rating: 5, comment: 'Excellent !', date: '2026-09-18' },
];
const reviewsMeta = { current_page: 1, last_page: 1, per_page: 10, total: 1 };

// #10219 — zones de livraison proposées par l'établissement.
const deliveryZones: PublicDeliveryZone[] = [
  { id: 11, name: 'Centre-ville', fee_minor: 500, min_order_minor: null },
  { id: 12, name: 'Périphérie', fee_minor: 1500, min_order_minor: 5000 },
];

function renderPanel(zones: PublicDeliveryZone[] = deliveryZones) {
  return render(
    <RestaurantOrderPanel
      locale="fr"
      slug="chez-fatou"
      menu={menu}
      initialReviews={reviews}
      initialReviewsMeta={reviewsMeta}
      deliveryZones={zones}
    />,
  );
}

describe('RestaurantOrderPanel (RESTO-903 #7748)', () => {
  beforeEach(() => {
    jest.clearAllMocks();
  });

  it('rend le menu par catégories et les avis initiaux (SSR props)', () => {
    renderPanel();

    expect(screen.getByRole('button', { name: 'Plats' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Boissons' })).toBeInTheDocument();
    expect(screen.getByText('Burger XL')).toBeInTheDocument();
    expect(screen.getByText('Jus de bissap')).toBeInTheDocument();
    expect(screen.getByText('Awa')).toBeInTheDocument();
    expect(screen.getByText('Excellent !')).toBeInTheDocument();
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  it('passe une commande complète : panier → coordonnées → POST idempotent → confirmation', async () => {
    let orderBody: Record<string, unknown> | null = null;
    mockedApiFetch.mockImplementation(async (endpoint: string, options?: RequestInit) => {
      if (endpoint === '/public/restaurants/chez-fatou/orders' && options?.method === 'POST') {
        orderBody = JSON.parse(String(options.body)) as Record<string, unknown>;
        return jsonResponse({
          data: {
            reference: 'RST-PUB1',
            status: 'draft',
            order_type: 'takeaway',
            subtotal_minor: 7000,
            tax_minor: 0,
            total_minor: 7000,
            currency: 'XAF',
            items_count: 1,
            created: true,
            tracking_secret: 'synthetic-secret-A',
          },
        });
      }
      if (endpoint === '/public/restaurants/chez-fatou/orders/RST-PUB1') {
        return jsonResponse({
          data: {
            reference: 'RST-PUB1',
            status: 'open',
            order_type: 'takeaway',
            subtotal_minor: 7000,
            tax_minor: 0,
            total_minor: 7000,
            currency: 'XAF',
            items: [
              { name: 'Burger XL', quantity: 2, unit_price_minor: 3500, line_total_minor: 7000 },
            ],
            updated_at: '2026-09-20T10:00:00Z',
          },
        });
      }
      throw new Error(`Unexpected endpoint: ${endpoint}`);
    });

    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    // Quantité +1 depuis le panier.
    await userEvent.click(screen.getAllByLabelText('Ajouter Burger XL')[1]);
    await userEvent.type(screen.getByLabelText('Note pour cet article (optionnel) — Burger XL'), 'sans oignons');

    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    await waitFor(() => {
      expect(screen.getByText('RST-PUB1')).toBeInTheDocument();
    });
    expect(screen.getByText('Commande confirmée')).toBeInTheDocument();

    expect(orderBody).not.toBeNull();
    const body = orderBody as unknown as {
      customer_name: string;
      customer_phone: string;
      order_type: string;
      idempotency_key: string;
      items: { product_code: string; quantity: number; note?: string }[];
    };
    expect(body.customer_name).toBe('Awa Diop');
    expect(body.customer_phone).toBe('+237600000000');
    expect(body.order_type).toBe('pickup');
    expect(typeof body.idempotency_key).toBe('string');
    expect(body.idempotency_key.length).toBeGreaterThan(0);
    expect(body.items).toEqual([{ product_code: 'BURGER-XL', quantity: 2, note: 'sans oignons' }]);

    // Suivi chargé après la commande.
    await waitFor(() => {
      expect(screen.getByText('2 × Burger XL')).toBeInTheDocument();
    });

    expect(mockedApiFetch).toHaveBeenCalledWith(
      '/public/restaurants/chez-fatou/orders/RST-PUB1',
      expect.objectContaining({ headers: { 'X-Tracking-Secret': 'synthetic-secret-A' }, _cacheBust: true }),
    );
    await userEvent.click(screen.getByRole('button', { name: 'Actualiser' }));
    expect(mockedApiFetch).toHaveBeenLastCalledWith(
      '/public/restaurants/chez-fatou/orders/RST-PUB1',
      expect.objectContaining({ headers: { 'X-Tracking-Secret': 'synthetic-secret-A' } }),
    );
    expect(screen.queryByText('synthetic-secret-A')).not.toBeInTheDocument();

    // Paiement — cash / mobile money uniquement (jamais de carte).
    expect(screen.getByRole('button', { name: 'Espèces à la réception' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Mobile money' })).toBeInTheDocument();
    expect(screen.queryByText(/carte/i)).not.toBeInTheDocument();

    // Formulaire d'avis : order_ref pré-rempli avec la référence.
    expect(screen.getByLabelText(/Référence de commande/)).toHaveValue('RST-PUB1');
  });

  it('keeps the tracking secret on replay and ignores stale tracking responses', async () => {
    let submissions = 0;
    let oldResolve: ((value: Response) => void) | undefined;
    let newReads = 0;
    const makeOrder = (reference: string, secret: string | null) => ({
      data: { reference, tracking_secret: secret, created: secret !== null, status: 'open',
        order_type: 'takeaway', subtotal_minor: 3500, tax_minor: 0, total_minor: 3500,
        currency: 'XAF', items_count: 1 },
    });
    const makeTrack = (reference: string, name: string) => jsonResponse({
      data: { reference, status: 'ready', order_type: 'takeaway', subtotal_minor: 3500,
        tax_minor: 0, total_minor: 3500, currency: 'XAF', updated_at: null,
        items: [{ name, quantity: 1, unit_price_minor: 3500, line_total_minor: 3500 }] },
    });
    mockedApiFetch.mockImplementation(async (endpoint, options) => {
      if (options?.method === 'POST') {
        submissions++;
        return jsonResponse(submissions === 1 ? makeOrder('ORDER-A', 'test-secret-A')
          : submissions === 2 ? makeOrder('ORDER-A', null) : makeOrder('ORDER-B', 'test-secret-B'));
      }
      if (endpoint.endsWith('/ORDER-A')) {
        expect(options?.headers).toEqual({ 'X-Tracking-Secret': 'test-secret-A' });
        return new Promise<Response>((resolve) => { oldResolve = resolve; });
      }
      if (endpoint.endsWith('/ORDER-B')) {
        expect(options?.headers).toEqual({ 'X-Tracking-Secret': 'test-secret-B' });
        newReads++;
        if (newReads === 1) throw Object.assign(new Error('network unavailable'), { status: 503 });
        return makeTrack('ORDER-B', 'Current item');
      }
      throw new Error('Unexpected endpoint');
    });
    renderPanel();
    const submit = async () => {
      await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
      await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));
    };
    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'QA customer');
    await userEvent.type(screen.getByLabelText(/T.l.phone/), '+12025550123');
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));
    await screen.findByText('ORDER-A');
    await userEvent.click(screen.getByRole('button', { name: 'Actualiser' }));
    expect(mockedApiFetch.mock.calls.filter(([endpoint]) => endpoint.endsWith('/ORDER-A'))).toHaveLength(1);
    await submit();
    await waitFor(() => expect(submissions).toBe(2));
    await waitFor(() => {
      const reads = mockedApiFetch.mock.calls.filter(([endpoint]) => endpoint.endsWith('/ORDER-A'));
      expect(reads).toHaveLength(2);
      expect(reads.every(([, options]) =>
        (options?.headers as Record<string, string>)?.['X-Tracking-Secret'] === 'test-secret-A',
      )).toBe(true);
    });
    await submit();
    await screen.findByText('ORDER-B');
    expect(await screen.findByRole('alert')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Actualiser' }));
    await screen.findByText('1 × Current item');
    expect(screen.queryByRole('alert')).not.toBeInTheDocument();
    expect(mockedApiFetch).toHaveBeenLastCalledWith(
      '/public/restaurants/chez-fatou/orders/ORDER-B',
      expect.objectContaining({ headers: { 'X-Tracking-Secret': 'test-secret-B' } }),
    );
    await act(async () => { oldResolve?.(makeTrack('ORDER-A', 'Old item')); });
    expect(screen.queryByText('1 × Old item')).not.toBeInTheDocument();
    expect(screen.getByText('1 × Current item')).toBeInTheDocument();
  });

  it('exige nom et téléphone avant de commander', async () => {
    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    expect(await screen.findByText('Indiquez votre nom et votre numéro de téléphone.')).toBeInTheDocument();
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  it('soumet un avis et affiche la confirmation « en attente de modération »', async () => {
    let reviewBody: Record<string, unknown> | null = null;
    mockedApiFetch.mockImplementation(async (endpoint: string, options?: RequestInit) => {
      if (endpoint === '/public/restaurants/chez-fatou/reviews' && options?.method === 'POST') {
        reviewBody = JSON.parse(String(options.body)) as Record<string, unknown>;
        return jsonResponse({ data: { status: 'pending' } }, 201);
      }
      throw new Error(`Unexpected endpoint: ${endpoint}`);
    });

    renderPanel();

    await userEvent.type(screen.getByLabelText(/Référence de commande/), 'RST-PUB1');
    await userEvent.type(screen.getByLabelText('Votre nom'), 'Awa');
    await userEvent.click(screen.getByRole('radio', { name: 'Note 4' }));
    await userEvent.type(screen.getByLabelText('Commentaire (optionnel)'), 'Très bon accueil');
    await userEvent.click(screen.getByRole('button', { name: "Envoyer l'avis" }));

    await waitFor(() => {
      expect(screen.getByText('Avis soumis, en attente de modération.')).toBeInTheDocument();
    });
    expect(reviewBody).toEqual({
      order_ref: 'RST-PUB1',
      rating: 4,
      comment: 'Très bon accueil',
      author_name: 'Awa',
    });
  });

  // #10227 — la livraison exige une adresse : le champ doit exister, être
  // envoyé, et un 422 d'adresse ne doit JAMAIS être présenté comme un produit
  // indisponible.
  it('affiche le champ adresse uniquement en livraison et l’envoie', async () => {
    let orderBody: Record<string, unknown> | null = null;
    mockedApiFetch.mockImplementation(async (endpoint: string, options?: RequestInit) => {
      if (endpoint === '/public/restaurants/chez-fatou/orders' && options?.method === 'POST') {
        orderBody = JSON.parse(String(options.body)) as Record<string, unknown>;
        return jsonResponse({
          data: {
            reference: 'RST-LIV1',
            status: 'open',
            order_type: 'delivery',
            subtotal_minor: 3500,
            tax_minor: 0,
            total_minor: 3500,
            currency: 'XAF',
            items_count: 1,
            created: true,
          },
        });
      }
      if (endpoint === '/public/restaurants/chez-fatou/orders/RST-LIV1') {
        return jsonResponse({
          data: {
            reference: 'RST-LIV1',
            status: 'open',
            order_type: 'delivery',
            subtotal_minor: 3500,
            tax_minor: 0,
            total_minor: 3500,
            currency: 'XAF',
            items: [{ name: 'Burger XL', quantity: 1, unit_price_minor: 3500, line_total_minor: 3500 }],
            updated_at: '2026-12-04T10:00:00Z',
          },
        });
      }
      throw new Error(`Unexpected endpoint: ${endpoint}`);
    });

    renderPanel();

    // Le champ n'existe pas tant qu'on reste en retrait.
    expect(screen.queryByLabelText('Adresse de livraison')).not.toBeInTheDocument();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.selectOptions(screen.getByLabelText('Mode de retrait'), 'delivery');

    const address = screen.getByLabelText('Adresse de livraison');
    expect(address).toBeInTheDocument();
    await userEvent.selectOptions(
      screen.getByLabelText('Zone de livraison'),
      String(deliveryZones[0].id),
    );
    await userEvent.type(address, '12 rue des Palmiers, Douala');
    await userEvent.type(
      screen.getByLabelText('Instructions de livraison (optionnel)'),
      'Portail bleu',
    );

    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    await waitFor(() => {
      expect(screen.getByText('RST-LIV1')).toBeInTheDocument();
    });

    const body = orderBody as unknown as {
      order_type: string;
      delivery_address?: string;
      delivery_instructions?: string;
      delivery_zone_id?: number;
    };
    expect(body.order_type).toBe('delivery');
    expect(body.delivery_address).toBe('12 rue des Palmiers, Douala');
    expect(body.delivery_instructions).toBe('Portail bleu');
    expect(body.delivery_zone_id).toBe(deliveryZones[0].id);
  });

  // #10219 — la zone porte le frais : sans elle, le total serait faux, donc on
  // refuse AVANT l'appel et on n'envoie jamais une livraison sans zone.
  it('exige une zone de livraison et affiche le minimum de la zone', async () => {
    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.selectOptions(screen.getByLabelText('Mode de retrait'), 'delivery');
    await userEvent.type(
      screen.getByLabelText('Adresse de livraison'),
      '12 rue des Palmiers, Douala',
    );
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    expect(
      await screen.findByText('Choisissez votre zone de livraison pour être livré.'),
    ).toBeInTheDocument();
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  it('refuse une commande sous le minimum de la zone choisie', async () => {
    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.selectOptions(screen.getByLabelText('Mode de retrait'), 'delivery');
    await userEvent.selectOptions(
      screen.getByLabelText('Zone de livraison'),
      String(deliveryZones[1].id),
    );
    await userEvent.type(
      screen.getByLabelText('Adresse de livraison'),
      '12 rue des Palmiers, Douala',
    );
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    expect(
      await screen.findByText(
        "Le montant minimum de cette zone n'est pas atteint. Ajoutez un article.",
      ),
    ).toBeInTheDocument();
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  // #10217 — un client allergique doit lire les allergènes avant de commander.
  it('affiche les allergènes déclarés sur le produit', () => {
    render(
      <RestaurantOrderPanel
        locale="fr"
        slug="chez-fatou"
        menu={[
          {
            name: 'Plats',
            products: [
              {
                code: 'PAD-THAI',
                name: 'Pad Thaï',
                description: null,
                price_minor: 4200,
                currency: 'XAF',
                allergens: [
                  { code: 'peanuts', presence: 'contains' },
                  { code: 'soybeans', presence: 'may_contain' },
                ],
              },
            ],
          },
        ]}
        initialReviews={[]}
        initialReviewsMeta={null}
        deliveryZones={deliveryZones}
      />,
    );

    expect(screen.getByText('Arachides')).toBeInTheDocument();
    expect(screen.getByText(/Soja · traces possibles/)).toBeInTheDocument();
  });

  it('n’affiche aucune pastille quand rien n’est déclaré', () => {
    renderPanel();

    expect(screen.queryByLabelText('Allergènes')).not.toBeInTheDocument();
  });

  it('bloque une livraison sans adresse sans appeler l’API', async () => {
    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.selectOptions(screen.getByLabelText('Mode de retrait'), 'delivery');
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    expect(
      await screen.findByText("Indiquez l'adresse de livraison pour être livré."),
    ).toBeInTheDocument();
    expect(mockedApiFetch).not.toHaveBeenCalled();
  });

  it('affiche le message serveur d’un 422 au lieu d’accuser le panier', async () => {
    mockedApiFetch.mockRejectedValue(
      Object.assign(new Error('The delivery address field is required.'), { status: 422 }),
    );

    renderPanel();

    await userEvent.click(screen.getByLabelText('Ajouter Burger XL'));
    await userEvent.type(screen.getByLabelText('Nom'), 'Awa Diop');
    await userEvent.type(screen.getByLabelText('Téléphone'), '+237600000000');
    await userEvent.click(screen.getByRole('button', { name: /Valider la commande/ }));

    expect(
      await screen.findByText('The delivery address field is required.'),
    ).toBeInTheDocument();
    expect(
      screen.queryByText("Un article de votre panier n'est plus disponible en ligne."),
    ).not.toBeInTheDocument();
  });

  it('affiche le message doublon (409) du formulaire d’avis', async () => {
    mockedApiFetch.mockRejectedValue(Object.assign(new Error('409'), { status: 409 }));

    renderPanel();

    await userEvent.type(screen.getByLabelText(/Référence de commande/), 'RST-PUB1');
    await userEvent.type(screen.getByLabelText('Votre nom'), 'Awa');
    await userEvent.click(screen.getByRole('button', { name: "Envoyer l'avis" }));

    await waitFor(() => {
      expect(screen.getByText('Un avis a déjà été déposé pour cette commande.')).toBeInTheDocument();
    });
  });
});
