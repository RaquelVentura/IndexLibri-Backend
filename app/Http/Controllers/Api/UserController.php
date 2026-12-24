<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->orderBy('name')->orderBy('id')->paginate(15);

        return UserResource::collection($users);
    }

    public function clients()
    {
        $clients = User::with('role')
            ->whereHas('role', fn ($query) => $query->where('name', Role::CLIENTE))
            ->where('active', true)
            ->orderBy('name')
            ->get();

        return UserResource::collection($clients);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);

        return new UserResource($user->load('role'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role_id' => ['sometimes', 'required', 'exists:roles,id'],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'active' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        if (! $user->active) {
            $user->tokens()->delete();
        }

        return new UserResource($user->load('role'));
    }

    public function destroy(User $user)
    {
        $user->update(['active' => false]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Usuario desactivado.']);
    }
}
