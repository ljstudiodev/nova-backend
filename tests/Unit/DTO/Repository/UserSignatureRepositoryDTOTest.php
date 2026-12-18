<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserSignatureRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserSignatureRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $signature = 'data:image/png;base64,abc123';

        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => $signature]);

        $this->assertInstanceOf(UserSignatureRepositoryDTO::class, $dto);
        $this->assertEquals($signature, $dto->signature);
    }

    #[Test]
    public function it_stores_signature_string_correctly()
    {
        $signature = 'data:image/jpeg;base64,/9j/4AAQSkZJRgAB';

        $dto = new UserSignatureRepositoryDTO(signature: $signature);

        $this->assertEquals($signature, $dto->signature);
    }

    #[Test]
    public function it_accepts_png_signature()
    {
        $signature = 'data:image/png;base64,' . base64_encode(str_repeat('x', 100));

        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => $signature]);

        $this->assertEquals($signature, $dto->signature);
    }

    #[Test]
    public function it_accepts_webp_signature()
    {
        $signature = 'data:image/webp;base64,' . base64_encode(str_repeat('x', 100));

        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => $signature]);

        $this->assertEquals($signature, $dto->signature);
    }

    #[Test]
    public function it_is_readonly()
    {
        $dto = UserSignatureRepositoryDTO::fromArray(['signature' => 'data:image/png;base64,abc']);

        $this->expectException(\Error::class);
        $dto->signature = 'modified';
    }
}
