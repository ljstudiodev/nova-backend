<?php

namespace Database\Seeders;

use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * NewsletterSeeder
 *
 * Popula a tabela newsletters com artigos de exemplo para exibição na view /news.
 * Usa URLs externas (Unsplash) como media_path para simular imagens de capa.
 *
 * Pré-requisito: UsersSeeder (admin@test.com deve existir)
 *
 * Uso:
 *   php artisan db:seed --class=NewsletterSeeder
 */
class NewsletterSeeder extends Seeder
{
    private const AUTHOR_EMAIL = 'admin@test.com';

    private array $newsletters = [
        [
            'title'      => 'Notícia de exemplo 1',
            'content'    => 'Descrição de exemplo 13',
            'media_path' => 'https://images.unsplash.com/photo-1677442135703-1787eea5ce01?w=800&q=80',
        ],
        [
            'title'      => 'Notícia de exemplo 2',
            'content'    => 'Descrição de exemplo 14',
            'media_path' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&q=80',
        ],
        [
            'title'      => 'Notícia de exemplo 3',
            'content'    => 'Descrição de exemplo 15',
            'media_path' => 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=600&q=80',
        ],
        [
            'title'      => 'Notícia de exemplo 4',
            'content'    => 'Descrição de exemplo 16',
            'media_path' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&q=80',
        ],
        [
            'title'      => 'Notícia de exemplo 5',
            'content'    => 'Descrição de exemplo 17',
            'media_path' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600&q=80',
        ],
        [
            'title'      => 'Notícia de exemplo 6',
            'content'    => 'Descrição de exemplo 18',
            'media_path' => 'https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=600&q=80',
        ],
    ];

    public function run(): void
    {
        $this->command->info('');
        $this->command->info('📰  NewsletterSeeder — populando artigos de newsletter...');

        $author = User::where('email', self::AUTHOR_EMAIL)->first();

        if (! $author) {
            $this->command->error('Autor não encontrado: ' . self::AUTHOR_EMAIL);
            $this->command->error('Execute UsersSeeder primeiro: php artisan db:seed --class=UsersSeeder');
            return;
        }

        $this->command->info("✍️   Autor: {$author->name} ({$author->email})");

        $count = 0;
        foreach ($this->newsletters as $data) {
            Newsletter::firstOrCreate(
                ['title' => $data['title']],
                [
                    'user_id'    => $author->id,
                    'content'    => $data['content'],
                    'media_path' => $data['media_path'],
                ],
            );
            $this->command->info("  ✓ {$data['title']}");
            $count++;
        }

        $this->command->info('');
        $this->command->info("  ✅  {$count} newsletters criadas com sucesso!");
    }
}
