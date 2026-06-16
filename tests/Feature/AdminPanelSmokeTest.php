<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Contents\Pages\CreateContent;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Article;
use App\Models\Category;
use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_load_resource_pages(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'title' => '茶道基礎',
            'slug' => 'chado-kiso',
        ]);

        $content = Content::create([
            'title' => '抹茶',
            'slug' => 'matcha',
            'status' => 'published',
        ]);
        $content->categories()->attach($category->id);

        $article = Article::create([
            'title' => '茶道入門指南',
            'slug' => 'chado-nyumon-guide',
            'kind' => 'pillar',
            'visibility' => 'public',
            'status' => 'published',
        ]);
        $article->contents()->attach($content->id, ['sort_order' => 0]);

        $pages = [
            '/admin',
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$category->id}",
            "/admin/categories/{$category->id}/edit",
            '/admin/contents',
            '/admin/contents/create',
            "/admin/contents/{$content->id}",
            "/admin/contents/{$content->id}/edit",
            '/admin/articles',
            '/admin/articles/create',
            "/admin/articles/{$article->id}",
            "/admin/articles/{$article->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$user->id}",
            "/admin/users/{$user->id}/edit",
        ];

        foreach ($pages as $page) {
            $this->actingAs($user)->get($page)->assertOk();
        }
    }

    public function test_admin_can_create_category(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateCategory::class)
            ->fillForm([
                'title' => '花道',
                'slug' => 'kado',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', [
            'title' => '花道',
            'slug' => 'kado',
        ]);
    }

    public function test_admin_can_create_content_with_categories_and_auto_published_at(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'title' => '茶道基礎',
            'slug' => 'chado-kiso',
        ]);

        Livewire::actingAs($user)
            ->test(CreateContent::class)
            ->fillForm([
                'title' => '抹茶',
                'slug' => 'matcha',
                'status' => 'published',
                'categories' => [$category->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $content = Content::where('slug', 'matcha')->first();

        $this->assertNotNull($content);
        $this->assertTrue($content->categories->contains($category));
        $this->assertNotNull($content->published_at);
    }

    public function test_admin_can_change_another_admins_password(): void
    {
        $editor = User::factory()->create();
        $target = User::factory()->create();

        Livewire::actingAs($editor)
            ->test(EditUser::class, ['record' => $target->getKey()])
            ->fillForm(['password' => 'new-strong-password'])
            ->call('save')
            ->assertHasNoFormErrors();

        $hashAfterPasswordChange = $target->refresh()->password;
        $this->assertTrue(Hash::check('new-strong-password', $hashAfterPasswordChange));

        // Saving with a blank password must not wipe out the existing hash.
        Livewire::actingAs($editor)
            ->test(EditUser::class, ['record' => $target->getKey()])
            ->fillForm(['name' => 'Renamed Admin', 'password' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($hashAfterPasswordChange, $target->refresh()->password);
        $this->assertSame('Renamed Admin', $target->refresh()->name);
    }
}
