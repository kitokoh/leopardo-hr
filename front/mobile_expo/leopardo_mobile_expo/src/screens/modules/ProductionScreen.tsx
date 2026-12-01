import React, { useCallback, useEffect, useState } from 'react';
import { Alert, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { extractErrorMessage } from '../../api/client';
import {
  completeProductionTask,
  declareProducer,
  fetchProducerState,
  fetchProductionWorkOrders,
  type ProductionTask,
  type ProductionWorkOrder,
} from '../../api/production';
import { Button } from '../../components/Button';
import { Badge, Card, EmptyState } from '../../components/Card';
import { ScreenHeader } from '../../components/ScreenHeader';
import { ScreenState } from '../../components/ScreenState';
import { colors, radius, spacing, typography } from '../../theme';

/**
 * ECRAN PRODUCTEUR — « Mes ordres » (BC-42, issue #10058).
 *
 * ## Pourquoi un ecran dedie et pas une entree de `MODULE_SCREENS`
 *
 * Le registre declaratif (`MODULE_SCREENS`) sait afficher des KPI et des
 * listes en lecture. Le producteur, lui, doit AGIR sur chaque ligne :
 * terminer une tache qui lui est affectee. Un ecran generique de lecture
 * aurait montre l'avancement sans permettre de le faire avancer — c'est-a-dire
 * exactement l'outil inutile que l'issue cherche a eviter.
 *
 * ## Ce que l'ecran ne decide pas
 *
 * Il n'evalue pas si une tache peut etre terminee, ni si l'ordre peut
 * demarrer : le serveur le sait (`ProductionStateMachine`). L'ecran affiche
 * `allowed_transitions` et `materials_covered` tels que l'API les renvoie.
 * Un refus serveur est affiche avec son message, jamais avale.
 *
 * ## Etat « pas encore producteur »
 *
 * `GET /production/producers/me` renvoie `is_producer: false` (pas un 404).
 * L'ecran affiche alors un bouton « Devenir producteur » — le premier geste
 * du collaborateur decrit dans le besoin.
 */

type Props = {
  onBack: () => void;
};

const STATUS_COLORS: Record<string, string> = {
  planned: colors.textMuted,
  awaiting_materials: colors.warning,
  in_progress: colors.primary,
  quality_pending: colors.accent,
  released: colors.success,
  delivered: colors.success,
  cancelled: colors.danger,
};

export function ProductionScreen({ onBack }: Props) {
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isProducer, setIsProducer] = useState<boolean | null>(null);
  const [orders, setOrders] = useState<ProductionWorkOrder[]>([]);
  const [declaring, setDeclaring] = useState(false);
  const [busyTaskId, setBusyTaskId] = useState<number | null>(null);

  const load = useCallback(async () => {
    setError(null);
    try {
      const producer = await fetchProducerState();
      setIsProducer(producer.is_producer);

      // Un non-producteur n'a pas d'ordres a charger : l'API repondrait 403
      // sur la liste, et afficher une erreur a quelqu'un qui n'a simplement
      // pas encore fait le premier geste serait trompeur.
      if (producer.is_producer) {
        setOrders(await fetchProductionWorkOrders());
      } else {
        setOrders([]);
      }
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

  const onDeclare = useCallback(async () => {
    setDeclaring(true);
    try {
      await declareProducer();
      await load();
    } catch (e) {
      Alert.alert('Declaration impossible', extractErrorMessage(e));
    } finally {
      setDeclaring(false);
    }
  }, [load]);

  const onCompleteTask = useCallback(
    async (order: ProductionWorkOrder, task: ProductionTask) => {
      setBusyTaskId(task.id);
      try {
        await completeProductionTask(order.id, task.id);
        // Recharger l'ordre plutot que patcher l'etat local : l'avancement,
        // les transitions autorisees et le statut de l'ordre changent tous
        // ensemble cote serveur. Un patch local afficherait un pourcentage
        // faux jusqu'au prochain rafraichissement.
        await load();
      } catch (e) {
        Alert.alert('Tache non terminee', extractErrorMessage(e));
      } finally {
        setBusyTaskId(null);
      }
    },
    [load],
  );

  if (loading) {
    return (
      <SafeAreaView style={styles.safe}>
        <ScreenState loading>
          <View />
        </ScreenState>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safe}>
      <ScrollView
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} />}
      >
        <ScreenHeader
          title="Production"
          subtitle="Mes ordres, mes taches, l'avancement"
          right={
            <Pressable onPress={onBack} hitSlop={12}>
              <Text style={styles.back}>Retour</Text>
            </Pressable>
          }
        />

        {error ? (
          <Card>
            <Text style={styles.errorTitle}>Chargement impossible</Text>
            <Text style={styles.errorText}>{error}</Text>
            <Button label="Reessayer" onPress={() => void load()} variant="secondary" />
          </Card>
        ) : null}

        {isProducer === false ? (
          <Card>
            <Text style={styles.cardTitle}>Vous n'etes pas encore producteur</Text>
            <Text style={styles.cardText}>
              Declarez-vous producteur pour recevoir les ordres de production de votre atelier
              et gerer les taches qui vous sont affectees.
            </Text>
            <Button
              label="Devenir producteur"
              onPress={() => void onDeclare()}
              loading={declaring}
            />
          </Card>
        ) : null}

        {isProducer && orders.length === 0 ? (
          <EmptyState
            title="Aucun ordre de production"
            message="Les ordres crees par un collaborateur habilite apparaitront ici."
          />
        ) : null}

        {orders.map((order) => {
          const percent = order.progress?.percent ?? 0;
          const myTasks = (order.tasks ?? []).filter(
            (task) => task.is_mine && task.status !== 'done' && task.status !== 'cancelled',
          );

          return (
            <Card key={order.id} style={styles.orderCard}>
              <View style={styles.orderHead}>
                <View style={styles.orderTitleBlock}>
                  <Text style={styles.orderTitle}>{order.product_label}</Text>
                  <Text style={styles.orderRef}>
                    {order.reference} · x{order.quantity}
                  </Text>
                </View>
                <Badge
                  label={order.status_label ?? order.status}
                  color={STATUS_COLORS[order.status] ?? colors.textMuted}
                />
              </View>

              <View style={styles.progressTrack}>
                <View style={[styles.progressFill, { width: `${Math.min(100, percent)}%` }]} />
              </View>
              <Text style={styles.progressLabel}>
                {percent}% · {order.progress?.required_done ?? 0}/
                {order.progress?.required_total ?? 0} taches obligatoires
              </Text>

              {order.materials_covered === false ? (
                <Text style={styles.warning}>
                  Matiere incomplete — la production ne peut pas demarrer.
                </Text>
              ) : null}

              {myTasks.length > 0 ? (
                <View style={styles.tasks}>
                  <Text style={styles.tasksTitle}>Mes taches a faire</Text>
                  {myTasks.map((task) => (
                    <View key={task.id} style={styles.taskRow}>
                      <View style={styles.taskTextBlock}>
                        <Text style={styles.taskLabel}>{task.label}</Text>
                        <Text style={styles.taskMeta}>
                          {task.kind_label ?? task.kind}
                          {task.is_required ? ' · obligatoire' : ''}
                        </Text>
                      </View>
                      <Button
                        label="Terminer"
                        variant="secondary"
                        loading={busyTaskId === task.id}
                        disabled={busyTaskId !== null && busyTaskId !== task.id}
                        onPress={() => void onCompleteTask(order, task)}
                      />
                    </View>
                  ))}
                </View>
              ) : (
                <Text style={styles.noTask}>Aucune tache a faire de votre part sur cet ordre.</Text>
              )}
            </Card>
          );
        })}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: colors.background },
  content: { padding: spacing.lg, gap: spacing.md, paddingBottom: spacing.xl },
  back: { color: colors.primary, fontSize: typography.body, fontWeight: '600' },
  cardTitle: {
    color: colors.text,
    fontSize: typography.subheading,
    fontWeight: '700',
    marginBottom: spacing.sm,
  },
  cardText: { color: colors.textMuted, fontSize: typography.body, marginBottom: spacing.md },
  errorTitle: { color: colors.danger, fontWeight: '700', marginBottom: spacing.xs },
  errorText: { color: colors.textMuted, marginBottom: spacing.md },
  orderCard: { gap: spacing.sm },
  orderHead: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' },
  orderTitleBlock: { flex: 1, paddingRight: spacing.sm },
  orderTitle: { color: colors.text, fontSize: typography.subheading, fontWeight: '700' },
  orderRef: { color: colors.textFaint, fontSize: typography.caption, marginTop: 2 },
  progressTrack: {
    height: 6,
    borderRadius: radius.sm,
    backgroundColor: colors.surfaceAlt,
    overflow: 'hidden',
  },
  progressFill: { height: 6, backgroundColor: colors.primary },
  progressLabel: { color: colors.textMuted, fontSize: typography.caption },
  warning: { color: colors.warning, fontSize: typography.caption },
  tasks: { marginTop: spacing.sm, gap: spacing.sm },
  tasksTitle: { color: colors.text, fontWeight: '600', fontSize: typography.body },
  taskRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing.sm,
    backgroundColor: colors.surfaceAlt,
    borderRadius: radius.md,
    padding: spacing.sm,
  },
  taskTextBlock: { flex: 1 },
  taskLabel: { color: colors.text, fontSize: typography.body },
  taskMeta: { color: colors.textFaint, fontSize: typography.caption },
  noTask: { color: colors.textFaint, fontSize: typography.caption, marginTop: spacing.xs },
});
