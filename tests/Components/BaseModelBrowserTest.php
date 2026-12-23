<?php

namespace Tests\Components;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\View\ViewException;
use InternetGuru\LaravelCommon\Support\ShareMenu;
use Internetguru\ModelBrowser\Components\BaseModelBrowser;
use Internetguru\ModelBrowser\Traits\HasModelBrowserFilters;
use Livewire\Drawer\Utils;
use Livewire\Livewire;
use Tests\TestCase;

class BaseModelBrowserTest extends TestCase
{
    public function test_can_mount_with_default_values()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
        ])->assertSet('model', User::class)
            ->assertSet('modelMethod', '')
            ->assertSet('perPage', BaseModelBrowser::PER_PAGE_DEFAULT);

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class . '@summary',
        ])->assertSet('model', User::class)
            ->assertSet('modelMethod', 'summary')
            ->assertSet('perPage', BaseModelBrowser::PER_PAGE_DEFAULT);
    }

    public function test_updates_pagination_correctly()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
        ]);

        // Assert default 'perPage' value
        $component->assertSet('perPage', BaseModelBrowser::PER_PAGE_DEFAULT);

        // Set 'perPage' property and assert
        $component->set('perPage', 30);
        $component->assertSet('perPage', 30);

        // Set 'perPage' to a value outside the allowed range and assert it is corrected
        $component->set('perPage', 200);
        $component->assertSet('perPage', BaseModelBrowser::PER_PAGE_MAX);

        $component->set('perPage', 1);
        $component->assertSet('perPage', BaseModelBrowser::PER_PAGE_MIN);
    }

    public function test_renders_correct_view()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
        ])->assertViewIs('model-browser::livewire.base');
    }

    public function test_download_csv()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ])->call('downloadCsv')
            ->assertFileDownloaded();
    }

    public function test_download_csv_is_named_after_the_list_and_the_time()
    {
        Carbon::setTestNow('2026-09-27 12:30:00');
        config(['app.timezone' => 'UTC']);
        session(['display_timezone' => 'Europe/Prague']);

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'defaultSortColumn' => 'name',
        ])->call('downloadCsv')
            ->assertFileDownloaded('users-2026-09-27-1430.csv');

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'exportName' => 'Team Members',
        ])->call('downloadCsv')
            ->assertFileDownloaded('team-members-2026-09-27-1430.csv');
    }

    public function test_download_csv_rejected_over_export_limit()
    {
        config(['model-browser.export_limit' => 1]);

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ])->call('downloadCsv')
            ->assertStatus(413);
    }

    public function test_export_limit_is_formatted_in_the_truncation_prompt()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
            ],
            'exportLimit' => 1500,
        ])->assertSeeHtml('Only the first 1,500 of __TOTAL__ rows')
            ->assertSeeHtml('Download 1,500');
    }

    public function test_export_limit_instance_param_overrides_config()
    {
        config(['model-browser.export_limit' => 1]);

        // Instance param above the seeded row count → allowed
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
            'exportLimit' => 100,
        ])->assertSet('exportLimit', 100)
            ->call('downloadCsv')
            ->assertFileDownloaded();

        // Instance param below the seeded row count → rejected
        config(['model-browser.export_limit' => 1500]);
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
            'exportLimit' => 5,
        ])->call('downloadCsv')
            ->assertStatus(413);
    }

    public function test_truncated_download_csv_of_an_eager_loading_list_stops_at_the_export_limit()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class . '@withPosts',
            'viewAttributes' => ['email' => 'Email'],
            'exportLimit' => 3,
        ]);

        $content = $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode($component->snapshot),
                'truncate' => '1',
            ])->streamedContent();

        $this->assertCount(1 + 3, array_filter(explode("\n", $content)));
    }

    public function test_download_csv_allowed_with_export_limit_disabled()
    {
        config(['model-browser.export_limit' => 0]);

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ])->call('downloadCsv')
            ->assertFileDownloaded();
    }

    public function test_download_csv_stream_endpoint()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ]);

        $response = $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode($component->snapshot),
                'token' => 'testtoken123',
            ]);

        $response->assertOk();
        $response->assertDownload();
        $response->assertCookie('mb_csv_download', 'testtoken123', encrypted: false);

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFName,Email", $content);
        foreach (User::all() as $user) {
            $this->assertStringContainsString($user->email, $content);
        }
    }

    public function test_export_attributes_are_exported_but_not_displayed()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
            ],
            'exportAttributes' => [
                'email' => 'Email',
            ],
        ]);

        $component->assertSee('Name');
        $component->assertDontSee('Email');
        foreach (User::all() as $user) {
            $component->assertDontSee($user->email);
        }

        $response = $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode($component->snapshot),
            ]);

        $content = $response->streamedContent();
        $this->assertStringContainsString('Name,Email', $content);
        foreach (User::all() as $user) {
            $this->assertStringContainsString($user->email, $content);
        }
    }

    public function test_export_attribute_repositions_a_visible_column()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'created_at' => 'Created At',
            ],
            'exportAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ]);

        $response = $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode($component->snapshot),
            ]);

        $this->assertStringStartsWith("\xEF\xBB\xBF\"Created At\",Name,Email", $response->streamedContent());
    }

    public function test_raw_values_are_made_plain()
    {
        $browser = $this->rawValueBrowser();
        $user = User::first();
        $user->setRelation('posts', collect([['title' => 'Á/b']]));
        $user->forceFill([
            'active' => false,
            'tags' => ['a', 'b'],
            'status' => RawValueStatus::Open,
            'kind' => RawValueKind::Plain,
            'opaque' => new \stdClass,
        ]);

        config(['app.debug' => false]);
        Log::spy();

        $this->assertSame(0, $browser->itemValueRaw($user, 'active'));
        $this->assertSame('["a","b"]', $browser->itemValueRaw($user, 'tags'));
        $this->assertSame('[{"title":"Á/b"}]', $browser->itemValueRaw($user, 'posts'));
        $this->assertSame('open', $browser->itemValueRaw($user, 'status'));
        $this->assertSame('Plain', $browser->itemValueRaw($user, 'kind'));
        $this->assertNull($browser->itemValueRaw($user, 'opaque'));
        $this->assertNull($browser->itemValueRaw($user, 'opaque'));

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_raw_value_that_cannot_be_made_plain_fails_in_debug_mode()
    {
        $user = User::first()->forceFill(['opaque' => new \stdClass]);
        config(['app.debug' => true]);

        $this->expectException(\RuntimeException::class);
        $this->rawValueBrowser()->itemValueRaw($user, 'opaque');
    }

    public function test_failing_raw_format_falls_back_to_the_value_outside_debug_mode()
    {
        $browser = $this->rawValueBrowser();
        $browser->rawFormats = ['name' => fn () => throw new \LogicException('broken')];
        $user = User::first();

        config(['app.debug' => false]);
        Log::spy();

        (fn ($item) => $this->applyRawFormats($item))->call($browser, $user);

        $this->assertSame($user->name, $browser->itemValueRaw($user, 'name'));
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_failing_raw_format_throws_in_debug_mode()
    {
        $browser = $this->rawValueBrowser();
        $browser->rawFormats = ['name' => fn () => throw new \LogicException('broken')];
        config(['app.debug' => true]);

        $this->expectException(\LogicException::class);
        (fn ($item) => $this->applyRawFormats($item))->call($browser, User::first());
    }

    public function test_csv_export_escapes_formulas_but_not_numbers()
    {
        User::first()->update(['name' => '=HYPERLINK("http://x")']);
        User::skip(1)->first()->update(['name' => '-12.5']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $content = $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), ['snapshot' => json_encode($component->snapshot)])
            ->streamedContent();

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://x\"\")\"\n", $content);
        $this->assertStringContainsString("\n-12.5\n", $content);
    }

    private function rawValueBrowser(): BaseModelBrowser
    {
        return Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->instance();
    }

    public function test_download_csv_stream_endpoint_rejects_tampered_snapshot()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
            ],
        ]);

        $snapshot = $component->snapshot;
        $snapshot['data']['model'] = 'App\\Models\\SomethingElse';

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode($snapshot),
            ])
            ->assertForbidden();
    }

    public function test_download_csv_stream_endpoint_rejects_invalid_payload()
    {
        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => 'not-json',
            ])
            ->assertBadRequest();
    }

    public function test_download_csv_stream_endpoint_runs_the_hooks_of_the_component()
    {
        $allowed = true;
        Gate::define('export-users', function (?User $user) use (&$allowed) {
            return $allowed;
        });
        Livewire::component('guarded-browser', GuardedBrowser::class);
        $snapshot = Livewire::test(GuardedBrowser::class, ['model' => User::class, 'viewAttributes' => ['name' => 'Name']])->snapshot;
        $download = fn () => $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), ['snapshot' => json_encode($snapshot)]);

        $download()->assertOk()->assertDownload();

        $allowed = false;
        $download()->assertForbidden();
    }

    public function test_download_csv_stream_endpoint_runs_the_middleware_of_the_page()
    {
        Gate::define('see-users', fn (User $user) => $user->name === 'Manager');
        Route::get('users/{user}/list', fn () => Blade::render(
            '<livewire:base-model-browser :model="$model" :view-attributes="[\'name\' => \'Name\']" />',
            ['model' => User::class],
        ))->middleware(['web', 'auth', 'can:see-users']);
        $manager = User::factory()->create(['name' => 'Manager']);

        $html = $this->actingAs($manager)->get("users/{$manager->id}/list")->assertOk()->getContent();
        $snapshot = json_encode(Utils::extractAttributeDataFromHtml($html, 'wire:snapshot'));
        $download = fn () => $this->withoutMiddleware(ValidateCsrfToken::class)
            ->postJson(route('model-browser.download-csv'), ['snapshot' => $snapshot]);

        $download()->assertOk()->assertDownload();

        $this->actingAs(User::factory()->create(['name' => 'Customer']));
        $download()->assertForbidden();

        auth()->logout();
        $download()->assertUnauthorized();
    }

    public function test_download_csv_stream_endpoint_rejects_a_lazy_placeholder()
    {
        $html = Blade::render('<livewire:base-model-browser :model="$model" lazy />', ['model' => User::class]);

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post(route('model-browser.download-csv'), [
                'snapshot' => json_encode(Utils::extractAttributeDataFromHtml($html, 'wire:snapshot')),
            ])
            ->assertForbidden();
    }

    public function test_model_view()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
                'created_at' => 'Created At',
                'updated_at' => 'Updated At',
            ],
        ]);

        $component->assertSee('Name');
        $component->assertSee('Email');
        $component->assertSee('Created At');
        $component->assertSee('Updated At');

        // see user data
        $users = User::all();
        foreach ($users as $user) {
            $component->assertSee($user->name);
            $component->assertSee($user->email);
            $component->assertSee($user->created_at);
            $component->assertSee($user->updated_at);
        }
    }

    public function test_model_view_with_formats()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
                'email' => 'Email',
                'created_at' => 'Created At',
                'updated_at' => 'Updated At',
            ],
            'formats' => [
                'created_at' => 'formatDateTime',
            ],
        ]);

        // see formatted date
        $users = User::all();
        foreach ($users as $user) {
            $component->assertSee($user->created_at->format('Y-m-d H:i:s'));
        }
    }

    public function test_sorting_single_column()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
            ],
        ]);

        // Set sort column
        $component->set('sortColumn', 'name');
        $component->assertSet('sortColumn', 'name');
        $component->assertSet('sortDirection', 'asc');

        // Change direction
        $component->set('sortDirection', 'desc');
        $component->assertSet('sortDirection', 'desc');

        // Invalid sort column should be cleared
        $component->set('sortColumn', 'invalid_column');
        $component->assertSet('sortColumn', '');
    }

    public function test_default_sort_settings()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => [
                'name' => 'Name',
            ],
            'defaultSortColumn' => 'name',
            'defaultSortDirection' => 'desc',
        ]);

        $component->assertSet('defaultSortColumn', 'name');
        $component->assertSet('defaultSortDirection', 'desc');
    }

    public function test_mounts_with_filters_and_renders_search_bar()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ])->assertSet('filterSessionKey', 'test-mb-filters')
            ->assertViewIs('model-browser::livewire.base');
    }

    public function test_mounting_with_filters_requires_session_key()
    {
        $this->expectException(\Exception::class);

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
        ]);
    }

    public function test_filter_names_must_be_kebab_case()
    {
        foreach (['createdBy', 'created_by', 'created-', '-created', 'created--by', 'created2'] as $name) {
            try {
                Livewire::test(BaseModelBrowser::class, [
                    'model' => User::class,
                    'filters' => [
                        $name => ['type' => 'string', 'label' => 'Name'],
                    ],
                    'filterSessionKey' => 'test-mb-filter-name',
                ]);
                $this->fail("Filter name '{$name}' was accepted.");
            } catch (ViewException $e) {
                $this->assertInstanceOf(\InvalidArgumentException::class, $e->getPrevious());
                $this->assertStringContainsString("'{$name}'", $e->getMessage());
            }
        }
    }

    public function test_checkbox_filter_round_trips_through_the_search_query()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'pending' => ['type' => 'checkbox', 'label' => 'Pending'],
            ],
            'filterSessionKey' => 'test-mb-checkbox',
        ]);

        // A checked box arrives from Livewire as a boolean and is stored as "1"
        $component->set('filterValues.pending', true)->call('applyFilters');
        $component->assertSet('filterValues.pending', '1')
            ->assertSet('searchQuery', 'pending:1');
        $this->assertSame('1', session('test-mb-checkbox')['pending']);

        $component->set('filterValues.pending', false)->call('applyFilters');
        $component->assertSet('filterValues.pending', '')
            ->assertSet('searchQuery', '');
    }

    public function test_checkbox_filter_with_a_column_matches_the_flagged_rows()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_flagged')->default(0);
        });

        User::query()->delete();
        User::factory()->create(['name' => 'Flagged Person'])->forceFill(['is_flagged' => 1])->save();
        User::factory()->create(['name' => 'Plain Person']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'flagged' => ['type' => 'checkbox', 'label' => 'Flagged', 'column' => 'is_flagged'],
            ],
            'filterSessionKey' => 'test-mb-checkbox-column',
        ]);

        $component->call('loadTotalCount')->assertSet('totalCount', 2);

        $component->set('filterValues.flagged', true)->call('applyFilters');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Flagged Person')->assertDontSee('Plain Person');
    }

    public function test_search_query_filters_results_by_column()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Zenon Unique', 'email' => 'zenon@example.com']);
        User::factory()->count(5)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('searchQuery', 'Zenon')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Zenon Unique');
    }

    public function test_a_static_method_preprocesses_the_filter_value()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Zenon Unique', 'email' => 'zenon@example.com']);
        User::factory()->count(5)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name', 'preprocessor' => 'Illuminate\Support\Str::reverse'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('searchQuery', 'name:nonez')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
    }

    public function test_empty_search_term_finds_the_rows_the_filter_has_no_value_on()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Named Person', 'email' => 'named@example.com']);
        User::factory()->create(['name' => '', 'email' => 'blank@example.com']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-empty-filters',
        ]);

        foreach (['name:', 'name:""'] as $search) {
            $component->set('searchQuery', $search)->call('applySearch');

            $component->call('loadTotalCount')->assertSet('totalCount', 1);
            $component->assertSee('blank@example.com')
                ->assertDontSee('named@example.com');
        }
    }

    public function test_an_empty_search_term_survives_a_round_trip_through_the_filter_panel()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-empty-roundtrip',
        ]);

        $component->set('searchQuery', 'name:""')->call('applySearch')
            ->assertSet('filterValues.name', BaseModelBrowser::FILTER_EMPTY);

        // Re-applying from the filter panel keeps the term, written the short way
        $component->call('applyFilters')->assertSet('searchQuery', 'name:');
    }

    public function test_empty_search_term_over_a_relation_finds_the_rows_without_a_value_on_it()
    {
        User::query()->delete();
        $titled = User::factory()->create(['name' => 'Has A Titled Post']);
        $untitled = User::factory()->create(['name' => 'Has An Untitled Post']);
        User::factory()->create(['name' => 'Has No Post']);
        $titled->posts()->create(['title' => 'Something']);
        $untitled->posts()->create(['title' => null]);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'post' => ['type' => 'string', 'label' => 'Post', 'column' => 'title', 'relation' => 'posts'],
            ],
            'filterSessionKey' => 'test-mb-empty-relation',
        ]);

        $component->set('searchQuery', 'post:')->call('applySearch');

        // A missing relation and a relation carrying no value both count as empty
        $component->call('loadTotalCount')->assertSet('totalCount', 2);
        $component->assertSee('Has No Post')
            ->assertSee('Has An Untitled Post')
            ->assertDontSee('Has A Titled Post');
    }

    public function test_a_bare_key_means_no_value_only_for_a_filter()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-bare-key',
        ]);

        $component->set('searchQuery', 'name: Alice')->call('applySearch')
            ->assertSet('filterValues.name', BaseModelBrowser::FILTER_EMPTY)
            ->call('applyFilters')
            ->assertSet('searchQuery', 'name: Alice');

        // A key that is no filter, and a value still being typed, stay free text
        foreach (['note:', 'name:"Ali'] as $search) {
            $component->set('searchQuery', $search)->call('applySearch')
                ->assertSet('filterValues.name', '')
                ->assertSet('searchQuery', $search);
        }
    }

    public function test_no_value_typed_in_the_panel_is_valid_for_a_number_filter()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('credit')->nullable();
        });

        User::query()->delete();
        User::factory()->create(['name' => 'Has Credit'])->forceFill(['credit' => 500])->save();
        User::factory()->create(['name' => 'Has No Credit']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'credit' => ['type' => 'number', 'label' => 'Credit', 'column' => 'credit'],
            ],
            'filterSessionKey' => 'test-mb-number-empty',
        ]);

        $component->set('filterValues.credit', BaseModelBrowser::FILTER_EMPTY)->call('applyFilters')
            ->assertHasNoErrors()
            ->assertSet('searchQuery', 'credit:');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Has No Credit')->assertDontSee('Has Credit');
    }

    public function test_or_column_group_matches_any_of_its_columns()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Zenon Unique', 'email' => 'someone@example.com']);
        User::factory()->create(['name' => 'Someone Else', 'email' => 'zenon@example.com']);
        User::factory()->count(5)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'filters' => [
                'user' => [
                    'type' => 'string',
                    'label' => 'User',
                    'columns' => ['name', ['column' => 'email', 'ascii_fast' => true]],
                ],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        // Matches the name of one user and the e-mail of another
        $component->set('searchQuery', 'user:zenon')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 2);

        // Non-matching value must not fall back to matching anything
        $component->set('searchQuery', 'user:nonexistentxyz')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 0);
    }

    public function test_or_column_group_is_anded_with_other_terms()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Zenon Unique', 'email' => 'zenon@example.com']);
        User::factory()->create(['name' => 'Zenon Other', 'email' => 'other@example.com']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
            'filters' => [
                'user' => [
                    'type' => 'string',
                    'label' => 'User',
                    'columns' => ['name', 'email'],
                ],
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('searchQuery', 'user:zenon name:"Zenon Other"')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Zenon Other');
    }

    public function test_number_filter_takes_a_range_an_open_range_or_a_single_value()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('credit')->default(0);
        });

        User::query()->delete();
        foreach ([500, 1000, 1500, 2500] as $credit) {
            User::factory()->create(['name' => "Credit {$credit}"])->forceFill(['credit' => $credit])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'credit' => ['type' => 'number', 'label' => 'Credit', 'column' => 'credit'],
            ],
            'filterSessionKey' => 'test-mb-number-range',
        ]);

        foreach (['credit:1000..2000' => 2, 'credit:..1000' => 2, 'credit:1000..' => 3, 'credit:1000' => 1] as $search => $count) {
            $component->set('searchQuery', $search)->call('applySearch');
            $component->call('loadTotalCount')->assertSet('totalCount', $count);
        }

        // The filter panel edits the two bounds of the one value
        $component->assertSeeHtml('name="filter-credit-from"')
            ->assertSeeHtml('name="filter-credit-to"')
            ->assertSee('Credit min')
            ->assertSee('Credit max');

        // The script joining them stays inside its attribute instead of spilling onto the page
        $this->assertMatchesRegularExpression(
            '/class="mb-filters__range"\s+x-data="[^"]*fullDate\(bound, isUpper\)[^"]*"\s+wire:ignore/',
            $component->html()
        );
    }

    public function test_manual_filter_reads_the_bounds_of_a_range()
    {
        session(['test-mb-manual-range' => ['credit' => '1000..', 'created' => '2026-03-01']]);
        $model = new class
        {
            use HasModelBrowserFilters;

            protected string $modelBrowserFilterSessionKey = 'test-mb-manual-range';
        };

        $this->assertSame(['from' => '1000', 'to' => null], $model->getModelBrowserFilterRange('credit'));
        $this->assertSame(['from' => '2026-03-01', 'to' => '2026-03-01'], $model->getModelBrowserFilterRange('created'));
        $this->assertSame(['from' => null, 'to' => null], $model->getModelBrowserFilterRange('missing'));
    }

    public function test_range_filter_rejects_a_range_without_a_valid_bound()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'credit' => ['type' => 'number', 'label' => 'Credit', 'column' => 'credit'],
                'created' => ['type' => 'date', 'label' => 'Created', 'column' => 'created_at'],
            ],
            'filterSessionKey' => 'test-mb-invalid-range',
        ]);

        foreach (['credit' => ['1000..abc', '..'], 'created' => ['2026-03-01..x!', '..']] as $filter => $values) {
            foreach ($values as $value) {
                $component->set("filterValues.{$filter}", $value)->call('applyFilters')
                    ->assertHasErrors("filter-{$filter}");
            }
            $component->set("filterValues.{$filter}", '');
        }
    }

    public function test_date_filter_bound_spans_the_year_month_or_day_it_names()
    {
        Carbon::setTestNow('2026-10-15 13:00:00');
        User::query()->delete();
        foreach (['2025-12-31 23:59:59', '2026-01-01 00:00:00', '2026-09-30 12:00:00', '2026-10-01 00:00:00', '2026-10-12 08:00:00', '2026-10-31 23:30:00', '2026-11-01 00:00:00'] as $createdAt) {
            User::factory()->create(['name' => "Created {$createdAt}", 'created_at' => $createdAt]);
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'created' => ['type' => 'date', 'label' => 'Created', 'column' => 'created_at'],
            ],
            'filterSessionKey' => 'test-mb-date-period',
        ]);

        $expectedCounts = [
            'created:2026' => 6,
            'created:2026..2026' => 6,
            'created:..2025' => 1,
            'created:2026-10' => 3,
            'created:2026-10..2026-10' => 3,
            'created:10.2026' => 3,
            'created:october' => 3,
            'created:Oct' => 3,
            'created:"october 2026"' => 3,
            'created:"2026 oct"' => 3,
            'created:"october 2025"' => 0,
            'created:"dec 2025..jan 2026"' => 2,
            'created:"sep..oct"' => 4,
            'created:2026-09..2026-10' => 4,
            'created:2026-10-01' => 1,
            'created:2026-10-12..' => 3,
            'created:"3 days ago"' => 1,
            'created:"last month..yesterday"' => 3,
            'created:"2026-10-12 08:00:00"' => 1,
        ];
        foreach ($expectedCounts as $search => $count) {
            $component->set('searchQuery', $search)->call('applySearch');
            $component->call('loadTotalCount')->assertSet('totalCount', $count);
        }
    }

    public function test_date_filter_rejects_a_bound_that_is_not_a_date()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'created' => ['type' => 'date', 'label' => 'Created', 'column' => 'created_at'],
            ],
            'filterSessionKey' => 'test-mb-date-invalid',
        ]);

        foreach (['2026-13', '13.2026', 'soon', '2026-10..later', 'octobe'] as $value) {
            $component->set('filterValues.created', $value)->call('applyFilters')
                ->assertHasErrors('filter-created');
        }
    }

    public function test_date_range_over_a_relation_needs_both_bounds_on_the_same_row()
    {
        User::query()->delete();
        $straddling = User::factory()->create(['name' => 'Posted Around The Range']);
        $inside = User::factory()->create(['name' => 'Posted On The Closing Day']);
        $straddling->posts()->create(['published_at' => '2026-01-10']);
        $straddling->posts()->create(['published_at' => '2026-06-10']);
        $inside->posts()->create(['published_at' => '2026-03-31 14:30:00']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'published' => ['type' => 'date', 'label' => 'Published', 'column' => 'published_at', 'relation' => 'posts'],
            ],
            'filterSessionKey' => 'test-mb-range-relation',
        ]);

        $component->set('searchQuery', 'published:2026-03-01..2026-03-31')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Posted On The Closing Day')
            ->assertDontSee('Posted Around The Range');

        // An open range is met by any row
        $component->set('searchQuery', 'published:2026-03-01..')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 2);
    }

    public function test_search_over_relations_finds_the_rows_whose_related_rows_match()
    {
        User::query()->delete();
        $jiri = User::factory()->create(['name' => 'Jiří Nováček', 'email' => 'jiri@example.com']);
        $alice = User::factory()->create(['name' => 'Alice Smith', 'email' => 'alice@example.com']);
        $jiri->posts()->create(['title' => 'O kočkách']);
        $jiri->posts()->create(['title' => 'Garden Notes']);
        $alice->posts()->create(['title' => 'Cooking Basics']);
        $alice->posts()->create(['title' => null]);

        $posts = Livewire::test(BaseModelBrowser::class, [
            'model' => Post::class,
            'viewAttributes' => ['title' => 'Title'],
            'filters' => [
                'title' => ['type' => 'string', 'label' => 'Title', 'column' => 'title'],
                'author' => ['type' => 'string', 'label' => 'Author', 'relation' => 'user', 'columns' => ['name', ['column' => 'email', 'ascii_fast' => true]]],
                'sibling' => ['type' => 'string', 'label' => 'Sibling post', 'column' => 'title', 'relation' => 'user.posts'],
            ],
            'filterSessionKey' => 'test-mb-search-relations',
        ]);

        // Belongs-to, matched without accents and case
        $posts->set('searchQuery', 'author:novacek')->call('applySearch');
        $posts->call('loadTotalCount')->assertSet('totalCount', 2);
        $posts->assertSee('O kočkách')->assertSee('Garden Notes')->assertDontSee('Cooking Basics');

        // Free text across the post's own column and both relations
        $posts->set('searchQuery', 'alice@')->call('applySearch');
        $posts->call('loadTotalCount')->assertSet('totalCount', 2);

        // Nested belongs-to then has-many: every post of the author who wrote about cats
        $posts->set('searchQuery', 'sibling:kockach')->call('applySearch');
        $posts->call('loadTotalCount')->assertSet('totalCount', 2);
        $posts->assertSee('Garden Notes')->assertDontSee('Cooking Basics');

        $users = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'post' => ['type' => 'string', 'label' => 'Post', 'column' => 'title', 'relation' => 'posts'],
                'recent' => ['type' => 'string', 'label' => 'Recent post', 'column' => 'title', 'relation' => 'recentPosts'],
            ],
            'filterSessionKey' => 'test-mb-search-has-many',
        ]);

        // Has-many: a user with two matching posts is listed once
        $users->set('searchQuery', 'o')->call('applySearch');
        $users->call('loadTotalCount')->assertSet('totalCount', 2);
        $users->set('searchQuery', 'KOCKACH')->call('applySearch');
        DB::enableQueryLog();
        $users->call('loadTotalCount')->assertSet('totalCount', 1);
        $users->assertSee('Jiří Nováček')->assertDontSee('Alice Smith');

        // The related table is filtered once, not once per user
        $sql = implode("\n", array_column(DB::getQueryLog(), 'query'));
        DB::disableQueryLog();
        $this->assertStringContainsString('"users"."id" in (select "posts"."user_id" from "posts"', $sql);
        $this->assertStringNotContainsString('exists', $sql);

        // Like `whereHas`, a relation's limit does not narrow the match
        $users->set('searchQuery', 'recent:garden')->call('applySearch');
        $users->call('loadTotalCount')->assertSet('totalCount', 1);
    }

    public function test_a_query_running_out_of_time_asks_for_a_narrower_search()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Alice Smith']);
        // The deadline is checked on about one row in 64, so enough rows that a check surely runs
        foreach (array_chunk(range(1, 3000), 500) as $chunk) {
            DB::table('users')->insert(array_map(fn (int $i) => ['name' => "Other {$i}", 'email' => "other{$i}@example.com", 'password' => 'secret'], $chunk));
        }
        // Every check is past a deadline this short
        config(['model-browser.query_timeout' => 1e-9]);
        Log::spy();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-query-timeout',
        ]);

        // Without a search, the sampled per-row condition alone checks the deadline while counting every row
        $component->call('loadTotalCount')
            ->assertSet('totalCount', null)
            ->assertSet('countTimedOut', true);
        $component->call('loadTotalStats')
            ->assertSet('stats', null)
            ->assertSet('statsOverLimit', false)
            ->assertSet('statsTimedOut', true);

        // A search checks it on every row it matches against
        $component->set('searchQuery', 'name:alice')->call('applySearch')
            ->assertSee(__('model-browser::global.query-timeout'))
            ->assertDontSee('Alice Smith')
            ->assertSet('countTimedOut', false);
        $component->call('loadTotalCount')->assertSet('countTimedOut', true);
        Log::shouldHaveReceived('warning')->with('Model browser query ran out of time.', \Mockery::type('array'));

        config(['model-browser.query_timeout' => 0]);
        $component->set('searchQuery', 'name:alice')->call('applySearch')
            ->assertSee('Alice Smith')
            ->assertDontSee(__('model-browser::global.query-timeout'));
        $component->call('loadTotalCount')
            ->assertSet('totalCount', 1)
            ->assertSet('countTimedOut', false);
        $component->call('loadTotalStats')
            ->assertSet('statsTimedOut', false)
            ->assertNotSet('stats', null);
    }

    public function test_a_refresh_counts_again_after_the_count_ran_out_of_time()
    {
        User::query()->delete();
        foreach (array_chunk(range(1, 3000), 500) as $chunk) {
            DB::table('users')->insert(array_map(fn (int $i) => ['name' => "Other {$i}", 'email' => "other{$i}@example.com", 'password' => 'secret'], $chunk));
        }
        config(['model-browser.query_timeout' => 1e-9]);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'refreshInterval' => 5,
        ]);
        $component->call('loadTotalCount')->assertSet('countTimedOut', true);

        config(['model-browser.query_timeout' => 0]);
        $component->call('watchRefresh')
            ->assertSet('countTimedOut', false)
            ->assertSet('totalCount', 3000);
    }

    public function test_search_with_accents_matches_them_exactly_in_any_case()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Žofie Šťastná']);
        User::factory()->create(['name' => 'Zofie Stastna']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-accent-case',
        ]);

        foreach (['šťast' => 1, 'ŠŤASTNÁ' => 1, 'žofie š' => 1, 'stastna' => 2, 'STASTNA' => 2] as $search => $count) {
            $component->set('searchQuery', "name:\"{$search}\"")->call('applySearch');
            $component->call('loadTotalCount')->assertSet('totalCount', $count);
        }
    }

    public function test_date_range_over_an_or_group_needs_both_bounds_on_the_same_column()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Created Before Updated After', 'created_at' => '2026-01-10', 'updated_at' => '2026-06-10']);
        User::factory()->create(['name' => 'Updated In The Range', 'created_at' => '2026-01-10', 'updated_at' => '2026-03-10']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'changed' => ['type' => 'date', 'label' => 'Changed', 'columns' => ['created_at', 'updated_at']],
            ],
            'filterSessionKey' => 'test-mb-range-group',
        ]);

        $component->set('searchQuery', 'changed:2026-03-01..2026-03-31')->call('applySearch');
        $component->call('loadTotalCount')->assertSet('totalCount', 1);
        $component->assertSee('Updated In The Range');
    }

    public function test_apply_filters_builds_search_query()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('filterValues.name', 'Alice')->call('applyFilters');
        $component->assertSet('searchQuery', 'name:Alice');
    }

    public function test_clear_filters_resets_search_query()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('searchQuery', 'name:Alice')->call('applySearch');
        $component->assertSet('filterValues.name', 'Alice');

        $component->call('clearFilters');
        $component->assertSet('searchQuery', '')
            ->assertSet('filterValues.name', '');
    }

    public function test_total_count_is_deferred_on_initial_render()
    {
        // The count is loaded by the "count" island after the initial render,
        // not during mount/render, so it starts as null (placeholder).
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSet('totalCount', null);
    }

    public function test_pending_total_count_shows_an_ellipsis_and_announces_many()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSeeHtml('<span aria-hidden="true">…</span>')
            ->assertSeeHtml('<span class="visually-hidden">' . __('model-browser::pagination.many') . '</span>');
    }

    public function test_changing_filters_dispatches_count_refresh()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        // Each filter mutation must tell the count island to reload itself.
        $component->set('searchQuery', 'Alice')->call('applySearch')
            ->assertDispatched('mb-refresh-count')
            ->assertSet('totalCount', null);

        $component->call('clearFilters')
            ->assertDispatched('mb-refresh-count');

        $component->set('filterValues.name', 'Bob')->call('applyFilters')
            ->assertDispatched('mb-refresh-count');
    }

    public function test_changing_filters_replaces_the_stale_total_count_with_the_placeholder()
    {
        User::query()->delete();
        User::factory()->count(137)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->call('loadTotalCount')->assertSeeHtml('137');

        $component->set('searchQuery', 'Alice')->call('applySearch')
            ->assertDontSeeHtml('137')
            ->assertSeeHtml('<span aria-hidden="true">…</span>');
    }

    public function test_changing_page_keeps_the_total_count_the_snapshot_lost()
    {
        User::query()->delete();
        User::factory()->count(137)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $component->call('loadTotalCount');

        // A parallel island response can hand back a snapshot without the count
        $component->set('totalCount', null);

        $component->call('nextPage')
            ->assertSet('totalCount', 137)
            ->assertSeeHtml('137')
            ->assertDontSeeHtml('<span aria-hidden="true">…</span>');
    }

    public function test_each_list_names_its_search_input_after_itself()
    {
        $filters = ['name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name']];

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => $filters,
            'filterSessionKey' => 'user_filter',
        ])->assertSeeHtml('name="mb-search-user-filter"');

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => $filters,
            'filterSessionKey' => 'admin_filter',
        ])->assertSeeHtml('name="mb-search-admin-filter"');
    }

    public function test_search_query_is_initialized_from_the_q_url_parameter()
    {
        session()->put('test-mb-filters', ['name' => 'FromSession']);
        session()->put('test-mb-filters.query', 'name:FromSession');

        Livewire::withQueryParams(['q' => 'name:Alice extra'])
            ->test(BaseModelBrowser::class, [
                'model' => User::class,
                'viewAttributes' => ['name' => 'Name'],
                'filters' => [
                    'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
                ],
                'filterSessionKey' => 'test-mb-filters',
            ])
            // The URL fully describes the filter state — the session must not leak in
            ->assertSet('searchQuery', 'name:Alice extra')
            ->assertSet('filterValues.name', 'Alice');

        $this->assertSame('Alice', session('test-mb-filters.name'));
    }

    public function test_per_filter_url_parameter_takes_priority_over_the_q_parameter()
    {
        Livewire::withQueryParams(['q' => 'name:Alice', 'filter-name' => 'Bob'])
            ->test(BaseModelBrowser::class, [
                'model' => User::class,
                'viewAttributes' => ['name' => 'Name'],
                'filters' => [
                    'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name', 'url' => 'filter-name'],
                ],
                'filterSessionKey' => 'test-mb-filters',
            ])
            ->assertSet('searchQuery', 'name:Bob')
            ->assertSet('filterValues.name', 'Bob')
            ->assertDispatched('mb-clear-url-params');
    }

    public function test_session_filters_are_restored_when_no_url_parameter_is_present()
    {
        session()->put('test-mb-filters', ['name' => 'FromSession']);
        session()->put('test-mb-filters.query', 'name:FromSession');

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ])->assertSet('searchQuery', 'name:FromSession')
            ->assertSet('filterValues.name', 'FromSession');
    }

    public function test_setting_the_search_query_alone_applies_it()
    {
        // Back/forward navigation restores the pushed `q` value by setting the
        // property directly — without any accompanying action call.
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        $component->set('skip', 40);
        $component->set('searchQuery', 'name:Alice')
            ->assertSet('filterValues.name', 'Alice')
            ->assertSet('skip', 0)
            ->assertDispatched('mb-refresh-count');

        $this->assertSame('Alice', session('test-mb-filters.name'));

        // Navigating back to an empty filter must clear the panel again
        $component->set('searchQuery', '')
            ->assertSet('filterValues.name', '');

        $this->assertNull(session('test-mb-filters.name'));
    }

    public function test_count_refresh_is_dispatched_once_per_request()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-filters',
        ]);

        // The deferred searchQuery update and the applySearch call it submits
        // with both change the filters — the count island must only reload once.
        $component->set('searchQuery', 'name:Alice')->call('applySearch');

        $dispatched = array_filter(
            $component->effects['dispatches'] ?? [],
            fn ($dispatch) => $dispatch['name'] === 'mb-refresh-count'
        );

        $this->assertCount(1, $dispatched);
    }

    public function test_stats_summarize_a_numeric_column()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        foreach ([10, 30, 0, null] as $score) {
            User::factory()->create()->forceFill(['score' => $score])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['score' => 'Score'],
            'statsAttributes' => ['score'],
        ]);

        $component->call('loadTotalStats');
        $stats = $component->get('stats')['score'];

        $this->assertTrue($stats['numeric']);
        // The null is no value at all; the zero is one, but not a non-zero one
        $this->assertSame(3, $stats['count']);
        $this->assertSame(2, $stats['countnz']);
        $this->assertSame(40.0, $stats['sum']);
        $this->assertEqualsWithDelta(40 / 3, $stats['avg'], 0.0001);
        $this->assertSame(20.0, $stats['avgnz']);
        $this->assertSame(10.0, $stats['median']);
        $this->assertSame(20.0, $stats['mediannz']);
        $this->assertSame(0.0, $stats['min']);
        $this->assertSame(10.0, $stats['minnz']);
        $this->assertSame(30.0, $stats['max']);
        $this->assertSame(30.0, $stats['maxnz']);

        $this->assertFalse($component->instance()->columnStatsHasNoZeros('score'));
        $rows = $component->instance()->columnStatsRows('score');
        $this->assertSame(
            ['distinct', 'empty', 'nonempty', 'sum', 'header', 'avg', 'median', 'min', 'max', 'count'],
            array_column($rows, 'key'),
        );
        $this->assertSame([0, 0, 0, 2, 3, 3, 3, 3, 3, 3], array_column($rows, 'group'));
        // Shares beside the counts, the non-zero counterparts beside the rest
        $this->assertSame(
            [null, '25.0%', '75.0%', null, 'Non-zero', '20', '20', '10', '30', '2'],
            array_column($rows, 'second'),
        );
        $this->assertSame('Non-empty', $rows[4]['display']);
        $this->assertTrue($rows[4]['header']);
    }

    public function test_stats_maxnz_leaves_out_the_zeros_of_a_negative_column()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        foreach ([-50, -20, 0] as $score) {
            User::factory()->create()->forceFill(['score' => $score])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['score' => 'Score'],
            'statsAttributes' => ['score'],
        ]);

        $component->call('loadTotalStats');
        $stats = $component->get('stats')['score'];

        $this->assertSame(0.0, $stats['max']);
        $this->assertSame(-20.0, $stats['maxnz']);
    }

    public function test_stats_merge_the_columns_of_a_column_without_zeros()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        foreach ([10, 30, null] as $score) {
            User::factory()->create()->forceFill(['score' => $score])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['score' => 'Score'],
            'statsAttributes' => ['score'],
        ]);

        $component->call('loadTotalStats');

        $this->assertTrue($component->instance()->columnStatsHasNoZeros('score'));
        $rows = $component->instance()->columnStatsRows('score');
        $this->assertSame(
            ['distinct', 'empty', 'nonempty', 'sum', 'header', 'avg', 'median', 'min', 'max', 'count'],
            array_column($rows, 'key'),
        );
        // The header says why across the whole row, and each value spans both columns
        $this->assertSame(__('model-browser::global.stats.no-zeros'), $rows[4]['label']);
        $this->assertTrue($rows[4]['full']);
        $this->assertSame([false, true, true, true, true, true], array_column(array_slice($rows, 4), 'wide'));
        $this->assertSame([null, null, null, null, null, null], array_column(array_slice($rows, 4), 'second'));
    }

    public function test_stats_of_a_text_column_leave_out_the_numeric_ones()
    {
        User::query()->delete();
        User::factory()->create(['name' => 'Named Person']);
        User::factory()->create()->forceFill(['name' => ''])->save();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name'],
        ]);

        $component->call('loadTotalStats');
        $stats = $component->get('stats')['name'];

        $this->assertFalse($stats['numeric']);
        $this->assertSame(1, $stats['empty']);
        $this->assertSame(1, $stats['count']);
        $this->assertSame(1, $stats['countnz']);
        foreach (['sum', 'avg', 'avgnz', 'median', 'mediannz', 'min', 'minnz', 'max', 'maxnz'] as $key) {
            $this->assertNull($stats[$key], $key);
        }

        // No numeric statistics, not even their counts
        $this->assertSame(
            ['distinct', 'empty', 'nonempty'],
            array_column($component->instance()->columnStatsRows('name'), 'key'),
        );
    }

    public function test_stats_are_not_computed_above_the_limit()
    {
        User::query()->delete();
        User::factory()->count(5)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name'],
            'statsLimit' => 3,
        ]);

        $component->call('loadTotalStats')
            ->assertSet('stats', null)
            ->assertSet('statsOverLimit', true);
    }

    public function test_stats_keep_the_relations_the_summary_method_eager_loads()
    {
        User::query()->delete();
        foreach ([2, 0, 1, 3, 1] as $posts) {
            User::factory()->create()->posts()->createMany(array_fill(0, $posts, ['title' => 'Post']));
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class . '@withPosts',
            'viewAttributes' => ['post_count' => 'Posts'],
            'statsAttributes' => ['post_count'],
        ]);

        DB::enableQueryLog();
        $component->call('loadTotalStats');
        $postQueries = array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"'));

        $this->assertSame(7.0, $component->get('stats')['post_count']['sum']);
        $this->assertLessThan(User::count(), count($postQueries));
    }

    public function test_changing_the_filters_discards_the_loaded_stats()
    {
        User::query()->delete();
        User::factory()->count(3)->create();

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name'],
            'filters' => [
                'name' => ['type' => 'string', 'label' => 'Name', 'column' => 'name'],
            ],
            'filterSessionKey' => 'test-mb-stats-filters',
        ]);

        $component->call('loadTotalStats');
        $this->assertNotNull($component->get('stats'));

        $component->set('searchQuery', 'name:Nobody')->call('applySearch')
            ->assertSet('stats', null);

        $dispatched = array_filter(
            $component->effects['dispatches'] ?? [],
            fn ($dispatch) => $dispatch['name'] === 'mb-refresh-stats'
        );

        $this->assertCount(1, $dispatched);
    }

    public function test_every_view_attribute_is_summarized_by_default()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'email' => 'Email'],
        ])->assertSet('statsAttributes', ['name', 'email']);
    }

    public function test_nothing_is_summarized_with_empty_stats_attributes()
    {
        User::query()->delete();
        User::factory()->count(3)->create();

        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => [],
        ])->call('loadTotalStats')
            ->assertSet('stats', null)
            ->assertSet('statsOverLimit', false);
    }

    public function test_stats_are_only_offered_for_view_attributes()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsAttributes' => ['name', 'email'],
        ])->assertSet('statsAttributes', ['name']);
    }

    /**
     * @param  array<int, string>  $names
     * @return array{0: array<string, mixed>, 1: array{message: ?string, rows: array<int, array<string, string>>}}
     */
    protected function nameStats(array $names): array
    {
        User::query()->delete();
        foreach ($names as $name) {
            User::factory()->create()->forceFill(['name' => $name])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);
        $component->call('loadTotalStats');

        return [$component->get('stats')['name'], $component->instance()->columnValueRows('name')];
    }

    public function test_stats_list_the_most_frequent_values_and_count_the_rest()
    {
        $others = array_map(fn ($i) => sprintf('N%02d', $i), range(10, 1));
        [$stats, $values] = $this->nameStats(['Bob', 'Anna', 'Bob', 'Anna', 'Anna', '', ...$others]);

        $this->assertSame(16, $stats['rows']);
        $this->assertSame(12, $stats['distinct']);
        $this->assertSame(1, $stats['empty']);
        $this->assertSame('values', $stats['listing']);
        // Ties in the order of the value
        $this->assertSame(
            ['Anna', 'Bob', 'N01', 'N02', 'N03', 'N04', 'N05', 'N06', 'N07', 'N08'],
            array_column($stats['values'], 'display'),
        );
        $this->assertSame([3, 2, 1, 1, 1, 1, 1, 1, 1, 1], array_column($stats['values'], 'count'));
        $this->assertSame(['values' => 2, 'count' => 2], $stats['other']);

        $this->assertNull($values['message']);
        $this->assertSame(['label' => 'Anna', 'title' => 'Anna', 'count' => '3', 'share' => '18.8%'], $values['rows'][0]);
        $this->assertSame('… 2 other', $values['rows'][10]['label']);
    }

    public function test_stats_say_why_the_values_are_not_listed()
    {
        $long = str_repeat('x', BaseModelBrowser::STATS_LONG_TEXT + 1);

        $this->assertSame('none', $this->nameStats(['', ''])[0]['listing']);
        $this->assertSame('unique', $this->nameStats(['Anna', 'Bob', ''])[0]['listing']);
        // Uniqueness says more than the length
        $this->assertSame('unique', $this->nameStats([$long, $long . 'y'])[0]['listing']);
        $this->assertSame('long-text', $this->nameStats([$long, $long])[0]['listing']);
        // A single value is listed rather than called unique
        $this->assertSame('values', $this->nameStats(['Anna'])[0]['listing']);

        [$stats, $values] = $this->nameStats(['Anna', 'Bob']);
        $this->assertSame([], $stats['values']);
        $this->assertSame(['message' => __('model-browser::global.stats.unique'), 'rows' => [], 'align' => 'start'], $values);
    }

    public function test_stats_treat_the_text_attributes_as_texts_however_numeric()
    {
        User::query()->delete();
        foreach (['20260001', '20260002', '20260001'] as $name) {
            User::factory()->create()->forceFill(['name' => $name])->save();
        }

        $stats = fn (array $texts) => Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'statsTextAttributes' => $texts,
        ])->call('loadTotalStats')->get('stats')['name'];

        $this->assertTrue($stats([])['numeric']);

        $text = $stats(['name']);
        $this->assertFalse($text['numeric']);
        $this->assertNull($text['sum']);
        $this->assertSame(3, $text['countnz']);
        $this->assertSame(['20260001', '20260002'], array_column($text['values'], 'display'));
    }

    public function test_stats_format_a_listed_value_with_a_row_it_came_from()
    {
        User::query()->delete();
        $first = User::factory()->create(['name' => 'Anna']);
        User::factory()->create(['name' => 'Anna']);
        User::factory()->create(['name' => 'Bob']);

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'formats' => ['name' => 'formatNameOfRow'],
        ]);
        $component->call('loadTotalStats');

        $this->assertSame('Anna #' . $first->id, $component->get('stats')['name']['values'][0]['display']);
    }

    public function test_stats_labels_are_translated()
    {
        app()->setLocale('cs');

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);
        $component->call('loadTotalStats');

        $this->assertSame(
            ['RŮZNÉ', 'PRÁZDNÉ', 'NEPRÁZDNÉ'],
            array_column($component->instance()->columnStatsRows('name'), 'label'),
        );
    }

    public function test_stats_align_the_listed_values_as_their_column()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('score')->nullable();
        });

        User::query()->delete();
        foreach ([10, 10, 20] as $score) {
            User::factory()->create(['name' => 'Anna'])->forceFill(['score' => $score])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'score' => 'Score'],
            'alignments' => ['name' => 'center'],
        ]);
        $component->call('loadTotalStats');

        $this->assertSame('end', $component->instance()->columnValueRows('score')['align']);
        $this->assertSame('center', $component->instance()->columnValueRows('name')['align']);
    }

    public function test_stats_count_false_as_a_value()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->nullable();
        });

        User::query()->delete();
        foreach ([true, false, false, null] as $active) {
            User::factory()->create()->forceFill(['active' => $active])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['active' => 'Active'],
        ]);
        $component->call('loadTotalStats');
        $stats = $component->get('stats')['active'];

        $this->assertSame(1, $stats['empty']);
        $this->assertSame(3, $stats['nonempty']);
        $this->assertSame(['No', 'Yes'], array_column($stats['values'], 'display'));
        $this->assertSame([2, 1], array_column($stats['values'], 'count'));
    }

    public function test_stats_count_dates_by_the_day_and_span_them()
    {
        User::query()->delete();
        foreach (['2026-01-05 08:00:00', '2026-02-01 10:00:00', '2026-01-05 17:00:00'] as $created) {
            User::factory()->create()->forceFill(['created_at' => $created])->save();
        }

        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['created_at' => 'Created'],
        ]);
        $component->call('loadTotalStats');
        $stats = $component->get('stats')['created_at'];

        $this->assertSame(2, $stats['distinct']);
        $this->assertSame(['01/05/2026', '02/01/2026'], array_column($stats['values'], 'display'));
        $this->assertSame([2, 1], array_column($stats['values'], 'count'));
        $this->assertSame(Carbon::parse('2026-01-05 08:00:00')->getTimestamp(), $stats['earliest']);
        $this->assertSame(Carbon::parse('2026-02-01 10:00:00')->getTimestamp(), $stats['latest']);
        $this->assertSame(
            ['distinct', 'empty', 'nonempty', 'earliest', 'latest'],
            array_column($component->instance()->columnStatsRows('created_at'), 'key'),
        );
    }

    public function test_a_short_list_loads_its_stats_right_after_the_count()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $component->call('loadTotalCount')->assertDispatched('mb-load-stats');

        config(['model-browser.stats_auto_limit' => User::count() - 1]);
        $component->call('loadTotalCount')->assertNotDispatched('mb-load-stats');
    }

    public function test_loaded_stats_outlive_a_snapshot_that_lost_them()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ]);

        $component->call('loadTotalStats')
            ->set('stats', null)
            ->call('nextPage');

        $this->assertSame(User::count(), $component->get('stats')['name']['nonempty']);
    }

    public function test_the_exports_of_the_first_list_are_items_of_the_share_modal()
    {
        $first = Livewire::test(BaseModelBrowser::class, ['model' => User::class, 'viewAttributes' => ['name' => 'Name']]);
        $items = array_map(strval(...), app(ShareMenu::class)->items(['url' => '', 'svg' => '', 'shareTitle' => null]));

        $this->assertSame(['mb-csv', 'mb-copy'], array_slice(array_keys($items), -2));
        $this->assertStringContainsString('id="mb-csv-' . $first->id() . '"', $items['mb-csv']);
        $this->assertStringContainsString('id="mb-copy-' . $first->id() . '"', $items['mb-copy']);
        $this->assertStringContainsString("Livewire.find('" . $first->id() . "')", $items['mb-csv']);
        $this->assertStringContainsString(__('model-browser::global.download-csv.menu'), $items['mb-csv']);
        $this->assertStringContainsString(__('model-browser::global.copy-page.menu'), $items['mb-copy']);
        $this->assertSame(__('model-browser::global.share-title'), app(ShareMenu::class)->title());
    }

    public function test_an_export_button_without_a_list_works_on_the_list_it_stands_in()
    {
        $this->blade('<x-model-browser::csv-buttons />')->assertSee('this.ready ? $wire : undefined', false);
    }

    public function test_an_item_the_page_added_itself_is_not_replaced()
    {
        app(ShareMenu::class)->addToPage('mb-csv', new HtmlString('Mine'));

        Livewire::test(BaseModelBrowser::class, ['model' => User::class, 'viewAttributes' => ['name' => 'Name']]);

        $this->assertSame('Mine', (string) app(ShareMenu::class)->items(['url' => '', 'svg' => '', 'shareTitle' => null])['mb-csv']);
    }

    public function test_renders_copy_page_button()
    {
        Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
        ])->assertSee(__('model-browser::global.copy-page.label'))
            ->assertSeeHtml('copyPage()');
    }

    public function test_an_unchanged_list_sends_no_markup_on_a_watch_check()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'refreshInterval' => 15,
        ]);
        $component->call('loadTotalCount');

        $component->call('watchRefresh');

        $this->assertArrayNotHasKey('html', $component->effects);
    }

    public function test_the_first_watch_check_after_the_count_loads_sends_no_markup()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'refreshInterval' => 15,
        ]);

        $component->call('watchRefresh');

        $this->assertArrayNotHasKey('html', $component->effects);
    }

    public function test_a_changed_value_on_the_page_renders_the_list()
    {
        $user = User::query()->orderBy('id')->first();
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'defaultSortColumn' => 'id',
            'refreshInterval' => 15,
        ]);

        $user->update(['name' => 'Renamed Somebody']);

        $component->call('watchRefresh')->assertSee('Renamed Somebody');
        $this->assertArrayHasKey('html', $component->effects);
    }

    public function test_a_value_turning_empty_renders_the_list()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->integer('credit')->nullable();
        });
        User::query()->delete();
        $user = User::factory()->create(['name' => 'Has Credit']);
        $user->forceFill(['credit' => 500])->save();
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name', 'credit' => 'Credit'],
            'refreshInterval' => 15,
        ]);

        $user->forceFill(['credit' => null])->save();

        $component->call('watchRefresh');
        $this->assertArrayHasKey('html', $component->effects);
    }

    public function test_a_formatted_value_that_changes_with_time_renders_the_list()
    {
        Carbon::setTestNow('2026-01-01 12:00:00');
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'formats' => ['name' => 'formatWithCurrentHour'],
            'refreshInterval' => 15,
        ]);

        Carbon::setTestNow('2026-01-01 13:00:00');

        $component->call('watchRefresh');
        $this->assertArrayHasKey('html', $component->effects);
    }

    public function test_a_changed_total_renders_the_list_with_the_new_count()
    {
        $component = Livewire::test(BaseModelBrowser::class, [
            'model' => User::class,
            'viewAttributes' => ['name' => 'Name'],
            'refreshInterval' => 15,
        ]);
        $component->call('loadTotalCount');
        $total = User::count();

        User::factory()->create(['name' => 'Newcomer']);

        $component->call('watchRefresh')->assertSet('totalCount', $total + 1);
        $this->assertArrayHasKey('html', $component->effects);
    }

    public function test_a_list_without_refresh_interval_has_no_watcher()
    {
        Livewire::test(BaseModelBrowser::class, ['model' => User::class])
            ->assertDontSeeHtml('igWatch');

        Livewire::test(BaseModelBrowser::class, ['model' => User::class, 'refreshInterval' => 15])
            ->assertSeeHtml('igWatch')
            ->assertDontSeeHtml('wire:poll');
    }
}

enum RawValueStatus: string
{
    case Open = 'open';
}

enum RawValueKind
{
    case Plain;
}

class GuardedBrowser extends BaseModelBrowser
{
    public function boot(): void
    {
        Gate::authorize('export-users');
    }
}
