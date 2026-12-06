<?php

declare(strict_types=1);

namespace App\Shared\Services\Inventory;

use App\Shared\Contracts\Inventory\StockMovementContract;
use Illuminate\Contracts\Container\Container;

/**
 * Registre des verticales qui exposent le contrat d'ecriture de stock (#10166).
 *
 * ## Pourquoi un registre et pas une resolution directe
 *
 * `StockMovementContract` est implemente par CINQ modules. Un `bind()` simple
 * ne peut en designer qu'un : il faut donc une table de correspondance
 * `vertical => implementation`, et un point d'entree qui les enumere.
 *
 * ## Pourquoi les implementations sont resolues paresseusement
 *
 * Chaque implementation instancie le service metier de sa verticale, qui
 * depend lui-meme de la base et de la configuration. Les construire toutes a
 * chaque requete couterait cher pour un tenant qui n'utilise qu'une
 * activite. `all()` ne resout que les verticales dont le module est actif.
 *
 * ## Isolation
 *
 * Le registre ne filtre PAS par tenant : chaque implementation s'appuie sur
 * le scope `BelongsToCompany` de ses modeles. Un filtre ajoute ici serait
 * redondant, et un filtre ecrit a la place du scope serait une fuite.
 */
final class StockMovementRegistry
{
    /**
     * @param  array<string, class-string<StockMovementContract>>  $implementations
     */
    public function __construct(
        private readonly Container $container,
        private readonly array $implementations,
    ) {}

    /**
     * Les verticales enregistrees, dans l'ordre de declaration.
     *
     * @return list<string>
     */
    public function verticals(): array
    {
        return array_keys($this->implementations);
    }

    /**
     * Implementation d'une verticale, ou `null` si elle n'est pas enregistree.
     */
    public function for(string $vertical): ?StockMovementContract
    {
        $class = $this->implementations[$vertical] ?? null;

        if ($class === null) {
            return null;
        }

        /** @var StockMovementContract $instance */
        $instance = $this->container->make($class);

        return $instance;
    }

    /**
     * Toutes les implementations resolues.
     *
     * @return array<string, StockMovementContract>
     */
    public function all(): array
    {
        $resolved = [];

        foreach ($this->verticals() as $vertical) {
            $implementation = $this->for($vertical);

            if ($implementation !== null) {
                $resolved[$vertical] = $implementation;
            }
        }

        return $resolved;
    }
}
