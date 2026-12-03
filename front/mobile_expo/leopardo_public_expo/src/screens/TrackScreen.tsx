import React, { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ScreenHeader } from '../components/ScreenHeader';
import { Card, InfoRow, Section } from '../components/Card';
import { Button } from '../components/Button';
import { TextField } from '../components/TextField';
import { colors, radius, spacing, typography } from '../theme';
import {
  trackMarketOrder,
  trackRestaurantOrder,
  trackRide,
  trackStayReservation,
  type TrackedOrder,
} from '../api/public';
import { classifyFailure, type PublicApiFailure } from '../api/client';
import { formatMoney, statusLabel } from '../utils/format';
import { statusColor } from '../theme';
import { usePublicI18n } from '../i18n';
import type { ScreenProps } from '../navigation/types';

/**
 * SUIVI SANS COMPTE — reference + code.
 *
 * Chaque verticale a son propre contrat de suivi, avec son propre nom de
 * parametre (`secret`, `code`, `token`). L'utilisateur choisit la verticale ;
 * l'app envoie le bon parametre. Envoyer `code` a un endpoint qui attend
 * `secret` renverrait 404 et ferait croire que la commande n'existe pas.
 */
type TrackKind = 'restaurant' | 'stay' | 'ride' | 'market';

export function TrackScreen({ navigation }: ScreenProps<'Track'>) {
  const { t, locale } = usePublicI18n();
  const kinds: { key: TrackKind; label: string; hint: string }[] = [
    { key: 'restaurant', label: t.track.kinds.restaurant.label, hint: t.track.kinds.restaurant.hint },
    { key: 'stay', label: t.track.kinds.stay.label, hint: t.track.kinds.stay.hint },
    { key: 'ride', label: t.track.kinds.ride.label, hint: t.track.kinds.ride.hint },
    { key: 'market', label: t.track.kinds.market.label, hint: t.track.kinds.market.hint },
  ];
  const [kind, setKind] = useState<TrackKind>('restaurant');
  const [slug, setSlug] = useState('');
  const [reference, setReference] = useState('');
  const [code, setCode] = useState('');
  const [result, setResult] = useState<TrackedOrder | null>(null);
  const [failure, setFailure] = useState<PublicApiFailure | null>(null);
  const [loading, setLoading] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const submit = async () => {
    const next: Record<string, string> = {};
    if (reference.trim().length < 3) next.reference = t.track.referenceRequired;
    if (code.trim().length < 3) next.code = t.track.codeRequired;
    if (kind === 'restaurant' && slug.trim().length < 2) next.slug = t.track.slugRequired;
    setErrors(next);
    if (Object.keys(next).length > 0) return;

    setLoading(true);
    setFailure(null);
    setResult(null);
    try {
      let tracked: TrackedOrder;
      if (kind === 'restaurant') {
        tracked = await trackRestaurantOrder({ slug: slug.trim(), reference: reference.trim(), secret: code.trim() });
      } else if (kind === 'stay') {
        tracked = await trackStayReservation({ reference: reference.trim(), code: code.trim() });
      } else if (kind === 'ride') {
        tracked = await trackRide({ reference: reference.trim(), code: code.trim() });
      } else {
        tracked = await trackMarketOrder({ reference: reference.trim(), token: code.trim() });
      }
      setResult(tracked);
    } catch (error) {
      setFailure(classifyFailure(error, locale));
    } finally {
      setLoading(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader title={t.track.title} subtitle={t.track.subtitle} onBack={() => navigation.goBack()} />
      <View style={styles.content}>
        <View style={styles.kindRow}>
          {kinds.map((item) => {
            const active = kind === item.key;
            return (
              <Pressable
                key={item.key}
                accessibilityRole="button"
                accessibilityState={{ selected: active }}
                onPress={() => {
                  setKind(item.key);
                  setResult(null);
                  setFailure(null);
                }}
                style={[styles.kindChip, active && styles.kindChipActive]}
              >
                <Text style={[styles.kindText, active && styles.kindTextActive]}>{item.label}</Text>
              </Pressable>
            );
          })}
        </View>

        <Text style={styles.hint}>{kinds.find((k) => k.key === kind)?.hint}</Text>

        {kind === 'restaurant' ? (
          <TextField label={t.track.restaurantSlugLabel} required value={slug} onChangeText={setSlug} placeholder={t.track.restaurantSlugPlaceholder} autoCapitalize="none" autoCorrect={false} error={errors.slug} />
        ) : null}
        <TextField label={t.common.referenceLabel} required value={reference} onChangeText={setReference} placeholder={t.track.referencePlaceholder} autoCapitalize="characters" autoCorrect={false} error={errors.reference} />
        <TextField label={t.track.codeLabel} required value={code} onChangeText={setCode} placeholder={t.track.codePlaceholder} autoCapitalize="none" autoCorrect={false} error={errors.code} />

        <Button label={loading ? t.common.loading : t.track.submit} onPress={submit} loading={loading} style={styles.submit} />

        {failure ? (
          <Card style={styles.failureCard}>
            <Text style={styles.failureTitle}>
              {failure.kind === 'notFound' ? t.track.notFoundTitle : t.track.failedTitle}
            </Text>
            <Text style={styles.failureText}>
              {failure.kind === 'notFound'
                ? t.track.notFoundHint
                : failure.message}
            </Text>
          </Card>
        ) : null}

        {result ? (
          <Section title={t.track.resultSectionTitle}>
            <Card>
              <InfoRow label={t.common.referenceLabel} value={result.reference} strong />
              <InfoRow label={t.common.statusLabel} value={statusLabel(result.status, locale)} strong />
              {result.detail ? <InfoRow label={t.common.detailLabel} value={result.detail} /> : null}
              {result.total_minor !== null ? (
                <InfoRow label={t.common.amountLabel} value={formatMoney(result.total_minor, result.currency, locale)} />
              ) : null}
              <View style={[styles.statusDot, { backgroundColor: statusColor(result.status) }]} />
            </Card>
          </Section>
        ) : null}
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  content: { paddingHorizontal: spacing.lg, paddingBottom: spacing.xxl },
  kindRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm, marginBottom: spacing.md },
  kindChip: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.lg,
    paddingVertical: spacing.sm,
  },
  kindChipActive: { backgroundColor: colors.primary, borderColor: colors.primary },
  kindText: { color: colors.textMuted, fontSize: typography.body, fontWeight: '600' },
  kindTextActive: { color: colors.white },
  hint: { color: colors.textFaint, fontSize: typography.caption, marginBottom: spacing.lg, lineHeight: 16 },
  submit: { marginTop: spacing.sm },
  failureCard: { borderColor: colors.danger, backgroundColor: '#FEF2F2', marginTop: spacing.lg },
  failureTitle: { color: colors.danger, fontSize: typography.subheading, fontWeight: '700' },
  failureText: { color: colors.danger, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  statusDot: { width: 10, height: 10, borderRadius: 5, marginTop: spacing.md },
});
