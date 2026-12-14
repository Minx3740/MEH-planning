<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityCategory;
use App\Models\AuditLog;
use App\Models\Direction;
use App\Services\AccountAuditService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategorieController extends Controller
{
    public function index(): View
    {
        $this->authorize('admin');

        return view('admin.categories.index', [
            'categories' => ActivityCategory::query()
                ->with('direction')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('admin');

        return view('admin.categories.create', [
            'category' => new ActivityCategory([
                'color' => '#64748B',
                'is_active' => true,
            ]),
            'directions' => Direction::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('admin');

        $attributes = $this->validatedAttributes($request);

        DB::transaction(function () use ($attributes, $request): void {
            $category = ActivityCategory::query()->create($attributes)->load('direction');

            app(AccountAuditService::class)->record(
                $request->user(),
                'category.created',
                $category,
                [
                    'before' => null,
                    'after' => $this->auditSnapshot($category),
                ],
                AuditLog::CLASSIFICATION_CATEGORIES,
            );
        });

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'La catégorie a bien été créée.');
    }

    public function edit(ActivityCategory $category): View
    {
        $this->authorize('admin');

        return view('admin.categories.edit', [
            'category' => $category,
            'directions' => Direction::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ActivityCategory $category): RedirectResponse
    {
        $this->authorize('admin');

        $attributes = $this->validatedAttributes($request, $category);

        DB::transaction(function () use ($attributes, $category, $request): void {
            $category = ActivityCategory::query()
                ->whereKey($category->getKey())
                ->lockForUpdate()
                ->firstOrFail()
                ->load('direction');
            $before = $this->auditSnapshot($category);
            $category->update($attributes);
            $category->load('direction');

            app(AccountAuditService::class)->record(
                $request->user(),
                'category.updated',
                $category,
                [
                    'before' => $before,
                    'after' => $this->auditSnapshot($category),
                ],
                AuditLog::CLASSIFICATION_CATEGORIES,
            );
        });

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'La catégorie a bien été mise à jour.');
    }

    /**
     * @return array{direction_id: int|null, name: string, description: string|null, color: string, is_active: bool}
     */
    private function validatedAttributes(Request $request, ?ActivityCategory $category = null): array
    {
        $submittedDirectionId = $request->input('direction_id');
        $directionId = is_scalar($submittedDirectionId) && $submittedDirectionId !== ''
            ? filter_var($submittedDirectionId, FILTER_VALIDATE_INT)
            : null;
        $directionScopeId = $directionId === false ? 0 : $directionId;

        $uniqueName = Rule::unique('activity_categories', 'name')
            ->where(static function (Builder $query) use ($directionScopeId): Builder {
                return $directionScopeId === null
                    ? $query->whereNull('direction_id')
                    : $query->where('direction_id', $directionScopeId);
            });

        if ($category !== null) {
            $uniqueName->ignore($category);
        }

        $attributes = $request->validate(
            [
                'direction_id' => ['nullable', 'integer', 'exists:directions,id'],
                'name' => ['required', 'string', 'max:100', $uniqueName],
                'description' => ['nullable', 'string'],
                'color' => ['required', 'string', 'regex:/\A#[0-9a-fA-F]{6}(?:[0-9a-fA-F]{2})?\z/'],
                'is_active' => ['required', 'boolean'],
            ],
            [
                'direction_id.integer' => 'La direction sélectionnée est invalide.',
                'direction_id.exists' => 'La direction sélectionnée est introuvable.',
                'name.required' => 'Le nom de la catégorie est obligatoire.',
                'name.max' => 'Le nom de la catégorie ne peut pas dépasser 100 caractères.',
                'name.unique' => 'Une catégorie portant ce nom existe déjà pour ce rattachement.',
                'color.required' => 'Une couleur est obligatoire.',
                'color.regex' => 'La couleur sélectionnée est invalide.',
                'is_active.required' => 'Le statut de la catégorie est obligatoire.',
                'is_active.boolean' => 'Le statut de la catégorie est invalide.',
            ],
        );

        $attributes['direction_id'] = filled($attributes['direction_id'] ?? null)
            ? (int) $attributes['direction_id']
            : null;
        $attributes['is_active'] = (bool) $attributes['is_active'];

        return $attributes;
    }

    /**
     * @return array{direction_id: int|null, direction_name: string|null, name: string, description: string|null, color: string, is_active: bool}
     */
    private function auditSnapshot(ActivityCategory $category): array
    {
        return [
            'direction_id' => $category->direction_id === null ? null : (int) $category->direction_id,
            'direction_name' => $category->direction?->name,
            'name' => $category->name,
            'description' => $category->description,
            'color' => $category->color,
            'is_active' => (bool) $category->is_active,
        ];
    }
}
