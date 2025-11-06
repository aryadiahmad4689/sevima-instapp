<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class InstaAppSeeder extends Seeder
{
    public function run(): void
    {
        // Buat user contoh
        $users = User::factory(10)->create();

        // Buat posts dengan gambar dummy dari factory
        $posts = Post::factory(20)->create([
            // assign ke user random
            'user_id' => function () use ($users) {
                return $users->random()->id;
            },
        ]);

        // Komentar dan like untuk setiap post
        foreach ($posts as $post) {
            // Komentar: 0-5 per post
            $commentCount = rand(0, 5);
            for ($i = 0; $i < $commentCount; $i++) {
                $author = $users->random();
                Comment::create([
                    'user_id' => $author->id,
                    'post_id' => $post->id,
                    'body' => fake()->sentence(),
                ]);
            }

            // Likes: 0-10 unik per post
            $likeUsers = $users->shuffle()->take(rand(0, 10));
            foreach ($likeUsers as $lu) {
                Like::firstOrCreate([
                    'user_id' => $lu->id,
                    'post_id' => $post->id,
                ]);
            }
        }
    }
}