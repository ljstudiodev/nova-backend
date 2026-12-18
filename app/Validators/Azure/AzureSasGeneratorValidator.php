<?php

namespace App\Validators\Azure;

use App\Actions\Contracts\AzureBlobSasUrlGeneratorActionInterface;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AllowedExtensionTypes;
use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\AzureBlobSignedPermissions;
use App\Enums\RulesToValidators\SasGeneratorRule;
use App\Rules\AzureBlobRules\AzureBlobInputAliasIsValidColumnRule;
use App\Rules\ExtensionForMimeRule;
use App\Rules\IsSubclassOfRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class AzureSasGeneratorValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[SasGeneratorRule::UPLOAD_IMAGE->value] = [
            'quantity' => 'prohibited',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayImageMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionsImage())
            ],
            'size' => 'integer|max:2048',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginImage())
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => ['prohibited'],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];

        $this->rules[SasGeneratorRule::UPLOAD_VIDEO->value] = [
            'quantity' => 'prohibited',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayVideoMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionsVideo())
            ],
            'size' => 'integer|max:1572864',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginVideo())
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => ['prohibited'],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];

        $this->rules[SasGeneratorRule::UPLOAD_VIDEO_INTRO->value] = [
            'quantity' => 'prohibited',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayVideoMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionsVideo())
            ],
            'size' => 'integer|max:153600',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginVideoIntro())
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => ['prohibited'],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];

        $this->rules[SasGeneratorRule::UPLOAD_ATTACHMENT->value] = [
            'quantity' => 'sometimes|integer|min:1|max:10',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayAttachmentMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionsAttachment())

            ],
            'size' => 'integer|max:2048',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginAttachment())
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => [
                'sometimes',
                'nullable',
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginRelationAttachments())
            ],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];

        $this->rules[SasGeneratorRule::UPLOAD_ICON->value] = [
            'quantity' => 'prohibited',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayIconMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionIcon())
            ],
            'size' => 'integer|max:2048',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginIcon())
            ],
            'origin_id' => [
                'required',
                'integer',
            ],
            'origin_children' => [],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
        ];

        $this->rules[SasGeneratorRule::READ->value] = [
            'quantity' => 'prohibited',
            'mime' => 'prohibited',
            'extension' => 'prohibited',
            'size' => 'prohibited',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(array_merge(
                    AzureBlobOriginRequest::toArrayAllowedOriginVideo(),
                    AzureBlobOriginRequest::toArrayAllowedOriginVideoIntro(),
                    AzureBlobOriginRequest::toArrayAllowedOriginRelationAttachments()
                ))
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => [],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::READ->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];

        $this->rules[SasGeneratorRule::DELETE->value] = [
            'quantity' => 'prohibited',
            'mime' => 'prohibited',
            'extension' => 'prohibited',
            'size' => 'prohibited',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedAnyMedia())
            ],
            'origin_id' => [
                'required',
                'integer'
            ],
            'origin_children' => [],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
            'sas_permission' => [
                'required',
                'string',
                Rule::in([AzureBlobSignedPermissions::DELETION->value])
            ],
            'generator_action' => [
                'required',
                'string',
                new IsSubclassOfRule(AzureBlobSasUrlGeneratorActionInterface::class)
            ]
        ];
    }

    public function validate(SasGeneratorRule $fileTypeRule, AzureSasGeneratorServiceDTO $dto): void{
        $rules = $this->rules;
        $data = $dto->toArray();

        if ($fileTypeRule !== SasGeneratorRule::DELETE && $fileTypeRule !== SasGeneratorRule::READ){
            $rules[$fileTypeRule->value]['extension'][] = new ExtensionForMimeRule($dto);
        }

        if ($fileTypeRule === SasGeneratorRule::READ) {
            if ($data['origin'] === AzureBlobOriginRequest::LESSON->value){
                $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([AzureBlobDatabaseColumnAliases::VIDEO->value]);
            } else if ($data['origin'] === AzureBlobOriginRequest::LESSON_ATTACHMENTS->value){
                $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([AzureBlobDatabaseColumnAliases::ATTACHMENTS->value]);
            } else {
                $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value]);
            }
        }

        if ($fileTypeRule !== SasGeneratorRule::UPLOAD_ATTACHMENT){
            if ($data['origin'] === AzureBlobOriginRequest::LESSON_ATTACHMENTS->value){
                $rules[$fileTypeRule->value]['origin_children'][] = 'sometimes';
                $rules[$fileTypeRule->value]['origin_children'][] = 'nullable';
                $rules[$fileTypeRule->value]['origin_children'][] = Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginRelationAttachments());
            } else {
                $rules[$fileTypeRule->value]['origin_children'][] = 'prohibited';
            }
        }

        // ============== CHECK ALIAS ================== //
        if ($fileTypeRule === SasGeneratorRule::UPLOAD_VIDEO_INTRO) {
            $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([
                AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value
            ]);
        }

        else if ($fileTypeRule === SasGeneratorRule::UPLOAD_VIDEO) {
            $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([
                AzureBlobDatabaseColumnAliases::VIDEO->value
            ]);
        }

        else if ($fileTypeRule === SasGeneratorRule::UPLOAD_IMAGE
            && $data['origin'] === AzureBlobOriginRequest::COURSE->value) {
            $rules[$fileTypeRule->value]['input_alias'][] = Rule::in([
                AzureBlobDatabaseColumnAliases::THUMBNAIL->value
            ]);
        }

        else {
            $rules[$fileTypeRule->value]['input_alias'][] = new AzureBlobInputAliasIsValidColumnRule(
                $fileTypeRule == SasGeneratorRule::UPLOAD_ATTACHMENT ? $data['origin_children'] : $data['origin']
            );
        }

        // ====================== END CHECK ALIAS ========================== //

        $rules[$fileTypeRule->value]['origin_id'][] = "exists:{$data['origin']},id";

        Validator::make($data, $rules[$fileTypeRule->value])->validate();
    }
}
