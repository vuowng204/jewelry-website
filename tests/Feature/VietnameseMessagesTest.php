<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class VietnameseMessagesTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_every_laravel_message_is_translated_with_the_same_placeholders(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $file) {
            $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
            $vietnamese = require lang_path("vi/{$file}.php");
            unset($english['custom'], $english['attributes'], $vietnamese['custom'], $vietnamese['attributes']);
            $vietnamese = Arr::dot($vietnamese);

            foreach (Arr::dot($english) as $key => $message) {
                $this->assertArrayHasKey($key, $vietnamese, "{$file}.{$key}");
                $this->assertSame($this->placeholders($message), $this->placeholders($vietnamese[$key]), "{$file}.{$key}");
            }
        }
    }

    public function test_forms_show_vietnamese_errors(): void
    {
        $this->makeUser(email: 'taken@example.test');

        $this->post('/register', ['name' => '', 'email' => 'taken@example.test', 'password' => 'password', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors([
                'name' => 'Họ và tên không được để trống.',
                'email' => 'Email đã tồn tại.',
                'password' => 'Xác nhận mật khẩu không khớp.',
            ]);
        $this->post('/register', ['name' => 'An', 'email' => 'sai-dinh-dang', 'password' => '123', 'password_confirmation' => '123'])
            ->assertSessionHasErrors([
                'email' => 'Email phải là địa chỉ email hợp lệ.',
                'password' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            ]);
        $this->post('/login', ['email' => 'taken@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
    }

    /** @return list<string> */
    private function placeholders(string $message): array
    {
        preg_match_all('/:[a-z]+/i', $message, $matches);

        return collect($matches[0])->map(fn (string $name): string => strtolower($name))->unique()->sort()->values()->all();
    }
}
