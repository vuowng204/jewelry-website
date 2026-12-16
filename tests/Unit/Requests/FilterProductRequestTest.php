<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\FilterProductRequest;
use Illuminate\Validation\ValidationException;
use Tests\Support\MakesFormRequests;
use Tests\TestCase;

class FilterProductRequestTest extends TestCase
{
    use MakesFormRequests;

    /**
     * @param  array<string, mixed>  $query
     * @return array{category: string, price: list<string>, material: list<string>, q: string, sort: string}
     */
    private function filters(array $query): array
    {
        $request = $this->formRequest(FilterProductRequest::class, $query, 'GET');
        $request->validateResolved();

        return $request->filters();
    }

    public function test_anyone_is_authorised(): void
    {
        $this->assertTrue((new FilterProductRequest)->authorize());
    }

    public function test_defaults_when_nothing_is_sent(): void
    {
        $this->assertSame(
            ['category' => '', 'price' => [], 'material' => [], 'q' => '', 'sort' => 'default'],
            $this->filters([]),
        );
    }

    public function test_values_are_trimmed_and_normalised(): void
    {
        $filters = $this->filters([
            'category' => '  nhan  ',
            'q' => '  vàng 18k ',
            'sort' => 'price_asc',
            'price' => ['under-1m', '3m-5m'],
            'material' => [' Vàng ', 'Bạc'],
        ]);

        $this->assertSame('nhan', $filters['category']);
        $this->assertSame('vàng 18k', $filters['q']);
        $this->assertSame('price_asc', $filters['sort']);
        $this->assertSame(['under-1m', '3m-5m'], $filters['price']);
        $this->assertSame(['Vàng', 'Bạc'], $filters['material']);
    }

    public function test_unknown_price_ranges_are_dropped_and_the_list_is_reindexed(): void
    {
        $filters = $this->filters(['price' => ['bogus', 'over-5m', 'also-bogus', '1m-3m']]);

        $this->assertSame(['over-5m', '1m-3m'], $filters['price']);
    }

    public function test_blank_materials_are_dropped(): void
    {
        $filters = $this->filters(['material' => ['', '   ', 'Vàng']]);

        $this->assertSame(['Vàng'], $filters['material']);
    }

    public function test_unknown_sort_falls_back_to_default(): void
    {
        $this->assertSame('default', $this->filters(['sort' => 'cheapest-first'])['sort']);
    }

    public function test_known_sorts_are_kept(): void
    {
        foreach (['default', 'price_asc', 'price_desc'] as $sort) {
            $this->assertSame($sort, $this->filters(['sort' => $sort])['sort']);
        }
    }

    public function test_validation_rejects_wrong_types_and_overlong_values(): void
    {
        foreach ([
            ['price' => 'under-1m'],
            ['material' => 'Vàng'],
            ['q' => str_repeat('a', 256)],
            ['category' => str_repeat('a', 256)],
            ['q' => ['array']],
        ] as $invalid) {
            try {
                $this->filters($invalid);
                $this->fail('Validation should have failed for '.json_encode($invalid));
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }
}
