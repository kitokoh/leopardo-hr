import type { FullResult, Reporter, Suite } from '@playwright/test/reporter';

const required = [
  'Zeat — vitrine, caisse et cuisine isolées',
  'Gvoyage — vitrine et liens pro',
];

export default class RequireProHandoffResults implements Reporter {
  private checks: ReturnType<Suite['allTests']> = [];

  onBegin(_config: unknown, suite: Suite) {
    this.checks = suite.allTests();
  }

  async onEnd(result: FullResult) {
    if (result.status !== 'passed') return;
    const exact = this.checks.length === required.length && required.every((title) => {
      const matching = this.checks.filter((test) => test.title === title);
      return matching.length === 1 &&
        matching[0].results.length === 1 &&
        matching[0].results[0].status === 'passed';
    });
    if (!exact) {
      console.error('Recette isolée incomplète : les deux métiers doivent passer, sans skip ni filtre.');
      return { status: 'failed' as const };
    }
  }
}
