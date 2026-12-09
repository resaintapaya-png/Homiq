<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exceptions\StaffAccountException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffAccountRequest;
use App\Http\Requests\Admin\StaffPasswordRequest;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffAccountController extends Controller
{
    public function __construct(private readonly StaffAccountService $accounts) {}

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.staff.index', [
            'accounts' => User::query()->staffMembers()
                ->orderByDesc('is_active')->orderBy('role')->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.staff.create', ['roles' => [UserRole::Staff, UserRole::Admin]]);
    }

    public function store(StaffAccountRequest $request): RedirectResponse
    {
        $user = $this->accounts->create($request->validated());

        return redirect()->route('staff.index')
            ->with('success', "{$user->name} can now sign in with {$user->email}. Share the password with them in person.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.staff.edit', ['account' => $user, 'roles' => [UserRole::Staff, UserRole::Admin]]);
    }

    public function update(StaffAccountRequest $request, User $user): RedirectResponse
    {
        try {
            $this->accounts->update($user, $request->validated(), $request->user());
        } catch (StaffAccountException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.index')->with('success', "{$user->name}’s account was updated.");
    }

    public function password(StaffPasswordRequest $request, User $user): RedirectResponse
    {
        $this->accounts->setPassword($user, $request->validated('password'));

        return redirect()->route('staff.edit', $user)->with('success', "New password set for {$user->name}. Share it with them in person.");
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $this->accounts->deactivate($user, $request->user());
        } catch (StaffAccountException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$user->name} can no longer sign in. They’ll be signed out on their next page.");
    }

    public function reactivate(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $this->accounts->reactivate($user);

        return back()->with('success', "{$user->name} can sign in again.");
    }
}
