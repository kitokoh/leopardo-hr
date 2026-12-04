<?php

declare(strict_types=1);

namespace App\Modules\Platform\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DemoUserController extends Controller
{
    public function index(): JsonResponse
    {
        // Hard gate: this endpoint returns real-looking credentials for demo
        // tenants. It must be a 404 (not just "empty") whenever demo mode is
        // not explicitly enabled, so it never leaks the existence of the route
        // itself in production. See docs/security/AUDIT_API_2026-07-19.md.
        if (! config('app.demo_mode_enabled')) {
            abort(404);
        }

        // #7696 : le mode démo sans DEMO_PASSWORD explicite est une erreur de
        // configuration — on ne sert JAMAIS un fallback en dur.
        if (! is_string(config('demo.password')) || config('demo.password') === '') {
            abort(503, 'Demo mode enabled but DEMO_PASSWORD is not configured.');
        }

        return response()->json([
            'data' => [
                'super_admin' => [
                    'label' => 'Super Administrateur',
                    'email' => config('demo.super_admin_email', 'admin@leopardo-rh.com'),
                    'password' => config('demo.password'),
                    'role' => 'super_admin',
                    'surface' => 'admin-platform',
                    'primary_path' => '/platform',
                    'use_cases' => [
                        'Administrer les tenants',
                        'Suivre les plans et demandes clients',
                        'Controler la sante globale de la plateforme',
                    ],
                ],
                'companies' => $this->demoCompanies(),
            ],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function demoCompanies(): array
    {
        return [
            [
                'name' => 'TechCorp Algerie SARL',
                'slug' => 'techcorp-algerie',
                'country' => 'DZ',
                'plan' => 'Starter',
                'users' => [
                    $this->persona('Ahmed Benali', 'ahmed.benali@techcorp-algerie.example.com', 'manager', 'principal', 'web-manager', '/dashboard', [
                        'Dashboard dirigeant',
                        'Readiness lancement',
                        'Paie et exports',
                    ]),
                    $this->persona('Fatima Meziane', 'fatima.meziane@techcorp-algerie.example.com', 'manager', 'rh', 'web-manager', '/dashboard', [
                        'Employes et absences',
                        'Analytics communication',
                        'Onboarding RH',
                    ]),
                    $this->persona('Samir Boukhalfa', 'samir.boukhalfa@techcorp-algerie.example.com', 'manager', 'dept', 'web-manager', '/dashboard', [
                        'Equipe departement',
                        'Absences equipe',
                        'Projets et taches',
                    ]),
                    $this->persona('Lina Haddad', 'lina.haddad@techcorp-algerie.example.com', 'manager', 'comptable', 'web-manager', '/dashboard', [
                        'Paie',
                        'Exports bancaires',
                        'Suivi financier RH',
                    ]),
                    $this->persona('Nassim Cheriet', 'nassim.cheriet@techcorp-algerie.example.com', 'manager', 'superviseur', 'kiosk-supervisor', '/biometrics', [
                        'Pointage terrain',
                        'Kiosk',
                        'Demandes biometrie',
                    ]),
                    $this->persona('Karim Aouad', 'karim.aouad@techcorp-algerie.example.com', 'employee', null, 'mobile-employee', '/me', [
                        'Self-service employe',
                        'Pointage mobile',
                        'Notifications et absences',
                    ]),
                ],
            ],
            [
                'name' => 'PharmaPlus Casablanca',
                'slug' => 'pharmaplus-casablanca',
                'country' => 'MA',
                'plan' => 'Business',
                'users' => [
                    $this->persona('Amina Tahiri', 'amina.tahiri@pharmaplus.example.com', 'manager', 'principal', 'web-manager', '/dashboard', [
                        'Dashboard dirigeant',
                        'Readiness lancement',
                    ]),
                    $this->persona('Sara Mansouri', 'sara.mansouri@pharmaplus.example.com', 'manager', 'rh', 'web-manager', '/dashboard', [
                        'Employes et absences',
                        'Communication interne',
                    ]),
                    $this->persona('Rachid Benjelloun', 'rachid.benjelloun@pharmaplus.example.com', 'manager', 'comptable', 'web-manager', '/dashboard', [
                        'Paie',
                        'Exports',
                    ]),
                    $this->persona('Youssef Bennani', 'youssef.bennani@pharmaplus.example.com', 'employee', null, 'mobile-employee', '/me', [
                        'Self-service employe',
                        'Notifications',
                    ]),
                ],
            ],
            [
                'name' => 'DigitalFlow Tunis',
                'slug' => 'digitalflow-tunis',
                'country' => 'TN',
                'plan' => 'Business',
                'users' => [
                    $this->persona('Sofiane Mrad', 'sofiane.mrad@digitalflow.example.com', 'manager', 'principal', 'web-manager', '/dashboard', [
                        'Dashboard dirigeant',
                        'Readiness lancement',
                    ]),
                    $this->persona('Olfa Trabelsi', 'olfa.trabelsi@digitalflow.example.com', 'manager', 'rh', 'web-manager', '/dashboard', [
                        'Employes et absences',
                        'Communication interne',
                    ]),
                    $this->persona('Marwen Chakroun', 'marwen.chakroun@digitalflow.example.com', 'manager', 'superviseur', 'kiosk-supervisor', '/biometrics', [
                        'Pointage terrain',
                        'Demandes biometrie',
                    ]),
                    $this->persona('Aziz Khelifi', 'aziz.khelifi@digitalflow.example.com', 'employee', null, 'mobile-employee', '/me', [
                        'Self-service employe',
                        'Pointage mobile',
                    ]),
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function persona(
        string $name,
        string $email,
        string $role,
        ?string $managerRole,
        string $surface,
        string $primaryPath,
        array $useCases,
    ): array {
        return [
            'email' => $email,
            'name' => $name,
            'role' => $role,
            'manager_role' => $managerRole,
            'password' => config('demo.password'),
            'surface' => $surface,
            'primary_path' => $primaryPath,
            'use_cases' => $useCases,
        ];
    }
}
