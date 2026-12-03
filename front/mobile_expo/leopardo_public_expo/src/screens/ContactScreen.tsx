import React, { useRef, useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ScreenHeader } from '../components/ScreenHeader';
import { Card, Section } from '../components/Card';
import { Button } from '../components/Button';
import { TextField } from '../components/TextField';
import { colors, spacing, typography } from '../theme';
import { newIdempotencyKey, sendContactRequest } from '../api/public';
import { classifyFailure, type PublicApiFailure } from '../api/client';
import { CONTACT_TARGET_TYPES } from '../verticals/registry';
import { usePublicI18n } from '../i18n';
import type { ScreenProps } from '../navigation/types';

/**
 * DEMANDE DE CONTACT — `POST /public/contact-requests`.
 *
 * ## Le contrat reel, pas celui qu'on imagine
 *
 * `StorePublicContactRequest` exige :
 *  - `sender_name`, `sender_email` (**obligatoire**), `sender_phone` ;
 *  - `consent` (`required|accepted`) ;
 *  - `idempotency_key` (8 a 80 caracteres).
 *
 * Envoyer `name`/`email`/`phone` comme on le ferait naturellement produirait
 * un 422. Les noms de champs ci-dessous sont ceux du FormRequest.
 *
 * ## Le type est verifie AVANT l'envoi
 *
 * `target_type` doit appartenir a `PublicProfileLocator::types()`. Un type
 * absent (ex. `pharmacy`) est refuse en 422 : l'ecran le detecte donc en
 * amont et affiche un motif, plutot que de laisser remplir un formulaire pour
 * rien.
 */
export function ContactScreen({ navigation, route }: ScreenProps<'Contact'>) {
  const { targetType, targetSlug, targetName } = route.params;
  const { t, locale } = usePublicI18n();
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [consent, setConsent] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [failure, setFailure] = useState<PublicApiFailure | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});

  // Conservee jusqu'au succes : un retry reseau renvoie la meme demande.
  const idempotencyKey = useRef(newIdempotencyKey());

  const supported = CONTACT_TARGET_TYPES.has(targetType);

  const submit = async () => {
    const next: Record<string, string> = {};
    if (name.trim().length < 2) next.name = t.common.enterYourName;
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
      next.email = t.contact.invalidEmail;
    }
    if (message.trim().length < 10) next.message = t.contact.messageTooShort;
    if (!consent) next.consent = t.contact.consentRequired;
    setErrors(next);
    if (Object.keys(next).length > 0) return;

    setSubmitting(true);
    setFailure(null);
    try {
      const result = await sendContactRequest({
        targetType,
        targetSlug,
        senderName: name.trim(),
        senderEmail: email.trim(),
        senderPhone: phone.trim() || undefined,
        message: message.trim(),
        idempotencyKey: idempotencyKey.current,
      });
      navigation.replace('Confirmation', {
        title: t.contact.confirmationTitle,
        reference: result.reference ?? '\u2014',
        message: t.contact.confirmationMessage(targetName),
      });
    } catch (error) {
      setFailure(classifyFailure(error, locale));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader title={t.contact.title} subtitle={targetName} onBack={() => navigation.goBack()} />
      <KeyboardAvoidingView style={styles.flex} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.content}>
          {!supported ? (
            <Card style={styles.blockerCard}>
              <Text style={styles.blockerTitle}>{t.contact.unavailableTitle}</Text>
              <Text style={styles.blockerText}>{t.verticals.health.blocker}</Text>
            </Card>
          ) : (
            <>
              <Section title={t.contact.sectionTitle}>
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
                  label={t.common.emailLabel}
                  required
                  value={email}
                  onChangeText={setEmail}
                  placeholder={t.common.emailPlaceholder}
                  keyboardType="email-address"
                  autoCapitalize="none"
                  autoCorrect={false}
                  error={errors.email}
                  hint={t.contact.invalidEmail}
                />
                <TextField
                  label={t.common.phoneLabel}
                  value={phone}
                  onChangeText={setPhone}
                  placeholder={t.common.phonePlaceholder}
                  keyboardType="phone-pad"
                />
                <TextField
                  label={t.contact.messageLabel}
                  required
                  value={message}
                  onChangeText={setMessage}
                  placeholder={t.contact.messagePlaceholder}
                  multiline
                  numberOfLines={5}
                  style={styles.multiline}
                  error={errors.message}
                />
              </Section>

              <Card style={styles.consentCard}>
                <Button
                  label={consent ? t.contact.consentAccepted : t.contact.consentText}
                  variant={consent ? 'primary' : 'secondary'}
                  onPress={() => setConsent((v) => !v)}
                />
                <Text style={styles.consentText}>{t.contact.privacyHint}</Text>
                {errors.consent ? <Text style={styles.error}>{errors.consent}</Text> : null}
              </Card>

              {failure ? (
                <Card style={styles.failureCard}>
                  <Text style={styles.failureTitle}>{t.contact.failedTitle}</Text>
                  <Text style={styles.failureText}>{failure.message}</Text>
                </Card>
              ) : null}

              <Button
                label={submitting ? t.common.sending : t.contact.submit}
                onPress={submit}
                loading={submitting}
                style={styles.submit}
              />
            </>
          )}
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  flex: { flex: 1 },
  content: { paddingHorizontal: spacing.lg, paddingBottom: spacing.xxl },
  multiline: { minHeight: 110, textAlignVertical: 'top' },
  consentCard: { marginTop: spacing.lg, gap: spacing.sm },
  consentText: { color: colors.textFaint, fontSize: typography.caption, lineHeight: 16 },
  error: { color: colors.danger, fontSize: typography.caption },
  blockerCard: { backgroundColor: colors.surfaceAlt, borderColor: colors.border, marginTop: spacing.lg },
  blockerTitle: { color: colors.text, fontSize: typography.subheading, fontWeight: '700' },
  blockerText: { color: colors.textMuted, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  failureCard: { borderColor: colors.danger, backgroundColor: '#FEF2F2', marginTop: spacing.lg },
  failureTitle: { color: colors.danger, fontSize: typography.subheading, fontWeight: '700' },
  failureText: { color: colors.danger, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  submit: { marginTop: spacing.xl },
});
