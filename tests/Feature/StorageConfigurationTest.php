<?php

namespace Tests\Feature;

use Tests\TestCase;

class StorageConfigurationTest extends TestCase
{
    public function test_supabase_s3_uploads_remove_unsupported_acl_headers(): void
    {
        $beforeUpload = config('filesystems.disks.private.options.before_upload');
        $command = new \ArrayObject(['ACL' => 'private']);

        $beforeUpload($command);

        $this->assertFalse($command->offsetExists('ACL'));
    }
}
