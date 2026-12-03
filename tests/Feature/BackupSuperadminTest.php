<?php

namespace Tests\Feature;

use Tests\TestCase;

class BackupSuperadminTest extends TestCase
{
    public function test_tamu_tidak_bisa_membuat_backup(): void
    {
        $this->post('/superadmin/pengaturan/backup')->assertRedirect('/login');
    }

    public function test_tamu_tidak_bisa_mengunduh_backup(): void
    {
        $this->get('/superadmin/pengaturan/backup/backup_2026-11-30_10-00-00.sql')->assertRedirect('/login');
    }
}
