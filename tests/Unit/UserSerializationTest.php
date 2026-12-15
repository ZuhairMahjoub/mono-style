<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserSerializationTest extends TestCase
{
    public function test_credentials_are_hidden_when_user_is_serialized(): void
    {
        $user = new User();
        $user->setRawAttributes([
            'id' => 1,
            'name' => 'Example User',
            'email' => 'example@example.com',
            'password' => 'hashed-password',
            'remember_token' => 'remember-token',
        ]);

        $serialized = $user->toArray();

        self::assertArrayNotHasKey('password', $serialized);
        self::assertArrayNotHasKey('remember_token', $serialized);
        self::assertSame('Example User', $serialized['name']);
    }
}