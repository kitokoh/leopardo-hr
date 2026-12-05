import React, { useState } from 'react';
import { FarmDashboardScreen } from './FarmDashboardScreen';
import { FarmLivestockScreen } from './FarmLivestockScreen';
import { FarmOperationsScreen } from './FarmOperationsScreen';

/**
 * BC-37 FARM OS (#10261) — coquille de navigation de l'espace exploitation.
 *
 * Le registre declaratif (`MODULE_SCREENS`) ne sait afficher que des KPI
 * generiques ; l'eleveur, lui, doit passer d'un coup d'oeil du cheptel aux
 * travaux du jour. Cette coquille tient l'onglet courant et rend l'ecran
 * correspondant, sans ajouter trois routes au navigateur racine.
 */

type Props = {
  onBack: () => void;
};

type FarmTab = 'dashboard' | 'livestock' | 'operations';

export function FarmModuleScreen({ onBack }: Props) {
  const [tab, setTab] = useState<FarmTab>('dashboard');

  if (tab === 'livestock') {
    return <FarmLivestockScreen onBack={() => setTab('dashboard')} />;
  }

  if (tab === 'operations') {
    return <FarmOperationsScreen onBack={() => setTab('dashboard')} />;
  }

  return (
    <FarmDashboardScreen
      onBack={onBack}
      onOpenLivestock={() => setTab('livestock')}
      onOpenOperations={() => setTab('operations')}
    />
  );
}
