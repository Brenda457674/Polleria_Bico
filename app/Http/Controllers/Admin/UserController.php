<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $usuarios = User::orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        return view('admin.users.index', compact('usuarios'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_COCINA])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'activo' => ['nullable', 'boolean'],
        ], [
            'name.required' => __('bico.admin.users.err_name_required'),
            'email.unique' => __('bico.admin.users.err_email_unique'),
            'password.confirmed' => __('bico.admin.users.err_password_confirmed'),
        ]);

        User::create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'role' => $data['role'],
            'password' => $data['password'],
            'activo' => $request->boolean('activo', true),
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('mensaje', __('bico.admin.users.msg_created'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_COCINA])],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'activo' => ['nullable', 'boolean'],
        ]);

        $nuevoActivo = $request->boolean('activo');

        // Protección contra auto-bloqueo o quedarse sin administradores activos
        if ((int) $request->user()->id === (int) $user->id) {
            if (! $nuevoActivo) {
                return back()->withErrors(['user' => __('bico.admin.users.err_self_disable')]);
            }
            if ($data['role'] !== User::ROLE_ADMIN) {
                return back()->withErrors(['user' => __('bico.admin.users.err_self_role')]);
            }
        }

        if ($user->esAdmin() && ($data['role'] !== User::ROLE_ADMIN || ! $nuevoActivo)) {
            $otrosAdminsActivos = User::where('role', User::ROLE_ADMIN)
                ->where('activo', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otrosAdminsActivos === 0) {
                return back()->withErrors(['user' => __('bico.admin.users.err_last_admin')]);
            }
        }

        $payload = [
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'role' => $data['role'],
            'activo' => $nuevoActivo,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('admin.users.index')
            ->with('mensaje', __('bico.admin.users.msg_updated', ['name' => $user->name]));
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return back()->withErrors(['user' => __('bico.admin.users.err_self_toggle')]);
        }

        if ($user->esAdmin() && $user->activo) {
            $otrosAdminsActivos = User::where('role', User::ROLE_ADMIN)
                ->where('activo', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otrosAdminsActivos === 0) {
                return back()->withErrors(['user' => __('bico.admin.users.err_min_admin')]);
            }
        }

        $user->activo = ! $user->activo;
        $user->save();

        $estado = $user->activo
            ? __('bico.admin.categories.state_activated')
            : __('bico.admin.categories.state_deactivated');

        return redirect()
            ->route('admin.users.index')
            ->with('mensaje', __('bico.admin.users.msg_toggled', [
                'name' => $user->name,
                'state' => $estado,
            ]));
    }
}
