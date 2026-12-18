<?php

namespace App\Enums;

enum AzureBlobEventType: string
{
    case BLOB_CREATED = 'Microsoft.Storage.BlobCreated';
    case BLOB_DELETED = 'Microsoft.Storage.BlobDeleted';
    case BLOB_HANDSHAKE = 'Microsoft.EventGrid.SubscriptionValidationEvent';
 }
