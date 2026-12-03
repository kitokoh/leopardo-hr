import React, { useRef, useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ScreenHeader } from '../../components/ScreenHeader';
import { Card, InfoRow, Section } from '../../components/Card';
import { Button } from '../../components/Button';
import { TextField } from '../../components/TextField';
import { colors, radius, spacing, typography } from '../../theme';
import { useCart } from '../../hooks/useCart';
import { createRestaurantOrder, newIdempotencyKey } from '../../api/public';
import { classifyFailure, type PublicApiFailure } from '../../api/client';
import { formatMoney } from '../../utils/format';
import { usePublicI18n } from '../../i18n';
import type { ScreenProps } from '../../navigation/types';

/**
 * CHECKOUT RESTAURANT.
 *
 * ## La cle d'idempotence survit au retry
 *
 * Elle est generee UNE fois (`useRef`) et reutilisee tant que la commande
 * n'a pas abouti. Un double tap ou un retry reseau renvoie donc la meme
 * commande (201 puis 200), jamais deux repas prepares.
 *
 * ## Le total affiche n'est pas le total contractuel
 *
 * Le panier local donne une estimation ; le serveur relit les prix en base.
 * L'ecran le dit explicitement pour ne pas laisser croire a un prix garanti.
 */
export function RestaurantCheckoutScreen({ navigation, route }: ScreenProps<'RestaurantCheckout'>) {
  const { slug, restaurantName } = route.params;
  const { t, locale } = usePublicI18n();
  const cart = useCart();
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [note, setNote] = useState('');
  const [orderType, setOrderType] = useState<'pickup' | 'delivery'>('pickup');
  const [submitting, setSubmitting] = useState(false);
  const [failure, setFailure] = useState<PublicApiFailure | null>(null);
  const [errors, setErrors] = useState<{ name?: string; phone?: string }>({});

  const idempotencyKey = useRef(newIdempotencyKey());

  const submit = async () => {
    const nextErrors: { name?: string; phone?: string } = {};
    if (name.trim().length < 2) nextErrors.name = t.common.enterYourName;
    if (phone.trim().length < 6) nextErrors.phone = t.shop.phoneRequired;
    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) return;
    if (cart.lines.length === 0) return;

    setSubmitting(true);
    setFailure(null);
    try {
      const result = await createRestaurantOrder({
        slug,
        customerName: name.trim(),
        customerPhone: phone.trim(),
        orderType,
        note: note.trim() || undefined,
        items: cart.lines.map((line) => ({ product_code: line.key, quantity: line.quantity })),
        idempotencyKey: idempotencyKey.current,
      });
      cart.clear();
      navigation.replace('Confirmation', {
        title: t.restaurant.confirmationTitle,
        reference: result.reference,
        code: result.tracking_secret,
        message: t.restaurant.confirmationMessage(restaurantName),
        totalMinor: result.total_minor,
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
      <ScreenHeader title={t.restaurant.checkoutTitle} subtitle={restaurantName} onBack={() => navigation.goBack()} />
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <View style={styles.content}>
          <Section title={t.restaurant.summarySection}>
            <Card>
              {cart.lines.map((line) => (
                <InfoRow
                  key={line.key}
                  label={`${line.quantity} \u00d7 ${line.label}`}
                  value={formatMoney(line.unitMinor * line.quantity, 'XOF', locale)}
                />
              ))}
              <View style={styles.divider} />
              <InfoRow label={t.common.estimateLabel} value={formatMoney(cart.totalMinor, 'XOF', locale)} strong />
              <Text style={styles.disclaimer}>{t.restaurant.estimateNote}</Text>
            </Card>
          </Section>

          <Section title={t.restaurant.fulfillmentSection}>
            <View style={styles.typeRow}>
              {(['pickup', 'delivery'] as const).map((value) => {
                const active = orderType === value;
                return (
                  <Button
                    key={value}
                    label={value === 'pickup' ? t.restaurant.takeaway : t.restaurant.delivery}
                    variant={active ? 'primary' : 'secondary'}
                    onPress={() => setOrderType(value)}
                    style={styles.typeButton}
                  />
                );
              })}
            </View>
          </Section>

          <Section title={t.restaurant.yourDetails}>
            <TextField
              label={t.common.nameLabel}
              required
              value={name}
              onChangeText={setName}
              placeholder={t.common.namePlaceholder}
              autoCapitalize="words"
              error={errors.name}
            />
            <TextField
              label={t.common.phoneLabel}
              required
              value={phone}
              onChangeText={setPhone}
              placeholder={t.common.phonePlaceholder}
              keyboardType="phone-pad"
              error={errors.phone}
            />
            <TextField
              label={t.restaurant.kitchenNoteLabel}
              value={note}
              onChangeText={setNote}
              placeholder={t.restaurant.kitchenNotePlaceholder}
              multiline
              numberOfLines={3}
              style={styles.multiline}
            />
          </Section>

          {failure ? (
            <Card style={styles.failureCard}>
              <Text style={styles.failureTitle}>{t.restaurant.failedTitle}</Text>
              <Text style={styles.failureText}>{failure.message}</Text>
            </Card>
          ) : null}

          <Button
            label={submitting ? t.common.sending : t.restaurant.submitOrder}
            onPress={submit}
            loading={submitting}
            disabled={cart.lines.length === 0}
            style={styles.submit}
          />
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  flex: { flex: 1 },
  content: { paddingHorizontal: spacing.lg, paddingBottom: spacing.xxl },
  divider: { height: 1, backgroundColor: colors.border, marginVertical: spacing.sm },
  disclaimer: { color: colors.textFaint, fontSize: typography.caption, marginTop: spacing.sm, lineHeight: 16 },
  typeRow: { flexDirection: 'row', gap: spacing.md },
  typeButton: { flex: 1 },
  multiline: { minHeight: 80, textAlignVertical: 'top' },
  failureCard: { borderColor: colors.danger, backgroundColor: '#FEF2F2', marginTop: spacing.lg },
  failureTitle: { color: colors.danger, fontSize: typography.subheading, fontWeight: '700' },
  failureText: { color: colors.danger, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  submit: { marginTop: spacing.xl },
});
