<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeys extends Command
{
    protected $signature = 'vapid:generate';
    protected $description = 'Gera par de chaves VAPID para Web Push Notifications';

    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();

        $this->info('✅ Chaves VAPID geradas! Adicione ao seu .env:');
        $this->newLine();
        $this->line("VAPID_PUBLIC_KEY={$keys['publicKey']}");
        $this->line("VAPID_PRIVATE_KEY={$keys['privateKey']}");
        $this->line('VAPID_SUBJECT=mailto:contato@craquedobolao.com.br');
        $this->newLine();
        $this->warn('⚠️  A VAPID_PUBLIC_KEY também precisa estar no sw.js do frontend.');

        return self::SUCCESS;
    }
}
