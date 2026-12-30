<?php

namespace Tests\Components;

use App\Models\AccessorUser;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\View\ViewException;
use Internetguru\ModelBrowser\Components\TableModelBrowser;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TableModelBrowserTest extends TestCase
{
    public function test_can_mount_with_default_values()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
        ])->assertSet('model', User::class)
            ->assertSet('lightDarkStep', 1);
    }

    public function test_offers_the_fullscreen_switch_unless_turned_off()
    {
        Livewire::test(TableModelBrowser::class, ['model' => User::class])
            ->assertSeeHtml('fullscreen btn');
        Livewire::test(TableModelBrowser::class, ['model' => User::class, 'fullscreen' => false])
            ->assertDontSeeHtml('fullscreen btn');

        config(['model-browser.fullscreen' => false]);
        Livewire::test(TableModelBrowser::class, ['model' => User::class])
            ->assertDontSeeHtml('fullscreen btn');
    }

    public function test_renders_correct_view()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
        ])->assertViewIs('model-browser::livewire.table');
    }

    public function test_empty_result_caused_by_filters_offers_reset()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Zenon Unique']);

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-table-filters',
        ]);

        $component->set('filterValues.name', 'NoSuchName')
            ->call('applyFilters')
            ->assertSee(__('model-browser::global.no-results-filtered'))
            ->assertSee(__('model-browser::global.reset-filters'));
    }

    public function test_empty_result_without_filters_shows_plain_message()
    {
        User::query()->delete();

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSee(__('model-browser::global.no-results'))
            ->assertDontSee(__('model-browser::global.reset-filters'));
    }

    public function test_pagination_shows_the_window_and_the_total_on_one_line()
    {
        User::query()->delete();
        User::factory()->count(25)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        // The window is rendered inline; the total arrives from the "count" island
        $component->assertSeeHtml('1–20')
            ->assertSeeHtml(__('model-browser::pagination.of'))
            ->assertSeeHtml('model-browser__count');

        // Once loaded, the total lands on that same line
        $component->call('loadTotalCount')
            ->assertSet('totalCount', 25)
            ->assertSeeHtml('25');
    }

    public function test_pagination_no_longer_offers_a_page_limit_select()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertDontSeeHtml('per-page-select')
            ->assertDontSeeHtml('wire:change="setPerPage');
    }

    public function test_the_page_shows_a_default_page_and_grows_only_on_demand()
    {
        User::query()->delete();
        User::factory()->count(50)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $component->assertSet('perPage', TableModelBrowser::PER_PAGE_DEFAULT)
            ->assertSet('extraRows', 0)
            ->assertSee(__('model-browser::pagination.load-more'))
            ->assertSeeHtml('1–20');

        // Loading more grows this page only — the page size itself is untouched
        $component->call('loadMore')
            ->assertSet('perPage', TableModelBrowser::PER_PAGE_DEFAULT)
            ->assertSet('extraRows', TableModelBrowser::PER_PAGE_STEP)
            ->assertSeeHtml('1–40');
    }

    public function test_the_arrows_move_by_a_default_page_and_drop_the_extra_rows()
    {
        User::query()->delete();
        // Enough rows for every window below to be full
        User::factory()->count(70)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $component->call('loadMore')->assertSeeHtml('1–40');

        // Next steps on by one default page, not past everything that was loaded
        $component->call('nextPage')
            ->assertSet('skip', TableModelBrowser::PER_PAGE_DEFAULT)
            ->assertSet('extraRows', 0)
            ->assertSeeHtml('21–40');

        $component->call('loadMore')->assertSeeHtml('21–60');

        $component->call('previousPage')
            ->assertSet('skip', 0)
            ->assertSet('extraRows', 0)
            ->assertSeeHtml('1–20');
    }

    public function test_changing_the_filters_drops_the_extra_rows()
    {
        User::query()->delete();
        User::factory()->count(50)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-load-more-filters',
        ]);

        $component->call('loadMore')->assertSet('extraRows', TableModelBrowser::PER_PAGE_STEP);

        $component->set('searchQuery', 'a')->call('applySearch')
            ->assertSet('extraRows', 0);
    }

    public function test_load_more_is_not_offered_on_the_last_page()
    {
        User::query()->delete();
        User::factory()->count(3)->create();

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSeeHtml('1–3')
            ->assertDontSee(__('model-browser::pagination.load-more'));
    }

    public function test_load_more_never_grows_the_page_past_the_maximum()
    {
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $steps = (int) ceil(TableModelBrowser::PER_PAGE_MAX / TableModelBrowser::PER_PAGE_STEP) + 1;
        for ($i = 0; $i < $steps; $i++) {
            $component->call('loadMore');
        }

        $component->assertSet(
            'extraRows',
            TableModelBrowser::PER_PAGE_MAX - TableModelBrowser::PER_PAGE_DEFAULT,
        );
        $this->assertSame(TableModelBrowser::PER_PAGE_MAX, $component->instance()->windowSize());
    }

    public function test_stats_load_when_a_menu_is_first_opened()
    {
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $this->assertDoesNotMatchRegularExpression('/<button[^>]*model-browser__stats-toggle[^>]*disabled/', $component->html());
        $component->assertSeeHtml("\$dispatch('mb-load-stats')")
            ->assertSeeHtml('x-on:mb-load-stats.window')
            ->assertSeeHtml('spinner-border')
            ->assertDontSeeHtml('model-browser__stats-toggle--ready');

        $component->call('loadTotalStats')
            ->assertSeeHtml('model-browser__stats-toggle--ready')
            ->assertDontSeeHtml('model-browser__stats-toggle--unavailable')
            ->assertDontSeeHtml('spinner-border');
    }

    public function test_stats_menu_is_offered_only_on_the_configured_columns()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
        ])->assertSeeHtmlInOrder(['grid-header-cell--stats', 'Name', 'grid-header-cell--stats', 'Email']);

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'statsAttributes' => [],
        ])->assertDontSeeHtml('model-browser__stats-toggle');

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'statsAttributes' => ['name'],
        ])->assertSeeHtml('model-browser__stats-toggle')
            // One toggle, on the one configured column
            ->assertSeeHtmlInOrder(['grid-header-cell--stats', 'Name', 'grid-header-cell', 'Email']);
    }

    public function test_stats_menu_lists_every_statistic_of_a_numeric_column()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        User::factory()->create()->forceFill(['score' => 10])->save();
        User::factory()->create()->forceFill(['score' => 30])->save();
        User::factory()->create()->forceFill(['score' => 0])->save();

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['score' => 'Score'],
            'statsAttributes' => ['score'],
        ])->call('loadTotalStats')
            ->assertSeeHtmlInOrder([
                '">DISTINCT</dt>', '">EMPTY</dt>', '">NON-EMPTY</dt>',
                'model-browser__stats-group-start">SUM</dt>', 'model-browser__stats-wide',
                'model-browser__stats-header">Non-empty</dd>', 'model-browser__stats-header">Non-zero</dd>',
                '">AVG</dt>', '<dd', '13.33</dd>', '<dd', '20</dd>',
                '">MEDIAN</dt>', '">MIN</dt>', '">MAX</dt>', '">COUNT</dt>',
            ])
            ->assertDontSeeHtml('">AVGNZ</dt>')
            ->assertDontSee(__('model-browser::global.stats.no-zeros'))
            ->assertSee(__('model-browser::global.stats.copy'))
            // Both copy buttons copy what is shown, not the raw values
            ->assertSeeHtml('copyPage()')
            ->assertDontSeeHtml("getAttribute('data-raw')");
    }

    public function test_stats_menu_merges_the_columns_of_a_column_without_zeros()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        User::factory()->create()->forceFill(['score' => 10])->save();
        User::factory()->create()->forceFill(['score' => 30])->save();

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['score' => 'Score'],
            'statsAttributes' => ['score'],
        ])->call('loadTotalStats')
            ->assertSeeHtmlInOrder([
                '<dt class="model-browser__stats-group-start model-browser__stats-header model-browser__stats-full">' . __('model-browser::global.stats.no-zeros') . '</dt>',
                '">AVG</dt>', 'model-browser__stats-wide">20</dd>',
            ])
            ->assertDontSee(__('model-browser::global.stats.nonzero'));
    }

    public function test_stats_menu_lists_the_most_frequent_values()
    {
        User::query()->delete();
        foreach (['Anna', 'Bob', 'Anna', ''] as $name) {
            User::factory()->create()->forceFill(['name' => $name])->save();
        }

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->call('loadTotalStats')
            ->assertSeeHtmlInOrder([
                '">EMPTY</dt>', '<dd', '1</dd>', '25.0%</dd>',
                'model-browser__stats-values text-start',
                '<dt title="Anna">Anna</dt>', '2</dd>', '50.0%</dd>',
                '<dt title="Bob">Bob</dt>', '1</dd>', '25.0%</dd>',
            ]);
    }

    public function test_a_column_can_hold_a_related_model()
    {
        $anna = User::factory()->create(['name' => 'Anna', 'email' => 'anna@example.com']);
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
        foreach ([$anna, $anna, $bob] as $user) {
            Post::create(['user_id' => $user->id, 'title' => 'Post']);
        }

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => Post::class,
            'with' => ['user'],
            'viewAttributes' => ['user' => 'Author'],
            'formats' => ['user' => 'formatUserLink'],
            'rawFormats' => ['user' => 'rawUserAddress'],
        ]);

        $component->assertSeeHtml('<a href="/users/' . $anna->id . '">Anna</a>')
            ->call('loadTotalStats')
            ->assertSeeHtmlInOrder([
                'model-browser__stats-values',
                '<dt title="Anna"><a href="/users/' . $anna->id . '">Anna</a></dt>', '2</dd>',
                '<dt title="Bob"><a href="/users/' . $bob->id . '">Bob</a></dt>', '1</dd>',
            ]);

        $csv = base64_decode($component->call('downloadCsv')->effects['download']['content']);
        $this->assertStringContainsString('"Anna <anna@example.com>"', $csv);
    }

    public function test_rows_are_keyed_by_their_model_key_or_else_by_their_position()
    {
        $anna = User::factory()->create(['name' => 'Anna']);
        $bob = User::factory()->create(['name' => 'Bob']);
        foreach ([$anna, $anna, $bob] as $user) {
            Post::create(['user_id' => $user->id, 'title' => 'Post']);
        }

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSeeHtml('wire:key="mb-row-k' . $anna->id . '"')
            ->assertSeeHtml('wire:key="mb-row-k' . $bob->id . '"');

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class . '@perPost',
            'viewAttributes' => ['name' => 'Name'],
            'defaultSortColumn' => 'name',
        ])->assertSeeHtml('wire:key="mb-row-i0"')
            ->assertSeeHtml('wire:key="mb-row-i1"')
            ->assertSeeHtml('wire:key="mb-row-k' . $bob->id . '"')
            ->assertDontSeeHtml('wire:key="mb-row-k' . $anna->id . '"');

        Livewire::test(TableModelBrowser::class, [
            'model' => Post::class . '@perAuthor',
            'viewAttributes' => ['user_id' => 'Author', 'posts' => 'Posts'],
        ])->assertSeeHtml('wire:key="mb-row-i0"')
            ->assertSeeHtml('wire:key="mb-row-i1"');
    }

    public function test_stats_menu_says_why_the_values_are_not_listed()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['email' => 'Email'],
        ])->call('loadTotalStats')
            ->assertSee(__('model-browser::global.stats.unique'))
            ->assertDontSeeHtml('model-browser__stats-values');
    }

    public function test_stats_menu_is_headed_by_the_list_and_the_column()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'title' => 'Users',
        ])->assertSeeHtmlInOrder(['modal-title', 'Users / Name']);

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertDontSee('/ Name')
            ->assertSeeHtmlInOrder(['modal-title', 'Name']);
    }

    public function test_stats_menu_gives_the_dates_the_share_column_too()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['created_at' => 'Created'],
        ])->call('loadTotalStats')
            ->assertSeeHtmlInOrder([
                '">EARLIEST</dt>', 'model-browser__stats-wide',
                '">LATEST</dt>', 'model-browser__stats-wide',
            ]);
    }

    public function test_stats_menu_asks_for_narrower_filters_above_the_limit()
    {
        User::query()->delete();
        User::factory()->count(5)->create();

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name'],
            'statsLimit' => 3,
        ])->call('loadTotalStats')
            ->assertSee(__('model-browser::global.stats.limit-exceeded', ['limit' => 3]))
            ->assertDontSeeHtml('model-browser__stats-list')
            ->assertSeeHtml('model-browser__stats-toggle--unavailable')
            ->assertDontSeeHtml('model-browser__stats-toggle--ready');
    }

    public function test_stats_limit_reads_with_thousands_separators()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name'],
            'statsLimit' => 1500,
        ])->set('statsOverLimit', true)
            ->assertSee('To show stats, reduce results below 1,500 using filters.')
            ->assertDontSeeHtml('model-browser__stats-list');
    }

    public function test_renders_copy_page_button()
    {
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSee(__('model-browser::global.copy-page.label'))
            ->assertSeeHtml('copyPage()')
            // The copied header reads the label alone, not the statistics menu beside it
            ->assertSeeHtml('<span class="grid-header-label">Name</span>')
            ->assertSeeHtml("querySelector('.grid-header-label')");
    }

    /** Six users, sorted by name in three runs: Anna ×2, Bob ×3, Cyril. */
    private function createNameRuns(): void
    {
        User::query()->delete();
        foreach (['Bob', 'Anna', 'Cyril', 'Bob', 'Anna', 'Bob'] as $index => $name) {
            User::factory()->create(['name' => $name, 'email' => "user{$index}@example.com"]);
        }
    }

    /** @return array<string, mixed> */
    private function groupedParams(array $params = []): array
    {
        return [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'defaultSortColumn' => 'name',
            'groupBy' => 'name',
            'statsAttributes' => [],
            ...$params,
        ];
    }

    public function test_column_groups_head_the_columns_they_span()
    {
        $html = $this->markup(Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['id' => 'ID', 'name' => 'Name', 'email' => 'Email', 'created_at' => 'Created'],
            'columnGroups' => ['Who <b>' => ['name', 'email'], 'When' => ['created_at']],
        ]));

        $groups = $this->between($html, 'class="grid-header-groups"', 'class="grid-header"');
        // An empty cell over the ungrouped column, one spanning the group, its stand-in for print, then one over one column
        $this->assertMatchesRegularExpression(
            '#^class="grid-header-groups" role="row">'
            . '<div class="grid-header-group grid-header-group--empty" role="columnheader"></div>'
            . '<div class="grid-header-group" role="columnheader" aria-colspan="2" style="--group-span: 2;"><span class="grid-header-group-label">Who &lt;b&gt;</span></div>'
            . '<div class="grid-header-group grid-header-group--continued" aria-hidden="true"></div>'
            . '<div class="grid-header-group" role="columnheader"><span class="grid-header-group-label">When</span></div>'
            . '</div><div $#',
            $groups,
        );
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('<div class="grid-head" role="rowgroup">', $html);
    }

    public function test_column_groups_head_each_run_of_their_columns()
    {
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'id' => 'ID', 'email' => 'Email', 'created_at' => 'Created'],
            'columnGroups' => ['Person' => ['name', 'email', 'created_at']],
        ]);

        $this->assertSame([
            ['label' => 'Person', 'columns' => ['name']],
            ['label' => null, 'columns' => ['id']],
            ['label' => 'Person', 'columns' => ['email', 'created_at']],
        ], $component->instance()->columnGroupCells());

        $groups = $this->between($this->markup($component), 'class="grid-header-groups"', 'class="grid-header"');
        $this->assertMatchesRegularExpression(
            '#^class="grid-header-groups" role="row">'
            . '<div class="grid-header-group" role="columnheader"><span class="grid-header-group-label">Person</span></div>'
            . '<div class="grid-header-group grid-header-group--empty" role="columnheader"></div>'
            . '<div class="grid-header-group" role="columnheader" aria-colspan="2" style="--group-span: 2;"><span class="grid-header-group-label">Person</span></div>'
            . '<div class="grid-header-group grid-header-group--continued" aria-hidden="true"></div>'
            . '</div><div $#',
            $groups,
        );
    }

    public function test_column_groups_must_name_columns_of_the_table()
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage("columnGroups 'Person' column 'missing' is not a column of the table.");

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'columnGroups' => ['Person' => ['name', 'missing']],
        ]);
    }

    public function test_a_column_is_in_one_column_group_only()
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage("columnGroups column 'email' is in both 'Person' and 'Contact'.");

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'columnGroups' => ['Person' => ['name', 'email'], 'Contact' => ['email']],
        ]);
    }

    public function test_without_column_groups_there_is_no_group_row()
    {
        Livewire::test(TableModelBrowser::class, ['model' => User::class])
            ->assertDontSeeHtml('grid-header-groups')
            ->assertSeeHtml('<div class="grid-header" role="row">');
    }

    public function test_rows_with_the_same_group_value_form_a_banded_group()
    {
        $this->createNameRuns();

        $html = $this->markup(Livewire::test(TableModelBrowser::class, $this->groupedParams()));

        $this->assertSame(3, substr_count($html, 'role="rowgroup"') - 1);
        $this->assertSame(1, substr_count($html, 'grid-group grid-group-light'));
        // The banding follows the groups, not the rows
        $this->assertStringNotContainsString('grid-row-light', $html);
        $this->assertSame(3, substr_count($html, 'grid-row--group-start'));

        // The name is shown in the first row of its group, and only read out in the others
        $this->assertSame(1, substr_count($html, '<span>Anna</span>'));
        $this->assertSame(1, substr_count($html, '<span><span class="visually-hidden">Anna</span></span>'));
        $this->assertSame(1, substr_count($html, '<span>Bob</span>'));
        $this->assertSame(2, substr_count($html, '<span><span class="visually-hidden">Bob</span></span>'));
        $this->assertSame(1, substr_count($html, '<span>Cyril</span>'));
        $this->assertSame(3, substr_count($html, 'grid-cell--repeated'));

        // Groups in order: Anna (2 rows), Bob (3 rows, light), Cyril (1 row)
        $this->assertMatchesRegularExpression(
            '#class="grid-group" role="rowgroup">.*?<span>Anna</span>.*?visually-hidden">Anna<'
            . '.*?class="grid-group grid-group-light" role="rowgroup">.*?<span>Bob</span>'
            . '.*?class="grid-group" role="rowgroup">.*?<span>Cyril</span>#s',
            $html,
        );
    }

    public function test_grouped_rows_keep_their_values_for_copying_and_raw_data()
    {
        $this->createNameRuns();

        $html = $this->markup(Livewire::test(TableModelBrowser::class, $this->groupedParams()));

        $this->assertStringContainsString('<div class="grid-cell text-start" role="cell" data-raw="Anna"><span>Anna</span></div>', $html);
        $this->assertStringContainsString(
            '<div class="grid-cell text-start grid-cell--repeated" role="cell" data-raw="Anna"><span><span class="visually-hidden">Anna</span></span></div>',
            $html,
        );
    }

    public function test_rows_are_grouped_only_while_sorted_by_the_group_column()
    {
        $this->createNameRuns();

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams());
        $this->assertTrue($component->instance()->groupsRows());

        // Sorted by another column, equal names are apart: a flat list, banded by rows
        $component->set('sortColumn', 'email')->set('sortDirection', 'asc');
        $this->assertFalse($component->instance()->groupsRows());
        $html = $this->markup($component);
        $this->assertStringNotContainsString('grid-group', $html);
        $this->assertStringNotContainsString('grid-cell--repeated', $html);
        $this->assertStringContainsString('grid-row grid-row-light', $html);
        $this->assertSame(3, substr_count($html, '<span>Bob</span>'));

        // Sorted by the group column itself, in either direction, they are grouped again
        $component->set('sortColumn', 'name')->set('sortDirection', 'desc');
        $this->assertTrue($component->instance()->groupsRows());
        $this->assertMatchesRegularExpression('#<span>Cyril</span>.*<span>Bob</span>.*<span>Anna</span>#s', $this->markup($component));
        $component
            ->assertSeeHtml('grid-group-light');

        // Sorted by a default column other than the group column, equal names need not be together
        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams([
            'defaultSortColumn' => 'email',
        ]));
        $this->assertFalse($component->instance()->groupsRows());
        $this->assertStringNotContainsString('grid-group', $this->markup($component));
    }

    public function test_rows_are_grouped_by_the_default_sort_when_it_keeps_groups_together()
    {
        // Sorted by email, the names stay together: anna, anna, bob, bob, bob, cyril
        User::query()->delete();
        foreach (['Bob' => 'b2', 'Anna' => 'a1', 'Cyril' => 'c1', 'Bob ' => 'b1', 'Anna ' => 'a2', 'Bob  ' => 'b3'] as $name => $email) {
            User::factory()->create(['name' => trim($name), 'email' => "{$email}@example.com"]);
        }

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams([
            'viewAttributes' => ['id' => 'ID', 'name' => 'Name', 'email' => 'Email'],
            'defaultSortColumn' => 'email',
            'defaultSortGroups' => true,
        ]));
        $this->assertTrue($component->instance()->groupsRows());
        $this->assertSame([[0, 1], [2, 3, 4], [5]], $component->instance()->rowGroups($component->instance()->rows));
        $this->assertSame(3, substr_count($this->markup($component), 'class="grid-group'));

        // Sorted by another column, it is not
        $component->set('sortColumn', 'id')->set('sortDirection', 'asc');
        $this->assertFalse($component->instance()->groupsRows());

        // Sorted by the group column, it is
        $component->set('sortColumn', 'name');
        $this->assertTrue($component->instance()->groupsRows());
    }

    public function test_rows_are_grouped_by_the_default_sort_when_sorting_is_off()
    {
        $this->createNameRuns();

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams([
            'defaultSortColumn' => 'email',
            'defaultSortGroups' => true,
            'enableSort' => false,
        ]));
        $this->assertTrue($component->instance()->groupsRows());

        $without = Livewire::test(TableModelBrowser::class, $this->groupedParams([
            'defaultSortColumn' => 'email',
            'enableSort' => false,
        ]));
        $this->assertFalse($without->instance()->groupsRows());
    }

    public function test_default_sort_groups_needs_a_group_column()
    {
        $this->expectException(ViewException::class);
        Livewire::test(TableModelBrowser::class, $this->groupedParams(['groupBy' => '', 'defaultSortGroups' => true]));
    }

    public function test_an_accessor_named_like_a_formatted_value_is_escaped()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Anna']);

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => AccessorUser::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => [],
        ]);
        $html = $this->markup($component);
        $this->assertStringNotContainsString('<b>Anna</b>', $html);
        $this->assertStringContainsString('Anna', $html);
    }

    public function test_a_column_listed_twice_in_one_group_is_accepted()
    {
        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams([
            'columnGroups' => ['Person' => ['name', 'name', 'email']],
        ]));
        $this->assertSame([['label' => 'Person', 'columns' => ['name', 'email']]], $component->instance()->columnGroupCells());
    }

    /** @return array<string, array{mixed}> */
    public static function malformedColumnGroups(): array
    {
        return [
            'a string instead of a list' => [['Person' => 'name']],
            'a nested list as a column' => [['Person' => [['name']]]],
        ];
    }

    #[DataProvider('malformedColumnGroups')]
    public function test_malformed_column_groups_are_refused(array $columnGroups)
    {
        $this->expectException(ViewException::class);
        Livewire::test(TableModelBrowser::class, $this->groupedParams(['columnGroups' => $columnGroups]));
    }

    public function test_rows_are_not_grouped_without_a_group_column()
    {
        $this->createNameRuns();

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams(['groupBy' => '']));
        $this->assertFalse($component->instance()->groupsRows());
        $html = $this->markup($component);
        $this->assertStringNotContainsString('grid-group', $html);
        $this->assertSame(2, substr_count($html, '<span>Anna</span>'));
    }

    public function test_a_group_value_is_escaped_where_it_is_an_attribute()
    {
        User::query()->delete();
        foreach (['"<i>', '"<i>'] as $index => $name) {
            User::factory()->create(['name' => $name, 'email' => "user{$index}@example.com"]);
        }

        $html = $this->markup(Livewire::test(TableModelBrowser::class, $this->groupedParams()));

        $this->assertSame(1, substr_count($html, 'class="grid-group"'));
        $this->assertSame(2, substr_count($html, 'data-raw="&quot;&lt;i&gt;"'));
        // A value without a formatter is text, shown and read out escaped
        $this->assertSame(1, substr_count($html, '<span>&quot;&lt;i&gt;</span>'));
        $this->assertSame(1, substr_count($html, '<span class="visually-hidden">&quot;&lt;i&gt;</span>'));
        $this->assertStringNotContainsString('"<i>', $html);
    }

    public function test_a_group_split_by_the_page_shows_its_value_again()
    {
        $this->createNameRuns();

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams(['perPage' => 3]));
        // Anna, Anna, Bob
        $html = $this->markup($component);
        $this->assertSame(2, substr_count($html, 'class="grid-group'));
        $this->assertSame(1, substr_count($html, '<span>Bob</span>'));

        // Bob, Bob, Cyril: the rest of Bob's group starts with his name
        $html = $this->markup($component->call('nextPage'));
        $this->assertSame(2, substr_count($html, 'class="grid-group'));
        $this->assertSame(1, substr_count($html, '<span>Bob</span>'));
        $this->assertSame(1, substr_count($html, '<span class="visually-hidden">Bob</span>'));
        $this->assertSame(1, substr_count($html, '<span>Cyril</span>'));
    }

    public function test_rows_are_banded_by_light_dark_step_when_not_grouped()
    {
        $this->createNameRuns();

        $html = $this->markup(Livewire::test(TableModelBrowser::class, $this->groupedParams(['groupBy' => '', 'lightDarkStep' => 2])));
        // Rows 0 and 1 dark, 2 and 3 light, 4 and 5 dark
        $this->assertSame(2, substr_count($html, 'grid-row grid-row-light'));
        $this->assertMatchesRegularExpression('#^(?:.*?class="grid-row"){2}.*?class="grid-row grid-row-light".*?class="grid-row grid-row-light".*?class="grid-row".*?class="grid-row"#s', $html);
    }

    public function test_rows_are_not_grouped_without_a_sort()
    {
        $this->createNameRuns();

        $component = Livewire::test(TableModelBrowser::class, $this->groupedParams(['defaultSortColumn' => '']));
        $this->assertFalse($component->instance()->groupsRows());
        $this->assertStringNotContainsString('grid-group', $this->markup($component));
    }

    public function test_group_column_must_be_a_column_of_the_table()
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage("groupBy 'email' is not a column of the table.");

        Livewire::test(TableModelBrowser::class, $this->groupedParams(['viewAttributes' => ['name' => 'Name'], 'groupBy' => 'email']));
    }

    public function test_row_and_column_classes_cannot_add_attributes()
    {
        $html = $this->markup(Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'rowClass' => 'rowClassWithAQuote',
            'columnClasses' => ['name' => 'lane x" onmouseover="alert(1)'],
            'statsAttributes' => [],
        ]));

        $this->assertStringNotContainsString(' onclick="', $html);
        $this->assertStringNotContainsString(' onmouseover="', $html);
        $this->assertStringContainsString('class="grid-row x"', $html);
        $this->assertStringContainsString('class="grid-header-cell lane"', $html);
    }

    public function test_classes_are_separated_by_any_whitespace()
    {
        $html = $this->markup(Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'columnClasses' => ['name' => "  lane\nlane-key\tsm:wide w-1/2 \r\n today_1 "],
            'statsAttributes' => [],
        ]));

        $this->assertStringContainsString('class="grid-header-cell lane lane-key today_1"', $html);
    }

    public function test_extra_rows_cannot_be_set_by_the_browser()
    {
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        // Even when set on the server, the window stays within perPageMax
        $component->instance()->extraRows = 10000000;
        $this->assertSame(TableModelBrowser::PER_PAGE_MAX, $component->instance()->windowSize());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set('extraRows', 10000000);
    }

    public function test_row_class_adds_the_classes_a_function_gives_a_row()
    {
        $this->createNameRuns();

        $html = $this->markup(Livewire::test(TableModelBrowser::class, $this->groupedParams(['rowClass' => 'rowClassOfUser'])));
        $this->assertSame(3, substr_count($html, 'grid-row--group-start row-b') + substr_count($html, 'grid-row row-b'));

        $bob = User::where('name', 'Bob')->first();
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'rowClass' => User::class . '::rowClass',
        ])->assertSeeHtml('class="grid-row user-row user-' . $bob->id . '"');
    }

    public function test_row_class_must_be_callable()
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage("rowClass 'noSuchFunction' is not callable.");

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'rowClass' => 'noSuchFunction',
        ]);
    }

    public function test_a_row_loads_its_detail_without_rendering_the_table()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        User::query()->delete();
        $bob = User::factory()->create(['name' => 'Bob']);
        $key = "mb-row-k{$bob->id}";

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'rowDetail' => 'row-detail',
            'statsAttributes' => [],
        ]);
        $detailId = $component->instance()->rowDetailId($key);
        $component->assertSeeHtml('aria-expanded="false"')
            ->assertSeeHtml('aria-controls="' . $detailId . '"')
            ->assertSeeHtml('id="' . $detailId . '"')
            ->assertSeeHtml('data-row-key="' . $key . '"')
            ->assertSeeHtml('aria-describedby="' . $component->instance()->rowLabelId($key) . '"')
            ->assertSeeHtml('wire:key="mb-detail-' . $key . '"')
            ->assertDontSeeHtml("rowDetailHtml('")
            ->assertDontSeeHtml('test-detail');

        $component->call('rowDetailHtml', $key)
            ->assertReturned(fn (string $html) => str_contains($html, 'Detail of Bob in ' . TableModelBrowser::class));
        $this->assertNull(data_get($component->effects, 'html'));
    }

    public function test_a_click_on_the_row_opens_its_detail_unless_left_to_the_toggle()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        User::factory()->create();
        $params = ['model' => User::class, 'viewAttributes' => ['name' => 'Name'], 'rowDetail' => 'row-detail', 'statsAttributes' => []];

        Livewire::test(TableModelBrowser::class, $params)
            ->assertSeeHtml('x-on:click="toggle($event)"')
            ->assertDontSeeHtml('grid-row--toggle-only');
        Livewire::test(TableModelBrowser::class, [...$params, 'rowDetailOnClick' => false])
            ->assertDontSeeHtml('x-on:click="toggle($event)"')
            ->assertSeeHtml('x-on:click.stop="toggle()"')
            ->assertSeeHtml('grid-row--toggle-only');
    }

    public function test_a_detail_whose_page_ran_out_of_time_is_told_from_a_row_that_left_it()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        User::query()->delete();
        $bob = User::factory()->create(['name' => 'Bob']);

        // A search checks the deadline on every row it matches against
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => ['name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name']],
            'filterSessionKey' => 'test-mb-detail-timeout',
            'rowDetail' => 'row-detail',
            'statsAttributes' => [],
        ])->set('searchQuery', 'name:bob')->call('applySearch')->assertSee('Bob');

        config(['model-browser.query_timeout' => 1e-9]);
        $component->call('rowDetailHtml', "mb-row-k{$bob->id}")->assertReturned(false);

        config(['model-browser.query_timeout' => 0]);
        $component->call('rowDetailHtml', "mb-row-k{$bob->id}")->assertReturned(fn (mixed $html) => is_string($html));
        $component->call('rowDetailHtml', 'mb-row-k0')->assertReturned(null);
    }

    public function test_rows_do_not_open_without_a_detail_view()
    {
        User::query()->delete();
        $bob = User::factory()->create(['name' => 'Bob']);

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => [],
        ])->assertDontSeeHtml('aria-expanded')
            ->call('rowDetailHtml', "mb-row-k{$bob->id}")
            ->assertReturned(null);
    }

    public function test_the_detail_view_cannot_be_set_by_the_browser()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(TableModelBrowser::class, ['model' => User::class, 'rowDetail' => 'row-detail'])
            ->set('rowDetail', 'welcome');
    }

    public function test_a_missing_detail_view_fails_when_the_table_renders()
    {
        User::query()->delete();
        $this->expectExceptionMessage("rowDetail view 'no-such-view' does not exist.");

        Livewire::test(TableModelBrowser::class, ['model' => User::class, 'rowDetail' => 'no-such-view', 'statsAttributes' => []]);
    }

    public function test_only_rows_on_the_page_load_a_detail()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        User::query()->delete();
        User::factory()->count(4)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'rowDetail' => 'row-detail',
            'statsAttributes' => [],
            'perPage' => 3,
        ]);
        $firstPage = collect($component->instance()->rows->items())->pluck('id');

        $component->call('rowDetailHtml', "mb-row-k{$firstPage[0]}")->assertReturned(fn (string $html) => $html !== '');
        $component->call('nextPage')
            ->call('rowDetailHtml', "mb-row-k{$firstPage[0]}")->assertReturned(null)
            ->call('rowDetailHtml', 'x" onclick="alert(1)')->assertReturned(null);
    }

    public function test_rows_keyed_by_their_position_do_not_open()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        $anna = User::factory()->create(['name' => 'Anna']);
        Post::create(['user_id' => $anna->id, 'title' => 'Post']);
        Post::create(['user_id' => $anna->id, 'title' => 'Post']);

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class . '@perPost',
            'viewAttributes' => ['name' => 'Name'],
            'defaultSortColumn' => 'name',
            'rowDetail' => 'row-detail',
            'statsAttributes' => [],
        ])->assertSeeHtml('wire:key="mb-row-i0"')
            ->assertDontSeeHtml('data-row-key="mb-row-i0"')
            ->call('rowDetailHtml', 'mb-row-i0')
            ->assertReturned(null);
    }

    public function test_a_row_version_follows_its_data()
    {
        $bob = User::factory()->create(['name' => 'Bob'])->fresh();
        $browser = Livewire::test(TableModelBrowser::class, ['model' => User::class, 'statsAttributes' => []])->instance();
        $before = $browser->rowVersion($bob);

        $this->assertSame($before, $browser->rowVersion($bob->fresh()));
        $this->assertSame($before, $browser->rowVersion($bob->fresh()->forceFill(['password' => 'changed'])));
        $bob->update(['name' => 'Robert']);
        $this->assertNotSame($before, $browser->rowVersion($bob->fresh()));
    }

    public function test_a_subclass_with_its_own_mount_opens_rows()
    {
        View::addLocation(__DIR__ . '/../src/resources/views');
        User::query()->delete();
        $bob = User::factory()->create(['name' => 'Bob']);

        Livewire::test(UsersWithDetail::class, ['model' => User::class, 'rowDetail' => 'row-detail'])
            ->call('rowDetailHtml', "mb-row-k{$bob->id}")
            ->assertReturned(fn (?string $html) => str_contains((string) $html, 'Detail of Bob'));
    }

    public function test_column_classes_mark_every_cell_of_a_column()
    {
        User::query()->delete();
        User::factory()->count(2)->create();

        $html = $this->markup(Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'columnClasses' => ['email' => 'lane lane-key'],
            'statsAttributes' => [],
        ]));

        $this->assertSame(1, substr_count($html, 'class="grid-header-cell lane lane-key"'));
        $this->assertSame(2, preg_match_all('#class="grid-cell text-start lane lane-key"#', $html));
        $this->assertSame(3, substr_count($html, 'lane lane-key" role='));
    }

    public function test_the_table_has_roles_and_a_keyboard_sort_switch()
    {
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'defaultSortColumn' => 'name',
            'defaultSortDirection' => 'desc',
            'title' => 'Users',
        ]);

        $html = $this->markup($component);
        $this->assertStringContainsString('role="table"', $html);
        $this->assertStringContainsString('aria-label="Users"', $html);
        $this->assertSame(2, substr_count($html, 'role="columnheader"'));
        $this->assertSame(10, substr_count($html, 'role="row"') - 1);
        $this->assertSame(20, substr_count($html, 'role="cell"'));
        $this->assertSame(2, substr_count($html, '<button type="button" class="grid-sort"'));
        $this->assertSame(1, substr_count($html, 'aria-sort="descending"'));
        $component->assertSeeHtmlInOrder(['aria-sort="descending"', 'fa-down-long', '<span class="grid-header-label">Name</span>', '</button>']);

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'enableSort' => false,
        ])->assertDontSeeHtml('grid-sort')
            ->assertDontSeeHtml('aria-sort')
            ->assertSeeHtml('<span class="grid-header-label">Name</span>');
    }

    public function test_the_controls_around_the_table_are_not_printed()
    {
        Livewire::test(TableModelBrowser::class, ['model' => User::class])
            ->assertSeeHtmlInOrder(['model-browser__no-print', 'fullscreen btn', 'grid-table', 'model-browser__no-print', 'copyPage()']);
    }

    public function test_per_page_max_bounds_the_page_and_load_more()
    {
        User::query()->delete();
        User::factory()->count(5)->create();

        // An application may raise it, e.g. to print a whole month on one page
        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'perPageMax' => 400,
            'perPage' => 300,
        ])->assertSet('perPageMax', 400)
            ->assertSet('perPage', 300);

        $component->set('perPage', 1000)->assertSet('perPage', 400);
        $component->set('perPage', 200);
        for ($i = 0; $i < 20; $i++) {
            $component->call('loadMore');
        }
        $this->assertSame(400, $component->instance()->windowSize());

        // Lower, it caps a page passed in
        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'perPageMax' => 10,
            'perPage' => 50,
        ])->assertSet('perPage', 10);

        // Locked: the browser cannot raise it
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set('perPageMax', 5000);
    }

    public function test_load_more_stops_at_per_page_max()
    {
        User::query()->delete();
        User::factory()->count(30)->create();

        $component = Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'perPageMax' => 25,
            'statsAttributes' => [],
        ]);

        // A step would pass the cap: only the rows up to it are added
        $component->call('loadMore')->assertSet('extraRows', 5);
        $this->assertSame(25, $component->instance()->windowSize());
        $this->assertSame(25, substr_count($this->markup($component), 'role="cell"'));

        // At the cap, nothing more is added, and the button is gone
        $component->call('loadMore')->assertSet('extraRows', 5);
        $this->assertSame(25, substr_count($this->markup($component), 'role="cell"'));
        $this->assertStringNotContainsString('model-browser__load-more', $this->markup($component));

        // A page already at the cap gets no extra rows
        $component->call('setPerPage', 25)->call('loadMore')->assertSet('extraRows', 0);
        $this->assertSame(25, $component->instance()->windowSize());
    }

    public function test_per_page_max_is_at_least_the_minimum_page()
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('perPageMax must be at least ' . TableModelBrowser::PER_PAGE_MIN . '.');

        Livewire::test(TableModelBrowser::class, [
            'model' => User::class,
            'perPageMax' => TableModelBrowser::PER_PAGE_MIN - 1,
        ]);
    }

    /** The HTML without Livewire's block markers, its whitespace collapsed. */
    private function markup(Testable $component): string
    {
        $html = preg_replace('/<!--\[if (?:BLOCK|ENDBLOCK)\]><!\[endif\]-->/', '', $component->html());

        return preg_replace(['/\s+/', '/\s+>/', '/>\s+</'], [' ', '>', '><'], $html);
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);
        $this->assertNotFalse($start, "'{$from}' not found");
        $end = strpos($html, $to, $start);
        $this->assertNotFalse($end, "'{$to}' not found");

        return substr($html, $start, $end - $start);
    }
}

class UsersWithDetail extends TableModelBrowser
{
    public function mount(string $model, array $viewAttributes = ['name' => 'Name'], mixed ...$rest): void
    {
        parent::mount($model, $viewAttributes, statsAttributes: []);
    }
}
