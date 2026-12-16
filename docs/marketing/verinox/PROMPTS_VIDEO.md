# Prompts de production vidéo — Verinox

Les prompts servent à produire des images d’ambiance et des plans de coupe. Les écrans, le texte et le mot-symbole doivent venir de la capture ou des assets Verinox validés ; un générateur ne doit jamais les recréer.

## Prompt maître — film VX-01

```text
Create a restrained 45-second brand introduction for Verinox, an independent Turkish business digital-infrastructure brand. The film is about helping a business understand the visible service categories: domain names, web hosting, VDS and corporate email. It is a catalog introduction, not a product checkout demonstration.

Visual language: calm, precise, contemporary, human-scale business photography; natural light; minimal camera movement; generous negative space; crisp editorial composition. Use the Verinox palette only: teal #0B796D, mint #D8F3E8, paper #F7F9F7, ink #102B34, night #09232B, muted #62767A and a small lime #C6F36B accent. Keep every scene uncluttered and accessible on a phone.

Show abstract but believable business environments and non-readable interface placeholders. Leave clean space for real Turkish titles and screenshots to be composited by the editor. The editor will add the approved Verinox wordmark and the exact screens from the validated website build.

Do not generate or imitate any logo, text, UI, browser, domain availability result, price, cart, checkout, payment, activation status, service uptime dashboard, customer testimonial, review, certification, partner logo or provider brand. Do not imply that an order can be placed or a service is active. No fabricated statistics, guarantees or geographic claims. No voiceover text baked into the image. End on a clean paper background reserved for the official wordmark and signature.
```

## Prompts de plans de coupe

### Entreprise — 6 secondes

```text
Turkish small-business owner in a quiet, well-lit workspace, preparing a simple digital presence. Documentary realism, natural daylight, restrained teal and paper accents, no visible screens or readable text, no logos, no stock-photo handshake, camera remains steady, vertical-safe composition with open space on the right.
```

### Catégories — 8 secondes

```text
Four abstract editorial cards representing a domain, web hosting, a virtual server and business email. Use simple geometric shapes, not product screenshots. Verinox teal and mint against paper. Do not show prices, availability, server specifications, checkout or claims. Leave card labels blank for Turkish typography added by the editor.
```

### Signature — 5 secondes

```text
Minimal paper-colored end frame, one thin teal line and a small mint accent, very subtle motion, large clear negative space centered for the official Verinox wordmark and existing Turkish signature to be composited later. Do not draw letters or a logo.
```

## Prompt voix off

```text
Read the supplied Turkish script in clear, warm, professional Istanbul Turkish. Natural conversational pace, calm confidence, no sales pressure, no exaggerated enthusiasm. Pronounce Verinox consistently as “Ve-ri-noks”. Do not paraphrase, add claims, add a call to purchase or change product availability. Provide clean takes with two seconds of silence at the beginning and end. Deliver 48 kHz WAV plus a separate text transcript.
```

## Montage et livrables

- Enregistrer les captures de l’interface finale et leur SHA dans la fiche de production avant le montage.
- Composer le mot-symbole officiel et les cartons depuis les sources web ; ne jamais demander à l’IA de dessiner des lettres.
- Exporter VX-01 1920×1080, VX-02 1920×1080 et 1080×1920, VX-03 1080×1920 ; H.264/AAC, sous-titres séparés `.srt`/`.vtt`.
- Refaire la vérification des pages, du CTA et de l’URL au moment de l’export. Une vidéo de préproduction ne vaut pas preuve de disponibilité commerciale.
