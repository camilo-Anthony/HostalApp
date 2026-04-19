<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function index(Request $request)
    {
        $query = User::orderBy('name');
        
        if (!$request->filled('show_all')) {
            $query->where('is_active', true);
        }

        $users = $query->get();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:admin,receptionist',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => $data['role'],
            'created_by' => auth()->id(),
        ]);

        $this->audit->log('created', 'users', $user);

        return redirect()->route('users.index')->with('success', "Usuario {$user->name} creado.");
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => "required|string|max:50|unique:users,username,{$user->id}",
            'password' => 'nullable|string|min:6|confirmed',
            'role' => 'required|in:admin,receptionist',
        ]);

        if ($user->is_protected && $data['role'] !== 'admin') {
            return back()->withInput()->with('error', 'Golpe de Estado Denegado: No puedes degradar el rol del Administrador Principal.');
        }

        $old = $user->only(['name', 'username', 'role']);

        $user->update([
            'name' => $data['name'],
            'username' => $data['username'],
            'role' => $data['role'],
        ]);

        if (!empty($data['password'])) {
            $user->update(['password' => $data['password']]);
        }

        $this->audit->log('updated', 'users', $user, $old, $data);

        return redirect()->route('users.index')->with('success', "Usuario {$user->name} actualizado.");
    }

    /**
     * Desactivar usuario (no eliminar).
     */
    public function toggleActive(User $user)
    {
        if ($user->is_protected) {
            return back()->with('error', 'No se puede desactivar al administrador principal.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activado' : 'desactivado';
        $this->audit->log('toggled_active', 'users', $user, null, ['is_active' => $user->is_active]);

        return back()->with('success', "Usuario {$user->name} {$status}.");
    }
}
