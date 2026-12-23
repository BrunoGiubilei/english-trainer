<?php

namespace Database\Seeders;

use App\Models\Text;
use Illuminate\Database\Seeder;

/**
 * Persona fictícia usada para demonstrar o app em uma instalação nova.
 * Pode ser arquivada/apagada pelo usuário.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedText(
            'Demo - Tell me about yourself',
            'intro',
            [
                "Hi, I'm Alex.",
                "I'm a backend developer with eight years of experience.",
                "I live in Recife, Brazil, and I've worked remotely with teams around the world.",
                'Most of my work has been payment integrations, especially with Node.js and PostgreSQL.',
                'I also enjoy building small tools with Python.',
                "Right now I'm studying distributed systems and practicing for interviews.",
            ]
        );

        $this->seedText(
            'Demo - Answer templates',
            'interview',
            [
                "Hi, I'm Alex. I'm a backend developer with eight years of experience in payment systems.",
                'In my last job I worked at a fintech called Nimbus Pay.',
                "I'm interested in this position because I want to grow as an engineer.",
                'At my last job we had a critical incident, and I was responsible for the fix.',
                'So I decided to break the problem into small steps, and as a result we recovered the service quickly.',
            ]
        );
    }

    /**
     * @param  string[]  $sentences
     */
    private function seedText(string $title, string $kind, array $sentences): void
    {
        $text = Text::updateOrCreate(
            ['title' => $title],
            ['kind' => $kind, 'source' => 'seed', 'body' => implode(' ', $sentences)]
        );

        $text->sentences()->where('position', '>', count($sentences))->delete();

        foreach ($sentences as $index => $sentence) {
            $text->sentences()->updateOrCreate(
                ['position' => $index + 1],
                ['en' => $sentence]
            );
        }
    }
}
