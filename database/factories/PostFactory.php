<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'caption' => $this->faker->sentence(),
            // temporary placeholder, will be replaced in afterCreating
            'image_path' => 'posts/placeholder.png',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Post $post) {
            $path = 'posts/'.$post->user_id.'/'.Str::uuid().'.png';
            // 1x1 transparent PNG
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=');
            Storage::disk('public')->put($path, $png);
            $post->image_path = $path;
            $post->save();
        });
    }
}