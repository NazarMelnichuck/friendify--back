<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileUserResource;
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Validator;

class AuthController extends Controller
{
    /**
     * Register api
     *
     * @return \Illuminate\Http\Response
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required',
            'email' => 'required|email',
            'password' => 'required',
            'c_password' => 'required|same:password',
        ]);

        if($validator->fails()){
            return response()->json([
                "errors" => $validator->errors()
            ], 404);
        }

        $errors = [];

        if (User::query()->where('email', $request->email)->exists()) {
            $errors['email'] = "Auth.Messages.emailAlreadyTaken";
        }

        if (User::where('username', $request->username)->exists()) {
            $errors['username'] = "Auth.Messages.usernameAlreadyTaken";
        }

        if (!empty($errors)) {
            return response()->json([
                "errors" => $errors
            ], 409);
        }

        $input = $request->all();
        $input['password'] = bcrypt($input['password']);

        $user = User::create($input);
        $token = $user->createToken('MyApp')->plainTextToken;

        $success['username'] = $user->username;
        $success['image'] = $user->image;

        return response()->json([
            "user" => $success,
            "token" => $token,
            "massage" => 'User login successfully.'
        ], 200);
    }

    /**
     * Login api
     *
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request): JsonResponse
    {
        $userExists = User::query()->where('email', $request->email)->first();

        if(!$userExists){
            return response()->json([
                "message" => 'User not found'
            ], 404);
        }

        if(Auth::attempt(['email' => $request->email, 'password' => $request->password])){
            $user = Auth::user();
            $token = $user->createToken('MyApp')->plainTextToken;
//            $request->session()->regenerate();

            return response()->json([
                "user" => ProfileUserResource::make($user),
                "token" => $token,
                "message" => 'User login successfully.'
            ], 200);
        }

        else{
            return response()->json([
                "message" => 'Auth.Messages.incorrectCredentials'
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        $user->tokens->each(function ($token) {
            $token->delete();
        });

//        $request->session()->invalidate();
//        $request->session()->regenerateToken();

        return response()->json([
            "message" => 'User logout successfully.'
        ], 200);
    }
}
