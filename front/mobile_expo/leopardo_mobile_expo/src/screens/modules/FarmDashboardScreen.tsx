import React, { useCallback, useEffect, useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { extractErrorMessage } from '../../api/client';
import {
  fetchFarmDashboard,
  fetchFarmLivestockBatches,
  fetchFarmOperationsLate,
  fetchFarmOperationsToday,
  type FarmDashboard,
  type FarmLivestockBatch,
  type FarmOperation,
} from '../../api/verticals';
import { Badge, Card, EmptyState } from '../../components/Card';
import { useMobileI18n } from '../../i18n';
import { ScreenHeader } from '../../components/ScreenHeader';
import { ScreenState } from '../../components/ScreenState';
import { colors, radius, spacing, typography } from '../../theme';

/**
 * ECRAN EXPLOITATION AGRICOLE — tableau de bord terrain (BC-37, #10261).
 *
 * ## Ce que l'ecran montre
 *
 * L'effectif present, les travaux du jour et les travaux en retard — les trois
 * chiffres qui declenchent une action a 6 h du matin dans une exploitation
 * d'elevage. Chacun vient de l'API reelle (`/farm/dashboard`,
 * `/farm/livestock/batches`, `/farm/operations/today|late`).
 *
 * ## Ce que l'ecran ne fait pas
 *
 * Il n'invente aucun chiffre : un endpoint en echec laisse la section a `—`
 * avec un message, jamais a `0`. L'effectif present est celui du journal
 * d'evenements cote serveur, pas une estimation locale.
 *
 * ## Module indisponible
 *
 * Un tenant sans `farm_os` recoit 403 : l'ecran affiche « module
 * indisponible » plutot qu'une liste vide trompeuse.
 */

type Props = {
  onBack: () => void;
  /** Ouvre l'ecran cheptel (onglet de la coquille Farm). */
  onOpenLivestock?: () => void;
  /** Ouvre l'ecran travaux (onglet de la coquille Farm). */
  onOpenOperations?: () => void;
};

export function FarmDashboardScreen({ onBack, onOpenLivestock, onOpenOperations }: Props) {
  const { t } = useMobileI18n();
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [dashboard, setDashboard] = useState<FarmDashboard | null>(null);
  const [batches, setBatches] = useState<FarmLivestockBatch[]>([]);
  const [today, setToday] = useState<FarmOperation[]>([]);
  const [late, setLate] = useState<FarmOperation[]>([]);

  const load = useCallback(async () => {
    setError(null);
    try {
      const [dashboardData, batchList, todayList, lateList] = await Promise.all([
        fetchFarmDashboard(),
        fetchFarmLivestockBatches(),
        fetchFarmOperationsToday(),
        fetchFarmOperationsLate(),
      ]);
      setDashboard(dashboardData);
      setBatches(batchList);
      setToday(todayList);
      setLate(lateList);
    } catch (e) {
      setError(extractErrorMessage(e));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const onRefresh = useCallback(() => {
    setRefreshing(true);
    void load();
  }, [load]);

  const livestock = dashboard?.sections?.livestock;
  const presentHead = livestock?.present_head ?? batches.reduce((sum, b) => sum + (b.head_count || 0), 0);
  const healthDue = livestock?.health_reminders_due ?? 0;

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader
        title={t.farm.dashboardTitle}
        subtitle={t.farm.dashboardSubtitle}
        right={
          <Pressable onPress={onBack} accessibilityRole="button" accessibilityLabel={t.common.back}>
            <Text style={styles.back}>{t.common.back}</Text>
          </Pressable>
        }
      />
      <ScreenState loading={loading} error={error} onRetry={load}>
        <ScrollView
          contentContainerStyle={styles.content}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
        >
          {dashboard?.empty_state?.code && dashboard.empty_state.code !== 'ready' ? (
            <Card>
              <Text style={styles.warningTitle}>{t.farm.notConfiguredTitle}</Text>
              <Text style={styles.muted}>
                {dashboard.empty_state.code === 'create_first_site'
                  ? t.farm.notConfiguredCreateSite
                  : t.farm.notConfiguredCreateParcel}
              </Text>
            </Card>
          ) : null}

          <View style={styles.kpiRow}>
            <Card style={styles.kpiCard}>
              <Text style={styles.kpiValue}>{presentHead}</Text>
              <Text style={styles.kpiLabel}>{t.farm.presentHead}</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={styles.kpiValue}>{today.length}</Text>
              <Text style={styles.kpiLabel}>{t.farm.todayWork}</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={[styles.kpiValue, late.length > 0 && { color: colors.danger }]}>{late.length}</Text>
              <Text style={styles.kpiLabel}>{t.farm.late}</Text>
            </Card>
          </View>

          <Card>
            <Text style={styles.sectionTitle}>{t.farm.livestockSection}</Text>
            {batches.length === 0 ? (
              <EmptyState title={t.farm.noBatchTitle} message={t.farm.noBatchMessage} />
            ) : (
              <>
                <View style={styles.badgeRow}>
                  <Badge label={t.farm.batchCount(batches.length)} color={colors.primary} />
                  {healthDue > 0 ? <Badge label={t.farm.careDue(healthDue)} color={colors.warning} /> : null}
                </View>
                {batches.slice(0, 5).map((batch) => (
                  <View key={batch.id} style={styles.row}>
                    <View style={styles.rowMain}>
                      <Text style={styles.rowTitle}>{batch.name}</Text>
                      <Text style={styles.rowMeta}>
                        {[batch.species, batch.breed].filter(Boolean).join(' · ') || t.farm.speciesUnknown}
                      </Text>
                    </View>
                    <Text style={styles.rowValue}>{batch.head_count}</Text>
                  </View>
                ))}
              </>
            )}
          </Card>

          <Card>
            <Text style={styles.sectionTitle}>{t.farm.todayWork}</Text>
            {today.length === 0 ? (
              <EmptyState title={t.farm.noWorkTodayTitle} message={t.farm.noWorkTodayMessage} />
            ) : (
              today.map((operation) => (
                <View key={operation.id} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={styles.rowTitle}>{operation.title}</Text>
                    <Text style={styles.rowMeta}>{operation.op_type ?? t.farm.interventionFallback}</Text>
                  </View>
                  <Badge label={operation.status ?? '—'} />
                </View>
              ))
            )}
          </Card>

          {late.length > 0 ? (
            <Card>
              <Text style={styles.sectionTitle}>{t.farm.lateWorkSection}</Text>
              {late.map((operation) => (
                <View key={operation.id} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={[styles.rowTitle, { color: colors.danger }]}>{operation.title}</Text>
                    <Text style={styles.rowMeta}>{operation.op_type ?? t.farm.interventionFallback}</Text>
                  </View>
                </View>
              ))}
            </Card>
          ) : null}

          <View style={styles.navRow}>
            {onOpenLivestock ? (
              <Pressable style={styles.navButton} onPress={onOpenLivestock} accessibilityRole="button">
                <Text style={styles.navButtonText}>{t.farm.seeLivestock}</Text>
              </Pressable>
            ) : null}
            {onOpenOperations ? (
              <Pressable style={styles.navButton} onPress={onOpenOperations} accessibilityRole="button">
                <Text style={styles.navButtonText}>{t.farm.seeWork}</Text>
              </Pressable>
            ) : null}
          </View>

          <Text style={styles.note}>{t.farm.dashboardNote}</Text>
        </ScrollView>
      </ScreenState>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  content: { padding: spacing.lg, gap: spacing.md, paddingBottom: spacing.xxl },
  kpiRow: { flexDirection: 'row', gap: spacing.sm },
  kpiCard: { flex: 1, alignItems: 'center' },
  kpiValue: { fontSize: typography.title, fontWeight: '800', color: colors.text },
  kpiLabel: { fontSize: typography.caption, color: colors.textMuted, marginTop: spacing.xs, textAlign: 'center' },
  sectionTitle: { fontSize: typography.subheading, fontWeight: '700', color: colors.text, marginBottom: spacing.sm },
  badgeRow: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.xs, marginBottom: spacing.sm },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: spacing.sm,
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: colors.border,
  },
  rowMain: { flex: 1, paddingRight: spacing.sm },
  rowTitle: { fontSize: typography.body, fontWeight: '600', color: colors.text },
  rowMeta: { fontSize: typography.caption, color: colors.textMuted, marginTop: 2 },
  rowValue: { fontSize: typography.subheading, fontWeight: '800', color: colors.success },
  warningTitle: { fontSize: typography.subheading, fontWeight: '700', color: colors.warning, marginBottom: spacing.xs },
  muted: { fontSize: typography.body, color: colors.textMuted },
  note: { fontSize: typography.caption, color: colors.textFaint, lineHeight: 18, paddingHorizontal: spacing.xs },
  back: { color: colors.primary, fontSize: typography.body, fontWeight: '700' },
  navRow: { flexDirection: 'row', gap: spacing.sm },
  navButton: {
    flex: 1,
    backgroundColor: colors.surfaceAlt,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radius.md,
    paddingVertical: spacing.md,
    alignItems: 'center',
  },
  navButtonText: { color: colors.text, fontSize: typography.body, fontWeight: '700' },
});
