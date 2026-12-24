<?php

declare(strict_types=1);

namespace App\Core\Feature\Infrastructure\Services;

use ReflectionClass;
use ReflectionMethod;

/**
 * Service pour lire et parser les annotations/commentaires de documentation
 *
 * Extrait les informations des commentaires PHPDoc et des attributs PHP 8
 * pour enrichir les métadonnées des fonctionnalités API.
 */
class AnnotationReader
{
    /**
     * Extrait les annotations d'une méthode de contrôleur
     */
    public function extractMethodAnnotations(string $className, string $methodName): array
    {
        try {
            $reflection = new ReflectionClass($className);
            $method = $reflection->getMethod($methodName);

            $annotations = [
                'title' => null,
                'description' => null,
                'permissions' => [],
                'parameters' => [],
                'responses' => [],
                'mobile_compatible' => true,
                'ui_type' => 'generic',
                'form_schema' => null,
                'list_schema' => null,
            ];

            // Parser le commentaire PHPDoc
            $docComment = $method->getDocComment();
            if ($docComment) {
                $annotations = array_merge($annotations, $this->parseDocComment($docComment));
            }

            // Parser les attributs PHP 8
            $attributes = $this->parseMethodAttributes($method);
            $annotations = array_merge($annotations, $attributes);

            return $annotations;
        } catch (\ReflectionException) {
            return [];
        }
    }

    /**
     * Parse un commentaire PHPDoc pour extraire les informations
     */
    private function parseDocComment(string $docComment): array
    {
        $annotations = [];

        // Nettoyer le commentaire
        $comment = preg_replace('/^\s*\/\*\*|\*\/\s*$/', '', $docComment);
        $lines = array_map(fn ($line) => trim(ltrim($line, ' *')), explode("\n", $comment));

        $description = [];
        $currentTag = null;

        foreach ($lines as $line) {
            if (empty($line)) {
                continue;
            }

            // Détecter les tags @
            $matches = [];
            if (preg_match('/^@(\w+)(.*)/', $line, $matches) === 1) {
                $matches = (array) $matches;
                $currentTag = (string) $matches[1];
                $value = trim((string) $matches[2]);

                switch ($currentTag) {
                    case 'title':
                        $annotations['title'] = $value;
                        break;
                    case 'description':
                        $annotations['description'] = $value;
                        break;
                    case 'permission':
                        $permissions = $annotations['permissions'] ?? [];
                        if (! is_array($permissions)) {
                            $permissions = [];
                        }
                        $permissions[] = $value;
                        $annotations['permissions'] = $permissions;
                        break;
                    case 'mobile':
                        $annotations['mobile_compatible'] = $value !== 'false';
                        break;
                    case 'ui':
                        $annotations['ui_type'] = $value;
                        break;
                    case 'param':
                        $parameters = $annotations['parameters'] ?? [];
                        if (! is_array($parameters)) {
                            $parameters = [];
                        }
                        $parameters[] = $this->parseParamTag($value);
                        $annotations['parameters'] = $parameters;
                        break;
                    case 'response':
                        $responses = $annotations['responses'] ?? [];
                        if (! is_array($responses)) {
                            $responses = [];
                        }
                        $responses[] = $this->parseResponseTag($value);
                        $annotations['responses'] = $responses;
                        break;
                }
            } elseif ($currentTag === null) {
                // Description principale (garantie non vide par le `continue` ci-dessus)
                $description[] = $line;
            }
        }

        // Si pas de description explicite, utiliser les premières lignes
        if (empty($annotations['description']) && ! empty($description)) {
            $annotations['description'] = implode(' ', $description);
        }

        return $annotations;
    }

    /**
     * Parse les attributs PHP 8 d'une méthode
     */
    private function parseMethodAttributes(ReflectionMethod $method): array
    {
        $annotations = [];

        foreach ($method->getAttributes() as $attribute) {
            $name = $attribute->getName();
            $arguments = $attribute->getArguments();

            // Mapper les attributs connus
            // NB: les attributs canoniques vivent sous App\Shared\Attributes\*
            // (les alias App\Attributes\* ont été supprimés — #6565).
            // (les anciens alias de compat ont été supprimés — #6565).
            // ReflectionAttribute::getName() renvoie le nom utilise au point de
            // declaration (le `use` du controleur).
            switch ($name) {
                case 'App\\Shared\\Attributes\\ApiFeature':
                    $annotations['title'] = $arguments['title'] ?? null;
                    $annotations['description'] = $arguments['description'] ?? null;
                    $annotations['ui_type'] = $arguments['ui_type'] ?? 'generic';
                    $annotations['mobile_compatible'] = $arguments['mobile_compatible'] ?? true;
                    $annotations['mobile_version_min'] = $arguments['mobile_version_min'] ?? null;
                    $annotations['mobile_version_max'] = $arguments['mobile_version_max'] ?? null;
                    $annotations['form_schema'] = $arguments['form_schema'] ?? [];
                    $annotations['list_schema'] = $arguments['list_schema'] ?? [];
                    break;

                case 'App\\Shared\\Attributes\\RequiresPermission':
                    $permissions = $arguments['permissions'] ?? $arguments[0] ?? [];
                    if (! is_array($permissions)) {
                        $permissions = [$permissions];
                    }
                    $annotations['permissions'] = array_merge(
                        $annotations['permissions'] ?? [],
                        $permissions
                    );
                    break;
                case 'App\\Shared\\Attributes\\MobileCompatible':
                    $annotations['mobile_compatible'] = $arguments['compatible'] ?? $arguments[0] ?? true;
                    $annotations['mobile_version_min'] = $arguments['minimum_version'] ?? $annotations['mobile_version_min'] ?? null;
                    $annotations['mobile_version_max'] = $arguments['maximum_version'] ?? $annotations['mobile_version_max'] ?? null;
                    break;
            }
        }

        return $annotations;
    }

    /**
     * Parse un tag @param
     */
    private function parseParamTag(string $value): array
    {
        // Format: @param type $name description
        $matches = [];
        if (preg_match('/^(\S+)\s+\$(\w+)\s*(.*)/', $value, $matches) === 1) {
            $matches = (array) $matches;
            $type = (string) $matches[1];
            $description = (string) $matches[3];

            return [
                'type' => $type,
                'name' => (string) $matches[2],
                'description' => $description,
                'required' => ! str_contains($type, '?') && ! str_contains($description, 'optional'),
            ];
        }

        return ['raw' => $value];
    }

    /**
     * Parse un tag @response
     */
    private function parseResponseTag(string $value): array
    {
        // Format: @response code description
        $matches = [];
        if (preg_match('/^(\d+)\s+(.*)/', $value, $matches) === 1) {
            $matches = (array) $matches;

            return [
                'status_code' => (int) $matches[1],
                'description' => (string) $matches[2],
            ];
        }

        return ['raw' => $value];
    }

    /**
     * Génère un titre automatique basé sur le nom de la méthode
     */
    public function generateTitleFromMethod(string $methodName): string
    {
        $titles = [
            'index' => 'Liste des éléments',
            'show' => 'Afficher un élément',
            'store' => 'Créer un nouvel élément',
            'update' => 'Modifier un élément',
            'destroy' => 'Supprimer un élément',
            'create' => 'Formulaire de création',
            'edit' => 'Formulaire de modification',
        ];

        if (isset($titles[$methodName])) {
            return $titles[$methodName];
        }

        // Convertir camelCase en titre lisible
        $title = preg_replace('/([A-Z])/', ' $1', $methodName);
        $title = ucfirst(trim($title));

        return $title;
    }

    /**
     * Génère une description automatique basée sur le nom de la méthode
     */
    public function generateDescriptionFromMethod(string $methodName, string $controllerName): string
    {
        $resource = $this->extractResourceName($controllerName);

        $descriptions = [
            'index' => "Récupère la liste des {$resource}",
            'show' => "Affiche les détails d'un {$resource}",
            'store' => "Crée un nouveau {$resource}",
            'update' => "Met à jour un {$resource} existant",
            'destroy' => "Supprime un {$resource}",
        ];

        if (isset($descriptions[$methodName])) {
            return $descriptions[$methodName];
        }

        return "Exécute l'action {$methodName} sur {$resource}";
    }

    /**
     * Extrait le nom de la ressource depuis le nom du contrôleur
     */
    private function extractResourceName(string $controllerName): string
    {
        // Extraire le nom court du contrôleur
        $shortName = class_basename($controllerName);

        // Supprimer "Controller" à la fin
        $resource = str_replace('Controller', '', $shortName);

        // Convertir en minuscules et ajouter des espaces
        $resource = strtolower(preg_replace('/([A-Z])/', ' $1', $resource));

        return trim($resource);
    }
}
