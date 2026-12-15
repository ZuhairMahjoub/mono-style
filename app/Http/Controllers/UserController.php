<?php

namespace App\Http\Controllers;

use App\Http\Requests\PageRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly UserService $service) {}

    public function getUsers(PageRequest $request)
    {
        $this->authorize('viewAny', User::class);
        $page = $request->pageOf(User::select('id', 'name', 'email', 'role', 'created_at', 'updated_at', 'email_verified_at'));
        $users = $page->getCollection();
        $count = User::count();

        return response([
            'message' => 'Operation Completed Successfully',
            'meta' => $request->metadata($page), 'total_users' => $count,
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
        $this->service->update($user, $user_validate);

        return response([
            'message' => 'Operation Completed Successfully',
            'user' => UserResource::make($user),
        ], 200);
    }

    public function delete($user_id)
    {
        $user = User::findOrFail($user_id);
        $this->authorize('delete', $user);
        $this->service->delete($user);

        return response()->noContent();
    }

    public function deleteall()
    {
        $this->service->deleteNonAdmins();

        return response()->noContent();
    }
}
