<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    private const ACTION_LABELS = [
        'user.created' => 'Création de compte',
        'user.created_from_account_request' => 'Création de compte après demande',
        'user.updated' => 'Modification de compte',
        'user.deactivated' => 'Désactivation de compte',
        'user.role_changed' => 'Changement de rôle',
        'direction.created' => 'Création de direction',
        'direction.updated' => 'Modification de direction',
        'category.created' => 'Création de catégorie',
        'category.updated' => 'Modification de catégorie',
    ];

    private const FIELD_LABELS = [
        'code' => 'Code',
        'color' => 'Couleur',
        'description' => 'Description',
        'direction_id' => 'Identifiant de direction',
        'direction_name' => 'Direction',
        'email' => 'E-mail',
        'firstname' => 'Prénom',
        'group_id' => 'Identifiant de groupe',
        'group_name' => 'Groupe',
        'is_active' => 'Active',
        'name' => 'Nom',
        'role_code' => 'Rôle',
        'role_id' => 'Identifiant de rôle',
        'status' => 'Statut',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'classification' => ['nullable', Rule::in(array_keys(AuditLog::CLASSIFICATIONS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'actor_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $query = AuditLog::query()
            ->whereNotNull('classification')
            ->with('actor');

        if (filled($validated['classification'] ?? null)) {
            $query->where('classification', $validated['classification']);
        }

        if (filled($validated['date_from'] ?? null)) {
            $query->whereDate('created_at', '>=', $validated['date_from']);
        }

        if (filled($validated['date_to'] ?? null)) {
            $query->whereDate('created_at', '<=', $validated['date_to']);
        }

        if (filled($validated['actor_id'] ?? null)) {
            $query->where('actor_id', $validated['actor_id']);
        }

        $entries = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(function (AuditLog $entry): array {
                $details = json_decode(
                    $entry->description ?? '{}',
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                );

                if (! is_array($details)) {
                    throw new \UnexpectedValueException('Les détails du journal doivent être un objet JSON.');
                }

                $actorName = trim(implode(' ', array_filter([
                    $entry->actor?->firstname,
                    $entry->actor?->name,
                ])));
                $actorEmail = $entry->actor?->email;
                $actorLabel = $actorName !== ''
                    ? $actorName.($actorEmail !== null ? " ({$actorEmail})" : '')
                    : 'Administrateur indisponible';

                return [
                    'entry' => $entry,
                    'action_label' => self::ACTION_LABELS[$entry->action] ?? $entry->action,
                    'actor_label' => $actorLabel,
                    'target_label' => $this->targetLabel($entry, $details),
                    'details' => $details,
                ];
            });

        $actorIds = AuditLog::query()
            ->whereNotNull('classification')
            ->whereNotNull('actor_id')
            ->select('actor_id')
            ->distinct();

        return view('admin.audit-logs.index', [
            'entries' => $entries,
            'classifications' => AuditLog::CLASSIFICATIONS,
            'administrators' => User::query()
                ->whereIn('id', $actorIds)
                ->orderBy('name')
                ->orderBy('firstname')
                ->get(['id', 'name', 'firstname', 'email']),
            'fieldLabels' => self::FIELD_LABELS,
        ]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function targetLabel(AuditLog $entry, array $details): string
    {
        $snapshot = $details['after'] ?? $details['before'] ?? [];

        if (! is_array($snapshot)) {
            $snapshot = [];
        }

        if ($entry->entity_type === 'User') {
            $name = trim(implode(' ', array_filter([
                $snapshot['firstname'] ?? null,
                $snapshot['name'] ?? null,
            ])));
            $email = $snapshot['email'] ?? null;

            return implode(' — ', array_filter([
                $name !== '' ? $name : null,
                is_string($email) ? $email : null,
            ])) ?: "Compte utilisateur #{$entry->entity_id}";
        }

        if (in_array($entry->entity_type, ['Direction', 'ActivityCategory'], true)) {
            $type = $entry->entity_type === 'Direction' ? 'Direction' : 'Catégorie';

            return is_string($snapshot['name'] ?? null)
                ? $snapshot['name']
                : "{$type} #{$entry->entity_id}";
        }

        return "{$entry->entity_type} #{$entry->entity_id}";
    }
}
