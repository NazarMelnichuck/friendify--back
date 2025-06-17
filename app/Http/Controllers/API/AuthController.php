<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileUserResource;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Validator;
use Illuminate\Support\Facades\Password;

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

        if ($validator->fails()) {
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

        if (!$userExists) {
            return response()->json([
                "message" => 'Auth.Messages.userNotFound'
            ], 404);
        }

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $user = Auth::user();
            $token = $user->createToken('MyApp')->plainTextToken;
//            $request->session()->regenerate();

            return response()->json([
                "user" => ProfileUserResource::make($user),
                "token" => $token,
                "message" => 'User login successfully.'
            ], 200);
        } else {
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

    /**
     * Sends a reset link to the user's email.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['message' => 'Auth.Messages.userNotFound'], 404);
        }

        $token = Password::broker()->createToken($user);

        $user->notify(new ResetPasswordNotification($token));

        return response()->json(['message' => 'The password recovery sheet has been sent.']);
    }

    /**
     * Resets the user's password using the provided token.
     */
    public function reset(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'password' => 'required|string|confirmed|min:1',
            'email' => 'required|email|exists:users,email',
        ]);

        $data = $validator->validated();

        $user = User::query()->where('email', $data['email'])->first();

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $passwordReset = Password::broker()->tokenExists($user, $request->token);

        if (!$passwordReset) {
            return response()->json(['message' => 'UpdatePassword.Messages.tokenExpired'], 400);
        }

        $credentials = [
            'email' => $data['email'],
            'password' => $request->password,
            'password_confirmation' => $request->password_confirmation,
            'token' => $request->token,
        ];

        $status = Password::reset(
            $credentials,
            function ($user, $password) {
                $user->forceFill([
                    'password' => bcrypt($password)
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'The password has been successfully changed.']);
        } else {
            return response()->json(['message' => 'UpdatePassword.Messages.tokenExpired'], 400);
        }
    }
}
