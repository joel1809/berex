<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_refused_rename_is_shown_again_on_its_category_and_not_in_the_creation_form(): void
    {
        Category::factory()->create(['name' => 'Gants']);
        $category = Category::factory()->create(['name' => 'Seringues']);

        $page = $this->actingAs(User::factory()->admin()->create())->from(route('admin.categories.index'))->followingRedirects()
            ->put(route('admin.categories.update', $category), ['editing' => $category->id, 'name' => 'Gants', 'description' => 'Stériles'])
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/id="cat-'.$category->id.'"[^>]*data-show-on-load/', $page);
        $this->assertSame(1, substr_count($page, 'data-show-on-load'));
        $this->assertMatchesRegularExpression('/id="cat-name-'.$category->id.'" name="name"\s+value="Gants"\s+required class="form-control is-invalid"/', $page);
        $this->assertMatchesRegularExpression('/id="cat-desc-'.$category->id.'" name="description"\s+value="Stériles"/', $page);
        $this->assertMatchesRegularExpression('/id="name" name="name"\s+required class="form-control"/', $page);
        $this->assertSame('Seringues', $category->refresh()->name);
    }

    public function test_a_refused_creation_is_shown_again_in_the_creation_form_only(): void
    {
        $category = Category::factory()->create(['name' => 'Gants']);

        $page = $this->actingAs(User::factory()->admin()->create())->from(route('admin.categories.index'))->followingRedirects()
            ->post(route('admin.categories.store'), ['name' => 'Gants', 'description' => 'Doublon'])
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-show-on-load', $page);
        $this->assertMatchesRegularExpression('/id="name" name="name"\s+value="Gants"\s+required class="form-control is-invalid"/', $page);
        $this->assertMatchesRegularExpression('/id="cat-name-'.$category->id.'" name="name"\s+value="Gants"\s+required class="form-control"/', $page);
    }
}
