<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $businessId = $this->businessId($request);

        $staff = User::query()
            ->with(['role', 'branch'])
            ->where('business_id', $businessId)
            ->whereHas('role', fn ($query) => $query->where('name', '!=', Role::OWNER))
            ->orderBy('name')
            ->paginate(15);

        return view('staff.index', compact('staff'));
    }

    public function create(Request $request): View
    {
        return view('staff.form', $this->formOptions($request) + ['staff' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $businessId = $this->businessId($request);
        $validated = $request->validate($this->rules($businessId) + [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $staff = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'is_active' => true,
        ]);
        $staff->business_id = $businessId;
        $staff->role_id = $validated['role_id'];
        $staff->branch_id = $validated['branch_id'] ?? null;
        $staff->save();

        return redirect()->route('users.index')->with('success', 'Staff account created successfully.');
    }

    public function edit(Request $request, int $user): View
    {
        $staff = $this->findStaff($request, $user);

        return view('staff.form', $this->formOptions($request) + ['staff' => $staff]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $this->normalizeEmail($request);
        $staff = $this->findStaff($request, $user);
        $validated = $request->validate($this->rules($this->businessId($request), $staff->id) + [
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $staff->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);
        $staff->role_id = $validated['role_id'];
        $staff->branch_id = $validated['branch_id'] ?? null;

        if (filled($validated['password'] ?? null)) {
            $staff->password = $validated['password'];
        }

        $staff->save();

        return redirect()->route('users.index')->with('success', 'Staff account updated successfully.');
    }

    public function toggleStatus(Request $request, int $user): RedirectResponse
    {
        $staff = $this->findStaff($request, $user);
        $staff->is_active = ! $staff->is_active;
        $staff->save();

        return redirect()->route('users.index')->with(
            'success',
            $staff->is_active ? 'Staff account activated.' : 'Staff account deactivated.'
        );
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }

    private function businessId(Request $request): int
    {
        $businessId = $request->user()?->business_id;

        abort_unless($businessId, 403);

        return (int) $businessId;
    }

    private function findStaff(Request $request, int $userId): User
    {
        return User::query()
            ->where('business_id', $this->businessId($request))
            ->whereHas('role', fn ($query) => $query->where('name', '!=', Role::OWNER))
            ->findOrFail($userId);
    }

    private function formOptions(Request $request): array
    {
        $businessId = $this->businessId($request);

        return [
            'roles' => Role::query()
                ->whereIn('name', [Role::MANAGER, Role::CASHIER, Role::STOREKEEPER])
                ->orderBy('label')
                ->get(),
            'branches' => Branch::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ];
    }

    private function rules(int $businessId, ?int $ignoreUserId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)],
            'phone' => ['nullable', 'string', 'max:50'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->whereNot('name', Role::OWNER),
            ],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('business_id', $businessId),
            ],
        ];
    }
}
