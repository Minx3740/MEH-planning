<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Direction;
use App\Models\Group;
use App\Services\AccountAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DirectionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Direction::class);

        return view('admin.directions.index', [
            'directions' => Direction::query()
                ->with('group')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Direction::class);

        return view('admin.directions.create', [
            'direction' => new Direction,
            'groups' => Group::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Direction::class);

        $attributes = $this->validatedAttributes($request);

        DB::transaction(function () use ($attributes, $request): void {
            $direction = Direction::query()->create($attributes)->load('group');

            app(AccountAuditService::class)->record(
                $request->user(),
                'direction.created',
                $direction,
                [
                    'before' => null,
                    'after' => $this->auditSnapshot($direction),
                ],
                AuditLog::CLASSIFICATION_DIRECTIONS,
            );
        });

        return redirect()
            ->route('admin.directions.index')
            ->with('status', 'La direction a bien été créée.');
    }

    public function edit(Direction $direction): View
    {
        $this->authorize('update', $direction);

        return view('admin.directions.edit', [
            'direction' => $direction->load('group'),
            'groups' => Group::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Direction $direction): RedirectResponse
    {
        $this->authorize('update', $direction);

        $attributes = $this->validatedAttributes($request, $direction);

        DB::transaction(function () use ($attributes, $direction, $request): void {
            $direction = Direction::query()
                ->whereKey($direction->getKey())
                ->lockForUpdate()
                ->firstOrFail()
                ->load('group');
            $before = $this->auditSnapshot($direction);
            $direction->update($attributes);
            $direction->load('group');

            app(AccountAuditService::class)->record(
                $request->user(),
                'direction.updated',
                $direction,
                [
                    'before' => $before,
                    'after' => $this->auditSnapshot($direction),
                ],
                AuditLog::CLASSIFICATION_DIRECTIONS,
            );
        });

        return redirect()
            ->route('admin.directions.index')
            ->with('status', 'La direction a bien été mise à jour.');
    }

    /**
     * @return array{group_id: int, name: string, code?: string|null, description?: string|null}
     */
    private function validatedAttributes(Request $request, ?Direction $direction = null): array
    {
        $submittedGroupId = $request->input('group_id');
        $groupId = is_scalar($submittedGroupId)
            ? filter_var($submittedGroupId, FILTER_VALIDATE_INT)
            : false;

        $attributes = $request->validate(
            [
                'group_id' => ['required', 'integer', 'exists:groups,id'],
                'name' => [
                    'required',
                    'string',
                    'max:150',
                    Rule::unique('directions', 'name')
                        ->where('group_id', $groupId === false ? 0 : $groupId)
                        ->ignore($direction?->getKey()),
                ],
                'code' => [
                    'nullable',
                    'string',
                    'max:50',
                    Rule::unique('directions', 'code')->ignore($direction?->getKey()),
                ],
                'description' => ['nullable', 'string'],
            ],
            [
                'group_id.required' => 'Un groupe est obligatoire pour cette direction.',
                'group_id.integer' => 'Le groupe sélectionné est invalide.',
                'group_id.exists' => "Le groupe sélectionné n'existe pas.",
                'name.required' => 'Le nom de la direction est obligatoire.',
                'name.string' => 'Le nom de la direction doit être une chaîne de caractères.',
                'name.max' => 'Le nom de la direction ne peut pas dépasser 150 caractères.',
                'name.unique' => 'Une direction de ce nom existe déjà dans ce groupe.',
                'code.string' => 'Le code de la direction doit être une chaîne de caractères.',
                'code.max' => 'Le code de la direction ne peut pas dépasser 50 caractères.',
                'code.unique' => 'Ce code de direction est déjà utilisé.',
                'description.string' => 'La description de la direction doit être une chaîne de caractères.',
            ],
        );

        $attributes['group_id'] = (int) $attributes['group_id'];

        return $attributes;
    }

    /**
     * @return array{group_id: int, group_name: string|null, name: string, code: string|null, description: string|null}
     */
    private function auditSnapshot(Direction $direction): array
    {
        return [
            'group_id' => (int) $direction->group_id,
            'group_name' => $direction->group?->name,
            'name' => $direction->name,
            'code' => $direction->code,
            'description' => $direction->description,
        ];
    }
}
