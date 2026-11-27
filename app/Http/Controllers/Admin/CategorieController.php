<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityCategory;
use App\Models\Direction;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        ActivityCategory::query()->create($this->validatedAttributes($request));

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

        $category->update($this->validatedAttributes($request, $category));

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
}
