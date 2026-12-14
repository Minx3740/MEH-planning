<?php

namespace App\Livewire\Admin;

use App\Models\Direction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class UserTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleId = '';

    public string $directionId = '';

    public string $status = '';

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && Gate::forUser($user)->allows('viewAny', User::class),
            403,
        );
    }

    public function mount(): void
    {
        $this->search = trim((string) request()->query('search', ''));
        $this->roleId = (string) request()->query('role_id', '');
        $this->directionId = (string) request()->query('direction_id', '');
        $this->status = strtoupper((string) request()->query('status', ''));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleId(): void
    {
        $this->resetPage();
    }

    public function updatedDirectionId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'roleId', 'directionId', 'status']);
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);
        $status = strtoupper($this->status);

        $users = User::query()
            ->with(['role', 'direction'])
            ->withCount([
                'sessions as active_sessions_count' => fn (Builder $sessions): Builder => $sessions
                    ->where('status', 'ACTIVE'),
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('firstname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($this->roleId !== '', function (Builder $query): void {
                $query->whereHas('role', function (Builder $roleQuery): void {
                    $roleQuery
                        ->whereIn('code', [Role::ADMIN, Role::SG, Role::DIRECTEUR])
                        ->whereKey($this->roleId);
                });
            })
            ->when($this->directionId !== '', fn (Builder $query): Builder => $query
                ->where('direction_id', $this->directionId))
            ->when($status !== '', fn (Builder $query): Builder => $query
                ->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('livewire.admin.user-table', [
            'users' => $users,
            'roles' => Role::query()
                ->whereIn('code', [Role::ADMIN, Role::SG, Role::DIRECTEUR])
                ->orderBy('name')
                ->get(['id', 'name']),
            'directions' => Direction::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}
