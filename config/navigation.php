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
                    'icon' => 'layout-dashboard',
                ],
                [
                    'label' => 'Gestion des utilisateurs',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                    'icon' => 'users',
                ],
                [
                    'label' => 'Demandes de comptes',
                    'route' => 'admin.account-requests.index',
                    'active' => 'admin.account-requests.*',
                    'icon' => 'user-plus',
                ],
                [
                    'label' => 'Groupes',
                    'route' => 'admin.groups.index',
                    'active' => 'admin.groups.*',
                    'icon' => 'users-round',
                ],
                [
                    'label' => 'Directions',
                    'route' => 'admin.directions.index',
                    'active' => 'admin.directions.*',
                    'icon' => 'building-2',
                ],
                [
                    'label' => "Journaux d'activité",
                    'route' => 'admin.audit-logs.index',
                    'active' => 'admin.audit-logs.*',
                    'icon' => 'history',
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
                    'icon' => 'layout-dashboard',
                ],
                [
                    'label' => 'Voir les directions',
                    'route' => 'sg.directions.index',
                    'active' => 'sg.directions.*',
                    'icon' => 'landmark',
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
                    'icon' => 'layout-dashboard',
                ],
                [
                    'label' => 'Planning',
                    'route' => 'director.activities.index',
                    'active' => 'director.activities.*',
                    'icon' => 'calendar-days',
                ],
                [
                    'label' => 'Brouillons',
                    'route' => 'director.drafts.index',
                    'active' => 'director.drafts.*',
                    'icon' => 'file-pen-line',
                ],
                [
                    'label' => 'Archives',
                    'route' => 'director.archives.index',
                    'active' => 'director.archives.*',
                    'icon' => 'archive',
                ],
                [
                    'label' => 'Historiques',
                    'route' => 'director.histories.index',
                    'icon' => 'clock-3',
                ],
                [
                    'label' => 'Partages',
                    'route' => 'director.shares.index',
                    'active' => 'director.shares.*',
                    'icon' => 'share-2',
                ],
            ],
        ],
    ],
];
