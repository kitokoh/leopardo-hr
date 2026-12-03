import React, { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { ScreenHeader } from '../../components/ScreenHeader';
import { Card, Section } from '../../components/Card';
import { Button } from '../../components/Button';
import { TextField } from '../../components/TextField';
import { colors, spacing, typography } from '../../theme';
import { blockerFor, journeyByCode } from '../../verticals/registry';
import { usePublicI18n } from '../../i18n';
import type { ScreenProps } from '../../navigation/types';

/**
 * SCOLARITE — portail a jeton.
 *
 * `GET /edu-manager/portal/{token}` est public mais exige le JETON remis par
 * l'etablissement : il n'y a ni annuaire public ni inscription libre, et
 * c'est voulu (donnees de mineurs). L'app propose donc la saisie du lien recu.
 *
 * ## Ce que cet ecran ne fait pas
 *
 * Il n'appelle PAS le portail : le jeton est un secret a usage unique, et le
 * parcours complet (consultation des notes, absences, paiements) est servi par
 * la page web du portail. L'app oriente vers ce lien plutot que de dupliquer
 * un contrat qui n'est pas concu pour un client mobile.
 */
export function EducationScreen({ navigation }: ScreenProps<'Education'>) {
  const { t } = usePublicI18n();
  const [token, setToken] = useState('');
  const [error, setError] = useState<string | null>(null);
  const hasCatalogBlocker = Boolean(blockerFor(journeyByCode('education')!, 'catalog'));

  const openPortal = () => {
    const cleaned = token.trim();
    if (cleaned.length < 8) {
      setError(t.education.codeTooShort);
      return;
    }
    setError(null);
    // Le portail est une page web servie par l'API : on ne peut pas la rendre
    // dans l'app sans dupliquer son contrat. On indique donc l'adresse exacte.
    navigation.navigate('Confirmation', {
      title: t.education.portalDialogTitle,
      reference: cleaned,
      message: t.education.portalDialogBody,
    });
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader title={t.education.title} subtitle={t.education.subtitle} onBack={() => navigation.goBack()} />
      <View style={styles.content}>
        <Card style={styles.hero}>
          <Text style={styles.heroTitle}>{t.education.heroTitle}</Text>
          <Text style={styles.heroText}>{t.education.heroBody}</Text>
        </Card>

        {hasCatalogBlocker ? (
          <Card style={styles.blockerCard}>
            <Text style={styles.blockerTitle}>{t.education.noDirectoryTitle}</Text>
            <Text style={styles.blockerText}>{t.verticals.education.blocker}</Text>
          </Card>
        ) : null}

        <Section title={t.education.haveLinkSection}>
          <TextField
            label={t.education.portalCodeLabel}
            required
            value={token}
            onChangeText={setToken}
            placeholder={t.education.portalCodePlaceholder}
            autoCapitalize="none"
            autoCorrect={false}
            error={error}
          />
          <Button label={t.education.openPortal} onPress={openPortal} />
        </Section>

        <Section title={t.education.noLinkSection}>
          <Card>
            <Text style={styles.helpText}>{t.education.noLinkBody}</Text>
          </Card>
        </Section>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  content: { paddingHorizontal: spacing.lg, paddingBottom: spacing.xxl },
  hero: { gap: spacing.sm },
  heroTitle: { color: colors.text, fontSize: typography.heading, fontWeight: '700', letterSpacing: -0.3 },
  heroText: { color: colors.textMuted, fontSize: typography.body, lineHeight: 20 },
  blockerCard: { marginTop: spacing.md, backgroundColor: colors.surfaceAlt, borderColor: colors.border },
  blockerTitle: { color: colors.text, fontSize: typography.subheading, fontWeight: '700' },
  blockerText: { color: colors.textMuted, fontSize: typography.body, marginTop: spacing.xs, lineHeight: 19 },
  helpText: { color: colors.textMuted, fontSize: typography.body, lineHeight: 20 },
});
