import React, { useCallback, useEffect, useState } from 'react';
import { Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { extractErrorMessage } from '../../api/client';
import {
  fetchFarmOperationsLate,
  fetchFarmOperationsToday,
  fetchFarmParcels,
  type FarmOperation,
} from '../../api/verticals';
import { Badge, Card, EmptyState } from '../../components/Card';
import { ScreenHeader } from '../../components/ScreenHeader';
import { ScreenState } from '../../components/ScreenState';
import { colors, spacing, typography } from '../../theme';

/**
 * ECRAN TRAVAUX — parcelles et interventions du jour (BC-37, #10261).
 *
 * Lecture seule assumee : l'ouvrier consulte ce qu'il doit faire, la saisie
 * d'execution reste sur le web tant que le flux hors ligne n'est pas livre.
 * Aucune superficie n'est presentee comme mesuree si elle est declaree.
 */

type Props = {
  onBack: () => void;
};

export function FarmOperationsScreen({ onBack }: Props) {
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [today, setToday] = useState<FarmOperation[]>([]);
  const [late, setLate] = useState<FarmOperation[]>([]);
  const [parcels, setParcels] = useState<Array<{ id: number; name: string; status?: string | null }>>([]);

  const load = useCallback(async () => {
    setError(null);
    try {
      const [todayList, lateList, parcelList] = await Promise.all([
        fetchFarmOperationsToday(),
        fetchFarmOperationsLate(),
        fetchFarmParcels(),
      ]);
      setToday(todayList);
      setLate(lateList);
      setParcels(parcelList);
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

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <ScreenHeader
        title="Travaux"
        subtitle="Parcelles et interventions du jour"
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
              <Text style={styles.kpiValue}>{parcels.length}</Text>
              <Text style={styles.kpiLabel}>Parcelles</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={styles.kpiValue}>{today.length}</Text>
              <Text style={styles.kpiLabel}>Aujourd’hui</Text>
            </Card>
            <Card style={styles.kpiCard}>
              <Text style={[styles.kpiValue, late.length > 0 && { color: colors.danger }]}>{late.length}</Text>
              <Text style={styles.kpiLabel}>En retard</Text>
            </Card>
          </View>

          <Card>
            <Text style={styles.sectionTitle}>Interventions du jour</Text>
            {today.length === 0 ? (
              <EmptyState title="Aucune intervention" message="Rien n’est planifie pour aujourd’hui." />
            ) : (
              today.map((operation) => (
                <View key={operation.id} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={styles.rowTitle}>{operation.title}</Text>
                    <Text style={styles.rowMeta}>{operation.op_type ?? 'Intervention'}</Text>
                  </View>
                  <Badge label={operation.status ?? '—'} />
                </View>
              ))
            )}
          </Card>

          {late.length > 0 ? (
            <Card>
              <Text style={styles.sectionTitle}>En retard</Text>
              {late.map((operation) => (
                <View key={operation.id} style={styles.row}>
                  <View style={styles.rowMain}>
                    <Text style={[styles.rowTitle, { color: colors.danger }]}>{operation.title}</Text>
                    <Text style={styles.rowMeta}>
                      {operation.op_type ?? 'Intervention'}
                      {operation.planned_start_at ? ` · prevu le ${operation.planned_start_at.slice(0, 10)}` : ''}
                    </Text>
                  </View>
                </View>
              ))}
            </Card>
          ) : null}

          <Card>
            <Text style={styles.sectionTitle}>Parcelles</Text>
            {parcels.length === 0 ? (
              <EmptyState title="Aucune parcelle" message="Creez vos parcelles depuis l’espace web." />
            ) : (
              parcels.map((parcel) => (
                <View key={parcel.id} style={styles.row}>
                  <Text style={styles.rowTitle}>{parcel.name}</Text>
                  <Text style={styles.rowMeta}>{parcel.status ?? '—'}</Text>
                </View>
              ))
            )}
          </Card>

          <Text style={styles.note}>
            Consultation seule sur mobile. La saisie d’execution et la cloture des interventions se font depuis l’espace
            web, ou la machine a etats du serveur valide chaque transition.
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
  rowTitle: { fontSize: typography.body, fontWeight: '600', color: colors.text },
  rowMeta: { fontSize: typography.caption, color: colors.textMuted, marginTop: 2 },
  note: { fontSize: typography.caption, color: colors.textFaint, lineHeight: 18, paddingHorizontal: spacing.xs },
  back: { color: colors.primary, fontSize: typography.body, fontWeight: '700' },
});
