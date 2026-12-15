<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function getUsers()
    {
        $this->authorize('viewAny', User::class);
        $users = User::all();
        $count = $users->count();

        return response([
            'message' => 'Operation Completed Successfully',
            'total_users' => $count,
            'users' => UserResource::collection($users),
        ], 200);
    }

    public function getUser($user_id)
    {
        $user = User::findOrFail($user_id);
        $this->authorize('view', $user);

        return response([
            'message' => 'Operation Completed Successfully',
            'user' => UserResource::make($user),
        ]);
    }

    public function update(UserUpdateRequest $request, $user_id)
    {
        $user = User::findOrFail($user_id);
        $this->authorize('update', $user);
        $user_validate = $request->validated();
        $user->update($user_validate);

        return response([
            'message' => 'Operation Completed Successfully',
            'user' => UserResource::make($user),
        ], 200);
    }

    public function delete($user_id)
    {
        $user = User::findOrFail($user_id);
        $this->authorize('delete', $user);
        $user->delete();

        return response()->noContent();
    }

    public function deleteall()
    {
        User::where('role', '!=', 'admin')->delete();

        return response()->noContent();
    }
}
