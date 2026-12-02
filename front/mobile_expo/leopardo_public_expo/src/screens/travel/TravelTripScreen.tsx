import React, { useRef, useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ScreenHeader } from '../../components/ScreenHeader';
import { ScreenState } from '../../components/ScreenState';
import { Card, InfoRow, Section } from '../../components/Card';
import { Button } from '../../components/Button';
import { TextField } from '../../components/TextField';
import { colors, spacing, typography } from '../../theme';
import { useAsync } from '../../hooks/useAsync';
import { createTravelBooking, newIdempotencyKey, searchTrips } from '../../api/public';
import { classifyFailure, type PublicApiFailure } from '../../api/client';
import { formatDateTime, formatMoney } from '../../utils/format';
import { usePublicI18n } from '../../i18n';
import type { ScreenProps } from '../../navigation/types';

/**
 * RESERVATION D'UN TRAJET — `POST /public/travel/marketplace/bookings`.
 *
 * Contrat : `idempotency_key` OBLIGATOIRE, et CHAQUE passager exige
 * `age_category` + `class_id`. La classe est celle du tarif choisi : on
 * reprend la premiere classe tarifee du trajet, jamais une valeur inventee.
 */
export function TravelTripScreen({ navigation, route }: ScreenProps<'TravelTrip'>) {
  const { tripId } = route.params;
  const { t, locale } = usePublicI18n();
  const [passengerName, setPassengerName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [failure, setFailure] = useState<PublicApiFailure | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const idempotencyKey = useRef(newIdempotencyKey());

  // Le trajet est relu par la recherche : l'endpoint `show` exige un id
  // numerique et renvoie le meme DTO. On filtre sur l'id recu.
  const state = useAsync(async () => {
    const trips = await searchTrips({});
    return trips.find((trip) => trip.id === tripId) ?? null;
  }, [tripId]);

  const trip = state.data;
  const classId = trip?.prices[0]?.class_id ?? null;

  const submit = async () => {
    const next: Record<string, string> = {};
    if (passengerName.trim().length < 2) next.name = t.common.enterYourName;
    if (!email.trim() && !phone.trim()) next.contact = t.common.leaveEmailOrPhone;
    if (classId === null) next.cls = t.travel.noFareError;
    setErrors(next);
    if (Object.keys(next).length > 0) return;

    setSubmitting(true);
    setFailure(null);
    try {
      const result = await createTravelBooking({
        tripId,
        passengers: [
          {
            full_name: passengerName.trim(),
            age_category: 'adult',
            class_id: classId as number,
          },
        ],
        contactEmail: email.trim() || undefined,
        contactPhone: phone.trim() || undefined,
        idempotencyKey: idempotencyKey.current,
      });
      navigation.replace('Confirmation', {
        title: t.travel.confirmationTitle,
        reference: result.reference,
        message: t.travel.confirmationMessage,
        totalMinor: result.total_amount_minor,
        currency: result.currency,
      });
    } catch (error) {
      setFailure(classifyFailure(error, locale));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader title={t.travel.tripTitle} onBack={() => navigation.goBack()} />
      <ScreenState
        loading={state.loading}
        failure={state.failure}
        onRetry={state.retry}
        refreshing={state.refreshing}
        onRefresh={state.reload}
        isEmpty={trip === null}
        emptyTitle={t.travel.tripNotFoundTitle}
        emptyMessage={t.travel.tripNotFoundMessage}
      >
        {trip ? (
          <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
            <View style={styles.content}>
              <Card style={styles.tripCard}>
                <Text style={styles.route}>
                  {trip.origin_city?.name} \u2192 {trip.destination_city?.name}
                </Text>
                <InfoRow label={t.travel.departureLabel} value={formatDateTime(trip.departure_date, trip.departure_time, locale)} />
                {trip.arrival_date ? (
                  <InfoRow label={t.travel.arrivalLabel} value={formatDateTime(trip.arrival_date, trip.arrival_time, locale)} />
                ) : null}
                <InfoRow label={t.travel.availableSeatsLabel} value={String(trip.available_seats)} />
                {trip.agency.name ? <InfoRow label={t.travel.agencyLabel} value={trip.agency.name} /> : null}
                <InfoRow
                  label={t.travel.adultFareLabel}
                  value={
                    trip.prices[0]
                      ? formatMoney(trip.prices[0].adult_price_minor, trip.prices[0].currency, locale)
                      : t.common.toConfirm
                  }
                  strong
                />
              </Card>

              <Section title={t.travel.passengerSection}>
                <TextField label={t.common.fullNameLabel} required value={passengerName} onChangeText={setPassengerName} placeholder={t.common.fullNamePlaceholder} autoCapitalize="words" error={errors.name} />
                <TextField label={t.common.emailLabel} value={email} onChangeText={setEmail} placeholder={t.common.emailPlaceholder} keyboardType="email-address" autoCapitalize="none" error={errors.contact} />
                <TextField label={t.common.phoneLabel} value={phone} onChangeText={setPhone} placeholder={t.common.phonePlaceholder} keyboardType="phone-pad" />
              </Section>

              {failure ? (
                <Card style={styles.failureCard}>
                  <Text style={styles.failureTitle}>{t.travel.failedTitle}</Text>
                  <Text style={styles.failureText}>{failure.message}</Text>
                </Card>
              ) : null}

              <Button
                label={submitting ? t.common.sending : t.travel.submitBooking}
                onPress={submit}
                loading={submitting}
                disabled={trip.available_seats <= 0}
                style={styles.submit}
              />
              {trip.available_seats <= 0 ? (
                <Text style={styles.hint}>{t.travel.tripFullHint}</Text>
              ) : null}
            </View>
          </KeyboardAvoidingView>
        ) : null}
      </ScreenState>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  flex: { flex: 1 },
  content: { paddingHorizontal: spacing.lg, paddingBottom: spacing.xxl },
  tripCard: { gap: spacing.xs },
  route: { color: colors.text, fontSize: typography.title, fontWeight: '800', letterSpacing: -0.5, marginBottom: spacing.sm },
  failureCard: { borderColor: colors.danger, backgroundColor: '#FEF2F2', marginTop: spacing.lg },
  failureTitle: { color: colors.danger, fontSize: typography.subheading, fontWeight: '700' },
  failureText: { color: colors.danger, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  submit: { marginTop: spacing.xl },
  hint: { color: colors.textFaint, fontSize: typography.caption, textAlign: 'center', marginTop: spacing.md },
});
