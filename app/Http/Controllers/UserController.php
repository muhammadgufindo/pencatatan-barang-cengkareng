<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::withCount('movements')->orderBy('name')->get(),
            'roles' => Role::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'role' => ['required', Rule::enum(Role::class)],
        ], [], ['name' => 'nama', 'password' => 'kata sandi', 'role' => 'peran']);

        User::create($data);

        return back()->with('toast', "✅ {$data['name']} bisa masuk sekarang.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'Tidak bisa menghapus akun sendiri.');
        $user->delete();

        return back()->with('toast', "🗑️ Akun {$user->name} dihapus. Riwayatnya tetap tersimpan.");
    }
}
