<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredBusinessController extends Controller
{
    /**
     * Supported currency codes during business onboarding.
     *
     * @var list<string>
     */
    public const CURRENCIES = ['GHS', 'USD', 'EUR', 'GBP', 'NGN'];

    public function create(): View
    {
        return view('auth.register', [
            'currencies' => self::CURRENCIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Normalize email inputs before validation so mixed-case entries pass
        // uniqueness checks consistently without frustrating mobile users.
        $request->merge([
            'email' => is_string($request->input('email'))
                ? Str::lower(trim($request->input('email')))
                : $request->input('email'),
            'business_email' => is_string($request->input('business_email'))
                ? Str::lower(trim($request->input('business_email')))
                : $request->input('business_email'),
        ]);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_email' => ['nullable', 'string', 'email', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', Rule::in(self::CURRENCIES)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $ownerRole = Role::where('name', Role::OWNER)->firstOrFail();

            $business = Business::create([
                'name' => $validated['business_name'],
                'slug' => $this->generateUniqueSlug($validated['business_name']),
                'email' => filled($validated['business_email'] ?? null)
                    ? $validated['business_email']
                    : $validated['email'],
                'phone' => $validated['business_phone'] ?? null,
                'address' => $validated['business_address'] ?? null,
                'currency' => $validated['currency'] ?? 'GHS',
                'is_active' => true,
            ]);

            $branch = new Branch([
                'name' => 'Main Branch',
                'code' => 'MAIN',
                'phone' => $business->phone,
                'address' => $business->address,
                'is_main' => true,
                'is_active' => true,
            ]);
            $branch->business_id = $business->id;
            $branch->save();

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'is_active' => true,
            ]);
            $user->business_id = $business->id;
            $user->role_id = $ownerRole->id;
            $user->branch_id = $branch->id;
            $user->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $destination = Route::has('dashboard') ? route('dashboard') : url('/');

        return redirect($destination)
            ->with('success', 'Your business account has been created.');
    }

    private function generateUniqueSlug(string $businessName): string
    {
        $baseSlug = Str::slug($businessName) ?: 'business';
        $slug = $baseSlug;
        $counter = 2;

        while (Business::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
