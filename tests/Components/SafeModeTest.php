<?php

namespace Tests\Components;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Internetguru\ModelBrowser\Components\TableModelBrowser;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class SafeModeTest extends TestCase
{
    private function setSafeMode(bool $on = true): void
    {
        config(['ig-common.safe.enabled' => $on]);
    }

    /** @param  array<string, mixed>  $parameters */
    private function browser(array $parameters = []): Testable
    {
        return Livewire::test(TableModelBrowser::class, $parameters + [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filterSessionKey' => 'test-safe-mode',
            'filters' => ['name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name']],
        ]);
    }

    public function test_free_text_is_ignored_and_filters_keep_working()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Alice']);
        User::factory()->create(['name' => 'Bob']);
        $this->setSafeMode();

        Livewire::withQueryParams(['q' => 'alice']);
        $this->browser()->assertSee('Alice')->assertSee('Bob')
            ->assertSeeHtml('mb-free-text-ignored')
            ->assertSet('searchQuery', 'alice')
            ->set('searchQuery', 'name:alice')
            ->assertDontSee('Bob')
            ->assertDontSeeHtml('mb-free-text-ignored');

        $this->setSafeMode(false);
        Livewire::withQueryParams(['q' => 'alice']);
        $this->browser()->assertDontSee('Bob')->assertDontSeeHtml('mb-free-text-ignored');
    }

    public function test_an_export_is_refused_even_for_a_list_opened_before()
    {
        $component = $this->browser()->assertSeeHtml('download()');
        $this->setSafeMode();

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), ['snapshot' => json_encode($component->snapshot)])
            ->assertForbidden()
            ->assertSee(__('model-browser::global.download-csv.paused'));
        $this->browser()->assertDontSeeHtml('x-on:click="download()"')
            ->assertSeeHtml('data-bs-title="' . __('model-browser::global.download-csv.paused') . '"');
    }

    public function test_statistics_are_grayed_out_and_not_computed()
    {
        $this->setSafeMode();

        $this->browser()
            ->assertSeeHtml('data-bs-title="' . __('model-browser::global.stats.paused') . '"')
            ->assertDontSeeHtml('mb-load-stats')
            ->call('loadTotalStats')
            ->assertSet('stats', null);
    }

    public function test_nothing_is_grayed_out_outside_safe_mode()
    {
        $this->browser()->assertDontSeeHtml('ig-inactive')->assertSeeHtml('mb-load-stats');
    }

    public function test_pages_are_smaller_and_paging_ends_at_the_deepest_row()
    {
        config(['model-browser.safe_per_page_max' => 4, 'model-browser.safe_max_depth' => 8]);
        $this->setSafeMode();

        $component = $this->browser();
        $this->assertCount(4, $component->instance()->rows()->items());
        $this->assertTrue($component->instance()->rows()->hasMorePages());

        $component->assertDontSeeHtml('mb-safe-depth');

        $component->call('nextPage')->assertSet('skip', 4)->assertSeeHtml('mb-safe-depth');
        $this->assertCount(4, $component->instance()->rows()->items());
        $this->assertFalse($component->instance()->rows()->hasMorePages());

        $component->set('skip', 100000)->assertSet('skip', 4);
        $component->call('loadMore')->assertSet('extraRows', 0);
        $component->call('previousPage')->assertSet('skip', 0);
    }

    public function test_the_notice_about_the_deepest_row_reads_the_page_once()
    {
        config(['model-browser.safe_per_page_max' => 4, 'model-browser.safe_max_depth' => 4]);
        $this->setSafeMode();
        DB::enableQueryLog();

        $this->browser()->assertSeeHtml('mb-safe-depth');

        $pages = array_filter(DB::getQueryLog(), fn (array $query) => str_starts_with($query['query'], 'select * from "users"'));
        $this->assertCount(1, $pages);
    }
}
