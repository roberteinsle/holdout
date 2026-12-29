<?php

namespace Tests\Feature;

use App\Filament\Pages\Profile;
use App\Models\Category;
use App\Models\Household;
use App\Models\User;
use App\Modules\Inventory\Filament\Resources\Batches\Pages\CreateBatch;
use App\Modules\Inventory\Filament\Resources\Products\Pages\CreateProduct;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Product;
use App\Modules\OpenRouter\Filament\Pages\PhotoAssistant;
use App\Modules\OpenRouter\Models\OpenRouterConnection;
use App\Registries\PhotoReaderRegistry;
use App\Registries\PhotoReading;
use App\Registries\PhotoReadingFailed;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Filling the forms from photos with the person's own OpenRouter key. */
class PhotoAssistantTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'sk-or-v1-0123456789abcdef6ed1';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('data');
        $this->seed(CategorySeeder::class);
        $this->user = User::factory()->for(Household::factory())->create();
        $this->actingAs($this->user);
    }

    private function connect(?User $user = null): OpenRouterConnection
    {
        return OpenRouterConnection::query()->create([
            'user_id' => ($user ?? $this->user)->id, 'api_key' => self::KEY, 'model' => 'maker/small', 'consented_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $model */
    private function model(string $id, array $model = []): array
    {
        return array_replace_recursive([
            'id' => $id, 'name' => $id,
            'architecture' => ['input_modalities' => ['text', 'image']],
            'pricing' => ['prompt' => '0.0000001', 'completion' => '0.0000004'],
        ], $model);
    }

    /** @param array<string, mixed> $key */
    private function fakeSetup(array $key = [], int $keyStatus = 200): void
    {
        Http::fake([
            'openrouter.ai/api/v1/models*' => Http::response(['data' => [
                $this->model('maker/small', ['name' => 'Small']),
                $this->model('maker/large', ['name' => 'Large', 'pricing' => ['prompt' => '0.00001', 'completion' => '0.00005']]),
                $this->model('router/auto', ['pricing' => ['prompt' => '-1', 'completion' => '-1']]),
            ]]),
            'openrouter.ai/api/v1/key' => Http::response(['data' => ['label' => 'x', 'is_management_key' => false, ...$key]], $keyStatus),
        ]);
    }

    /** @param array<string, mixed> $answer */
    private function fakeAnswer(array $answer): void
    {
        Http::fake(['openrouter.ai/api/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode($answer + [
            'name' => 'Spaghetti', 'brand' => 'Barilla', 'package_value' => 500, 'package_unit' => 'g',
            'category' => 'grains', 'barcode' => '8076800195057', 'best_before' => '2028-03-14', 'front_photo' => 1,
        ])]]]])]);
    }

    private function read(): PhotoReading
    {
        return app(PhotoReaderRegistry::class)->reader()->read($this->user, ['jpeg']);
    }

    /** @return array<string, list<UploadedFile>> */
    private function photos(int $count = 2): array
    {
        return ['photos' => array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("photo{$i}.jpg", 1200, 900), range(1, $count))];
    }

    public function test_a_person_connects_their_own_account(): void
    {
        $this->fakeSetup();
        $this->get(Profile::getUrl())->assertOk()->assertSee('Connect account');
        $this->get(PhotoAssistant::getUrl())->assertOk();

        Livewire::test(PhotoAssistant::class)
            ->fillForm(['api_key' => self::KEY, 'model' => 'maker/small', 'consent' => true])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(Profile::getUrl());

        $connection = OpenRouterConnection::query()->sole();
        $this->assertSame($this->user->id, $connection->user_id);
        $this->assertSame(self::KEY, $connection->api_key);
        $this->assertNotNull($connection->consented_at);
        $this->assertStringNotContainsString('sk-or', DB::table('openrouter_connections')->value('api_key'));
        $this->assertArrayNotHasKey('api_key', $connection->toArray());

        // Only the last digits are ever shown again.
        $this->get(PhotoAssistant::getUrl())->assertOk()->assertSee('6ed1')->assertDontSee(self::KEY);
        $this->get(Profile::getUrl())->assertSee('Your account is connected.');
    }

    public function test_the_first_connection_needs_key_model_and_consent(): void
    {
        $this->fakeSetup();

        Livewire::test(PhotoAssistant::class)->call('save')->assertHasFormErrors(['api_key', 'model', 'consent']);

        Livewire::test(PhotoAssistant::class)
            ->fillForm(['api_key' => 'sk-proj-other-service', 'model' => 'router/auto', 'consent' => true])
            ->call('save')
            ->assertHasFormErrors(['api_key', 'model']);

        // A key of another service is never sent to OpenRouter.
        Http::assertNotSent(fn (Request $request): bool => $request->hasHeader('Authorization'));
        $this->assertDatabaseCount('openrouter_connections', 0);
    }

    public function test_wrong_keys_and_keys_that_manage_an_account_are_refused(): void
    {
        foreach ([[[], 401], [['is_management_key' => true], 200], [[], 500]] as [$key, $status]) {
            Http::swap(new Factory);
            $this->fakeSetup($key, $status);

            Livewire::test(PhotoAssistant::class)
                ->fillForm(['api_key' => self::KEY, 'model' => 'maker/small', 'consent' => true])
                ->call('save')
                ->assertHasErrors('data.api_key');
        }

        $this->assertDatabaseCount('openrouter_connections', 0);
    }

    public function test_the_model_can_be_changed_without_the_key_and_the_key_removed(): void
    {
        $this->fakeSetup();
        $this->connect();

        Livewire::test(PhotoAssistant::class)->fillForm(['model' => 'maker/large'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('maker/large', OpenRouterConnection::query()->sole()->model);
        $this->assertSame(self::KEY, OpenRouterConnection::query()->sole()->api_key);

        Livewire::test(PhotoAssistant::class)->callAction('remove')->assertRedirect(Profile::getUrl());
        $this->assertDatabaseCount('openrouter_connections', 0);
    }

    public function test_the_connection_is_personal_and_goes_with_the_account(): void
    {
        $other = User::factory()->for($this->user->household)->create();
        $this->connect($other);

        $this->assertFalse(app(PhotoReaderRegistry::class)->reader()->isReadyFor($this->user));
        $this->getJson(route('export'))->assertOk()->assertJsonPath('photo_assistant', null);

        $export = $this->actingAs($other)->getJson(route('export'))->assertOk()->assertJsonPath('photo_assistant.model', 'maker/small');
        $this->assertStringNotContainsString('sk-or', $export->getContent());

        $other->delete();
        $this->assertDatabaseCount('openrouter_connections', 0);
    }

    public function test_only_the_photos_and_the_question_are_sent_and_only_to_providers_that_keep_nothing(): void
    {
        $this->connect();
        $this->fakeAnswer([]);

        $reading = $this->read();

        $this->assertEquals(new PhotoReading('Spaghetti', 'Barilla', 500.0, 'g', 'grains', '8076800195057', '2028-03-14', 0), $reading);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $this->assertSame('Bearer '.self::KEY, $request->header('Authorization')[0]);
            $this->assertSame('maker/small', $request['model']);
            $this->assertSame(['zdr' => true, 'data_collection' => 'deny'], $request['provider']);
            $this->assertSame('data:image/jpeg;base64,'.base64_encode('jpeg'), $request['messages'][0]['content'][1]['image_url']['url']);
            $this->assertStringNotContainsString($this->user->name, $request->body());
            $this->assertStringNotContainsString($this->user->email, $request->body());

            return true;
        });
    }

    /** @return array<string, array{array<string, mixed>, string, mixed}> */
    public static function answers(): array
    {
        return [
            'month and year means the end of the month' => [['best_before' => '2028-02'], 'bestBefore', '2028-02-29'],
            'impossible date' => [['best_before' => '2028-02-31'], 'bestBefore', null],
            'impossible month' => [['best_before' => '2028-13'], 'bestBefore', null],
            'date in another form' => [['best_before' => '14.03.2028'], 'bestBefore', null],
            'unknown date' => [['best_before' => 'unknown'], 'bestBefore', null],
            'misread barcode' => [['barcode' => '8076800195058'], 'barcode', null],
            'barcode with spaces' => [['barcode' => '8 076800 195057'], 'barcode', '8076800195057'],
            'made-up category' => [['category' => 'sweets'], 'categoryKey', null],
            'no size' => [['package_value' => 0], 'packageUnit', null],
            'size without unit' => [['package_unit' => 'unknown'], 'packageValue', null],
            'values of the wrong type' => [['name' => ['x']], 'name', null],
            'front photo that does not exist' => [['front_photo' => 2], 'frontPhoto', null],
            'no front photo' => [['front_photo' => 0], 'frontPhoto', null],
            'name too long' => [['name' => str_repeat('a', 400)], 'name', str_repeat('a', 150)],
        ];
    }

    /** @param array<string, mixed> $answer */
    #[DataProvider('answers')]
    public function test_every_value_of_the_answer_is_checked(array $answer, string $field, mixed $expected): void
    {
        $this->connect();
        $this->fakeAnswer($answer);

        $this->assertSame($expected, $this->read()->{$field});
    }

    public function test_failures_are_explained(): void
    {
        $this->connect();
        config(['services.openrouter.requests_per_minute_per_person' => 50]);

        foreach ([
            [Http::response([], 401), 'does not accept your key'],
            [Http::response([], 402), 'credit is used up'],
            [Http::response([], 404), 'choose another model'],
            [Http::response(['error' => ['code' => 429, 'message' => 'x']]), 'busy'],
            [Http::response([], 500), 'cannot be reached'],
            [Http::response(['choices' => [['message' => ['content' => 'I cannot see a package.']]]]), 'no usable answer'],
            [fn () => throw new ConnectionException('offline'), 'cannot be reached'],
        ] as [$response, $message]) {
            Http::swap(new Factory);
            Http::fake(['*' => $response]);

            try {
                $this->read();
                $this->fail("Expected: {$message}");
            } catch (PhotoReadingFailed $exception) {
                $this->assertStringContainsString($message, $exception->getMessage());
            }
        }
    }

    public function test_a_stuck_button_does_not_use_up_the_credit(): void
    {
        $this->connect();
        $this->fakeAnswer([]);
        config(['services.openrouter.requests_per_minute_per_person' => 2]);

        $this->read();
        $this->read();

        $this->expectException(PhotoReadingFailed::class);
        $this->read();
    }

    public function test_a_product_with_its_first_batch_is_filled_in_from_photos_and_saved(): void
    {
        $this->connect();
        $this->fakeAnswer([]);

        $page = Livewire::test(CreateProduct::class)
            ->callAction('readPhotos', $this->photos())
            ->assertHasNoActionErrors()
            ->assertNotified('Please check the details')
            ->assertSchemaStateSet(['name' => 'Spaghetti', 'add_batch' => true]);
        $this->assertDatabaseCount('products', 0);

        $page->call('create')->assertHasNoFormErrors();

        $product = Product::query()->sole();
        $this->assertSame(['Spaghetti', 'Barilla', '500 g', '8076800195057'], [$product->name, $product->brand, $product->packageLabel(), $product->barcode]);
        $this->assertSame('grains', $product->category->key);
        $this->assertNull($product->image_credit);
        // The photo of the front becomes the product photo, scaled down.
        $this->assertSame(800, getimagesizefromstring(Storage::disk('data')->get($product->image_path))[0]);

        $batch = $product->batches()->sole();
        $this->assertSame(['2028-03-14', 1], [$batch->best_before->toDateString(), $batch->quantity]);

        Http::assertSent(fn (Request $request): bool => count($request['messages'][0]['content']) === 3);
    }

    public function test_what_is_already_entered_stays(): void
    {
        $this->connect();
        $this->fakeAnswer(['best_before' => 'unknown', 'brand' => 'unknown', 'front_photo' => 0]);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Our pasta', 'package_value' => 1, 'package_unit' => 'kg'])
            ->callAction('readPhotos', $this->photos(1))
            ->assertSet('data.image_path', fn (mixed $photo): bool => blank($photo))
            ->assertSchemaStateSet(['name' => 'Our pasta', 'package_value' => 1, 'brand' => null, 'category_id' => Category::query()->where('key', 'grains')->value('id')])
            ->assertSet('data.package_unit', fn (mixed $unit): bool => ($unit->value ?? $unit) === 'kg')
            ->assertSet('data.add_batch', fn (mixed $on): bool => ! $on);
    }

    public function test_a_failure_leaves_the_form_as_it_is(): void
    {
        $this->connect();
        Http::fake(['*' => Http::response([], 402)]);

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Our pasta'])
            ->callAction('readPhotos', $this->photos(1))
            ->assertActionHalted('readPhotos')
            ->assertNotified('Nothing was filled in.')
            ->assertSet('data.name', 'Our pasta')
            ->assertSet('data.category_id', null);
    }

    public function test_the_date_of_a_new_batch_is_filled_in(): void
    {
        $this->connect();
        $this->fakeAnswer(['best_before' => '2027-11']);
        $product = Product::factory()->for($this->user->household)->create();

        Livewire::withQueryParams(['product' => $product->id])->test(CreateBatch::class)
            ->callAction('readPhotos', $this->photos(1))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-11-30', Batch::query()->sole()->best_before->toDateString());
        $this->assertNull($product->fresh()->image_path);
    }

    public function test_without_an_account_the_button_leads_to_the_setup(): void
    {
        Http::fake();

        Livewire::test(CreateProduct::class)->assertActionHasUrl('readPhotos', PhotoAssistant::getUrl());
        Http::assertNothingSent();
    }

    public function test_without_a_module_that_reads_photos_nothing_is_offered(): void
    {
        $this->app->instance(PhotoReaderRegistry::class, new PhotoReaderRegistry);

        Livewire::test(CreateProduct::class)->assertActionHidden('readPhotos');
        Livewire::test(Profile::class)->assertDontSee('Fill in from photos');
    }
}
