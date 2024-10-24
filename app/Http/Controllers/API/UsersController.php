<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsersController extends Controller
{
    /**
     * Display a listing of the user resource.
     *
     * @param Request $request
     * @return JsonResource
     */
    public function __invoke(Request $request)
    {
        $current_user = $request->user();

        $users = User::query()
            ->where('id', '!=', $current_user->id)
            ->paginate(15);

        return UserResource::collection($users);
    }
}
