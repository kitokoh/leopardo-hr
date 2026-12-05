import React, { useCallback, useEffect, useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { extractErrorMessage } from '../../api/client';
import {
  fetchFarmLivestockBatches,
  fetchFarmLivestockSummary,
  type FarmLivestockBatch,
  type FarmLivestockSummary,
} from '../../api/verticals';
import { Badge, Card, EmptyState } from '../../components/Card';
import { ScreenHeader } from '../../components/ScreenHeader';
import { ScreenState } from '../../components/ScreenState';
import { colors, spacing, typography } from '../../theme';

/**
 * ECRAN ELEVAGE — cheptel et sante animale (BC-37, #10261).
 *
 * L'effectif present vient du journal d'evenements cote serveur. Aucun calcul
 * de gestation, de dosage ni de delai d'attente n'est fait ici : Farm OS
 * enregistre ce que l'exploitant declare et ne remplace pas un veterinaire.
 */

type Props = {
  onBack: () => void;
};

function speciesRows(summary: FarmLivestockSummary | null): Array<{ species: string; headCount: number }> {
  const raw = summary?.present_head_count_by_species;
  if (!raw) {
    return [];
  }
  if (Array.isArray(raw)) {
    return raw.map((row) => ({ species: row.species, headCount: Number(row.head_count) || 0 }));
  }
  return Object.entries(raw).map(([species, count]) => ({ species, headCount: Number(count) || 0 }));
}

export function FarmLivestockScreen({ onBack }: Props) {
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [batches, setBatches] = useState<FarmLivestockBatch[]>([]);
  const [summary, setSummary] = useState<FarmLivestockSummary | null>(null);

  const load = useCallback(async () => {
    setError(null);
    try {
      const [batchList, summaryData] = await Promise.all([
        fetchFarmLivestockBatches(),
        fetchFarmLivestockSummary(),
      ]);
      setBatches(batchList);
      setSummary(summaryData);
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

  const totalHead = batches.reduce((sum, batch) => sum + (Number(batch.head_count) || 0), 0);
  const alerts = summary?.alerts ?? [];
  const bySpecies = speciesRows(summary);

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader
        title="Elevage"
        subtitle="Cheptel, effectifs et sante animale"
        right={
          <Pressable onPress={onBack} accessibilityRole="button" accessibilityLabel="Retour">
            <Text style={styles.back}>Retour</Text>
          </Pressable>
        }
      />
      <ScreenState loading={loading} error={error} onRetry={load}>
        <ScrollView
          contentContainerStyle={styles.content}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.primary} />}
        >
          <View style={styles.kpiRow}>
            <Card style={styles.kpiCard}>
              <Text style={styles.kpiValue}>{totalHead}</Text>
              <Text style={styles.kpiLabel}>Tetes presentes</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={styles.kpiValue}>{batches.length}</Text>
              <Text style={styles.kpiLabel}>Lots</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={[styles.kpiValue, alerts.length > 0 && { color: colors.warning }]}>{alerts.length}</Text>
              <Text style={styles.kpiLabel}>Soins a faire</Text>
            </Card>
          </View>

          <Card>
            <Text style={styles.sectionTitle}>Lots d’elevage</Text>
            {batches.length === 0 ? (
              <EmptyState title="Aucun lot enregistre" message="Creez un lot pour suivre votre cheptel." />
            ) : (
              batches.map((batch) => (
                <View key={batch.id} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={styles.rowTitle}>{batch.name}</Text>
                    <Text style={styles.rowMeta}>
                      {[batch.species, batch.breed].filter(Boolean).join(' · ') || 'Espece non renseignee'}
                    </Text>
                  </View>
                  <View style={styles.rowRight}>
                    <Text style={styles.rowValue}>{batch.head_count}</Text>
                    {batch.status ? <Badge label={batch.status} /> : null}
                  </View>
                </View>
              ))
            )}
          </Card>

          <Card>
            <Text style={styles.sectionTitle}>Effectif par espece</Text>
            {bySpecies.length === 0 ? (
              <Text style={styles.muted}>Aucun effectif declare.</Text>
            ) : (
              bySpecies.map((row) => (
                <View key={row.species} style={styles.row}>
                  <Text style={styles.rowTitle}>{row.species}</Text>
                  <Text style={styles.rowValue}>{row.headCount}</Text>
                </View>
              ))
            )}
          </Card>

          <Card>
            <Text style={styles.sectionTitle}>Echeances sanitaires</Text>
            {alerts.length === 0 ? (
              <Text style={styles.muted}>Aucune echeance sanitaire declaree.</Text>
            ) : (
              alerts.map((alert, index) => (
                <View key={`${alert.title ?? 'alert'}-${index}`} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={styles.rowTitle}>{alert.title ?? 'Soin'}</Text>
                    <Text style={styles.rowMeta}>{alert.event_type ?? ''}</Text>
                  </View>
                  <Text style={styles.rowMeta}>{alert.next_due_at ? alert.next_due_at.slice(0, 10) : '—'}</Text>
                </View>
              ))
            )}
          </Card>

          <Text style={styles.note}>
            Farm OS enregistre ce que vous declarez. Il ne calcule ni duree de gestation, ni dosage, ni delai
            d’attente, et ne remplace pas un veterinaire.
          </Text>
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
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: spacing.sm,
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: colors.border,
  },
  rowMain: { flex: 1, paddingRight: spacing.sm },
  rowRight: { alignItems: 'flex-end', gap: 4 },
  rowTitle: { fontSize: typography.body, fontWeight: '600', color: colors.text },
  rowMeta: { fontSize: typography.caption, color: colors.textMuted, marginTop: 2 },
  rowValue: { fontSize: typography.subheading, fontWeight: '800', color: colors.success },
  muted: { fontSize: typography.body, color: colors.textMuted },
  note: { fontSize: typography.caption, color: colors.textFaint, lineHeight: 18, paddingHorizontal: spacing.xs },
  back: { color: colors.primary, fontSize: typography.body, fontWeight: '700' },
});
