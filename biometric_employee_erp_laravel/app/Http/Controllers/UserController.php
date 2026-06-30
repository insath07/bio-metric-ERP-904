<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('employee')->whereNotNull('employee_id')->latest()->paginate(10);
        $employees = Employee::doesntHave('user')->where('status', 'active')->orderBy('name')->get();

        return view('users.index', compact('users', 'employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(['admin', 'hr', 'employee'])],
            'employee_id' => ['required', 'exists:employees,id', 'unique:users,employee_id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('users.index')->with('success', 'User account created successfully.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->employee_id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(['admin', 'hr', 'employee'])],
            'employee_id' => ['required', 'exists:employees,id', Rule::unique('users', 'employee_id')->ignore($user->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($user->is($request->user()) && ($data['role'] !== $user->role || $data['status'] !== 'active')) {
            return back()->with('error', 'You cannot change your own role or deactivate your own account.');
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User account updated successfully.');
    }

    public function destroy(User $user)
    {
        abort_unless($user->employee_id, 404);

        if ($user->is(request()->user())) {
            return back()->with('error', 'You cannot delete your own logged-in account.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            return back()->with('error', 'The final active administrator account cannot be deleted.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User account deleted successfully.');
    }
}
