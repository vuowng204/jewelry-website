<?php

namespace Tests\Unit\Middleware;

use App\Enums\UserRole;
use App\Http\Middleware\CheckRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CheckRoleTest extends TestCase
{
    public function test_matching_role_reaches_the_next_handler(): void
    {
        $response = $this->handle($this->user(UserRole::Staff), 'admin', 'staff');

        $this->assertSame('passed', $response->getContent());
    }

    public function test_role_given_as_single_argument_is_accepted(): void
    {
        $this->assertSame('passed', $this->handle($this->user(UserRole::Admin), 'admin')->getContent());
    }

    public function test_other_role_gets_403_with_message(): void
    {
        try {
            $this->handle($this->user(UserRole::User), 'admin', 'staff');
            $this->fail('A 403 was expected.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertSame('Bạn không có quyền truy cập.', $exception->getMessage());
        }
    }

    public function test_guest_gets_403(): void
    {
        $this->expectException(HttpException::class);

        $this->handle(null, 'user');
    }

    public function test_next_handler_is_not_called_when_blocked(): void
    {
        $called = false;

        try {
            (new CheckRole)->handle($this->request($this->user(UserRole::User)), function () use (&$called) {
                $called = true;

                return new Response('passed');
            }, 'admin');
        } catch (HttpException) {
        }

        $this->assertFalse($called);
    }

    private function handle(?User $user, string ...$roles): Response
    {
        return (new CheckRole)->handle(
            $this->request($user),
            fn (Request $request) => new Response('passed'),
            ...$roles,
        );
    }

    private function request(?User $user): Request
    {
        $request = Request::create('/restricted');
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    private function user(UserRole $role): User
    {
        return new User(['roles' => $role]);
    }
}
