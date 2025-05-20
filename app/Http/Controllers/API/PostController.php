<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Like;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function getPosts(Request $request)
    {
        $user = $request->user();

        $my = $request->query('my');
        $user_id = $request->query('user_id');

        $friendIds = $user->friends()->pluck('pivot_friend_id');
        $friendIds[] = $user->id;

        if ($my === "true") {
            $posts = Post::query()
                ->where('user_id', $user->id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return PostResource::collection($posts);
        }

        if ($user_id) {
            $posts = Post::query()
                ->where('user_id', $user_id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return PostResource::collection($posts);
        }

        $posts = Post::query()
            ->whereIn('user_id', $friendIds)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return PostResource::collection($posts);
    }

    public function createPost(Request $request)
    {

        $validatedData = $request->validate([
            'content' => 'required|string',
            'images' => 'array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120',
        ],[
            'images.*.image' => 'Кожен файл повинен бути зображенням.',
            'images.*.mimes' => 'Допустимі формати: jpeg, png, jpg, gif, svg.',
            'images.*.max' => 'Кожне зображення не повинно перевищувати 5 МБ.',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('posts', 'public');
            }
        }

        $post = Post::query()->create([
            'user_id' => $request->user()->id,
            'content' => $validatedData['content'],
            'images' => $imagePaths ? json_encode($imagePaths) : null,
        ]);

        return response()->json(new PostResource($post));
    }

    public function deletePost(Request $request, Post $post)
    {
        if ($post->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted successfully']);
    }

    public function likePost(Request $request, $id)
    {
        $userId = $request->user()->id;

        // Перевіряємо, чи користувач уже лайкнув пост
        $likeExists = Like::query()->where('post_id', $id)->where('user_id', $userId)->exists();

        if ($likeExists) {
            return response()->json(['message' => 'You already liked this post'], 409);
        }

        // Створюємо лайк
        Like::query()->create([
            'post_id' => $id,
            'user_id' => $userId,
        ]);

        // Збільшуємо кількість лайків у пості
        Post::query()->where('id', $id)->increment('likes_count');

        return response()->json(['message' => 'Post liked successfully']);
    }

    public function unlikePost(Request $request, $id)
    {
        $userId = $request->user()->id;

        // Перевіряємо, чи лайк існує
        $like = Like::query()->where('post_id', $id)->where('user_id', $userId)->first();

        if (!$like) {
            return response()->json(['message' => 'You have not liked this post'], 404);
        }

        // Видаляємо лайк
        $like->delete();

        // Зменшуємо кількість лайків у пості
        Post::query()->where('id', $id)->decrement('likes_count');

        return response()->json(['message' => 'Post unliked successfully']);
    }
}
