<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Resources\UserResource;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\PartialUpdateUserRequest;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $filters = request()->validate([
            'username' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'max:255'],
            'trashed' => ['sometimes', 'boolean'],
            'is_trashed' => ['sometimes', 'boolean'],
        ]);

        $usersQuery = User::query()
            ->when(isset($filters['username']), function ($query) use ($filters) {
                $query->where('username', 'like', '%' . $filters['username'] . '%');
            })
            ->when(isset($filters['email']), function ($query) use ($filters) {
                $query->where('email', 'like', '%' . $filters['email'] . '%');
            });

        $trashedFilter = request()->boolean('trashed') || request()->boolean('is_trashed');

        if ($trashedFilter) {
            $usersQuery->onlyTrashed();
}


        $users = $usersQuery->get();

        return UserResource::collection($users);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return UserResource::make($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $user->update($request->validated());

        return UserResource::make($user);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Str::random(8); // Le colocamos una contraseña por defecto
        $data['hiring_date'] = $data['hiring_date'] ?? now()->toDateString();

        $user = User::create($data);
        
        return response()->json(UserResource::make($user), 201);
    }

    /**
     * Partially update the specified resource in storage.
     */
    public function patch(PartialUpdateUserRequest $request, User $user)
    {
        $user->update($request->validated());

        return UserResource::make($user);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $user->delete();

        return response()->json([
            'message' => 'El usuario ha sido eliminado correctamente.'
        ]);
    }

    /**
     * Restore the specified resource from storage.
     */
    public function restore(int $user)
    {
        $trashedUser = User::onlyTrashed()->findOrFail($user);
        $trashedUser->restore();

        return response()->json([
            'message' => 'Usuario restaurado correctamente.'
        ]);
    }
}
