<?php

namespace DTO\Response;

use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'user_id' => 1,
            'training_id' => 1,
            'training_name' => 'Test Training',
            'course_id' => 1,
            'course_name' => 'Test Course',
            'course_price' => 10055
        ];

        $dto = UserCoursesTrainingsResponseDTO::fromQuery($data);

        $this->assertEquals($data->user_id, $dto->user_id);
        $this->assertEquals($data->training_id, $dto->training_id);
        $this->assertEquals($data->training_name, $dto->training_name);
        $this->assertEquals($data->course_id, $dto->course_id);
        $this->assertEquals($data->course_name, $dto->course_name);
        $this->assertEquals($data->course_price, $dto->course_price);
    }
}
