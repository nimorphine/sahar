<?php

namespace App\Http\Controllers;

use App\Models\LeaveBalance;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * Display a paginated list of employee users.
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->isManager(), 403);

        $search = trim((string) $request->input('search', ''));

        $users = User::query()
            ->where('role', 'employee')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    /**
     * Show the form for creating a new employee user.
     */
    public function create(): View
    {
        abort_unless(auth()->user()->isManager(), 403);

        return view('users.create');
    }

    /**
     * Store a newly created employee user and initialize their leave balance.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'نام کاربر الزامی است.',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
            'username.required' => 'نام کاربری الزامی است.',
            'username.unique' => 'این نام کاربری قبلاً ثبت شده است.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $createdUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'password' => $validated['password'],
                'role' => 'employee',
            ]);

            LeaveBalance::create([
                'user_id' => $createdUser->id,
                'total_days' => 0,
                'used_days' => 0,
                'remaining_days' => 0,
                'last_checked' => null,
            ]);

            return $createdUser;
        });

        return redirect()
            ->route('users.index')
            ->with('success', "کاربر {$user->name} با موفقیت ایجاد شد.");
    }

    /**
     * Show the form for editing an employee user.
     */
    public function edit(User $user): View
    {
        abort_unless(auth()->user()->isManager(), 403);
        abort_unless($user->role === 'employee', 404);

        return view('users.edit', compact('user'));
    }

    /**
     * Update an existing employee user.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isManager(), 403);
        abort_unless($user->role === 'employee', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'نام کاربر الزامی است.',
            'email.required' => 'ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
            'username.required' => 'نام کاربری الزامی است.',
            'username.unique' => 'این نام کاربری قبلاً ثبت شده است.',
            'password.min' => 'رمز عبور جدید باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'تکرار رمز عبور جدید مطابقت ندارد.',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);

        return redirect()
            ->route('users.index')
            ->with('success', "اطلاعات {$user->name} با موفقیت به‌روزرسانی شد.");
    }
}
