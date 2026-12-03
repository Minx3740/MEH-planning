<?php

return [
    'roles' => [
        'ADMIN' => [
            'label' => 'Administration',
            'brand' => 'Administration',
            'sidebarLabel' => 'Espace ADMIN',
            'items' => [
                [
                    'label' => 'Tableau de bord',
                    'route' => 'admin.dashboard',
                ],
                [
                    'label' => 'Gestion des utilisateurs',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                ],
                [
                    'label' => 'Demandes de comptes',
                    'route' => 'admin.account-requests.index',
                    'active' => 'admin.account-requests.*',
                ],
                [
                    'label' => 'Groupes',
                    'route' => 'admin.groups.index',
                    'active' => 'admin.groups.*',
                ],
                [
                    'label' => 'Directions',
                    'route' => 'admin.directions.index',
                    'active' => 'admin.directions.*',
                ],
                [
                    'label' => "Journaux d'activité",
                    'status' => 'À venir',
                ],
            ],
        ],
        'SG' => [
            'label' => 'Secrétariat général',
            'brand' => 'Secrétariat général',
            'sidebarLabel' => 'Espace SG',
            'items' => [
                [
                    'label' => 'Accueil',
                    'route' => 'sg.dashboard',
                ],
                [
                    'label' => 'Voir les directions',
                    'route' => 'sg.directions.index',
                    'active' => 'sg.directions.*',
                ],
            ],
        ],
        'DIRECTEUR' => [
            'label' => 'Direction',
            'brand' => 'Direction',
            'sidebarLabel' => 'Espace DIRECTEUR',
            'items' => [
                [
                    'label' => 'Accueil',
                    'route' => 'director.dashboard',
                ],
                [
                    'label' => 'Planning',
                    'route' => 'director.activities.index',
                    'active' => 'director.activities.*',
                ],
                [
                    'label' => 'Brouillons',
                ],
                [
                    'label' => 'Archives',
                    'route' => 'director.archives.index',
                    'active' => 'director.archives.*',
                ],
                [
                    'label' => 'Historiques',
                ],
            ],
        ],
    ],
];
