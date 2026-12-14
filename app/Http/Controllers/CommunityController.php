<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User; // Tambahkan ini
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommunityController extends Controller
{
    public function index()
    {
        $posts = Post::with('user')->withCount(['likes', 'comments'])->latest()->get();

        $heroes = \App\Models\Hero::select('id', 'name_localized', 'img_url')->orderBy('name_localized')->get();
        $items = \App\Models\Item::select('id', 'dname', 'img_url')->orderBy('dname')->get();

        return view('community.index', compact('posts', 'heroes', 'items'));
    }

    public function store(Request $request)
    {
        $rules = [
            'category' => 'required|in:general,match_result,hero_build,item_build',
            'content' => 'required|string|max:1000',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4,mov,avi|max:5120',
        ];

        if ($request->category === 'match_result') {
            $rules['hero_name'] = 'required|string';
            $rules['match_result'] = 'required|in:Win,Loss';
            $rules['kda'] = 'required|string';
        } elseif (in_array($request->category, ['hero_build', 'item_build'])) {
            $rules['hero_id'] = 'required|exists:heroes,id';
            $rules['items'] = 'nullable|array';
        }

        $request->validate($rules);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('posts', 'public');
        }

        $matchData = null;
        if ($request->category === 'match_result') {
            $matchData = [
                'hero_name' => $request->hero_name,
                'result' => $request->match_result,
                'kda' => $request->kda,
            ];
        }

        Post::create([
            'user_id' => Auth::id(),
            'category' => $request->category,
            'content' => $request->content,
            'image' => $imagePath,
            'hero_id' => $request->hero_id ?? null,
            'match_data' => $matchData,
            'recommended_items' => $request->items ?? null,
        ]);

        return back()->with('success', 'Postingan berhasil diterbitkan!');
    }

    public function destroy(Post $post)
    {
        // Pastikan yang menghapus adalah pemilik postingan
        if (Auth::id() !== $post->user_id) {
            return back()->with('error', 'Unauthorized');
        }

        $post->delete();
        return back()->with('success', 'Postingan dihapus.');
    }
    
    // Fitur Like
    public function toggleLike(Post $post)
    {
        $like = $post->likes()->where('user_id', Auth::id())->first();
        if ($like) {
            $like->delete();
        } else {
            $post->likes()->create(['user_id' => Auth::id()]);
        }
        return back();
    }
}